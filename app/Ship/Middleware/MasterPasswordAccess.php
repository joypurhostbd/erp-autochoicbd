<?php

namespace App\Ship\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MasterPasswordAccess
{
    /**
     * Handle an incoming request.
     *
     * This middleware checks if the request is from a Super Admin with valid master password verification.
     * If Super Admin is accessing tenant routes, they need to have verified master password in session.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if super admin is logged in
        if (! Auth::check() || ! Auth::user()->isSuperAdmin()) {
            // Not a super admin, continue normally (let tenant auth handle it)
            return $next($request);
        }

        // Super Admin is logged in - check if master password was verified
        $verifiedAt = $request->session()->get('master_password_verified_at');

        // Check if verification is still valid (within last 60 minutes)
        if ($verifiedAt && now()->diffInMinutes($verifiedAt) < 60) {
            // Master password verified and still valid, allow access
            return $next($request);
        }

        // Clear expired verification
        $request->session()->forget(['master_password_verified', 'master_password_verified_at']);

        // Master password not verified or expired, redirect to login
        // For tenant routes, redirect to tenant login instead
        if (tenant()) {
            return redirect()->route('tenant.login')
                ->with('error', 'Master password verification required. Please log in again.');
        }

        return redirect()->route('super-admin.login')
            ->with('error', 'Session expired. Please log in again.');
    }
}
