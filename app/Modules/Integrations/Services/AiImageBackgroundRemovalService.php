<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services;

use App\Modules\Integrations\Services\Drivers\CentralGatewayImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\CloudflareImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\NullImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\OpenAiImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\RembgHttpDriver;
use App\Modules\Integrations\Services\Drivers\ReplicateImageRemovalDriver;
use App\Ship\Contracts\ImageBackgroundRemovalInterface;
use App\Ship\Services\CentralPlatform\CentralPlatformManager;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;

class AiImageBackgroundRemovalService implements ImageBackgroundRemovalInterface
{
    protected ?ImageBackgroundRemovalInterface $driver = null;

    public function __construct(?ImageBackgroundRemovalInterface $driver = null)
    {
        $this->driver = $driver;
    }

    /**
     * Get or resolve the active driver.
     */
    public function getDriver(): ImageBackgroundRemovalInterface
    {
        if ($this->driver !== null) {
            return $this->driver;
        }

        $config = config('services.ai_image', []);
        $enabled = (bool) ($config['enabled'] ?? false);
        $driverType = (string) ($config['driver'] ?? 'rembg');

        if ($driverType === 'central') {
            return $this->driver = new CentralGatewayImageRemovalDriver(
                app(CentralPlatformClientInterface::class)
            );
        }

        // When explicitly disabled or configured as null driver, resolve NullImageRemovalDriver
        if (! $enabled || $driverType === 'null') {
            // Dedicated/standalone VPS tenant mode fallback: forward to Central AI Gateway only if configured with valid token outside test suite
            $isStandalone = (bool) (config('tenancy.standalone_mode') ?? env('TENANCY_STANDALONE_MODE', false));
            $hasCentralToken = ! empty(config('central.api_token')) || ! empty(env('CENTRAL_API_TOKEN'));
            if ($driverType !== 'null' && $isStandalone && $hasCentralToken && ! app()->runningUnitTests()) {
                $centralManager = app(CentralPlatformManager::class);
                if ($centralManager->getDefaultDriver() === 'http') {
                    return $this->driver = new CentralGatewayImageRemovalDriver($centralManager);
                }
            }

            return $this->driver = new NullImageRemovalDriver;
        }

        if ($driverType === 'replicate') {
            return $this->driver = new ReplicateImageRemovalDriver(
                apiToken: (string) ($config['replicate_api_token'] ?? ''),
                model: (string) ($config['replicate_model'] ?? 'lucataco/remove-bg'),
                timeout: (int) ($config['timeout'] ?? 25)
            );
        }

        if ($driverType === 'cloudflare') {
            return $this->driver = new CloudflareImageRemovalDriver(
                accountId: (string) ($config['cloudflare_account_id'] ?? ''),
                apiToken: (string) ($config['cloudflare_api_token'] ?? ''),
                model: (string) ($config['cloudflare_model'] ?? '@cf/briaai/birefnet'),
                timeout: (int) ($config['timeout'] ?? 20)
            );
        }

        if ($driverType === 'openai') {
            return $this->driver = new OpenAiImageRemovalDriver(
                apiKey: (string) ($config['openai_api_key'] ?? ''),
                model: (string) ($config['openai_model'] ?? 'gpt-image-2.5-sunburst'),
                prompt: (string) ($config['openai_prompt'] ?? 'Remove the background completely and isolate the subject on a pure transparent background.'),
                timeout: (int) ($config['timeout'] ?? 30)
            );
        }

        return $this->driver = new RembgHttpDriver(
            endpoint: (string) ($config['endpoint'] ?? 'http://127.0.0.1:7000/api/remove'),
            apiKey: (string) ($config['api_key'] ?? ''),
            apiMode: (string) ($config['api_mode'] ?? 'openai_compatible'),
            model: (string) ($config['model'] ?? 'rembg'),
            timeout: (int) ($config['timeout'] ?? 15)
        );
    }

    /**
     * Remove background from image binary using active driver.
     */
    public function removeBackground(string $imageBinaryRaw, string $format = 'png'): string
    {
        return $this->getDriver()->removeBackground($imageBinaryRaw, $format);
    }

    /**
     * Perform health check on the active driver.
     */
    public function healthCheck(): array
    {
        return $this->getDriver()->healthCheck();
    }
}
