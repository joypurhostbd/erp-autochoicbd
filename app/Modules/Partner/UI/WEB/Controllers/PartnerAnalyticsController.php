<?php

declare(strict_types=1);

namespace App\Modules\Partner\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Services\PartnerContext;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Modules\SuperAdmin\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerAnalyticsController extends Controller
{
    public function __construct(
        protected PartnerContext $partnerContext,
        protected PartnerTelemetryService $telemetryService,
        protected ResolveEffectiveBrandingAction $brandingAction,
    ) {}

    /**
     * Display the fleet telemetry and financial forecasting dashboard.
     */
    public function index(Request $request): View
    {
        $staffUser = $this->partnerContext->getStaffUser();

        // Role Gating: Fleet Analytics is restricted to Owners, Admins, and Billing Managers
        $allowedRoles = [
            PartnerUserRole::PARTNER_OWNER,
            PartnerUserRole::PARTNER_ADMIN,
            PartnerUserRole::BILLING_MANAGER,
        ];

        if (! in_array($staffUser->role, $allowedRoles, true)) {
            abort(403, 'Unauthorized: Fleet Analytics requires Owner, Admin, or Billing Manager role.');
        }

        $partner = $this->partnerContext->getPartner();
        $fresh = $request->boolean('refresh');

        $telemetry = $this->telemetryService->getTelemetry($partner, $fresh);
        $branding = $this->brandingAction->run($partner);

        // Fetch stores expiring within 30 days for the tactical renewal watch table
        $expiringStores = Tenant::on('central')
            ->where('partner_id', $partner->id)
            ->where('is_active', true)
            ->where('is_suspended', false)
            ->whereNotNull('subscription_ends_at')
            ->where('subscription_ends_at', '<=', Carbon::now()->addDays(30))
            ->orderBy('subscription_ends_at', 'asc')
            ->get();

        return view('partner::analytics.index', compact(
            'partner',
            'staffUser',
            'telemetry',
            'expiringStores',
            'branding',
        ));
    }
}
