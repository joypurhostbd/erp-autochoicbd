<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ReceiveSalesReturnDto extends Dto
{
    public function __construct(
        public readonly array $received_quantity = [],
    ) {}
}
