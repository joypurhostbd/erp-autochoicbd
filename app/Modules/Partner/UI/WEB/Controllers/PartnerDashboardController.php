<?php

declare(strict_types=1);

namespace App\Modules\Partner\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Services\PartnerContext;
use Illuminate\View\View;

class PartnerDashboardController extends Controller
{
    public function __construct(
        protected PartnerContext $partnerContext,
        protected ResolveEffectiveBrandingAction $brandingAction,
    ) {}

    /**
     * Display the partner control plane dashboard.
     */
    public function index(): View
    {
        $partner = $this->partnerContext->getPartner();
        $staffUser = $this->partnerContext->getStaffUser();

        $activeStores = $partner->tenants()->where('is_active', true)->where('is_suspended', false)->count();
        $totalStores = $partner->tenants()->count();
        $suspendedStores = $partner->tenants()->where('is_suspended', true)->count();
        $quotaRemaining = max(0, $partner->max_tenants_quota - $activeStores);

        $billingAccount = $partner->billingAccount;
        $cachedBalance = $billingAccount?->cached_balance ?? 0.00;
        $creditLimit = $billingAccount?->credit_limit ?? 0.00;
        $availablePurchasingPower = $billingAccount ? $billingAccount->getAvailableBalance() : 0.00;

        $activeContract = $partner->activeContract;
        $packagesCount = $partner->packages()->count();

        $recentStores = $partner->tenants()->latest('created_at')->take(5)->get();
        $recentTransactions = $partner->walletTransactions()->latest('created_at')->take(5)->get();

        $branding = $this->brandingAction->run($partner);

        $stats = [
            'totalStores' => $totalStores,
            'activeStores' => $activeStores,
            'suspendedStores' => $suspendedStores,
            'maxQuota' => $partner->max_tenants_quota,
            'quotaRemaining' => $quotaRemaining,
            'cachedBalance' => $cachedBalance,
            'creditLimit' => $creditLimit,
            'purchasingPower' => $availablePurchasingPower,
            'packagesCount' => $packagesCount,
        ];

        return view('partner::dashboard', compact(
            'partner',
            'staffUser',
            'branding',
            'stats',
            'activeContract',
            'recentStores',
            'recentTransactions'
        ));
    }
}
