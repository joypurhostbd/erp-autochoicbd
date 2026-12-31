<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ProcessSalesPaymentDto extends Dto
{
    public function __construct(
        public readonly float $amount,
        public readonly string $payment_method,
        public readonly ?int $payment_bank_id = null,
        public readonly ?string $reference_number = null,
        public readonly ?string $notes = null,
        public readonly float $settlement_adjustment = 0.00,
        public readonly array $payments = [],
    ) {}
}
