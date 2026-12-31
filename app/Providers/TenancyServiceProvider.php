<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\SuperAdmin\Jobs\CreateTenantAdminUser;
use App\Modules\SuperAdmin\Jobs\CreateTenantDatabase;
use App\Modules\SuperAdmin\Jobs\MigrateTenantDatabase;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Tenancy\Commands\StandaloneTenantMigrateCommand;
use App\Ship\Tenancy\Commands\StandaloneTenantRollbackCommand;
use App\Ship\Tenancy\Commands\StandaloneTenantSeedCommand;
use App\Ship\Tenancy\Resolvers\StandaloneDomainTenantResolver;
use App\Support\TenantDomain;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Commands\Migrate;
use Stancl\Tenancy\Commands\Rollback;
use Stancl\Tenancy\Commands\Seed;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;

class TenancyServiceProvider extends ServiceProvider
{
    // By default, no namespace is used to support the callable array syntax.
    public static string $controllerNamespace = '';

    public function events()
    {
        return [
            // Tenant events
            Events\CreatingTenant::class => [],
            Events\TenantCreated::class => (app()->environment('testing') && config('database.default') === 'sqlite') ? [] : [
                JobPipeline::make([
                    CreateTenantDatabase::class,
                    MigrateTenantDatabase::class,
                    CreateTenantAdminUser::class,
                ])->send(function (Events\TenantCreated $event) {
                    return $event->tenant;
                })->shouldBeQueued(false),
            ],
            Events\SavingTenant::class => [],
            Events\TenantSaved::class => [],
            Events\UpdatingTenant::class => [],
            Events\TenantUpdated::class => [],
            Events\DeletingTenant::class => [],
            Events\TenantDeleted::class => (app()->environment('testing') && config('database.default') === 'sqlite') ? [] : [
                JobPipeline::make([
                    Jobs\DeleteDatabase::class,
                ])->send(function (Events\TenantDeleted $event) {
                    return $event->tenant;
                })->shouldBeQueued(false),
            ],

            // Domain events
            Events\CreatingDomain::class => [
                function (Events\CreatingDomain $event): void {
                    $event->domain->domain = TenantDomain::normalizeForStorage(
                        (string) $event->domain->domain
                    );
                },
            ],
            Events\DomainCreated::class => [],
            Events\SavingDomain::class => [],
            Events\DomainSaved::class => [],
            Events\UpdatingDomain::class => [],
            Events\DomainUpdated::class => [],
            Events\DeletingDomain::class => [],
            Events\DomainDeleted::class => [],

            // Database events
            Events\DatabaseCreated::class => [],
            Events\DatabaseMigrated::class => [],
            Events\DatabaseSeeded::class => [],
            Events\DatabaseRolledBack::class => [],
            Events\DatabaseDeleted::class => [],

            // Tenancy events
            Events\InitializingTenancy::class => [],
            Events\TenancyInitialized::class => [
                Listeners\BootstrapTenancy::class,
            ],

            Events\EndingTenancy::class => [],
            Events\TenancyEnded::class => [
                Listeners\RevertToCentralContext::class,
            ],

            Events\BootstrappingTenancy::class => [],
            Events\TenancyBootstrapped::class => [],
            Events\RevertingToCentralContext::class => [],
            Events\RevertedToCentralContext::class => [],

            // Resource syncing
            Events\SyncedResourceSaved::class => [
                Listeners\UpdateSyncedResource::class,
            ],

            // Fired only when a synced resource is changed in a different DB than the origin DB (to avoid infinite loops)
            Events\SyncedResourceChangedInForeignDatabase::class => [],
        ];
    }

    public function register()
    {
        if (config('tenancy.standalone_mode')) {
            $this->app->bind(
                DomainTenantResolver::class,
                StandaloneDomainTenantResolver::class
            );

            $this->app->singleton(Migrate::class, function ($app) {
                return new StandaloneTenantMigrateCommand($app['migrator'], $app['events']);
            });

            $this->app->singleton(Rollback::class, function ($app) {
                return new StandaloneTenantRollbackCommand($app['migrator']);
            });

            $this->app->singleton(Seed::class, function ($app) {
                return new StandaloneTenantSeedCommand($app['db']);
            });
        }
    }

    public function boot()
    {
        $this->bootEvents();
        $this->mapRoutes();

        $this->makeTenancyMiddlewareHighestPriority();

        if (config('tenancy.standalone_mode')) {
            $this->commands([
                StandaloneTenantMigrateCommand::class,
                StandaloneTenantRollbackCommand::class,
                StandaloneTenantSeedCommand::class,
            ]);
            $this->loadMigrationsFrom(database_path('migrations/tenant'));
        }
    }

    protected function bootEvents()
    {
        foreach ($this->events() as $event => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof JobPipeline) {
                    $listener = $listener->toListener();
                }

                Event::listen($event, $listener);
            }
        }
    }

    protected function mapRoutes()
    {
        // Tenant routes are registered in bootstrap/app.php
    }

    protected function makeTenancyMiddlewareHighestPriority()
    {
        $tenancyMiddleware = [
            // Even higher priority than the initialization middleware
            Middleware\PreventAccessFromCentralDomains::class,

            Middleware\InitializeTenancyByDomain::class,
            Middleware\InitializeTenancyBySubdomain::class,
            Middleware\InitializeTenancyByDomainOrSubdomain::class,
            Middleware\InitializeTenancyByPath::class,
            Middleware\InitializeTenancyByRequestData::class,
        ];

        foreach (array_reverse($tenancyMiddleware) as $middleware) {
            $this->app[Kernel::class]->prependToMiddlewarePriority($middleware);
        }
    }
}
