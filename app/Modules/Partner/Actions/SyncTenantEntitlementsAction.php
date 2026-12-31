<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use RuntimeException;

class SyncTenantEntitlementsAction extends Action
{
    /**
     * Synchronize a tenant's active entitlements and subscription snapshot with a Partner Package.
     *
     * @return array{tenant: Tenant, subscription: ?Subscription, snapshot: array<string, mixed>}
     */
    public function run(Tenant|string $tenant, ?PartnerPackage $package = null): array
    {
        return $this->transaction(function () use ($tenant, $package) {
            $tenantModel = $tenant instanceof Tenant
                ? $tenant
                : Tenant::on('central')->findOrFail($tenant);

            $packageModel = $package;
            if (! $packageModel) {
                if ($tenantModel->partner_package_id) {
                    $packageModel = PartnerPackage::withoutGlobalScopes()->findOrFail($tenantModel->partner_package_id);
                } else {
                    $latestSub = Subscription::where('tenant_id', $tenantModel->id)->latest()->first();
                    if ($latestSub?->partner_package_id) {
                        $packageModel = PartnerPackage::withoutGlobalScopes()->find($latestSub->partner_package_id);
                    }
                }
            }

            if (! $packageModel) {
                throw new RuntimeException("Cannot sync entitlements: Tenant [{$tenantModel->id}] has no assigned partner package.");
            }

            $snapshot = $packageModel->buildEntitlementSnapshot();

            $resourceLimits = array_merge($tenantModel->resource_limits ?? [], [
                'max_users' => $packageModel->max_users,
                'max_products' => $packageModel->max_products,
                'max_warehouses' => $packageModel->max_warehouses,
                'max_orders_per_month' => $packageModel->max_orders_per_month,
                'storage_limit_mb' => $packageModel->storage_limit_mb,
                'default_sms_credits' => $packageModel->default_sms_credits,
                'allowed_modules' => $snapshot['allowed_modules'],
                'package_version' => $packageModel->version,
                'package_slug' => $packageModel->slug,
                'synced_at' => now()->toIso8601String(),
            ]);

            $tenantModel->update([
                'partner_id' => $packageModel->partner_id,
                'partner_package_id' => $packageModel->id,
                'resource_limits' => $resourceLimits,
            ]);

            $subscription = Subscription::where('tenant_id', $tenantModel->id)
                ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_TRIAL])
                ->latest()
                ->first();

            if ($subscription) {
                $subscription->update([
                    'partner_id' => $packageModel->partner_id,
                    'partner_package_id' => $packageModel->id,
                    'entitlement_snapshot' => $snapshot,
                ]);
            }

            return [
                'tenant' => $tenantModel->fresh(),
                'subscription' => $subscription?->fresh(),
                'snapshot' => $snapshot,
            ];
        });
    }
}
