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
use App\Modules\Inventory\UI\WEB\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/inventory/ledger', GetStockLedgerAction::class);
Route::get('/inventory/low-stock', GetLowStockAlertsAction::class);
Route::get('/inventory/batches', GetBatchInfoAction::class);
Route::get('/inventory/composite-stock', GetCompositeStockAction::class);
Route::get('/warehouses', ListWarehousesAction::class);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/inventory/adjust', AdjustStockAction::class);
    Route::post('/inventory/transfer', [TransferController::class, 'store']);

    Route::post('/warehouses', CreateWarehouseAction::class);
    Route::put('/warehouses/{warehouse}', UpdateWarehouseAction::class);
    Route::delete('/warehouses/{warehouse}', DeleteWarehouseAction::class);
});
