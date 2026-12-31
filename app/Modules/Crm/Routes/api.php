<?php

declare(strict_types=1);

use App\Modules\Crm\Actions\CreateCustomerAction;
use App\Modules\Crm\Actions\DeleteCustomerAction;
use App\Modules\Crm\Actions\GetCustomerAction;
use App\Modules\Crm\Actions\SearchCustomersAction;
use App\Modules\Crm\Actions\UpdateCustomerAction;
use Illuminate\Support\Facades\Route;

Route::get('/customers', SearchCustomersAction::class);
Route::get('/customers/{customer}', GetCustomerAction::class);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/customers', CreateCustomerAction::class);
    Route::put('/customers/{customer}', UpdateCustomerAction::class);
    Route::delete('/customers/{customer}', DeleteCustomerAction::class);
});
