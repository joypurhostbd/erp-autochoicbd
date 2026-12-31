<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services;

use App\Modules\SuperAdmin\Actions\UpdatePlatformSettingsAction;

class CentralPaymentGatewayService
{
    public function __construct(
        protected UpdatePlatformSettingsAction $settingsAction
    ) {}

    /**
     * Get all supported central payment gateways and their comprehensive statuses.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAllGateways(): array
    {
        return [
            'bkash' => [
                'key' => 'bkash',
                'name' => 'bKash Tokenized Payment',
                'description' => 'Direct merchant API integration for automated bKash checkouts.',
                'type' => 'online',
                'is_configured' => $this->isConfigured('bkash'),
                'is_enabled' => $this->isEnabled('bkash'),
                'is_available' => $this->isAvailable('bkash'),
                'icon' => 'fa-mobile-screen-button',
                'brand_color' => 'pink',
                'env_enabled' => 'BKASH_ENABLED',
            ],
            'piprapay' => [
                'key' => 'piprapay',
                'name' => 'PipraPay Gateway',
                'description' => 'Multi-channel Bangladeshi gateway (bKash, Nagad, Rocket, Upay, Cards).',
                'type' => 'online',
                'is_configured' => $this->isConfigured('piprapay'),
                'is_enabled' => $this->isEnabled('piprapay'),
                'is_available' => $this->isAvailable('piprapay'),
                'icon' => 'fa-wallet',
                'brand_color' => 'purple',
                'env_enabled' => 'PIPRAPAY_ENABLED',
            ],
            'uddoktapay' => [
                'key' => 'uddoktapay',
                'name' => 'UddoktaPay Gateway',
                'description' => 'Popular Bangladeshi automated payment aggregator with instant settlement.',
                'type' => 'online',
                'is_configured' => $this->isConfigured('uddoktapay'),
                'is_enabled' => $this->isEnabled('uddoktapay'),
                'is_available' => $this->isAvailable('uddoktapay'),
                'icon' => 'fa-money-check-dollar',
                'brand_color' => 'blue',
                'env_enabled' => 'UDDOKTAPAY_ENABLED',
            ],
            'bank_transfer' => [
                'key' => 'bank_transfer',
                'name' => 'Bank Transfer / Manual Payment',
                'description' => 'Manual direct bank deposit, wire transfer, or offline payment slips.',
                'type' => 'offline',
                'is_configured' => $this->isConfigured('bank_transfer'),
                'is_enabled' => $this->isEnabled('bank_transfer'),
                'is_available' => $this->isAvailable('bank_transfer'),
                'icon' => 'fa-building-columns',
                'brand_color' => 'amber',
                'env_enabled' => 'BANK_TRANSFER_ENABLED',
            ],
        ];
    }

    /**
     * Determine whether required API credentials exist for a gateway.
     */
    public function isConfigured(string $gateway): bool
    {
        return match ($gateway) {
            'bkash' => ! empty(config('bkash.bkash_app_key')) &&
                       ! empty(config('bkash.bkash_app_secret')) &&
                       ! empty(config('bkash.bkash_username')) &&
                       ! empty(config('bkash.bkash_password')),

            'piprapay' => ! empty(config('piprapay.api_key')) &&
                          ! empty(config('piprapay.api_secret')),

            'uddoktapay' => ! empty(config('uddoktapay.api_key')),

            'bank_transfer' => true,

            default => false,
        };
    }

    /**
     * Check whether a gateway is enabled.
     */
    public function isEnabled(string $gateway): bool
    {
        return match ($gateway) {
            'bkash' => filter_var(config('bkash.enabled', true), FILTER_VALIDATE_BOOLEAN),
            'piprapay' => filter_var(config('piprapay.enabled', true), FILTER_VALIDATE_BOOLEAN),
            'uddoktapay' => filter_var(config('uddoktapay.enabled', true), FILTER_VALIDATE_BOOLEAN),
            'bank_transfer' => filter_var(config('superadmin.bank_transfer_enabled', true), FILTER_VALIDATE_BOOLEAN),
            default => false,
        };
    }

    /**
     * Determine whether a gateway is available for user checkouts.
     * Online gateways require both configuration credentials AND enabled status.
     * Offline manual transfer requires only enabled status.
     */
    public function isAvailable(string $gateway): bool
    {
        if ($gateway === 'bank_transfer') {
            return $this->isEnabled('bank_transfer');
        }

        return $this->isConfigured($gateway) && $this->isEnabled($gateway);
    }

    /**
     * Get all active and available gateways for checkout pages.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getActiveGateways(): array
    {
        return array_filter($this->getAllGateways(), fn (array $gateway) => (bool) $gateway['is_available']);
    }

    /**
     * Get active gateway keys.
     *
     * @return list<string>
     */
    public function getActiveGatewayKeys(): array
    {
        return array_keys($this->getActiveGateways());
    }

    /**
     * Get configured bank transfer account details.
     *
     * @return array<string, string>
     */
    public function getBankTransferDetails(): array
    {
        return [
            'bank_name' => (string) config('superadmin.bank_transfer_bank_name', ''),
            'account_name' => (string) config('superadmin.bank_transfer_account_name', ''),
            'account_no' => (string) config('superadmin.bank_transfer_account_no', ''),
            'branch' => (string) config('superadmin.bank_transfer_branch', ''),
            'instructions' => (string) config('superadmin.bank_transfer_instructions', ''),
        ];
    }

    /**
     * Toggle gateway enabled status.
     *
     * @return array{success: bool, enabled: bool, message: string}
     */
    public function toggle(string $gateway, ?bool $targetState = null): array
    {
        return $this->settingsAction->togglePaymentGateway($gateway, $targetState);
    }
}
