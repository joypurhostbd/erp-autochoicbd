<?php

declare(strict_types=1);

namespace App\Ship\Providers;

use App\Modules\Accounting\Events\VoucherPostedEvent;
use App\Modules\Accounting\Listeners\SyncAccountingOnSaleCompletedListener;
use App\Modules\Accounting\Listeners\UpdateLedgerBalanceListener;
use App\Modules\Crm\Listeners\UpdateCustomerDueListener;
use App\Modules\Inventory\Events\StockTransferredEvent;
use App\Modules\Inventory\Listeners\SyncInventoryOnSaleReturnedListener;
use App\Modules\Inventory\Listeners\SyncInventoryOnStockTransferredListener;
use App\Modules\Purchase\Events\PurchaseReceivedEvent;
use App\Modules\Purchase\Events\PurchaseReturnProcessedEvent;
use App\Modules\Purchase\Listeners\SyncInventoryOnPurchaseReceivedListener;
use App\Modules\Purchase\Listeners\SyncInventoryOnPurchaseReturnListener;
use App\Modules\Sales\Events\SaleCompletedEvent;
use App\Modules\Sales\Events\SaleReturnedEvent;
use App\Ship\Contracts\EventBusInterface;
use App\Ship\Middleware\ApplyTenantRouteDefaults;
use App\Ship\Middleware\TenantAuth;
use App\Ship\Services\EventBus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Register application services.
     */
    public function register(): void
    {
        $this->app->singleton(EventBusInterface::class, EventBus::class);

        $this->mergeModuleConfigs();

        // Auto-register per-module ServiceProviders
        $this->registerModuleServiceProviders();
    }

    /**
     * Bootstrap application services.
     */
    public function boot(): void
    {
        $modulesPath = $this->modulesPath();

        if (! is_dir($modulesPath)) {
            return;
        }

        $globalEnabled = config('modules.global_enabled', true);

        $modules = array_filter(scandir($modulesPath), function ($item) use ($modulesPath) {
            return is_dir($modulesPath.'/'.$item) && ! in_array($item, ['.', '..']);
        });

        foreach ($modules as $module) {
            $moduleLower = Str::lower($module);

            // Views are registered for every module regardless of its feature flag:
            // the flag gates module behaviour, not template availability, and legacy
            // fallbacks still render disabled modules' views.
            $this->registerModuleViews($modulesPath, $module, $moduleLower);

            if ($globalEnabled && config("modules.modules.{$moduleLower}.enabled", true)) {
                // Route binding is self-contained and loaded directly via each module's ServiceProvider
                $this->registerModuleMigrations($modulesPath, $module);
                $this->registerModuleCommands($modulesPath, $module);
            }
        }

        $this->registerDomainEventListeners();
    }

    /**
     * Explicitly map and register cross-module Domain Events to their Queued Listeners.
     */
    protected function registerDomainEventListeners(): void
    {
        Event::listen(
            SaleCompletedEvent::class,
            UpdateCustomerDueListener::class
        );

        Event::listen(
            SaleCompletedEvent::class,
            SyncAccountingOnSaleCompletedListener::class
        );

        Event::listen(
            SaleReturnedEvent::class,
            SyncInventoryOnSaleReturnedListener::class
        );

        Event::listen(
            VoucherPostedEvent::class,
            UpdateLedgerBalanceListener::class
        );

        Event::listen(
            PurchaseReceivedEvent::class,
            SyncInventoryOnPurchaseReceivedListener::class
        );

        Event::listen(
            PurchaseReturnProcessedEvent::class,
            SyncInventoryOnPurchaseReturnListener::class
        );

        Event::listen(
            StockTransferredEvent::class,
            SyncInventoryOnStockTransferredListener::class
        );
    }

    /**
     * Get the dynamic modules base directory path.
     */
    protected function modulesPath(): string
    {
        return config('modules.path', base_path('app/Modules'));
    }

    /**
     * Auto-register custom ServiceProvider classes for all modules.
     */
    protected function registerModuleServiceProviders(): void
    {
        $modulesPath = $this->modulesPath();
        if (! is_dir($modulesPath)) {
            return;
        }

        $modules = array_filter(scandir($modulesPath), function ($item) use ($modulesPath) {
            return is_dir($modulesPath.'/'.$item) && ! in_array($item, ['.', '..']);
        });

        foreach ($modules as $module) {
            $moduleStudly = Str::studly($module);
            $providerClass = "\\App\\Modules\\{$moduleStudly}\\Providers\\{$moduleStudly}ServiceProvider";

            if (class_exists($providerClass)) {
                $this->app->register($providerClass);
            }
        }
    }

    /**
     * Register module routes.
     *
     * Web routing is handled by web controllers delegating directly to modular Actions.
     * ModuleServiceProvider loads API routes dynamically for each enabled module.
     * Web routes in module directories are available for standalone modular use.
     */
    protected function registerModuleRoutes(string $basePath, string $module, string $moduleLower): void
    {
        $routesPath = "{$basePath}/{$module}/Routes";
        $isCentral = config("modules.modules.{$moduleLower}.is_central", false);

        // API: Sanctum auth for write operations + tenancy
        $apiTenancyMiddleware = ($isCentral || ! class_exists(InitializeTenancyByDomain::class)) ? [] : [
            InitializeTenancyByDomain::class,
            PreventAccessFromCentralDomains::class,
        ];

        $apiMiddleware = array_merge([
            'api',
        ], $apiTenancyMiddleware);

        if (file_exists("{$routesPath}/api.php") && config("modules.modules.{$moduleLower}.use_actions_for_api", true)) {
            Route::prefix('api/v1')
                ->middleware($apiMiddleware)
                ->group("{$routesPath}/api.php");
        }

        // Web: Session + Auth + Tenancy middleware for web routes in modules
        $requiresCashSession = (bool) config("modules.modules.{$moduleLower}.requires_cash_session", false);

        $webTenancyMiddleware = ($isCentral || ! class_exists(InitializeTenancyByDomain::class)) ? [] : array_values(array_filter([
            InitializeTenancyByDomain::class,
            PreventAccessFromCentralDomains::class,
            TenantAuth::class,
            'read-only.compliance',
            $requiresCashSession ? 'cash.session' : null,
        ]));

        $webMiddleware = array_merge([
            'web',
            ApplyTenantRouteDefaults::class,
        ], $webTenancyMiddleware);

        if (file_exists("{$routesPath}/web.php") && config("modules.modules.{$moduleLower}.use_actions_for_web", true)) {
            Route::middleware($webMiddleware)
                ->group("{$routesPath}/web.php");
        }
    }

    /**
     * Register module Blade views.
     */
    protected function registerModuleViews(string $basePath, string $module, string $moduleLower): void
    {
        $viewsPath = "{$basePath}/{$module}/UI/WEB/Views";
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, $moduleLower);
        }
    }

    /**
     * Register module database migrations.
     */
    protected function registerModuleMigrations(string $basePath, string $module): void
    {
        $migrationsPath = "{$basePath}/{$module}/Data/Migrations";
        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }

    /**
     * Register module Artisan commands.
     */
    protected function registerModuleCommands(string $basePath, string $module): void
    {
        $commandsPath = "{$basePath}/{$module}/Commands";
        if (is_dir($commandsPath)) {
            $files = glob("{$commandsPath}/*.php");
            $commands = [];
            foreach ($files as $file) {
                $commandClass = "App\\Modules\\{$module}\\Commands\\".basename($file, '.php');
                if (class_exists($commandClass)) {
                    $commands[] = $commandClass;
                }
            }
            if (! empty($commands)) {
                $this->commands($commands);
            }
        }
    }

    /**
     * Merge module specific configurations.
     */
    protected function mergeModuleConfigs(): void
    {
        $modulesConfigPath = config('modules.config_path', base_path('config/modules.php'));
        if (file_exists($modulesConfigPath)) {
            $this->mergeConfigFrom($modulesConfigPath, 'modules');
        }
    }
}
