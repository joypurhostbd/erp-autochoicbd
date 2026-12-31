<?php

declare(strict_types=1);

namespace App\Modules\Hr\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class RecordAttendanceDto extends Dto
{
    public function __construct(
        public readonly int $employee_id,
        public readonly string $date,
        public readonly ?string $clock_in = null,
        public readonly ?string $clock_out = null,
        public readonly ?string $status = 'present',
        public readonly ?string $notes = null,
    ) {}
}
