<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services;

use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Send WhatsApp message to one or more numbers using configured provider.
     *
     * @param  string|array<int, string>  $numbers  Recipient number(s), e.g. "8801712345678" or ["880...", "880..."]
     * @param  string  $message  Message body
     * @return array{success: bool, sent: int, failed: int, message?: string}
     */
    public function send($numbers, string $message): array
    {
        $numbers = is_array($numbers) ? $numbers : [$numbers];
        $numbers = array_values(array_filter(array_map(function ($n) {
            return preg_replace('/\D/', '', (string) $n);
        }, $numbers)));

        if (empty($numbers)) {
            return ['success' => false, 'sent' => 0, 'failed' => 0, 'message' => 'No valid phone numbers provided.'];
        }

        if (! $this->isEnabled()) {
            Log::info('WhatsApp send skipped because WhatsApp notifications are disabled.', [
                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
            ]);

            return ['success' => false, 'sent' => 0, 'failed' => count($numbers), 'message' => 'WhatsApp notifications are disabled.'];
        }

        $provider = $this->getProvider();

        return match ($provider) {
            'joypur', 'generic' => $this->sendViaJoypur($numbers, $message),
            'ultramsg' => $this->sendViaUltraMsg($numbers, $message),
            'twilio' => $this->sendViaTwilio($numbers, $message),
            default => ['success' => false, 'sent' => 0, 'failed' => count($numbers), 'message' => "Unknown WhatsApp provider: {$provider}"],
        };
    }

    public function isEnabled(): bool
    {
        if (class_exists(Setting::class) && function_exists('tenant') && tenant('id')) {
            $val = Setting::getValue('whatsapp_enabled', null);
            if ($val !== null) {
                return (bool) $val;
            }
        }

        return (bool) config('services.whatsapp.enabled', false);
    }

    public function getProvider(): string
    {
        if (class_exists(Setting::class) && function_exists('tenant') && tenant('id')) {
            $provider = Setting::getValue('whatsapp_provider', null);
            if (! empty($provider)) {
                return (string) $provider;
            }
        }

        return (string) config('services.whatsapp.provider', 'joypur');
    }

    /**
     * Joypur Host / Generic WhatsApp HTTP API.
     * Supports: POST/GET with api_key, instance_id/sender_id, number, message.
     */
    protected function sendViaJoypur(array $numbers, string $message): array
    {
        $apiUrl = rtrim((string) $this->getSettingOrConfig('whatsapp_api_url', 'services.whatsapp.joypur.api_url', 'http://sms.joypurhost.com/api/whatsapp'), '?&');
        $apiKey = (string) $this->getSettingOrConfig('whatsapp_api_key', 'services.whatsapp.joypur.api_key');
        $instanceId = (string) $this->getSettingOrConfig('whatsapp_instance_id', 'services.whatsapp.joypur.instance_id');

        if (empty($apiKey) && empty($apiUrl)) {
            return ['success' => false, 'sent' => 0, 'failed' => count($numbers), 'message' => 'WhatsApp API is not configured.'];
        }

        $sent = 0;
        $failed = 0;

        foreach ($numbers as $number) {
            $formattedNumber = $this->formatNumber($number);

            try {
                $response = Http::timeout(15)->post($apiUrl, [
                    'api_key' => $apiKey,
                    'instance_id' => $instanceId ?: null,
                    'number' => $formattedNumber,
                    'receiver' => $formattedNumber,
                    'to' => $formattedNumber,
                    'message' => $message,
                    'body' => $message,
                    'type' => 'text',
                ]);

                if ($response->successful()) {
                    $sent++;
                } else {
                    $failed++;
                    Log::warning('Joypur WhatsApp API call failed', [
                        'number' => $formattedNumber,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('Joypur WhatsApp exception', [
                    'number' => $formattedNumber,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => $failed === 0,
            'sent' => $sent,
            'failed' => $failed,
            'message' => "WhatsApp: {$sent} sent, {$failed} failed.",
        ];
    }

    /**
     * UltraMsg WhatsApp API: https://api.ultramsg.com/{instance_id}/messages/chat
     */
    protected function sendViaUltraMsg(array $numbers, string $message): array
    {
        $instanceId = (string) $this->getSettingOrConfig('whatsapp_ultramsg_instance_id', 'services.whatsapp.ultramsg.instance_id');
        $token = (string) $this->getSettingOrConfig('whatsapp_ultramsg_token', 'services.whatsapp.ultramsg.token');

        if (empty($instanceId) || empty($token)) {
            return ['success' => false, 'sent' => 0, 'failed' => count($numbers), 'message' => 'UltraMsg WhatsApp is not configured.'];
        }

        $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";
        $sent = 0;
        $failed = 0;

        foreach ($numbers as $number) {
            $formattedNumber = $this->formatNumber($number);

            try {
                $response = Http::timeout(15)->asForm()->post($url, [
                    'token' => $token,
                    'to' => $formattedNumber,
                    'body' => $message,
                ]);

                if ($response->successful()) {
                    $sent++;
                } else {
                    $failed++;
                    Log::warning('UltraMsg WhatsApp failed', [
                        'number' => $formattedNumber,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('UltraMsg WhatsApp exception', [
                    'number' => $formattedNumber,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => $failed === 0,
            'sent' => $sent,
            'failed' => $failed,
            'message' => "UltraMsg WhatsApp: {$sent} sent, {$failed} failed.",
        ];
    }

    /**
     * Twilio WhatsApp: uses twilio API with `whatsapp:+...` prefix
     */
    protected function sendViaTwilio(array $numbers, string $message): array
    {
        $sid = (string) $this->getSettingOrConfig('twilio_account_sid', 'services.sms.twilio.account_sid');
        $token = $this->getTwilioAuthToken();
        $from = (string) $this->getSettingOrConfig('whatsapp_twilio_from', 'services.whatsapp.twilio.from_number');

        if (empty($from)) {
            $smsFrom = (string) $this->getSettingOrConfig('twilio_from_number', 'services.sms.twilio.from_number');
            $from = $smsFrom ? ('whatsapp:'.(str_starts_with($smsFrom, '+') ? $smsFrom : ('+'.$smsFrom))) : '';
        } elseif (! str_starts_with($from, 'whatsapp:')) {
            $from = 'whatsapp:'.(str_starts_with($from, '+') ? $from : ('+'.$from));
        }

        if (empty($sid) || empty($token) || empty($from)) {
            return ['success' => false, 'sent' => 0, 'failed' => count($numbers), 'message' => 'Twilio WhatsApp is not configured.'];
        }

        $sent = 0;
        $failed = 0;

        foreach ($numbers as $number) {
            $to = 'whatsapp:+'.ltrim($this->formatNumber($number), '+');

            try {
                $response = Http::withBasicAuth($sid, $token)
                    ->asForm()
                    ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                        'From' => $from,
                        'To' => $to,
                        'Body' => $message,
                    ]);

                if ($response->successful()) {
                    $sent++;
                } else {
                    $failed++;
                    Log::warning('Twilio WhatsApp failed', [
                        'number' => $to,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('Twilio WhatsApp exception', [
                    'number' => $to,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => $failed === 0,
            'sent' => $sent,
            'failed' => $failed,
            'message' => "Twilio WhatsApp: {$sent} sent, {$failed} failed.",
        ];
    }

    protected function formatNumber(string $number): string
    {
        $clean = preg_replace('/\D/', '', $number);

        // If Bangladesh number without country code e.g. 017xxxxxxxx -> 88017xxxxxxxx
        if (str_starts_with($clean, '01') && strlen($clean) === 11) {
            $clean = '88'.$clean;
        }

        return $clean;
    }

    protected function getSettingOrConfig(string $settingKey, string $configKey, $default = ''): mixed
    {
        if (class_exists(Setting::class) && function_exists('tenant') && tenant('id')) {
            $val = Setting::getValue($settingKey, null);
            if ($val !== null && $val !== '') {
                return $val;
            }
        }

        return config($configKey, $default);
    }

    protected function getTwilioAuthToken(): string
    {
        if (class_exists(Setting::class) && function_exists('tenant') && tenant('id')) {
            $record = Setting::where('key', 'twilio_auth_token')->first();
            if ($record && ! empty($record->value)) {
                try {
                    return Crypt::decryptString($record->value);
                } catch (\Throwable $e) {
                    return (string) $record->value;
                }
            }
        }

        return (string) config('services.sms.twilio.auth_token', '');
    }
}
