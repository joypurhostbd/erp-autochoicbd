<?php

declare(strict_types=1);

namespace App\Modules\Product\Dtos;

use App\Modules\Product\Models\Brand;
use App\Modules\Product\Services\ProductImageService;
use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\UploadedFile;

class UpdateProductDto extends Dto
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $sku = null,
        public readonly ?string $barcode = null,
        public readonly ?int $category_id = null,
        public readonly ?int $brand_id = null,
        public readonly ?float $cost_price = null,
        public readonly ?float $selling_price = null,
        public readonly ?float $wholesale_selling_price = null,
        public readonly ?float $stock_quantity = null,
        public readonly ?float $min_stock_level = null,
        public readonly ?int $warehouse_id = null,
        public readonly ?string $unit = null,
        public readonly ?string $image = null,
        public readonly ?bool $remove_image = null,
        public readonly ?bool $is_active = null,
        public readonly ?bool $track_inventory = null,
        public readonly ?string $inventory_method = null,
        public readonly ?string $product_type = null,
        public readonly ?bool $is_variable = null,
        public readonly ?bool $is_composite = null,
        public readonly ?bool $is_service = null,
        public readonly ?bool $manage_stock = null,
        public readonly ?string $description = null,
        public readonly ?string $custom_field = null,
        public readonly ?string $warranty = null,
        public readonly ?array $attributes = null,
    ) {}

    public static function fromArray(array $data): static
    {
        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $data['image'] = app(ProductImageService::class)->storeProductImage($data['image'], [
                'use_ai_studio' => filter_var($data['use_ai_studio'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'optimize_with_credit' => filter_var($data['optimize_with_credit'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'studio_background' => (string) ($data['studio_background'] ?? 'white'),
                'ai_preview_token' => isset($data['ai_preview_token']) ? (string) $data['ai_preview_token'] : null,
            ]);
            $data['remove_image'] = false;
        } elseif (! empty($data['remove_image']) || (array_key_exists('image', $data) && $data['image'] === '')) {
            $data['remove_image'] = true;
            $data['image'] = null;
        }

        if (array_key_exists('brand_id', $data) && empty($data['brand_id']) && ! empty($data['brand'])) {
            if (is_numeric($data['brand'])) {
                $data['brand_id'] = (int) $data['brand'];
            } else {
                $brandId = Brand::query()->where('name', trim((string) $data['brand']))->value('id');
                if ($brandId) {
                    $data['brand_id'] = (int) $brandId;
                }
            }
        } elseif (array_key_exists('brand', $data) && ! array_key_exists('brand_id', $data)) {
            if (empty($data['brand'])) {
                $data['brand_id'] = null;
            } elseif (is_numeric($data['brand'])) {
                $data['brand_id'] = (int) $data['brand'];
            } else {
                $brandId = Brand::query()->where('name', trim((string) $data['brand']))->value('id');
                $data['brand_id'] = $brandId ? (int) $brandId : null;
            }
        } elseif (! empty($data['brand_id'])) {
            $data['brand_id'] = (int) $data['brand_id'];
        }

        $attributes = is_array($data['attributes'] ?? null) ? $data['attributes'] : [];

        if (! empty($data['attribute_values']) && is_array($data['attribute_values'])) {
            $attributes['product_attribute_values'] = array_filter(
                $data['attribute_values'],
                fn ($v) => $v !== null && trim((string) $v) !== ''
            );
        }

        $attributeImagesSubmitted = ! empty($data['attribute_images']) && is_array($data['attribute_images']);
        $removeImagesSubmitted = ! empty($data['remove_attribute_images']) && is_array($data['remove_attribute_images']);

        if ($attributeImagesSubmitted || $removeImagesSubmitted) {
            $currentImages = $attributes['product_attribute_images'] ?? [];
            $attributes['product_attribute_images'] = app(ProductImageService::class)->syncAttributeImages(
                is_array($currentImages) ? $currentImages : [],
                $attributeImagesSubmitted ? $data['attribute_images'] : [],
                $removeImagesSubmitted ? $data['remove_attribute_images'] : []
            );
        }

        $hasTrackBatch = array_key_exists('track_batch', $data);
        $trackBatch = $hasTrackBatch
            ? filter_var($data['track_batch'], FILTER_VALIDATE_BOOLEAN)
            : ($attributes['batch_tracking']['enabled'] ?? null);

        $hasTrackExpiry = array_key_exists('track_expiry_date', $data);
        $trackExpiry = $hasTrackExpiry
            ? filter_var($data['track_expiry_date'], FILTER_VALIDATE_BOOLEAN)
            : ($attributes['batch_tracking']['track_expiry_date'] ?? false);

        $hasTrackMfg = array_key_exists('track_manufacturing_date', $data);
        $trackMfg = $hasTrackMfg
            ? filter_var($data['track_manufacturing_date'], FILTER_VALIDATE_BOOLEAN)
            : ($attributes['batch_tracking']['track_manufacturing_date'] ?? false);

        $hasAutoCalcExpiry = array_key_exists('auto_calculate_expiry', $data);
        $autoCalcExpiry = $hasAutoCalcExpiry
            ? filter_var($data['auto_calculate_expiry'], FILTER_VALIDATE_BOOLEAN)
            : ($attributes['batch_tracking']['auto_calculate_expiry'] ?? false);

        if ($trackBatch === true) {
            $attributes['batch_tracking'] = [
                'enabled' => true,
                'batch_number_prefix' => $data['batch_number_prefix'] ?? ($attributes['batch_tracking']['batch_number_prefix'] ?? 'BATCH'),
                'batch_number_format' => $data['batch_number_format'] ?? ($attributes['batch_tracking']['batch_number_format'] ?? 'sequential'),
                'track_manufacturing_date' => $trackMfg,
                'default_manufacturing_date' => $data['default_manufacturing_date'] ?? ($attributes['batch_tracking']['default_manufacturing_date'] ?? null),
                'track_expiry_date' => $trackExpiry,
                'auto_calculate_expiry' => $autoCalcExpiry,
                'default_expiry_days' => isset($data['default_expiry_days']) ? (int) $data['default_expiry_days'] : ($attributes['batch_tracking']['default_expiry_days'] ?? 365),
                'expiry_warning_days' => isset($data['expiry_warning_days']) ? (int) $data['expiry_warning_days'] : ($attributes['batch_tracking']['expiry_warning_days'] ?? 30),
                'default_expiry_date' => $data['default_expiry_date'] ?? ($attributes['batch_tracking']['default_expiry_date'] ?? null),
                'require_batch_on_purchase' => isset($data['require_batch_on_purchase']) ? filter_var($data['require_batch_on_purchase'], FILTER_VALIDATE_BOOLEAN) : ($attributes['batch_tracking']['require_batch_on_purchase'] ?? false),
                'require_batch_on_sale' => isset($data['require_batch_on_sale']) ? filter_var($data['require_batch_on_sale'], FILTER_VALIDATE_BOOLEAN) : ($attributes['batch_tracking']['require_batch_on_sale'] ?? false),
            ];
        } elseif ($trackBatch === false) {
            $attributes['batch_tracking'] = ['enabled' => false];
        }

        if (! empty($attributes)) {
            $data['attributes'] = $attributes;
        }

        return parent::fromArray($data);
    }

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
