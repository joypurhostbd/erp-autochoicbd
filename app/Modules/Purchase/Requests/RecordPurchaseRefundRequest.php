<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordPurchaseRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('purchase-orders.edit');
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'refund_method' => ['required', 'string', 'max:100'],
            'refund_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reference_number' => ['nullable', 'string', 'max:255'],
        ];
    }
}
