<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class UpdatePlatformSettingsAction extends Action
{
    /**
     * Get path to root .env file.
     */
    protected function getEnvPath(): string
    {
        return base_path('.env');
    }

    /**
     * Read .env file into key-value map.
     */
    public function readEnv(): array
    {
        $envPath = $this->getEnvPath();
        if (! file_exists($envPath)) {
            return [];
        }

        $content = file_get_contents($envPath);
        $lines = explode("\n", (string) $content);
        $env = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || str_starts_with($line, '#')) {
                continue;
            }

            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value, " \t\n\r\0\x0B\"");
                $env[$key] = $value;
            }
        }

        return $env;
    }

    /**
     * Execute settings update in .env and refresh config cache.
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, message: string}
     */
    public function run(string $gateway, array $data): array
    {
        $updates = [];

        switch ($gateway) {
            case 'general':
                $updates = [
                    'APP_NAME' => $data['APP_NAME'] ?? config('app.name', 'MAccPro ERP'),
                    'APP_ENV' => $data['APP_ENV'] ?? config('app.env', 'production'),
                    'APP_DEBUG' => $data['APP_DEBUG'] ?? 'false',
                    'APP_URL' => rtrim((string) ($data['APP_URL'] ?? config('app.url', 'http://127.0.0.1:8000')), '/'),
                    'APP_TIMEZONE' => $data['APP_TIMEZONE'] ?? config('app.timezone', 'UTC'),
                    'APP_LOCALE' => $data['APP_LOCALE'] ?? config('app.locale', 'en'),
                    'TENANT_REGISTRATION_ENABLED' => $data['TENANT_REGISTRATION_ENABLED'] ?? 'true',
                    'DEFAULT_CURRENCY' => $data['DEFAULT_CURRENCY'] ?? 'BDT',
                    'CURRENCY_SYMBOL' => $data['CURRENCY_SYMBOL'] ?? '৳',
                ];
                break;

            case 'bkash':
                $updates = [
                    'BKASH_ENABLED' => $data['BKASH_ENABLED'] ?? ($this->readEnv()['BKASH_ENABLED'] ?? 'true'),
                    'BKASH_SANDBOX' => $data['BKASH_SANDBOX'] ?? 'true',
                    'BKASH_APP_KEY' => $data['BKASH_APP_KEY'] ?? '',
                    'BKASH_APP_SECRET' => $data['BKASH_APP_SECRET'] ?? '',
                    'BKASH_USERNAME' => $data['BKASH_USERNAME'] ?? '',
                    'BKASH_PASSWORD' => $data['BKASH_PASSWORD'] ?? '',
                    'BKASH_CALLBACK_URL' => $data['BKASH_CALLBACK_URL'] ?? '',
                ];
                break;

            case 'piprapay':
                $updates = [
                    'PIPRAPAY_ENABLED' => $data['PIPRAPAY_ENABLED'] ?? ($this->readEnv()['PIPRAPAY_ENABLED'] ?? 'true'),
                    'PIPRAPAY_SANDBOX' => $data['PIPRAPAY_SANDBOX'] ?? 'true',
                    'PIPRAPAY_API_KEY' => $data['PIPRAPAY_API_KEY'] ?? '',
                    'PIPRAPAY_API_SECRET' => $data['PIPRAPAY_API_SECRET'] ?? '',
                    'PIPRAPAY_BASE_URL' => $data['PIPRAPAY_BASE_URL'] ?? '',
                    'PIPRAPAY_SANDBOX_URL' => $data['PIPRAPAY_SANDBOX_URL'] ?? '',
                    'PIPRAPAY_CALLBACK_URL' => $data['PIPRAPAY_CALLBACK_URL'] ?? '',
                    'PIPRAPAY_WEBHOOK_URL' => $data['PIPRAPAY_WEBHOOK_URL'] ?? '',
                    'PIPRAPAY_TIMEOUT' => (string) ($data['PIPRAPAY_TIMEOUT'] ?? '30'),
                ];
                break;

            case 'uddoktapay':
                $updates = [
                    'UDDOKTAPAY_ENABLED' => $data['UDDOKTAPAY_ENABLED'] ?? ($this->readEnv()['UDDOKTAPAY_ENABLED'] ?? 'true'),
                    'UDDOKTAPAY_SANDBOX' => $data['UDDOKTAPAY_SANDBOX'] ?? 'true',
                    'UDDOKTAPAY_API_KEY' => $data['UDDOKTAPAY_API_KEY'] ?? '',
                    'UDDOKTAPAY_BASE_URL' => $data['UDDOKTAPAY_BASE_URL'] ?? '',
                    'UDDOKTAPAY_PRODUCTION_URL' => $data['UDDOKTAPAY_PRODUCTION_URL'] ?? '',
                    'UDDOKTAPAY_CALLBACK_URL' => $data['UDDOKTAPAY_CALLBACK_URL'] ?? '',
                    'UDDOKTAPAY_WEBHOOK_URL' => $data['UDDOKTAPAY_WEBHOOK_URL'] ?? '',
                    'UDDOKTAPAY_TIMEOUT' => (string) ($data['UDDOKTAPAY_TIMEOUT'] ?? '30'),
                ];
                break;

            case 'bank_transfer':
                $updates = [
                    'BANK_TRANSFER_ENABLED' => $data['BANK_TRANSFER_ENABLED'] ?? ($this->readEnv()['BANK_TRANSFER_ENABLED'] ?? 'true'),
                    'BANK_TRANSFER_BANK_NAME' => $data['BANK_TRANSFER_BANK_NAME'] ?? '',
                    'BANK_TRANSFER_ACCOUNT_NAME' => $data['BANK_TRANSFER_ACCOUNT_NAME'] ?? '',
                    'BANK_TRANSFER_ACCOUNT_NO' => $data['BANK_TRANSFER_ACCOUNT_NO'] ?? '',
                    'BANK_TRANSFER_BRANCH' => $data['BANK_TRANSFER_BRANCH'] ?? '',
                    'BANK_TRANSFER_INSTRUCTIONS' => $data['BANK_TRANSFER_INSTRUCTIONS'] ?? '',
                ];
                break;

            case 'email':
                $updates = [
                    'MAIL_MAILER' => $data['MAIL_MAILER'] ?? 'smtp',
                    'MAIL_HOST' => $data['MAIL_HOST'] ?? '',
                    'MAIL_PORT' => (string) ($data['MAIL_PORT'] ?? '587'),
                    'MAIL_USERNAME' => $data['MAIL_USERNAME'] ?? '',
                    'MAIL_PASSWORD' => $data['MAIL_PASSWORD'] ?? '',
                    'MAIL_SCHEME' => $data['MAIL_SCHEME'] ?? 'tls',
                    'MAIL_FROM_ADDRESS' => $data['MAIL_FROM_ADDRESS'] ?? '',
                    'MAIL_FROM_NAME' => $data['MAIL_FROM_NAME'] ?? config('app.name', 'MAccPro ERP'),
                ];
                break;

            case 'sms':
                $provider = $data['SMS_PROVIDER'] ?? 'twilio';
                $updates = [
                    'SMS_ENABLED' => $data['SMS_ENABLED'] ?? 'false',
                    'SMS_PROVIDER' => $provider,
                    'TWILIO_ACCOUNT_SID' => $data['TWILIO_ACCOUNT_SID'] ?? '',
                    'TWILIO_AUTH_TOKEN' => $data['TWILIO_AUTH_TOKEN'] ?? '',
                    'TWILIO_FROM_NUMBER' => $data['TWILIO_FROM_NUMBER'] ?? '',
                    'SMS_JOYPUR_API_KEY' => $data['SMS_JOYPUR_API_KEY'] ?? '',
                    'SMS_JOYPUR_SENDER_ID' => $data['SMS_JOYPUR_SENDER_ID'] ?? '',
                    'SMS_JOYPUR_API_URL' => $data['SMS_JOYPUR_API_URL'] ?? 'http://sms.joypurhost.com/api/smsapi',
                ];
                break;

            case 'ai_image':
                $updates = [
                    'AI_REMBG_ENABLED' => $data['AI_REMBG_ENABLED'] ?? 'false',
                    'AI_REMBG_DRIVER' => $data['AI_REMBG_DRIVER'] ?? 'rembg',
                    'AI_REMBG_ENDPOINT' => $data['AI_REMBG_ENDPOINT'] ?? 'http://127.0.0.1:7000/api/remove',
                    'AI_REMBG_API_KEY' => $data['AI_REMBG_API_KEY'] ?? '',
                    'AI_REMBG_API_MODE' => $data['AI_REMBG_API_MODE'] ?? 'openai_compatible',
                    'AI_REMBG_MODEL' => $data['AI_REMBG_MODEL'] ?? 'rembg',
                    'AI_REMBG_TIMEOUT' => (string) ($data['AI_REMBG_TIMEOUT'] ?? '15'),
                    'REPLICATE_API_TOKEN' => $data['REPLICATE_API_TOKEN'] ?? '',
                    'REPLICATE_REMBG_MODEL' => $data['REPLICATE_REMBG_MODEL'] ?? 'lucataco/remove-bg',
                    'CLOUDFLARE_ACCOUNT_ID' => $data['CLOUDFLARE_ACCOUNT_ID'] ?? '',
                    'CLOUDFLARE_AI_TOKEN' => $data['CLOUDFLARE_AI_TOKEN'] ?? '',
                    'CLOUDFLARE_AI_MODEL' => $data['CLOUDFLARE_AI_MODEL'] ?? '@cf/briaai/birefnet',
                    'OPENAI_API_KEY' => $data['OPENAI_API_KEY'] ?? '',
                    'OPENAI_REMBG_MODEL' => $data['OPENAI_REMBG_MODEL'] ?? 'gpt-image-2.5-sunburst',
                    'OPENAI_REMBG_PROMPT' => $data['OPENAI_REMBG_PROMPT'] ?? 'Remove the background completely and isolate the subject on a pure transparent background.',
                ];
                break;
        }

        if (empty($updates)) {
            return ['success' => false, 'message' => 'No valid configuration options provided.'];
        }

        $saved = $this->writeToEnv($updates);
        if (! $saved) {
            return ['success' => false, 'message' => 'Failed to write to .env file. Please check server permissions.'];
        }

        try {
            Artisan::call('config:clear');
        } catch (\Throwable $e) {
            Log::warning('Config cache clear warning: '.$e->getMessage());
        }

        $readableName = match ($gateway) {
            'general' => 'General Platform',
            'bkash' => 'bKash Gateway',
            'piprapay' => 'PipraPay Gateway',
            'uddoktapay' => 'UddoktaPay Gateway',
            'bank_transfer' => 'Bank Transfer / Manual',
            'email' => 'Mail / SMTP',
            'sms' => 'SMS Provider',
            'ai_image' => 'AI Image Optimizer',
            default => ucfirst($gateway),
        };

        return [
            'success' => true,
            'message' => "{$readableName} settings updated successfully and config cache refreshed.",
        ];
    }

    /**
     * Toggle or set the active state of a payment gateway in .env.
     *
     * @param  bool|null  $targetState  If null, toggles the current state
     * @return array{success: bool, enabled: bool, message: string}
     */
    public function togglePaymentGateway(string $gateway, ?bool $targetState = null): array
    {
        $envKey = match ($gateway) {
            'bkash' => 'BKASH_ENABLED',
            'piprapay' => 'PIPRAPAY_ENABLED',
            'uddoktapay' => 'UDDOKTAPAY_ENABLED',
            'bank_transfer' => 'BANK_TRANSFER_ENABLED',
            default => null,
        };

        if ($envKey === null) {
            return [
                'success' => false,
                'enabled' => false,
                'message' => "Unsupported payment gateway: {$gateway}",
            ];
        }

        $env = $this->readEnv();
        $currentEnabled = filter_var($env[$envKey] ?? config(match ($gateway) {
            'bkash' => 'bkash.enabled',
            'piprapay' => 'piprapay.enabled',
            'uddoktapay' => 'uddoktapay.enabled',
            'bank_transfer' => 'superadmin.bank_transfer_enabled',
        }, true), FILTER_VALIDATE_BOOLEAN);

        $newEnabled = $targetState !== null ? $targetState : ! $currentEnabled;
        $updates = [$envKey => $newEnabled ? 'true' : 'false'];

        $saved = $this->writeToEnv($updates);
        if (! $saved) {
            return [
                'success' => false,
                'enabled' => $currentEnabled,
                'message' => 'Failed to update .env file. Please check file permissions.',
            ];
        }

        try {
            Artisan::call('config:clear');
        } catch (\Throwable $e) {
            Log::warning('Config cache clear warning: '.$e->getMessage());
        }

        $name = match ($gateway) {
            'bkash' => 'bKash Tokenized',
            'piprapay' => 'PipraPay',
            'uddoktapay' => 'UddoktaPay',
            'bank_transfer' => 'Bank Transfer',
            default => ucfirst($gateway),
        };

        $statusLabel = $newEnabled ? 'enabled' : 'disabled';

        return [
            'success' => true,
            'enabled' => $newEnabled,
            'message' => "{$name} payment gateway has been {$statusLabel} successfully.",
        ];
    }

    /**
     * Escape .env value safely.
     */
    protected function escapeEnvValue(mixed $value): string
    {
        $val = (string) $value;
        $val = str_replace(["\r", "\n"], '', $val);

        if (preg_match('/[\s"\'#=]/', $val) || $val === '') {
            return '"'.str_replace('"', '\"', $val).'"';
        }

        return $val;
    }

    /**
     * Write updates into .env file.
     */
    protected function writeToEnv(array $updates): bool
    {
        $envPath = $this->getEnvPath();
        if (! file_exists($envPath)) {
            return false;
        }

        $envContent = (string) file_get_contents($envPath);
        $lines = explode("\n", $envContent);

        foreach ($updates as $key => $value) {
            $found = false;
            foreach ($lines as $i => $line) {
                $trimmed = trim($line);
                if (empty($trimmed) || str_starts_with($trimmed, '#')) {
                    continue;
                }

                if (str_starts_with($trimmed, $key.'=')) {
                    $escaped = $this->escapeEnvValue($value);
                    $lines[$i] = "{$key}={$escaped}";
                    $found = true;
                    break;
                }
            }

            if (! $found) {
                $escaped = $this->escapeEnvValue($value);
                $lines[] = "{$key}={$escaped}";
            }
        }

        $newContent = implode("\n", $lines);
        if (str_ends_with($envContent, "\n") && ! str_ends_with($newContent, "\n")) {
            $newContent .= "\n";
        }

        return file_put_contents($envPath, $newContent) !== false;
    }
}
