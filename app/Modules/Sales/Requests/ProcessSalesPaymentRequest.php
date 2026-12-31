<?php

declare(strict_types=1);

namespace App\Modules\Sales\Requests;

use App\Modules\Sales\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessSalesPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyPermission(['sales-orders.edit', 'payments.create']);
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', Rule::in([
                Payment::METHOD_CASH,
                Payment::METHOD_CARD,
                Payment::METHOD_BKASH,
                Payment::METHOD_NAGAD,
                Payment::METHOD_ROCKET,
                Payment::METHOD_SSLCOMMERZ,
                Payment::METHOD_CREDIT,
                Payment::METHOD_STORE_CREDIT,
                Payment::METHOD_BANK,
            ])],
            'payment_bank_id' => ['nullable', 'exists:banks,id'],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'settlement_adjustment' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ];
    }
}
