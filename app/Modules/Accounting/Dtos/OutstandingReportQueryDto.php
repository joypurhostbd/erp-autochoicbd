<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

class OutstandingReportQueryDto
{
    public function __construct(
        public readonly string $type = 'receivable',
        public readonly string $date = '',
    ) {}

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'date' => $this->date ?: now()->format('Y-m-d'),
        ];
    }
}
