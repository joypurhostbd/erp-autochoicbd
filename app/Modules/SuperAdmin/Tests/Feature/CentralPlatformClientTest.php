<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\SuperAdmin\Models\ImagePackage;
use App\Ship\Services\CentralPlatform\CentralPlatformManager;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use App\Ship\Services\CentralPlatform\Drivers\HttpCentralPlatformDriver;
use App\Ship\Services\CentralPlatform\Drivers\LocalCentralPlatformDriver;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CentralPlatformClientTest extends TestCase
{
    public function test_manager_resolves_local_and_http_drivers(): void
    {
        $manager = app(CentralPlatformManager::class);

        $localDriver = $manager->driver('local');
        $this->assertInstanceOf(LocalCentralPlatformDriver::class, $localDriver);

        $httpDriver = $manager->driver('http');
        $this->assertInstanceOf(HttpCentralPlatformDriver::class, $httpDriver);
    }

    public function test_container_resolves_interface_to_manager(): void
    {
        $client = app(CentralPlatformClientInterface::class);
        $this->assertInstanceOf(CentralPlatformManager::class, $client);
    }

    public function test_http_driver_makes_authenticated_request_and_caches(): void
    {
        Http::fake([
            '*/api/v1/central/image-wallet*' => Http::response([
                'success' => true,
                'data' => [
                    'balance_credits' => 77,
                    'packages' => [],
                    'transactions' => [],
                ],
            ], 200),
        ]);

        Cache::flush();

        $driver = new HttpCentralPlatformDriver(
            baseUrl: 'https://test-central.maccpro.com',
            tenantId: 'tenant_123',
            apiToken: 'test_token',
            cacheTtl: 60
        );

        $result = $driver->getImageWalletDetails('tenant_123');

        $this->assertEquals(77, $result['balance_credits']);
        $this->assertEquals(5.00, $result['cost_per_image']);
        $this->assertNotEmpty($result['currency_symbol']);

        // Verify it was cached
        $cached = Cache::get('central_gateway_image_wallet_tenant_123');
        $this->assertNotNull($cached);
        $this->assertEquals(77, $cached['balance_credits']);
    }

    public function test_http_driver_falls_back_to_cache_on_network_failure(): void
    {
        // Prime cache with previous known balance
        Cache::put('central_gateway_image_wallet_offline_tenant', [
            'balance_credits' => 42,
            'is_stale_cache' => true,
        ], 300);

        // Simulate network failure
        Http::fake([
            '*/api/v1/central/image-wallet*' => Http::response('Gateway Timeout', 504),
        ]);

        $driver = new HttpCentralPlatformDriver(
            baseUrl: 'https://test-central.maccpro.com',
            tenantId: 'offline_tenant',
            apiToken: 'test_token'
        );

        $result = $driver->getImageWalletDetails('offline_tenant');

        // Should return cached balance rather than crashing
        $this->assertEquals(42, $result['balance_credits']);
        $this->assertTrue($result['is_stale_cache'] ?? false);
    }

    public function test_http_driver_hydrates_sms_wallet_paginator_and_carbon_dates(): void
    {
        $driver = new HttpCentralPlatformDriver(
            baseUrl: 'https://test-central.maccpro.com',
            tenantId: 'tenant_test',
            apiToken: 'test_token'
        );

        $hydrated = $driver->hydrateSmsWalletData([
            'balance_credits' => 150,
            'wallet' => [
                'cost_per_sms' => 0.45,
                'balance_credits' => 150,
            ],
            'packages' => [
                ['id' => 1, 'name' => 'Starter SMS', 'price' => 500],
            ],
            'transactions' => [
                'current_page' => 1,
                'data' => [
                    [
                        'id' => 101,
                        'credits' => 500,
                        'description' => 'Recharge via bKash',
                        'created_at' => '2026-03-29T12:00:00.000000Z',
                    ],
                ],
                'total' => 1,
                'per_page' => 15,
            ],
        ]);

        $this->assertInstanceOf(LengthAwarePaginator::class, $hydrated['transactions']);
        $this->assertCount(1, $hydrated['transactions']);
        $firstTx = $hydrated['transactions']->first();
        $this->assertInstanceOf(Carbon::class, $firstTx->created_at);
        $this->assertEquals('Mar 29, 2026 12:00:00', $firstTx->created_at->format('M d, Y H:i:s'));
        $this->assertEquals(0.45, $hydrated['wallet']->getEffectiveRate());
    }

    public function test_http_driver_hydrates_subscription_domains_and_invoices(): void
    {
        $driver = new HttpCentralPlatformDriver(
            baseUrl: 'https://test-central.maccpro.com',
            tenantId: 'tenant_test',
            apiToken: 'test_token'
        );

        $hydrated = $driver->hydrateSubscriptionData([
            'tenant' => [
                'id' => 'autochoicebd',
                'domains' => [
                    ['id' => 11, 'domain' => 'acb.maccpro.com'],
                ],
                'subscription_ends_at' => '2026-12-31T23:59:59.000000Z',
            ],
            'current_plan' => [
                'slug' => 'pro',
                'name' => 'Professional Plan',
            ],
            'invoices' => [
                [
                    'id' => 999,
                    'total_amount' => 5000,
                    'created_at' => '2026-03-20T10:00:00.000000Z',
                    'invoice_date' => null,
                ],
            ],
        ]);

        $this->assertInstanceOf(Collection::class, $hydrated['tenant']->domains);
        $this->assertEquals('acb.maccpro.com', $hydrated['tenant']->domains->first()->domain);
        $this->assertInstanceOf(Carbon::class, $hydrated['invoices']->first()->created_at);
        $this->assertEquals('Mar 20, 2026', $hydrated['invoices']->first()->created_at->format('M d, Y'));
    }

    public function test_http_driver_purchase_resource_addon(): void
    {
        Http::fake([
            '*/api/v1/central/subscription/addons/purchase' => Http::response([
                'success' => true,
                'message' => 'Resource capacity for users increased successfully!',
            ], 200),
        ]);

        $driver = new HttpCentralPlatformDriver(
            baseUrl: 'https://test-central.maccpro.com',
            tenantId: 'tenant_test',
            apiToken: 'test_token'
        );

        $result = $driver->purchaseResourceAddon('users', 2);
        $this->assertTrue($result['success']);
        $this->assertStringContainsString('Resource capacity for users increased', $result['message']);
    }

    public function test_http_driver_recharge_image_wallet(): void
    {
        Http::fake([
            '*/api/v1/central/image-wallet/recharge' => Http::response([
                'success' => true,
                'message' => 'Invoice generated successfully.',
                'invoice_id' => 1234,
                'payment_url' => 'https://test-central.maccpro.com/invoices/1234/payment/bkash/create',
                'is_redirect' => true,
            ], 200),
        ]);

        $driver = new HttpCentralPlatformDriver(
            baseUrl: 'https://test-central.maccpro.com',
            tenantId: 'tenant_test',
            apiToken: 'test_token'
        );

        $result = $driver->rechargeImageWallet(
            packageId: 2,
            paymentMethod: 'bkash',
            tenantId: 'tenant_test'
        );

        $this->assertTrue($result['success']);
        $this->assertEquals(1234, $result['invoice_id']);
        $this->assertEquals('https://test-central.maccpro.com/invoices/1234/payment/bkash/create', $result['payment_url']);
        $this->assertTrue($result['is_redirect']);
    }

    public function test_http_driver_anti_loopback_resolves_central_domain_when_pointing_to_self(): void
    {
        config([
            'app.url' => 'https://acb.maccpro.com',
            'central.api_url' => 'https://acb.maccpro.com',
            'tenancy.central_domain' => 'erp.maccpro.com',
            'tenancy.standalone_mode' => true,
        ]);

        $driver = new HttpCentralPlatformDriver(
            tenantId: 'autochoicebd',
            apiToken: 'test_token'
        );

        $reflection = new \ReflectionClass($driver);
        $baseUrlProp = $reflection->getProperty('baseUrl');
        $baseUrlProp->setAccessible(true);

        // baseUrl should be dynamically redirected away from self to https://erp.maccpro.com
        $this->assertEquals('https://erp.maccpro.com', $baseUrlProp->getValue($driver));
    }

    public function test_image_package_appends_effective_rate_in_array(): void
    {
        $pkg = new ImagePackage([
            'name' => 'Starter Pack',
            'credits' => 500,
            'price' => '400.00',
            'cost_per_image' => '0.8000',
        ]);

        $array = $pkg->toArray();
        $this->assertArrayHasKey('effective_rate', $array);
        $this->assertEquals(0.80, $array['effective_rate']);
    }
}
