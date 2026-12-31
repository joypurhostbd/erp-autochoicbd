<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateStockAdjustmentDto extends Dto
{
    public function __construct(
        public readonly int $id,
        public readonly string $datetime,
        public readonly ?string $reference_no = null,
        public readonly ?string $note = null,
    ) {}
}
