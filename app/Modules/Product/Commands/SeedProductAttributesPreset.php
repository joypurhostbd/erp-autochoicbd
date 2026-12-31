<?php

namespace App\Modules\Product\Commands;

use App\Modules\Product\Models\ProductAttribute;
use Illuminate\Console\Command;

class SeedProductAttributesPreset extends Command
{
    protected $signature = 'product-attributes:seed-preset {--wipe : Delete existing attributes first}';

    protected $description = 'Seed default product attributes (Box, Size, Color) for current tenant';

    public function handle(): int
    {
        $tenantId = (string) tenant('id');
        if ($tenantId === '') {
            $this->error('No tenant context found. Run with tenants:run --tenants=<id>.');

            return self::FAILURE;
        }

        if ($this->option('wipe')) {
            ProductAttribute::query()->delete();
            $this->info('Existing product attributes deleted.');
        }

        $presets = [
            [
                'name' => 'Box',
                'slug' => 'box',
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
                'sort_order' => 3,
                'values' => [
                    ['value' => 'Black', 'display_value' => 'Black', 'color_code' => '#000000', 'unit_quantity' => 1],
                    ['value' => 'White', 'display_value' => 'White', 'color_code' => '#FFFFFF', 'unit_quantity' => 1],
                    ['value' => 'Red', 'display_value' => 'Red', 'color_code' => '#EF4444', 'unit_quantity' => 1],
                    ['value' => 'Blue', 'display_value' => 'Blue', 'color_code' => '#3B82F6', 'unit_quantity' => 1],
                ],
            ],
            [
                'name' => 'Inch',
                'slug' => 'inch',
                'sort_order' => 4,
                'values' => [
                    ['value' => '8', 'display_value' => '8 inch', 'unit_quantity' => 1],
                    ['value' => '10', 'display_value' => '10 inch', 'unit_quantity' => 1],
                    ['value' => '12', 'display_value' => '12 inch', 'unit_quantity' => 1],
                    ['value' => '14', 'display_value' => '14 inch', 'unit_quantity' => 1],
                    ['value' => '16', 'display_value' => '16 inch', 'unit_quantity' => 1],
                ],
            ],
        ];

        foreach ($presets as $preset) {
            $attribute = ProductAttribute::query()->updateOrCreate(
                ['slug' => $preset['slug']],
                [
                    'tenant_id' => $tenantId,
                    'name' => $preset['name'],
                    'type' => ProductAttribute::TYPE_SELECT,
                    'is_required' => false,
                    'sort_order' => $preset['sort_order'],
                ]
            );

            foreach ($preset['values'] as $index => $value) {
                $attribute->values()->updateOrCreate(
                    ['value' => $value['value']],
                    [
                        'tenant_id' => $tenantId,
                        'display_value' => $value['display_value'] ?? null,
                        'unit_quantity' => (float) ($value['unit_quantity'] ?? 1),
                        'color_code' => $value['color_code'] ?? null,
                        'sort_order' => $index,
                    ]
                );
            }
        }

        $this->info('Seeded product attributes: Box, Size, Color');
        $this->line('Total attributes: '.ProductAttribute::query()->count());

        return self::SUCCESS;
    }
}
