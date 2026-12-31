<?php

declare(strict_types=1);

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 19: Security Hardening — API Rate Limiting Middleware
 *
 * Applies resilient rate limiting to API endpoints to prevent abuse.
 * Fails open if cache backend is temporarily unavailable to preserve high availability.
 */
class ApiRateLimit
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $maxAttempts = '60', string $decayMinutes = '1'): Response
    {
        $key = $this->resolveRateLimitKey($request);

        try {
            if (RateLimiter::tooManyAttempts($key, (int) $maxAttempts)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Too many requests. Please try again later.',
                    'code' => 'RATE_LIMIT_EXCEEDED',
                ], 429);
            }

            RateLimiter::hit($key, (int) $decayMinutes);
        } catch (\Throwable $e) {
            Log::warning("ApiRateLimit: Cache store unavailable ({$e->getMessage()}), failing open for key: {$key}");
        }

        $response = $next($request);

        // Add rate limit headers
        try {
            $response->headers->set('X-RateLimit-Limit', $maxAttempts);
            $response->headers->set('X-RateLimit-Remaining', (string) RateLimiter::remaining($key, (int) $maxAttempts));
        } catch (\Throwable) {
            // Gracefully ignore header set if cache backend is offline
        }

        return $response;
    }

    /**
     * Resolve the rate limit key for the request.
     */
    protected function resolveRateLimitKey(Request $request): string
    {
        $tenantId = (string) ($request->header('X-Tenant-ID') ?: $request->header('X-Tenant-Id', ''));
        if (! empty($tenantId)) {
            return 'central_api:tenant:'.$tenantId;
        }

        $user = $request->user();
        if ($user) {
            return 'api:'.$user->id;
        }

        return 'api:'.$request->ip();
    }
}
