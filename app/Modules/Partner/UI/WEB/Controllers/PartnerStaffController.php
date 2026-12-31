<?php

declare(strict_types=1);

namespace App\Modules\Partner\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\CreatePartnerStaffAction;
use App\Modules\Partner\Actions\DeletePartnerStaffAction;
use App\Modules\Partner\Actions\ListPartnerStaffAction;
use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Actions\UpdatePartnerStaffAction;
use App\Modules\Partner\Dtos\CreatePartnerStaffDto;
use App\Modules\Partner\Dtos\UpdatePartnerStaffDto;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\Partner\Services\PartnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerStaffController extends Controller
{
    public function __construct(
        protected PartnerContext $partnerContext,
        protected ListPartnerStaffAction $listStaffAction,
        protected CreatePartnerStaffAction $createStaffAction,
        protected UpdatePartnerStaffAction $updateStaffAction,
        protected DeletePartnerStaffAction $deleteStaffAction,
        protected ResolveEffectiveBrandingAction $brandingAction,
    ) {}

    /**
     * Display a listing of staff members for the partner organization.
     */
    public function index(): View
    {
        $partner = $this->partnerContext->getPartner();
        $branding = $this->brandingAction->run($partner);
        $currentStaff = $this->partnerContext->getStaffUser();

        $staffMembers = $this->listStaffAction->run($partner->id);
        $roles = PartnerUserRole::cases();

        return view('partner::staff.index', compact('partner', 'branding', 'currentStaff', 'staffMembers', 'roles'));
    }

    /**
     * Create a new staff account.
     */
    public function store(Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'password' => 'required|string|min:8',
            'role' => 'required|string|in:'.implode(',', PartnerUserRole::values()),
        ]);

        $dto = CreatePartnerStaffDto::fromValidated($request->all(), $partner->id);

        $user = $this->createStaffAction->run($dto);

        return redirect()->route('partner.staff.index')
            ->with('success', "Staff account for [{$user->name}] created successfully.");
    }

    /**
     * Update an existing staff account.
     */
    public function update(int $id, Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $user = PartnerUser::where('partner_id', $partner->id)->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'password' => 'nullable|string|min:8',
            'role' => 'required|string|in:'.implode(',', PartnerUserRole::values()),
            'is_active' => 'nullable|boolean',
        ]);

        $dto = UpdatePartnerStaffDto::fromValidated($request->all());

        $this->updateStaffAction->run($user, $dto);

        return redirect()->route('partner.staff.index')
            ->with('success', "Staff account for [{$user->name}] updated successfully.");
    }

    /**
     * Delete a staff account.
     */
    public function destroy(int $id): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $user = PartnerUser::where('partner_id', $partner->id)->findOrFail($id);

        $this->deleteStaffAction->run($user);

        return redirect()->route('partner.staff.index')
            ->with('success', "Staff account for [{$user->name}] removed.");
    }
}
