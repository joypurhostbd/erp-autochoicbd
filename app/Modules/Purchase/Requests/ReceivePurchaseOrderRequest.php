<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Requests;

use App\Modules\Purchase\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;

class ReceivePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $po = PurchaseOrder::find($this->route('po'));

        if (! $po) {
            return false;
        }

        return $user->can('receive', $po);
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:purchase_order_items,id'],
            'items.*.received_quantity' => ['required', 'numeric', 'min:0'],
            'items.*.serial_imei' => ['nullable', 'string'],
            'items.*.batch_number' => ['nullable', 'string', 'max:255'],
            'items.*.manufacturing_date' => ['nullable', 'date'],
            'items.*.expiry_date' => ['nullable', 'date', 'after_or_equal:items.*.manufacturing_date'],
            'items.*.batch_notes' => ['nullable', 'string', 'max:500'],
            'received_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'idempotency_token' => ['nullable', 'string', 'max:100'],
        ];
    }
}
