<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdatePurchaseOrderDto extends Dto
{
    public function __construct(
        public readonly ?int $supplier_id = null,
        public readonly ?int $warehouse_id = null,
        public readonly ?string $order_date = null,
        public readonly ?string $expected_delivery_date = null,
        public readonly ?string $payment_due_date = null,
        public readonly ?bool $is_recurring = null,
        public readonly ?string $next_renewal_date = null,
        public readonly ?string $status = null,
        public readonly ?float $subtotal = null,
        public readonly ?float $tax_rate = null,
        public readonly ?float $tax_amount = null,
        public readonly ?string $discount_type = null,
        public readonly ?float $discount_rate = null,
        public readonly ?float $discount_amount = null,
        public readonly ?float $shipping_cost = null,
        public readonly ?float $total_amount = null,
        public readonly ?float $paid_amount = null,
        public readonly ?string $notes = null,
        public readonly ?string $terms = null,
        public readonly ?array $items = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value, $key) => $value !== null && $key !== 'items', ARRAY_FILTER_USE_BOTH);
    }
}
