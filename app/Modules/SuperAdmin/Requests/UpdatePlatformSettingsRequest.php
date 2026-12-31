<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePlatformSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $gateway = $this->input('gateway');

        $rules = [
            'gateway' => ['required', 'string', 'in:general,bkash,piprapay,uddoktapay,bank_transfer,email,sms,ai_image'],
        ];

        if ($gateway === 'general') {
            $rules = array_merge($rules, [
                'APP_NAME' => ['required', 'string', 'max:255'],
                'APP_ENV' => ['required', 'string', 'in:local,production,staging,testing'],
                'APP_DEBUG' => ['required', 'string', 'in:true,false'],
                'APP_URL' => ['required', 'url', 'max:500'],
                'APP_TIMEZONE' => ['required', 'string', 'max:100'],
                'APP_LOCALE' => ['required', 'string', 'max:20'],
                'TENANT_REGISTRATION_ENABLED' => ['nullable', 'string', 'in:true,false'],
                'DEFAULT_CURRENCY' => ['nullable', 'string', 'max:10'],
                'CURRENCY_SYMBOL' => ['nullable', 'string', 'max:10'],
            ]);
        } elseif ($gateway === 'bkash') {
            $rules = array_merge($rules, [
                'BKASH_ENABLED' => ['nullable', 'string', 'in:true,false'],
                'BKASH_SANDBOX' => ['required', 'string', 'in:true,false'],
                'BKASH_APP_KEY' => ['nullable', 'string', 'max:255'],
                'BKASH_APP_SECRET' => ['nullable', 'string', 'max:255'],
                'BKASH_USERNAME' => ['nullable', 'string', 'max:255'],
                'BKASH_PASSWORD' => ['nullable', 'string', 'max:255'],
                'BKASH_CALLBACK_URL' => ['nullable', 'string', 'max:500'],
            ]);
        } elseif ($gateway === 'piprapay') {
            $rules = array_merge($rules, [
                'PIPRAPAY_ENABLED' => ['nullable', 'string', 'in:true,false'],
                'PIPRAPAY_SANDBOX' => ['required', 'string', 'in:true,false'],
                'PIPRAPAY_API_KEY' => ['nullable', 'string', 'max:255'],
                'PIPRAPAY_API_SECRET' => ['nullable', 'string', 'max:255'],
                'PIPRAPAY_BASE_URL' => ['nullable', 'string', 'max:500'],
                'PIPRAPAY_SANDBOX_URL' => ['nullable', 'string', 'max:500'],
                'PIPRAPAY_CALLBACK_URL' => ['nullable', 'string', 'max:500'],
                'PIPRAPAY_WEBHOOK_URL' => ['nullable', 'string', 'max:500'],
                'PIPRAPAY_TIMEOUT' => ['nullable', 'numeric', 'min:1', 'max:180'],
            ]);
        } elseif ($gateway === 'uddoktapay') {
            $rules = array_merge($rules, [
                'UDDOKTAPAY_ENABLED' => ['nullable', 'string', 'in:true,false'],
                'UDDOKTAPAY_SANDBOX' => ['required', 'string', 'in:true,false'],
                'UDDOKTAPAY_API_KEY' => ['nullable', 'string', 'max:255'],
                'UDDOKTAPAY_BASE_URL' => ['nullable', 'string', 'max:500'],
                'UDDOKTAPAY_PRODUCTION_URL' => ['nullable', 'string', 'max:500'],
                'UDDOKTAPAY_CALLBACK_URL' => ['nullable', 'string', 'max:500'],
                'UDDOKTAPAY_WEBHOOK_URL' => ['nullable', 'string', 'max:500'],
                'UDDOKTAPAY_TIMEOUT' => ['nullable', 'numeric', 'min:1', 'max:180'],
            ]);
        } elseif ($gateway === 'bank_transfer') {
            $rules = array_merge($rules, [
                'BANK_TRANSFER_ENABLED' => ['nullable', 'string', 'in:true,false'],
                'BANK_TRANSFER_BANK_NAME' => ['nullable', 'string', 'max:255'],
                'BANK_TRANSFER_ACCOUNT_NAME' => ['nullable', 'string', 'max:255'],
                'BANK_TRANSFER_ACCOUNT_NO' => ['nullable', 'string', 'max:100'],
                'BANK_TRANSFER_BRANCH' => ['nullable', 'string', 'max:255'],
                'BANK_TRANSFER_INSTRUCTIONS' => ['nullable', 'string', 'max:1000'],
            ]);
        } elseif ($gateway === 'email') {
            $rules = array_merge($rules, [
                'MAIL_MAILER' => ['required', 'string', 'in:smtp,sendmail,mailgun,ses,postmark,log,array'],
                'MAIL_HOST' => ['nullable', 'string', 'max:255'],
                'MAIL_PORT' => ['nullable', 'numeric', 'min:1', 'max:65535'],
                'MAIL_USERNAME' => ['nullable', 'string', 'max:255'],
                'MAIL_PASSWORD' => ['nullable', 'string', 'max:255'],
                'MAIL_SCHEME' => ['nullable', 'string', 'in:tls,ssl,null,smtp,smtps'],
                'MAIL_FROM_ADDRESS' => ['nullable', 'email', 'max:255'],
                'MAIL_FROM_NAME' => ['nullable', 'string', 'max:255'],
            ]);
        } elseif ($gateway === 'sms') {
            $rules = array_merge($rules, [
                'SMS_ENABLED' => ['required', 'string', 'in:true,false'],
                'SMS_PROVIDER' => ['required', 'string', 'in:twilio,joypur'],
                'TWILIO_ACCOUNT_SID' => ['nullable', 'string', 'max:255'],
                'TWILIO_AUTH_TOKEN' => ['nullable', 'string', 'max:255'],
                'TWILIO_FROM_NUMBER' => ['nullable', 'string', 'max:50'],
                'SMS_JOYPUR_API_KEY' => ['nullable', 'string', 'max:255'],
                'SMS_JOYPUR_SENDER_ID' => ['nullable', 'string', 'max:50'],
                'SMS_JOYPUR_API_URL' => ['nullable', 'url', 'max:500'],
            ]);
        } elseif ($gateway === 'ai_image') {
            $rules = array_merge($rules, [
                'AI_REMBG_ENABLED' => ['nullable', 'string', 'in:true,false'],
                'AI_REMBG_DRIVER' => ['required', 'string', 'in:rembg,replicate,cloudflare,openai,null'],
                'AI_REMBG_ENDPOINT' => ['nullable', 'string', 'max:500'],
                'AI_REMBG_API_KEY' => ['nullable', 'string', 'max:255'],
                'AI_REMBG_API_MODE' => ['nullable', 'string', 'in:openai_compatible,legacy'],
                'AI_REMBG_MODEL' => ['nullable', 'string', 'max:100'],
                'AI_REMBG_TIMEOUT' => ['nullable', 'numeric', 'min:1', 'max:120'],
                'REPLICATE_API_TOKEN' => ['nullable', 'string', 'max:255'],
                'REPLICATE_REMBG_MODEL' => ['nullable', 'string', 'max:255'],
                'CLOUDFLARE_ACCOUNT_ID' => ['nullable', 'string', 'max:255'],
                'CLOUDFLARE_AI_TOKEN' => ['nullable', 'string', 'max:255'],
                'CLOUDFLARE_AI_MODEL' => ['nullable', 'string', 'max:255'],
                'OPENAI_API_KEY' => ['nullable', 'string', 'max:255'],
                'OPENAI_REMBG_MODEL' => ['nullable', 'string', 'max:255'],
                'OPENAI_REMBG_PROMPT' => ['nullable', 'string', 'max:1000'],
            ]);
        }

        return $rules;
    }
}
