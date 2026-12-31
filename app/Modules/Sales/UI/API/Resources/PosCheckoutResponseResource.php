<?php

declare(strict_types=1);

namespace App\Modules\Sales\UI\API\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PosCheckoutResponseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $order = $this->resource['order'] ?? $this->resource;
        $payments = $this->resource['payments'] ?? collect();
        $receipt = $this->resource['receipt'] ?? [];

        return [
            'order' => [
                'id' => $order['id'] ?? null,
                'order_number' => $order['order_number'] ?? null,
                'order_type' => $order['order_type'] ?? 'pos',
                'status' => $order['status'] ?? null,
                'customer_id' => $order['customer_id'] ?? null,
                'warehouse_id' => $order['warehouse_id'] ?? null,
                'subtotal' => (float) ($order['subtotal'] ?? 0),
                'discount_rate' => (float) ($order['discount_rate'] ?? 0),
                'discount_amount' => (float) ($order['discount_amount'] ?? 0),
                'tax_rate' => (float) ($order['tax_rate'] ?? 0),
                'tax_amount' => (float) ($order['tax_amount'] ?? 0),
                'total_amount' => (float) ($order['total_amount'] ?? 0),
                'paid_amount' => (float) ($order['paid_amount'] ?? 0),
                'due_amount' => (float) ($order['due_amount'] ?? 0),
                'payment_status' => $order['payment_status'] ?? null,
                'payment_method' => $order['payment_method'] ?? null,
                'loyalty_points_earned' => (float) ($order['loyalty_points_earned'] ?? 0),
                'loyalty_points_used' => (float) ($order['loyalty_points_used'] ?? 0),
                'round_off_amount' => (float) ($order['round_off_amount'] ?? 0),
                'notes' => $order['notes'] ?? null,
                'completed_at' => $order['completed_at'] ?? null,
                'created_at' => $order['created_at'] ?? null,
                'items' => isset($order['items']) ? collect($order['items'])->map(fn ($item) => [
                    'id' => $item['id'] ?? null,
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['product_name'] ?? null,
                    'product_sku' => $item['product_sku'] ?? null,
                    'variant_id' => $item['variant_id'] ?? null,
                    'quantity' => (float) ($item['quantity'] ?? 0),
                    'unit_price' => (float) ($item['unit_price'] ?? 0),
                    'unit_cost' => (float) ($item['unit_cost'] ?? 0),
                    'discount_rate' => (float) ($item['discount_rate'] ?? 0),
                    'total' => (float) ($item['total'] ?? 0),
                    'serial_imei' => $item['serial_imei'] ?? null,
                    'is_free_item' => (bool) ($item['is_free_item'] ?? false),
                    'batch_numbers' => $item['batch_numbers'] ?? [],
                ]) : [],
                'customer' => isset($order['customer']) ? [
                    'id' => $order['customer']['id'] ?? null,
                    'name' => $order['customer']['name'] ?? null,
                    'phone' => $order['customer']['phone'] ?? null,
                    'email' => $order['customer']['email'] ?? null,
                ] : null,
                'warehouse' => isset($order['warehouse']) ? [
                    'id' => $order['warehouse']['id'] ?? null,
                    'name' => $order['warehouse']['name'] ?? null,
                ] : null,
            ],
            'payments' => $payments,
            'receipt' => [
                'order_number' => $receipt['order_number'] ?? null,
                'total' => (float) ($receipt['total'] ?? 0),
                'round_off' => (float) ($receipt['round_off'] ?? 0),
                'paid' => (float) ($receipt['paid'] ?? 0),
                'change' => (float) ($receipt['change'] ?? 0),
                'payment_method' => $receipt['payment_method'] ?? null,
            ],
        ];
    }
}
