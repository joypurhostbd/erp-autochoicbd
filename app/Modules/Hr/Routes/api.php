<?php

declare(strict_types=1);

use App\Modules\Hr\Actions\CreateEmployeeAction;
use App\Modules\Hr\Actions\DeleteAttendanceRecordAction;
use App\Modules\Hr\Actions\DeleteEmployeeAction;
use App\Modules\Hr\Actions\EndShiftAction;
use App\Modules\Hr\Actions\GetAttendanceReportAction;
use App\Modules\Hr\Actions\GetCommissionsAction;
use App\Modules\Hr\Actions\GetEmployeeAction;
use App\Modules\Hr\Actions\GetShiftHistoryAction;
use App\Modules\Hr\Actions\MarkCommissionPaidAction;
use App\Modules\Hr\Actions\RecordAttendanceAction;
use App\Modules\Hr\Actions\SearchEmployeesAction;
use App\Modules\Hr\Actions\StartShiftAction;
use App\Modules\Hr\Actions\UpdateEmployeeAction;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/hr/employees', SearchEmployeesAction::class);
    Route::get('/hr/employees/{employee}', GetEmployeeAction::class);
    Route::post('/hr/employees', CreateEmployeeAction::class);
    Route::put('/hr/employees/{employee}', UpdateEmployeeAction::class);
    Route::delete('/hr/employees/{employee}', DeleteEmployeeAction::class);

    Route::get('/hr/attendance', GetAttendanceReportAction::class);
    Route::post('/hr/attendance', RecordAttendanceAction::class);
    Route::delete('/hr/attendance/{record}', DeleteAttendanceRecordAction::class);

    Route::get('/hr/shifts', GetShiftHistoryAction::class);
    Route::post('/hr/shifts/start', StartShiftAction::class);
    Route::post('/hr/shifts/{shift}/end', EndShiftAction::class);

    Route::get('/hr/commissions', GetCommissionsAction::class);
    Route::post('/hr/commissions/{commission}/paid', MarkCommissionPaidAction::class);
});
