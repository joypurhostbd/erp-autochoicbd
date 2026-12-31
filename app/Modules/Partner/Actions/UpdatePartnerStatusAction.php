<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Models\Partner;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;

/**
 * SuperAdmin platform action to update partner lifecycle status with enterprise grace handling.
 */
class UpdatePartnerStatusAction extends Action
{
    public function __construct(
        protected HandlePartnerSuspensionCascadeAction $suspensionCascadeAction,
    ) {}

    public function run(Partner $partner, PartnerStatus|string $status, ?string $reason = null): Partner
    {
        $newStatus = $status instanceof PartnerStatus ? $status : PartnerStatus::from((string) $status);

        return $this->transaction(function () use ($partner, $newStatus, $reason) {
            $oldStatus = $partner->status;

            $notes = $partner->notes;
            if ($reason) {
                $timestamp = now()->toDateTimeString();
                $notes = "[$timestamp Status changed to {$newStatus->value}: $reason]\n".($notes ?? '');
            }

            $partner->update([
                'status' => $newStatus,
                'notes' => $notes,
            ]);

            // If suspending partner, trigger 14-day customer resolution grace window
            if ($newStatus === PartnerStatus::SUSPENDED) {
                $this->suspensionCascadeAction->run($partner, graceDays: 14);
            }

            // If reactivating from suspended, clear partner suspension limits on customer stores
            if ($newStatus === PartnerStatus::ACTIVE && $oldStatus === PartnerStatus::SUSPENDED) {
                Tenant::on('central')
                    ->where('partner_id', $partner->id)
                    ->where('is_active', true)
                    ->each(function (Tenant $tenant) {
                        $limits = $tenant->resource_limits ?? [];
                        unset($limits['partner_status'], $limits['partner_resolution_grace_ends_at']);

                        $data = $tenant->data ?? [];
                        unset($data['partner_resolution_grace_ends_at']);

                        $tenant->update([
                            'resource_limits' => $limits,
                            'data' => $data,
                        ]);
                    });
            }

            return $partner->fresh();
        });
    }
}
