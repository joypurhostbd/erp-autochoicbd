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

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/reports/sales', GetSalesReportAction::class);
    Route::get('/reports/purchases', GetPurchaseReportAction::class);
    Route::get('/reports/inventory', GetInventoryReportAction::class);
    Route::get('/reports/profit-loss', GetProfitLossReportAction::class);

    Route::get('/reports/scheduled', ListScheduledReportsAction::class);
    Route::post('/reports/scheduled', CreateScheduledReportAction::class);
    Route::put('/reports/scheduled/{report}', UpdateScheduledReportAction::class);
    Route::delete('/reports/scheduled/{report}', DeleteScheduledReportAction::class);
});
