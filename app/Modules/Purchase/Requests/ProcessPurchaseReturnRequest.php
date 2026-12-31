<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPurchaseReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('purchase-orders.edit');
    }

    public function rules(): array
    {
        return [
            'purchase_order_id' => ['required', 'integer', 'exists:purchase_orders,id'],
            'return_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'integer', 'exists:purchase_order_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.serial_imei' => ['nullable', 'string'],
            'items.*.batch_number' => ['nullable', 'string', 'max:500'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'refund_method' => ['nullable', 'string', 'max:100'],
            'refund_date' => ['nullable', 'date'],
            'refund_notes' => ['nullable', 'string', 'max:1000'],
            'refund_reference' => ['nullable', 'string', 'max:255'],
            'idempotency_token' => ['nullable', 'string', 'max:100'],
        ];
    }
}
