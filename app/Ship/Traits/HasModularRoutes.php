<?php

declare(strict_types=1);

namespace App\Ship\Traits;

use App\Ship\Middleware\ApplyTenantRouteDefaults;
use App\Ship\Middleware\TenantAuth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

trait HasModularRoutes
{
    /**
     * Boot and load routes for the current domain module directly from its Providers layer.
     */
    protected function loadModularRoutes(?string $moduleName = null): void
    {
        if ($moduleName === null) {
            $class = static::class;
            if (preg_match('/\\\\Modules\\\\([^\\\\]+)\\\\Providers\\\\/', $class, $matches)) {
                $moduleName = $matches[1];
            } else {
                return;
            }
        }

        $moduleLower = Str::lower($moduleName);

        $globalEnabled = config('modules.global_enabled', true);
        if (! $globalEnabled || ! config("modules.modules.{$moduleLower}.enabled", true)) {
            return;
        }

        $reflector = new \ReflectionClass(static::class);
        $moduleDir = dirname($reflector->getFileName(), 2);
        $routesPath = "{$moduleDir}/Routes";

        $isCentral = config("modules.modules.{$moduleLower}.is_central", false);

        // API Routes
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

        // Web Routes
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
}
