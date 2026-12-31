<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Support\Str;

class UpdatePartnerPackageDto extends Dto
{
    public function __construct(
        public ?string $name = null,
        public ?string $slug = null,
        public ?string $description = null,
        public ?float $retail_price = null,
        public ?float $yearly_price = null,
        public ?string $billing_period = null,
        public ?int $trial_days = null,
        public ?int $max_users = null,
        public ?int $max_products = null,
        public ?int $max_warehouses = null,
        public ?int $max_orders_per_month = null,
        public ?int $storage_limit_mb = null,
        public ?int $default_sms_credits = null,
        public ?array $module_ids = null,
        public ?array $features = null,
        public ?bool $is_active = null,
        public ?int $sort_order = null,
    ) {
        if (! empty($this->name) && empty($this->slug)) {
            $this->slug = Str::slug($this->name);
        }
    }

    public static function fromValidated(array $data): static
    {
        return new static(
            name: isset($data['name']) ? (string) $data['name'] : null,
            slug: ! empty($data['slug']) ? (string) $data['slug'] : null,
            description: array_key_exists('description', $data) ? ($data['description'] !== null ? (string) $data['description'] : null) : null,
            retail_price: isset($data['retail_price']) && $data['retail_price'] !== '' ? (float) $data['retail_price'] : null,
            yearly_price: array_key_exists('yearly_price', $data) ? ($data['yearly_price'] !== null && $data['yearly_price'] !== '' ? (float) $data['yearly_price'] : null) : null,
            billing_period: isset($data['billing_period']) ? (string) $data['billing_period'] : null,
            trial_days: isset($data['trial_days']) ? (int) $data['trial_days'] : null,
            max_users: array_key_exists('max_users', $data) ? ($data['max_users'] !== null && $data['max_users'] !== '' ? (int) $data['max_users'] : null) : null,
            max_products: array_key_exists('max_products', $data) ? ($data['max_products'] !== null && $data['max_products'] !== '' ? (int) $data['max_products'] : null) : null,
            max_warehouses: array_key_exists('max_warehouses', $data) ? ($data['max_warehouses'] !== null && $data['max_warehouses'] !== '' ? (int) $data['max_warehouses'] : null) : null,
            max_orders_per_month: array_key_exists('max_orders_per_month', $data) ? ($data['max_orders_per_month'] !== null && $data['max_orders_per_month'] !== '' ? (int) $data['max_orders_per_month'] : null) : null,
            storage_limit_mb: array_key_exists('storage_limit_mb', $data) ? ($data['storage_limit_mb'] !== null && $data['storage_limit_mb'] !== '' ? (int) $data['storage_limit_mb'] : null) : null,
            default_sms_credits: isset($data['default_sms_credits']) ? (int) $data['default_sms_credits'] : null,
            module_ids: isset($data['module_ids']) && is_array($data['module_ids']) ? array_values(array_unique(array_map('intval', $data['module_ids']))) : null,
            features: array_key_exists('features', $data) && is_array($data['features']) ? $data['features'] : null,
            is_active: isset($data['is_active']) ? (bool) $data['is_active'] : null,
            sort_order: isset($data['sort_order']) ? (int) $data['sort_order'] : null,
        );
    }
}
