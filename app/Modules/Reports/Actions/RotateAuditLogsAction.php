<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\AuditLogRepositoryInterface;
use App\Modules\SuperAdmin\Models\Tenant;

class RotateAuditLogsAction
{
    public function __construct(
        protected readonly AuditLogRepositoryInterface $repository
    ) {}

    /**
     * Prune logs in current tenant context or across all tenants.
     */
    public function execute(int $days = 180, ?string $tenantId = null): array
    {
        $results = [];

        if (tenant('id')) {
            // Already in a tenant context
            $count = $this->repository->pruneOlderThanDays($days);
            $results[tenant('id')] = $count;

            return $results;
        }

        if ($tenantId) {
            $tenant = Tenant::find($tenantId);
            if ($tenant) {
                tenancy()->initialize($tenant);
                try {
                    $count = $this->repository->pruneOlderThanDays($days);
                    $results[$tenantId] = $count;
                } finally {
                    tenancy()->end();
                }
            }

            return $results;
        }

        // Iterate through all tenants if executed from central/scheduler
        Tenant::chunk(25, function ($tenants) use ($days, &$results) {
            foreach ($tenants as $tenant) {
                tenancy()->initialize($tenant);
                try {
                    $count = $this->repository->pruneOlderThanDays($days);
                    $results[$tenant->id] = $count;
                } catch (\Throwable $e) {
                    $results[$tenant->id] = 'Error: '.$e->getMessage();
                } finally {
                    tenancy()->end();
                }
            }
        });

        return $results;
    }
}
