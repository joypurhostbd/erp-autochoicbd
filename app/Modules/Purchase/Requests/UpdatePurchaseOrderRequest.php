<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Requests;

use App\Modules\Purchase\Services\PurchasePricingCalculator;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('purchase-orders.update');
    }

    public function rules(): array
    {
        return [
            'supplier_id' => 'sometimes|exists:suppliers,id',
            'warehouse_id' => 'sometimes|exists:warehouses,id',
            'po_number' => 'nullable|string|max:100',
            'order_date' => 'sometimes|date',
            'expected_delivery_date' => 'nullable|date',
            'payment_due_date' => 'nullable|date',
            'status' => 'nullable|string|in:draft,pending,approved',
            'is_recurring' => 'nullable|boolean',
            'next_renewal_date' => 'nullable|date',
            'discount_type' => 'nullable|string|in:flat,percentage',
            'discount_amount' => 'nullable|numeric|min:0',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'shipping_cost' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:2000',
            'terms' => 'nullable|string|max:2000',
            'items' => 'sometimes|array|min:1',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.variant_id' => 'nullable|integer',
            'items.*.quantity' => 'required_with:items|numeric|min:0.01',
            'items.*.unit_cost' => 'required_with:items|numeric|min:0',
            'items.*.profit_margin' => PurchasePricingCalculator::validationRule(),
            'items.*.selling_price' => 'nullable|numeric|min:0',
            'items.*.wholesale_selling_price' => 'nullable|numeric|min:0',
            'items.*.discount_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.tax_amount' => 'nullable|numeric|min:0',
            'items.*.notes' => 'nullable|string|max:1000',
            'items.*.serial_imei' => 'nullable|string|max:5000',
        ];
    }
}
