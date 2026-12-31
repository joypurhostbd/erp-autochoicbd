<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Enums\PartnerTier;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerCommercialTier;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Ship\Abstracts\Actions\Action;

/**
 * SuperAdmin platform action to update a partner's commercial tier and quota.
 */
class UpdatePartnerTierAction extends Action
{
    public function __construct(
        protected PartnerTelemetryService $telemetryService,
    ) {}

    public function run(
        Partner $partner,
        PartnerTier|string $tier,
        ?int $maxTenantsQuota = null,
        ?string $reason = null
    ): Partner {
        $newTierValue = $tier instanceof PartnerTier ? $tier->value : (string) $tier;

        return $this->transaction(function () use ($partner, $newTierValue, $maxTenantsQuota, $reason) {
            $oldTier = $partner->tier;
            $oldTierValue = $oldTier instanceof PartnerTier ? $oldTier->value : (string) $oldTier;

            $updateData = ['tier' => $newTierValue];

            if ($maxTenantsQuota !== null && $maxTenantsQuota > 0) {
                $updateData['max_tenants_quota'] = $maxTenantsQuota;
            } else {
                // If not explicitly provided, try to resolve default quota from commercial tier model
                $tierModel = PartnerCommercialTier::where('slug', $newTierValue)->first();
                if ($tierModel) {
                    $updateData['max_tenants_quota'] = $tierModel->default_max_tenants_quota;
                }
            }

            if ($reason) {
                $timestamp = now()->toDateTimeString();
                $updateData['notes'] = "[$timestamp Commercial Tier changed from {$oldTierValue} to {$newTierValue}: $reason]\n".($partner->notes ?? '');
            }

            $partner->update($updateData);

            // Invalidate telemetry cache so new tier and limits are reflected immediately
            $this->telemetryService->bustTelemetryCache($partner->id);

            return $partner->fresh();
        });
    }
}
