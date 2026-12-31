<?php

declare(strict_types=1);

namespace App\Modules\Partner\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\ActivatePartnerTenantAction;
use App\Modules\Partner\Actions\ChangePartnerTenantPackageAction;
use App\Modules\Partner\Actions\CreatePartnerSupportSessionAction;
use App\Modules\Partner\Actions\GetPartnerTenantAction;
use App\Modules\Partner\Actions\ListPartnerTenantsAction;
use App\Modules\Partner\Actions\ProvisionPartnerTenantAction;
use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Actions\SuspendPartnerTenantAction;
use App\Modules\Partner\Dtos\CreateSupportSessionDto;
use App\Modules\Partner\Dtos\ProvisionPartnerTenantDto;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Services\PartnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerTenantController extends Controller
{
    public function __construct(
        protected PartnerContext $partnerContext,
        protected ListPartnerTenantsAction $listAction,
        protected GetPartnerTenantAction $getAction,
        protected ProvisionPartnerTenantAction $provisionAction,
        protected SuspendPartnerTenantAction $suspendAction,
        protected ActivatePartnerTenantAction $activateAction,
        protected ChangePartnerTenantPackageAction $changePackageAction,
        protected CreatePartnerSupportSessionAction $supportAction,
        protected ResolveEffectiveBrandingAction $brandingAction,
    ) {}

    /**
     * Display a listing of customer stores for this partner.
     */
    public function index(Request $request): View
    {
        $partner = $this->partnerContext->getPartner();
        $branding = $this->brandingAction->run($partner);

        $filters = [];
        if ($request->filled('search')) {
            $filters['search'] = (string) $request->input('search');
        }
        if ($request->filled('status')) {
            $status = (string) $request->input('status');
            if ($status === 'active') {
                $filters['is_active'] = true;
                $filters['is_suspended'] = false;
            } elseif ($status === 'suspended') {
                $filters['is_suspended'] = true;
            }
        }
        if ($request->filled('package_id')) {
            $filters['partner_package_id'] = (int) $request->input('package_id');
        }

        $tenants = $this->listAction->run(
            partnerId: $partner->id,
            perPage: 15,
            filters: $filters,
        );

        $packages = PartnerPackage::where('partner_id', $partner->id)->where('is_active', true)->get();

        return view('partner::tenants.index', compact('partner', 'branding', 'tenants', 'packages', 'filters'));
    }

    /**
     * Show the form for provisioning a new customer store.
     */
    public function create(): View|RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $branding = $this->brandingAction->run($partner);

        $packages = PartnerPackage::where('partner_id', $partner->id)->where('is_active', true)->get();

        $activeStores = $partner->tenants()->where('is_active', true)->where('is_suspended', false)->count();
        $quotaRemaining = max(0, $partner->max_tenants_quota - $activeStores);

        $billingAccount = $partner->billingAccount;
        $purchasingPower = $billingAccount ? $billingAccount->getAvailableBalance() : 0.00;
        $wholesaleCost = (float) ($partner->activeContract?->wholesale_price ?? 0.00);

        return view('partner::tenants.create', compact(
            'partner',
            'branding',
            'packages',
            'quotaRemaining',
            'purchasingPower',
            'wholesaleCost'
        ));
    }

    /**
     * Provision a new store on the platform.
     */
    public function store(Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();

        $request->validate([
            'tenant_id' => 'required|string|min:3|max:64|alpha_dash|regex:/^[a-z0-9-]+$/',
            'domain' => 'required|string|max:255',
            'partner_package_id' => 'required|integer',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255',
            'admin_password' => 'required|string|min:8',
            'contact_phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:1000',
        ]);

        $dto = ProvisionPartnerTenantDto::fromValidated($request->all(), $partner->id);

        $tenant = $this->provisionAction->run($dto);

        return redirect()->route('partner.tenants.show', $tenant->id)
            ->with('success', "Store [{$tenant->id}] has been provisioned successfully.");
    }

    /**
     * Display store details, limits, and configuration.
     */
    public function show(string $id): View
    {
        $partner = $this->partnerContext->getPartner();
        $branding = $this->brandingAction->run($partner);

        $tenant = $this->getAction->run($partner->id, $id);
        $packages = PartnerPackage::where('partner_id', $partner->id)->where('is_active', true)->get();
        $currentPackage = $tenant->partner_package_id
            ? PartnerPackage::withoutGlobalScopes()->find($tenant->partner_package_id)
            : null;

        return view('partner::tenants.show', compact('partner', 'branding', 'tenant', 'packages', 'currentPackage'));
    }

    /**
     * Suspend a customer store.
     */
    public function suspend(string $id, Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $reason = (string) $request->input('reason', 'Suspended by reseller administrator.');

        $this->suspendAction->run($partner->id, $id, $reason);

        return redirect()->back()
            ->with('success', "Store [{$id}] has been suspended.");
    }

    /**
     * Reactivate a suspended store.
     */
    public function activate(string $id): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();

        $this->activateAction->run($partner->id, $id);

        return redirect()->back()
            ->with('success', "Store [{$id}] has been reactivated.");
    }

    /**
     * Change store retail package plan.
     */
    public function changePackage(string $id, Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();

        $request->validate([
            'partner_package_id' => 'required|integer',
        ]);

        $this->changePackageAction->run(
            partnerId: $partner->id,
            tenant: $id,
            newPackageId: (int) $request->input('partner_package_id'),
            notes: (string) $request->input('notes', 'Package changed via Partner Portal.')
        );

        return redirect()->back()
            ->with('success', "Store [{$id}] package has been updated.");
    }

    /**
     * Launch audited, restricted support session directly into tenant store.
     */
    public function launchSupport(string $id, Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $staffUser = $this->partnerContext->getStaffUser();

        $dto = CreateSupportSessionDto::fromArray([
            'tenant_id' => $id,
            'purpose' => $request->input('purpose', 'Operational troubleshooting support session'),
            'support_ticket_id' => $request->input('support_ticket_id'),
            'duration_minutes' => (int) $request->input('duration_minutes', 30),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $tokenDto = $this->supportAction->run($partner, $staffUser, $dto);

        if (empty($tokenDto->launchUrl)) {
            return redirect()->back()
                ->with('error', 'Store has no configured domains for support access.');
        }

        return redirect()->away($tokenDto->launchUrl);
    }
}
