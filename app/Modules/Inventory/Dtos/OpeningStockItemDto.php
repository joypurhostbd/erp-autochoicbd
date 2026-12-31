<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class OpeningStockItemDto extends Dto
{
    public function __construct(
        public readonly int $product_id,
        public readonly float $quantity,
        public readonly float $unit_cost,
        public readonly ?float $selling_price = null,
        public readonly ?int $warehouse_id = null,
        public readonly ?string $batch_number = null,
        public readonly ?string $expiry_date = null,
        public readonly ?string $serial_numbers = null,
        public readonly ?string $unit = 'pcs',
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            product_id: (int) $data['product_id'],
            quantity: (float) $data['quantity'],
            unit_cost: (float) ($data['unit_cost'] ?? 0.0),
            selling_price: isset($data['selling_price']) && $data['selling_price'] !== '' ? (float) $data['selling_price'] : null,
            warehouse_id: isset($data['warehouse_id']) && $data['warehouse_id'] !== '' ? (int) $data['warehouse_id'] : null,
            batch_number: ! empty($data['batch_number']) ? trim((string) $data['batch_number']) : null,
            expiry_date: ! empty($data['expiry_date']) ? (string) $data['expiry_date'] : null,
            serial_numbers: ! empty($data['serial_numbers']) ? trim((string) $data['serial_numbers']) : null,
            unit: $data['unit'] ?? 'pcs',
        );
    }
}
