<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CancelSalesReturnDto extends Dto
{
    public function __construct(
        public readonly ?string $reason = null,
    ) {}
}
