<?php

declare(strict_types=1);

namespace App\Modules\Sales\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QcSalesReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('inspect', $this->route('return')) ?? false;
    }

    public function rules(): array
    {
        return [
            'qc_items' => 'required|array',
            'qc_items.*.inspected_quantity' => 'nullable|numeric|min:0',
            'qc_items.*.condition' => 'nullable|string',
            'qc_items.*.disposition' => 'nullable|string',
        ];
    }
}
