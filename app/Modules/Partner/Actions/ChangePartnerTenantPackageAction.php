<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Exceptions\PartnerProvisioningException;
use App\Modules\Partner\Exceptions\UnauthorizedTenantAccessException;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;

class ChangePartnerTenantPackageAction extends Action
{
    public function __construct(
        protected SyncTenantEntitlementsAction $syncAction
    ) {}

    public function run(int $partnerId, Tenant|string $tenant, int $newPackageId, ?string $notes = null): array
    {
        return $this->transaction(function () use ($partnerId, $tenant, $newPackageId, $notes) {
            $tenantModel = $tenant instanceof Tenant
                ? $tenant
                : Tenant::on('central')->findOrFail($tenant);

            if ((int) $tenantModel->partner_id !== $partnerId) {
                throw UnauthorizedTenantAccessException::forTenant($partnerId, (string) $tenantModel->id);
            }

            $newPackage = PartnerPackage::withoutGlobalScopes()->findOrFail($newPackageId);
            if ((int) $newPackage->partner_id !== $partnerId) {
                throw PartnerProvisioningException::packageNotOwned($partnerId, $newPackage->id);
            }

            if (! $newPackage->is_active) {
                throw PartnerProvisioningException::packageInactive($newPackage->id);
            }

            // Sync entitlements & update subscription snapshot
            $syncResult = $this->syncAction->run($tenantModel, $newPackage);

            // Update subscription pricing and billing plan metadata
            $subscription = $syncResult['subscription'];
            if ($subscription) {
                $metadata = $subscription->metadata ?? [];
                if ($notes) {
                    $metadata['package_change_notes'] = $notes;
                }
                $metadata['previous_package_id'] = $tenantModel->partner_package_id;
                $metadata['changed_at'] = now()->toIso8601String();

                $subscription->update([
                    'amount' => $newPackage->retail_price,
                    'metadata' => $metadata,
                ]);
            }

            app(PartnerTelemetryService::class)->bustTelemetryCache($partnerId);

            return [
                'tenant' => $syncResult['tenant'],
                'subscription' => $subscription?->fresh(),
                'package' => $newPackage,
                'snapshot' => $syncResult['snapshot'],
            ];
        });
    }
}
