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

Route::name('hr.')->group(function () {
    Route::name('employees.')->group(function () {
        Route::get('/hr/employees', SearchEmployeesAction::class)
            ->name('index')
            ->middleware('permission:hr.view');

        Route::get('/hr/employees/create', fn () => view('hr::employees.create'))
            ->name('create')
            ->middleware('permission:hr.employees.create');

        Route::post('/hr/employees', CreateEmployeeAction::class)
            ->name('store')
            ->middleware('permission:hr.employees.create');

        Route::get('/hr/employees/{employee}', GetEmployeeAction::class)
            ->name('show')
            ->middleware('permission:hr.view');

        Route::get('/hr/employees/{employee}/edit', fn ($employee) => view('hr::employees.edit', compact('employee')))
            ->name('edit')
            ->middleware('permission:hr.employees.edit');

        Route::put('/hr/employees/{employee}', UpdateEmployeeAction::class)
            ->name('update')
            ->middleware('permission:hr.employees.edit');

        Route::delete('/hr/employees/{employee}', DeleteEmployeeAction::class)
            ->name('destroy')
            ->middleware('permission:hr.employees.delete');
    });

    Route::name('attendance.')->group(function () {
        Route::get('/hr/attendance', GetAttendanceReportAction::class)
            ->name('report')
            ->middleware('permission:hr.attendance.view');

        Route::post('/hr/attendance', RecordAttendanceAction::class)
            ->name('record')
            ->middleware('permission:hr.attendance.record');

        Route::delete('/hr/attendance/{record}', DeleteAttendanceRecordAction::class)
            ->name('destroy')
            ->middleware('permission:hr.attendance.record');
    });

    Route::name('shifts.')->group(function () {
        Route::get('/hr/shifts', GetShiftHistoryAction::class)
            ->name('index')
            ->middleware('permission:hr.view');

        Route::post('/hr/shifts/start', StartShiftAction::class)
            ->name('start')
            ->middleware('permission:hr.view');

        Route::post('/hr/shifts/{shift}/end', EndShiftAction::class)
            ->name('end')
            ->middleware('permission:hr.view');
    });

    Route::name('commissions.')->group(function () {
        Route::get('/hr/commissions', GetCommissionsAction::class)
            ->name('index')
            ->middleware('permission:hr.view');

        Route::post('/hr/commissions/{commission}/paid', MarkCommissionPaidAction::class)
            ->name('markPaid')
            ->middleware('permission:hr.employees.edit');
    });
});
