<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\AdjustWalletBalanceAction;
use App\Modules\Partner\Actions\CentrallyRevokeSupportSessionAction;
use App\Modules\Partner\Actions\OnboardPartnerAction;
use App\Modules\Partner\Actions\UpdatePartnerStatusAction;
use App\Modules\Partner\Actions\UpdatePartnerTierAction;
use App\Modules\Partner\Actions\UpdatePartnerWalletCreditLimitAction;
use App\Modules\Partner\Actions\UpdatePartnerWholesaleContractAction;
use App\Modules\Partner\Dtos\AdjustWalletBalanceDto;
use App\Modules\Partner\Dtos\OnboardPartnerDto;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Enums\PartnerTier;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerCommercialTier;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Models\PartnerSupportSession;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Modules\SuperAdmin\Models\Module;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperAdminPartnerController extends Controller
{
    public function __construct(
        protected OnboardPartnerAction $onboardAction,
        protected UpdatePartnerWholesaleContractAction $updateContractAction,
        protected UpdatePartnerStatusAction $updateStatusAction,
        protected UpdatePartnerTierAction $updateTierAction,
        protected AdjustWalletBalanceAction $adjustWalletAction,
        protected UpdatePartnerWalletCreditLimitAction $updateCreditLimitAction,
        protected CentrallyRevokeSupportSessionAction $revokeSupportAction,
        protected PartnerTelemetryService $telemetryService,
    ) {}

    /**
     * Display a listing of reseller partners with metrics and filters.
     */
    public function index(Request $request): View
    {
        $query = Partner::query()->withCount(['tenants', 'packages', 'users']);

        if ($request->filled('search')) {
            $search = (string) $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('contact_email', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('tier')) {
            $query->where('tier', $request->input('tier'));
        }

        $partners = $query->latest('id')->paginate(15)->withQueryString();

        // Platform KPI statistics
        $totalPartners = Partner::count();
        $activePartners = Partner::where('status', PartnerStatus::ACTIVE->value)->count();
        $suspendedPartners = Partner::where('status', PartnerStatus::SUSPENDED->value)->count();
        $totalResellerStores = Tenant::on('central')->whereNotNull('partner_id')->count();
        $totalWalletFloat = (float) PartnerBillingAccount::sum('cached_balance');

        $stats = [
            'totalPartners' => $totalPartners,
            'activePartners' => $activePartners,
            'suspendedPartners' => $suspendedPartners,
            'totalResellerStores' => $totalResellerStores,
            'totalWalletFloat' => $totalWalletFloat,
        ];

        $tiers = PartnerCommercialTier::ordered()->get();
        if ($tiers->isEmpty()) {
            $tiers = collect(PartnerTier::cases())->map(fn ($t) => (object) [
                'slug' => $t->value,
                'name' => $t->label(),
                'default_max_tenants_quota' => 10,
                'badge_color' => 'slate',
                'badge_classes' => 'bg-slate-100 text-slate-800 border-slate-200',
            ]);
        }
        $statuses = PartnerStatus::cases();

        return view('super-admin.partners.index', compact('partners', 'stats', 'tiers', 'statuses'));
    }

    /**
     * Show the partner onboarding wizard form.
     */
    public function create(): View
    {
        $plans = Plan::on('central')->where('is_active', true)->with('modules')->orderBy('price')->get();
        $modules = Module::on('central')->where('is_active', true)->orderBy('name')->get();

        $tiers = PartnerCommercialTier::active()->ordered()->get();
        if ($tiers->isEmpty()) {
            $tiers = collect(PartnerTier::cases())->map(fn ($t) => (object) [
                'slug' => $t->value,
                'name' => $t->label(),
                'default_max_tenants_quota' => 10,
                'badge_color' => 'slate',
                'badge_classes' => 'bg-slate-100 text-slate-800 border-slate-200',
            ]);
        }

        return view('super-admin.partners.create', compact('plans', 'modules', 'tiers'));
    }

    /**
     * Store and provision a new partner organization.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            // Organization profile
            'name' => 'required|string|max:100',
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('central.partners', 'slug')],
            'tier' => [
                'required',
                'string',
                'max:50',
                function ($attribute, $value, $fail) {
                    $validSlugs = PartnerCommercialTier::pluck('slug')->all();
                    $validEnums = PartnerTier::values();
                    if (! in_array($value, array_merge($validSlugs, $validEnums), true)) {
                        $fail("The selected {$attribute} is invalid.");
                    }
                },
            ],
            'contact_name' => 'nullable|string|max:100',
            'contact_email' => 'required|email|max:150',
            'contact_phone' => 'nullable|string|max:50',
            'max_tenants_quota' => 'required|integer|min:1|max:10000',
            'notes' => 'nullable|string|max:1000',

            // Wholesale contract envelope
            'platform_plan_id' => ['required', 'integer', Rule::exists('central.plans', 'id')],
            'wholesale_price' => 'required|numeric|min:0',
            'minimum_retail_price' => 'required|numeric|min:0',
            'maximum_retail_discount_percent' => 'required|integer|min:0|max:100',
            'contract_max_tenants' => 'nullable|integer|min:1',
            'allowed_modules' => 'nullable|array',
            'allowed_modules.*' => 'string',
            'billing_frequency' => 'required|string|in:monthly,yearly',

            // Initial Owner Account
            'owner_name' => 'required|string|max:100',
            'owner_email' => ['required', 'email', 'max:150', Rule::unique('central.partner_users', 'email')],
            'owner_password' => 'required|string|min:8',

            // Initial Financials
            'initial_credit_balance' => 'nullable|numeric|min:0',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        $dto = OnboardPartnerDto::fromValidated($request->all());

        $partner = $this->onboardAction->run($dto);

        return redirect()->route('superadmin.partners.show', $partner->id)
            ->with('success', "Partner organization [{$partner->name}] onboarded and provisioned successfully!");
    }

    /**
     * Display deep 360-degree partner profile and governance cockpit.
     */
    public function show(int $id): View
    {
        $partner = Partner::with(['billingAccount', 'activeContract', 'branding', 'domains'])->findOrFail($id);

        $stores = Tenant::on('central')
            ->where('partner_id', $partner->id)
            ->latest('id')
            ->paginate(10, ['*'], 'stores_page');

        $packages = PartnerPackage::where('partner_id', $partner->id)
            ->with('modules')
            ->latest('id')
            ->get();

        $transactions = PartnerWalletTransaction::where('partner_id', $partner->id)
            ->latest('id')
            ->take(10)
            ->get();

        $staffMembers = PartnerUser::where('partner_id', $partner->id)->latest('id')->get();

        $supportSessions = PartnerSupportSession::where('partner_id', $partner->id)
            ->with('partnerUser')
            ->latest('id')
            ->take(10)
            ->get();

        $plans = Plan::on('central')->where('is_active', true)->get();
        $modules = Module::on('central')->where('is_active', true)->get();
        $statuses = PartnerStatus::cases();

        $tiers = PartnerCommercialTier::active()->ordered()->get();
        if ($tiers->isEmpty()) {
            $tiers = collect(PartnerTier::cases())->map(fn ($t) => (object) [
                'slug' => $t->value,
                'name' => $t->label(),
                'default_max_tenants_quota' => 10,
                'badge_color' => 'slate',
                'badge_classes' => 'bg-slate-100 text-slate-800 border-slate-200',
            ]);
        }

        $telemetry = $this->telemetryService->getTelemetry($partner);

        return view('super-admin.partners.show', compact(
            'partner',
            'stores',
            'packages',
            'transactions',
            'staffMembers',
            'supportSessions',
            'plans',
            'modules',
            'statuses',
            'tiers',
            'telemetry'
        ));
    }

    /**
     * Update partner commercial tier and store quota ceiling.
     */
    public function updateTier(int $id, Request $request): RedirectResponse
    {
        $partner = Partner::findOrFail($id);

        $request->validate([
            'tier' => [
                'required',
                'string',
                'max:50',
                function ($attribute, $value, $fail) {
                    $validSlugs = PartnerCommercialTier::pluck('slug')->all();
                    $validEnums = PartnerTier::values();
                    if (! in_array($value, array_merge($validSlugs, $validEnums), true)) {
                        $fail("The selected {$attribute} is invalid.");
                    }
                },
            ],
            'max_tenants_quota' => 'nullable|integer|min:1|max:100000',
            'reason' => 'nullable|string|max:500',
        ]);

        $this->updateTierAction->run(
            $partner,
            $request->input('tier'),
            $request->filled('max_tenants_quota') ? (int) $request->input('max_tenants_quota') : null,
            $request->input('reason')
        );

        return redirect()->back()->with('success', "Partner [{$partner->name}] commercial tier updated successfully.");
    }

    /**
     * Update partner lifecycle status (Active / Suspended / Terminated).
     */
    public function updateStatus(int $id, Request $request): RedirectResponse
    {
        $partner = Partner::findOrFail($id);

        $request->validate([
            'status' => 'required|string|in:'.implode(',', PartnerStatus::values()),
            'reason' => 'nullable|string|max:500',
        ]);

        $this->updateStatusAction->run($partner, $request->input('status'), $request->input('reason'));

        return redirect()->back()->with('success', "Partner [{$partner->name}] status updated to [{$request->input('status')}].");
    }

    /**
     * Update partner wholesale contract envelope parameters.
     */
    public function updateContract(int $id, Request $request): RedirectResponse
    {
        $partner = Partner::findOrFail($id);

        $request->validate([
            'wholesale_price' => 'required|numeric|min:0',
            'minimum_retail_price' => 'required|numeric|min:0',
            'maximum_retail_discount_percent' => 'required|integer|min:0|max:100',
            'max_tenants' => 'required|integer|min:1',
            'allowed_modules' => 'nullable|array',
            'billing_frequency' => 'required|string|in:monthly,yearly',
        ]);

        $this->updateContractAction->run($partner, $request->all());

        return redirect()->back()->with('success', 'Wholesale contract envelope updated successfully.');
    }

    /**
     * Execute manual balance credit or debit adjustment on partner wholesale wallet.
     */
    public function adjustWallet(int $id, Request $request): RedirectResponse
    {
        $partner = Partner::findOrFail($id);

        $request->validate([
            'direction' => 'required|string|in:credit,debit',
            'amount' => 'required|numeric|gt:0',
            'reason' => 'required|string|max:255',
        ]);

        $direction = WalletTransactionDirection::from($request->input('direction'));

        $dto = new AdjustWalletBalanceDto(
            partner_id: $partner->id,
            amount: (float) $request->input('amount'),
            direction: $direction,
            reason: (string) $request->input('reason'),
            created_by: Auth::id(),
            idempotency_key: 'ADJ-'.strtoupper(Str::random(16))
        );

        $tx = $this->adjustWalletAction->run($dto);

        return redirect()->back()->with('success', "Wallet adjusted successfully. Transaction ID: {$tx->transaction_number}.");
    }

    /**
     * Update partner overdraft credit limit.
     */
    public function updateCreditLimit(int $id, Request $request): RedirectResponse
    {
        $partner = Partner::findOrFail($id);

        $request->validate([
            'credit_limit' => 'required|numeric|min:0',
        ]);

        $this->updateCreditLimitAction->run($partner, (float) $request->input('credit_limit'));

        return redirect()->back()->with('success', 'Credit limit updated successfully.');
    }

    /**
     * Platform-wide audit view of all reseller support sessions.
     */
    public function supportSessions(Request $request): View
    {
        $query = PartnerSupportSession::with(['partner', 'partnerUser'])->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', 'like', "%{$request->input('tenant_id')}%");
        }

        $sessions = $query->paginate(20)->withQueryString();

        return view('super-admin.partners.support-sessions', compact('sessions'));
    }

    /**
     * SuperAdmin kill-switch: centrally revoke a running support session immediately.
     */
    public function revokeSupportSession(string $sessionId, Request $request): RedirectResponse
    {
        $this->revokeSupportAction->run(
            sessionId: $sessionId,
            superAdminUserId: Auth::id(),
            reason: (string) $request->input('reason', 'Terminated centrally by SuperAdmin platform governance.')
        );

        return redirect()->back()->with('success', "Support session [{$sessionId}] has been revoked immediately.");
    }
}
