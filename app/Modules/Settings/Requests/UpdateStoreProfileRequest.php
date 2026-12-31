<?php

declare(strict_types=1);

namespace App\Modules\Settings\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('settings.manage');
    }

    public function rules(): array
    {
        return [
            'store_name' => ['nullable', 'string', 'max:255'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'store_phone' => ['nullable', 'string', 'max:50'],
            'store_email' => ['nullable', 'email', 'max:255'],
            'store_website' => ['nullable', 'url', 'max:255'],
            'store_tagline' => ['nullable', 'string', 'max:255'],
            'store_logo' => ['nullable', 'image', 'max:2048'],
            'store_favicon' => ['nullable', 'image', 'max:512'],
            'store_watermark' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
            'store_watermark_remove' => ['nullable', 'boolean'],
        ];
    }
}
