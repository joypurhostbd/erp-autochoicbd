<?php

namespace App\Modules\Accounting\Services;

use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\Crypt;

class AccountingSyncConfigHelper
{
    public static function getProviderConfig(string $provider): array
    {
        $base = config("accounting-sync.{$provider}", []);
        $prefix = "accounting_sync_{$provider}_";

        $clientId = Setting::getValue($prefix.'client_id') ?: ($base['client_id'] ?? '');
        $clientSecret = self::getDecryptedSecret($prefix.'client_secret', $base['client_secret'] ?? '');

        $config = array_merge($base, [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
        ]);

        if ($provider === 'quickbooks') {
            $config['environment'] = Setting::getValue($prefix.'environment') ?: ($base['environment'] ?? 'production');
            $isSandbox = $config['environment'] === 'sandbox';
            $config['token_url'] = $isSandbox
                ? 'https://sandbox-oauth.platform.intuit.com/oauth2/v1/tokens/bearer'
                : 'https://oauth.platform.intuit.com/oauth2/v1/tokens/bearer';
        }

        return $config;
    }

    private static function getDecryptedSecret(string $key, string $envFallback): string
    {
        $stored = Setting::where('key', $key)->first();
        if ($stored && $stored->value) {
            try {
                return Crypt::decryptString($stored->value);
            } catch (\Throwable $e) {
                return '';
            }
        }

        return $envFallback;
    }

    public static function isConfigured(string $provider): bool
    {
        return ! empty(self::getProviderConfig($provider)['client_id']);
    }
}
