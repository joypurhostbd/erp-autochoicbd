<?php

declare(strict_types=1);

namespace App\Ship\Providers;

use App\Modules\SuperAdmin\Commands\TenantStorageMigrateCommand;
use App\Modules\SuperAdmin\Commands\TenantStorageNormalizePathsCommand;
use App\Ship\Storage\Commands\EnforceStorageRetentionCommand;
use App\Ship\Storage\Contracts\TenantStorageInterface;
use App\Ship\Storage\Services\StorageMigrationService;
use App\Ship\Storage\Services\TenantStorageManager;
use Illuminate\Support\ServiceProvider;

class StorageServiceProvider extends ServiceProvider
{
    /**
     * Register storage services in the IoC container.
     */
    public function register(): void
    {
        $this->app->singleton(TenantStorageManager::class, function ($app) {
            return new TenantStorageManager($app);
        });

        $this->app->bind(TenantStorageInterface::class, function ($app) {
            return $app->make(TenantStorageManager::class);
        });

        $this->app->singleton(StorageMigrationService::class, function ($app) {
            return new StorageMigrationService($app->make(TenantStorageManager::class));
        });
    }

    /**
     * Bootstrap storage services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                TenantStorageMigrateCommand::class,
                TenantStorageNormalizePathsCommand::class,
                EnforceStorageRetentionCommand::class,
            ]);
        }
    }
}
