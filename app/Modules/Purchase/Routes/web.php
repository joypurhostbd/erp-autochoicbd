<?php

declare(strict_types=1);

use App\Modules\Purchase\Actions\ApprovePurchaseOrderAction;
use App\Modules\Purchase\Actions\CreatePurchaseOrderAction;
use App\Modules\Purchase\Actions\CreateSupplierAction;
use App\Modules\Purchase\Actions\DeletePurchaseOrderAction;
use App\Modules\Purchase\Actions\DeleteSupplierAction;
use App\Modules\Purchase\Actions\GetPurchaseOrderAction;
use App\Modules\Purchase\Actions\ListSuppliersAction;
use App\Modules\Purchase\Actions\ProcessPurchaseReturnAction;
use App\Modules\Purchase\Actions\ReceivePurchaseOrderAction;
use App\Modules\Purchase\Actions\RecordPurchasePaymentAction;
use App\Modules\Purchase\Actions\RecordPurchaseRefundAction;
use App\Modules\Purchase\Actions\SearchPurchaseOrdersAction;
use App\Modules\Purchase\Actions\UpdatePurchaseOrderAction;
use App\Modules\Purchase\Actions\UpdateSupplierAction;
use Illuminate\Support\Facades\Route;

Route::name('purchase.')->group(function () {
    Route::get('/purchase', SearchPurchaseOrdersAction::class)
        ->name('index')
        ->middleware('permission:purchase-orders.view');

    Route::get('/purchase/create', fn () => view('purchase-orders.create'))
        ->name('create')
        ->middleware('permission:purchase-orders.create');

    Route::post('/purchase', CreatePurchaseOrderAction::class)
        ->name('store')
        ->middleware('permission:purchase-orders.create');

    Route::get('/purchase/{po}', GetPurchaseOrderAction::class)
        ->name('show')
        ->middleware('permission:purchase-orders.view');

    Route::get('/purchase/{po}/edit', fn ($po) => view('purchase-orders.edit', compact('po')))
        ->name('edit')
        ->middleware('permission:purchase-orders.edit');

    Route::put('/purchase/{po}', UpdatePurchaseOrderAction::class)
        ->name('update')
        ->middleware('permission:purchase-orders.edit');

    Route::delete('/purchase/{po}', DeletePurchaseOrderAction::class)
        ->name('destroy')
        ->middleware('permission:purchase-orders.delete');

    Route::post('/purchase/{po}/receive', ReceivePurchaseOrderAction::class)
        ->name('receive')
        ->middleware('permission:purchase-orders.receive');

    Route::post('/purchase/{po}/approve', ApprovePurchaseOrderAction::class)
        ->name('approve')
        ->middleware('permission:purchase-orders.approve');

    Route::post('/purchase/{po}/return', ProcessPurchaseReturnAction::class)
        ->name('return')
        ->middleware('permission:purchase-orders.edit');

    Route::post('/purchase/returns/{returnRecord}/refund', RecordPurchaseRefundAction::class)
        ->name('returns.refund')
        ->middleware('permission:purchase-orders.edit');

    Route::post('/purchase/{po}/payment', RecordPurchasePaymentAction::class)
        ->name('payment')
        ->middleware('permission:purchase-orders.edit');
});

Route::name('suppliers.')->group(function () {
    Route::get('/suppliers', ListSuppliersAction::class)
        ->name('index')
        ->middleware('permission:suppliers.view');

    Route::post('/suppliers', CreateSupplierAction::class)
        ->name('store')
        ->middleware('permission:suppliers.create');

    Route::put('/suppliers/{supplier}', UpdateSupplierAction::class)
        ->name('update')
        ->middleware('permission:suppliers.edit');

    Route::delete('/suppliers/{supplier}', DeleteSupplierAction::class)
        ->name('destroy')
        ->middleware('permission:suppliers.delete');
});
