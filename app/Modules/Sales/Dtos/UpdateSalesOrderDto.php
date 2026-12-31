<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateSalesOrderDto extends Dto
{
    public function __construct(
        public readonly ?int $customer_id = null,
        public readonly ?int $warehouse_id = null,
        public readonly ?string $order_type = null,
        public readonly ?string $status = null,
        public readonly ?string $salesperson = null,
        public readonly ?string $order_date = null,
        public readonly ?float $subtotal = null,
        public readonly ?string $discount_type = null,
        public readonly ?float $discount_rate = null,
        public readonly ?float $discount_amount = null,
        public readonly ?float $tax_rate = null,
        public readonly ?float $tax_amount = null,
        public readonly ?float $shipping_cost = null,
        public readonly ?float $total_amount = null,
        public readonly ?float $paid_amount = null,
        public readonly ?string $payment_status = null,
        public readonly ?string $payment_method = null,
        public readonly ?int $bank_id = null,
        public readonly ?string $payment_type = null,
        public readonly ?float $down_payment = null,
        public readonly ?string $notes = null,
        public readonly ?string $customer_notes = null,
        public readonly ?array $items = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
