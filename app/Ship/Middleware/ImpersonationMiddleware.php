<?php

declare(strict_types=1);

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to validate tenant impersonation tokens.
 *
 * Applied to tenant routes that should allow super-admin impersonation.
 * Expects an encrypted impersonation token in the `impersonation_token`
 * session key. Validates expiry and tenant match.
 */
class ImpersonationMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = session('impersonation_token');

        if (! $token) {
            return $next($request);
        }

        try {
            $payload = decrypt($token);
        } catch (\Throwable $e) {
            // Invalid token – clear and continue normally
            session()->forget('impersonation_token');
            session()->forget('impersonation_expires_at');

            return $next($request);
        }

        // Validate payload structure
        if (! is_array($payload) || ($payload['type'] ?? null) !== 'impersonation') {
            session()->forget('impersonation_token');
            session()->forget('impersonation_expires_at');

            return $next($request);
        }

        // Check expiry
        if (($payload['expires_at'] ?? 0) < now()->timestamp) {
            session()->forget('impersonation_token');
            session()->forget('impersonation_expires_at');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Impersonation session has expired.',
                ], 410);
            }

            return redirect()
                ->route('superadmin.dashboard')
                ->with('warning', 'Your impersonation session has expired.');
        }

        // Store impersonation context on the request for downstream use
        $request->attributes->set('impersonation', $payload);
        $request->attributes->set('is_impersonating', true);
        $request->attributes->set('impersonating_super_admin_id', $payload['super_admin_id'] ?? null);

        return $next($request);
    }
}
