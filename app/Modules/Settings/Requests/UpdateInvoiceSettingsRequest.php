<?php

declare(strict_types=1);

namespace App\Modules\Settings\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('settings.manage');
    }

    public function rules(): array
    {
        return [
            'invoice_prefix' => ['nullable', 'string', 'max:20'],
            'invoice_suffix' => ['nullable', 'string', 'max:20'],
            'invoice_start_number' => ['nullable', 'integer', 'min:1'],
            'invoice_footer_text' => ['nullable', 'string', 'max:500'],
            'invoice_color_primary' => ['nullable', 'string', 'max:7'],
            'invoice_color_secondary' => ['nullable', 'string', 'max:7'],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'default_currency' => ['nullable', 'string', 'max:10'],
            'currency_symbol' => ['nullable', 'string', 'max:5'],
        ];
    }
}
