<?php

declare(strict_types=1);

namespace App\Modules\Product\Providers;

use App\Modules\Product\Actions\ArchiveProductAction;
use App\Modules\Product\Actions\BackfillProductBrandsAction;
use App\Modules\Product\Actions\BulkAssignProductBrandAction;
use App\Modules\Product\Actions\BulkUploadBrandsAction;
use App\Modules\Product\Actions\BulkUploadCategoriesAction;
use App\Modules\Product\Actions\BulkUploadProductsAction;
use App\Modules\Product\Actions\CreateBrandAction;
use App\Modules\Product\Actions\CreateCategoryAction;
use App\Modules\Product\Actions\CreateCompositeProductAction;
use App\Modules\Product\Actions\CreateProductAction;
use App\Modules\Product\Actions\CreateProductAttributeAction;
use App\Modules\Product\Actions\CreateProductVariantAction;
use App\Modules\Product\Actions\CreateWarrantyReturnAction;
use App\Modules\Product\Actions\DeleteBrandAction;
use App\Modules\Product\Actions\DeleteCategoryAction;
use App\Modules\Product\Actions\DeleteCompositeProductAction;
use App\Modules\Product\Actions\DeleteProductAction;
use App\Modules\Product\Actions\DeleteProductAttributeAction;
use App\Modules\Product\Actions\DeleteProductPriceTierAction;
use App\Modules\Product\Actions\DeleteProductVariantAction;
use App\Modules\Product\Actions\ExportBrandsAction;
use App\Modules\Product\Actions\ExportCategoriesAction;
use App\Modules\Product\Actions\GetCompositeProductAction;
use App\Modules\Product\Actions\GetProductAction;
use App\Modules\Product\Actions\GetProductAttributeAction;
use App\Modules\Product\Actions\ListCategoriesAction;
use App\Modules\Product\Actions\ListProductAttributesAction;
use App\Modules\Product\Actions\ListProductPriceTiersAction;
use App\Modules\Product\Actions\ListProductVariantsAction;
use App\Modules\Product\Actions\ListWarrantiesAction;
use App\Modules\Product\Actions\LookupProductByBarcodeAction;
use App\Modules\Product\Actions\ReceiveWarrantyFromCustomerAction;
use App\Modules\Product\Actions\SearchProductsAction;
use App\Modules\Product\Actions\SendWarrantyToSupplierAction;
use App\Modules\Product\Actions\SetProductPriceTierAction;
use App\Modules\Product\Actions\UpdateBrandAction;
use App\Modules\Product\Actions\UpdateCategoryAction;
use App\Modules\Product\Actions\UpdateCompositeProductAction;
use App\Modules\Product\Actions\UpdateProductAction;
use App\Modules\Product\Actions\UpdateProductAttributeAction;
use App\Modules\Product\Actions\UpdateProductVariantAction;
use App\Modules\Product\Actions\UpdateWarrantyStatusAction;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Repositories\ProductRepository;
use App\Modules\Product\Services\BrandBulkUploadService;
use App\Modules\Product\Services\CategoryBulkUploadService;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\ServiceProvider;

class ProductServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);

        $this->app->singleton(CategoryBulkUploadService::class);
        $this->app->singleton(BrandBulkUploadService::class);

        $this->app->singleton(CreateProductAction::class);
        $this->app->singleton(ArchiveProductAction::class);
        $this->app->singleton(BulkUploadProductsAction::class);
        $this->app->singleton(UpdateProductAction::class);
        $this->app->singleton(DeleteProductAction::class);
        $this->app->singleton(GetProductAction::class);
        $this->app->singleton(SearchProductsAction::class);
        $this->app->singleton(LookupProductByBarcodeAction::class);

        $this->app->singleton(CreateCategoryAction::class);
        $this->app->singleton(UpdateCategoryAction::class);
        $this->app->singleton(DeleteCategoryAction::class);
        $this->app->singleton(ListCategoriesAction::class);
        $this->app->singleton(BulkUploadCategoriesAction::class);
        $this->app->singleton(ExportCategoriesAction::class);

        $this->app->singleton(CreateProductAttributeAction::class);
        $this->app->singleton(UpdateProductAttributeAction::class);
        $this->app->singleton(DeleteProductAttributeAction::class);
        $this->app->singleton(GetProductAttributeAction::class);
        $this->app->singleton(ListProductAttributesAction::class);

        $this->app->singleton(CreateBrandAction::class);
        $this->app->singleton(UpdateBrandAction::class);
        $this->app->singleton(DeleteBrandAction::class);
        $this->app->singleton(BulkUploadBrandsAction::class);
        $this->app->singleton(ExportBrandsAction::class);

        $this->app->singleton(CreateProductVariantAction::class);
        $this->app->singleton(UpdateProductVariantAction::class);
        $this->app->singleton(DeleteProductVariantAction::class);
        $this->app->singleton(ListProductVariantsAction::class);

        $this->app->singleton(SetProductPriceTierAction::class);
        $this->app->singleton(DeleteProductPriceTierAction::class);
        $this->app->singleton(ListProductPriceTiersAction::class);

        $this->app->singleton(CreateCompositeProductAction::class);
        $this->app->singleton(UpdateCompositeProductAction::class);
        $this->app->singleton(DeleteCompositeProductAction::class);
        $this->app->singleton(GetCompositeProductAction::class);

        $this->app->singleton(CreateWarrantyReturnAction::class);
        $this->app->singleton(ReceiveWarrantyFromCustomerAction::class);
        $this->app->singleton(SendWarrantyToSupplierAction::class);
        $this->app->singleton(UpdateWarrantyStatusAction::class);
        $this->app->singleton(ListWarrantiesAction::class);

        $this->app->singleton(BackfillProductBrandsAction::class);
        $this->app->singleton(BulkAssignProductBrandAction::class);
    }

    public function boot(): void
    {
        $this->loadModularRoutes();
    }
}
