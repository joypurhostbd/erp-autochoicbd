<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateSalesOrderDto extends Dto
{
    public function __construct(
        public readonly ?int $customer_id = null,
        public readonly ?int $warehouse_id = null,
        public readonly ?string $order_type = null,
        public readonly ?string $status = 'pending',
        public readonly ?string $salesperson = null,
        public readonly ?string $order_date = null,
        public readonly ?float $subtotal = 0.0,
        public readonly ?string $discount_type = 'percentage',
        public readonly ?float $discount_rate = 0.0,
        public readonly ?float $discount_amount = 0.0,
        public readonly ?float $tax_rate = 0.0,
        public readonly ?float $tax_amount = 0.0,
        public readonly ?float $shipping_cost = 0.0,
        public readonly ?float $total_amount = 0.0,
        public readonly ?float $paid_amount = 0.0,
        public readonly ?string $payment_method = 'cash',
        public readonly ?int $bank_id = null,
        public readonly ?string $payment_type = 'full',
        public readonly ?string $notes = null,
        public readonly ?int $exchange_return_id = null,
        public readonly ?array $items = [],
    ) {}
}
