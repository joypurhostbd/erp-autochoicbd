<?php

declare(strict_types=1);

namespace App\Modules\Partner\Services;

use App\Modules\Partner\Dtos\PartnerTelemetryDto;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\SuperAdmin\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Enterprise Telemetry & Metering Service for Partner Organizations.
 *
 * Computes high-throughput aggregated statistics across customer store fleets,
 * performs financial runway forecasting, and manages tiered caching.
 */
class PartnerTelemetryService
{
    public const CACHE_TTL_SECONDS = 3600; // 1 hour

    /**
     * Resolve aggregated telemetry for a partner, serving from cache when valid.
     */
    public function getTelemetry(Partner $partner, bool $fresh = false): PartnerTelemetryDto
    {
        $cacheKey = $this->getCacheKey($partner->id);

        if (! $fresh && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return PartnerTelemetryDto::fromArray($cached);
            }
        }

        $dto = $this->computeFreshTelemetry($partner);

        Cache::put($cacheKey, $dto->toArray(), self::CACHE_TTL_SECONDS);

        return $dto;
    }

    /**
     * Invalidate cached telemetry for a given partner ID.
     */
    public function bustTelemetryCache(int $partnerId): void
    {
        Cache::forget($this->getCacheKey($partnerId));
    }

    /**
     * Compute real-time aggregated metrics from database records.
     */
    public function computeFreshTelemetry(Partner $partner): PartnerTelemetryDto
    {
        /** @var PartnerBillingAccount|null $billingAccount */
        $billingAccount = PartnerBillingAccount::where('partner_id', $partner->id)->first();

        /** @var PartnerContract|null $contract */
        $contract = PartnerContract::where('partner_id', $partner->id)
            ->where('status', 'active')
            ->first();

        $wholesalePricePerStore = (float) ($contract?->wholesale_price ?? 0.0);
        $minimumRetailPrice = (float) ($contract?->minimum_retail_price ?? 0.0);

        // Fetch all central tenants belonging to this partner with their retail packages
        $tenants = Tenant::on('central')
            ->where('partner_id', $partner->id)
            ->get();

        $totalStores = $tenants->count();
        $activeStores = 0;
        $suspendedStores = 0;
        $gracePeriodStores = 0;
        $storesExpiringWithin7Days = 0;
        $storesExpiringWithin30Days = 0;

        $totalSubscribedUsers = 0;
        $totalSubscribedProducts = 0;
        $totalStorageMb = 0;

        $monthlyWholesaleCommitment = 0.0;
        $monthlyRetailRevenue = 0.0;
        $highUtilizationStores = [];

        $now = Carbon::now();
        $sevenDaysFromNow = Carbon::now()->addDays(7);
        $thirtyDaysFromNow = Carbon::now()->addDays(30);

        foreach ($tenants as $tenant) {
            $isSuspended = (bool) ($tenant->is_suspended || ! $tenant->is_active);

            if ($isSuspended) {
                $suspendedStores++;
            } else {
                $activeStores++;
            }

            // Check Partner Resolution Grace Window
            $graceEndsAt = $tenant->resource_limits['partner_resolution_grace_ends_at']
                ?? $tenant->data['partner_resolution_grace_ends_at']
                ?? null;

            if ($graceEndsAt && Carbon::parse($graceEndsAt)->isFuture()) {
                $gracePeriodStores++;
            }

            // Expiration metrics for active stores
            if (! $isSuspended && $tenant->subscription_ends_at !== null) {
                $subEnd = Carbon::parse($tenant->subscription_ends_at);
                if ($subEnd->isFuture() && $subEnd->lessThanOrEqualTo($sevenDaysFromNow)) {
                    $storesExpiringWithin7Days++;
                }
                if ($subEnd->isFuture() && $subEnd->lessThanOrEqualTo($thirtyDaysFromNow)) {
                    $storesExpiringWithin30Days++;
                }
            }

            // Financial commitment & retail revenue
            if (! $isSuspended) {
                $monthlyWholesaleCommitment += $wholesalePricePerStore;

                $packageRetailPrice = (float) ($tenant->partnerPackage?->retail_price ?? $minimumRetailPrice);
                $monthlyRetailRevenue += $packageRetailPrice;
            }

            // Resource limits summation
            $limits = $tenant->resource_limits ?? [];
            $limitUsers = (int) ($limits['users'] ?? 0);
            $limitProducts = (int) ($limits['products'] ?? 0);
            $limitStorage = (int) ($limits['storage_mb'] ?? 0);

            $totalSubscribedUsers += $limitUsers;
            $totalSubscribedProducts += $limitProducts;
            $totalStorageMb += $limitStorage;

            // Resource utilization check (>80% threshold)
            $usage = $tenant->usage_stats ?? [];
            $usedUsers = (int) ($usage['users'] ?? 0);
            $usedProducts = (int) ($usage['products'] ?? 0);

            $userRatio = $limitUsers > 0 ? ($usedUsers / $limitUsers) : 0.0;
            $productRatio = $limitProducts > 0 ? ($usedProducts / $limitProducts) : 0.0;

            if ($userRatio >= 0.8 || $productRatio >= 0.8) {
                $highUtilizationStores[] = [
                    'tenant_id' => $tenant->id,
                    'user_ratio' => round($userRatio * 100, 1),
                    'product_ratio' => round($productRatio * 100, 1),
                    'used_users' => $usedUsers,
                    'limit_users' => $limitUsers,
                    'used_products' => $usedProducts,
                    'limit_products' => $limitProducts,
                ];
            }
        }

        // Financial calculations
        $monthlyWholesaleCommitment = round($monthlyWholesaleCommitment, 2);
        $monthlyRetailRevenue = round($monthlyRetailRevenue, 2);
        $projectedGrossProfit = max(0.0, round($monthlyRetailRevenue - $monthlyWholesaleCommitment, 2));
        $grossMarginPercent = $monthlyRetailRevenue > 0.0
            ? round(($projectedGrossProfit / $monthlyRetailRevenue) * 100, 1)
            : 0.0;

        $currentWalletBalance = (float) ($billingAccount?->cached_balance ?? 0.0);
        $creditLimit = (float) ($billingAccount?->credit_limit ?? 0.0);
        $purchasingPower = $billingAccount?->getEffectiveBalance() ?? 0.0;

        $dailyWholesaleBurnRate = round($monthlyWholesaleCommitment / 30, 2);

        $projectedRunwayDays = $dailyWholesaleBurnRate > 0.0
            ? (int) floor($purchasingPower / $dailyWholesaleBurnRate)
            : 999;

        if ($projectedRunwayDays < 0) {
            $projectedRunwayDays = 0;
        }

        return new PartnerTelemetryDto(
            partnerId: $partner->id,
            partnerName: $partner->name,
            partnerTier: $partner->tier->value,
            totalStores: $totalStores,
            activeStores: $activeStores,
            suspendedStores: $suspendedStores,
            gracePeriodStores: $gracePeriodStores,
            storesExpiringWithin7Days: $storesExpiringWithin7Days,
            storesExpiringWithin30Days: $storesExpiringWithin30Days,
            totalSubscribedUsers: $totalSubscribedUsers,
            totalSubscribedProducts: $totalSubscribedProducts,
            totalStorageMb: $totalStorageMb,
            monthlyWholesaleCommitment: $monthlyWholesaleCommitment,
            monthlyRetailRevenue: $monthlyRetailRevenue,
            projectedGrossProfit: $projectedGrossProfit,
            grossMarginPercent: $grossMarginPercent,
            currentWalletBalance: $currentWalletBalance,
            creditLimit: $creditLimit,
            purchasingPower: $purchasingPower,
            dailyWholesaleBurnRate: $dailyWholesaleBurnRate,
            projectedRunwayDays: $projectedRunwayDays,
            highUtilizationStores: $highUtilizationStores,
            cachedAt: $now->toIso8601String(),
        );
    }

    /**
     * Cache key generator.
     */
    public function getCacheKey(int $partnerId): string
    {
        return "partner:telemetry:{$partnerId}";
    }
}
