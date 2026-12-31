<?php

namespace App\Modules\Sales\Services;

use App\Modules\Inventory\Services\BatchPricingService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Settings\Models\Setting;
use Illuminate\Validation\ValidationException;

class SalesOrderDiscountValidationService
{
    public const BELOW_COST_MESSAGE = 'Discount cannot exceed the available profit margin. This discount would result in selling below the cost price.';

    /**
     * Resolve unit cost for a sales order line (matches buildSalesOrderItemRow logic).
     */
    public function resolveUnitCost(
        Product $product,
        ?ProductVariant $variant = null,
        ?string $serialImei = null,
        ?string $batchNumber = null
    ): float {
        $batchPricing = app(BatchPricingService::class);

        if (! empty($serialImei)) {
            $cost = $batchPricing->costForSerialNumber($product, $serialImei);
            if ($cost !== null) {
                return (float) $cost;
            }
        }

        if (! empty($batchNumber)) {
            $firstBatch = trim(explode(',', $batchNumber)[0]);
            $cost = $batchPricing->costForBatchNumber($product, $firstBatch, null, $variant?->id);
            if ($cost !== null) {
                return (float) $cost;
            }
        }

        if ($variant) {
            return (float) ($variant->cost ?? $product->cost_price ?? 0);
        }

        return (float) ($product->cost_price ?? 0);
    }

    /**
     * Resolve unit price for validation (matches buildSalesOrderItemRow logic).
     */
    public function resolveUnitPrice(Product $product, array $itemData, ?ProductVariant $variant = null, ?string $orderType = null): float
    {
        $unitPrice = isset($itemData['unit_price']) && $itemData['unit_price'] !== '' && $itemData['unit_price'] !== null
            ? (float) $itemData['unit_price']
            : null;

        if ($variant) {
            if ($unitPrice === null) {
                if ($orderType === 'wholesale') {
                    return $variant->getEffectiveWholesalePrice($product);
                }

                return (float) $variant->price;
            }

            return $unitPrice;
        }

        if ($unitPrice === null) {
            if ($orderType === 'wholesale') {
                return $product->getEffectiveWholesalePrice();
            }

            return (float) $product->selling_price;
        }

        return $unitPrice;
    }

    /**
     * @return array{unit_price: float, unit_cost: float, quantity: int, discount_rate: float, subtotal: float, discount_amount: float, net_amount: float, total_cost: float, max_discount_amount: float, max_discount_rate: float}
     */
    public function lineEconomics(Product $product, array $itemData, ?string $orderType = null): array
    {
        $variantId = isset($itemData['variant_id']) ? (int) $itemData['variant_id'] : 0;
        $variant = null;
        if ($product->is_variable && $variantId > 0) {
            $variant = ProductVariant::where('id', $variantId)->where('product_id', $product->id)->first();
        }

        $serialImei = isset($itemData['serial_imei']) ? (string) $itemData['serial_imei'] : null;
        $batchNumber = isset($itemData['batch_number'])
            ? (string) $itemData['batch_number']
            : (isset($itemData['batch_numbers'][0]) ? (string) $itemData['batch_numbers'][0] : null);

        $unitPrice = $this->resolveUnitPrice($product, $itemData, $variant, $orderType);
        $unitCost = $this->resolveUnitCost($product, $variant, $serialImei, $batchNumber);
        $quantity = max(1, (int) ($itemData['quantity'] ?? 1));
        $discountRate = max(0, (float) ($itemData['discount_rate'] ?? 0));

        $subtotal = round($quantity * $unitPrice, 2);
        $discountAmount = round(($subtotal * $discountRate) / 100, 2);
        $netAmount = round($subtotal - $discountAmount, 2);
        $totalCost = round($quantity * $unitCost, 2);
        $maxProfit = round(max(0, $subtotal - $totalCost), 2);
        $maxDiscountRate = $unitPrice > 0 && $unitPrice > $unitCost
            ? round((($unitPrice - $unitCost) / $unitPrice) * 100, 4)
            : 0.0;

        return [
            'unit_price' => $unitPrice,
            'unit_cost' => $unitCost,
            'quantity' => $quantity,
            'discount_rate' => $discountRate,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'net_amount' => $netAmount,
            'total_cost' => $totalCost,
            'max_discount_amount' => $maxProfit,
            'max_discount_rate' => $maxDiscountRate,
        ];
    }

    /**
     * Validate line and order-level discounts against available profit margin.
     *
     * @param  list<array<string, mixed>>  $items
     *
     * @throws ValidationException
     */
    public function validate(array $items, ?string $discountType = 'percentage', float $orderDiscountValue = 0, ?bool $allowBelowCost = null, ?string $orderType = null): void
    {
        if ($allowBelowCost === null) {
            $allowBelowCost = (bool) Setting::getValue('allow_sale_below_cost', false);
        }

        if ($allowBelowCost) {
            return;
        }

        $subtotal = 0.0;
        $lineDiscountTotal = 0.0;
        $totalCost = 0.0;

        foreach ($items as $index => $itemData) {
            $product = Product::find($itemData['product_id'] ?? null);
            if (! $product) {
                continue;
            }

            $economics = $this->lineEconomics($product, $itemData, $orderType);

            if ($economics['unit_cost'] > 0 && $economics['unit_price'] < $economics['unit_cost']) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_price" => "The unit price for '{$product->name}' cannot be less than the minimum allowable price.",
                ]);
            }

            if ($economics['unit_cost'] > 0 && $economics['total_cost'] > $economics['net_amount'] + 0.0001) {
                throw ValidationException::withMessages([
                    "items.{$index}.discount_rate" => self::BELOW_COST_MESSAGE,
                ]);
            }

            $subtotal += $economics['subtotal'];
            $lineDiscountTotal += $economics['discount_amount'];
            $totalCost += $economics['total_cost'];
        }

        $orderDiscount = 0.0;
        if (($discountType ?? 'percentage') === 'percentage') {
            $orderDiscount = round(($subtotal * max(0, $orderDiscountValue)) / 100, 2);
        } else {
            $orderDiscount = round(max(0, $orderDiscountValue), 2);
        }

        $netTotal = round($subtotal - $lineDiscountTotal - $orderDiscount, 2);

        if ($netTotal + 0.0001 < $totalCost) {
            throw ValidationException::withMessages([
                'discount_amount' => self::BELOW_COST_MESSAGE,
            ]);
        }
    }
}
