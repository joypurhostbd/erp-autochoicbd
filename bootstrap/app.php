<?php

use App\Modules\SuperAdmin\UI\WEB\Controllers\LandingController;
use App\Ship\Middleware\ApiRateLimit;
use App\Ship\Middleware\ApplyTenantCurrencyDisplay;
use App\Ship\Middleware\Authenticate;
use App\Ship\Middleware\CheckPermission;
use App\Ship\Middleware\CheckPlanModule;
use App\Ship\Middleware\EnforceReadOnlyCompliance;
use App\Ship\Middleware\EnforceSuperAdminReadOnlyCompliance;
use App\Ship\Middleware\EnsureCashSessionValid;
use App\Ship\Middleware\EnsureDocumentationAuth;
use App\Ship\Middleware\EnsureTenantDocumentationAuth;
use App\Ship\Middleware\SecurityHeaders;
use App\Ship\Middleware\SetCacheHeaders;
use App\Ship\Middleware\ValidateFileUpload;
use App\Ship\Middleware\WebhookRateLimit;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Tenant routes are loaded after web routes, so web routes have priority
            // The PreventAccessFromCentralDomains middleware will abort tenant routes on central domains
            if (file_exists(base_path('routes/tenant.php'))) {
                Route::group([], base_path('routes/tenant.php'));
            }

            // Ensure central root URL is served by central landing page (not tenant landing).
            foreach (['localhost', '127.0.0.1'] as $centralHost) {
                Route::middleware('web')
                    ->domain($centralHost)
                    ->get('/', [LandingController::class, 'index'])
                    ->name("landing.{$centralHost}");
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Allow API access from React app without CSRF for API routes
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'integrations/woocommerce/webhook',
            'maintenance/unlock',
            'health',
        ]);

        // Allow maintenance recovery endpoint while app is down.
        $middleware->preventRequestsDuringMaintenance(except: [
            'maintenance/unlock',
            'health',
        ]);

        // Add cache control and security headers middleware to web routes
        $middleware->web(append: [
            ApplyTenantCurrencyDisplay::class,
            SetCacheHeaders::class,
            SecurityHeaders::class,
        ]);

        // Register security middleware aliases
        $middleware->alias([
            'permission' => CheckPermission::class,
            'plan.module' => CheckPlanModule::class,
            'auth' => Authenticate::class,
            'cash.session' => EnsureCashSessionValid::class,
            'read-only.compliance' => EnforceReadOnlyCompliance::class,
            'super-admin.read-only.compliance' => EnforceSuperAdminReadOnlyCompliance::class,
            'docs.auth' => EnsureDocumentationAuth::class,
            'docs.tenant.auth' => EnsureTenantDocumentationAuth::class,
            'api.rate-limit' => ApiRateLimit::class,
            'webhook.rate-limit' => WebhookRateLimit::class,
            'validate.upload' => ValidateFileUpload::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle unauthenticated requests for API routes
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            // Always return JSON for API routes
            if ($request->is('api/*') || $request->expectsJson()) {
                if ($exception instanceof AuthenticationException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthenticated. Please log in to access this resource.',
                    ], 401);
                }

                if ($exception instanceof ValidationException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Validation failed.',
                        'errors' => $exception->errors(),
                    ], 422);
                }

                // Handle route not found errors for API
                if ($exception instanceof NotFoundHttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Route not found.',
                    ], 404);
                }
            }

            return $response;
        });

        // Override the default unauthenticated redirect for API routes
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Please log in to access this resource.',
                ], 401);
            }
        });
    })->create();
