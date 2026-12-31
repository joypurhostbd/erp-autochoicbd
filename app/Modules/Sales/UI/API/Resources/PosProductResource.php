<?php

declare(strict_types=1);

namespace App\Modules\Sales\UI\API\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PosProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->compositeProduct?->name ?? $this->name,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'serial_number' => $this->serial_number,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'selling_price' => (float) ($this->pos_unit_price ?? $this->getEffectiveSellingPrice()),
            'cost_price' => (float) ($this->cost_price ?? 0),
            'stock_quantity' => (float) ($this->stock_quantity ?? 0),
            'min_stock_level' => (float) ($this->min_stock_level ?? 0),
            'is_composite' => (bool) $this->isComposite(),
            'is_variable' => (bool) $this->isVariable(),
            'track_inventory' => (bool) $this->track_inventory,
            'is_active' => (bool) $this->is_active,
            'image' => tenant_storage_url($this->image),
            'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'name' => $variant->name,
                'sku' => $variant->sku,
                'price' => (float) $variant->price,
                'cost' => (float) ($variant->cost ?? 0),
                'stock_quantity' => (float) ($variant->stock_quantity ?? 0),
            ])),
            'composite_items' => $this->when(
                $this->isComposite() && $this->relationLoaded('compositeProduct'),
                fn () => $this->compositeProduct?->items?->map(fn ($item) => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'quantity' => (float) $item->quantity,
                ])
            ),
        ];
    }
}
