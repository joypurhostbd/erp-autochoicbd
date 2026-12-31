<?php

declare(strict_types=1);

use App\Modules\Product\Actions\CreateCategoryAction;
use App\Modules\Product\Actions\CreateProductAction;
use App\Modules\Product\Actions\DeleteCategoryAction;
use App\Modules\Product\Actions\DeleteProductAction;
use App\Modules\Product\Actions\GetProductAction;
use App\Modules\Product\Actions\ListCategoriesAction;
use App\Modules\Product\Actions\LookupProductByBarcodeAction;
use App\Modules\Product\Actions\SearchProductsAction;
use App\Modules\Product\Actions\UpdateCategoryAction;
use App\Modules\Product\Actions\UpdateProductAction;
use Illuminate\Support\Facades\Route;

Route::get('/products', SearchProductsAction::class);
Route::get('/products/lookup/{code}', LookupProductByBarcodeAction::class);
Route::get('/products/{product}', GetProductAction::class);
Route::get('/categories', ListCategoriesAction::class);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/products', CreateProductAction::class);
    Route::put('/products/{product}', UpdateProductAction::class);
    Route::delete('/products/{product}', DeleteProductAction::class);

    Route::post('/categories', CreateCategoryAction::class);
    Route::put('/categories/{category}', UpdateCategoryAction::class);
    Route::delete('/categories/{category}', DeleteCategoryAction::class);
});
