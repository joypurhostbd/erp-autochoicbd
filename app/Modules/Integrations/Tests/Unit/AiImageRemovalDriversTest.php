<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Tests\Unit;

use App\Modules\Integrations\Services\AiImageBackgroundRemovalService;
use App\Modules\Integrations\Services\Drivers\CloudflareImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\NullImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\OpenAiImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\RembgHttpDriver;
use App\Modules\Integrations\Services\Drivers\ReplicateImageRemovalDriver;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SettingsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiImageRemovalDriversTest extends TestCase
{
    public function test_service_resolves_null_driver_when_disabled(): void
    {
        Config::set('services.ai_image.enabled', false);

        $service = new AiImageBackgroundRemovalService;
        $driver = $service->getDriver();

        $this->assertInstanceOf(NullImageRemovalDriver::class, $driver);
        $this->assertSame('raw_dummy_image', $service->removeBackground('raw_dummy_image'));
    }

    public function test_service_resolves_replicate_driver_when_configured(): void
    {
        Config::set('services.ai_image.enabled', true);
        Config::set('services.ai_image.driver', 'replicate');
        Config::set('services.ai_image.replicate_api_token', 'r8_test_token');
        Config::set('services.ai_image.replicate_model', 'lucataco/remove-bg');

        $service = new AiImageBackgroundRemovalService;
        $driver = $service->getDriver();

        $this->assertInstanceOf(ReplicateImageRemovalDriver::class, $driver);
    }

    public function test_service_resolves_cloudflare_driver_when_configured(): void
    {
        Config::set('services.ai_image.enabled', true);
        Config::set('services.ai_image.driver', 'cloudflare');
        Config::set('services.ai_image.cloudflare_account_id', 'cf_acc_123');
        Config::set('services.ai_image.cloudflare_api_token', 'cf_token_xyz');

        $service = new AiImageBackgroundRemovalService;
        $driver = $service->getDriver();

        $this->assertInstanceOf(CloudflareImageRemovalDriver::class, $driver);
    }

    public function test_replicate_driver_successfully_removes_background(): void
    {
        Http::fake([
            'https://api.replicate.com/v1/models/lucataco/remove-bg/predictions' => Http::response([
                'id' => 'pred_123',
                'status' => 'succeeded',
                'output' => 'https://replicate.delivery/pbxt/test_output.png',
            ], 200),
            'https://replicate.delivery/pbxt/test_output.png' => Http::response('processed_transparent_png', 200),
        ]);

        $driver = new ReplicateImageRemovalDriver(
            apiToken: 'r8_mock_token',
            model: 'lucataco/remove-bg',
            timeout: 10
        );

        $result = $driver->removeBackground('original_product_bytes', 'png');

        $this->assertSame('processed_transparent_png', $result);
    }

    public function test_replicate_driver_health_check_passes_with_valid_token(): void
    {
        Http::fake([
            'https://api.replicate.com/v1/account' => Http::response([
                'username' => 'joypurhost_admin',
                'github_url' => 'https://github.com/joypurhost',
            ], 200),
        ]);

        $driver = new ReplicateImageRemovalDriver(apiToken: 'r8_valid_token');
        $health = $driver->healthCheck();

        $this->assertTrue($health['status']);
        $this->assertStringContainsString('joypurhost_admin', $health['message']);
    }

    public function test_cloudflare_driver_successfully_removes_background(): void
    {
        Http::fake([
            'https://api.cloudflare.com/client/v4/accounts/my_acc/ai/run/@cf/briaai/birefnet' => Http::response(
                'cloudflare_transparent_png_bytes',
                200,
                ['Content-Type' => 'image/png']
            ),
        ]);

        $driver = new CloudflareImageRemovalDriver(
            accountId: 'my_acc',
            apiToken: 'cf_secret_token',
            model: '@cf/briaai/birefnet',
            timeout: 10
        );

        $result = $driver->removeBackground('raw_image_bytes');

        $this->assertSame('cloudflare_transparent_png_bytes', $result);
    }

    public function test_cloudflare_driver_health_check_verifies_token(): void
    {
        Http::fake([
            'https://api.cloudflare.com/client/v4/user/tokens/verify' => Http::response([
                'success' => true,
                'result' => [
                    'id' => 'token_id_123',
                    'status' => 'active',
                ],
            ], 200),
        ]);

        $driver = new CloudflareImageRemovalDriver(
            accountId: 'my_acc',
            apiToken: 'cf_secret_token'
        );

        $health = $driver->healthCheck();

        $this->assertTrue($health['status']);
        $this->assertStringContainsString('verified (active)', $health['message']);
    }

    public function test_settings_controller_test_ai_connection_supports_replicate(): void
    {
        Http::fake([
            'https://api.replicate.com/v1/account' => Http::response([
                'username' => 'sizar_babu',
            ], 200),
        ]);

        $controller = $this->app->make(SettingsController::class);
        $request = new Request([
            'driver' => 'replicate',
            'replicate_api_token' => 'r8_test_token',
            'replicate_model' => 'lucataco/remove-bg',
        ]);

        $response = $controller->testAiConnection($request);
        $data = $response->getData(true);

        $this->assertTrue($data['status']);
        $this->assertStringContainsString('sizar_babu', $data['message']);
    }

    public function test_settings_controller_test_ai_connection_supports_cloudflare(): void
    {
        Http::fake([
            'https://api.cloudflare.com/client/v4/user/tokens/verify' => Http::response([
                'success' => true,
                'result' => [
                    'status' => 'active',
                ],
            ], 200),
        ]);

        $controller = $this->app->make(SettingsController::class);
        $request = new Request([
            'driver' => 'cloudflare',
            'cloudflare_account_id' => 'acc_test',
            'cloudflare_api_token' => 'token_test',
            'cloudflare_model' => '@cf/briaai/birefnet',
        ]);

        $response = $controller->testAiConnection($request);
        $data = $response->getData(true);

        $this->assertTrue($data['status']);
        $this->assertStringContainsString('verified', $data['message']);
    }

    public function test_service_resolves_openai_driver_when_configured(): void
    {
        Config::set('services.ai_image.enabled', true);
        Config::set('services.ai_image.driver', 'openai');
        Config::set('services.ai_image.openai_api_key', 'sk-test-key-123');
        Config::set('services.ai_image.openai_model', 'gpt-image-2.5-sunburst');

        $service = new AiImageBackgroundRemovalService;
        $driver = $service->getDriver();

        $this->assertInstanceOf(OpenAiImageRemovalDriver::class, $driver);
    }

    public function test_openai_driver_successfully_removes_background(): void
    {
        $dummyOutputBase64 = base64_encode('openai_transparent_bytes');

        Http::fake([
            'https://api.openai.com/v1/images/edits' => Http::response([
                'data' => [
                    [
                        'b64_json' => $dummyOutputBase64,
                    ],
                ],
            ], 200),
        ]);

        $driver = new OpenAiImageRemovalDriver(
            apiKey: 'sk-test-key-123',
            model: 'gpt-image-2.5-sunburst',
            prompt: 'Remove background',
            timeout: 10
        );

        $result = $driver->removeBackground('raw_original_bytes', 'png');

        $this->assertSame('openai_transparent_bytes', $result);
    }

    public function test_openai_driver_health_check_passes_with_valid_key(): void
    {
        Http::fake([
            'https://api.openai.com/v1/models' => Http::response([
                'data' => [
                    ['id' => 'gpt-image-2.5-sunburst'],
                    ['id' => 'dall-e-2'],
                ],
            ], 200),
        ]);

        $driver = new OpenAiImageRemovalDriver(
            apiKey: 'sk-valid-openai-key',
            model: 'gpt-image-2.5-sunburst'
        );

        $health = $driver->healthCheck();

        $this->assertTrue($health['status']);
        $this->assertStringContainsString('gpt-image-2.5-sunburst', $health['message']);
        $this->assertSame(2, $health['details']['models_count']);
    }

    public function test_settings_controller_test_ai_connection_supports_openai(): void
    {
        Http::fake([
            'https://api.openai.com/v1/models' => Http::response([
                'data' => [
                    ['id' => 'gpt-image-2.5-sunburst'],
                ],
            ], 200),
        ]);

        $controller = $this->app->make(SettingsController::class);
        $request = new Request([
            'driver' => 'openai',
            'openai_api_key' => 'sk-test-key',
            'openai_model' => 'gpt-image-2.5-sunburst',
        ]);

        $response = $controller->testAiConnection($request);
        $data = $response->getData(true);

        $this->assertTrue($data['status']);
        $this->assertStringContainsString('OpenAI API is active', $data['message']);
    }

    public function test_rembg_driver_in_openai_compatible_mode_removes_background(): void
    {
        $dummyOutputBase64 = base64_encode('rembg_vps_openai_transparent_bytes');

        Http::fake([
            'http://127.0.0.1:7000/v1/images/edits' => Http::response([
                'data' => [
                    [
                        'b64_json' => $dummyOutputBase64,
                    ],
                ],
            ], 200, ['Content-Type' => 'application/json']),
        ]);

        $driver = new RembgHttpDriver(
            endpoint: 'http://127.0.0.1:7000/v1',
            apiKey: 'secret_vps_token',
            apiMode: 'openai_compatible',
            model: 'rembg',
            timeout: 10
        );

        $result = $driver->removeBackground('raw_original_bytes', 'png');

        $this->assertSame('rembg_vps_openai_transparent_bytes', $result);
    }

    public function test_rembg_driver_in_legacy_mode_removes_background(): void
    {
        Http::fake([
            'http://127.0.0.1:7000/api/remove' => Http::response('legacy_rembg_transparent_bytes', 200),
        ]);

        $driver = new RembgHttpDriver(
            endpoint: 'http://127.0.0.1:7000/api/remove',
            apiKey: 'secret_key',
            apiMode: 'legacy',
            timeout: 10
        );

        $result = $driver->removeBackground('raw_original_bytes', 'png');

        $this->assertSame('legacy_rembg_transparent_bytes', $result);
    }

    public function test_rembg_driver_openai_compatible_health_check_passes(): void
    {
        Http::fake([
            'http://127.0.0.1:7000/v1/models' => Http::response([
                'data' => [
                    ['id' => 'rembg'],
                    ['id' => 'u2net'],
                ],
            ], 200),
        ]);

        $driver = new RembgHttpDriver(
            endpoint: 'http://127.0.0.1:7000/v1',
            apiKey: 'secret_vps_token',
            apiMode: 'openai_compatible',
            model: 'rembg'
        );

        $health = $driver->healthCheck();

        $this->assertTrue($health['status']);
        $this->assertStringContainsString('OpenAI-compatible AI microservice is online', $health['message']);
        $this->assertStringContainsString('rembg', $health['message']);
    }

    public function test_settings_controller_test_ai_connection_supports_rembg_openai_compatible(): void
    {
        Http::fake([
            'http://127.0.0.1:7000/v1/models' => Http::response([
                'data' => [
                    ['id' => 'rembg'],
                ],
            ], 200),
        ]);

        $controller = $this->app->make(SettingsController::class);
        $request = new Request([
            'driver' => 'rembg',
            'endpoint' => 'http://127.0.0.1:7000/v1',
            'api_key' => 'secret_vps_token',
            'api_mode' => 'openai_compatible',
            'model' => 'rembg',
        ]);

        $response = $controller->testAiConnection($request);
        $data = $response->getData(true);

        $this->assertTrue($data['status']);
        $this->assertStringContainsString('OpenAI-compatible', $data['message']);
    }

    public function test_rembg_driver_discover_models_returns_model_list_and_recommendation(): void
    {
        Http::fake([
            'http://127.0.0.1:7000/v1/models' => Http::response([
                'data' => [
                    ['id' => 'u2net'],
                    ['id' => 'briaai/birefnet'],
                    ['id' => 'isnet-general-use'],
                ],
            ], 200),
        ]);

        $driver = new RembgHttpDriver(
            endpoint: 'http://127.0.0.1:7000/v1',
            apiKey: 'mock_token'
        );

        $result = $driver->discoverModels();

        $this->assertTrue($result['success']);
        $this->assertCount(3, $result['models']);
        $this->assertContains('briaai/birefnet', $result['models']);
        $this->assertSame('u2net', $result['recommended']); // matched u2net first in loop
    }

    public function test_settings_controller_fetch_remote_models_endpoint_success(): void
    {
        Http::fake([
            'https://omni.joypurhost.dev/v1/models' => Http::response([
                'data' => [
                    ['id' => 'birefnet'],
                    ['id' => 'rembg'],
                ],
            ], 200),
        ]);

        $controller = $this->app->make(SettingsController::class);
        $request = new Request([
            'endpoint' => 'https://omni.joypurhost.dev/v1',
            'api_key' => 'test_token',
        ]);

        $response = $controller->fetchRemoteModels($request);
        $data = $response->getData(true);

        $this->assertTrue($data['success']);
        $this->assertCount(2, $data['models']);
        $this->assertSame('birefnet', $data['recommended']);
    }
}
