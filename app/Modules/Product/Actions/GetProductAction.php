<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductAttribute;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Schema;

class GetProductAction extends Action
{
    public function run(Product $product): Product
    {
        return $product->loadMissing([
            'category',
            'brand',
            'variants.attributeValues.attribute',
            'variants.warehouse',
            'priceTiers',
            'compositeProduct.items.product',
            'compositeProduct.items.variant',
        ]);
    }

    public function htmlResponse($product = null)
    {
        $variants = $product ? ($product->variants ?? collect()) : collect();
        $totalVariantStock = $variants->sum('stock_quantity');

        $batchesList = $product
            ? $product->batches()
                ->with([
                    'warehouse',
                    'variant',
                    'reference',
                    'productSerials' => function ($q) {
                        $q->with(['warehouse', 'variant', 'salesOrderItem.salesOrder'])->take(50);
                    },
                ])
                ->withCount('productSerials')
                ->orderBy('created_at', 'desc')
                ->get()
            : collect();

        $serialsList = $product
            ? $product->productSerials()
                ->with(['warehouse', 'batch', 'variant', 'salesOrderItem.salesOrder'])
                ->orderBy('id', 'asc')
                ->take(50)
                ->get()
            : collect();

        $totalSerialsCount = $product ? $product->productSerials()->count() : 0;
        $availableSerialsCount = $product ? $product->productSerials()->where('status', 'available')->count() : 0;
        $soldSerialsCount = $product ? $product->productSerials()->where('status', 'sold')->count() : 0;
        $returnedSerialsCount = $product ? $product->productSerials()->where('status', 'returned')->count() : 0;
        $adjustedSerialsCount = $product ? $product->productSerials()->where('status', 'adjusted')->count() : 0;

        $isFifoLifo = in_array($product?->inventory_method ?? 'fifo', ['fifo', 'lifo'], true);
        $batchTrackingEnabled = $product ? $product->hasBatchTracking() : false;
        $batchTrackingConfig = $product ? $product->getBatchConfig() : [];

        $productSpecificationValues = collect();
        if ($product) {
            $savedValues = data_get($product->attributes, 'product_attribute_values', []);
            $imageValues = data_get($product->attributes, 'product_attribute_images', []);
            $legacyTextValues = data_get($product->attributes, 'text_attribute_values', []);
            $allSaved = array_replace(
                is_array($legacyTextValues) ? $legacyTextValues : [],
                is_array($savedValues) ? $savedValues : [],
                is_array($imageValues) ? $imageValues : []
            );

            if (! empty($allSaved)) {
                $attributes = ProductAttribute::query()
                    ->whereIn('type', [
                        ProductAttribute::TYPE_TEXT,
                        ProductAttribute::TYPE_NUMBER,
                        ProductAttribute::TYPE_COLOR,
                        ProductAttribute::TYPE_IMAGE,
                    ])
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

                $productSpecificationValues = $attributes->filter(function ($attr) use ($allSaved) {
                    return isset($allSaved[$attr->id]) && trim((string) $allSaved[$attr->id]) !== '';
                })->map(fn ($attr) => [
                    'name' => $attr->name,
                    'type' => $attr->type,
                    'value' => trim((string) $allSaved[$attr->id]),
                ])->values();
            }
        }

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Warehouse-wise Stock Distribution Matrix
        $stockService = app(StockService::class);
        $costPrice = (float) ($product->cost_price ?? 0);
        $sellingPrice = (float) ($product->selling_price ?? 0);

        $warehouseStockList = collect();
        $totalStockOnHand = 0.0;
        if ($product && $product->track_inventory) {
            foreach ($warehouses as $wh) {
                $whStock = (float) $stockService->getCurrentStock($product, $wh);
                $totalStockOnHand += $whStock;
                $warehouseStockList->push([
                    'warehouse' => $wh,
                    'stock' => $whStock,
                    'cost_value' => round($whStock * $costPrice, 2),
                    'retail_value' => round($whStock * $sellingPrice, 2),
                    'available_serials' => $product->productSerials()->where('warehouse_id', $wh->id)->where('status', 'available')->count(),
                ]);
            }
        } else {
            $totalStockOnHand = (float) ($product->stock_quantity ?? 0);
        }

        $totalInventoryCostValue = round($totalStockOnHand * $costPrice, 2);
        $totalInventoryRetailValue = round($totalStockOnHand * $sellingPrice, 2);

        // Recent Stock Movements Ledger (latest 25 for SSR fallback)
        $recentStockMovements = $product
            ? StockLedger::where('product_id', $product->id)
                ->with(['warehouse', 'creator', 'batch', 'reference'])
                ->latest('transaction_date')
                ->latest('id')
                ->take(25)
                ->get()
            : collect();

        $totalStockMovementsCount = $product
            ? StockLedger::where('product_id', $product->id)->count()
            : 0;

        // Lifetime Sales Analytics for this product
        $salesStats = [
            'total_qty_sold' => 0.0,
            'total_sales_count' => 0,
            'total_revenue' => 0.0,
        ];
        if ($product && Schema::hasTable('sales_order_items')) {
            $salesItems = SalesOrderItem::where('product_id', $product->id)
                ->whereHas('salesOrder', fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->get();
            $salesStats['total_qty_sold'] = (float) $salesItems->sum('quantity');
            $salesStats['total_sales_count'] = $salesItems->pluck('sales_order_id')->unique()->count();
            $salesStats['total_revenue'] = (float) $salesItems->sum('total');
        }

        // Lifetime Purchase Analytics for this product
        $purchaseStats = [
            'total_qty_purchased' => 0.0,
            'total_purchase_count' => 0,
            'total_cost' => 0.0,
        ];
        if ($product && Schema::hasTable('purchase_order_items')) {
            $poItems = PurchaseOrderItem::where('product_id', $product->id)
                ->whereHas('purchaseOrder', fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->get();
            $purchaseStats['total_qty_purchased'] = (float) $poItems->sum('received_quantity');
            $purchaseStats['total_purchase_count'] = $poItems->pluck('purchase_order_id')->unique()->count();
            $purchaseStats['total_cost'] = (float) $poItems->sum('subtotal');
        }

        $lockTimeout = (int) Setting::getValue('manager_pin_lock_timeout', 15);
        $pinVerified = $lockTimeout === -2 || request()->session()->get('dashboard_pin_verified', false);

        return view('products.show', compact(
            'product',
            'variants',
            'totalVariantStock',
            'batchesList',
            'serialsList',
            'totalSerialsCount',
            'availableSerialsCount',
            'soldSerialsCount',
            'returnedSerialsCount',
            'adjustedSerialsCount',
            'isFifoLifo',
            'batchTrackingEnabled',
            'batchTrackingConfig',
            'productSpecificationValues',
            'warehouses',
            'warehouseStockList',
            'totalStockOnHand',
            'totalInventoryCostValue',
            'totalInventoryRetailValue',
            'recentStockMovements',
            'totalStockMovementsCount',
            'salesStats',
            'purchaseStats',
            'pinVerified',
            'lockTimeout'
        ));
    }

    public function jsonResponse($product = null, $status = 200)
    {
        return response()->json(['data' => $product], $status);
    }
}
