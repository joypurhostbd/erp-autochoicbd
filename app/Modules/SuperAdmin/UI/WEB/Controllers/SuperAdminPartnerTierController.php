<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\CreatePartnerCommercialTierAction;
use App\Modules\Partner\Actions\DeletePartnerCommercialTierAction;
use App\Modules\Partner\Actions\UpdatePartnerCommercialTierAction;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerCommercialTier;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * SuperAdmin platform controller for dynamic partner commercial tier management.
 */
class SuperAdminPartnerTierController extends Controller
{
    public function __construct(
        protected CreatePartnerCommercialTierAction $createTierAction,
        protected UpdatePartnerCommercialTierAction $updateTierAction,
        protected DeletePartnerCommercialTierAction $deleteTierAction,
    ) {}

    /**
     * Display a listing of all dynamic commercial tiers.
     */
    public function index(): View
    {
        $tiers = PartnerCommercialTier::withCount('partners')->ordered()->get();

        $stats = [
            'totalTiers' => $tiers->count(),
            'activeTiers' => $tiers->where('is_active', true)->count(),
            'totalAssignedPartners' => Partner::count(),
        ];

        return view('super-admin.partner-tiers.index', compact('tiers', 'stats'));
    }

    /**
     * Show the form for creating a new dynamic commercial tier.
     */
    public function create(): View
    {
        return view('super-admin.partner-tiers.create');
    }

    /**
     * Store a newly created dynamic commercial tier in the central database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => ['nullable', 'string', 'max:50', Rule::unique('central.partner_commercial_tiers', 'slug')],
            'description' => 'nullable|string|max:500',
            'default_max_tenants_quota' => 'required|integer|min:1|max:100000',
            'min_wholesale_discount_percent' => 'required|integer|min:0|max:100',
            'badge_color' => 'required|string|in:slate,blue,amber,purple,emerald,rose,indigo,cyan',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;

        $tier = $this->createTierAction->run($validated);

        return redirect()->route('superadmin.partner-tiers.index')
            ->with('success', "Commercial tier [{$tier->name}] created successfully.");
    }

    /**
     * Show the form for editing an existing dynamic commercial tier.
     */
    public function edit(int $id): View
    {
        $tier = PartnerCommercialTier::withCount('partners')->findOrFail($id);

        return view('super-admin.partner-tiers.edit', compact('tier'));
    }

    /**
     * Update the specified dynamic commercial tier.
     */
    public function update(int $id, Request $request): RedirectResponse
    {
        $tier = PartnerCommercialTier::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => ['nullable', 'string', 'max:50', Rule::unique('central.partner_commercial_tiers', 'slug')->ignore($tier->id)],
            'description' => 'nullable|string|max:500',
            'default_max_tenants_quota' => 'required|integer|min:1|max:100000',
            'min_wholesale_discount_percent' => 'required|integer|min:0|max:100',
            'badge_color' => 'required|string|in:slate,blue,amber,purple,emerald,rose,indigo,cyan',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : false;

        $this->updateTierAction->run($tier, $validated);

        return redirect()->route('superadmin.partner-tiers.index')
            ->with('success', "Commercial tier [{$tier->name}] updated successfully.");
    }

    /**
     * Delete an unassigned dynamic commercial tier.
     */
    public function destroy(int $id): RedirectResponse
    {
        $tier = PartnerCommercialTier::findOrFail($id);

        try {
            $this->deleteTierAction->run($tier);

            return redirect()->route('superadmin.partner-tiers.index')
                ->with('success', "Commercial tier [{$tier->name}] deleted successfully.");
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Toggle the active status of a commercial tier.
     */
    public function toggle(int $id): RedirectResponse
    {
        $tier = PartnerCommercialTier::findOrFail($id);
        $tier->update(['is_active' => ! $tier->is_active]);

        $statusLabel = $tier->is_active ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Commercial tier [{$tier->name}] has been {$statusLabel}.");
    }
}
