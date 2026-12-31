<?php

namespace App\Ship\Middleware;

use App\Modules\SuperAdmin\Models\Tenant;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TenantAuth
{
    /**
     * Check if tenant can be accessed (not deactivated, suspended, or hard-expired).
     * Returns true if tenant can be accessed, or an error message string if not.
     */
    protected function checkTenantStatus($tenant)
    {
        if (! $tenant) {
            return 'Unable to identify tenant. Please check your domain configuration.';
        }

        if (method_exists($tenant, 'checkAccessStatus')) {
            return $tenant->checkAccessStatus();
        }

        return true;
    }

    /**
     * Handle an incoming request.
     *
     * This middleware ensures that either:
     * 1. A tenant user is logged in, OR
     * 2. A super admin is logged in with valid master password verification
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Allow login routes and token verification
        if ($request->routeIs('tenant.login*') || $request->routeIs('tenant.super-admin.verify-token') || $request->routeIs('tenant.partner.verify-support-token')) {
            return $next($request);
        }

        // Check for partner support access via session
        $partnerSupportAccess = $request->session()->get('partner_support_access');
        if ($partnerSupportAccess) {
            $expiresAt = $request->session()->get('partner_support_expires_at');
            if ($expiresAt && now()->timestamp <= $expiresAt) {
                // Check tenant status
                $tenant = tenant();
                if ($tenant) {
                    $statusCheck = $this->checkTenantStatus($tenant);
                    if ($statusCheck !== true) {
                        Auth::logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();

                        return redirect()->route('tenant.login')->with('error', $statusCheck);
                    }
                }

                return $next($request);
            } else {
                // Expired support session, clear it
                Auth::logout();
                $request->session()->forget([
                    'partner_support_access',
                    'partner_support_session_id',
                    'partner_support_partner_id',
                    'partner_support_user_id',
                    'partner_support_role_scope',
                    'partner_support_expires_at',
                    'partner_support_impersonated_user_id',
                ]);

                return redirect()->route('tenant.login')->with('error', 'Partner support session has expired.');
            }
        }

        // Check for super admin access via token (cross-domain access)
        $superAdminAccess = $request->session()->get('super_admin_access');
        $verifiedAt = $request->session()->get('master_password_verified_at');

        if ($superAdminAccess && $verifiedAt) {
            // Verify the session is still valid (within last 60 minutes)
            $verifiedTime = is_string($verifiedAt) ? Carbon::parse($verifiedAt) : $verifiedAt;
            if (now()->diffInMinutes($verifiedTime) < 60) {
                // Super admin with valid token-based access, check tenant status
                $tenant = tenant();
                if ($tenant) {
                    $statusCheck = $this->checkTenantStatus($tenant);
                    if ($statusCheck !== true) {
                        // Tenant status changed, clear session and redirect
                        Auth::logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();

                        return redirect()->route('tenant.login')
                            ->with('error', $statusCheck);
                    }
                }

                // Super admin with valid token-based access, allow
                return $next($request);
            } else {
                // Session expired, clear it
                $request->session()->forget(['super_admin_access', 'super_admin_id', 'master_password_verified', 'master_password_verified_at']);
            }
        }

        // Check if regular tenant user is authenticated
        if (Auth::check()) {
            $user = Auth::user();

            // Check if super admin with master password verification (from tenant login page)
            if ($user->isSuperAdmin()) {
                $verifiedAt = $request->session()->get('master_password_verified_at');

                // Check if master password verification is still valid (within last 60 minutes)
                if ($verifiedAt) {
                    $verifiedTime = is_string($verifiedAt) ? Carbon::parse($verifiedAt) : $verifiedAt;
                    if (now()->diffInMinutes($verifiedTime) < 60) {
                        // Super admin with valid master password, check tenant status
                        $tenant = tenant();
                        if ($tenant) {
                            $statusCheck = $this->checkTenantStatus($tenant);
                            if ($statusCheck !== true) {
                                // Tenant status changed, logout and redirect
                                Auth::logout();
                                $request->session()->invalidate();
                                $request->session()->regenerateToken();

                                return redirect()->route('tenant.login')
                                    ->with('error', $statusCheck);
                            }
                        }

                        // Super admin with valid master password, allow access
                        return $next($request);
                    }
                }

                // Super admin but no valid master password verification
                // Redirect to tenant login (they can use master password there)
                return redirect()->route('tenant.login')
                    ->with('error', 'Master password verification required for Super Admin access.');
            }

            // Regular tenant user - check tenant status
            $tenant = tenant();
            if ($tenant) {
                $statusCheck = $this->checkTenantStatus($tenant);
                if ($statusCheck !== true) {
                    // Tenant status changed (deactivated/suspended), logout and redirect
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('tenant.login')
                        ->with('error', $statusCheck);
                }

                // If tenant is in captive renewal mode (hard expired), restrict navigation strictly to subscription pages
                if (method_exists($tenant, 'isCaptiveRenewal') && $tenant->isCaptiveRenewal()) {
                    $routeName = $request->route()?->getName();
                    if (! $this->isAllowedCaptiveRoute($request, $routeName)) {
                        return redirect()->route('settings.subscription.upgrade')
                            ->with('warning', 'Your store subscription has expired. Please renew or select a plan to restore full access.');
                    }
                }
            }

            // Regular tenant user, allow access
            return $next($request);
        }

        // No authentication - redirect to login
        // Store the intended URL so we can redirect back after login
        if (! $request->routeIs('tenant.login*')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('tenant.login')
            ->with('error', 'Please log in to access this page.');
    }

    /**
     * Check if the requested route is allowed when the tenant is in captive renewal mode.
     */
    protected function isAllowedCaptiveRoute(Request $request, ?string $routeName): bool
    {
        if (! $routeName) {
            return false;
        }

        if (in_array($routeName, [
            'tenant.logout',
            'settings.subscription.index',
            'settings.subscription.upgrade',
            'settings.subscription.change-plan',
            'settings.subscription.pay-invoice',
            'settings.subscription.print-invoice',
        ], true)) {
            return true;
        }

        if (str_starts_with($routeName, 'settings.subscription.')) {
            return true;
        }

        return false;
    }
}
