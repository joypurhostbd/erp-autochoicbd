<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Models\Brand;
use App\Modules\Product\Models\Product;
use Illuminate\Database\Eloquent\Collection;

class BackfillProductBrandsAction
{
    /**
     * Audit and backfill missing brand_id references on products in the current tenant.
     *
     * @return array{
     *     scanned: int,
     *     matched_attribute: int,
     *     matched_name: int,
     *     unresolved: int,
     *     updated: int,
     *     rows: array<int, array{
     *         id: int,
     *         name: string,
     *         sku: string,
     *         brand: string,
     *         method: string,
     *         status: string
     *     }>
     * }
     */
    public function run(bool $dryRun = false, bool $matchNames = false): array
    {
        /** @var Collection<int, Brand> $brands */
        $brands = Brand::all();
        $brandNameMap = [];
        foreach ($brands as $brand) {
            $brandNameMap[mb_strtolower(trim($brand->name))] = $brand;
        }

        // Sort brands by name length descending for safe longest-match title regex
        $sortedBrands = $brands->sortByDesc(fn (Brand $b): int => mb_strlen(trim($b->name)))->values();

        $products = Product::query()
            ->whereNull('brand_id')
            ->orderBy('id')
            ->get();

        $scanned = $products->count();
        $matchedAttribute = 0;
        $matchedName = 0;
        $unresolved = 0;
        $updated = 0;
        $rows = [];

        foreach ($products as $product) {
            $resolvedBrand = null;
            $method = 'none';

            // Phase A: Check attributes JSON column
            $attributes = is_array($product->attributes) ? $product->attributes : [];
            $attrBrand = $attributes['brand'] ?? $attributes['brand_name'] ?? $attributes['brand_id'] ?? null;

            if ($attrBrand !== null && $attrBrand !== '') {
                if (is_numeric($attrBrand)) {
                    $found = $brands->firstWhere('id', (int) $attrBrand);
                    if ($found) {
                        $resolvedBrand = $found;
                        $method = 'attribute_id';
                    }
                }

                if (! $resolvedBrand && is_string($attrBrand)) {
                    $normalized = mb_strtolower(trim($attrBrand));
                    if (isset($brandNameMap[$normalized])) {
                        $resolvedBrand = $brandNameMap[$normalized];
                        $method = 'attribute_name';
                    }
                }
            }

            // Phase B: Heuristic match on product title if enabled
            if (! $resolvedBrand && $matchNames && $sortedBrands->isNotEmpty()) {
                $productName = (string) $product->name;
                foreach ($sortedBrands as $brand) {
                    $brandName = trim($brand->name);
                    if ($brandName === '') {
                        continue;
                    }

                    // Word-boundary case-insensitive regex
                    $pattern = '/\b'.preg_quote($brandName, '/').'\b/iu';
                    if (preg_match($pattern, $productName) === 1) {
                        $resolvedBrand = $brand;
                        $method = 'title_heuristic';
                        break;
                    }
                }
            }

            if ($resolvedBrand) {
                if ($method === 'title_heuristic') {
                    $matchedName++;
                } else {
                    $matchedAttribute++;
                }

                $status = $dryRun ? 'WOULD_UPDATE' : 'UPDATED';

                if (! $dryRun) {
                    Product::query()->where('id', $product->id)->update([
                        'brand_id' => $resolvedBrand->id,
                    ]);
                    $updated++;
                }

                $rows[] = [
                    'id' => (int) $product->id,
                    'name' => (string) $product->name,
                    'sku' => (string) $product->sku,
                    'brand' => (string) $resolvedBrand->name,
                    'method' => $method,
                    'status' => $status,
                ];
            } else {
                $unresolved++;
                $rows[] = [
                    'id' => (int) $product->id,
                    'name' => (string) $product->name,
                    'sku' => (string) $product->sku,
                    'brand' => '—',
                    'method' => 'unresolved',
                    'status' => 'SKIPPED',
                ];
            }
        }

        return [
            'scanned' => $scanned,
            'matched_attribute' => $matchedAttribute,
            'matched_name' => $matchedName,
            'unresolved' => $unresolved,
            'updated' => $updated,
            'rows' => $rows,
        ];
    }
}
