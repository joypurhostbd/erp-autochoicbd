<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;

class UpdateInvoiceSettingsAction extends Action
{
    public function run(array $data): array
    {
        return $this->transaction(function () use ($data) {
            $fields = ['invoice_prefix', 'invoice_suffix', 'invoice_start_number',
                'invoice_footer_text', 'invoice_color_primary', 'invoice_color_secondary',
                'default_tax_rate', 'default_currency', 'currency_symbol'];

            foreach ($fields as $key) {
                if (array_key_exists($key, $data)) {
                    Setting::setValue($key, $data[$key]);
                }
            }

            return Setting::getValues($fields);
        });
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

    public function htmlResponse($settings = null)
    {
        return redirect()
            ->route('settings.invoice')
            ->with('success', 'Invoice settings updated.');
    }

    public function jsonResponse($settings = null, $status = 200)
    {
        return response()->json([
            'message' => 'Invoice settings updated.',
            'data' => $settings,
        ]);
    }
}
