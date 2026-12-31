<?php

declare(strict_types=1);

namespace App\Modules\Product\Repositories;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Brand;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\CompositeProduct;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductAttribute;
use App\Modules\Product\Models\ProductAttributeValue;
use App\Modules\Product\Models\ProductPriceTier;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Models\ProductWarranty;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

class ProductRepository implements ProductRepositoryInterface
{
    public function findById(int|string $id): ?Product
    {
        return Product::with(['category', 'brand', 'variants'])->find($id);
    }

    public function findBySku(string $sku): ?Product
    {
        return Product::with(['category', 'brand', 'variants'])->where('sku', $sku)->first();
    }

    public function findByBarcode(string $barcode): ?Product
    {
        return Product::with(['category', 'brand', 'variants'])
            ->where('barcode', $barcode)
            ->orWhere('sku', $barcode)
            ->first();
    }

    public function search(array $filters = [], int $perPage = 50): LengthAwarePaginator
    {
        $query = Product::query()->with(['category', 'brand']);
        $search = array_key_exists('search', $filters) && $filters['search'] !== null
            ? trim((string) $filters['search'])
            : null;

        if ($search !== null && $search !== '') {
            $termLower = mb_strtolower($search);
            $contains = "%{$termLower}%";

            $query->where(function ($q) use ($contains) {
                $q->whereRaw('LOWER(name) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(barcode) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(serial_number) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(custom_field) LIKE ?', [$contains]);
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (isset($filters['brand_id']) && $filters['brand_id'] === 'unassigned') {
            $query->whereNull('brand_id');
        } elseif (! empty($filters['brand_id'])) {
            $query->where('brand_id', (int) $filters['brand_id']);
        }

        if (! empty($filters['product_type'])) {
            $type = $filters['product_type'];
            if ($type === 'variable') {
                $query->where('is_variable', true);
            } elseif ($type === 'composite') {
                $query->where('is_composite', true);
            } elseif ($type === 'service') {
                $query->where('is_service', true);
            } elseif ($type === 'simple') {
                $query->where('is_variable', false)->where('is_composite', false)->where('is_service', false);
            }
        }

        if (! empty($filters['stock_status'])) {
            $stockStatus = $filters['stock_status'];
            if ($stockStatus === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            } elseif ($stockStatus === 'low_stock') {
                $query->where('track_inventory', true)
                    ->whereNotNull('min_stock_level')
                    ->whereColumn('stock_quantity', '<=', 'min_stock_level')
                    ->where('stock_quantity', '>', 0);
            } elseif ($stockStatus === 'in_stock') {
                $query->where('stock_quantity', '>', 0);
            }
        } elseif (! empty($filters['low_stock'])) {
            $query->where('track_inventory', true)
                ->whereNotNull('min_stock_level')
                ->whereColumn('stock_quantity', '<=', 'min_stock_level');
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== 'all') {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        $sortBy = $filters['sort_by'] ?? null;
        if ($sortBy === 'stock_desc') {
            $query->orderByDesc('stock_quantity');
        } elseif ($sortBy === 'stock_asc') {
            $query->orderBy('stock_quantity');
        } elseif ($sortBy === 'price_desc') {
            $query->orderByDesc('selling_price');
        } elseif ($sortBy === 'price_asc') {
            $query->orderBy('selling_price');
        } elseif ($sortBy === 'latest') {
            $query->orderByDesc('id');
        } elseif ($search !== null && $search !== '') {
            // Intelligent Relevance Ranking: Exact match 1st, prefix 2nd, word boundary 3rd, substring 4th
            $termLower = mb_strtolower($search);
            $prefix = "{$termLower}%";
            $wordBoundary = "% {$termLower}%";
            $contains = "%{$termLower}%";

            $query->orderByRaw('
                CASE 
                    WHEN LOWER(name) = ? THEN 1
                    WHEN LOWER(sku) = ? THEN 2
                    WHEN LOWER(barcode) = ? THEN 3
                    WHEN LOWER(serial_number) = ? THEN 4
                    WHEN LOWER(name) LIKE ? THEN 5
                    WHEN LOWER(sku) LIKE ? THEN 6
                    WHEN LOWER(barcode) LIKE ? THEN 7
                    WHEN LOWER(name) LIKE ? THEN 8
                    WHEN LOWER(name) LIKE ? THEN 9
                    WHEN LOWER(sku) LIKE ? THEN 10
                    ELSE 11
                END ASC, name ASC
            ', [
                $termLower,
                $termLower,
                $termLower,
                $termLower,
                $prefix,
                $prefix,
                $prefix,
                $wordBoundary,
                $contains,
                $contains,
            ]);
        } else {
            $query->orderBy('name');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function listActive(): Collection
    {
        return Product::query()
            ->with(['category', 'brand'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product->fresh();
    }

    public function delete(Product $product): bool
    {
        return $this->forceDelete($product);
    }

    public function forceDelete(Product $product): bool
    {
        // 1. Detach variant attribute pivots and remove variants
        if (Schema::hasTable('product_variants') && method_exists($product, 'variants')) {
            foreach ($product->variants as $variant) {
                if (Schema::hasTable('product_variant_attribute_value') && method_exists($variant, 'attributeValues')) {
                    $variant->attributeValues()->detach();
                }
                $variant->delete();
            }
        }

        // 2. Remove price tiers
        if (Schema::hasTable('product_price_tiers') && method_exists($product, 'priceTiers')) {
            $product->priceTiers()->delete();
        }

        // 3. Remove composite product bundle configuration
        if (Schema::hasTable('composite_products') && method_exists($product, 'compositeProduct') && $product->compositeProduct) {
            if (Schema::hasTable('composite_product_items')) {
                $product->compositeProduct->items()->delete();
            }
            $product->compositeProduct->delete();
        }

        // 4. Permanently force delete the product row
        return (bool) $product->forceDelete();
    }

    public function archive(Product $product): bool
    {
        return (bool) $product->update(['is_active' => false]);
    }

    public function unarchive(Product $product): bool
    {
        return (bool) $product->update(['is_active' => true]);
    }

    public function listCategories(bool $activeOnly = true): Collection
    {
        $query = Category::query();
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('name')->get();
    }

    public function findCategoryById(int|string $id): ?Category
    {
        return Category::find($id);
    }

    public function createCategory(array $data): Category
    {
        return Category::create($data);
    }

    public function updateCategory(Category $category, array $data): Category
    {
        $category->update($data);

        return $category->fresh();
    }

    public function deleteCategory(Category $category): bool
    {
        return (bool) $category->delete();
    }

    public function listBrands(bool $activeOnly = true): Collection
    {
        $query = Brand::query();
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('name')->get();
    }

    public function findBrandById(int|string $id): ?Brand
    {
        return Brand::find($id);
    }

    public function createBrand(array $data): Brand
    {
        return Brand::create($data);
    }

    public function updateBrand(Brand $brand, array $data): Brand
    {
        $brand->update($data);

        return $brand->fresh();
    }

    public function deleteBrand(Brand $brand): bool
    {
        return (bool) $brand->delete();
    }

    public function createCompositeProduct(array $data): CompositeProduct
    {
        return CompositeProduct::create($data);
    }

    public function updateCompositeProduct(CompositeProduct $composite, array $data): CompositeProduct
    {
        $composite->update(array_intersect_key($data, array_flip(['name', 'sku', 'price', 'description', 'is_active'])));

        if (isset($data['items'])) {
            $composite->items()->delete();
            foreach ($data['items'] as $item) {
                $component = Product::find($item['product_id']);
                if ($component && ! $component->is_active) {
                    throw new \InvalidArgumentException("Product '{$component->name}' is inactive/archived and cannot be added to a composite bundle.");
                }
                $composite->items()->create([
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'quantity' => $item['quantity'] ?? 1,
                ]);
            }
        }

        return $composite->fresh();
    }

    public function deleteCompositeProduct(CompositeProduct $composite): bool
    {
        return (bool) $composite->delete();
    }

    public function createProductAttribute(array $data): ProductAttribute
    {
        return ProductAttribute::create($data);
    }

    public function updateProductAttribute(ProductAttribute $attribute, array $data): ProductAttribute
    {
        $attribute->update($data);

        return $attribute->fresh();
    }

    public function deleteProductAttribute(ProductAttribute $attribute): bool
    {
        return (bool) $attribute->delete();
    }

    public function updateProductAttributeValue(ProductAttributeValue $value, array $data): ProductAttributeValue
    {
        $value->update($data);

        return $value->fresh();
    }

    public function deleteProductAttributeValue(ProductAttributeValue $value): bool
    {
        return (bool) $value->delete();
    }

    public function getProductVariants(int|string $productId): Collection
    {
        return ProductVariant::where('product_id', $productId)->get();
    }

    public function updateProductVariant(ProductVariant $variant, array $data): ProductVariant
    {
        $variant->update($data);

        return $variant->fresh();
    }

    public function deleteProductVariant(ProductVariant $variant): bool
    {
        return (bool) $variant->delete();
    }

    public function deleteProductPriceTier(ProductPriceTier $tier): bool
    {
        return (bool) $tier->delete();
    }

    public function listProductAttributes(): Collection
    {
        return ProductAttribute::query()->with('values')->orderBy('sort_order')->get();
    }

    public function createWarranty(array $data): ProductWarranty
    {
        return ProductWarranty::create($data);
    }

    public function updateWarranty(ProductWarranty $warranty, array $data): ProductWarranty
    {
        $warranty->update($data);

        return $warranty->fresh();
    }

    public function listWarranties(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = ProductWarranty::query()->with(['product', 'salesOrder']);
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest()->paginate(min($perPage, 100));
    }

    public function lookupProductOrVariant(string $code): array
    {
        $code = trim($code);

        $product = Product::query()
            ->with(['category'])
            ->where(function ($q) use ($code) {
                $q->where('barcode', $code)
                    ->orWhere('sku', $code);
            })
            ->first();

        if ($product) {
            if (! $product->is_active) {
                return [
                    'found' => false,
                    'is_active' => false,
                    'message' => "Product '{$product->name}' is archived/inactive and cannot be used in new transactions.",
                ];
            }

            return [
                'found' => true,
                'type' => 'product',
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'price' => $product->getEffectiveSellingPrice(),
                'stock_quantity' => $product->stock_quantity,
                'product' => $product,
            ];
        }

        if (class_exists(ProductVariant::class)) {
            $variant = ProductVariant::query()
                ->with(['product'])
                ->where(function ($q) use ($code) {
                    $q->where('barcode', $code)
                        ->orWhere('sku', $code);
                })
                ->first();

            if ($variant) {
                if (! $variant->is_active || ($variant->product && ! $variant->product->is_active)) {
                    return [
                        'found' => false,
                        'is_active' => false,
                        'message' => "Variant '{$variant->name}' is archived/inactive and cannot be used in new transactions.",
                    ];
                }

                return [
                    'found' => true,
                    'type' => 'variant',
                    'id' => $variant->id,
                    'product_id' => $variant->product_id,
                    'name' => ($variant->product->name ?? '').' - '.($variant->name ?: $variant->display_name),
                    'sku' => $variant->sku,
                    'barcode' => $variant->barcode,
                    'price' => (float) $variant->price,
                    'stock_quantity' => $variant->stock_quantity,
                    'variant' => $variant,
                ];
            }
        }

        return [
            'found' => false,
            'message' => 'No product or variant found matching barcode or SKU: '.$code,
        ];
    }
}
