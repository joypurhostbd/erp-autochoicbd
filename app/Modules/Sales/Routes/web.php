<?php

declare(strict_types=1);

use App\Modules\Sales\Actions\CancelSalesOrderAction;
use App\Modules\Sales\Actions\CreateSalesOrderAction;
use App\Modules\Sales\Actions\DeleteSalesOrderAction;
use App\Modules\Sales\Actions\GetSalesOrderAction;
use App\Modules\Sales\Actions\ProcessSalesPaymentAction;
use App\Modules\Sales\Actions\ProcessSalesRefundAction;
use App\Modules\Sales\Actions\SearchSalesOrdersAction;
use App\Modules\Sales\Actions\UpdateSalesOrderAction;
use App\Modules\Sales\Actions\VoidSaleAction;
use App\Modules\Sales\UI\WEB\Controllers\SalesOrderController;
use App\Modules\Sales\UI\WEB\Controllers\SalesReturnController;
use Illuminate\Support\Facades\Route;

Route::name('sales.')->group(function () {
    Route::get('/sales', SearchSalesOrdersAction::class)
        ->name('index')
        ->middleware('permission:sales.view');

    Route::get('/sales/create', [SalesOrderController::class, 'create'])
        ->name('create')
        ->middleware('permission:sales.create');

    Route::post('/sales', CreateSalesOrderAction::class)
        ->name('store')
        ->middleware('permission:sales.create');

    Route::get('/sales/{order}', GetSalesOrderAction::class)
        ->name('show')
        ->middleware('permission:sales.view');

    Route::get('/sales/{order}/edit', [SalesOrderController::class, 'edit'])
        ->name('edit')
        ->middleware('permission:sales.edit');

    Route::put('/sales/{order}', UpdateSalesOrderAction::class)
        ->name('update')
        ->middleware('permission:sales.edit');

    Route::delete('/sales/{order}', DeleteSalesOrderAction::class)
        ->name('destroy')
        ->middleware('permission:sales.delete');

    Route::post('/sales/{order}/cancel', CancelSalesOrderAction::class)
        ->name('cancel')
        ->middleware('permission:sales.edit');

    Route::post('/sales/{order}/void', VoidSaleAction::class)
        ->name('void')
        ->middleware('permission:sales.edit');

    // Payment endpoints
    Route::post('/sales/{order}/payment', ProcessSalesPaymentAction::class)
        ->name('payment')
        ->middleware('permission:sales-orders.edit');

    // Refund endpoints (simple payment refund, not sales return refund)
    Route::post('/sales/{order}/process-refund', ProcessSalesRefundAction::class)
        ->name('process-refund')
        ->middleware('permission:sales-orders.refund');

    // Sales Return endpoints
    Route::get('/sales/returns', [SalesReturnController::class, 'index'])
        ->name('returns.index')
        ->middleware('permission:returns.view');

    Route::get('/sales/returns/create', [SalesReturnController::class, 'create'])
        ->name('returns.create')
        ->middleware('permission:returns.create');

    Route::get('/sales/returns/search-order', [SalesReturnController::class, 'searchOrder'])
        ->name('returns.search-order')
        ->middleware('permission:returns.create');

    Route::post('/sales/returns', [SalesReturnController::class, 'store'])
        ->name('returns.store')
        ->middleware('permission:returns.create');

    Route::get('/sales/returns/{return}', [SalesReturnController::class, 'show'])
        ->name('returns.show')
        ->middleware('permission:returns.view');

    Route::post('/sales/returns/{return}/approve', [SalesReturnController::class, 'approve'])
        ->name('returns.approve')
        ->middleware('permission:returns.approve');

    Route::post('/sales/returns/{return}/receive', [SalesReturnController::class, 'receive'])
        ->name('returns.receive')
        ->middleware('permission:returns.receive');

    Route::post('/sales/returns/{return}/qc', [SalesReturnController::class, 'qc'])
        ->name('returns.qc')
        ->middleware('permission:returns.inspect');

    Route::post('/sales/returns/{return}/exchange', [SalesReturnController::class, 'exchange'])
        ->name('returns.exchange')
        ->middleware('permission:returns.create');

    Route::post('/sales/returns/{return}/refund', [SalesReturnController::class, 'refund'])
        ->name('returns.refund')
        ->middleware('permission:returns.refund');

    Route::post('/sales/returns/{return}/cancel', [SalesReturnController::class, 'cancel'])
        ->name('returns.cancel')
        ->middleware('permission:returns.cancel');
});
