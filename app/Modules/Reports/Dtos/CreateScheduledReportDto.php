<?php

declare(strict_types=1);

namespace App\Modules\Reports\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateScheduledReportDto extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly string $report_type,
        public readonly ?string $frequency = 'daily',
        public readonly ?string $send_time = '08:00',
        public readonly ?int $day_of_week = 1,
        public readonly ?int $day_of_month = 1,
        public readonly ?array $recipients = [],
        public readonly ?bool $is_active = true,
    ) {}
}
