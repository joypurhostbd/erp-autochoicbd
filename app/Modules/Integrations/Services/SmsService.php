<?php

namespace App\Modules\Integrations\Services;

use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Actions\DeductTenantSmsAction;
use App\Modules\SuperAdmin\Actions\RefundTenantSmsAction;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /**
     * Send SMS to one or more numbers using the configured provider (Twilio or Joypur Host).
     *
     * @param  string|array<int, string>  $numbers  Recipient number(s), e.g. "8809617611040" or ["880...", "880..."]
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
            return ['success' => false, 'sent' => 0, 'failed' => 0, 'message' => 'No valid numbers.'];
        }

        $isEnabled = $this->isSmsEnabled();

        if (! $isEnabled) {
            Log::info('SMS send blocked because SMS is disabled in settings/config.', [
                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
            ]);

            return ['success' => false, 'sent' => 0, 'failed' => count($numbers), 'message' => 'SMS is disabled.'];
        }

        $provider = $this->getSmsProvider();

        // When sending in tenant context, dispatch is ALWAYS strictly governed by the SMS Wallet
        $tenantId = function_exists('tenant') && tenant() ? (string) tenant('id') : null;

        if ($tenantId) {
            $isStandalone = filter_var(env('TENANCY_STANDALONE_MODE', false), FILTER_VALIDATE_BOOLEAN)
                || ! empty(env('CENTRAL_API_URL'));

            if ($isStandalone) {
                return app(CentralPlatformClientInterface::class)->sendSms($numbers, $message, $tenantId);
            }

            return $this->sendViaCentralGateway($tenantId, $numbers, $message);
        }

        if ($provider === 'joypur' || $provider === 'platform') {
            return $this->sendViaJoypur($numbers, $message);
        }

        if ($provider === 'twilio') {
            return $this->sendViaTwilio($numbers, $message);
        }

        return ['success' => false, 'sent' => 0, 'failed' => count($numbers), 'message' => 'Unknown SMS provider.'];
    }

    /**
     * Calculate SMS parts count based on encoding (GSM 7-bit vs Unicode).
     */
    public function calculateSmsParts(string $message): int
    {
        $isUnicode = (bool) preg_match('/[^\x00-\x7F]/', $message);
        $len = mb_strlen($message, 'UTF-8');

        if ($isUnicode) {
            if ($len <= 70) {
                return 1;
            }

            return (int) ceil($len / 67);
        }

        if ($len <= 160) {
            return 1;
        }

        return (int) ceil($len / 153);
    }

    public function isSmsEnabled(): bool
    {
        if (class_exists(Setting::class) && function_exists('tenant') && tenant('id')) {
            try {
                $tenantSetting = Setting::getValue('sms_enabled', null);
                if ($tenantSetting !== null) {
                    return (bool) $tenantSetting;
                }
            } catch (\Throwable $e) {
                // Ignore if settings table does not exist in testing environment
            }
        }

        return (bool) config('services.sms.enabled', false);
    }

    public function getSmsProvider(): string
    {
        if (class_exists(Setting::class) && function_exists('tenant') && tenant('id')) {
            try {
                $provider = Setting::getValue('sms_provider', null);
                if (! empty($provider)) {
                    return (string) $provider;
                }
            } catch (\Throwable $e) {
                // Ignore if settings table does not exist in testing environment
            }

            return 'platform';
        }

        return (string) config('services.sms.provider', 'platform');
    }

    /**
     * Joypur Host API: GET or POST with api_key, type=text, number=Receiver, senderid=..., message=...
     * Supports one-to-many by multiple requests (one number per request per their API).
     */
    protected function sendViaJoypur(array $numbers, string $message): array
    {
        $tenantId = function_exists('tenant') && tenant() ? (string) tenant('id') : null;
        if ($tenantId) {
            $apiKey = (string) config('services.sms.joypur.api_key');
            $senderId = (string) config('services.sms.joypur.sender_id');
            $baseUrl = rtrim((string) config('services.sms.joypur.api_url', 'http://sms.joypurhost.com/api/smsapi'), '?&');
        } else {
            $apiKey = (string) $this->getSettingOrConfig('sms_joypur_api_key', 'services.sms.joypur.api_key');
            $senderId = (string) $this->getSettingOrConfig('sms_joypur_sender_id', 'services.sms.joypur.sender_id');
            $baseUrl = rtrim((string) $this->getSettingOrConfig('sms_joypur_api_url', 'services.sms.joypur.api_url', 'http://sms.joypurhost.com/api/smsapi'), '?&');
        }

        if (empty($apiKey) || empty($senderId)) {
            return ['success' => false, 'sent' => 0, 'failed' => count($numbers), 'message' => 'Joypur SMS not configured.'];
        }

        $sent = 0;
        $failed = 0;

        foreach ($numbers as $number) {
            $url = $baseUrl.(str_contains($baseUrl, '?') ? '&' : '?').http_build_query([
                'api_key' => $apiKey,
                'type' => 'text',
                'number' => $number,
                'senderid' => $senderId,
                'message' => $message,
            ]);

            try {
                $response = Http::timeout(15)->get($url);
                if ($response->successful()) {
                    $sent++;
                } else {
                    $failed++;
                    Log::warning('Joypur SMS failed', ['number' => $number, 'status' => $response->status(), 'body' => $response->body()]);
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('Joypur SMS exception', ['number' => $number, 'error' => $e->getMessage()]);
            }
        }

        return [
            'success' => $failed === 0,
            'sent' => $sent,
            'failed' => $failed,
            'message' => "{$sent} sent, {$failed} failed.",
        ];
    }

    /**
     * Twilio: use their REST API (via HTTP calls to Twilio API).
     */
    protected function sendViaTwilio(array $numbers, string $message): array
    {
        $sid = $this->getSettingOrConfig('twilio_account_sid', 'services.sms.twilio.account_sid');
        $token = $this->getTwilioAuthToken();
        $from = $this->getSettingOrConfig('twilio_from_number', 'services.sms.twilio.from_number');

        if (empty($sid) || empty($token) || empty($from)) {
            return ['success' => false, 'sent' => 0, 'failed' => count($numbers), 'message' => 'Twilio SMS not configured.'];
        }

        $sent = 0;
        $failed = 0;

        foreach ($numbers as $number) {
            try {
                $response = Http::withBasicAuth($sid, $token)
                    ->asForm()
                    ->post('https://api.twilio.com/2010-04-01/Accounts/'.$sid.'/Messages.json', [
                        'From' => $from,
                        'To' => str_starts_with($number, '+') ? $number : ('+'.$number),
                        'Body' => $message,
                    ]);

                if ($response->successful()) {
                    $sent++;
                } else {
                    $failed++;
                    Log::warning('Twilio SMS failed', ['number' => $number, 'status' => $response->status(), 'body' => $response->body()]);
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('Twilio SMS exception', ['number' => $number, 'error' => $e->getMessage()]);
            }
        }

        return [
            'success' => $failed === 0,
            'sent' => $sent,
            'failed' => $failed,
            'message' => "{$sent} sent, {$failed} failed.",
        ];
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

    /**
     * Dispatch SMS message from Central Gateway with atomic wallet deduction and failure refunding.
     *
     * @param  array<int, string>  $numbers
     * @return array{success: bool, sent: int, failed: int, message?: string}
     */
    public function sendViaCentralGateway(string $tenantId, array $numbers, string $message): array
    {
        $numbers = is_array($numbers) ? $numbers : [$numbers];
        $numbers = array_values(array_filter(array_map(function ($n) {
            return preg_replace('/\D/', '', (string) $n);
        }, $numbers)));

        if (empty($numbers)) {
            return ['success' => false, 'sent' => 0, 'failed' => 0, 'message' => 'No valid numbers.'];
        }

        $partsPerMessage = $this->calculateSmsParts($message);
        $totalCreditsNeeded = $partsPerMessage * count($numbers);

        // Step 1: Pre-Deduction (Atomic lock)
        $deductAction = app(DeductTenantSmsAction::class);
        $deducted = $deductAction->run(
            $tenantId,
            $totalCreditsNeeded,
            null,
            "SMS Reservation: {$totalCreditsNeeded} credit(s) for ".count($numbers).' recipient(s)'
        );

        if (! $deducted) {
            $wallet = TenantSmsWallet::on('central')->where('tenant_id', $tenantId)->first();
            $availableBalance = $wallet ? (int) $wallet->balance_credits : 0;
            Log::warning("SmsService: Blocked dispatch for tenant {$tenantId} due to insufficient wallet credits. Required: {$totalCreditsNeeded}, Available: {$availableBalance}");

            return [
                'success' => false,
                'sent' => 0,
                'failed' => count($numbers),
                'message' => "Insufficient SMS credits. Required: {$totalCreditsNeeded} credit(s), Available: {$availableBalance} credit(s). Please recharge your SMS wallet at Settings > SMS Wallet.",
            ];
        }

        // Step 2: Dispatch via Joypur Host Infrastructure with fail-safe refund protection
        try {
            $response = $this->sendViaJoypur($numbers, $message);
        } catch (\Throwable $e) {
            app(RefundTenantSmsAction::class)->run(
                $tenantId,
                $totalCreditsNeeded,
                null,
                "SMS Refund: {$totalCreditsNeeded} credit(s) (Dispatch exception)"
            );

            Log::error("SmsService: Dispatch exception for tenant {$tenantId}", [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'sent' => 0,
                'failed' => count($numbers),
                'message' => 'SMS Gateway communication error: '.$e->getMessage(),
            ];
        }

        // Step 3: Handle partial or full delivery failures by refunding unused credits
        if ($response['sent'] === 0) {
            app(RefundTenantSmsAction::class)->run(
                $tenantId,
                $totalCreditsNeeded,
                null,
                "SMS Refund: {$totalCreditsNeeded} credit(s) (Dispatch failed)"
            );
        } elseif ($response['failed'] > 0) {
            $creditsToRefund = $partsPerMessage * $response['failed'];
            app(RefundTenantSmsAction::class)->run(
                $tenantId,
                $creditsToRefund,
                null,
                "SMS Refund: {$creditsToRefund} credit(s) for {$response['failed']} undelivered recipient(s)"
            );
        }

        return $response;
    }
}
