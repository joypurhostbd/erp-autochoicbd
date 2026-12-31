<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Hr\Services\CommissionService;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\BatchPricingService;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Inventory\Services\CompositeStockService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductWarranty;
use App\Modules\Sales\Contracts\PosRepositoryInterface;
use App\Modules\Sales\Dtos\PosCheckoutDto;
use App\Modules\Sales\Events\SaleCompletedEvent;
use App\Modules\Sales\Jobs\ProcessSalesOrderFulfillmentJob;
use App\Modules\Sales\Models\Coupon;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use App\Ship\Services\OutboxService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class PosCheckoutAction extends Action
{
    public function __construct(
        protected StockService $stockService,
        protected BatchService $batchService,
        protected BatchPricingService $batchPricingService,
        protected CompositeStockService $compositeStockService,
        protected ResourceLimitService $resourceLimitService,
        protected OutboxService $outboxService,
        protected PosRepositoryInterface $posRepository,
        protected CustomerService $customerService,
        protected CommissionService $commissionService,
    ) {}

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.serial_imei' => ['nullable', 'string'],
            'items.*.batch_number' => ['nullable', 'string'],
            'items.*.is_free_item' => ['nullable', 'boolean'],
            'items.*.free_item_reason' => ['nullable', 'string', 'max:255'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
            'discount_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_rate' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string'],
            'payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_type' => ['nullable', 'string', 'in:full,emi'],
            'emi_plan_id' => ['nullable', 'integer', 'exists:emi_plans,id'],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required_with:payments', 'string'],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0'],
            'payments.*.bank_id' => ['nullable', 'integer'],
            'payments.*.reference' => ['nullable', 'string'],
            'loyalty_points_used' => ['nullable', 'numeric', 'min:0'],
            'store_credit_used' => ['nullable', 'numeric', 'min:0'],
            'change_to_wallet' => ['nullable', 'numeric', 'min:0'],
            'coupon_code' => ['nullable', 'string'],
            'is_due_sale' => ['nullable', 'boolean'],
            'round_off_amount' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'salesperson_id' => ['nullable', 'integer', 'exists:users,id'],
            'exchange_return_id' => ['nullable', 'integer', 'exists:sales_returns,id'],
        ];
    }

    public function run(PosCheckoutDto $dto): array
    {
        $limitError = $this->resourceLimitService->getLimitError('orders');
        if ($limitError) {
            throw ValidationException::withMessages([
                'resource_limit' => [$limitError],
            ]);
        }

        return $this->transaction(function () use ($dto) {
            $warehouse = $this->posRepository->findWarehouse($dto->warehouse_id);
            if (! $warehouse) {
                throw ValidationException::withMessages([
                    'warehouse_id' => ['Selected warehouse does not exist.'],
                ]);
            }

            // Resolve active cash register session for this checkout
            $activeCashSessionId = CashRegisterSessionService::resolveActiveSessionId((int) $dto->warehouse_id, Auth::id());

            // Create sales order with retry mechanism for unique sequence
            $salesOrder = null;
            $orderAttributes = [
                'tenant_id' => tenant('id'),
                'customer_id' => $dto->customer_id ?: null,
                'warehouse_id' => $dto->warehouse_id,
                'order_type' => SalesOrder::TYPE_POS,
                'status' => SalesOrder::STATUS_DRAFT,
                'discount_rate' => (float) $dto->discount_rate,
                'tax_rate' => $dto->tax_rate > 0 ? (float) $dto->tax_rate : (float) Setting::getValue('default_tax_rate', 0),
                'loyalty_points_used' => (float) $dto->loyalty_points_used,
                'salesperson_id' => $dto->salesperson_id ?? Auth::id(),
                'notes' => $dto->notes,
                'created_by' => Auth::id(),
            ];

            if ($activeCashSessionId) {
                $orderAttributes['cash_register_session_id'] = $activeCashSessionId;
            }

            $attempts = 0;
            while (! $salesOrder && $attempts < 5) {
                try {
                    $orderAttributes['order_number'] = SalesOrder::generateOrderNumber(SalesOrder::TYPE_POS);
                    $salesOrder = $this->posRepository->createSalesOrder($orderAttributes);
                } catch (UniqueConstraintViolationException $e) {
                    $attempts++;
                    if ($attempts >= 5) {
                        throw $e;
                    }
                    usleep(100000); // 100ms backoff
                }
            }

            // Create order items
            $this->createOrderItems($salesOrder, $dto);

            // Reload items
            $salesOrder->load('items.product');

            // Calculate totals
            $salesOrder->calculateTotals();

            // Validate and apply loyalty points
            $this->processLoyaltyPoints($salesOrder, $dto);

            // Apply coupon if provided
            $this->processCoupon($salesOrder, $dto);

            // Recalculate after loyalty/coupon adjustments
            $salesOrder->calculateTotals();
            $appliedRoundOffAmount = round((float) ($salesOrder->round_off_amount ?? 0), 2);

            // Validate client-sent round-off matches server
            if ($dto->round_off_amount !== null) {
                $clientRoundOff = round(abs((float) $dto->round_off_amount), 2);
                if (abs($clientRoundOff - $appliedRoundOffAmount) > 0.01) {
                    throw ValidationException::withMessages([
                        'round_off_amount' => ['Invalid round off amount.'],
                    ]);
                }
            }

            // Calculate loyalty points earned
            if ($salesOrder->customer_id) {
                $salesOrder->loyalty_points_earned = $this->customerService->calculatePointsEarned((float) $salesOrder->total_amount);
                $salesOrder->is_loyalty_eligible = true;
            }

            // Process stock movements
            $itemBatchNumbers = $this->processStockMovements($salesOrder, $warehouse, $dto);

            // Update sold serials in strict 300-chunks
            $totalPosSerials = 0;
            foreach ($salesOrder->items as $item) {
                $serialImei = trim((string) ($item->serial_imei ?? ''));
                if ($serialImei !== '') {
                    $serials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialImei))));
                    if (! empty($serials)) {
                        $totalPosSerials += count($serials);
                        $chunks = array_chunk($serials, 300);
                        foreach ($chunks as $chunk) {
                            ProductSerial::query()->where('product_id', $item->product_id)
                                ->whereIn('serial_number', $chunk)
                                ->where('status', ProductSerial::STATUS_AVAILABLE)
                                ->where(function ($q) use ($salesOrder) {
                                    $q->where('warehouse_id', $salesOrder->warehouse_id)->orWhereNull('warehouse_id');
                                })
                                ->update([
                                    'status' => ProductSerial::STATUS_SOLD,
                                    'sales_order_item_id' => $item->id,
                                ]);
                        }
                    }
                }
            }

            if ($totalPosSerials > 300) {
                $tenantId = (string) tenant('id');
                $userId = Auth::id() ?: 0;
                $lockKey = "tenant:{$tenantId}:sales_lock:user:{$userId}";
                app('globalCache')->put($lockKey, [
                    'is_locked' => true,
                    'order_id' => $salesOrder->id,
                    'total' => $totalPosSerials,
                    'processed' => 0,
                    'progress' => 0,
                    'updated_at' => now()->toIso8601String(),
                ], 300);

                ProcessSalesOrderFulfillmentJob::dispatch($salesOrder->id, $tenantId, $userId);
            }

            // Handle wallet/store credit payment
            $storeCreditUsed = $this->processStoreCredit($salesOrder, $dto);

            // Handle change to wallet
            $this->processChangeToWallet($salesOrder, $dto);

            // Update customer loyalty points
            if ($salesOrder->customer_id) {
                $customer = $salesOrder->customer;
                if ($customer) {
                    $this->posRepository->updateCustomerLoyalty(
                        $customer,
                        (float) ($salesOrder->loyalty_points_earned ?? 0),
                        (float) ($salesOrder->loyalty_points_used ?? 0),
                        (float) $salesOrder->total_amount
                    );
                }
            }

            // Complete the order
            $this->posRepository->updateSalesOrder($salesOrder, [
                'status' => SalesOrder::STATUS_COMPLETED,
                'completed_at' => now(),
                'salesperson_id' => $dto->salesperson_id ?? Auth::id(),
            ]);

            // Calculate salesperson commission
            $this->commissionService->createForOrder($salesOrder);

            // Warranty registration
            $this->processWarranties($salesOrder);

            // Process return voucher exchange if applicable
            $exchangeCreditApplied = 0.0;
            if ($dto->exchange_return_id) {
                $exchangeCreditApplied = $this->processReturnExchange($salesOrder, $dto);
            }

            // Process payments (EMI or standard)
            $paymentType = $dto->payment_type;
            $isEmi = $paymentType === 'emi';

            if ($isEmi) {
                $this->processEmiPayment($salesOrder, $dto);
            } else {
                $this->processStandardPayments($salesOrder, $dto, $storeCreditUsed, $exchangeCreditApplied);
            }

            // Reload order with relationships
            $salesOrder->load(['customer', 'warehouse', 'items.product', 'payments', 'emiPlan', 'emiInstallments']);

            // Post to ledger (AFTER payments are processed and paid_amount is set)
            try {
                $salesOrder->postToLedger();
            } catch (\Throwable $e) {
                Log::error('Failed to post sales order to ledger', [
                    'sales_order_id' => $salesOrder->id,
                    'error' => $e->getMessage(),
                ]);
            }

            // Publish domain events
            $this->publishDomainEvents($salesOrder);

            // Build response payload with batch numbers per item
            $orderPayload = array_merge($salesOrder->toArray(), [
                'round_off_amount' => $appliedRoundOffAmount,
                'items' => $salesOrder->items->map(function ($orderItem) use ($itemBatchNumbers) {
                    $arr = $orderItem->toArray();
                    $arr['batch_numbers'] = $itemBatchNumbers[$orderItem->id] ?? [];

                    return $arr;
                })->all(),
            ]);

            // Calculate customer due summary
            $customerDueSummary = null;
            if ($salesOrder->customer) {
                $walletSummary = $this->customerService->getCustomerWalletSummary($salesOrder->customer->fresh());
                $currentOrderDue = (float) $salesOrder->due_amount;
                $totalDue = (float) ($walletSummary['total_due'] ?? 0);
                $previousDue = max(0.0, round($totalDue - $currentOrderDue, 2));

                $customerDueSummary = [
                    'previous_due' => $previousDue,
                    'invoice_due' => $currentOrderDue,
                    'total_due' => $totalDue,
                    'opening_due' => (float) ($walletSummary['opening_due'] ?? 0),
                    'store_credit_balance' => (float) ($walletSummary['store_credit_balance'] ?? 0),
                ];
            }

            return [
                'success' => true,
                'data' => [
                    'order' => $orderPayload,
                    'payments' => $salesOrder->payments,
                    'receipt' => [
                        'order_number' => $salesOrder->order_number,
                        'total' => (float) $salesOrder->total_amount,
                        'round_off' => $appliedRoundOffAmount,
                        'paid' => (float) $salesOrder->paid_amount,
                        'due' => (float) $salesOrder->due_amount,
                        'change' => max(0, (float) $salesOrder->paid_amount - (float) $salesOrder->total_amount),
                        'payment_method' => $salesOrder->payment_method,
                        'customer_due_summary' => $customerDueSummary,
                    ],
                    'customer_due_summary' => $customerDueSummary,
                ],
                'message' => 'POS Order completed successfully',
            ];
        });
    }

    protected function createOrderItems(SalesOrder $salesOrder, PosCheckoutDto $dto): void
    {
        $items = $dto->items;
        $orderWarehouse = $this->posRepository->findWarehouse($dto->warehouse_id);
        $customer = $this->posRepository->findCustomer($dto->customer_id);
        $customerGroup = $customer?->customer_group ?? 'retail';

        foreach ($items as $itemData) {
            $product = $this->posRepository->findProduct((int) $itemData['product_id']);
            if (! $product) {
                throw new InvalidArgumentException("Product with ID {$itemData['product_id']} not found.");
            }
            if (! $product->is_active) {
                throw ValidationException::withMessages([
                    'items' => ["Product '{$product->name}' is archived/inactive and cannot be checked out."],
                ]);
            }
            $isFreeItem = (bool) ($itemData['is_free_item'] ?? false);

            $productName = $this->compositeStockService->bundleDisplayName($product);
            $productSku = $product->sku;

            // Resolve variant for variable products
            $variant = null;
            $itemSerialImei = isset($itemData['serial_imei']) ? trim((string) $itemData['serial_imei']) : null;

            if ($product->is_variable) {
                $variantId = isset($itemData['variant_id']) && $itemData['variant_id'] !== '' && $itemData['variant_id'] !== null
                    ? (int) $itemData['variant_id']
                    : $this->batchPricingService->variantIdForSerialNumber($product, $itemSerialImei);
                $variant = $variantId ? $this->posRepository->findVariant($variantId) : null;

                if ($variant) {
                    $productName = $variant->name ?: $product->name;
                    $productSku = $variant->sku ?: ($product->sku.'-'.$variant->id);
                }
            }

            $itemQty = (float) ($itemData['quantity'] ?? 1);

            // Determine unit price
            if ($isFreeItem) {
                $unitPrice = 0.0;
            } elseif ($product->isComposite()) {
                $unitPrice = (float) $product->getPriceForCustomer($customerGroup, $itemQty);
            } else {
                $unitPrice = isset($itemData['unit_price'])
                    ? (float) $itemData['unit_price']
                    : (float) $this->batchPricingService->priceForCustomer(
                        $product,
                        $customerGroup,
                        $itemQty,
                        $orderWarehouse,
                        $itemSerialImei,
                        $variant?->id
                    );
            }

            // COGS from batch
            $unitCost = (float) ($this->batchPricingService->costForSerialNumber($product, $itemSerialImei)
                ?? $variant?->cost
                ?? ($product->cost_price ?? 0));

            $itemNotes = $itemData['notes'] ?? null;
            if ($isFreeItem) {
                $productName = $productName.' (FREE)';
            }

            $orderItem = $this->posRepository->createOrderItem([
                'tenant_id' => tenant('id'),
                'sales_order_id' => $salesOrder->id,
                'product_id' => $product->id,
                'variant_id' => $variant ? $variant->id : null,
                'product_name' => $productName,
                'product_sku' => $productSku,
                'quantity' => $itemQty,
                'unit_price' => $unitPrice,
                'unit_cost' => $unitCost,
                'cost_price' => $unitCost,
                'discount_rate' => $isFreeItem ? 0.0 : (float) ($itemData['discount_rate'] ?? 0),
                'serial_imei' => $itemSerialImei,
                'batch_number' => isset($itemData['batch_number']) ? trim((string) $itemData['batch_number']) : null,
                'is_free_item' => $isFreeItem,
                'free_item_reason' => $isFreeItem ? ($itemData['free_item_reason'] ?? null) : null,
                'notes' => $isFreeItem ? ($itemNotes ?: 'Free item') : $itemNotes,
            ]);

            // Mark serial/IMEI as sold
            if (! $isFreeItem && $itemSerialImei !== null && $itemSerialImei !== '') {
                $serials = array_filter(array_map('trim', explode(',', $itemSerialImei)));
                foreach ($serials as $serialNumber) {
                    if ($serialNumber === '') {
                        continue;
                    }

                    $this->posRepository->markSerialSold($product->id, $serialNumber, $orderItem->id, $dto->warehouse_id);
                }
            }
        }
    }

    protected function processLoyaltyPoints(SalesOrder $salesOrder, PosCheckoutDto $dto): void
    {
        $pointsUsed = (float) $dto->loyalty_points_used;
        if ($pointsUsed > 0 && $dto->customer_id) {
            $customer = $this->posRepository->findCustomer((int) $dto->customer_id);
            if ($customer) {
                $validation = $this->customerService->validatePointsRedemption(
                    $customer,
                    $pointsUsed,
                    (float) $salesOrder->total_amount
                );

                if (! $validation['valid']) {
                    throw ValidationException::withMessages([
                        'loyalty_points_used' => $validation['errors'],
                    ]);
                }

                $this->posRepository->updateSalesOrder($salesOrder, [
                    'loyalty_points_used' => $pointsUsed,
                ]);
            }
        }
    }

    protected function processCoupon(SalesOrder $salesOrder, PosCheckoutDto $dto): void
    {
        $couponCode = $dto->coupon_code ?? null;
        if (! $couponCode) {
            return;
        }

        $coupon = $this->posRepository->findCouponByCode($couponCode);
        if (! $coupon) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Coupon not found.'],
            ]);
        }

        $customer = $this->posRepository->findCustomer($dto->customer_id);
        $salesOrder->load('items.product');
        $validation = $coupon->validateForOrder($salesOrder, $customer, $salesOrder->id);

        if (! $validation['valid']) {
            throw ValidationException::withMessages([
                'coupon_code' => [$validation['message'] ?? 'This coupon cannot be applied to this order.'],
            ]);
        }

        $salesOrder->coupon_id = $coupon->id;
        $salesOrder->coupon_code = $coupon->code;
        $salesOrder->coupon_discount = $coupon->calculateDiscount($salesOrder);
        $salesOrder->calculateTotals();
        $coupon->incrementUsage();
    }

    protected function processStockMovements(SalesOrder $salesOrder, Warehouse $warehouse, PosCheckoutDto $dto): array
    {
        $itemBatchNumbers = [];

        foreach ($salesOrder->items as $item) {
            $product = $this->posRepository->findProduct((int) $item->product_id);
            if (! $product) {
                continue;
            }

            $itemQty = (float) $item->quantity;
            $unitPrice = (float) $item->unit_price;
            $isFreeItem = $unitPrice == 0.0 || str_contains((string) $item->product_name, '(FREE)');

            if ($product->isComposite()) {
                try {
                    $this->compositeStockService->processStockOut(
                        $salesOrder,
                        $item,
                        $warehouse,
                        $isFreeItem ? 'POS Sale (FREE)' : 'POS Sale'
                    );
                } catch (RuntimeException $e) {
                    throw ValidationException::withMessages([
                        'stock' => [$e->getMessage()],
                    ]);
                }
                $itemBatchNumbers[$item->id] = [];
            } elseif ($product->track_inventory) {
                $variant = null;
                if ($item->variant_id && $product->isVariable()) {
                    $variant = $this->posRepository->findVariant((int) $item->variant_id);
                }

                if ($variant) {
                    $unitCost = (float) ($variant->cost ?? $product->cost_price ?? 0);
                    try {
                        $this->stockService->decrementVariantStockForSale($variant, $warehouse, $itemQty);
                    } catch (RuntimeException $e) {
                        throw ValidationException::withMessages([
                            'stock' => [$e->getMessage()],
                        ]);
                    }
                    $itemBatchNumbers[$item->id] = [];
                    $this->posRepository->updateOrderItem($item, ['unit_cost' => $unitCost, 'batch_numbers' => null]);
                    $variant->refresh();
                } else {
                    $unitCost = (float) ($this->batchPricingService->costForSerialNumber($product, $item->serial_imei)
                        ?? $this->getProductCost($product, $warehouse, $itemQty));

                    $transactionNote = $isFreeItem
                        ? "POS Sale (FREE): {$salesOrder->order_number}"
                        : "POS Sale: {$salesOrder->order_number}";

                    $batchHolder = new \stdClass;
                    $batchHolder->consumedBatchNumbers = [];
                    $this->stockService->recordTransaction(
                        $product,
                        $warehouse,
                        StockLedger::TYPE_OUT,
                        $itemQty,
                        $unitCost,
                        SalesOrder::class,
                        $salesOrder->id,
                        $transactionNote,
                        null,
                        $batchHolder
                    );
                    $batchNumbers = $batchHolder->consumedBatchNumbers ?? [];
                    $itemBatchNumbers[$item->id] = $batchNumbers;
                    $this->posRepository->updateOrderItem($item, ['unit_cost' => $unitCost, 'batch_numbers' => $batchNumbers]);
                    $product->refresh();
                }
            } else {
                $itemBatchNumbers[$item->id] = [];
            }
        }

        return $itemBatchNumbers;
    }

    protected function processStoreCredit(SalesOrder $salesOrder, PosCheckoutDto $dto): float
    {
        $storeCreditUsed = 0.0;
        if (! $salesOrder->customer_id || (float) $dto->store_credit_used <= 0) {
            return $storeCreditUsed;
        }

        $customer = $salesOrder->customer;
        if (! $customer) {
            return $storeCreditUsed;
        }

        $customerService = $this->customerService;
        $requestedWalletPayment = (float) $dto->store_credit_used;
        $storeCreditBalance = (float) $customer->store_credit_balance;

        if ($requestedWalletPayment > $storeCreditBalance) {
            $refundOwed = (float) $customerService->getCustomerRefundOwedAmount($customer);
            $msg = 'Insufficient store credit for payment. You can use up to '.number_format($storeCreditBalance, 2).' BDT from store credit.';
            if ($refundOwed > 0) {
                $msg .= ' This customer has '.number_format($refundOwed, 2).' BDT refund to receive—add it as store credit from the customer page first.';
            }

            throw ValidationException::withMessages([
                'store_credit_used' => [$msg],
            ]);
        }

        $walletBalance = (float) $customerService->getCustomerWalletBalance($customer);
        if ($requestedWalletPayment > $walletBalance) {
            throw ValidationException::withMessages([
                'store_credit_used' => [
                    'Insufficient wallet balance. Available: '.number_format($walletBalance, 2).', Requested: '.number_format($requestedWalletPayment, 2),
                ],
            ]);
        }

        try {
            $customer->deductStoreCredit(
                $requestedWalletPayment,
                StoreCreditTransaction::TYPE_DEBIT,
                SalesOrder::class,
                $salesOrder->id,
                "POS Sale - Wallet Payment: {$salesOrder->order_number}"
            );
            $storeCreditUsed = $requestedWalletPayment;
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'store_credit_used' => ['Failed to use wallet payment: '.$e->getMessage()],
            ]);
        }

        return $storeCreditUsed;
    }

    protected function processChangeToWallet(SalesOrder $salesOrder, PosCheckoutDto $dto): void
    {
        $changeToWallet = (float) $dto->change_to_wallet;
        if ($changeToWallet <= 0 || ! $salesOrder->customer_id) {
            return;
        }

        $customer = $salesOrder->customer;
        if (! $customer) {
            return;
        }

        try {
            $customer->addStoreCredit(
                $changeToWallet,
                StoreCreditTransaction::TYPE_CREDIT,
                SalesOrder::class,
                $salesOrder->id,
                "POS change added to wallet for order {$salesOrder->order_number}"
            );
        } catch (\Exception $e) {
            Log::error('Failed to add change to wallet', [
                'order_id' => $salesOrder->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function processEmiPayment(SalesOrder $salesOrder, PosCheckoutDto $dto): void
    {
        $downPayment = (float) $dto->down_payment;
        $totalAmount = (float) $salesOrder->total_amount;

        if ($downPayment >= $totalAmount) {
            throw ValidationException::withMessages([
                'down_payment' => ['Down payment must be less than total amount.'],
            ]);
        }

        $this->posRepository->updateSalesOrder($salesOrder, [
            'payment_type' => 'emi',
            'emi_plan_id' => $dto->emi_plan_id,
            'down_payment' => $downPayment,
            'payment_method' => 'emi',
            'paid_amount' => $downPayment,
        ]);

        $salesOrder->createEmiInstallments();

        if ($downPayment > 0) {
            $payMethod = $dto->payment_method && in_array($dto->payment_method, [
                Payment::METHOD_CASH,
                Payment::METHOD_CARD,
                Payment::METHOD_BKASH,
                Payment::METHOD_NAGAD,
                Payment::METHOD_ROCKET,
                Payment::METHOD_BANK,
            ], true) ? $dto->payment_method : Payment::METHOD_CASH;

            $this->recordPosPayment($salesOrder, [
                'payment_method' => $payMethod,
                'bank_id' => $dto->bank_id ?? null,
                'amount' => $downPayment,
                'status' => Payment::STATUS_COMPLETED,
                'notes' => "Down payment for EMI – {$salesOrder->order_number}",
                'paid_at' => now(),
                'processed_by' => Auth::id(),
            ]);
        }

        $salesOrder->calculateTotals();
    }

    /**
     * Record a POS payment with uniform tenant and cash register session binding.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function recordPosPayment(SalesOrder $salesOrder, array $attributes): Payment
    {
        $payload = [
            'tenant_id' => tenant('id'),
            'sales_order_id' => $salesOrder->id,
        ];

        if (! empty($salesOrder->cash_register_session_id)) {
            $payload['cash_register_session_id'] = $salesOrder->cash_register_session_id;
        }

        return $this->posRepository->createPaymentRecord(array_merge($payload, $attributes));
    }

    protected function processStandardPayments(SalesOrder $salesOrder, PosCheckoutDto $dto, float $storeCreditUsed, float $exchangeCreditApplied = 0.0): void
    {
        $totalPaid = $storeCreditUsed + $exchangeCreditApplied;
        $primaryPaymentMethod = (string) $dto->payment_method;

        // Create payment record for wallet payment if used
        if ($storeCreditUsed > 0) {
            $this->recordPosPayment($salesOrder, [
                'payment_method' => Payment::METHOD_STORE_CREDIT,
                'amount' => $storeCreditUsed,
                'status' => Payment::STATUS_COMPLETED,
                'paid_at' => now(),
                'notes' => "Wallet payment used for order {$salesOrder->order_number}",
            ]);
        }

        // Multiple payment methods
        if (! empty($dto->payments) && is_array($dto->payments)) {
            $payments = [];
            foreach ($dto->payments as $paymentData) {
                if (($paymentData['method'] ?? '') === 'store_credit') {
                    continue;
                }

                $rawAmount = (float) ($paymentData['amount'] ?? 0);
                if ($rawAmount <= 0) {
                    continue;
                }

                $remainingDue = max(0.0, (float) $salesOrder->total_amount - $totalPaid);
                $isCash = ($paymentData['method'] ?? '') === Payment::METHOD_CASH;

                // If customer tenders more cash than remaining due, cap settled amount to remaining due and record change
                $settledAmount = $rawAmount;
                $changeAmount = 0.0;
                if ($isCash && ! $dto->is_due_sale && $rawAmount > $remainingDue && $remainingDue > 0) {
                    $settledAmount = $remainingDue;
                    $changeAmount = $rawAmount - $remainingDue;
                } elseif (! $isCash && ! $dto->is_due_sale && $rawAmount > $remainingDue && $remainingDue > 0) {
                    $settledAmount = min($rawAmount, $remainingDue);
                }

                $notes = isset($paymentData['notes']) ? (string) $paymentData['notes'] : null;
                if ($changeAmount > 0) {
                    $changeNote = 'Tendered: '.number_format($rawAmount, 2).' BDT, Change: '.number_format($changeAmount, 2).' BDT';
                    $notes = $notes ? $notes.' ('.$changeNote.')' : $changeNote;
                }

                $payment = $this->recordPosPayment($salesOrder, [
                    'bank_id' => isset($paymentData['bank_id']) ? (int) $paymentData['bank_id'] : null,
                    'payment_method' => (string) $paymentData['method'],
                    'amount' => $settledAmount,
                    'reference_number' => isset($paymentData['reference']) ? (string) $paymentData['reference'] : null,
                    'status' => Payment::STATUS_COMPLETED,
                    'paid_at' => now(),
                    'notes' => $notes,
                ]);
                $payments[] = $payment;
                $totalPaid += $payment->amount;

                if ($primaryPaymentMethod === 'mixed' || ($totalPaid === $payment->amount && $payment->payment_method !== 'cash')) {
                    $primaryPaymentMethod = $payment->payment_method;
                }
            }

            if (empty($payments) && $storeCreditUsed === 0.0 && $exchangeCreditApplied === 0.0) {
                $rawAmount = (float) $dto->payment_amount;
                $settledAmount = ! $dto->is_due_sale && $rawAmount > (float) $salesOrder->total_amount
                    ? (float) $salesOrder->total_amount
                    : $rawAmount;
                $notes = null;
                if ($rawAmount > $settledAmount) {
                    $notes = 'Tendered: '.number_format($rawAmount, 2).' BDT, Change: '.number_format($rawAmount - $settledAmount, 2).' BDT';
                }

                $payment = $this->recordPosPayment($salesOrder, [
                    'payment_method' => $primaryPaymentMethod === 'mixed' ? 'cash' : $primaryPaymentMethod,
                    'amount' => $settledAmount,
                    'status' => Payment::STATUS_COMPLETED,
                    'paid_at' => now(),
                    'notes' => $notes,
                ]);
                $totalPaid += $payment->amount;
            } elseif (
                ($storeCreditUsed > 0 || $exchangeCreditApplied > 0)
                && $totalPaid < (float) $salesOrder->total_amount
                && empty($payments)
                && ! $dto->is_due_sale
            ) {
                $remainingAmount = (float) $salesOrder->total_amount - $totalPaid;
                if ($remainingAmount > 0 && (float) $dto->payment_amount > 0) {
                    $paidDifference = min($remainingAmount, (float) $dto->payment_amount);
                    $payment = $this->recordPosPayment($salesOrder, [
                        'payment_method' => $primaryPaymentMethod === 'mixed' ? 'cash' : ($primaryPaymentMethod === Payment::METHOD_STORE_CREDIT ? 'cash' : $primaryPaymentMethod),
                        'amount' => $paidDifference,
                        'status' => Payment::STATUS_COMPLETED,
                        'paid_at' => now(),
                    ]);
                    $totalPaid += $payment->amount;
                    $primaryPaymentMethod = 'mixed';
                }
            }
        } else {
            // Single payment method
            $prePaid = $storeCreditUsed + $exchangeCreditApplied;
            if ($prePaid < (float) $salesOrder->total_amount) {
                $remainingAmount = (float) $salesOrder->total_amount - $prePaid;

                if ($remainingAmount > 0 && (float) $dto->payment_amount > 0 && ! $dto->is_due_sale) {
                    $rawAmount = (float) $dto->payment_amount;
                    $paidDifference = min($remainingAmount, $rawAmount);
                    $notes = null;
                    if ($rawAmount > $paidDifference) {
                        $notes = 'Tendered: '.number_format($rawAmount, 2).' BDT, Change: '.number_format($rawAmount - $paidDifference, 2).' BDT';
                    }

                    $payment = $this->recordPosPayment($salesOrder, [
                        'payment_method' => $primaryPaymentMethod === 'mixed' ? 'cash' : ($primaryPaymentMethod === Payment::METHOD_STORE_CREDIT ? 'cash' : $primaryPaymentMethod),
                        'amount' => $paidDifference,
                        'status' => Payment::STATUS_COMPLETED,
                        'paid_at' => now(),
                        'notes' => $notes,
                    ]);
                    $totalPaid += $payment->amount;

                    if ($prePaid > 0) {
                        $primaryPaymentMethod = 'mixed';
                    }
                }
            }
        }

        // Update primary payment method based on wallet usage or exchange credit
        if (($storeCreditUsed > 0 || $exchangeCreditApplied > 0) && $totalPaid === ($storeCreditUsed + $exchangeCreditApplied) && empty($dto->payments)) {
            $primaryPaymentMethod = Payment::METHOD_STORE_CREDIT;
        } elseif (($storeCreditUsed > 0 || $exchangeCreditApplied > 0) && $totalPaid > ($storeCreditUsed + $exchangeCreditApplied)) {
            $primaryPaymentMethod = 'mixed';
        }

        // Handle due sales (credit sales)
        $isDueSale = $dto->is_due_sale
            || ($dto->payment_method === 'due' || $dto->payment_method === 'credit')
            || ($totalPaid < (float) $salesOrder->total_amount && $dto->customer_id);

        if ($isDueSale && $dto->customer_id) {
            $primaryPaymentMethod = 'credit';
            $salesOrder->payment_method = 'credit';
            $salesOrder->payment_status = $totalPaid > 0 ? 'partial' : 'pending';
        } else {
            $salesOrder->payment_method = $primaryPaymentMethod === 'mixed' ? 'mixed' : $primaryPaymentMethod;
        }

        // Update sales order payment info
        $finalPaidAmount = (float) $salesOrder->paid_amount + $totalPaid;
        if (! $dto->is_due_sale && $finalPaidAmount > (float) $salesOrder->total_amount) {
            $finalPaidAmount = (float) $salesOrder->total_amount;
        }

        $this->posRepository->updateSalesOrder($salesOrder, [
            'paid_amount' => $finalPaidAmount,
            'payment_method' => $salesOrder->payment_method,
            'payment_status' => $salesOrder->payment_status,
        ]);
        $salesOrder->calculateTotals();
    }

    protected function processWarranties(SalesOrder $salesOrder): void
    {
        $salesOrder->load('items.product');
        $warrantyStart = Carbon::today();

        foreach ($salesOrder->items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }

            $warrantyStr = trim((string) ($product->warranty ?? ''));
            if ($warrantyStr === '') {
                continue;
            }

            $endDate = $this->parseWarrantyEndDate($warrantyStr, $warrantyStart);
            $this->posRepository->createWarrantyRecord([
                'tenant_id' => tenant('id'),
                'product_id' => $product->id,
                'sales_order_id' => $salesOrder->id,
                'sales_order_item_id' => $item->id,
                'customer_id' => $salesOrder->customer_id,
                'product_name' => $item->product_name ?? $product->name,
                'warranty_type' => $warrantyStr,
                'start_date' => $warrantyStart,
                'end_date' => $endDate,
                'serial_imei' => $item->serial_imei,
                'status' => $endDate->isPast() ? ProductWarranty::STATUS_EXPIRED : ProductWarranty::STATUS_ACTIVE,
            ]);
        }
    }

    protected function parseWarrantyEndDate(string $warranty, Carbon $startDate): Carbon
    {
        $warranty = strtolower(trim($warranty));

        if (preg_match('/(\d+)\s*year/', $warranty, $m)) {
            return $startDate->copy()->addYears((int) $m[1]);
        }

        if (preg_match('/(\d+)\s*month/', $warranty, $m)) {
            return $startDate->copy()->addMonths((int) $m[1]);
        }

        if (preg_match('/(\d+)\s*day/', $warranty, $m)) {
            return $startDate->copy()->addDays((int) $m[1]);
        }

        return $startDate->copy()->addYear();
    }

    protected function getProductCost(Product $product, Warehouse $warehouse, float $quantity): float
    {
        if ($product->isComposite()) {
            return (float) ($product->cost_price ?? 0);
        }

        return (float) $this->stockService->getUnitCostForQuantity($product, $warehouse, $quantity);
    }

    protected function publishDomainEvents(SalesOrder $salesOrder): void
    {
        try {
            // Immediate real-time double-entry ledger posting
            if (class_exists(SalesAccountingService::class)) {
                app(SalesAccountingService::class)->postSalesOrder($salesOrder);
            }

            event(new SaleCompletedEvent($salesOrder));

            $this->outboxService->record(
                eventType: 'SaleCompletedEvent',
                aggregateType: 'SalesOrder',
                aggregateId: (string) $salesOrder->id,
                payload: [
                    'order_id' => $salesOrder->id,
                    'order_number' => $salesOrder->order_number,
                    'total_amount' => (float) $salesOrder->total_amount,
                    'paid_amount' => (float) $salesOrder->paid_amount,
                    'due_amount' => (float) $salesOrder->due_amount,
                    'customer_id' => $salesOrder->customer_id,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('POS double-entry / outbox event failed', [
                'order_id' => $salesOrder->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function processReturnExchange(SalesOrder $salesOrder, PosCheckoutDto $dto): float
    {
        if (! $dto->exchange_return_id) {
            return 0.0;
        }

        return app(SettleSalesReturnExchangeAction::class)->execute($salesOrder, $dto->exchange_return_id);
    }
}
