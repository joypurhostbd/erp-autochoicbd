<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Modules\Partner\Tests\PartnerTestCase;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ProcessWholesaleRenewalsCommandTest extends PartnerTestCase
{
    public function test_renews_expiring_stores_and_debits_wholesale_fee(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, ['wholesale_price' => 500.00]);
        $package = $this->createPackage($partner, $contract, $plan);
        $account = $this->createBillingAccount($partner, ['cached_balance' => 2000.00]);

        $expiringDate = Carbon::now()->addHours(6);
        $store = $this->createTenantForPartner($partner, [
            'id' => 'expiring-store-1',
            'partner_package_id' => $package->id,
            'is_active' => true,
            'is_suspended' => false,
            'subscription_ends_at' => $expiringDate->toDateTimeString(),
        ]);

        $this->artisan('partner:process-renewals')
            ->assertExitCode(0);

        // Assert balance deducted
        $account->refresh();
        $this->assertEquals(1500.00, (float) $account->cached_balance);

        // Assert transaction logged
        $tx = PartnerWalletTransaction::where('partner_id', $partner->id)->first();
        $this->assertNotNull($tx);
        $this->assertEquals(500.00, (float) $tx->amount);
        $this->assertSame('tenant', $tx->reference_type);
        $this->assertSame('expiring-store-1', $tx->reference_id);

        // Assert date advanced by 1 month
        $store->refresh();
        $expectedNewEnd = $expiringDate->copy()->addMonth();
        $this->assertSame($expectedNewEnd->toDateString(), Carbon::parse($store->subscription_ends_at)->toDateString());
    }

    public function test_dry_run_does_not_mutate_balance_or_dates(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, ['wholesale_price' => 500.00]);
        $package = $this->createPackage($partner, $contract, $plan);
        $account = $this->createBillingAccount($partner, ['cached_balance' => 2000.00]);

        $expiringDate = Carbon::now()->addHours(6);
        $store = $this->createTenantForPartner($partner, [
            'id' => 'expiring-store-dry',
            'partner_package_id' => $package->id,
            'is_active' => true,
            'is_suspended' => false,
            'subscription_ends_at' => $expiringDate->toDateTimeString(),
        ]);

        $this->artisan('partner:process-renewals', ['--dry-run' => true])
            ->assertExitCode(0);

        // Assert balance NOT deducted
        $account->refresh();
        $this->assertEquals(2000.00, (float) $account->cached_balance);

        // Assert no transaction
        $this->assertSame(0, PartnerWalletTransaction::where('partner_id', $partner->id)->count());

        // Assert date NOT mutated
        $store->refresh();
        $this->assertSame($expiringDate->toDateTimeString(), Carbon::parse($store->subscription_ends_at)->toDateTimeString());
    }

    public function test_depleted_wallet_triggers_14_day_grace_period(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, ['wholesale_price' => 500.00]);
        $package = $this->createPackage($partner, $contract, $plan);
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 0.00,
            'credit_limit' => 0.00,
        ]);

        $expiringDate = Carbon::now()->addHours(6);
        $store = $this->createTenantForPartner($partner, [
            'id' => 'expiring-store-depleted',
            'partner_package_id' => $package->id,
            'is_active' => true,
            'is_suspended' => false,
            'subscription_ends_at' => $expiringDate->toDateTimeString(),
        ]);

        $this->artisan('partner:process-renewals')
            ->assertExitCode(0);

        // Assert balance remains 0
        $account->refresh();
        $this->assertEquals(0.00, (float) $account->cached_balance);

        // Assert store entered grace period
        $store->refresh();
        $graceEndsAt = $store->resource_limits['partner_resolution_grace_ends_at'] ?? null;
        $this->assertNotNull($graceEndsAt);
        $this->assertTrue(Carbon::parse($graceEndsAt)->isFuture());
    }

    public function test_aggregate_telemetry_command_warms_cache(): void
    {
        $partner = $this->createPartner(['name' => 'Apex Cloud Host', 'status' => PartnerStatus::ACTIVE]);
        $plan = $this->createPlan();
        $this->createContract($partner, $plan);
        $this->createBillingAccount($partner);

        $service = app(PartnerTelemetryService::class);
        $cacheKey = $service->getCacheKey($partner->id);
        Cache::forget($cacheKey);

        $this->assertFalse(Cache::has($cacheKey));

        $this->artisan('partner:aggregate-telemetry', ['--partner' => $partner->id])
            ->assertExitCode(0);

        $this->assertTrue(Cache::has($cacheKey));
    }
}
