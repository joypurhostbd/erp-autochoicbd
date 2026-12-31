<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Ship\Services\CentralPlatform\Drivers\HttpCentralPlatformDriver;
use App\Ship\Services\CentralPlatform\DTO\CentralPlanDto;
use App\Ship\Services\CentralPlatform\DTO\CentralSmsWalletDto;
use App\Ship\Services\CentralPlatform\DTO\CentralTenantDto;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DedicatedTenantSubscriptionIntegrationTest extends TestCase
{
    public function test_central_plan_dto_supports_all_blade_methods(): void
    {
        $dto = new CentralPlanDto([
            'name' => 'Pro Plan',
            'slug' => 'pro',
            'price_monthly' => 1000,
            'price_yearly' => 9600,
            'current_plan_slug' => 'pro',
            'features' => ['inventory', 'crm', 'pos'],
            'modules' => [
                ['name' => 'Inventory', 'slug' => 'inventory'],
            ],
        ]);

        $this->assertEquals(1000.0, $dto->getMonthlyPrice());
        $this->assertEquals(9600.0, $dto->getYearlyPrice());
        $this->assertTrue($dto->hasYearlyOption());
        $this->assertEquals(20, $dto->getYearlySavingsPercent());
        $this->assertEquals(1000.0, $dto->getPriceForPeriod('monthly'));
        $this->assertEquals(9600.0, $dto->getPriceForPeriod('yearly'));
        $this->assertTrue($dto->isCurrent());
        $this->assertTrue($dto->hasFeature('inventory'));
        $this->assertTrue($dto->hasModule('inventory'));
        $this->assertFalse($dto->hasModule('non_existent'));
    }

    public function test_central_tenant_dto_supports_expiry_and_dates(): void
    {
        $dto = new CentralTenantDto([
            'id' => 'dedicated_tenant_xyz',
            'plan' => 'pro',
            'subscription_ends_at' => now()->addDays(15)->toDateTimeString(),
            'trial_ends_at' => now()->subDay()->toDateTimeString(),
            'grace_period_days' => 7,
            'modules' => ['sales', 'inventory'],
        ]);

        $this->assertFalse($dto->isExpired());
        $this->assertFalse($dto->isOnTrial());
        $this->assertGreaterThanOrEqual(14, $dto->getRemainingDays());
        $this->assertTrue($dto->hasAssignedPlan());
        $this->assertTrue($dto->hasModule('sales'));
        $this->assertTrue($dto->hasAnyModules());
        $this->assertInstanceOf(Carbon::class, $dto->subscription_ends_at);
        $this->assertNotEmpty($dto->subscription_ends_at->format('d M Y'));
    }

    public function test_central_sms_wallet_dto_supports_rates_and_low_balance(): void
    {
        $dto = new CentralSmsWalletDto([
            'balance_credits' => 25,
            'low_balance_threshold' => 50,
            'rate_per_sms' => 0.40,
        ]);

        $this->assertEquals(0.40, $dto->getEffectiveRate());
        $this->assertTrue($dto->isLowBalance());
    }

    public function test_http_driver_hydrates_subscription_payload_with_active_gateways(): void
    {
        Http::fake([
            'https://central.example.com/api/v1/central/subscription' => Http::response([
                'success' => true,
                'data' => [
                    'tenant' => [
                        'id' => 'dedicated_t1',
                        'plan' => 'pro',
                        'subscription_ends_at' => now()->addDays(30)->toDateTimeString(),
                    ],
                    'current_plan' => [
                        'name' => 'Pro',
                        'slug' => 'pro',
                        'price_monthly' => 1999,
                    ],
                    'available_plans' => [
                        [
                            'name' => 'Pro',
                            'slug' => 'pro',
                            'price_monthly' => 1999,
                        ],
                        [
                            'name' => 'Enterprise',
                            'slug' => 'enterprise',
                            'price_monthly' => 4999,
                        ],
                    ],
                    'invoices' => [
                        ['id' => 101, 'amount' => 1999, 'status' => 'paid'],
                    ],
                    'sms_wallet' => [
                        'balance_credits' => 150,
                        'rate_per_sms' => 0.35,
                    ],
                    'activeGateways' => [
                        'bkash' => ['name' => 'bKash Gateway', 'icon' => 'fa-credit-card'],
                    ],
                ],
            ], 200),
        ]);

        $driver = new HttpCentralPlatformDriver(
            baseUrl: 'https://central.example.com',
            tenantId: 'dedicated_t1',
            apiToken: 'token_abc',
            cacheTtl: 0
        );

        $details = $driver->getSubscriptionDetails('dedicated_t1');

        $this->assertInstanceOf(CentralTenantDto::class, $details['tenant']);
        $this->assertInstanceOf(CentralPlanDto::class, $details['current_plan']);
        $this->assertInstanceOf(CentralSmsWalletDto::class, $details['sms_wallet']);
        $this->assertCount(2, $details['available_plans']);
        $this->assertInstanceOf(CentralPlanDto::class, $details['available_plans']->first());
        $this->assertArrayHasKey('bkash', $details['activeGateways']);
    }
}
