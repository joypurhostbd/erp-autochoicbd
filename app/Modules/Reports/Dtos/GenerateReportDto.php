<?php

declare(strict_types=1);

namespace App\Modules\Reports\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class GenerateReportDto extends Dto
{
    public function __construct(
        public readonly ?string $report_type = 'sales',
        public readonly ?string $start_date = null,
        public readonly ?string $end_date = null,
        public readonly ?int $warehouse_id = null,
        public readonly ?int $customer_id = null,
        public readonly ?int $supplier_id = null,
        public readonly ?string $format = 'view',
    ) {}
}
