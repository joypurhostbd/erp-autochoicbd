<?php

declare(strict_types=1);

namespace App\Modules\Sales\Requests;

use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use Illuminate\Foundation\Http\FormRequest;

class ReturnSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $order = null;
        if ($this->input('sales_order_id')) {
            $order = SalesOrder::query()->where('id', $this->input('sales_order_id'))->first();
        }

        return $user->can('create', [SalesReturn::class, $order]);
    }

    public function rules(): array
    {
        return [
            'sales_order_id' => 'required|exists:sales_orders,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'restocking_fee' => 'nullable|numeric|min:0',
            'reason_summary' => 'nullable|string|max:255',
            'customer_note' => 'nullable|string',
            'staff_note' => 'nullable|string',
            'idempotency_token' => 'nullable|string|max:128',
            'items' => 'required|array|min:1',
            'items.*.sales_order_item_id' => 'required|exists:sales_order_items,id',
            'items.*.return_quantity' => 'nullable|numeric|min:0',
            'items.*.settlement_type' => 'nullable|string|in:refund,exchange,store_credit,adjust_due',
            'items.*.condition' => 'nullable|string',
            'items.*.disposition' => 'nullable|string',
            'items.*.serial_imei' => 'nullable|string',
            'items.*.return_reason' => 'nullable|string',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $items = $this->input('items', []);
            $hasReturnItem = false;
            foreach ($items as $item) {
                if (! empty($item['return_quantity']) && (float) $item['return_quantity'] > 0) {
                    $hasReturnItem = true;
                    break;
                }
            }
            if (! $hasReturnItem) {
                $validator->errors()->add('items', 'Please specify a return quantity greater than 0 for at least one item.');
            }
        });
    }
}
