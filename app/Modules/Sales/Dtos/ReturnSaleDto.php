<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ReturnSaleDto extends Dto
{
    public function __construct(
        public readonly int|string $sales_order_id,
        public readonly float $restocking_fee = 0.0,
        public readonly ?string $reason_summary = null,
        public readonly ?string $customer_note = null,
        public readonly ?string $staff_note = null,
        public readonly ?string $idempotency_token = null,
        public readonly array $items = [],
    ) {}
}
