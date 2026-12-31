<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\CreateSalesOrderDto;
use App\Modules\Sales\Events\SaleCompletedEvent;
use App\Modules\Sales\Events\SaleCreatedEvent;
use App\Modules\Sales\Jobs\ProcessSalesOrderFulfillmentJob;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\SalesOrderDiscountValidationService;
use App\Modules\Sales\Services\SalesOrderPaymentValidationService;
use App\Modules\Sales\Services\SalesOrderProcessingService;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use App\Ship\Services\OutboxService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CreateSalesOrderAction extends Action
{
    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
        protected InventoryRepositoryInterface $inventoryRepository,
        protected ProductRepositoryInterface $productRepository,
        protected SalesOrderDiscountValidationService $discountValidationService,
        protected OutboxService $outboxService,
        protected SalesOrderProcessingService $orderProcessingService,
        protected SettleSalesReturnExchangeAction $settleExchangeAction,
        protected SalesOrderPaymentValidationService $paymentValidationService,
    ) {}

    public function run(CreateSalesOrderDto $dto): SalesOrder
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('orders');
            if ($limitError) {
                throw new RuntimeException($limitError);
            }
        }

        if (! empty($dto->items)) {
            $this->discountValidationService->validate(
                $dto->items,
                $dto->discount_type ?? 'percentage',
                (float) ($dto->discount_amount ?? 0),
                null,
                $dto->order_type ?? 'retail'
            );
        }

        // Prevent accidental double-click / concurrent duplicate order submission using an atomic distributed lock
        $lock = null;
        if (! empty($dto->items) && (float) ($dto->total_amount ?? 0) > 0) {
            $tenantId = function_exists('tenant') ? tenant('id') : 'central';
            $userId = Auth::id() ?? 0;
            $itemsFingerprint = collect($dto->items)
                ->map(fn ($item) => (string) ($item['product_id'] ?? '').':'.(string) ($item['quantity'] ?? '').':'.(string) ($item['unit_price'] ?? ''))
                ->sort()
                ->implode('|');
            $lockKey = sprintf(
                'order_submit_lock:%s:%s:%s:%s',
                $tenantId,
                $userId,
                $dto->customer_id ?? 'walkin',
                md5($itemsFingerprint.(string) ($dto->total_amount ?? 0))
            );

            $lock = Cache::lock($lockKey, 5);
            if (! $lock->get()) {
                throw ValidationException::withMessages([
                    'order' => ['A matching order is currently being processed or was just submitted. Please wait a few seconds before retrying.'],
                ]);
            }
        }

        try {
            return $this->transaction(function () use ($dto) {
                $tenantId = function_exists('tenant') ? tenant('id') : null;
                $resolvedOrderType = $dto->order_type ?: (string) Setting::getValue('default_order_type', 'retail');
                $orderNumber = $this->salesRepository->generateOrderNumber($resolvedOrderType);

                $processed = $this->orderProcessingService->processLineItems(
                    $dto->items ?? [],
                    $dto->warehouse_id,
                    $resolvedOrderType,
                    $tenantId
                );

                $exchangeReturn = null;
                if ($dto->exchange_return_id) {
                    $exchangeReturn = SalesReturn::where('id', (int) $dto->exchange_return_id)
                        ->whereNull('replacement_sales_order_id')
                        ->whereNotIn('status', [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])
                        ->first();
                }

                $financials = $this->orderProcessingService->calculateFinancials($processed['rawSubtotal'], [
                    'discount_type' => $dto->discount_type,
                    'discount_amount' => $dto->discount_amount,
                    'tax_rate' => $dto->tax_rate,
                    'tax_amount' => $dto->tax_amount,
                    'shipping_cost' => $dto->shipping_cost,
                    'paid_amount' => $dto->paid_amount,
                    'total_amount' => $dto->total_amount,
                ]);

                $creditToApply = 0.0;
                if ($exchangeReturn) {
                    $creditToApply = min((float) $financials['total_amount'], (float) $exchangeReturn->net_return_amount);
                    $totalPaid = $creditToApply + (float) ($dto->paid_amount ?? 0);
                    $dueAmount = max(0.0, round((float) $financials['total_amount'] - $totalPaid, 2));

                    $financials['paid_amount'] = $totalPaid;
                    $financials['due_amount'] = $dueAmount;
                    if ($dueAmount <= 0 && (float) $financials['total_amount'] > 0 && $totalPaid > 0) {
                        $financials['payment_status'] = 'paid';
                    } elseif ($totalPaid > 0) {
                        $financials['payment_status'] = 'partial';
                    }
                }

                $customerId = $dto->customer_id ?: ($exchangeReturn?->customer_id ?? null);

                $rawMethod = (string) ($dto->payment_method ?? 'cash');
                $bankId = $dto->bank_id;
                $primaryPaymentMethod = $rawMethod;

                if (preg_match('/^bank_(\d+)$/', $rawMethod, $m)) {
                    $primaryPaymentMethod = Payment::METHOD_BANK;
                    $bankId = (int) $m[1];
                } elseif ($rawMethod === 'bank') {
                    $primaryPaymentMethod = Payment::METHOD_BANK;
                }

                if ($creditToApply > 0 && (float) ($dto->paid_amount ?? 0) <= 0) {
                    $primaryPaymentMethod = 'store_credit';
                } elseif ($creditToApply > 0 && (float) ($dto->paid_amount ?? 0) > 0) {
                    $primaryPaymentMethod = 'mixed';
                }

                $this->paymentValidationService->validateWalkInPayment(
                    $customerId,
                    (float) ($financials['due_amount'] ?? 0),
                    $dto->payment_type,
                    $primaryPaymentMethod
                );

                $orderStatus = $dto->status ?: (string) Setting::getValue('default_order_status', SalesOrder::STATUS_PENDING);
                $isCompleted = ($orderStatus === SalesOrder::STATUS_COMPLETED);

                $orderData = array_merge([
                    'tenant_id' => $tenantId,
                    'customer_id' => $customerId,
                    'warehouse_id' => $dto->warehouse_id,
                    'order_number' => $orderNumber,
                    'order_date' => $dto->order_date ?? now(),
                    'order_type' => $resolvedOrderType,
                    'status' => $orderStatus,
                    'completed_at' => $isCompleted ? now() : null,
                    'salesperson' => $dto->salesperson ?: (Auth::user()?->name ?? null),
                    'fulfillment_status' => $processed['hasOrderBackorder'] ? SalesOrder::FULFILLMENT_PARTIAL : SalesOrder::FULFILLMENT_FULFILLED,
                    'payment_method' => $primaryPaymentMethod,
                    'payment_type' => $dto->payment_type ?? 'full',
                    'notes' => $dto->notes,
                    'created_by' => Auth::id(),
                ], $financials);

                if ($bankId !== null) {
                    $orderData['bank_id'] = $bankId;
                } elseif (Schema::hasColumn('sales_orders', 'bank_id')) {
                    $orderData['bank_id'] = null;
                }

                $order = $this->salesRepository->createOrderWithItems($orderData, $processed['itemsData']);
                $order->calculateTotals();
                $order->save();

                if ($exchangeReturn) {
                    $additionalPaymentMethod = (string) ($dto->payment_method ?? Payment::METHOD_CASH);
                    if (in_array($additionalPaymentMethod, ['mixed', 'store_credit'], true)) {
                        $additionalPaymentMethod = Payment::METHOD_CASH;
                    }

                    $this->settleExchangeAction->execute(
                        $order,
                        $exchangeReturn,
                        (float) ($dto->paid_amount ?? 0),
                        $additionalPaymentMethod
                    );
                } elseif ((float) ($financials['paid_amount'] ?? 0) > 0 && $primaryPaymentMethod !== 'credit') {
                    $paymentPayload = [
                        'tenant_id' => $tenantId,
                        'sales_order_id' => $order->id,
                        'payment_method' => $primaryPaymentMethod === 'mixed' ? Payment::METHOD_CASH : $primaryPaymentMethod,
                        'amount' => (float) $financials['paid_amount'],
                        'status' => Payment::STATUS_COMPLETED,
                        'paid_at' => now(),
                        'processed_by' => Auth::id(),
                    ];

                    if ($bankId) {
                        $paymentPayload['bank_id'] = $bankId;
                    }

                    $this->salesRepository->createPayment($paymentPayload);
                }

                $this->orderProcessingService->autoAllocateSerials($order);

                // Authoritative single stock mutation through InventoryRepository — only when completed
                if ($isCompleted) {
                    foreach ($processed['stockMovements'] as $sm) {
                        $this->inventoryRepository->recordStockMovement([
                            'tenant_id' => $tenantId,
                            'product_id' => $sm['product']->id,
                            'warehouse_id' => $dto->warehouse_id,
                            'transaction_type' => StockLedger::TYPE_OUT,
                            'reference_type' => SalesOrder::class,
                            'reference_id' => $order->id,
                            'quantity' => -$sm['qty'],
                            'unit_cost' => $sm['cost'],
                            'total_cost' => $sm['cost'] * $sm['qty'],
                            'transaction_date' => now(),
                            'notes' => 'Sale Order #'.$order->order_number,
                            'created_by' => Auth::id(),
                        ]);
                    }

                    $totalSerials = $this->orderProcessingService->markSerialsAsSold($order);

                    if ($totalSerials > 300) {
                        $userId = Auth::id() ?: 0;
                        $lockKey = "tenant:{$tenantId}:sales_lock:user:{$userId}";
                        app('globalCache')->put($lockKey, [
                            'is_locked' => true,
                            'order_id' => $order->id,
                            'total' => $totalSerials,
                            'processed' => 0,
                            'progress' => 0,
                            'updated_at' => now()->toIso8601String(),
                        ], 300);

                        ProcessSalesOrderFulfillmentJob::dispatch($order->id, $tenantId, $userId);
                    }

                    $this->outboxService->record('SaleCompleted', [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'total_amount' => $order->total_amount,
                        'customer_id' => $order->customer_id,
                    ], 'SalesOrder', (string) $order->id);

                    event(new SaleCompletedEvent($order));
                }

                event(new SaleCreatedEvent($order));

                return $order;
            });
        } catch (\Throwable $e) {
            if ($lock !== null) {
                $lock->release();
            }

            throw $e;
        }
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'warehouse_id' => ['nullable', 'integer'],
            'exchange_return_id' => ['nullable', 'integer', 'exists:sales_returns,id'],
            'order_type' => ['nullable', 'string', 'in:pos,online,wholesale,retail'],
            'status' => ['nullable', 'string', 'in:draft,pending,confirmed,processing,completed'],
            'salesperson' => ['nullable', 'string', 'max:255'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'string', 'in:percentage,flat'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_rate' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string'],
            'payment_type' => ['nullable', 'string', 'in:full,partial,emi'],
            'bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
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
        $orderId = is_object($order) ? $order->id : $order;

        return redirect()
            ->route('sales-orders.show', $orderId)
            ->with('success', 'Sales Order created successfully.');
    }

    public function jsonResponse($order = null, $status = 201)
    {
        return response()->json([
            'message' => 'Sales Order created successfully.',
            'data' => is_object($order) ? $order->loadMissing(['customer', 'items.product', 'warehouse']) : $order,
        ], $status);
    }
}
