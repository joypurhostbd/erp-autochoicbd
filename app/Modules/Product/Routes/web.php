<?php

declare(strict_types=1);

use App\Modules\Product\Actions\ArchiveProductAction;
use App\Modules\Product\Actions\BulkUploadBrandsAction;
use App\Modules\Product\Actions\BulkUploadCategoriesAction;
use App\Modules\Product\Actions\BulkUploadProductsAction;
use App\Modules\Product\Actions\CreateBrandAction;
use App\Modules\Product\Actions\CreateProductAction;
use App\Modules\Product\Actions\DeleteBrandAction;
use App\Modules\Product\Actions\DeleteProductAction;
use App\Modules\Product\Actions\ExportBrandsAction;
use App\Modules\Product\Actions\ExportCategoriesAction;
use App\Modules\Product\Actions\GetProductAction;
use App\Modules\Product\Actions\LookupProductByBarcodeAction;
use App\Modules\Product\Actions\PreviewProductAiImageAction;
use App\Modules\Product\Actions\SearchProductsAction;
use App\Modules\Product\Actions\UpdateBrandAction;
use App\Modules\Product\Actions\UpdateProductAction;
use App\Modules\Product\UI\WEB\Controllers\BrandController;
use App\Modules\Product\UI\WEB\Controllers\CategoryController;
use App\Modules\Product\UI\WEB\Controllers\CompositeProductController;
use App\Modules\Product\UI\WEB\Controllers\ProductAttributeController;
use App\Modules\Product\UI\WEB\Controllers\ProductController;
use App\Modules\Product\UI\WEB\Controllers\ProductWarrantyController;
use Illuminate\Support\Facades\Route;

Route::name('products.')->group(function () {
    Route::get('/products', SearchProductsAction::class)
        ->name('index')
        ->middleware('permission:products.view');

    Route::get('/products/create', [ProductController::class, 'create'])
        ->name('create')
        ->middleware('permission:products.create');

    Route::post('/products', CreateProductAction::class)
        ->name('store')
        ->middleware('permission:products.create');

    Route::post('/products/preview-ai-image', PreviewProductAiImageAction::class)
        ->name('preview-ai-image')
        ->middleware('permission:products.create');

    Route::get('/products/bulk-upload/form', [ProductController::class, 'bulkUploadForm'])
        ->name('bulk-upload.form')
        ->middleware('permission:products.create');

    Route::get('/products/bulk-upload/template', [ProductController::class, 'bulkUploadTemplate'])
        ->name('bulk-upload.template')
        ->middleware('permission:products.create');

    Route::post('/products/bulk-upload', BulkUploadProductsAction::class)
        ->name('bulk-upload')
        ->middleware('permission:products.create');

    Route::get('/products/lookup/barcode/{code}', LookupProductByBarcodeAction::class)
        ->name('lookup-barcode')
        ->middleware('permission:products.view');

    Route::get('/products/{product}', GetProductAction::class)
        ->name('show')
        ->middleware('permission:products.view');

    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
        ->name('edit')
        ->middleware('permission:products.edit');

    Route::patch('/products/{product}/critical-flags', [ProductController::class, 'updateCriticalFlags'])
        ->name('update-critical-flags')
        ->middleware('permission:products.edit');

    Route::put('/products/{product}', UpdateProductAction::class)
        ->name('update')
        ->middleware('permission:products.edit');

    Route::post('/products/bulk-system/delete', [ProductController::class, 'bulkDestroy'])
        ->name('bulk-system.delete')
        ->middleware('permission:products.delete');

    Route::post('/products/bulk-system/assign-brand', [ProductController::class, 'bulkAssignBrand'])
        ->name('bulk-system.assign-brand')
        ->middleware('permission:products.edit');

    Route::post('/products/{product}/archive', ArchiveProductAction::class)
        ->name('archive')
        ->middleware('permission:products.edit');

    Route::delete('/products/{product}', DeleteProductAction::class)
        ->name('destroy')
        ->middleware('permission:products.delete');
});

Route::name('categories.')->group(function () {
    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('index')
        ->middleware('permission:categories.view');

    Route::get('/categories/export', ExportCategoriesAction::class)
        ->name('export')
        ->middleware('permission:categories.view');

    Route::get('/categories/bulk-upload/template', [CategoryController::class, 'bulkUploadTemplate'])
        ->name('bulk-upload.template')
        ->middleware('permission:categories.create');

    Route::post('/categories/bulk-upload', BulkUploadCategoriesAction::class)
        ->name('bulk-upload')
        ->middleware('permission:categories.create');

    Route::get('/categories/create', [CategoryController::class, 'create'])
        ->name('create')
        ->middleware('permission:categories.create');

    Route::post('/categories', [CategoryController::class, 'store'])
        ->name('store')
        ->middleware('permission:categories.create');

    Route::get('/categories/{category}', [CategoryController::class, 'show'])
        ->name('show')
        ->middleware('permission:categories.view');

    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])
        ->name('edit')
        ->middleware('permission:categories.edit');

    Route::put('/categories/{category}', [CategoryController::class, 'update'])
        ->name('update')
        ->middleware('permission:categories.edit');

    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
        ->name('destroy')
        ->middleware('permission:categories.delete');
});

