<?php

declare(strict_types=1);

namespace App\Ship\Middleware;

use App\Modules\Integrations\Models\Webhook;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 19: Security Hardening — Webhook Rate Limiting Middleware
 *
 * Applies stricter rate limiting to webhook endpoints to prevent abuse.
 */
class WebhookRateLimit
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $maxAttempts = '100', string $decayMinutes = '1'): Response
    {
        $key = 'webhook:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, (int) $maxAttempts)) {
            return response()->json([
                'success' => false,
                'message' => 'Webhook rate limit exceeded.',
                'code' => 'WEBHOOK_RATE_LIMIT',
            ], 429);
        }

        RateLimiter::hit($key, max(1, (int) $decayMinutes) * 60);

        return $next($request);
    }
}
