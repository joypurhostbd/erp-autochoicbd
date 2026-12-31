<?php

declare(strict_types=1);

namespace App\Modules\Banking\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class RecordCashMovementDto extends Dto
{
    public function __construct(
        public readonly string $type,
        public readonly float $amount,
        public readonly ?int $bank_id = null,
        public readonly ?int $warehouse_id = null,
        public readonly ?string $transferred_at = null,
        public readonly ?string $reference_number = null,
        public readonly ?string $notes = null,
    ) {}
}
