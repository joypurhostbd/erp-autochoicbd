<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Dtos\CreatePurchaseOrderDto;
use App\Modules\Purchase\Events\PurchasePaymentRecordedEvent;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Services\PurchaseAccountingService;
use App\Modules\Purchase\Services\PurchasePricingCalculator;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CreatePurchaseOrderAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
        protected ProductRepositoryInterface $productRepository,
        protected ?BankingRepositoryInterface $bankingRepository = null,
        protected ?PurchasePricingCalculator $pricingCalculator = null,
    ) {}

    public function run(CreatePurchaseOrderDto $dto): PurchaseOrder
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('purchase_orders');
            if ($limitError) {
                throw new RuntimeException($limitError);
            }
        }

        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;
            $poNumber = $dto->po_number ?: $this->purchaseRepository->generatePONumber();

            $itemsData = [];
            $calculatedGrossSubtotal = 0.0;
            $calculatedItemDiscounts = 0.0;
            $calculatedItemTaxes = 0.0;

            if (! empty($dto->items)) {
                foreach ($dto->items as $itemData) {
                    $product = $this->productRepository->findById($itemData['product_id'] ?? null);
                    if (! $product) {
                        continue;
                    }

                    if (! $product->is_active) {
                        throw new \InvalidArgumentException("Product '{$product->name}' is archived/inactive and cannot be added to a new purchase order.");
                    }

                    $variantId = null;
                    if ($product->isVariable()) {
                        $variantId = ! empty($itemData['variant_id']) ? (int) $itemData['variant_id'] : 0;
                        if ($variantId <= 0) {
                            throw new \InvalidArgumentException("Please select a variant for '{$product->name}'.");
                        }
                        $variantExists = ProductVariant::where('id', $variantId)
                            ->where('product_id', $product->id)
                            ->exists();
                        if (! $variantExists) {
                            throw new \InvalidArgumentException("Invalid variant selected for '{$product->name}'.");
                        }
                    }

                    $qty = (float) ($itemData['quantity'] ?? 1);
                    $unitCost = isset($itemData['unit_cost']) && $itemData['unit_cost'] !== '' && $itemData['unit_cost'] !== null
                        ? (float) $itemData['unit_cost']
                        : (float) $product->cost_price;

                    $lineSubtotal = round($qty * $unitCost, 2);
                    $lineDiscountRate = min(100, max(0, (float) ($itemData['discount_rate'] ?? 0)));
                    $lineDiscountAmount = isset($itemData['discount_amount']) && (float) $itemData['discount_amount'] > 0
                        ? min($lineSubtotal, max(0, (float) $itemData['discount_amount']))
                        : round(($lineSubtotal * $lineDiscountRate) / 100, 2);

                    $taxable = max(0, $lineSubtotal - $lineDiscountAmount);
                    $lineTaxRate = min(100, max(0, (float) ($itemData['tax_rate'] ?? 0)));
                    $lineTaxAmount = isset($itemData['tax_amount']) && (float) $itemData['tax_amount'] > 0
                        ? max(0, (float) $itemData['tax_amount'])
                        : round(($taxable * $lineTaxRate) / 100, 2);

                    $lineTotal = round($taxable + $lineTaxAmount, 2);

                    $calculatedGrossSubtotal += $lineSubtotal;
                    $calculatedItemDiscounts += $lineDiscountAmount;
                    $calculatedItemTaxes += $lineTaxAmount;

                    $pricingCalculator = $this->pricingCalculator ?? app(PurchasePricingCalculator::class);
                    $rawSellingPrice = PurchasePricingCalculator::parseNullableFloat($itemData['selling_price'] ?? null);
                    $rawProfitMargin = PurchasePricingCalculator::parseNullableFloat($itemData['profit_margin'] ?? null);
                    $resolvedPricing = $pricingCalculator->resolveLinePricing($unitCost, $rawSellingPrice, $rawProfitMargin);

                    $rowPayload = [
                        'tenant_id' => $tenantId,
                        'product_id' => $product->id,
                        'variant_id' => $variantId,
                        'product_name' => $product->name,
                        'quantity' => $qty,
                        'quantity_received' => 0,
                        'unit_cost' => $unitCost,
                        'selling_price' => $resolvedPricing['selling_price'],
                        'wholesale_selling_price' => isset($itemData['wholesale_selling_price']) && $itemData['wholesale_selling_price'] !== '' && $itemData['wholesale_selling_price'] !== null ? (float) $itemData['wholesale_selling_price'] : null,
                        'discount_rate' => $lineDiscountRate,
                        'discount_amount' => $lineDiscountAmount,
                        'tax_rate' => $lineTaxRate,
                        'tax_amount' => $lineTaxAmount,
                        'subtotal' => $lineSubtotal,
                        'total' => $lineTotal,
                        'total_amount' => $lineTotal,
                        'notes' => $itemData['notes'] ?? null,
                        'serial_imei' => $itemData['serial_imei'] ?? null,
                    ];

                    if (PurchasePricingCalculator::tableHasProfitMarginColumn('purchase_order_items')) {
                        $rowPayload['profit_margin'] = $resolvedPricing['profit_margin'];
                    }

                    $itemsData[] = $rowPayload;
                }
            }

            // Order level calculations
            $discountType = in_array($dto->discount_type, ['flat', 'percentage'], true) ? $dto->discount_type : 'flat';
            $rawDiscountAmount = (float) ($dto->discount_amount ?? 0);
            $orderDiscountRate = (float) ($dto->discount_rate ?? 0);
            $netBeforeOrderDiscount = max(0, $calculatedGrossSubtotal - $calculatedItemDiscounts);

            if ($discountType === 'percentage') {
                $orderDiscountRate = min(100, max(0, $rawDiscountAmount > 0 ? $rawDiscountAmount : $orderDiscountRate));
                $orderDiscountAmount = round(($netBeforeOrderDiscount * $orderDiscountRate) / 100, 2);
            } else {
                $orderDiscountRate = 0.0;
                $orderDiscountAmount = min($netBeforeOrderDiscount, max(0, $rawDiscountAmount));
            }

            $orderTaxRate = min(100, max(0, (float) ($dto->tax_rate ?? 0)));
            $orderTaxAmount = (float) ($dto->tax_amount ?? 0);
            if ($orderTaxRate > 0 && $orderTaxAmount <= 0) {
                $netTaxable = max(0, $calculatedGrossSubtotal - $calculatedItemDiscounts - $orderDiscountAmount);
                $orderTaxAmount = round(($netTaxable * $orderTaxRate) / 100, 2);
            }

            $totalTaxAmount = $calculatedItemTaxes + $orderTaxAmount;
            $shippingCost = max(0, (float) ($dto->shipping_cost ?? 0));
            $grandTotal = max(0, round($calculatedGrossSubtotal - $calculatedItemDiscounts - $orderDiscountAmount + $totalTaxAmount + $shippingCost, 2));
            $paid = max(0, (float) ($dto->paid_amount ?? 0));

            if ($paid > $grandTotal + 0.01) {
                throw new RuntimeException("Advance paid amount ({$paid}) cannot exceed order grand total ({$grandTotal}).");
            }

            $due = max(0, round($grandTotal - $paid, 2));

            $orderData = [
                'tenant_id' => $tenantId,
                'supplier_id' => $dto->supplier_id,
                'warehouse_id' => $dto->warehouse_id,
                'po_number' => $poNumber,
                'order_date' => $dto->order_date ?? now(),
                'expected_delivery_date' => $dto->expected_delivery_date,
                'payment_due_date' => $dto->payment_due_date,
                'is_recurring' => (bool) $dto->is_recurring,
                'next_renewal_date' => $dto->next_renewal_date,
                'status' => $dto->status ?? PurchaseOrder::STATUS_PENDING,
                'subtotal' => $calculatedGrossSubtotal,
                'tax_rate' => $orderTaxRate,
                'tax_amount' => $totalTaxAmount,
                'discount_type' => $discountType,
                'discount_rate' => $orderDiscountRate,
                'discount_amount' => $orderDiscountAmount,
                'shipping_cost' => $shippingCost,
                'total_amount' => $grandTotal,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'notes' => $dto->notes,
                'terms' => $dto->terms,
                'created_by' => Auth::id(),
            ];

            $po = $this->purchaseRepository->createOrderWithItems($orderData, $itemsData);

            if ($paid > 0) {
                $method = $dto->payment_method ?: 'cash';
                $bankId = $dto->payment_bank_id;

                if ($method !== 'cash' && empty($bankId)) {
                    if (in_array($method, ['bank_transfer', 'card'])) {
                        throw new RuntimeException('Please select a bank account for '.ucfirst(str_replace('_', ' ', $method)).'.');
                    }
                }

                if ($method === 'cash') {
                    $currency = Setting::getValue('currency', 'BDT');
                    $cashBalance = 0.0;
                    if (interface_exists(AccountingRepositoryInterface::class)) {
                        try {
                            $walletKpi = app(AccountingRepositoryInterface::class)->getWalletKpiData();
                            $cashBalance = (float) ($walletKpi['total_cash_balance'] ?? 0);
                        } catch (\Throwable $e) {
                            $mainCash = LedgerAccount::getPrimaryCashAccount();
                            $cashBalance = $mainCash ? (float) $mainCash->current_balance : 0.0;
                        }
                    }

                    if ($cashBalance < $paid) {
                        throw new RuntimeException(
                            'Insufficient cash balance in Store Cash on Hand. Available: '.number_format($cashBalance, 2)." {$currency}. Required: ".number_format($paid, 2)." {$currency}."
                        );
                    }
                } elseif ($bankId !== null) {
                    $bankingRepo = $this->bankingRepository ?? app(BankingRepositoryInterface::class);
                    $bank = $bankingRepo->lockBankForUpdate($bankId);
                    if (! $bank) {
                        throw new RuntimeException('Selected bank account is not available.');
                    }

                    $bankBalance = (float) ($bank->opening_balance ?? 0);
                    if ($bankBalance < $paid) {
                        $currency = Setting::getValue('currency', 'BDT');
                        throw new RuntimeException(
                            "Insufficient bank balance in {$bank->name}. Available: ".number_format($bankBalance, 2)." {$currency}"
                        );
                    }

                    $bankingRepo->decrementBankBalance($bank, $paid);
                }

                $paymentNumber = 'POP-'.date('Ymd').'-'.sprintf('%04d', $po->id);
                $payment = $this->purchaseRepository->createPayment([
                    'tenant_id' => $tenantId,
                    'purchase_order_id' => $po->id,
                    'payment_number' => $paymentNumber,
                    'amount' => $paid,
                    'payment_method' => $method,
                    'status' => PurchaseOrderPayment::STATUS_COMPLETED,
                    'reference_number' => $dto->payment_reference ?: $po->po_number,
                    'notes' => 'Initial payment upon PO creation',
                    'paid_at' => now(),
                    'processed_by' => Auth::id(),
                ]);

                if (class_exists(PurchaseAccountingService::class)) {
                    try {
                        app(PurchaseAccountingService::class)->postPurchasePayment($payment);
                    } catch (\Throwable $e) {
                        Log::warning('Initial PO payment ledger posting failed: '.$e->getMessage());
                    }
                }

                event(new PurchasePaymentRecordedEvent($payment, $po));
            }

            return $po;
        });
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'order_date' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'payment_due_date' => ['nullable', 'date'],
            'is_recurring' => ['nullable', 'boolean'],
            'next_renewal_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'in:pending,draft'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'string', 'in:flat,percentage'],
            'discount_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.profit_margin' => PurchasePricingCalculator::validationRule(),
            'items.*.selling_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.wholesale_selling_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string'],
            'items.*.serial_imei' => ['nullable', 'string'],
        ];
    }

    public function htmlResponse($po = null)
    {
        $id = $po instanceof PurchaseOrder ? $po->id : $po;

        return redirect()
            ->route('purchase-orders.show', $id)
            ->with('success', 'Purchase Order created successfully.');
    }

    public function jsonResponse($po = null, $status = 201)
    {
        return response()->json([
            'message' => 'Purchase Order created successfully.',
            'data' => $po->loadMissing(['supplier', 'items.product', 'warehouse']),
        ], $status);
    }
}
