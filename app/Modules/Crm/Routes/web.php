<?php

declare(strict_types=1);

use App\Modules\Crm\Actions\AddStoreCreditAction;
use App\Modules\Crm\Actions\AdjustLoyaltyPointsAction;
use App\Modules\Crm\Actions\CreateCustomerAction;
use App\Modules\Crm\Actions\DeleteCustomerAction;
use App\Modules\Crm\Actions\GetCustomerAction;
use App\Modules\Crm\Actions\GetLoyaltyHistoryAction;
use App\Modules\Crm\Actions\PayCustomerDueAction;
use App\Modules\Crm\Actions\SearchCustomersAction;
use App\Modules\Crm\Actions\UpdateCustomerAction;
use Illuminate\Support\Facades\Route;

Route::name('customers.')->group(function () {
    Route::get('/customers', SearchCustomersAction::class)
        ->name('index')
        ->middleware('permission:customers.view');

    Route::get('/customers/create', fn () => view('customers.create'))
        ->name('create')
        ->middleware('permission:customers.create');

    Route::post('/customers', CreateCustomerAction::class)
        ->name('store')
        ->middleware('permission:customers.create');

    Route::get('/customers/{customer}', GetCustomerAction::class)
        ->name('show')
        ->middleware('permission:customers.view');

    Route::get('/customers/{customer}/edit', fn ($customer) => view('customers.edit', compact('customer')))
        ->name('edit')
        ->middleware('permission:customers.edit');

    Route::put('/customers/{customer}', UpdateCustomerAction::class)
        ->name('update')
        ->middleware('permission:customers.edit');

    Route::delete('/customers/{customer}', DeleteCustomerAction::class)
        ->name('destroy')
        ->middleware('permission:customers.delete');

    Route::get('/customers/{customer}/loyalty-history', GetLoyaltyHistoryAction::class)
        ->name('loyalty-history')
        ->middleware('permission:customers.view');

    Route::post('/customers/{customer}/loyalty-points', AdjustLoyaltyPointsAction::class)
        ->name('adjust-loyalty')
        ->middleware('permission:customers.edit');

    Route::post('/customers/{customer}/store-credit', AddStoreCreditAction::class)
        ->name('add-credit')
        ->middleware('permission:customers.edit');

    Route::post('/customers/{customer}/pay-due', PayCustomerDueAction::class)
        ->name('pay-due')
        ->middleware('permission:customers.edit');
});
