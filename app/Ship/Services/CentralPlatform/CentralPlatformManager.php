<?php

declare(strict_types=1);

namespace App\Ship\Services\CentralPlatform;

use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use App\Ship\Services\CentralPlatform\Drivers\HttpCentralPlatformDriver;
use App\Ship\Services\CentralPlatform\Drivers\LocalCentralPlatformDriver;
use InvalidArgumentException;

class CentralPlatformManager implements CentralPlatformClientInterface
{
    /**
     * Instantiated driver instances.
     *
     * @var array<string, CentralPlatformClientInterface>
     */
    protected array $drivers = [];

    /**
     * Resolve the active central platform driver.
     */
    public function driver(?string $name = null): CentralPlatformClientInterface
    {
        $name = $name ?: $this->getDefaultDriver();

        return $this->drivers[$name] ??= $this->resolve($name);
    }

    /**
     * Determine the default driver name.
     */
    public function getDefaultDriver(): string
    {
        $configDriver = (string) config('central.driver', 'auto');

        if ($configDriver === 'local' || $configDriver === 'http') {
            return $configDriver;
        }

        if (app()->runningUnitTests()) {
            return 'local';
        }

        // Standalone dedicated VPS mode: requires HTTP gateway driver
        $isStandalone = (bool) (config('tenancy.standalone_mode') ?? env('TENANCY_STANDALONE_MODE', false));
        if ($isStandalone) {
            return 'http';
        }

        // Dedicated API token configured -> HTTP driver
        $hasApiToken = ! empty(config('central.api_token')) || ! empty(env('CENTRAL_API_TOKEN'));
        if ($hasApiToken) {
            return 'http';
        }

        $centralApiUrl = config('central.api_url');
        $hasCentralApiUrl = ! empty($centralApiUrl) && is_string($centralApiUrl) && filter_var($centralApiUrl, FILTER_VALIDATE_URL) !== false;
        if ($hasCentralApiUrl && ($isStandalone || $hasApiToken)) {
            $appHost = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
            $centralHost = (string) parse_url($centralApiUrl, PHP_URL_HOST);
            if (! empty($centralHost) && strtolower($centralHost) !== strtolower($appHost)) {
                return 'http';
            }
        }

        // Otherwise (multi-tenant cluster, same server, local vhost), use internal Local driver
        return 'local';
    }

    /**
     * Resolve driver instance.
     */
    protected function resolve(string $name): CentralPlatformClientInterface
    {
        return match ($name) {
            'local' => new LocalCentralPlatformDriver,
            'http' => new HttpCentralPlatformDriver,
            default => throw new InvalidArgumentException("Unsupported central platform driver [{$name}]."),
        };
    }

    public function getImageWalletDetails(?string $tenantId = null, int $perPage = 15): array
    {
        return $this->driver()->getImageWalletDetails($tenantId, $perPage);
    }

    public function rechargeImageWallet(int $packageId, string $paymentMethod = 'bkash', ?string $tenantId = null): array
    {
        return $this->driver()->rechargeImageWallet($packageId, $paymentMethod, $tenantId);
    }

    public function deductImageCredit(int $credits = 1, ?string $description = null, ?string $referenceId = null, ?string $tenantId = null): bool
    {
        return $this->driver()->deductImageCredit($credits, $description, $referenceId, $tenantId);
    }

    public function removeImageBackground(string $imageBinaryRaw, string $format = 'png', ?string $tenantId = null): array
    {
        return $this->driver()->removeImageBackground($imageBinaryRaw, $format, $tenantId);
    }

    public function getSmsWalletDetails(?string $tenantId = null, int $perPage = 15): array
    {
        return $this->driver()->getSmsWalletDetails($tenantId, $perPage);
    }

    public function rechargeSmsWallet(?int $packageId = null, ?float $customAmount = null, ?string $paymentMethod = null, ?string $tenantId = null): array
    {
        return $this->driver()->rechargeSmsWallet($packageId, $customAmount, $paymentMethod, $tenantId);
    }

    public function sendSms(array $numbers, string $message, ?string $tenantId = null): array
    {
        return $this->driver()->sendSms($numbers, $message, $tenantId);
    }

    public function getSubscriptionDetails(?string $tenantId = null): array
    {
        return $this->driver()->getSubscriptionDetails($tenantId);
    }

    public function changePlan(string $planSlug, string $billingPeriod = 'monthly', ?string $tenantId = null): array
    {
        return $this->driver()->changePlan($planSlug, $billingPeriod, $tenantId);
    }

    public function getInvoicePaymentUrl(int $invoiceId, ?string $tenantId = null): string
    {
        return $this->driver()->getInvoicePaymentUrl($invoiceId, $tenantId);
    }

    public function getInvoice(int $invoiceId, ?string $tenantId = null): ?array
    {
        return $this->driver()->getInvoice($invoiceId, $tenantId);
    }

    public function purchaseResourceAddon(string $addonType, int $quantity, ?string $tenantId = null): array
    {
        return $this->driver()->purchaseResourceAddon($addonType, $quantity, $tenantId);
    }

    public function submitSupportRequest(array $payload, ?string $tenantId = null): array
    {
        return $this->driver()->submitSupportRequest($payload, $tenantId);
    }

    public function syncHeartbeat(array $metrics, ?string $tenantId = null): array
    {
        return $this->driver()->syncHeartbeat($metrics, $tenantId);
    }

    public function verifySuperAdminAccess(int $superAdminId, string $tenantId): array
    {
        return $this->driver()->verifySuperAdminAccess($superAdminId, $tenantId);
    }

    public function verifyPartnerSupportAccess(string $sessionId, int $partnerId, string $tenantId): array
    {
        return $this->driver()->verifyPartnerSupportAccess($sessionId, $partnerId, $tenantId);
    }
}
