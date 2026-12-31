<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\ProvisionPartnerTenantDto;
use App\Modules\Partner\Dtos\ReleaseWholesaleReservationDto;
use App\Modules\Partner\Dtos\ReserveWholesaleBalanceDto;
use App\Modules\Partner\Exceptions\PartnerProvisioningException;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Modules\SuperAdmin\Actions\CreateTenantAction;
use App\Modules\SuperAdmin\Dtos\CreateTenantDto;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use App\Support\TenantDomain;
use Illuminate\Support\Str;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * Reseller Customer Tenant Provisioning Engine.
 *
 * Validates partner quotas, contract operability, and package boundaries,
 * then delegates multi-database instance provisioning to the canonical CreateTenantAction.
 */
class ProvisionPartnerTenantAction extends Action
{
    public function __construct(
        protected CreateTenantAction $createTenantAction,
        protected ?ReserveWholesaleBalanceAction $reserveWholesaleBalanceAction = null,
        protected ?ReleaseWholesaleReservationAction $releaseWholesaleReservationAction = null,
    ) {
        $this->reserveWholesaleBalanceAction ??= app(ReserveWholesaleBalanceAction::class);
        $this->releaseWholesaleReservationAction ??= app(ReleaseWholesaleReservationAction::class);
    }

    public function rules(): array
    {
        return [
            'tenant_id' => 'required|string|max:64|regex:/^[a-z0-9-]+$/',
            'domain' => 'required|string|max:255',
            'partner_package_id' => 'required|integer',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255',
            'admin_password' => 'required|string|min:8',
            'contact_phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ];
    }

    public function run(ProvisionPartnerTenantDto $dto): array
    {
        return $this->transaction(function () use ($dto) {
            $partner = Partner::findOrFail($dto->partner_id);

            // 1. Validate Partner status
            if (! $partner->isActive()) {
                throw PartnerProvisioningException::partnerNotOperable($partner->id, $partner->status->value);
            }

            // 2. Validate Partner tenant quota
            if (! $partner->hasAvailableTenantQuota()) {
                throw PartnerProvisioningException::quotaExceeded(
                    $partner->id,
                    $partner->getProvisionedTenantsCount(),
                    $partner->max_tenants_quota
                );
            }

            // 3. Validate active wholesale contract
            $contract = $partner->activeContract;
            if (! $contract || ! $contract->isOperable()) {
                throw PartnerProvisioningException::contractNotOperable($partner->id);
            }

            if ($contract->max_tenants !== null && $partner->getProvisionedTenantsCount() >= $contract->max_tenants) {
                throw PartnerProvisioningException::quotaExceeded(
                    $partner->id,
                    $partner->getProvisionedTenantsCount(),
                    $contract->max_tenants
                );
            }

            // 4. Validate Package ownership and active status
            $package = PartnerPackage::withoutGlobalScopes()->findOrFail($dto->partner_package_id);
            if ((int) $package->partner_id !== (int) $partner->id) {
                throw PartnerProvisioningException::packageNotOwned($partner->id, $package->id);
            }
            if (! $package->is_active) {
                throw PartnerProvisioningException::packageInactive($package->id);
            }

            // 5. Validate Store ID and Domain uniqueness
            $tenantId = Str::slug($dto->tenant_id);
            if (Tenant::on('central')->where('id', $tenantId)->exists()) {
                throw PartnerProvisioningException::storeIdAlreadyExists($tenantId);
            }

            $normalizedDomain = TenantDomain::normalizeForStorage($dto->domain);
            if (Domain::where('domain', $normalizedDomain)->exists()) {
                throw PartnerProvisioningException::domainAlreadyExists($normalizedDomain);
            }

            // 6. Build immutable entitlement snapshot
            $snapshot = $package->buildEntitlementSnapshot();

            // 7. Formulate resource limits
            $resourceLimits = [
                'user_limit' => $package->max_users,
                'max_users' => $package->max_users,
                'product_limit' => $package->max_products,
                'max_products' => $package->max_products,
                'outlet_limit' => $package->max_warehouses,
                'warehouse_limit' => $package->max_warehouses,
                'max_warehouses' => $package->max_warehouses,
                'order_limit' => $package->max_orders_per_month,
                'max_orders_per_month' => $package->max_orders_per_month,
                'storage_limit' => $package->storage_limit_mb,
                'storage_limit_mb' => $package->storage_limit_mb,
                'default_sms_credits' => $package->default_sms_credits,
                'allowed_modules' => $snapshot['allowed_modules'],
                'package_version' => $package->version,
                'package_slug' => $package->slug,
                'synced_at' => now()->toIso8601String(),
            ];

            $trialEndsAt = $package->trial_days > 0
                ? now()->addDays($package->trial_days)->toDateTimeString()
                : null;

            $subscriptionEndsAt = $package->billing_period === 'yearly'
                ? now()->addYear()->toDateTimeString()
                : now()->addMonth()->toDateTimeString();

            // 8. Wholesale prepaid balance reservation (Two-Phase Commit)
            $wholesalePrice = (float) ($contract->wholesale_price ?? 0.00);
            $reservation = null;

            if ($wholesalePrice > 0.0) {
                $reservation = $this->reserveWholesaleBalanceAction->run(new ReserveWholesaleBalanceDto(
                    partner_id: $partner->id,
                    amount: $wholesalePrice,
                    idempotency_key: 'prov-res-'.$tenantId,
                    reference_type: 'tenant',
                    reference_id: $tenantId,
                    description: sprintf('Wholesale provisioning reservation for store %s', $tenantId),
                    metadata: [
                        'package_id' => $package->id,
                        'package_slug' => $package->slug,
                        'tenant_id' => $tenantId,
                    ],
                ));
            }

            // 9. Map to canonical CreateTenantDto (Zero Duplicate Code)
            $createTenantDto = new CreateTenantDto(
                id: $tenantId,
                domain: $normalizedDomain,
                accountType: 'new',
                adminName: $dto->admin_name,
                adminEmail: $dto->admin_email,
                adminPassword: $dto->admin_password,
                plan: $package->platformPlan?->slug ?? $package->slug,
                contactEmail: $dto->admin_email,
                contactPhone: $dto->contact_phone,
                trialEndsAt: $trialEndsAt,
                subscriptionEndsAt: $subscriptionEndsAt,
                isActive: true,
                isSuspended: false,
                notes: $dto->notes,
                resourceLimits: $resourceLimits,
                useCustomDb: $dto->use_custom_db,
                dbHost: $dto->db_host,
                dbPort: $dto->db_port,
                dbName: $dto->db_name,
                dbUsername: $dto->db_username,
                dbPassword: $dto->db_password,
                storageDestinationId: $dto->storage_destination_id,
                partnerId: $partner->id,
                partnerPackageId: $package->id,
                entitlementSnapshot: $snapshot,
            );

            // 10. Delegate to canonical CreateTenantAction with automated fund rollback
            try {
                $result = $this->createTenantAction->run($createTenantDto);
            } catch (\Throwable $e) {
                if ($reservation !== null) {
                    $this->releaseWholesaleReservationAction->run(new ReleaseWholesaleReservationDto(
                        partner_id: $partner->id,
                        reservation_transaction_number: $reservation->transaction_number,
                        reason: sprintf('Provisioning failed for store %s: %s', $tenantId, $e->getMessage()),
                        idempotency_key: 'prov-rel-'.$tenantId,
                    ));
                }

                throw $e;
            }

            app(PartnerTelemetryService::class)->bustTelemetryCache($partner->id);

            return [
                'status' => 'created',
                'tenant' => $result['tenant'],
                'domain' => $result['domain'],
                'db_name' => $result['db_name'],
                'admin_email' => $result['admin_email'],
                'package' => $package,
                'snapshot' => $snapshot,
                'reservation_transaction' => $reservation?->transaction_number,
            ];
        });
    }
}
