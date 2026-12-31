<?php

declare(strict_types=1);

use App\Modules\Banking\Actions\CreateBankAction;
use App\Modules\Banking\Actions\DeleteBankAction;
use App\Modules\Banking\Actions\GetBankAction;
use App\Modules\Banking\Actions\ListBanksAction;
use App\Modules\Banking\Actions\ListBankTransfersAction;
use App\Modules\Banking\Actions\ListCashMovementsAction;
use App\Modules\Banking\Actions\RecordCashMovementAction;
use App\Modules\Banking\Actions\TransferFundsAction;
use App\Modules\Banking\Actions\UpdateBankAction;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/banking/banks', ListBanksAction::class);
    Route::get('/banking/banks/{bank}', GetBankAction::class);
    Route::post('/banking/banks', CreateBankAction::class);
    Route::put('/banking/banks/{bank}', UpdateBankAction::class);
    Route::delete('/banking/banks/{bank}', DeleteBankAction::class);

    Route::get('/banking/transfers', ListBankTransfersAction::class);
    Route::post('/banking/transfers', TransferFundsAction::class);

    Route::get('/banking/movements', ListCashMovementsAction::class);
    Route::post('/banking/movements', RecordCashMovementAction::class);
});
