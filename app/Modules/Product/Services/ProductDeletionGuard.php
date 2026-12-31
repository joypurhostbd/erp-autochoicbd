<?php

namespace App\Modules\Product\Services;

use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\SalesOrderRefund;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductDeletionGuard
{
    /**
     * Product IDs from the given list that cannot be deleted due to business links or historical ERP records.
     *
     * @param  array<int>  $productIds
     * @return array<int, int>
     */
    public function blockedIdsAmong(array $productIds): array
    {
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if ($productIds === []) {
            return [];
        }

        $blocked = collect();

        // 1. Variant mappings (to catch transactions linked via variant_id)
        $variantToProduct = [];
        $variantIds = [];
        if (Schema::hasTable('product_variants')) {
            $variantRows = DB::table('product_variants')
                ->whereIn('product_id', $productIds)
                ->select(['id', 'product_id'])
                ->get();

            foreach ($variantRows as $row) {
                $vId = (int) $row->id;
                $pId = (int) $row->product_id;
                $variantToProduct[$vId] = $pId;
                $variantIds[] = $vId;
            }
        }

        // 2. Sales Order Items (Direct & Variant)
        if (Schema::hasTable('sales_order_items')) {
            $blocked = $blocked->merge(
                DB::table('sales_order_items')->whereIn('product_id', $productIds)->pluck('product_id')
            );
            if ($variantIds !== [] && Schema::hasColumn('sales_order_items', 'variant_id')) {
                $matchedVariants = DB::table('sales_order_items')->whereIn('variant_id', $variantIds)->pluck('variant_id');
                foreach ($matchedVariants as $vid) {
                    if (isset($variantToProduct[(int) $vid])) {
                        $blocked->push($variantToProduct[(int) $vid]);
                    }
                }
            }
        }

        // 3. Purchase Order Items (Direct & Variant)
        if (Schema::hasTable('purchase_order_items')) {
            $blocked = $blocked->merge(
                DB::table('purchase_order_items')->whereIn('product_id', $productIds)->pluck('product_id')
            );
            if ($variantIds !== [] && Schema::hasColumn('purchase_order_items', 'variant_id')) {
                $matchedVariants = DB::table('purchase_order_items')->whereIn('variant_id', $variantIds)->pluck('variant_id');
                foreach ($matchedVariants as $vid) {
                    if (isset($variantToProduct[(int) $vid])) {
                        $blocked->push($variantToProduct[(int) $vid]);
                    }
                }
            }
        }

        // 4. Sales Returns Items (Direct & Variant)
        if (Schema::hasTable('sales_return_items')) {
            $blocked = $blocked->merge(
                DB::table('sales_return_items')->whereIn('product_id', $productIds)->pluck('product_id')
            );
            if ($variantIds !== [] && Schema::hasColumn('sales_return_items', 'variant_id')) {
                $matchedVariants = DB::table('sales_return_items')->whereIn('variant_id', $variantIds)->pluck('variant_id');
                foreach ($matchedVariants as $vid) {
                    if (isset($variantToProduct[(int) $vid])) {
                        $blocked->push($variantToProduct[(int) $vid]);
                    }
                }
            }
        }

        // 5. Purchase Order Return Items (Direct & Variant)
        if (Schema::hasTable('purchase_order_return_items')) {
            $blocked = $blocked->merge(
                DB::table('purchase_order_return_items')->whereIn('product_id', $productIds)->pluck('product_id')
            );
            if ($variantIds !== [] && Schema::hasColumn('purchase_order_return_items', 'variant_id')) {
                $matchedVariants = DB::table('purchase_order_return_items')->whereIn('variant_id', $variantIds)->pluck('variant_id');
                foreach ($matchedVariants as $vid) {
                    if (isset($variantToProduct[(int) $vid])) {
                        $blocked->push($variantToProduct[(int) $vid]);
                    }
                }
            }
        }

        // 6. Stock Ledgers (Inventory movements, adjustments, transfers, opening balance)
        if (Schema::hasTable('stock_ledgers')) {
            $blocked = $blocked->merge(
                DB::table('stock_ledgers')->whereIn('product_id', $productIds)->pluck('product_id')
            );
            if ($variantIds !== [] && Schema::hasColumn('stock_ledgers', 'variant_id')) {
                $matchedVariants = DB::table('stock_ledgers')->whereIn('variant_id', $variantIds)->pluck('variant_id');
                foreach ($matchedVariants as $vid) {
                    if (isset($variantToProduct[(int) $vid])) {
                        $blocked->push($variantToProduct[(int) $vid]);
                    }
                }
            }
        }

        // 7. Batches (Batch tracking history)
        if (Schema::hasTable('batches')) {
            $blocked = $blocked->merge(
                DB::table('batches')->whereIn('product_id', $productIds)->pluck('product_id')
            );
            if ($variantIds !== [] && Schema::hasColumn('batches', 'variant_id')) {
                $matchedVariants = DB::table('batches')->whereIn('variant_id', $variantIds)->pluck('variant_id');
                foreach ($matchedVariants as $vid) {
                    if (isset($variantToProduct[(int) $vid])) {
                        $blocked->push($variantToProduct[(int) $vid]);
                    }
                }
            }
        }

        // 8. Product Serials / IMEI records
        if (Schema::hasTable('product_serials')) {
            $blocked = $blocked->merge(
                DB::table('product_serials')->whereIn('product_id', $productIds)->pluck('product_id')
            );
            if ($variantIds !== [] && Schema::hasColumn('product_serials', 'variant_id')) {
                $matchedVariants = DB::table('product_serials')->whereIn('variant_id', $variantIds)->pluck('variant_id');
                foreach ($matchedVariants as $vid) {
                    if (isset($variantToProduct[(int) $vid])) {
                        $blocked->push($variantToProduct[(int) $vid]);
                    }
                }
            }
        }

        // 9. Product Warranties
        if (Schema::hasTable('product_warranties')) {
            $blocked = $blocked->merge(
                DB::table('product_warranties')->whereIn('product_id', $productIds)->pluck('product_id')
            );
        }

        // 10. Composite Product Items (When this product is used as component of another bundle)
        if (Schema::hasTable('composite_product_items')) {
            $blocked = $blocked->merge(
                DB::table('composite_product_items')->whereIn('product_id', $productIds)->pluck('product_id')
            );
            if ($variantIds !== [] && Schema::hasColumn('composite_product_items', 'variant_id')) {
                $matchedVariants = DB::table('composite_product_items')->whereIn('variant_id', $variantIds)->pluck('variant_id');
                foreach ($matchedVariants as $vid) {
                    if (isset($variantToProduct[(int) $vid])) {
                        $blocked->push($variantToProduct[(int) $vid]);
                    }
                }
            }
        }

        // 11. WooCommerce Product Mappings
        if (Schema::hasTable('woocommerce_product_mappings')) {
            $blocked = $blocked->merge(
                DB::table('woocommerce_product_mappings')->whereIn('product_id', $productIds)->pluck('product_id')
            );
        }

        // 12. Sales Order Refunds (JSON details)
        $blocked = $blocked->merge($this->productIdsMentionedInRefundDetails($productIds));

        return $blocked->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * Human-readable reasons (for UI / API responses) why this product cannot be permanently deleted.
     *
     * @return list<string>
     */
    public function blockingReasons(int $productId): array
    {
        $reasons = [];

        $variantIds = [];
        if (Schema::hasTable('product_variants')) {
            $variantIds = DB::table('product_variants')
                ->where('product_id', $productId)
                ->pluck('id')
                ->map('intval')
                ->all();
        }

        // Sales lines
        if (Schema::hasTable('sales_order_items')) {
            $hasSales = DB::table('sales_order_items')->where('product_id', $productId)->exists()
                || ($variantIds !== [] && Schema::hasColumn('sales_order_items', 'variant_id') && DB::table('sales_order_items')->whereIn('variant_id', $variantIds)->exists());
            if ($hasSales) {
                $reasons[] = 'sales or invoice line items';
            }
        }

        // Purchase lines
        if (Schema::hasTable('purchase_order_items')) {
            $hasPurchases = DB::table('purchase_order_items')->where('product_id', $productId)->exists()
                || ($variantIds !== [] && Schema::hasColumn('purchase_order_items', 'variant_id') && DB::table('purchase_order_items')->whereIn('variant_id', $variantIds)->exists());
            if ($hasPurchases) {
                $reasons[] = 'purchase order line items';
            }
        }

        // Sales returns
        if (Schema::hasTable('sales_return_items')) {
            $hasSalesReturns = DB::table('sales_return_items')->where('product_id', $productId)->exists()
                || ($variantIds !== [] && Schema::hasColumn('sales_return_items', 'variant_id') && DB::table('sales_return_items')->whereIn('variant_id', $variantIds)->exists());
            if ($hasSalesReturns) {
                $reasons[] = 'sales return records';
            }
        }

        // Purchase returns
        if (Schema::hasTable('purchase_order_return_items')) {
            $hasPurchaseReturns = DB::table('purchase_order_return_items')->where('product_id', $productId)->exists()
                || ($variantIds !== [] && Schema::hasColumn('purchase_order_return_items', 'variant_id') && DB::table('purchase_order_return_items')->whereIn('variant_id', $variantIds)->exists());
            if ($hasPurchaseReturns) {
                $reasons[] = 'purchase return records';
            }
        }

        // Stock ledgers / inventory movements
        if (Schema::hasTable('stock_ledgers')) {
            $hasLedger = DB::table('stock_ledgers')->where('product_id', $productId)->exists()
                || ($variantIds !== [] && Schema::hasColumn('stock_ledgers', 'variant_id') && DB::table('stock_ledgers')->whereIn('variant_id', $variantIds)->exists());
            if ($hasLedger) {
                $reasons[] = 'stock ledger or inventory movement history';
            }
        }

        // Batches
        if (Schema::hasTable('batches')) {
            $hasBatches = DB::table('batches')->where('product_id', $productId)->exists()
                || ($variantIds !== [] && Schema::hasColumn('batches', 'variant_id') && DB::table('batches')->whereIn('variant_id', $variantIds)->exists());
            if ($hasBatches) {
                $reasons[] = 'batch tracking records';
            }
        }

        // Serials / IMEIs
        if (Schema::hasTable('product_serials')) {
            $hasSerials = DB::table('product_serials')->where('product_id', $productId)->exists()
                || ($variantIds !== [] && Schema::hasColumn('product_serials', 'variant_id') && DB::table('product_serials')->whereIn('variant_id', $variantIds)->exists());
            if ($hasSerials) {
                $reasons[] = 'serial number or IMEI records';
            }
        }

        // Warranties
        if (Schema::hasTable('product_warranties')
            && DB::table('product_warranties')->where('product_id', $productId)->exists()) {
            $reasons[] = 'product warranty records';
        }

        // Sales refunds
        if ($this->productIdsMentionedInRefundDetails([$productId])->isNotEmpty()) {
            $reasons[] = 'sales refund records';
        }

        // Composite component
        if (Schema::hasTable('composite_product_items')) {
            $hasComposite = DB::table('composite_product_items')->where('product_id', $productId)->exists()
                || ($variantIds !== [] && Schema::hasColumn('composite_product_items', 'variant_id') && DB::table('composite_product_items')->whereIn('variant_id', $variantIds)->exists());
            if ($hasComposite) {
                $reasons[] = 'a composite bundle (as a component product)';
            }
        }

        // WooCommerce
        if (Schema::hasTable('woocommerce_product_mappings')
            && DB::table('woocommerce_product_mappings')->where('product_id', $productId)->exists()) {
            $reasons[] = 'WooCommerce product mapping';
        }

        return $reasons;
    }

    /**
     * Check if a product can be safely permanently deleted.
     */
    public function canDelete(Product|int $product): bool
    {
        $id = $product instanceof Product ? (int) $product->getKey() : (int) $product;

        return $this->blockedIdsAmong([$id]) === [];
    }

    /**
     * @param  array<int>  $productIds
     * @return Collection<int, int>
     */
    private function productIdsMentionedInRefundDetails(array $productIds): Collection
    {
        if (! Schema::hasTable('sales_order_refunds') || $productIds === []) {
            return collect();
        }

        $want = array_flip($productIds);
        $found = [];

        SalesOrderRefund::query()
            ->whereNotNull('details')
            ->select(['id', 'details'])
            ->orderBy('id')
            ->chunkById(200, function ($chunk) use ($want, &$found) {
                foreach ($chunk as $refund) {
                    $details = $refund->details;
                    if (! is_array($details)) {
                        continue;
                    }
                    foreach ($details as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $pid = isset($row['product_id']) ? (int) $row['product_id'] : 0;
                        if ($pid > 0 && isset($want[$pid])) {
                            $found[$pid] = true;
                        }
                    }
                }
            });

        return collect(array_keys($found));
    }
}
