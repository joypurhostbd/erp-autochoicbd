<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

class IncomeStatementQueryDto
{
    public function __construct(
        public readonly string $dateFrom,
        public readonly string $dateTo,
    ) {}

    public function toArray(): array
    {
        return [
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ];
    }
}
