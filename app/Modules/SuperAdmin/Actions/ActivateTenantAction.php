<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;

class ActivateTenantAction extends Action
{
    public function __construct(protected SuperAdminRepositoryInterface $superAdminRepository) {}

    public function run(Tenant $tenant): Tenant
    {
        return $this->transaction(function () use ($tenant) {
            $tenant = $this->superAdminRepository->updateTenant($tenant, ['is_suspended' => false, 'is_active' => true]);

            return $tenant;
        });
    }

    public function htmlResponse($tenant = null)
    {
        return redirect()
            ->route('superadmin.tenants.show', $tenant)
            ->with('success', 'Tenant activated.');
    }

    public function jsonResponse($tenant = null, $status = 200)
    {
        return response()->json(['message' => 'Tenant activated.', 'data' => $tenant]);
    }
}
