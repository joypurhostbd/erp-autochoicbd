<?php

declare(strict_types=1);

namespace App\Modules\Product\Contracts;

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

interface ProductRepositoryInterface
{
    public function findById(int|string $id): ?Product;

    public function findBySku(string $sku): ?Product;

    public function findByBarcode(string $barcode): ?Product;

    public function search(array $filters = [], int $perPage = 50): LengthAwarePaginator;

    public function listActive(): Collection;

    public function create(array $data): Product;

    public function update(Product $product, array $data): Product;

    public function delete(Product $product): bool;

    public function forceDelete(Product $product): bool;

    public function archive(Product $product): bool;

    public function unarchive(Product $product): bool;

    public function listCategories(bool $activeOnly = true): Collection;

    public function findCategoryById(int|string $id): ?Category;

    public function createCategory(array $data): Category;

    public function updateCategory(Category $category, array $data): Category;

    public function deleteCategory(Category $category): bool;

    public function listBrands(bool $activeOnly = true): Collection;

    public function findBrandById(int|string $id): ?Brand;

    public function createBrand(array $data): Brand;

    public function updateBrand(Brand $brand, array $data): Brand;

    public function deleteBrand(Brand $brand): bool;

    // CompositeProduct
    public function createCompositeProduct(array $data): CompositeProduct;

    public function updateCompositeProduct(CompositeProduct $composite, array $data): CompositeProduct;

    public function deleteCompositeProduct(CompositeProduct $composite): bool;

    // ProductAttribute
    public function createProductAttribute(array $data): ProductAttribute;

    public function updateProductAttribute(ProductAttribute $attribute, array $data): ProductAttribute;

    public function deleteProductAttribute(ProductAttribute $attribute): bool;

    public function updateProductAttributeValue(ProductAttributeValue $value, array $data): ProductAttributeValue;

    public function deleteProductAttributeValue(ProductAttributeValue $value): bool;

    // ProductVariant
    public function getProductVariants(int|string $productId): Collection;

    public function updateProductVariant(ProductVariant $variant, array $data): ProductVariant;

    public function deleteProductVariant(ProductVariant $variant): bool;

    // PriceTier
    public function deleteProductPriceTier(ProductPriceTier $tier): bool;

    // ProductAttributes
    public function listProductAttributes(): Collection;

    // ProductWarranty
    public function createWarranty(array $data): ProductWarranty;

    public function updateWarranty(ProductWarranty $warranty, array $data): ProductWarranty;

    public function listWarranties(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    // Barcode Lookup
    public function lookupProductOrVariant(string $code): array;
}
