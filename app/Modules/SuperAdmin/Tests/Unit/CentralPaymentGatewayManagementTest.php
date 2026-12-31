<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\UpdatePlatformSettingsAction;
use App\Modules\SuperAdmin\Requests\UpdatePlatformSettingsRequest;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CentralPaymentGatewayManagementTest extends TestCase
{
    protected CentralPaymentGatewayService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(CentralPaymentGatewayService::class);
    }

    public function test_service_returns_all_supported_gateways(): void
    {
        $gateways = $this->service->getAllGateways();

        $this->assertArrayHasKey('bkash', $gateways);
        $this->assertArrayHasKey('piprapay', $gateways);
        $this->assertArrayHasKey('uddoktapay', $gateways);
        $this->assertArrayHasKey('bank_transfer', $gateways);

        $this->assertSame('online', $gateways['bkash']['type']);
        $this->assertSame('online', $gateways['piprapay']['type']);
        $this->assertSame('online', $gateways['uddoktapay']['type']);
        $this->assertSame('offline', $gateways['bank_transfer']['type']);
    }

    public function test_is_enabled_reflects_configuration(): void
    {
        Config::set('bkash.enabled', true);
        $this->assertTrue($this->service->isEnabled('bkash'));

        Config::set('bkash.enabled', false);
        $this->assertFalse($this->service->isEnabled('bkash'));

        Config::set('superadmin.bank_transfer_enabled', true);
        $this->assertTrue($this->service->isEnabled('bank_transfer'));

        Config::set('superadmin.bank_transfer_enabled', false);
        $this->assertFalse($this->service->isEnabled('bank_transfer'));
    }

    public function test_is_configured_validates_credentials(): void
    {
        // Unconfigured bKash
        Config::set('bkash.bkash_app_key', '');
        Config::set('bkash.bkash_app_secret', '');
        $this->assertFalse($this->service->isConfigured('bkash'));

        // Configured bKash
        Config::set('bkash.bkash_app_key', 'test_key');
        Config::set('bkash.bkash_app_secret', 'test_secret');
        Config::set('bkash.bkash_username', 'test_user');
        Config::set('bkash.bkash_password', 'test_pass');
        $this->assertTrue($this->service->isConfigured('bkash'));

        // Configured PipraPay
        Config::set('piprapay.api_key', 'pipra_key');
        Config::set('piprapay.api_secret', 'pipra_secret');
        $this->assertTrue($this->service->isConfigured('piprapay'));

        // Configured UddoktaPay
        Config::set('uddoktapay.api_key', 'uddokta_key');
        $this->assertTrue($this->service->isConfigured('uddoktapay'));
    }

    public function test_is_available_requires_configured_and_enabled_for_online_gateways(): void
    {
        // Configured but disabled -> NOT available
        Config::set('bkash.bkash_app_key', 'key');
        Config::set('bkash.bkash_app_secret', 'secret');
        Config::set('bkash.bkash_username', 'user');
        Config::set('bkash.bkash_password', 'pass');
        Config::set('bkash.enabled', false);
        $this->assertFalse($this->service->isAvailable('bkash'));

        // Configured AND enabled -> AVAILABLE
        Config::set('bkash.enabled', true);
        $this->assertTrue($this->service->isAvailable('bkash'));

        // Bank transfer requires only enabled
        Config::set('superadmin.bank_transfer_enabled', true);
        $this->assertTrue($this->service->isAvailable('bank_transfer'));

        Config::set('superadmin.bank_transfer_enabled', false);
        $this->assertFalse($this->service->isAvailable('bank_transfer'));
    }

    public function test_get_active_gateways_returns_only_available_methods(): void
    {
        // Enable only bank_transfer
        Config::set('bkash.enabled', false);
        Config::set('piprapay.enabled', false);
        Config::set('uddoktapay.enabled', false);
        Config::set('superadmin.bank_transfer_enabled', true);

        $active = $this->service->getActiveGatewayKeys();
        $this->assertContains('bank_transfer', $active);
        $this->assertNotContains('bkash', $active);
        $this->assertNotContains('piprapay', $active);
        $this->assertNotContains('uddoktapay', $active);
    }

    public function test_bank_transfer_details_retrieval(): void
    {
        Config::set('superadmin.bank_transfer_bank_name', 'BRAC Bank PLC');
        Config::set('superadmin.bank_transfer_account_name', 'JoypurHost');
        Config::set('superadmin.bank_transfer_account_no', '1501201234567001');
        Config::set('superadmin.bank_transfer_branch', 'Gulshan');
        Config::set('superadmin.bank_transfer_instructions', 'Transfer with invoice reference');

        $details = $this->service->getBankTransferDetails();

        $this->assertSame('BRAC Bank PLC', $details['bank_name']);
        $this->assertSame('JoypurHost', $details['account_name']);
        $this->assertSame('1501201234567001', $details['account_no']);
        $this->assertSame('Gulshan', $details['branch']);
        $this->assertSame('Transfer with invoice reference', $details['instructions']);
    }

    public function test_update_platform_settings_request_validation(): void
    {
        $request = new UpdatePlatformSettingsRequest;

        // Valid bKash payload with enabled flag
        $bkashData = [
            'gateway' => 'bkash',
            'BKASH_ENABLED' => 'true',
            'BKASH_SANDBOX' => 'true',
            'BKASH_APP_KEY' => 'key',
            'BKASH_APP_SECRET' => 'secret',
        ];

        $validator = Validator::make($bkashData, (new class extends UpdatePlatformSettingsRequest
        {
            public function input($key = null, $default = null)
            {
                return 'bkash';
            }
        })->rules());

        $this->assertFalse($validator->fails());

        // Valid bank_transfer payload
        $bankData = [
            'gateway' => 'bank_transfer',
            'BANK_TRANSFER_ENABLED' => 'true',
            'BANK_TRANSFER_BANK_NAME' => 'City Bank',
            'BANK_TRANSFER_ACCOUNT_NAME' => 'Enterprise Corp',
            'BANK_TRANSFER_ACCOUNT_NO' => '123456789',
        ];

        $validatorBank = Validator::make($bankData, (new class extends UpdatePlatformSettingsRequest
        {
            public function input($key = null, $default = null)
            {
                return 'bank_transfer';
            }
        })->rules());

        $this->assertFalse($validatorBank->fails());
    }

    public function test_service_toggle_payment_gateway_state(): void
    {
        // Mock UpdatePlatformSettingsAction
        $mockAction = $this->createMock(UpdatePlatformSettingsAction::class);
        $mockAction->expects($this->once())
            ->method('togglePaymentGateway')
            ->with('bkash', false)
            ->willReturn([
                'success' => true,
                'enabled' => false,
                'message' => 'bKash Tokenized payment gateway has been disabled successfully.',
            ]);

        $customService = new CentralPaymentGatewayService($mockAction);
        $result = $customService->toggle('bkash', false);

        $this->assertTrue($result['success']);
        $this->assertFalse($result['enabled']);
        $this->assertStringContainsString('disabled', $result['message']);
    }

    public function test_unavailable_gateways_are_rejected_by_availability_check(): void
    {
        // Disable bKash
        Config::set('bkash.enabled', false);
        Config::set('bkash.bkash_app_key', 'key');
        Config::set('bkash.bkash_app_secret', 'secret');
        Config::set('bkash.bkash_username', 'user');
        Config::set('bkash.bkash_password', 'pass');

        $this->assertFalse($this->service->isAvailable('bkash'));
        $this->assertNotContains('bkash', $this->service->getActiveGatewayKeys());

        // Disable UddoktaPay
        Config::set('uddoktapay.enabled', false);
        Config::set('uddoktapay.api_key', 'key');
        $this->assertFalse($this->service->isAvailable('uddoktapay'));
        $this->assertNotContains('uddoktapay', $this->service->getActiveGatewayKeys());

        // Re-enable and verify presence
        Config::set('uddoktapay.enabled', true);
        $this->assertTrue($this->service->isAvailable('uddoktapay'));
        $this->assertContains('uddoktapay', $this->service->getActiveGatewayKeys());
    }
}
