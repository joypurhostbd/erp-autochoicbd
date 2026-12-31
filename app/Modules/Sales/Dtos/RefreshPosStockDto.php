<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class RefreshPosStockDto extends Dto
{
    public function __construct(
        public readonly ?int $warehouseId = null
    ) {}

    public static function fromRequest(Request $request): static
    {
        return new static(
            warehouseId: $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null
        );
    }
}
