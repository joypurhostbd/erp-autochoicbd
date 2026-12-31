<?php

declare(strict_types=1);

namespace App\Modules\Partner\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces security boundaries and financial data gating on partner support sessions.
 *
 * Ensures reseller support agents can assist clients with operations (POS, inventory,
 * catalog, general settings) without ever viewing or altering sensitive customer
 * financial ledgers, payroll records, or executive PIN overrides.
 */
class EnsureSupportSessionScope
{
    /**
     * Route name patterns forbidden to support_restricted sessions.
     *
     * @var list<string>
     */
    protected array $blockedRoutePrefixes = [
        'accounting.',
        'banking.',
        'vouchers.',
        'due-transactions.',
        'reports.financial',
        'reports.profit-loss',
        'reports.balance-sheet',
        'reports.trial-balance',
        'employees.disburse-salary',
        'commissions.',
        'settings.payment-gateways',
        'payment-gateways.',
        'settings.bank-accounts',
        'sales-orders.verify-pin',
        'dashboard.verify-pin',
    ];

    /**
     * Path segments forbidden to support_restricted sessions.
     *
     * @var list<string>
     */
    protected array $blockedPathPrefixes = [
        'accounting',
        'banking',
        'vouchers',
        'due-transactions',
        'reports/financial',
        'reports/profit-loss',
        'reports/balance-sheet',
        'commissions',
        'settings/payment-gateways',
        'settings/bank-accounts',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Zero impact if this request is not an active partner support session
        if (! $request->session()->get('partner_support_access')) {
            return $next($request);
        }

        // 1. Validate session expiration
        $expiresAt = $request->session()->get('partner_support_expires_at');
        if ($expiresAt && now()->timestamp > $expiresAt) {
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

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Partner support session has expired.',
                ], 410);
            }

            return redirect()->route('tenant.login')
                ->with('error', 'Partner support session has expired. Please launch a new session from the Partner Portal.');
        }

        // 2. Enforce restricted role scope boundaries
        $roleScope = (string) $request->session()->get('partner_support_role_scope', 'support_restricted');
        if ($roleScope === 'support_restricted' && $this->isBlockedFinancialRoute($request)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Access Denied: Partner support agents are restricted from accessing client financial ledgers, payroll, and banking details.',
                ], 403);
            }

            abort(403, 'Access Denied: Partner support agents are restricted from accessing client financial ledgers, payroll, and banking details.');
        }

        return $next($request);
    }

    /**
     * Check if the requested route or URL is a restricted financial resource.
     */
    protected function isBlockedFinancialRoute(Request $request): bool
    {
        $routeName = $request->route()?->getName();
        if ($routeName) {
            foreach ($this->blockedRoutePrefixes as $prefix) {
                if (str_starts_with($routeName, $prefix) || $routeName === rtrim($prefix, '.')) {
                    return true;
                }
            }
        }

        $path = trim($request->path(), '/');
        foreach ($this->blockedPathPrefixes as $pathPrefix) {
            if (str_starts_with($path, $pathPrefix)) {
                return true;
            }
        }

        return false;
    }
}
