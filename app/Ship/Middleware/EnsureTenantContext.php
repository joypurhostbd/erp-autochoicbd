<?php

namespace App\Ship\Middleware;

use App\Modules\SuperAdmin\Models\Tenant;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantContext
{
    /**
     * Maximum time (in minutes) a super admin can maintain cross-tenant access.
     */
    protected int $crossTenantTimeoutMinutes = 15;

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Security hardening: Tenant identification must normally use Domain / Subdomain resolution.
        // Direct parameter/header switching is strictly restricted to authenticated Super Admins.
        $tenantId = $request->header('X-Tenant-ID')
            ?? $request->input('tenant_id')
            ?? null;

        if ($tenantId && Auth::check() && Auth::user()->isSuperAdmin()) {
            $tenant = Tenant::find($tenantId);
            if ($tenant) {
                // Enforce timeout: record the time of the cross-tenant switch in the session.
                // If the session already holds a cross-tenant switch that is older than the
                // allowed window, deny the switch and clear the stale session data.
                $sessionKey = 'super_admin_cross_tenant_started_at';
                $now = now();

                $lastSwitch = session($sessionKey);

                if ($lastSwitch && $now->diffInMinutes(Carbon::parse($lastSwitch)) > $this->crossTenantTimeoutMinutes) {
                    // Timeout exceeded — force the super admin to re-authenticate the switch
                    $request->session()->forget($sessionKey);

                    // Optionally flash a message so the UI can inform the user
                    return response()->json([
                        'error' => 'Cross-tenant access window expired. Please re-authenticate.',
                    ], 403);
                }

                // Record or refresh the switch timestamp
                $request->session()->put($sessionKey, $now->toDateTimeString());

                tenancy()->initialize($tenant);
            }
        }

        return $next($request);
    }
}
