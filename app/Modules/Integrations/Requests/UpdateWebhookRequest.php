<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Requests;

use App\Modules\Integrations\Models\Webhook;
use App\Ship\Services\SsrfProtectionService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $webhook = $this->route('webhook');
        if ($webhook instanceof Webhook) {
            if ($webhook->tenant_id !== tenant('id')) {
                return false;
            }
        }

        return $user->hasRole('Super Admin') ||
               $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.webhooks');
    }

    public function rules(): array
    {
        $validEvents = implode(',', array_keys(Webhook::availableEvents()));

        return [
            'name' => ['nullable', 'string', 'max:255'],
            'url' => [
                'required',
                'url',
                'max:2048',
                function ($attribute, $value, $fail) {
                    try {
                        $ssrfService = app(SsrfProtectionService::class);
                        $allowTest = app()->environment('testing', 'local');
                        $ssrfService->isSafeUrl($value, $allowTest);
                    } catch (\InvalidArgumentException $e) {
                        $fail($e->getMessage());
                    }
                },
            ],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', "in:{$validEvents}"],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
