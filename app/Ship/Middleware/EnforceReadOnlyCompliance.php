<?php

namespace App\Ship\Middleware;

use App\Modules\Settings\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceReadOnlyCompliance
{
    /**
     * Routes that are allowed to perform write operations even when read-only mode is on.
     */
    protected array $allowedRouteNames = [
        'tenant.logout',
        'settings.read-only-compliance.toggle',
        'settings.subscription.change-plan',
        'settings.subscription.upgrade',
        'settings.subscription.pay-invoice',
        'settings.subscription.print-invoice',
        'dashboard.verify-pin',
        'dashboard.clear-pin',
        'sales-orders.verify-pin',
        'income.verify-pin',
        'sales-orders.verify-pdf-pin',
        'purchase-orders.verify-pdf-pin',
        'reports.sales.verify-pdf-pin',
        'reports.purchase.verify-pdf-pin',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();
        if (! $tenant) {
            return $next($request);
        }

        $isGracePeriod = method_exists($tenant, 'isInGracePeriod') && $tenant->isInGracePeriod();
        $isComplianceMode = (bool) Setting::getValue('read_only_compliance_mode', false);
        $isDemoMode = (bool) config('app.demo_mode', false);

        $enabled = $isDemoMode || $isComplianceMode || $isGracePeriod;
        if (! $enabled) {
            return $next($request);
        }

        $method = strtoupper($request->method());
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'])) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if ($routeName && in_array($routeName, $this->allowedRouteNames)) {
            return $next($request);
        }

        if ($isGracePeriod) {
            $daysRemaining = method_exists($tenant, 'getGraceDaysRemaining') ? $tenant->getGraceDaysRemaining() : 0;
            $message = "Your store subscription has expired. The system is in read-only grace period ({$daysRemaining} day(s) remaining). Modifications are blocked. Please renew your subscription to restore full operations.";
        } elseif ($isDemoMode) {
            $message = 'Demo mode is active for this tenant. Demo users can explore but cannot modify data.';
        } else {
            $message = 'System is in read-only compliance mode. Modifications are not allowed.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'is_subscription_expired' => $isGracePeriod,
                'renewal_url' => $isGracePeriod ? route('settings.subscription.upgrade') : null,
            ], 403);
        }

        return redirect()->back()
            ->with('error', $message.($isGracePeriod ? ' Use Subscription settings to renew.' : ''));
    }
}
