<?php

declare(strict_types=1);

namespace App\Modules\Hr\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class StartShiftDto extends Dto
{
    public function __construct(
        public readonly int $employee_id,
        public readonly ?float $cash_float_open = null,
        public readonly ?float $starting_cash = 0.0,
        public readonly ?int $user_id = null,
        public readonly ?string $notes = null,
    ) {}

    public function getOpeningFloat(): float
    {
        return (float) ($this->cash_float_open ?? $this->starting_cash ?? 0.0);
    }
}
