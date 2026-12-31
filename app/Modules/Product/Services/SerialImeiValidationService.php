<?php

namespace App\Modules\Product\Services;

use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;

/**
 * Guards Serial/IMEI values submitted with a sale.
 *
 * A Serial/IMEI identifies one physical unit, so a sale may only carry serials that exist
 * in product_serials, are still available, and sit in the warehouse being sold from.
 * Anything else (typo, made-up value, serial from another warehouse) stops the sale.
 */
class SerialImeiValidationService
{
    /**
     * Validate the serial/IMEI on each order line.
     *
     * @param  array  $items  Order lines; each may carry product_id, quantity, serial_imei, is_free_item.
     * @param  int  $warehouseId  Warehouse the sale is made from.
     * @param  array<string, bool>  $allowedSerials  "productId|serial" keys exempt from the availability
     *                                               check (serials coming back in on a return/exchange).
     * @param  bool  $enforceCountMatch  Require one serial per unit on serial-tracked products.
     * @return array<string, string> Validation errors keyed by "items.{index}.serial_imei"; empty when valid.
     */
    public function validateItems(
        array $items,
        int $warehouseId,
        array $allowedSerials = [],
        string $keyPrefix = 'items',
        bool $enforceCountMatch = true
    ): array {
        $errors = [];
        $seen = [];

        foreach ($items as $index => $itemData) {
            $key = "{$keyPrefix}.{$index}.serial_imei";

            if (! empty($itemData['is_free_item'])) {
                continue;
            }

            $product = Product::find($itemData['product_id'] ?? null);
            if (! $product || $product->isComposite()) {
                continue;
            }

            $serials = $this->parse($itemData['serial_imei'] ?? null);

            // Serial-tracked products need exactly one serial per unit sold.
            if ($enforceCountMatch && $this->hasSerialTracking($product)) {
                $qty = (int) ($itemData['quantity'] ?? 0);
                if (count($serials) !== $qty) {
                    $errors[$key] = "Quantity must match number of Serial/IMEI (one per unit). Required: {$qty} serial(s) for this product.";

                    continue;
                }
            }

            foreach ($serials as $serialNumber) {
                $seenKey = $product->id.'|'.$serialNumber;
                if (isset($seen[$seenKey])) {
                    $errors[$key] = "Serial/IMEI \"{$serialNumber}\" is used more than once in this order.";

                    break;
                }
                $seen[$seenKey] = true;

                // Returns/exchanges bring the original order's serials back in — those are expected.
                if (isset($allowedSerials[$seenKey])) {
                    continue;
                }

                if ($error = $this->availabilityError($product, $serialNumber, $warehouseId)) {
                    $errors[$key] = $error;

                    break;
                }
            }
        }

        return $errors;
    }

    /**
     * Serials from an existing order, keyed "productId|serial", for use as $allowedSerials.
     *
     * @param  iterable  $orderItems
     * @return array<string, bool>
     */
    public function allowedSerialsFromOrderItems($orderItems): array
    {
        $allowed = [];

        foreach ($orderItems as $item) {
            foreach ($this->parse($item->serial_imei ?? null) as $serialNumber) {
                $allowed[$item->product_id.'|'.$serialNumber] = true;
            }
        }

        return $allowed;
    }

    /**
     * @return array<int, string>
     */
    public function parse($serialImei): array
    {
        if (is_array($serialImei)) {
            $serialImei = implode(',', $serialImei);
        }

        $serialImei = trim((string) $serialImei);
        if ($serialImei === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialImei))));
    }

    public function hasSerialTracking(Product $product): bool
    {
        return ProductSerial::where('product_id', $product->id)->exists();
    }

    /**
     * Null when the serial can be sold from this warehouse, otherwise the reason it cannot.
     */
    protected function availabilityError(Product $product, string $serialNumber, int $warehouseId): ?string
    {
        $available = ProductSerial::where('product_id', $product->id)
            ->where('serial_number', $serialNumber)
            ->where('status', ProductSerial::STATUS_AVAILABLE)
            ->where(function ($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId)->orWhereNull('warehouse_id');
            })
            ->exists();

        if ($available) {
            return null;
        }

        $existing = ProductSerial::with('warehouse')
            ->where('product_id', $product->id)
            ->where('serial_number', $serialNumber)
            ->first();

        if (! $existing) {
            return "Serial/IMEI \"{$serialNumber}\" is not in the system. Add it via Purchase Receive or Product edit first.";
        }

        return $existing->warehouse_id && $existing->warehouse
            ? "Serial/IMEI \"{$serialNumber}\" is in warehouse \"{$existing->warehouse->name}\". Select that warehouse or process a refund there to make it available here."
            : "Serial/IMEI \"{$serialNumber}\" has already been sold or is not available.";
    }
}
