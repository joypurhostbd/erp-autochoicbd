<?php

declare(strict_types=1);

namespace App\Modules\Sales\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExchangeSalesReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('returns.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'replacement_items' => 'required|array|min:1',
            'replacement_items.*.product_id' => 'required|exists:products,id',
            'replacement_items.*.quantity' => 'required|numeric|min:1',
            'replacement_items.*.unit_price' => 'required|numeric|min:0',
            'replacement_items.*.unit_cost' => 'nullable|numeric|min:0',
            'replacement_items.*.product_variant_id' => 'nullable|exists:product_variants,id',
            'replacement_items.*.batch_id' => 'nullable|exists:batches,id',
            'replacement_items.*.serial_imei' => 'nullable|string',
            'payment_method' => 'nullable|string|in:cash,bank,mobile_wallet,card,due',
            'paid_amount' => 'nullable|numeric|min:0',
            'bank_id' => 'nullable|exists:banks,id',
            'reference_no' => 'nullable|string|max:128',
        ];
    }
}
