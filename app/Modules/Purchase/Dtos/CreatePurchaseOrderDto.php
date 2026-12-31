<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreatePurchaseOrderDto extends Dto
{
    public function __construct(
        public readonly int $supplier_id,
        public readonly ?int $warehouse_id = null,
        public readonly ?string $po_number = null,
        public readonly ?string $order_date = null,
        public readonly ?string $expected_delivery_date = null,
        public readonly ?string $payment_due_date = null,
        public readonly ?bool $is_recurring = false,
        public readonly ?string $next_renewal_date = null,
        public readonly ?string $status = 'pending',
        public readonly ?float $subtotal = 0.0,
        public readonly ?float $tax_rate = 0.0,
        public readonly ?float $tax_amount = 0.0,
        public readonly ?string $discount_type = 'flat',
        public readonly ?float $discount_rate = 0.0,
        public readonly ?float $discount_amount = 0.0,
        public readonly ?float $shipping_cost = 0.0,
        public readonly ?float $total_amount = 0.0,
        public readonly ?float $paid_amount = 0.0,
        public readonly ?string $notes = null,
        public readonly ?string $terms = null,
        public readonly ?string $payment_method = 'cash',
        public readonly ?int $payment_bank_id = null,
        public readonly ?string $payment_reference = null,
        public readonly ?array $items = [],
    ) {}
}
