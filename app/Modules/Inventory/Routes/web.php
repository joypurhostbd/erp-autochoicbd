<?php

declare(strict_types=1);

use App\Modules\Inventory\Actions\AdjustStockAction;
use App\Modules\Inventory\Actions\CreateWarehouseAction;
use App\Modules\Inventory\Actions\DeleteWarehouseAction;
use App\Modules\Inventory\Actions\GetBatchInfoAction;
use App\Modules\Inventory\Actions\GetCompositeStockAction;
use App\Modules\Inventory\Actions\GetLowStockAlertsAction;
use App\Modules\Inventory\Actions\GetStockLedgerAction;
use App\Modules\Inventory\Actions\ListWarehousesAction;
use App\Modules\Inventory\Actions\UpdateWarehouseAction;
use App\Modules\Inventory\UI\WEB\Controllers\AdjustmentController;
use App\Modules\Inventory\UI\WEB\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::name('inventory.')->group(function () {
    Route::get('/inventory/ledger', GetStockLedgerAction::class)
        ->name('ledger')
        ->middleware('permission:inventory.view');

    Route::get('/inventory/low-stock', GetLowStockAlertsAction::class)
        ->name('low-stock')
        ->middleware('permission:inventory.view');

    Route::post('/inventory/adjust', AdjustStockAction::class)
        ->name('adjust')
        ->middleware('permission:inventory.adjust');

    Route::post('/inventory/transfer', [TransferController::class, 'store'])
        ->name('transfer')
        ->middleware('permission:inventory.transfer');

    Route::get('/inventory/batches', GetBatchInfoAction::class)
        ->name('batches')
        ->middleware('permission:inventory.view');

    Route::get('/inventory/composite-stock', GetCompositeStockAction::class)
        ->name('composite-stock')
        ->middleware('permission:inventory.view');
});

// Stock Adjustment routes (modular)
Route::name('adjustments.')->group(function () {
    Route::get('/adjustments/current-stock', [AdjustmentController::class, 'getCurrentStock'])
        ->name('current-stock')
        ->middleware('permission:inventory.view');

    Route::get('/adjustments/search-products', [AdjustmentController::class, 'searchProducts'])
        ->name('search-products')
        ->middleware('permission:inventory.view');

    Route::get('/adjustments/create', [AdjustmentController::class, 'create'])
        ->name('create')
        ->middleware('permission:inventory.adjust');

    Route::post('/adjustments', [AdjustmentController::class, 'store'])
        ->name('store')
        ->middleware('permission:inventory.adjust');

    Route::get('/adjustments', [AdjustmentController::class, 'index'])
        ->name('index')
        ->middleware('permission:inventory.view');

    Route::get('/adjustments/{id}', [AdjustmentController::class, 'show'])
        ->name('show')
        ->middleware('permission:inventory.view');

    Route::get('/adjustments/{id}/preview', [AdjustmentController::class, 'preview'])
        ->name('preview')
        ->middleware('permission:inventory.view');

    Route::get('/adjustments/{id}/print', [AdjustmentController::class, 'print'])
        ->name('print')
        ->middleware('permission:inventory.view');

    Route::get('/adjustments/{id}/export', [AdjustmentController::class, 'export'])
        ->name('export')
        ->middleware('permission:inventory.view');

    Route::get('/adjustments/{id}/edit', [AdjustmentController::class, 'edit'])
        ->name('edit')
        ->middleware('permission:inventory.adjust');

    Route::put('/adjustments/{id}', [AdjustmentController::class, 'update'])
        ->name('update')
        ->middleware('permission:inventory.adjust');

    Route::delete('/adjustments/{id}', [AdjustmentController::class, 'destroy'])
        ->name('destroy')
        ->middleware('permission:inventory.adjust');
});

Route::name('warehouses.')->group(function () {
    Route::get('/warehouses', ListWarehousesAction::class)
        ->name('index')
        ->middleware('permission:warehouses.view');

    Route::post('/warehouses', CreateWarehouseAction::class)
        ->name('store')
        ->middleware('permission:warehouses.create');

    Route::put('/warehouses/{warehouse}', UpdateWarehouseAction::class)
        ->name('update')
        ->middleware('permission:warehouses.edit');

    Route::delete('/warehouses/{warehouse}', DeleteWarehouseAction::class)
        ->name('destroy')
        ->middleware('permission:warehouses.delete');
});
