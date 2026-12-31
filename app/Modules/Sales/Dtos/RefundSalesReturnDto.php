<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class RefundSalesReturnDto extends Dto
{
    public function __construct(
        public readonly array $refund_splits = [],
    ) {}
}
