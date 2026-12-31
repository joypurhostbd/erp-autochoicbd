<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('inventory.adjust');
    }

    public function rules(): array
    {
        return [
            'datetime' => 'required|date',
            'warehouse_id' => 'required|integer|exists:warehouses,id',
            'reference_no' => 'nullable|string|max:255',
            'reason' => 'nullable|string|max:100',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.type' => 'required|string|in:addition,subtraction',
            'products.*.quantity' => 'required|numeric|min:0.01|max:'.config('app.max_quantity_per_add', 1000),
            'products.*.batch_id' => 'nullable|integer',
            'products.*.batch_number' => 'nullable|string|max:100',
            'products.*.expiry_date' => 'nullable|date',
            'products.*.serials' => 'nullable',
            'products.*.serials.*' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:2000',
        ];
    }
}
