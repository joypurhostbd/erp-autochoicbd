<?php

declare(strict_types=1);

namespace App\Modules\Sales\UI\API\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesReturnResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'return_number' => $this->return_number,
            'sales_order_id' => $this->sales_order_id,
            'customer_id' => $this->customer_id,
            'warehouse_id' => $this->warehouse_id,
            'status' => $this->status,
            'return_mode' => $this->return_mode,
            'reason_summary' => $this->reason_summary,
            'subtotal' => (float) $this->subtotal,
            'discount_deduction' => (float) $this->discount_deduction,
            'tax_adjustment' => (float) $this->tax_adjustment,
            'restocking_fee' => (float) $this->restocking_fee,
            'net_return_amount' => (float) $this->net_return_amount,
            'is_stock_posted' => (bool) $this->is_stock_posted,
            'idempotency_token' => $this->idempotency_token,
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'sales_order_item_id' => $item->sales_order_item_id,
                'product_id' => $item->product_id,
                'return_quantity' => (float) $item->return_quantity,
                'received_quantity' => (float) $item->received_quantity,
                'inspected_quantity' => (float) $item->inspected_quantity,
                'stock_posted_quantity' => (float) $item->stock_posted_quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
                'settlement_type' => $item->settlement_type,
                'condition' => $item->condition,
                'disposition' => $item->disposition,
                'serial_imei' => $item->serial_imei,
                'return_reason' => $item->return_reason,
            ])),
            'refunds' => $this->whenLoaded('refunds', fn () => $this->refunds->map(fn ($refund) => [
                'id' => $refund->id,
                'payment_method' => $refund->payment_method,
                'amount' => (float) $refund->amount,
                'status' => $refund->status,
                'reference_no' => $refund->reference_no,
            ])),
            'sales_order' => $this->whenLoaded('salesOrder', fn () => [
                'id' => $this->salesOrder->id,
                'order_number' => $this->salesOrder->order_number,
                'status' => $this->salesOrder->status,
                'total_amount' => (float) $this->salesOrder->total_amount,
                'paid_amount' => (float) $this->salesOrder->paid_amount,
                'due_amount' => (float) $this->salesOrder->due_amount,
            ]),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'phone' => $this->customer->phone,
            ]),
        ];
    }
}
