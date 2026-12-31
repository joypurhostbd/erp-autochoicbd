<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Requests;

use App\Modules\Integrations\Models\Webhook;
use Illuminate\Foundation\Http\FormRequest;

class RotateWebhookSecretRequest extends FormRequest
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
        return [];
    }
}
