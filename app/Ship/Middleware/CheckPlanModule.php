<?php

namespace App\Ship\Middleware;

use App\Modules\SuperAdmin\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPlanModule
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     * @param  string  $moduleSlug  The module slug required to access this route
     */
    public function handle(Request $request, Closure $next, string $moduleSlug): Response
    {
        $tenant = tenant();

        if (! $tenant) {
            abort(403, 'Tenant context not found.');
        }

        // Check if tenant has access to the required module
        if (! $tenant->hasModule($moduleSlug)) {
            $plan = $tenant->getPlanModel();
            $planName = $plan ? $plan->name : 'your current plan';

            abort(403, "This feature requires a module that is not available in {$planName}. Please upgrade your plan to access this feature.");
        }

        return $next($request);
    }
}
