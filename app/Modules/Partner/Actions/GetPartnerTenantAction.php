<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Exceptions\UnauthorizedTenantAccessException;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;

class GetPartnerTenantAction extends Action
{
    public function run(int $partnerId, Tenant|string $tenant): Tenant
    {
        $model = $tenant instanceof Tenant
            ? $tenant
            : Tenant::on('central')->findOrFail($tenant);

        if ((int) $model->partner_id !== $partnerId) {
            throw UnauthorizedTenantAccessException::forTenant($partnerId, (string) $model->id);
        }

        return $model->loadMissing(['domains']);
    }
}
