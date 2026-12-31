<?php

namespace App\Modules\Purchase\Requests;

use App\Modules\Sales\Models\ReceiptTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReceiptTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $templateId = $this->route('receipt_template') ?? $this->route('api_receipt_template') ?? $this->route('id');
        $tenantId = function_exists('tenant') && tenant('id') ? (string) tenant('id') : null;
        $slugUnique = Rule::unique('receipt_templates', 'slug')->whereNull('deleted_at')->ignore($templateId);
        if ($tenantId !== null && ! config('tenancy.standalone_mode', false)) {
            $slugUnique->where('tenant_id', $tenantId);
        }

        return [
            'name' => 'sometimes|required|string|max:255',
            'slug' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                $slugUnique,
            ],
            'header_template' => 'nullable|string',
            'body_template' => 'nullable|string',
            'footer_template' => 'nullable|string',
            'show_logo' => 'sometimes|boolean',
            'show_qr_code' => 'sometimes|boolean',
            'qr_code_type' => ['nullable', 'in:'.implode(',', [
                ReceiptTemplate::QR_TYPE_ORDER_NUMBER,
                ReceiptTemplate::QR_TYPE_URL,
                ReceiptTemplate::QR_TYPE_CUSTOM,
            ])],
            'qr_code_data' => 'nullable|string',
            'width' => 'nullable|integer|min:'.ReceiptTemplate::MIN_WIDTH_MM.'|max:'.ReceiptTemplate::MAX_WIDTH_MM,
            'font_family' => ['nullable', 'string', Rule::in(ReceiptTemplate::ALLOWED_FONT_FAMILIES)],
            'font_size' => 'nullable|integer|min:8|max:24',
            'settings' => 'nullable|array',
            'settings.layout_type' => ['nullable', 'string', Rule::in(ReceiptTemplate::allowedLayoutTypes())],
            'settings.paper_size' => 'nullable|string|in:thermal,a5,a4',
            'settings.accent_color' => ['nullable', 'regex:'.ReceiptTemplate::HEX_COLOR_PATTERN],
            'settings.dark_color' => ['nullable', 'regex:'.ReceiptTemplate::HEX_COLOR_PATTERN],
            'settings.min_rows' => 'nullable|integer|min:0|max:30',
            'settings.show_watermark' => 'nullable|boolean',
            'settings.show_corner_accent' => 'nullable|boolean',
            'settings.signature_left_label' => 'nullable|string|max:60',
            'settings.signature_right_label' => 'nullable|string|max:60',
            'is_default' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
