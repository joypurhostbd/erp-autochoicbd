<?php

declare(strict_types=1);

use App\Modules\Sales\Actions\CancelSalesOrderAction;
use App\Modules\Sales\Actions\CreateSalesOrderAction;
use App\Modules\Sales\Actions\DeleteSalesOrderAction;
use App\Modules\Sales\Actions\GetPosInitialDataAction;
use App\Modules\Sales\Actions\GetSalesOrderAction;
use App\Modules\Sales\Actions\PosCheckoutAction;
use App\Modules\Sales\Actions\QuickCreatePosCustomerAction;
use App\Modules\Sales\Actions\RefreshPosStockAction;
use App\Modules\Sales\Actions\SearchSalesOrdersAction;
use App\Modules\Sales\Actions\UpdateSalesOrderAction;
use App\Modules\Sales\Actions\VoidSaleAction;
use App\Modules\Sales\UI\WEB\Controllers\SalesReturnController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    // POS endpoints — single source of truth for both Web and API consumers
    Route::get('/pos/initial-data', GetPosInitialDataAction::class);
    Route::post('/pos/refresh-stock', RefreshPosStockAction::class);
    Route::post('/pos/customers/quick-create', QuickCreatePosCustomerAction::class)
        ->middleware('permission:pos.access');
    Route::post('/pos/checkout', PosCheckoutAction::class)
        ->middleware('permission:pos.checkout');

    // Sales Order CRUD
    Route::get('/sales', SearchSalesOrdersAction::class);
    Route::get('/sales/{order}', GetSalesOrderAction::class);

    Route::post('/sales', CreateSalesOrderAction::class);
    Route::put('/sales/{order}', UpdateSalesOrderAction::class);
    Route::delete('/sales/{order}', DeleteSalesOrderAction::class);
    Route::post('/sales/{order}/cancel', CancelSalesOrderAction::class);
    Route::post('/sales/{order}/void', VoidSaleAction::class);

    // Sales Return endpoints
    Route::post('/sales/returns', [SalesReturnController::class, 'store']);
    Route::get('/sales/returns/{return}', [SalesReturnController::class, 'show']);
    Route::post('/sales/returns/{return}/approve', [SalesReturnController::class, 'approve']);
    Route::post('/sales/returns/{return}/receive', [SalesReturnController::class, 'receive']);
    Route::post('/sales/returns/{return}/qc', [SalesReturnController::class, 'qc']);
    Route::post('/sales/returns/{return}/exchange', [SalesReturnController::class, 'exchange']);
    Route::post('/sales/returns/{return}/refund', [SalesReturnController::class, 'refund']);
    Route::post('/sales/returns/{return}/cancel', [SalesReturnController::class, 'cancel']);
});
