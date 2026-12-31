<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Dtos\UpdatePurchaseOrderDto;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Services\PurchasePricingCalculator;
use App\Ship\Abstracts\Actions\Action;
use RuntimeException;

class UpdatePurchaseOrderAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
        protected ProductRepositoryInterface $productRepository,
        protected ?PurchasePricingCalculator $pricingCalculator = null,
    ) {}

    public function run(PurchaseOrder $po, UpdatePurchaseOrderDto $dto): PurchaseOrder
    {
        if (! in_array($po->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_PENDING], true)) {
            throw new RuntimeException("Cannot edit purchase order with status: {$po->status}");
        }

        return $this->transaction(function () use ($po, $dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;
            $data = $dto->onlyChanged();

            $itemsData = null;
            $calculatedGrossSubtotal = (float) $po->subtotal;
            $calculatedItemDiscounts = 0.0;
            $calculatedItemTaxes = 0.0;

            if ($dto->items !== null) {
                $itemsData = [];
                $calculatedGrossSubtotal = 0.0;

                foreach ($dto->items as $itemData) {
                    $product = $this->productRepository->findById($itemData['product_id'] ?? null);
                    if (! $product) {
                        continue;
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
                        'variant_id' => ! empty($itemData['variant_id']) ? (int) $itemData['variant_id'] : null,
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

                $data['subtotal'] = $calculatedGrossSubtotal;
            }

            // Order level calculations
            $discountType = isset($data['discount_type']) && in_array($data['discount_type'], ['flat', 'percentage'], true)
                ? $data['discount_type']
                : ($po->discount_type ?: 'flat');
            $rawDiscountAmount = (float) (array_key_exists('discount_amount', $data) ? $data['discount_amount'] : ($po->discount_amount ?? 0));
            $orderDiscountRate = (float) (array_key_exists('discount_rate', $data) ? $data['discount_rate'] : ($po->discount_rate ?? 0));
            $netBeforeOrderDiscount = max(0, $calculatedGrossSubtotal - $calculatedItemDiscounts);

            if ($discountType === 'percentage') {
                $orderDiscountRate = min(100, max(0, $rawDiscountAmount > 0 ? $rawDiscountAmount : $orderDiscountRate));
                $orderDiscountAmount = round(($netBeforeOrderDiscount * $orderDiscountRate) / 100, 2);
            } else {
                $orderDiscountRate = 0.0;
                $orderDiscountAmount = min($netBeforeOrderDiscount, max(0, $rawDiscountAmount));
            }

            $data['discount_type'] = $discountType;
            $data['discount_rate'] = $orderDiscountRate;
            $data['discount_amount'] = $orderDiscountAmount;

            $orderTaxRate = min(100, max(0, (float) (array_key_exists('tax_rate', $data) ? $data['tax_rate'] : ($po->tax_rate ?? 0))));
            $orderTaxAmount = 0.0;
            if ($orderTaxRate > 0) {
                $netTaxable = max(0, $calculatedGrossSubtotal - $calculatedItemDiscounts - $orderDiscountAmount);
                $orderTaxAmount = round(($netTaxable * $orderTaxRate) / 100, 2);
            }

            $totalTaxAmount = $calculatedItemTaxes + $orderTaxAmount;
            $data['tax_rate'] = $orderTaxRate;
            $data['tax_amount'] = $totalTaxAmount;

            $shippingCost = max(0, (float) (array_key_exists('shipping_cost', $data) ? $data['shipping_cost'] : ($po->shipping_cost ?? 0)));
            $data['shipping_cost'] = $shippingCost;

            $grandTotal = max(0, round($calculatedGrossSubtotal - $calculatedItemDiscounts - $orderDiscountAmount + $totalTaxAmount + $shippingCost, 2));
            $paid = max(0, (float) (array_key_exists('paid_amount', $data) ? $data['paid_amount'] : ($po->paid_amount ?? 0)));
            $due = max(0, round($grandTotal - $paid, 2));

            $data['total_amount'] = $grandTotal;
            $data['paid_amount'] = $paid;
            $data['due_amount'] = $due;

            return $this->purchaseRepository->updateOrderWithItems($po, $data, $itemsData);
        });
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['sometimes', 'integer', 'exists:suppliers,id'],
            'warehouse_id' => ['nullable', 'integer'],
            'order_date' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'string', 'in:flat,percentage'],
            'discount_rate' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.profit_margin' => PurchasePricingCalculator::validationRule(),
            'items.*.selling_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.wholesale_selling_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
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
            ->with('success', 'Purchase Order updated successfully.');
    }

    public function jsonResponse($po = null, $status = 200)
    {
        return response()->json([
            'message' => 'Purchase Order updated successfully.',
            'data' => $po->loadMissing(['supplier', 'items.product']),
        ]);
    }
}
