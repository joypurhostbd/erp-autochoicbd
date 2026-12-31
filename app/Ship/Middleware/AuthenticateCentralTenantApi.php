<?php

declare(strict_types=1);

namespace App\Ship\Middleware;

use App\Modules\SuperAdmin\Models\Tenant;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateCentralTenantApi
{
    /**
     * Handle an incoming request from a tenant application to the Central API.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = (string) ($request->header('X-Tenant-ID') ?: $request->header('X-Tenant-Id', ''));
        $token = (string) $request->header('X-Central-Token', '');

        if (empty($tenantId) || empty($token)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Missing required authentication headers (X-Tenant-ID, X-Central-Token).',
            ], 401);
        }

        // Optional clock skew check if timestamp provided
        $timestamp = (int) $request->header('X-Timestamp', 0);
        if ($timestamp > 0 && abs(time() - $timestamp) > 600) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Request timestamp expired or system clock skew exceeds 10 minutes.',
            ], 401);
        }

        /** @var Tenant|null $tenant */
        $tenant = Tenant::on('central')->where('id', $tenantId)->first();

        if (! $tenant) {
            return new JsonResponse([
                'success' => false,
                'message' => "Invalid tenant identifier '{$tenantId}'.",
            ], 401);
        }

        $expectedToken = (string) ($tenant->central_api_token ?: '');
        if (empty($expectedToken) || ! hash_equals($expectedToken, $token)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Invalid or expired central API token.',
            ], 401);
        }

        if (! $tenant->is_active || $tenant->is_suspended) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Tenant account is inactive or suspended: '.($tenant->suspension_reason ?: 'Please contact platform administration.'),
            ], 403);
        }

        $request->attributes->set('central_tenant', $tenant);

        return $next($request);
    }
}
