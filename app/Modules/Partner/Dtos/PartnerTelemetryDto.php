<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

/**
 * Immutable Data Transfer Object representing aggregated telemetry,
 * fleet health, and financial forecasting for a Partner organization.
 */
class PartnerTelemetryDto
{
    public function __construct(
        public readonly int $partnerId,
        public readonly string $partnerName,
        public readonly string $partnerTier,
        public readonly int $totalStores,
        public readonly int $activeStores,
        public readonly int $suspendedStores,
        public readonly int $gracePeriodStores,
        public readonly int $storesExpiringWithin7Days,
        public readonly int $storesExpiringWithin30Days,
        public readonly int $totalSubscribedUsers,
        public readonly int $totalSubscribedProducts,
        public readonly int $totalStorageMb,
        public readonly float $monthlyWholesaleCommitment,
        public readonly float $monthlyRetailRevenue,
        public readonly float $projectedGrossProfit,
        public readonly float $grossMarginPercent,
        public readonly float $currentWalletBalance,
        public readonly float $creditLimit,
        public readonly float $purchasingPower,
        public readonly float $dailyWholesaleBurnRate,
        public readonly int $projectedRunwayDays,
        public readonly array $highUtilizationStores,
        public readonly string $cachedAt,
    ) {}

    /**
     * Reconstruct DTO from serialized array cache.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            partnerId: (int) ($data['partnerId'] ?? 0),
            partnerName: (string) ($data['partnerName'] ?? ''),
            partnerTier: (string) ($data['partnerTier'] ?? ''),
            totalStores: (int) ($data['totalStores'] ?? 0),
            activeStores: (int) ($data['activeStores'] ?? 0),
            suspendedStores: (int) ($data['suspendedStores'] ?? 0),
            gracePeriodStores: (int) ($data['gracePeriodStores'] ?? 0),
            storesExpiringWithin7Days: (int) ($data['storesExpiringWithin7Days'] ?? 0),
            storesExpiringWithin30Days: (int) ($data['storesExpiringWithin30Days'] ?? 0),
            totalSubscribedUsers: (int) ($data['totalSubscribedUsers'] ?? 0),
            totalSubscribedProducts: (int) ($data['totalSubscribedProducts'] ?? 0),
            totalStorageMb: (int) ($data['totalStorageMb'] ?? 0),
            monthlyWholesaleCommitment: (float) ($data['monthlyWholesaleCommitment'] ?? 0.0),
            monthlyRetailRevenue: (float) ($data['monthlyRetailRevenue'] ?? 0.0),
            projectedGrossProfit: (float) ($data['projectedGrossProfit'] ?? 0.0),
            grossMarginPercent: (float) ($data['grossMarginPercent'] ?? 0.0),
            currentWalletBalance: (float) ($data['currentWalletBalance'] ?? 0.0),
            creditLimit: (float) ($data['creditLimit'] ?? 0.0),
            purchasingPower: (float) ($data['purchasingPower'] ?? 0.0),
            dailyWholesaleBurnRate: (float) ($data['dailyWholesaleBurnRate'] ?? 0.0),
            projectedRunwayDays: (int) ($data['projectedRunwayDays'] ?? 0),
            highUtilizationStores: (array) ($data['highUtilizationStores'] ?? []),
            cachedAt: (string) ($data['cachedAt'] ?? now()->toIso8601String()),
        );
    }

    /**
     * Serialize DTO to array representation for caching.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'partnerId' => $this->partnerId,
            'partnerName' => $this->partnerName,
            'partnerTier' => $this->partnerTier,
            'totalStores' => $this->totalStores,
            'activeStores' => $this->activeStores,
            'suspendedStores' => $this->suspendedStores,
            'gracePeriodStores' => $this->gracePeriodStores,
            'storesExpiringWithin7Days' => $this->storesExpiringWithin7Days,
            'storesExpiringWithin30Days' => $this->storesExpiringWithin30Days,
            'totalSubscribedUsers' => $this->totalSubscribedUsers,
            'totalSubscribedProducts' => $this->totalSubscribedProducts,
            'totalStorageMb' => $this->totalStorageMb,
            'monthlyWholesaleCommitment' => $this->monthlyWholesaleCommitment,
            'monthlyRetailRevenue' => $this->monthlyRetailRevenue,
            'projectedGrossProfit' => $this->projectedGrossProfit,
            'grossMarginPercent' => $this->grossMarginPercent,
            'currentWalletBalance' => $this->currentWalletBalance,
            'creditLimit' => $this->creditLimit,
            'purchasingPower' => $this->purchasingPower,
            'dailyWholesaleBurnRate' => $this->dailyWholesaleBurnRate,
            'projectedRunwayDays' => $this->projectedRunwayDays,
            'highUtilizationStores' => $this->highUtilizationStores,
            'cachedAt' => $this->cachedAt,
        ];
    }
}
