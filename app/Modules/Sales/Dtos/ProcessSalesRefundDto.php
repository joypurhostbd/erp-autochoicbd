<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ProcessSalesRefundDto extends Dto
{
    public function __construct(
        public readonly ?float $amount = null,
        public readonly ?string $reason = null,
    ) {}
}
