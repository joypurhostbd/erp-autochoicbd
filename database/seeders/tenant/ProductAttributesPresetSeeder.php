<?php

namespace Database\Seeders\tenant;

use App\Modules\Product\Models\ProductAttribute;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductAttributesPresetSeeder extends Seeder
{
    public function run(): void
    {
        // Remove old attributes and values first (values/pivots cascade from attribute delete).
        ProductAttribute::query()->delete();

        $presets = [
            [
                'name' => 'Box',
                'slug' => 'box',
                'type' => ProductAttribute::TYPE_SELECT,
                'sort_order' => 1,
                'values' => [
                    ['value' => 'Box of 6', 'display_value' => 'Box (6 pcs)', 'unit_quantity' => 6],
                    ['value' => 'Box of 12', 'display_value' => 'Box (12 pcs)', 'unit_quantity' => 12],
                    ['value' => 'Box of 24', 'display_value' => 'Box (24 pcs)', 'unit_quantity' => 24],
                    ['value' => 'Box of 50', 'display_value' => 'Box (50 pcs)', 'unit_quantity' => 50],
                ],
            ],
            [
                'name' => 'Size',
                'slug' => 'size',
                'type' => ProductAttribute::TYPE_SELECT,
                'sort_order' => 2,
                'values' => [
                    ['value' => 'Small', 'display_value' => 'S', 'unit_quantity' => 1],
                    ['value' => 'Medium', 'display_value' => 'M', 'unit_quantity' => 1],
                    ['value' => 'Large', 'display_value' => 'L', 'unit_quantity' => 1],
                    ['value' => 'Extra Large', 'display_value' => 'XL', 'unit_quantity' => 1],
                ],
            ],
            [
                'name' => 'Color',
                'slug' => 'color',
                'type' => ProductAttribute::TYPE_SELECT,
                'sort_order' => 3,
                'values' => [
                    ['value' => 'Black', 'display_value' => 'Black', 'color_code' => '#000000', 'unit_quantity' => 1],
                    ['value' => 'White', 'display_value' => 'White', 'color_code' => '#FFFFFF', 'unit_quantity' => 1],
                    ['value' => 'Red', 'display_value' => 'Red', 'color_code' => '#EF4444', 'unit_quantity' => 1],
                    ['value' => 'Blue', 'display_value' => 'Blue', 'color_code' => '#3B82F6', 'unit_quantity' => 1],
                ],
            ],
        ];

        foreach ($presets as $preset) {
            $attribute = ProductAttribute::query()->create([
                'tenant_id' => (string) tenant('id'),
                'name' => $preset['name'],
                'slug' => $preset['slug'] ?: Str::slug($preset['name']),
                'type' => $preset['type'],
                'is_required' => false,
                'sort_order' => $preset['sort_order'],
            ]);

            foreach ($preset['values'] as $index => $value) {
                $attribute->values()->create([
                    'tenant_id' => (string) tenant('id'),
                    'value' => $value['value'],
                    'display_value' => $value['display_value'] ?? null,
                    'unit_quantity' => (float) ($value['unit_quantity'] ?? 1),
                    'color_code' => $value['color_code'] ?? null,
                    'sort_order' => $index,
                ]);
            }
        }
    }
}
