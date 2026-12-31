<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class RecordPurchaseRefundDto extends Dto
{
    public function __construct(
        public readonly float $amount,
        public readonly string $refund_method,
        public readonly ?string $refund_date = null,
        public readonly ?string $notes = null,
        public readonly ?string $reference_number = null,
    ) {}
}
