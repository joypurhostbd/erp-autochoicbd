<?php

declare(strict_types=1);

use App\Modules\Reports\Actions\CreateScheduledReportAction;
use App\Modules\Reports\Actions\DeleteScheduledReportAction;
use App\Modules\Reports\Actions\GetInventoryReportAction;
use App\Modules\Reports\Actions\GetProfitLossReportAction;
use App\Modules\Reports\Actions\GetPurchaseReportAction;
use App\Modules\Reports\Actions\GetSalesReportAction;
use App\Modules\Reports\Actions\ListScheduledReportsAction;
use App\Modules\Reports\Actions\UpdateScheduledReportAction;
use Illuminate\Support\Facades\Route;

Route::name('reports.')->group(function () {
    Route::get('/reports/sales', GetSalesReportAction::class)
        ->name('sales')
        ->middleware('permission:reports.sales');

    Route::get('/reports/purchases', GetPurchaseReportAction::class)
        ->name('purchases')
        ->middleware('permission:reports.purchases');

    Route::get('/reports/inventory', GetInventoryReportAction::class)
        ->name('inventory')
        ->middleware('permission:reports.inventory');

    Route::get('/reports/profit-loss', GetProfitLossReportAction::class)
        ->name('profit_loss')
        ->middleware('permission:reports.financial');

    Route::name('scheduled.')->group(function () {
        Route::get('/reports/scheduled', ListScheduledReportsAction::class)
            ->name('index')
            ->middleware('permission:reports.scheduled');

        Route::post('/reports/scheduled', CreateScheduledReportAction::class)
            ->name('store')
            ->middleware('permission:reports.scheduled');

        Route::put('/reports/scheduled/{report}', UpdateScheduledReportAction::class)
            ->name('update')
            ->middleware('permission:reports.scheduled');

        Route::delete('/reports/scheduled/{report}', DeleteScheduledReportAction::class)
            ->name('destroy')
            ->middleware('permission:reports.scheduled');
    });
});
