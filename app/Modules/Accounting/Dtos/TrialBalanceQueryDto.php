<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

class TrialBalanceQueryDto
{
    public function __construct(
        public readonly string $date,
    ) {}

    public function toArray(): array
    {
        return [
            'date' => $this->date,
        ];
    }
}
