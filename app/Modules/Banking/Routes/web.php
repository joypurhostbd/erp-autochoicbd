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

Route::name('banking.')->group(function () {
    Route::name('banks.')->group(function () {
        Route::get('/banking/banks', ListBanksAction::class)
            ->name('index')
            ->middleware('permission:banking.view');

        Route::get('/banking/banks/create', fn () => view('banking::banks.create'))
            ->name('create')
            ->middleware('permission:banking.create');

        Route::post('/banking/banks', CreateBankAction::class)
            ->name('store')
            ->middleware('permission:banking.create');

        Route::get('/banking/banks/{bank}', GetBankAction::class)
            ->name('show')
            ->middleware('permission:banking.view');

        Route::get('/banking/banks/{bank}/edit', fn ($bank) => view('banking::banks.edit', compact('bank')))
            ->name('edit')
            ->middleware('permission:banking.edit');

        Route::put('/banking/banks/{bank}', UpdateBankAction::class)
            ->name('update')
            ->middleware('permission:banking.edit');

        Route::delete('/banking/banks/{bank}', DeleteBankAction::class)
            ->name('destroy')
            ->middleware('permission:banking.delete');
    });

    Route::name('transfers.')->group(function () {
        Route::get('/banking/transfers', ListBankTransfersAction::class)
            ->name('index')
            ->middleware('permission:banking.transfer');

        Route::post('/banking/transfers', TransferFundsAction::class)
            ->name('store')
            ->middleware('permission:banking.transfer');
    });

    Route::name('movements.')->group(function () {
        Route::get('/banking/movements', ListCashMovementsAction::class)
            ->name('index')
            ->middleware('permission:banking.view');

        Route::post('/banking/movements', RecordCashMovementAction::class)
            ->name('store')
            ->middleware('permission:banking.create');
    });
});
