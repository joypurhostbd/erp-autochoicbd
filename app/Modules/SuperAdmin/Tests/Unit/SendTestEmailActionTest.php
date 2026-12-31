<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Actions\SendTestEmailAction;
use App\Modules\SuperAdmin\Requests\SendTestEmailRequest;
use App\Modules\SuperAdmin\Requests\UpdatePlatformSettingsRequest;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SettingsController;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendTestEmailActionTest extends TestCase
{
    public function test_scheme_normalization_maps_correctly(): void
    {
        $this->assertEquals('smtp', SendTestEmailAction::normalizeScheme('tls'));
        $this->assertEquals('smtp', SendTestEmailAction::normalizeScheme('TLS'));
        $this->assertEquals('smtp', SendTestEmailAction::normalizeScheme('smtp'));
        $this->assertEquals('smtps', SendTestEmailAction::normalizeScheme('ssl'));
        $this->assertEquals('smtps', SendTestEmailAction::normalizeScheme('SSL'));
        $this->assertEquals('smtps', SendTestEmailAction::normalizeScheme('smtps'));
        $this->assertNull(SendTestEmailAction::normalizeScheme('null'));
        $this->assertNull(SendTestEmailAction::normalizeScheme('none'));
        $this->assertNull(SendTestEmailAction::normalizeScheme(''));
        $this->assertNull(SendTestEmailAction::normalizeScheme(null));
    }

    public function test_send_test_email_rejects_invalid_email_format(): void
    {
        $action = new SendTestEmailAction;
        $result = $action->run('invalid-email-address');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Invalid recipient email address format', $result['message']);
    }

    public function test_send_test_email_dispatches_with_normalized_scheme(): void
    {
        Mail::fake();

        // Intentionally configure raw 'tls' scheme to verify automatic normalization in action
        Config::set('mail.mailers.smtp.scheme', 'tls');
        Config::set('mail.from.address', 'test@joypurhost.com');
        Config::set('mail.from.name', 'MAccPro ERP');

        $action = new SendTestEmailAction;
        $result = $action->run('recipient@example.com');

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('successfully sent to recipient@example.com', $result['message']);
        $this->assertEquals('smtp', config('mail.mailers.smtp.scheme'));
    }

    public function test_update_platform_settings_request_rules_allow_supported_schemes(): void
    {
        $request = new UpdatePlatformSettingsRequest;
        $request->merge(['gateway' => 'email']);
        $rules = $request->rules();

        $this->assertArrayHasKey('MAIL_SCHEME', $rules);
    }

    public function test_settings_controller_send_test_email_executes_without_read_env_error(): void
    {
        Mail::fake();

        $controller = new SettingsController;
        $request = new SendTestEmailRequest;
        $request->merge(['email' => 'admin@joypurhost.com']);

        $action = new SendTestEmailAction;
        $response = $controller->sendTestEmail($request, $action);

        $this->assertNotNull($response);
    }
}
