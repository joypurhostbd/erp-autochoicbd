<?php

namespace App\Ship\Middleware;

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Inventory\Models\Warehouse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCashSessionValid
{
    /** Routes that are always allowed (cash register flow). */
    protected array $allowedRoutes = [
        'tenant.logout',
        'documentation.index',
        'documentation.show',
        'cash-register.index',
        'cash-register.create',
        'cash-register.store',
        'cash-register.close-form',
        'cash-register.close',
        'cash-register.show',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs($this->allowedRoutes)) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user || $user->isSuperAdmin()) {
            return $next($request);
        }

        $tenant = tenant();
        if (! $tenant) {
            return $next($request);
        }

        $openSessions = CashRegisterSession::where('user_id', $user->id)
            ->where('status', CashRegisterSession::STATUS_OPEN)
            ->with('warehouse')
            ->orderBy('opened_at')
            ->get();

        $staleSession = $openSessions->first(fn ($s) => $s->isStale());
        if ($staleSession) {
            session()->put('cash_session_required', 'close');

            return redirect()->route('cash-register.close-form', $staleSession->id);
        }

        $hasValidOpen = $openSessions->contains(fn ($s) => ! $s->isStale());
        if ($hasValidOpen) {
            return $next($request);
        }

        // Check if an active open session exists for the user's default/active warehouse
        $warehouseId = Warehouse::resolveDefaultWarehouseId($user->id);
        if ($warehouseId) {
            $warehouseSession = CashRegisterSession::where('warehouse_id', $warehouseId)
                ->where('status', CashRegisterSession::STATUS_OPEN)
                ->orderByDesc('opened_at')
                ->first();

            if ($warehouseSession) {
                if ($warehouseSession->isStale()) {
                    session()->put('cash_session_required', 'close');

                    return redirect()->route('cash-register.close-form', $warehouseSession->id);
                }

                // Active valid session already exists for this warehouse
                session()->forget('cash_session_required');

                return $next($request);
            }
        }

        if (! $user->hasPermission('cash-register.open')) {
            return $next($request);
        }

        session()->flash('cash_session_required', 'register');

        return redirect()->route('cash-register.create');
    }
}
