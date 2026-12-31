<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class TransferStockDto extends Dto
{
    /**
     * @param  TransferStockItemDto[]  $items
     */
    public function __construct(
        public readonly int $from_warehouse_id,
        public readonly int $to_warehouse_id,
        public readonly array $items,
        public readonly ?string $transfer_date = null,
        public readonly ?string $reference = null,
        public readonly ?string $reason = null,
        public readonly ?string $notes = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        $data = method_exists($request, 'validated') ? $request->validated() : $request->all();

        return static::fromArray($data);
    }

    public static function fromArray(array $data): static
    {
        $items = [];

        // Legacy single-product payload: product_id + quantity (+ batch/unit_cost)
        if (empty($data['items']) && ! empty($data['product_id'])) {
            $items[] = new TransferStockItemDto(
                product_id: (int) $data['product_id'],
                quantity: (float) ($data['quantity'] ?? 1),
                variant_id: isset($data['variant_id']) ? (int) $data['variant_id'] : null,
                batch_id: isset($data['batch_id']) ? (int) $data['batch_id'] : null,
                serial_numbers: ! empty($data['serial_numbers']) ? array_values((array) $data['serial_numbers']) : null,
                unit_cost: isset($data['unit_cost']) && $data['unit_cost'] !== '' && $data['unit_cost'] !== null ? (float) $data['unit_cost'] : null,
            );
        } else {
            foreach ($data['items'] ?? [] as $item) {
                $items[] = new TransferStockItemDto(
                    product_id: (int) ($item['product_id'] ?? 0),
                    quantity: (float) ($item['quantity'] ?? 0),
                    variant_id: isset($item['variant_id']) && $item['variant_id'] !== '' && $item['variant_id'] !== null ? (int) $item['variant_id'] : null,
                    batch_id: isset($item['batch_id']) && $item['batch_id'] !== '' && $item['batch_id'] !== null ? (int) $item['batch_id'] : null,
                    serial_numbers: ! empty($item['serial_numbers']) ? array_values((array) $item['serial_numbers']) : null,
                    unit_cost: isset($item['unit_cost']) && $item['unit_cost'] !== '' && $item['unit_cost'] !== null ? (float) $item['unit_cost'] : null,
                );
            }
        }

        return new static(
            from_warehouse_id: (int) ($data['from_warehouse_id'] ?? 0),
            to_warehouse_id: (int) ($data['to_warehouse_id'] ?? 0),
            items: $items,
            transfer_date: $data['transfer_date'] ?? null,
            reference: $data['reference'] ?? null,
            reason: $data['reason'] ?? null,
            notes: $data['notes'] ?? null,
        );
    }
}
