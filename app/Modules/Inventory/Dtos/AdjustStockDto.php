<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class AdjustStockDto extends Dto
{
    public function __construct(
        public readonly int $product_id,
        public readonly float $quantity,
        public readonly ?int $warehouse_id = null,
        public readonly ?int $batch_id = null,
        public readonly ?string $transaction_type = 'adjustment',
        public readonly ?float $unit_cost = 0.0,
        public readonly ?string $notes = null,
    ) {}
}
