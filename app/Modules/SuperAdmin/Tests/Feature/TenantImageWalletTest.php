<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\Integrations\Services\AiImageBackgroundRemovalService;
use App\Modules\Integrations\Services\Drivers\CentralGatewayImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\NullImageRemovalDriver;
use App\Modules\SuperAdmin\Actions\DeductTenantImageCreditAction;
use App\Modules\SuperAdmin\Actions\GetTenantImageWalletAction;
use App\Modules\SuperAdmin\Actions\ProcessTenantAiImageRemovalAction;
use App\Modules\SuperAdmin\Actions\RechargeTenantImageAction;
use App\Modules\SuperAdmin\Models\ImagePackage;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantImageTransaction;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Modules\SuperAdmin\UI\API\Controllers\CentralImageWalletApiController;
use App\Ship\Contracts\ImageBackgroundRemovalInterface;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Illuminate\Http\Request;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class TenantImageWalletTest extends TestCase
{
    protected string $testTenantId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testTenantId = 'test_tenant_'.bin2hex(random_bytes(4));

        $this->artisan('migrate', [
            '--database' => 'central',
            '--path' => 'database/migrations/2026_09_19_000002_create_central_image_wallets_and_packages_tables.php',
        ]);
    }

    protected function tearDown(): void
    {
        // Clean up test records from central connection
        TenantImageTransaction::on('central')->where('tenant_id', $this->testTenantId)->delete();
        TenantImageWallet::on('central')->where('tenant_id', $this->testTenantId)->delete();

        parent::tearDown();
    }

    public function test_get_wallet_action_initializes_new_wallet_with_trial_credits(): void
    {
        $action = app(GetTenantImageWalletAction::class);
        $result = $action->run($this->testTenantId);

        $this->assertNotNull($result['wallet']);
        $this->assertSame(10, $result['wallet']->balance_credits);
        $this->assertSame(10, $result['wallet']->total_credited);
        $this->assertSame(0, $result['wallet']->total_used);
        $this->assertSame(10, $result['balance_credits']);
        $this->assertEquals(5.00, $result['cost_per_image']);
        $this->assertNotEmpty($result['currency_symbol']);

        // Assert trial transaction was recorded
        $transaction = TenantImageTransaction::on('central')
            ->where('tenant_id', $this->testTenantId)
            ->first();

        $this->assertNotNull($transaction);
        $this->assertSame('credit', $transaction->type);
        $this->assertSame(10, $transaction->credits);
        $this->assertSame('trial_bonus', $transaction->payment_method);
    }

    public function test_recharge_action_adds_credits_and_logs_transaction(): void
    {
        $walletAction = app(GetTenantImageWalletAction::class);
        $walletAction->run($this->testTenantId);

        $rechargeAction = app(RechargeTenantImageAction::class);
        $result = $rechargeAction->run(
            tenantId: $this->testTenantId,
            creditsToAdd: 50,
            amount: 250.00,
            paymentMethod: 'bkash',
            referenceId: 'TXN_TEST_123',
            description: 'Starter Pack Recharge'
        );

        $this->assertTrue($result['success']);
        $this->assertSame(60, $result['new_balance']); // 10 trial + 50 recharged

        $wallet = TenantImageWallet::on('central')->where('tenant_id', $this->testTenantId)->first();
        $this->assertSame(60, $wallet->balance_credits);
        $this->assertSame(60, $wallet->total_credited);
    }

    public function test_deduct_action_atomically_deducts_credit(): void
    {
        $walletAction = app(GetTenantImageWalletAction::class);
        $walletAction->run($this->testTenantId); // 10 trial credits

        $deductAction = app(DeductTenantImageCreditAction::class);
        $success = $deductAction->run(
            tenantId: $this->testTenantId,
            creditsToDeduct: 1,
            referenceId: 'test_product.jpg',
            description: 'AI Background Removal'
        );

        $this->assertTrue($success);

        $wallet = TenantImageWallet::on('central')->where('tenant_id', $this->testTenantId)->first();
        $this->assertSame(9, $wallet->balance_credits);
        $this->assertSame(1, $wallet->total_used);

        $debitTxn = TenantImageTransaction::on('central')
            ->where('tenant_id', $this->testTenantId)
            ->where('type', 'debit')
            ->first();

        $this->assertNotNull($debitTxn);
        $this->assertSame(1, $debitTxn->credits);
        $this->assertSame(9, $debitTxn->balance_after);
    }

    public function test_deduct_action_fails_safely_when_balance_insufficient(): void
    {
        $wallet = TenantImageWallet::on('central')->create([
            'tenant_id' => $this->testTenantId,
            'balance_credits' => 0,
            'total_credited' => 0,
            'total_used' => 0,
            'cost_per_image' => 5.0000,
        ]);

        $deductAction = app(DeductTenantImageCreditAction::class);
        $success = $deductAction->run(
            tenantId: $this->testTenantId,
            creditsToDeduct: 1,
            referenceId: 'test_product.jpg'
        );

        $this->assertFalse($success);

        $wallet->refresh();
        $this->assertSame(0, $wallet->balance_credits);
    }

    public function test_image_package_computes_effective_rate_correctly(): void
    {
        $pkg = new ImagePackage([
            'name' => 'Test Pack',
            'credits' => 100,
            'price' => 450.00,
            'cost_per_image' => 4.50,
        ]);

        $this->assertSame(4.50, $pkg->effective_rate);
    }

    public function test_central_gateway_image_removal_driver_success(): void
    {
        $mockClient = Mockery::mock(CentralPlatformClientInterface::class);
        $mockClient->shouldReceive('removeImageBackground')
            ->once()
            ->with('fake-raw-bytes', 'png')
            ->andReturn([
                'success' => true,
                'cutout_binary' => 'fake-transparent-png',
                'remaining_credits' => 9,
                'message' => 'Background removed successfully.',
            ]);

        $driver = new CentralGatewayImageRemovalDriver($mockClient);
        $result = $driver->removeBackground('fake-raw-bytes', 'png');

        $this->assertEquals('fake-transparent-png', $result);
    }

    public function test_central_gateway_image_removal_driver_throws_on_failure(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Insufficient credits in Central wallet.');

        $mockClient = Mockery::mock(CentralPlatformClientInterface::class);
        $mockClient->shouldReceive('removeImageBackground')
            ->once()
            ->with('fake-raw-bytes', 'png')
            ->andReturn([
                'success' => false,
                'remaining_credits' => 0,
                'message' => 'Insufficient credits in Central wallet.',
            ]);

        $driver = new CentralGatewayImageRemovalDriver($mockClient);
        $driver->removeBackground('fake-raw-bytes', 'png');
    }

    public function test_central_gateway_image_removal_driver_health_check(): void
    {
        $mockClient = Mockery::mock(CentralPlatformClientInterface::class);
        $mockClient->shouldReceive('getImageWalletDetails')
            ->once()
            ->andReturn(['balance_credits' => 15]);

        $driver = new CentralGatewayImageRemovalDriver($mockClient);
        $health = $driver->healthCheck();

        $this->assertTrue($health['status']);
        $this->assertEquals('central_gateway', $health['details']['driver']);
        $this->assertEquals(15, $health['details']['balance_credits']);
    }

    public function test_process_tenant_ai_image_removal_action_rejects_null_driver(): void
    {
        $walletAction = app(GetTenantImageWalletAction::class);
        $walletAction->run($this->testTenantId);

        $mockService = Mockery::mock(AiImageBackgroundRemovalService::class);
        $mockService->shouldReceive('getDriver')
            ->once()
            ->andReturn(new NullImageRemovalDriver);

        $action = new ProcessTenantAiImageRemovalAction;
        $result = $action->run($this->testTenantId, 'fake-bytes', 'png', $mockService);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('unconfigured or disabled', $result['message']);
    }

    public function test_process_tenant_ai_image_removal_action_success_and_deduction(): void
    {
        $walletAction = app(GetTenantImageWalletAction::class);
        $walletAction->run($this->testTenantId); // 10 trial credits

        $mockDriver = Mockery::mock(ImageBackgroundRemovalInterface::class);
        $mockService = Mockery::mock(AiImageBackgroundRemovalService::class);
        $mockService->shouldReceive('getDriver')->once()->andReturn($mockDriver);
        $mockService->shouldReceive('removeBackground')
            ->once()
            ->with('original-bytes', 'png')
            ->andReturn('transparent-cutout-bytes');

        $action = new ProcessTenantAiImageRemovalAction;
        $result = $action->run($this->testTenantId, 'original-bytes', 'png', $mockService);

        $this->assertTrue($result['success']);
        $this->assertEquals('transparent-cutout-bytes', $result['cutout_binary']);
        $this->assertEquals(9, $result['remaining_credits']);

        $wallet = TenantImageWallet::on('central')->where('tenant_id', $this->testTenantId)->first();
        $this->assertEquals(9, $wallet->balance_credits);
        $this->assertEquals(1, $wallet->total_used);
    }

    public function test_process_tenant_ai_image_removal_action_rejects_insufficient_balance(): void
    {
        TenantImageWallet::on('central')->create([
            'tenant_id' => $this->testTenantId,
            'balance_credits' => 0,
            'total_credited' => 0,
            'total_used' => 0,
            'cost_per_image' => 5.0000,
        ]);

        $action = new ProcessTenantAiImageRemovalAction;
        $result = $action->run($this->testTenantId, 'original-bytes', 'png');

        $this->assertFalse($result['success']);
        $this->assertEquals(0, $result['remaining_credits']);
        $this->assertStringContainsString('Insufficient image credits', $result['message']);
    }

    public function test_central_image_wallet_api_controller_remove_background(): void
    {
        $mockAction = Mockery::mock(ProcessTenantAiImageRemovalAction::class);
        $mockAction->shouldReceive('run')
            ->once()
            ->with($this->testTenantId, 'raw-binary-content', 'png')
            ->andReturn([
                'success' => true,
                'cutout_binary' => 'processed-binary-cutout',
                'remaining_credits' => 8,
                'message' => 'Background removed successfully.',
            ]);

        $tenant = new Tenant;
        $tenant->id = $this->testTenantId;

        $request = Request::create('/api/v1/central/image-wallet/remove-background', 'POST', [
            'image_base64' => base64_encode('raw-binary-content'),
            'format' => 'png',
        ]);
        $request->attributes->set('central_tenant', $tenant);

        $controller = new CentralImageWalletApiController;
        $response = $controller->removeBackground($request, $mockAction);

        $this->assertEquals(200, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals(base64_encode('processed-binary-cutout'), $data['image_data']);
        $this->assertEquals(8, $data['remaining_credits']);
    }
}
