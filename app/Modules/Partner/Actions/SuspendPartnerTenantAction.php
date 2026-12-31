<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Exceptions\UnauthorizedTenantAccessException;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;

class SuspendPartnerTenantAction extends Action
{
    public function run(int $partnerId, Tenant|string $tenant, string $reason = 'Suspended by partner'): Tenant
    {
        return $this->transaction(function () use ($partnerId, $tenant, $reason) {
            $model = $tenant instanceof Tenant
                ? $tenant
                : Tenant::on('central')->findOrFail($tenant);

            if ((int) $model->partner_id !== $partnerId) {
                throw UnauthorizedTenantAccessException::forTenant($partnerId, (string) $model->id);
            }

            $model->update([
                'is_suspended' => true,
                'suspension_reason' => $reason,
            ]);

            app(PartnerTelemetryService::class)->bustTelemetryCache($partnerId);

            return $model->fresh();
        });
    }
}
