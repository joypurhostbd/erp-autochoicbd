<?php

declare(strict_types=1);

namespace App\Modules\Partner\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\CreatePartnerPackageAction;
use App\Modules\Partner\Actions\DeletePartnerPackageAction;
use App\Modules\Partner\Actions\ListPartnerPackagesAction;
use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Actions\UpdatePartnerPackageAction;
use App\Modules\Partner\Dtos\CreatePartnerPackageDto;
use App\Modules\Partner\Dtos\UpdatePartnerPackageDto;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Services\PartnerContext;
use App\Modules\SuperAdmin\Models\Module;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerPackageController extends Controller
{
    public function __construct(
        protected PartnerContext $partnerContext,
        protected ListPartnerPackagesAction $listAction,
        protected CreatePartnerPackageAction $createAction,
        protected UpdatePartnerPackageAction $updateAction,
        protected DeletePartnerPackageAction $deleteAction,
        protected ResolveEffectiveBrandingAction $brandingAction,
    ) {}

    /**
     * Display a listing of reseller packages.
     */
    public function index(): View
    {
        $partner = $this->partnerContext->getPartner();
        $branding = $this->brandingAction->run($partner);

        $packages = $this->listAction->run($partner->id);
        $contract = $partner->activeContract;

        return view('partner::packages.index', compact('partner', 'branding', 'packages', 'contract'));
    }

    /**
     * Show the form for creating a new package.
     */
    public function create(): View|RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $contract = $partner->activeContract;

        if (! $contract || ! $contract->isOperable()) {
            return redirect()->route('partner.packages.index')
                ->with('error', 'No active wholesale contract found. Contact platform administrator.');
        }

        $branding = $this->brandingAction->run($partner);

        // Load modules allowed by partner wholesale contract
        $allowedSlugs = is_array($contract->allowed_modules) ? $contract->allowed_modules : [];
        $modules = Module::whereIn('slug', $allowedSlugs)->where('is_active', true)->get();

        return view('partner::packages.create', compact('partner', 'branding', 'contract', 'modules'));
    }

    /**
     * Store a newly created package in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();

        $request->validate([
            'name' => 'required|string|max:100',
            'retail_price' => 'required|numeric|min:0',
            'yearly_price' => 'nullable|numeric|min:0',
            'billing_period' => 'required|string|in:monthly,yearly',
            'trial_days' => 'nullable|integer|min:0|max:90',
            'max_users' => 'nullable|integer|min:1',
            'max_products' => 'nullable|integer|min:1',
            'max_warehouses' => 'nullable|integer|min:1',
            'max_orders_per_month' => 'nullable|integer|min:1',
            'storage_limit_mb' => 'nullable|integer|min:100',
            'module_ids' => 'nullable|array',
            'module_ids.*' => 'integer',
        ]);

        $dto = CreatePartnerPackageDto::fromValidated($request->all(), $partner->id);

        $package = $this->createAction->run($dto);

        return redirect()->route('partner.packages.index')
            ->with('success', "Package [{$package->name}] created successfully.");
    }

    /**
     * Show the form for editing the specified package.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $package = PartnerPackage::where('partner_id', $partner->id)->findOrFail($id);
        $contract = $partner->activeContract;
        $branding = $this->brandingAction->run($partner);

        $allowedSlugs = is_array($contract?->allowed_modules) ? $contract->allowed_modules : [];
        $modules = Module::whereIn('slug', $allowedSlugs)->where('is_active', true)->get();

        return view('partner::packages.edit', compact('partner', 'branding', 'package', 'contract', 'modules'));
    }

    /**
     * Update the specified package in storage.
     */
    public function update(int $id, Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $package = PartnerPackage::where('partner_id', $partner->id)->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100',
            'retail_price' => 'required|numeric|min:0',
            'yearly_price' => 'nullable|numeric|min:0',
            'billing_period' => 'required|string|in:monthly,yearly',
            'trial_days' => 'nullable|integer|min:0|max:90',
            'max_users' => 'nullable|integer|min:1',
            'max_products' => 'nullable|integer|min:1',
            'max_warehouses' => 'nullable|integer|min:1',
            'max_orders_per_month' => 'nullable|integer|min:1',
            'storage_limit_mb' => 'nullable|integer|min:100',
            'module_ids' => 'nullable|array',
            'module_ids.*' => 'integer',
        ]);

        $dto = UpdatePartnerPackageDto::fromValidated($request->all());

        $this->updateAction->run($package, $dto);

        return redirect()->route('partner.packages.index')
            ->with('success', "Package [{$package->name}] updated successfully.");
    }

    /**
     * Remove the specified package from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $package = PartnerPackage::where('partner_id', $partner->id)->findOrFail($id);

        $this->deleteAction->run($package);

        return redirect()->route('partner.packages.index')
            ->with('success', "Package [{$package->name}] deleted successfully.");
    }
}
