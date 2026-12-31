<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Dtos\PartnerTelemetryDto;
use App\Modules\Partner\Enums\PartnerTier;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Modules\Partner\Tests\PartnerTestCase;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class PartnerTelemetryServiceTest extends PartnerTestCase
{
    protected PartnerTelemetryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(PartnerTelemetryService::class);
        Cache::flush();
    }

    public function test_computes_telemetry_metrics_accurately(): void
    {
        $partner = $this->createPartner(['name' => 'Nova SaaS Ventures', 'tier' => PartnerTier::GOLD]);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'wholesale_price' => 800.00,
            'minimum_retail_price' => 1200.00,
        ]);
        $package = $this->createPackage($partner, $contract, $plan, [
            'retail_price' => 1500.00,
            'max_users' => 10,
            'max_products' => 500,
            'storage_limit_mb' => 1024,
        ]);

        $this->createBillingAccount($partner, [
            'cached_balance' => 2400.00,
            'credit_limit' => 1000.00,
        ]);

        // Active Store 1: Expiring in 5 days
        $this->createTenantForPartner($partner, [
            'id' => 'store-exp-5d',
            'partner_package_id' => $package->id,
            'is_active' => true,
            'is_suspended' => false,
            'subscription_ends_at' => Carbon::now()->addDays(5)->toDateTimeString(),
            'resource_limits' => ['users' => 10, 'products' => 500, 'storage_mb' => 1024],
        ]);

        // Active Store 2: Expiring in 20 days
        $this->createTenantForPartner($partner, [
            'id' => 'store-exp-20d',
            'partner_package_id' => $package->id,
            'is_active' => true,
            'is_suspended' => false,
            'subscription_ends_at' => Carbon::now()->addDays(20)->toDateTimeString(),
            'resource_limits' => ['users' => 10, 'products' => 500, 'storage_mb' => 1024],
        ]);

        // Suspended Store: In 14-day Resolution Grace
        $graceEndsAt = Carbon::now()->addDays(10)->toIso8601String();
        $this->createTenantForPartner($partner, [
            'id' => 'store-suspended-grace',
            'partner_package_id' => $package->id,
            'is_active' => false,
            'is_suspended' => true,
            'subscription_ends_at' => Carbon::now()->subDays(2)->toDateTimeString(),
            'resource_limits' => [
                'users' => 10,
                'products' => 500,
                'storage_mb' => 1024,
                'partner_resolution_grace_ends_at' => $graceEndsAt,
            ],
        ]);

        $telemetry = $this->service->getTelemetry($partner);

        $this->assertInstanceOf(PartnerTelemetryDto::class, $telemetry);
        $this->assertSame($partner->id, $telemetry->partnerId);
        $this->assertSame('Nova SaaS Ventures', $telemetry->partnerName);
        $this->assertSame('gold', $telemetry->partnerTier);

        // Fleet Distribution
        $this->assertSame(3, $telemetry->totalStores);
        $this->assertSame(2, $telemetry->activeStores);
        $this->assertSame(1, $telemetry->suspendedStores);
        $this->assertSame(1, $telemetry->gracePeriodStores);

        // Expirations
        $this->assertSame(1, $telemetry->storesExpiringWithin7Days);
        $this->assertSame(2, $telemetry->storesExpiringWithin30Days);

        // Capacity
        $this->assertSame(30, $telemetry->totalSubscribedUsers);
        $this->assertSame(1500, $telemetry->totalSubscribedProducts);
        $this->assertSame(3072, $telemetry->totalStorageMb);

        // Financials (Active Stores = 2)
        // Wholesale = 2 * 800 = 1600.00
        $this->assertEquals(1600.00, $telemetry->monthlyWholesaleCommitment);
        // Retail = 2 * 1500 = 3000.00
        $this->assertEquals(3000.00, $telemetry->monthlyRetailRevenue);
        // Profit = 3000 - 1600 = 1400.00
        $this->assertEquals(1400.00, $telemetry->projectedGrossProfit);
        $this->assertEquals(46.7, $telemetry->grossMarginPercent);

        // Runway
        $this->assertEquals(2400.00, $telemetry->currentWalletBalance);
        $this->assertEquals(1000.00, $telemetry->creditLimit);
        $this->assertEquals(3400.00, $telemetry->purchasingPower);
        $this->assertEquals(53.33, $telemetry->dailyWholesaleBurnRate);
        // 3400 / 53.33 = ~63 days
        $this->assertEquals(63, $telemetry->projectedRunwayDays);
    }

    public function test_identifies_high_utilization_stores_approaching_ceilings(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);
        $this->createBillingAccount($partner);

        // Store with 90% user utilization
        $this->createTenantForPartner($partner, [
            'id' => 'heavy-user-store',
            'partner_package_id' => $package->id,
            'is_active' => true,
            'resource_limits' => ['users' => 10, 'products' => 100],
            'usage_stats' => ['users' => 9, 'products' => 20],
        ]);

        // Store with 20% utilization
        $this->createTenantForPartner($partner, [
            'id' => 'normal-store',
            'partner_package_id' => $package->id,
            'is_active' => true,
            'resource_limits' => ['users' => 10, 'products' => 100],
            'usage_stats' => ['users' => 2, 'products' => 10],
        ]);

        $telemetry = $this->service->getTelemetry($partner);

        $this->assertCount(1, $telemetry->highUtilizationStores);
        $this->assertSame('heavy-user-store', $telemetry->highUtilizationStores[0]['tenant_id']);
        $this->assertEquals(90.0, $telemetry->highUtilizationStores[0]['user_ratio']);
    }

    public function test_caching_and_cache_busting_mechanics(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $this->createContract($partner, $plan);
        $this->createBillingAccount($partner);

        $cacheKey = $this->service->getCacheKey($partner->id);
        $this->assertFalse(Cache::has($cacheKey));

        // Initial fetch warms cache
        $t1 = $this->service->getTelemetry($partner);
        $this->assertTrue(Cache::has($cacheKey));

        // Second fetch serves identical cached object
        $t2 = $this->service->getTelemetry($partner);
        $this->assertSame($t1->cachedAt, $t2->cachedAt);

        // Bust cache
        $this->service->bustTelemetryCache($partner->id);
        $this->assertFalse(Cache::has($cacheKey));
    }
}
