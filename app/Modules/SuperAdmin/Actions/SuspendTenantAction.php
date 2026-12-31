<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;

class SuspendTenantAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    public function run(Tenant $tenant): Tenant
    {
        return $this->transaction(function () use ($tenant) {
            return $this->superAdminRepository->updateTenant($tenant, ['is_suspended' => true]);
        });
    }

    public function htmlResponse($tenant = null)
    {
        return redirect()
            ->route('superadmin.tenants.show', $tenant)
            ->with('success', 'Tenant suspended.');
    }

    public function jsonResponse($tenant = null, $status = 200)
    {
        return response()->json(['message' => 'Tenant suspended.', 'data' => $tenant]);
    }
}
