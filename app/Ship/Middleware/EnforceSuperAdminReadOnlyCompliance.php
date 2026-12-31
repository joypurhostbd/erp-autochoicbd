<?php

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceSuperAdminReadOnlyCompliance
{
    /**
     * Routes allowed to write while super-admin read-only mode is enabled.
     */
    protected array $allowedRouteNames = [
        'super-admin.settings.read-only-compliance.update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $enabled = $this->isReadOnlyEnabled();
        if (! $enabled) {
            return $next($request);
        }

        $method = strtoupper($request->method());
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if ($routeName && in_array($routeName, $this->allowedRouteNames, true)) {
            return $next($request);
        }

        $demo = config('app.demo_mode');
        $message = $demo
            ? 'Demo mode is active for super-admin. This demo account cannot modify settings or data.'
            : 'Super-admin read-only compliance mode is active. Write operations are blocked.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        return redirect()->back()
            ->with('error', $message);
    }

    /**
     * Read toggle directly from .env to avoid stale config cache behavior.
     */
    private function isReadOnlyEnabled(): bool
    {
        // Global demo mode always enforces read-only for super-admin.
        if (config('app.demo_mode')) {
            return true;
        }

        $envPath = base_path('.env');
        if (! is_file($envPath)) {
            return (bool) config('app.super_admin_read_only_compliance_mode', false);
        }

        $contents = @file_get_contents($envPath);
        if ($contents === false) {
            return (bool) config('app.super_admin_read_only_compliance_mode', false);
        }

        if (! preg_match('/^SUPER_ADMIN_READ_ONLY_COMPLIANCE_MODE=(.*)$/m', $contents, $matches)) {
            return (bool) config('app.super_admin_read_only_compliance_mode', false);
        }

        $raw = strtolower(trim($matches[1], " \t\n\r\0\x0B\"'"));

        return in_array($raw, ['1', 'true', 'yes', 'on'], true);
    }
}
