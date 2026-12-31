<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class StockAdjustmentDto extends Dto
{
    /**
     * @param  StockAdjustmentItemDto[]  $products
     */
    public function __construct(
        public readonly string $datetime,
        public readonly array $products,
        public readonly ?int $warehouse_id = null,
        public readonly ?string $reference_no = null,
        public readonly ?string $reason = null,
        public readonly ?string $note = null,
        public readonly ?array $attachments = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        $data = $request->validated();

        $products = array_map(
            fn (array $item) => StockAdjustmentItemDto::fromArray($item),
            $data['products'] ?? []
        );

        return new static(
            datetime: $data['datetime'],
            products: $products,
            warehouse_id: isset($data['warehouse_id']) ? (int) $data['warehouse_id'] : null,
            reference_no: $data['reference_no'] ?? null,
            reason: $data['reason'] ?? null,
            note: $data['note'] ?? null,
            attachments: $data['attachments'] ?? null,
        );
    }
}
