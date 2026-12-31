<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Integrations\Services\CustomerNotificationService;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\UpdateSalesOrderDto;
use App\Modules\Sales\Events\SaleCompletedEvent;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesOrderDiscountValidationService;
use App\Modules\Sales\Services\SalesOrderPaymentValidationService;
use App\Modules\Sales\Services\SalesOrderProcessingService;
use App\Ship\Abstracts\Actions\Action;
use App\Ship\Services\OutboxService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class UpdateSalesOrderAction extends Action
{
    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
        protected SalesOrderProcessingService $orderProcessingService,
        protected SalesOrderDiscountValidationService $discountValidationService,
        protected InventoryRepositoryInterface $inventoryRepository,
        protected OutboxService $outboxService,
        protected SalesOrderPaymentValidationService $paymentValidationService,
    ) {}

    public function authorize(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        $order = request()->route('order') ?? request()->route('sales_order');
        if (! $order instanceof SalesOrder) {
            $order = SalesOrder::find($order ?? request()->route('id'));
        }

        if (! $order) {
            return true;
        }

        return $user->can('update', $order);
    }

    public function run(SalesOrder $order, UpdateSalesOrderDto $dto): SalesOrder
    {
        return DB::transaction(function () use ($order, $dto) {
            if ($dto->items !== null) {
                if (! in_array($order->status, [SalesOrder::STATUS_DRAFT, SalesOrder::STATUS_PENDING], true)) {
                    throw ValidationException::withMessages([
                        'status' => ['Only draft or pending sales orders can have items updated.'],
                    ]);
                }

                $discountType = $dto->discount_type ?? $order->discount_type ?? 'percentage';
                $discountValue = (float) ($dto->discount_amount ?? ($discountType === 'percentage' ? $order->discount_rate : $order->discount_amount) ?? 0);
                $orderType = $dto->order_type ?: ($order->order_type ?: 'retail');
                $warehouseId = $dto->warehouse_id ?? $order->warehouse_id;
                $tenantId = function_exists('tenant') ? tenant('id') : $order->tenant_id;

                if (! empty($dto->items)) {
                    $this->discountValidationService->validate(
                        $dto->items,
                        $discountType,
                        $discountValue,
                        null,
                        $orderType
                    );
                }

                $processed = $this->orderProcessingService->processLineItems(
                    $dto->items,
                    $warehouseId,
                    $orderType,
                    $tenantId
                );

                $financials = $this->orderProcessingService->calculateFinancials($processed['rawSubtotal'], [
                    'discount_type' => $discountType,
                    'discount_amount' => $discountValue,
                    'tax_rate' => $dto->tax_rate ?? $order->tax_rate ?? 0,
                    'tax_amount' => $dto->tax_amount ?? 0,
                    'shipping_cost' => $dto->shipping_cost ?? $order->shipping_cost ?? 0,
                    'paid_amount' => $dto->paid_amount ?? $order->paid_amount ?? 0,
                    'total_amount' => $dto->total_amount,
                ]);

                $targetStatus = $dto->status ?: $order->status;
                $isCompleted = ($targetStatus === SalesOrder::STATUS_COMPLETED);
                $wasCompleted = ($order->status === SalesOrder::STATUS_COMPLETED);

                $rawMethod = (string) ($dto->payment_method ?? $order->payment_method ?? 'cash');
                $bankId = $dto->bank_id ?? $order->bank_id;
                $primaryPaymentMethod = $rawMethod;

                if (preg_match('/^bank_(\d+)$/', $rawMethod, $m)) {
                    $primaryPaymentMethod = Payment::METHOD_BANK;
                    $bankId = (int) $m[1];
                } elseif ($rawMethod === 'bank') {
                    $primaryPaymentMethod = Payment::METHOD_BANK;
                }

                $effectiveCustomerId = $dto->customer_id ?? $order->customer_id;
                $effectivePaymentType = $dto->payment_type ?? $order->payment_type ?? 'full';

                $this->paymentValidationService->validateWalkInPayment(
                    $effectiveCustomerId,
                    (float) ($financials['due_amount'] ?? 0),
                    $effectivePaymentType,
                    $primaryPaymentMethod
                );

                $orderData = array_merge([
                    'customer_id' => $effectiveCustomerId,
                    'warehouse_id' => $warehouseId,
                    'order_type' => $orderType,
                    'status' => $targetStatus,
                    'completed_at' => $isCompleted ? ($order->completed_at ?? now()) : null,
                    'salesperson' => $dto->salesperson ?: $order->salesperson,
                    'order_date' => $dto->order_date ?? $order->order_date,
                    'fulfillment_status' => $processed['hasOrderBackorder'] ? SalesOrder::FULFILLMENT_PARTIAL : SalesOrder::FULFILLMENT_FULFILLED,
                    'payment_method' => $primaryPaymentMethod,
                    'payment_type' => $effectivePaymentType,
                    'down_payment' => $dto->down_payment ?? $order->down_payment ?? 0,
                    'notes' => $dto->notes ?? $order->notes,
                    'customer_notes' => $dto->customer_notes ?? $order->customer_notes,
                ], $financials);

                if ($bankId !== null) {
                    $orderData['bank_id'] = $bankId;
                } elseif (Schema::hasColumn('sales_orders', 'bank_id')) {
                    $orderData['bank_id'] = null;
                }

                $updatedOrder = $this->salesRepository->updateOrderWithItems($order, $orderData, $processed['itemsData']);
                $updatedOrder->calculateTotals();
                $updatedOrder->save();

                $this->orderProcessingService->autoAllocateSerials($updatedOrder);

                if ($isCompleted && ! $wasCompleted) {
                    foreach ($processed['stockMovements'] as $sm) {
                        $this->inventoryRepository->recordStockMovement([
                            'tenant_id' => $tenantId,
                            'product_id' => $sm['product']->id,
                            'warehouse_id' => $warehouseId,
                            'transaction_type' => StockLedger::TYPE_OUT,
                            'reference_type' => SalesOrder::class,
                            'reference_id' => $updatedOrder->id,
                            'quantity' => -$sm['qty'],
                            'unit_cost' => $sm['cost'],
                            'total_cost' => $sm['cost'] * $sm['qty'],
                            'transaction_date' => now(),
                            'notes' => 'Sale Order #'.$updatedOrder->order_number,
                            'created_by' => Auth::id(),
                        ]);
                    }

                    $this->orderProcessingService->markSerialsAsSold($updatedOrder);

                    $this->outboxService->record('SaleCompleted', [
                        'order_id' => $updatedOrder->id,
                        'order_number' => $updatedOrder->order_number,
                        'total_amount' => $updatedOrder->total_amount,
                        'customer_id' => $updatedOrder->customer_id,
                    ], 'SalesOrder', (string) $updatedOrder->id);

                    event(new SaleCompletedEvent($updatedOrder));
                }

                $this->syncOrderPayments(
                    $updatedOrder,
                    (float) ($financials['paid_amount'] ?? 0),
                    $primaryPaymentMethod,
                    $bankId,
                    $warehouseId,
                    $tenantId
                );
            } else {
                $data = $dto->onlyChanged();

                if (! Schema::hasColumn('sales_orders', 'bank_id') && array_key_exists('bank_id', $data)) {
                    unset($data['bank_id']);
                }

                if (isset($data['total_amount']) || isset($data['paid_amount'])) {
                    $total = (float) ($data['total_amount'] ?? $order->total_amount);
                    $paid = (float) ($data['paid_amount'] ?? $order->paid_amount);
                    $due = max(0, $total - $paid);

                    $paymentStatus = 'pending';
                    if ($due <= 0 && $total > 0) {
                        $paymentStatus = 'paid';
                    } elseif ($paid > 0) {
                        $paymentStatus = 'partial';
                    }

                    $data['due_amount'] = $due;
                    $data['payment_status'] = $paymentStatus;
                }

                $effectiveCustomerId = array_key_exists('customer_id', $data) ? $data['customer_id'] : $order->customer_id;
                $effectiveDue = (float) ($data['due_amount'] ?? $order->due_amount ?? 0);
                $effectivePaymentType = $data['payment_type'] ?? $order->payment_type ?? 'full';
                $effectivePaymentMethod = $data['payment_method'] ?? $order->payment_method ?? 'cash';

                $this->paymentValidationService->validateWalkInPayment(
                    $effectiveCustomerId,
                    $effectiveDue,
                    $effectivePaymentType,
                    $effectivePaymentMethod
                );

                $updatedOrder = $this->salesRepository->updateOrder($order, $data);

                if (isset($data['paid_amount']) || isset($data['payment_method']) || isset($data['bank_id'])) {
                    $this->syncOrderPayments(
                        $updatedOrder,
                        (float) ($data['paid_amount'] ?? $order->paid_amount),
                        $effectivePaymentMethod,
                        $data['bank_id'] ?? $order->bank_id,
                        $order->warehouse_id,
                        $order->tenant_id
                    );
                }
            }

            try {
                if (class_exists(CustomerNotificationService::class)) {
                    app(CustomerNotificationService::class)->sendSaleCompletedNotification($updatedOrder);
                }
            } catch (\Throwable $e) {
                Log::warning('Invoice update notification failed', [
                    'order_id' => $updatedOrder->id,
                    'error' => $e->getMessage(),
                ]);
            }

            return $updatedOrder;
        });
    }

    /**
     * Synchronize order payment records to match new paid amount, method, and bank upon order edit.
     */
    protected function syncOrderPayments(
        SalesOrder $order,
        float $targetPaidAmount,
        string $paymentMethod,
        ?int $bankId,
        ?int $warehouseId,
        ?string $tenantId
    ): void {
        DB::transaction(function () use ($order, $targetPaidAmount, $paymentMethod, $bankId, $warehouseId, $tenantId) {
            $existingPayments = $order->payments()
                ->where('status', Payment::STATUS_COMPLETED)
                ->get();

            $activeSessionId = class_exists(CashRegisterSessionService::class)
                ? CashRegisterSessionService::resolveActiveSessionId($warehouseId, Auth::id())
                : null;

            $resolvedMethod = $paymentMethod === 'mixed' ? Payment::METHOD_CASH : $paymentMethod;

            if ($existingPayments->count() === 1) {
                /** @var Payment $payment */
                $payment = $existingPayments->first();
                if ($targetPaidAmount > 0.005) {
                    $updateData = [
                        'amount' => $targetPaidAmount,
                        'payment_method' => $resolvedMethod,
                        'bank_id' => $bankId,
                    ];
                    if ($resolvedMethod === Payment::METHOD_CASH && empty($payment->cash_register_session_id) && $activeSessionId) {
                        $updateData['cash_register_session_id'] = $activeSessionId;
                    }
                    $this->salesRepository->updatePayment($payment, $updateData);
                } else {
                    $payment->update([
                        'status' => Payment::STATUS_CANCELLED,
                        'notes' => trim(($payment->notes ?? '').' | Cancelled upon order update to due sale.'),
                    ]);
                }
            } elseif ($existingPayments->isEmpty() && $targetPaidAmount > 0.005 && $paymentMethod !== Payment::METHOD_CREDIT) {
                $paymentPayload = [
                    'tenant_id' => $tenantId,
                    'sales_order_id' => $order->id,
                    'payment_method' => $resolvedMethod,
                    'amount' => $targetPaidAmount,
                    'status' => Payment::STATUS_COMPLETED,
                    'paid_at' => now(),
                    'processed_by' => Auth::id(),
                ];
                if ($bankId) {
                    $paymentPayload['bank_id'] = $bankId;
                }
                if ($resolvedMethod === Payment::METHOD_CASH && $activeSessionId) {
                    $paymentPayload['cash_register_session_id'] = $activeSessionId;
                }
                $this->salesRepository->createPayment($paymentPayload);
            } elseif ($existingPayments->count() > 1) {
                $currentSum = (float) $existingPayments->sum('amount');
                $difference = round($targetPaidAmount - $currentSum, 2);
                if (abs($difference) > 0.005) {
                    /** @var Payment $lastPayment */
                    $lastPayment = $existingPayments->last();
                    $adjustedAmount = max(0.0, round((float) $lastPayment->amount + $difference, 2));
                    if ($adjustedAmount > 0.005) {
                        $this->salesRepository->updatePayment($lastPayment, ['amount' => $adjustedAmount]);
                    } else {
                        $lastPayment->update(['status' => Payment::STATUS_CANCELLED]);
                    }
                }
            }
        });
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'warehouse_id' => ['nullable', 'integer'],
            'order_type' => ['nullable', 'string', 'in:pos,online,wholesale,retail'],
            'status' => ['nullable', 'string', 'in:draft,pending,confirmed,processing,completed,cancelled'],
            'order_date' => ['nullable', 'date'],
            'salesperson' => ['nullable', 'string', 'max:255'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'string', 'in:percentage,flat'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_rate' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string'],
            'bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'payment_type' => ['nullable', 'string', 'in:full,partial,emi'],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'customer_notes' => ['nullable', 'string'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.serial_imei' => ['nullable', 'string'],
            'items.*.batch_number' => ['nullable', 'string'],
            'items.*.batch_numbers' => ['nullable', 'array'],
        ];
    }

    public function htmlResponse($order = null)
    {
        return redirect()
            ->route('sales-orders.show', $order->id ?? $order)
            ->with('success', 'Sales Order updated successfully.');
    }

    public function jsonResponse($order = null, $status = 200)
    {
        return response()->json([
            'message' => 'Sales Order updated successfully.',
            'data' => $order->loadMissing(['customer', 'items.product']),
        ]);
    }
}
