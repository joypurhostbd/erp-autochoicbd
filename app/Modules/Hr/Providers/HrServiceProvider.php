<?php

declare(strict_types=1);

namespace App\Modules\Hr\Providers;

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
use App\Modules\Hr\Contracts\CommissionSettingsServiceInterface;
use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Policies\EmployeePolicy;
use App\Modules\Hr\Repositories\HrRepository;
use App\Modules\Hr\Services\CommissionSettingsService;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class HrServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(HrRepositoryInterface::class, HrRepository::class);
        $this->app->bind(
            CommissionSettingsServiceInterface::class,
            CommissionSettingsService::class
        );

        $this->app->singleton(CreateEmployeeAction::class);
        $this->app->singleton(UpdateEmployeeAction::class);
        $this->app->singleton(DeleteEmployeeAction::class);
        $this->app->singleton(GetEmployeeAction::class);
        $this->app->singleton(SearchEmployeesAction::class);

        $this->app->singleton(RecordAttendanceAction::class);
        $this->app->singleton(GetAttendanceReportAction::class);
        $this->app->singleton(DeleteAttendanceRecordAction::class);

        $this->app->singleton(StartShiftAction::class);
        $this->app->singleton(EndShiftAction::class);
        $this->app->singleton(GetShiftHistoryAction::class);

        $this->app->singleton(GetCommissionsAction::class);
        $this->app->singleton(MarkCommissionPaidAction::class);
    }

    public function boot(): void
    {
        Gate::policy(Employee::class, EmployeePolicy::class);

        $this->loadModularRoutes();
    }
}
