<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSystemBrandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'app_name' => ['required', 'string', 'max:100'],
            'brand_tagline' => ['nullable', 'string', 'max:160'],
            'maintenance_title' => ['required', 'string', 'max:120'],
            'maintenance_message' => ['nullable', 'string', 'max:255'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'master_password' => ['nullable', 'string', 'min:6', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png,svg', 'max:1024'],
            'primary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'app_name.required' => 'Brand name is required.',
            'app_name.max' => 'Brand name cannot exceed 100 characters.',
            'logo.mimes' => 'Logo must be JPG, PNG, WEBP, or SVG format.',
            'logo.max' => 'Logo file size cannot exceed 2MB.',
            'favicon.mimes' => 'Favicon must be ICO, PNG, or SVG format.',
            'favicon.max' => 'Favicon file size cannot exceed 1MB.',
            'master_password.min' => 'Master password must be at least 6 characters.',
            'primary_color.regex' => 'Primary color must be a valid hex color (e.g. #FF5733).',
            'secondary_color.regex' => 'Secondary color must be a valid hex color (e.g. #33C1FF).',
        ];
    }
}
