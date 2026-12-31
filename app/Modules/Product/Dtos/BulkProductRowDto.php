<?php

declare(strict_types=1);

namespace App\Modules\Product\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class BulkProductRowDto extends Dto
{
    public function __construct(
        public readonly int $rowNumber,
        public readonly string $name,
        public readonly string $sku,
        public readonly ?string $barcode = null,
        public readonly ?int $categoryId = null,
        public readonly ?int $brandId = null,
        public readonly float $costPrice = 0.0,
        public readonly float $sellingPrice = 0.0,
        public readonly string $unit = 'pcs',
        public readonly float $stockQuantity = 0.0,
        public readonly float $minStockLevel = 0.0,
        public readonly ?int $warehouseId = null,
        public readonly ?string $description = null,
        public readonly ?string $warranty = null,
        public readonly bool $isActive = true,
        public readonly bool $trackInventory = true,
        public readonly bool $trackSerial = false,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            rowNumber: (int) ($data['row_number'] ?? 0),
            name: (string) ($data['name'] ?? ''),
            sku: (string) ($data['sku'] ?? ''),
            barcode: ! empty($data['barcode']) ? (string) $data['barcode'] : null,
            categoryId: ! empty($data['category_id']) ? (int) $data['category_id'] : null,
            brandId: ! empty($data['brand_id']) ? (int) $data['brand_id'] : null,
            costPrice: isset($data['cost_price']) ? (float) $data['cost_price'] : 0.0,
            sellingPrice: isset($data['selling_price']) ? (float) $data['selling_price'] : 0.0,
            unit: ! empty($data['unit']) ? (string) $data['unit'] : 'pcs',
            stockQuantity: isset($data['stock_quantity']) ? (float) $data['stock_quantity'] : 0.0,
            minStockLevel: isset($data['min_stock_level']) ? (float) $data['min_stock_level'] : 0.0,
            warehouseId: ! empty($data['warehouse_id']) ? (int) $data['warehouse_id'] : null,
            description: ! empty($data['description']) ? (string) $data['description'] : null,
            warranty: ! empty($data['warranty']) ? (string) $data['warranty'] : null,
            isActive: isset($data['is_active']) ? (bool) $data['is_active'] : true,
            trackInventory: isset($data['track_inventory']) ? (bool) $data['track_inventory'] : true,
            trackSerial: isset($data['track_serial']) ? (bool) $data['track_serial'] : false,
        );
    }
}
