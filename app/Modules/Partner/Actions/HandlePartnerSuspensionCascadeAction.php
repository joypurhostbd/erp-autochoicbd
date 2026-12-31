<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\Partner;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Log;

/**
 * Enforces the Enterprise Customer Protection Standard.
 *
 * When a partner is suspended, their customer retail stores must NOT be immediately terminated.
 * All customer stores enter a 14-day "Partner Resolution Grace" window during which
 * daily retail POS, sales, and operations continue uninterrupted.
 */
class HandlePartnerSuspensionCascadeAction extends Action
{
    public function run(Partner|int $partner, int $graceDays = 14): int
    {
        return $this->transaction(function () use ($partner, $graceDays) {
            $partnerModel = $partner instanceof Partner
                ? $partner
                : Partner::findOrFail($partner);

            $tenants = Tenant::on('central')
                ->where('partner_id', $partnerModel->id)
                ->where('is_active', true)
                ->get();

            $graceEndsAt = now()->addDays($graceDays)->toIso8601String();
            $count = 0;

            foreach ($tenants as $tenant) {
                $limits = $tenant->resource_limits ?? [];
                $limits['partner_status'] = $partnerModel->status->value;
                $limits['partner_resolution_grace_ends_at'] = $graceEndsAt;

                $data = $tenant->data ?? [];
                $data['partner_resolution_grace_ends_at'] = $graceEndsAt;

                $tenant->update([
                    'resource_limits' => $limits,
                    'data' => $data,
                ]);

                $count++;
            }

            Log::warning("HandlePartnerSuspensionCascadeAction: Partner [ID: {$partnerModel->id}] suspended. {$count} customer store(s) entered {$graceDays}-day Partner Resolution Grace window.", [
                'partner_id' => $partnerModel->id,
                'grace_ends' => $graceEndsAt,
                'stores_count' => $count,
            ]);

            return $count;
        });
    }
}
