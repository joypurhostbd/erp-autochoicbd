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

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/purchase', SearchPurchaseOrdersAction::class);
    Route::get('/purchase/{po}', GetPurchaseOrderAction::class);
    Route::post('/purchase', CreatePurchaseOrderAction::class);
    Route::put('/purchase/{po}', UpdatePurchaseOrderAction::class);
    Route::delete('/purchase/{po}', DeletePurchaseOrderAction::class);
    Route::post('/purchase/{po}/receive', ReceivePurchaseOrderAction::class)->middleware('permission:purchase-orders.receive');
    Route::post('/purchase/{po}/approve', ApprovePurchaseOrderAction::class);
    Route::post('/purchase/{po}/return', ProcessPurchaseReturnAction::class);
    Route::post('/purchase/returns/{returnRecord}/refund', RecordPurchaseRefundAction::class);
    Route::post('/purchase/{po}/payment', RecordPurchasePaymentAction::class);

    Route::get('/suppliers', ListSuppliersAction::class);
    Route::post('/suppliers', CreateSupplierAction::class);
    Route::put('/suppliers/{supplier}', UpdateSupplierAction::class);
    Route::delete('/suppliers/{supplier}', DeleteSupplierAction::class);
});
