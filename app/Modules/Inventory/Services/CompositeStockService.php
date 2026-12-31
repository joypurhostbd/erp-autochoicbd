<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\CompositeProduct;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;

class CompositeStockService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * How many complete bundles can be sold from component stock at this warehouse.
     */
    public function getAvailableBundleQuantity(Product $product, Warehouse $warehouse): float
    {
        if (! $product->isComposite()) {
            return 0;
        }

        $composite = $this->resolveComposite($product);
        if (! $composite || ! $composite->is_active || $composite->items->isEmpty()) {
            return 0;
        }

        $minBundles = null;

        foreach ($composite->items as $item) {
            $component = $item->product;
            if (! $component) {
                return 0;
            }

            $neededPerBundle = max(1, (int) $item->quantity);
            $variantId = $item->variant_id ? (int) $item->variant_id : null;

            if ($variantId && $component->isVariable()) {
                $available = $this->stockService->getAvailableQuantityForSale($component, $warehouse, $variantId);
            } elseif ($component->track_inventory) {
                $available = $this->stockService->getCurrentStock($component, $warehouse);
            } else {
                continue;
            }

            $bundlesFromComponent = (int) floor($available / $neededPerBundle);
            $minBundles = $minBundles === null
                ? $bundlesFromComponent
                : min($minBundles, $bundlesFromComponent);
        }

        return (float) ($minBundles ?? 0);
    }

    /**
     * Deduct component stock when a composite bundle is sold.
     */
    public function processStockOut(
        SalesOrder $order,
        SalesOrderItem $item,
        Warehouse $warehouse,
        string $notePrefix = 'Sale'
    ): void {
        $product = $item->product;
        if (! $product || ! $product->isComposite()) {
            return;
        }

        $composite = $this->resolveComposite($product);
        if (! $composite) {
            return;
        }

        $bundleQty = (float) $item->quantity;
        if ($bundleQty <= 0) {
            return;
        }

        $totalComponentCost = 0.0;

        foreach ($composite->items as $componentItem) {
            $component = $componentItem->product;
            if (! $component) {
                continue;
            }

            $deductQty = $bundleQty * max(1, (int) $componentItem->quantity);
            $variantId = $componentItem->variant_id ? (int) $componentItem->variant_id : null;

            if ($variantId && $component->isVariable()) {
                $variant = ProductVariant::where('id', $variantId)
                    ->where('product_id', $component->id)
                    ->first();
                if ($variant) {
                    $this->stockService->decrementVariantStockForSale($variant, $warehouse, $deductQty);
                    $totalComponentCost += (float) ($variant->cost ?? $component->cost_price ?? 0) * $deductQty;
                }

                continue;
            }

            if (! $component->track_inventory) {
                continue;
            }

            $unitCost = $this->stockService->getUnitCostForQuantity($component, $warehouse, $deductQty);
            $batchHolder = new \stdClass;
            $batchHolder->consumedBatchNumbers = [];

            $this->stockService->recordTransaction(
                $component,
                $warehouse,
                StockLedger::TYPE_OUT,
                $deductQty,
                $unitCost,
                SalesOrder::class,
                $order->id,
                "{$notePrefix} (bundle component): {$order->order_number}",
                null,
                $batchHolder
            );

            $totalComponentCost += $unitCost * $deductQty;
        }

        if ($totalComponentCost > 0 && $bundleQty > 0) {
            $item->update(['unit_cost' => round($totalComponentCost / $bundleQty, 4)]);
        }
    }

    /**
     * Restore component stock when a composite bundle is returned.
     */
    /**
     * Restore component stock when a composite bundle is returned, voided, or refunded.
     *
     * @param  float|null  $bundleQuantity  Bundles to restore; defaults to the line item quantity.
     */
    public function processStockIn(
        SalesOrder $order,
        SalesOrderItem $item,
        Warehouse $warehouse,
        string $notePrefix = 'Return',
        ?float $bundleQuantity = null
    ): void {
        $product = $item->product;
        if (! $product || ! $product->isComposite()) {
            return;
        }

        $composite = $this->resolveComposite($product);
        if (! $composite) {
            return;
        }

        $bundleQty = $bundleQuantity ?? (float) $item->quantity;
        if ($bundleQty <= 0) {
            return;
        }

        foreach ($composite->items as $componentItem) {
            $component = $componentItem->product;
            if (! $component) {
                continue;
            }

            $restoreQty = $bundleQty * max(1, (int) $componentItem->quantity);
            $variantId = $componentItem->variant_id ? (int) $componentItem->variant_id : null;

            if ($variantId && $component->isVariable()) {
                $variant = ProductVariant::where('id', $variantId)
                    ->where('product_id', $component->id)
                    ->first();
                if ($variant) {
                    $this->stockService->incrementVariantStockForReturn($variant, $warehouse, $restoreQty);
                }

                continue;
            }

            if (! $component->track_inventory) {
                continue;
            }

            $unitCost = $this->stockService->getUnitCostForQuantity($component, $warehouse, $restoreQty);

            $this->stockService->recordTransaction(
                $component,
                $warehouse,
                StockLedger::TYPE_IN,
                $restoreQty,
                $unitCost,
                SalesOrder::class,
                $order->id,
                "{$notePrefix} (bundle component): {$order->order_number}"
            );
        }
    }

    public function bundleDisplayName(Product $product): string
    {
        if ($product->isComposite()) {
            $composite = $product->relationLoaded('compositeProduct')
                ? $product->compositeProduct
                : $product->compositeProduct()->first();

            if ($composite?->name) {
                return $composite->name;
            }
        }

        return $product->name;
    }

    protected function resolveComposite(Product $product): ?CompositeProduct
    {
        if ($product->relationLoaded('compositeProduct')) {
            $composite = $product->compositeProduct;
        } else {
            $composite = $product->compositeProduct()
                ->with(['items.product', 'items.variant'])
                ->first();
        }

        $composite?->loadMissing(['items.product', 'items.variant']);

        return $composite;
    }
}
