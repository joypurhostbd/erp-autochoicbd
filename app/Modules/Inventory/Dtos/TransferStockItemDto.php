<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class TransferStockItemDto extends Dto
{
    public function __construct(
        public readonly int $product_id,
        public readonly float $quantity,
        public readonly ?int $variant_id = null,
        public readonly ?int $batch_id = null,
        public readonly ?array $serial_numbers = null,
        public readonly ?float $unit_cost = null,
    ) {}
}
