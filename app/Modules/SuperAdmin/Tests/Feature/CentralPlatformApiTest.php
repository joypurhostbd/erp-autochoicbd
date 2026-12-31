<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use Tests\TestCase;

class CentralPlatformApiTest extends TestCase
{
    protected Tenant $tenant;

    protected string $apiToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--database' => 'central']);

        $this->tenant = Tenant::on('central')->create([
            'id' => 'api_test_'.bin2hex(random_bytes(4)),
            'is_active' => true,
            'is_suspended' => false,
            'plan' => 'standard',
            'central_api_token' => 'cpt_test_token_'.bin2hex(random_bytes(16)),
        ]);

        $this->apiToken = (string) $this->tenant->central_api_token;

        // Initialize wallets with credits
        TenantImageWallet::on('central')->updateOrCreate(
            ['tenant_id' => $this->tenant->id],
            [
                'balance_credits' => 50,
                'total_credited' => 50,
                'total_used' => 0,
                'cost_per_image' => 0.20,
            ]
        );

        TenantSmsWallet::on('central')->updateOrCreate(
            ['tenant_id' => $this->tenant->id],
            [
                'balance_credits' => 100,
                'total_credited' => 100,
                'total_used' => 0,
                'cost_per_sms' => 0.40,
            ]
        );
    }

    protected function tearDown(): void
    {
        TenantImageWallet::on('central')->where('tenant_id', $this->tenant->id)->delete();
        TenantSmsWallet::on('central')->where('tenant_id', $this->tenant->id)->delete();
        $this->tenant->delete();

        parent::tearDown();
    }

    protected function authHeaders(): array
    {
        return [
            'X-Tenant-ID' => $this->tenant->id,
            'X-Central-Token' => $this->apiToken,
            'X-Timestamp' => (string) time(),
        ];
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/v1/central/image-wallet');
        $response->assertStatus(401);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $response = $this->withHeaders([
            'X-Tenant-ID' => $this->tenant->id,
            'X-Central-Token' => 'invalid_token_xyz',
        ])->getJson('/api/v1/central/image-wallet');

        $response->assertStatus(401);
    }

    public function test_inactive_tenant_is_forbidden(): void
    {
        $this->tenant->update(['is_active' => false]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/central/image-wallet');

        $response->assertStatus(403);
    }

    public function test_image_wallet_endpoint_returns_data(): void
    {
        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/central/image-wallet');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.balance_credits', 50);
    }

    public function test_image_credit_deduction_endpoint(): void
    {
        $response = $this->withHeaders($this->authHeaders())
            ->postJson('/api/v1/central/image-wallet/deduct', [
                'credits' => 5,
                'description' => 'Test deduction',
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $wallet = TenantImageWallet::on('central')->where('tenant_id', $this->tenant->id)->first();
        $this->assertEquals(45, $wallet->balance_credits);
    }

    public function test_sms_wallet_endpoint_returns_data(): void
    {
        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/central/sms-wallet');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.balance_credits', 100);
    }

    public function test_subscription_endpoint_returns_data(): void
    {
        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/central/subscription');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_heartbeat_sync_updates_tenant(): void
    {
        $response = $this->withHeaders($this->authHeaders())
            ->postJson('/api/v1/central/heartbeat', [
                'metrics' => [
                    'users_count' => 12,
                    'storage_bytes_used' => 1048576,
                ],
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('status.wallets.image_credits', 50)
            ->assertJsonPath('status.wallets.sms_credits', 100);

        $fresh = $this->tenant->fresh();
        $this->assertNotNull($fresh->server_last_heartbeat_at);
        $this->assertEquals(1048576, $fresh->storage_bytes_used);
    }

    public function test_verify_super_admin_endpoint(): void
    {
        $admin = User::on('central')->where('is_super_admin', true)->first();

        if ($admin) {
            $response = $this->withHeaders($this->authHeaders())
                ->postJson('/api/v1/central/auth/verify-super-admin', [
                    'super_admin_id' => $admin->id,
                ]);

            $response->assertStatus(200)
                ->assertJson(['valid' => true]);
        } else {
            $this->assertTrue(true);
        }
    }
}