Route::name('brands.')->group(function () {
    Route::get('/brands', [BrandController::class, 'index'])
        ->name('index')
        ->middleware('permission:products.view');

    Route::get('/brands/export', ExportBrandsAction::class)
        ->name('export')
        ->middleware('permission:products.view');

    Route::get('/brands/bulk-upload/template', [BrandController::class, 'bulkUploadTemplate'])
        ->name('bulk-upload.template')
        ->middleware('permission:products.create');

    Route::post('/brands/bulk-upload', BulkUploadBrandsAction::class)
        ->name('bulk-upload')
        ->middleware('permission:products.create');

    Route::get('/brands/create', [BrandController::class, 'create'])
        ->name('create')
        ->middleware('permission:products.create');

    Route::post('/brands', CreateBrandAction::class)
        ->name('store')
        ->middleware('permission:products.create');

    Route::get('/brands/{brand}/edit', [BrandController::class, 'edit'])
        ->name('edit')
        ->middleware('permission:products.edit');

    Route::put('/brands/{brand}', UpdateBrandAction::class)
        ->name('update')
        ->middleware('permission:products.edit');

    Route::delete('/brands/{brand}', DeleteBrandAction::class)
        ->name('destroy')
        ->middleware('permission:products.delete');
});

Route::name('product-attributes.')->group(function () {
    Route::get('/product-attributes', [ProductAttributeController::class, 'index'])
        ->name('index')
        ->middleware('permission:products.edit');

    Route::get('/product-attributes/create', [ProductAttributeController::class, 'create'])
        ->name('create')
        ->middleware('permission:products.edit');

    Route::post('/product-attributes', [ProductAttributeController::class, 'store'])
        ->name('store')
        ->middleware('permission:products.edit');

    Route::get('/product-attributes/{attribute}', [ProductAttributeController::class, 'show'])
        ->name('show')
        ->middleware('permission:products.edit');

    Route::get('/product-attributes/{attribute}/edit', [ProductAttributeController::class, 'edit'])
        ->name('edit')
        ->middleware('permission:products.edit');

    Route::put('/product-attributes/{attribute}', [ProductAttributeController::class, 'update'])
        ->name('update')
        ->middleware('permission:products.edit');

    Route::delete('/product-attributes/{attribute}', [ProductAttributeController::class, 'destroy'])
        ->name('destroy')
        ->middleware('permission:products.edit');
});

Route::name('composite-products.')->group(function () {
    Route::get('/composite-products', [CompositeProductController::class, 'index'])
        ->name('index')
        ->middleware('permission:products.view');

    Route::get('/composite-products/create', [CompositeProductController::class, 'create'])
        ->name('create')
        ->middleware('permission:products.create');

    Route::post('/composite-products', [CompositeProductController::class, 'store'])
        ->name('store')
        ->middleware('permission:products.create');

    Route::get('/composite-products/{composite}', [CompositeProductController::class, 'show'])
        ->name('show')
        ->middleware('permission:products.view');

    Route::get('/composite-products/{composite}/edit', [CompositeProductController::class, 'edit'])
        ->name('edit')
        ->middleware('permission:products.edit');

    Route::put('/composite-products/{composite}', [CompositeProductController::class, 'update'])
        ->name('update')
        ->middleware('permission:products.edit');

    Route::delete('/composite-products/{composite}', [CompositeProductController::class, 'destroy'])
        ->name('destroy')
        ->middleware('permission:products.edit');
});

Route::name('product-warranty.')->group(function () {
    Route::get('/product-warranty', [ProductWarrantyController::class, 'index'])
        ->name('index')
        ->middleware('permission:products.view');

    Route::post('/product-warranty', [ProductWarrantyController::class, 'store'])
        ->name('store')
        ->middleware('permission:products.edit');

    Route::post('/product-warranty/{warranty}/receive', [ProductWarrantyController::class, 'receiveFromCustomer'])
        ->name('receive')
        ->middleware('permission:products.edit');

    Route::post('/product-warranty/{warranty}/send-supplier', [ProductWarrantyController::class, 'sendToSupplier'])
        ->name('send-supplier')
        ->middleware('permission:products.edit');

    Route::post('/product-warranty/{warranty}/status', [ProductWarrantyController::class, 'updateStatus'])
        ->name('status')
        ->middleware('permission:products.edit');
});
