<?php

declare(strict_types=1);

namespace App\Modules\Reports\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateScheduledReportDto extends Dto
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $report_type = null,
        public readonly ?string $frequency = null,
        public readonly ?string $send_time = null,
        public readonly ?int $day_of_week = null,
        public readonly ?int $day_of_month = null,
        public readonly ?array $recipients = null,
        public readonly ?bool $is_active = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
