<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConnectAccountingSyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('integrations.manage');
    }

    public function rules(): array
    {
        return [
            'provider' => ['required', 'string', 'max:100'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'api_secret' => ['nullable', 'string', 'max:500'],
            'base_url' => ['nullable', 'url', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'sync_settings' => ['nullable', 'array'],
            'sync_settings.sync_direction' => ['nullable', 'string', 'in:push,pull,bidirectional'],
            'sync_settings.auto_sync' => ['nullable', 'boolean'],
        ];
    }
}
