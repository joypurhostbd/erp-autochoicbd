<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class OpeningStockDto extends Dto
{
    /**
     * @param  OpeningStockItemDto[]  $items
     */
    public function __construct(
        public readonly int $warehouse_id,
        public readonly string $transaction_date,
        public readonly array $items,
        public readonly ?string $notes = null,
        public readonly ?int $user_id = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        $data = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.expiry_date' => 'nullable|date',
            'items.*.serial_numbers' => 'nullable|string',
        ]);

        $warehouseId = (int) $data['warehouse_id'];

        $items = array_map(function (array $item) use ($warehouseId) {
            $item['warehouse_id'] = $warehouseId;

            return OpeningStockItemDto::fromArray($item);
        }, $data['items']);

        return new static(
            warehouse_id: $warehouseId,
            transaction_date: $data['transaction_date'],
            items: $items,
            notes: $data['notes'] ?? 'Initial Opening Stock Entry',
            user_id: auth()->id(),
        );
    }
}
