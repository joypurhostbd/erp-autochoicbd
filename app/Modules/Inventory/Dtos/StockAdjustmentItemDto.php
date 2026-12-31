<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class StockAdjustmentItemDto extends Dto
{
    /**
     * @param  string[]|null  $serials
     */
    public function __construct(
        public readonly int $product_id,
        public readonly string $type,
        public readonly float $quantity,
        public readonly ?int $batch_id = null,
        public readonly ?string $batch_number = null,
        public readonly ?string $expiry_date = null,
        public readonly ?array $serials = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $serials = $data['serials'] ?? [];
        if (is_string($serials)) {
            $serials = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serials)));
        }

        return new static(
            product_id: (int) $data['product_id'],
            type: (string) $data['type'],
            quantity: (float) $data['quantity'],
            batch_id: ! empty($data['batch_id']) ? (int) $data['batch_id'] : null,
            batch_number: ! empty($data['batch_number']) ? trim((string) $data['batch_number']) : null,
            expiry_date: ! empty($data['expiry_date']) ? (string) $data['expiry_date'] : null,
            serials: ! empty($serials) ? array_values($serials) : null,
        );
    }
}
