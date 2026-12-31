<?php

namespace App\Ship\Middleware;

use App\Modules\Identity\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allow web-authenticated users (via TenantAuth) to access API routes
 * This is useful for POS and other web-based API calls
 */
class AllowWebAuthForAPI
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is authenticated via web session
        if (Auth::check()) {
            // User is authenticated, allow the request
            return $next($request);
        }

        // Check for super admin access via session
        $superAdminAccess = $request->session()->get('super_admin_access');
        $verifiedAt = $request->session()->get('master_password_verified_at');

        if ($superAdminAccess && $verifiedAt) {
            // Verify the session is still valid (within last 60 minutes)
            $verifiedTime = is_string($verifiedAt) ? Carbon::parse($verifiedAt) : $verifiedAt;
            if (now()->diffInMinutes($verifiedTime) < 60) {
                // Super admin with valid token-based access, allow
                return $next($request);
            }
        }

        // Not authenticated - return 401 JSON response
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated. Please log in to access this resource.',
        ], 401);
    }
}
