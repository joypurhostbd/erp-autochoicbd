<?php

declare(strict_types=1);

namespace App\Modules\Settings\Providers;

use App\Modules\Settings\Actions\CreateBackupAction;
use App\Modules\Settings\Actions\GetBusinessSettingsAction;
use App\Modules\Settings\Actions\GetManagerPinSettingsAction;
use App\Modules\Settings\Actions\GetSystemStatusAction;
use App\Modules\Settings\Actions\ListBackupsAction;
use App\Modules\Settings\Actions\ListManagerPinOverridesAction;
use App\Modules\Settings\Actions\LogManagerPinOverrideAction;
use App\Modules\Settings\Actions\RestoreBackupAction;
use App\Modules\Settings\Actions\RotateLogsAction;
use App\Modules\Settings\Actions\ToggleMaintenanceModeAction;
use App\Modules\Settings\Actions\UpdateBusinessSettingsAction;
use App\Modules\Settings\Actions\UpdateInvoiceSettingsAction;
use App\Modules\Settings\Actions\UpdateManagerPinSettingsAction;
use App\Modules\Settings\Actions\UpdateSecuritySettingsAction;
use App\Modules\Settings\Actions\UpdateStoreProfileAction;
use App\Modules\Settings\Actions\VerifyManagerPinAction;
use App\Modules\Settings\Commands\RotateLogsCommand;
use App\Modules\Settings\Contracts\ManagerPinOverrideRepositoryInterface;
use App\Modules\Settings\Contracts\ManagerPinServiceInterface;
use App\Modules\Settings\Contracts\SettingsRepositoryInterface;
use App\Modules\Settings\Policies\StoreProfilePolicy;
use App\Modules\Settings\Repositories\ManagerPinOverrideRepository;
use App\Modules\Settings\Repositories\SettingsRepository;
use App\Modules\Settings\Services\ManagerPinService;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class SettingsServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(SettingsRepositoryInterface::class, SettingsRepository::class);
        $this->app->bind(ManagerPinOverrideRepositoryInterface::class, ManagerPinOverrideRepository::class);
        $this->app->bind(ManagerPinServiceInterface::class, ManagerPinService::class);

        $this->app->singleton(UpdateStoreProfileAction::class);
        $this->app->singleton(GetBusinessSettingsAction::class);
        $this->app->singleton(UpdateBusinessSettingsAction::class);
        $this->app->singleton(UpdateSecuritySettingsAction::class);
        $this->app->singleton(UpdateInvoiceSettingsAction::class);
        $this->app->singleton(CreateBackupAction::class);
        $this->app->singleton(ListBackupsAction::class);
        $this->app->singleton(RestoreBackupAction::class);
        $this->app->singleton(GetSystemStatusAction::class);
        $this->app->singleton(ToggleMaintenanceModeAction::class);
        $this->app->singleton(RotateLogsAction::class);

        // Manager PIN Actions
        $this->app->singleton(VerifyManagerPinAction::class);
        $this->app->singleton(UpdateManagerPinSettingsAction::class);
        $this->app->singleton(LogManagerPinOverrideAction::class);
        $this->app->singleton(GetManagerPinSettingsAction::class);
        $this->app->singleton(ListManagerPinOverridesAction::class);
    }

    public function boot(): void
    {
        Gate::policy('store-profile', StoreProfilePolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                RotateLogsCommand::class,
            ]);
        }

        $this->loadModularRoutes();
    }
}
