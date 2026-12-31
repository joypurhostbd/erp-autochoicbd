<?php

declare(strict_types=1);

namespace App\Modules\Reports\Providers;

use App\Modules\Reports\Actions\CreateScheduledReportAction;
use App\Modules\Reports\Actions\DeleteScheduledReportAction;
use App\Modules\Reports\Actions\ExportAuditLogsAction;
use App\Modules\Reports\Actions\GetAuditLogsAction;
use App\Modules\Reports\Actions\GetInventoryReportAction;
use App\Modules\Reports\Actions\GetProfitLossReportAction;
use App\Modules\Reports\Actions\GetPurchaseReportAction;
use App\Modules\Reports\Actions\GetSalesReportAction;
use App\Modules\Reports\Actions\ListScheduledReportsAction;
use App\Modules\Reports\Actions\RotateAuditLogsAction;
use App\Modules\Reports\Actions\UpdateScheduledReportAction;
use App\Modules\Reports\Commands\RotateAuditLogsCommand;
use App\Modules\Reports\Contracts\AuditLogRepositoryInterface;
use App\Modules\Reports\Contracts\ReportsRepositoryInterface;
use App\Modules\Reports\Policies\ReportPolicy;
use App\Modules\Reports\Repositories\AuditLogRepository;
use App\Modules\Reports\Repositories\ReportsRepository;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ReportsServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(ReportsRepositoryInterface::class, ReportsRepository::class);
        $this->app->bind(AuditLogRepositoryInterface::class, AuditLogRepository::class);

        $this->app->singleton(GetSalesReportAction::class);
        $this->app->singleton(GetPurchaseReportAction::class);
        $this->app->singleton(GetInventoryReportAction::class);
        $this->app->singleton(GetProfitLossReportAction::class);

        $this->app->singleton(CreateScheduledReportAction::class);
        $this->app->singleton(UpdateScheduledReportAction::class);
        $this->app->singleton(DeleteScheduledReportAction::class);
        $this->app->singleton(ListScheduledReportsAction::class);

        $this->app->singleton(GetAuditLogsAction::class);
        $this->app->singleton(ExportAuditLogsAction::class);
        $this->app->singleton(RotateAuditLogsAction::class);
    }

    public function boot(): void
    {
        // Register ReportPolicy for authorization of report generation/access
        Gate::policy('report', ReportPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                RotateAuditLogsCommand::class,
            ]);
        }

        $this->loadModularRoutes();
    }
}
