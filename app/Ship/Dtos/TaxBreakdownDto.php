<?php

declare(strict_types=1);

namespace App\Ship\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class TaxBreakdownDto extends Dto
{
    public function __construct(
        public readonly float $subtotal,
        public readonly float $taxAmount,
        public readonly float $totalAmount,
        public readonly float $taxRate,
        public readonly bool $isInclusive
    ) {}
}
