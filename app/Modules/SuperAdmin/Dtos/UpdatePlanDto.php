<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Support\Str;

class UpdatePlanDto extends Dto
{
    public function __construct(
        public string $name,
        public ?string $slug = null,
        public ?string $description = null,
        public float $price = 0.0,
        public ?float $yearly_price = null,
        public string $billing_period = 'monthly',
        public int $trial_days = 0,
        public int $max_users = 0,
        public int $max_products = 0,
        public int $max_warehouses = 0,
        public int $max_orders_per_month = 0,
        public int $storage_limit_mb = 0,
        public int $default_sms_credits = 0,
        public ?int $sms_package_id = null,
        public ?array $features = null,
        public bool $is_active = true,
        public int $sort_order = 0,
        public ?array $modules = null,
    ) {
        if (empty($this->slug)) {
            $this->slug = Str::slug($this->name);
        }
    }

    public static function fromValidated(array $data): static
    {
        return new static(
            name: (string) $data['name'],
            slug: ! empty($data['slug']) ? (string) $data['slug'] : null,
            description: ! empty($data['description']) ? (string) $data['description'] : null,
            price: (float) ($data['price'] ?? 0.0),
            yearly_price: isset($data['yearly_price']) && $data['yearly_price'] !== '' && $data['yearly_price'] !== null ? (float) $data['yearly_price'] : null,
            billing_period: (string) ($data['billing_period'] ?? 'monthly'),
            trial_days: (int) ($data['trial_days'] ?? 0),
            max_users: (int) ($data['max_users'] ?? 0),
            max_products: (int) ($data['max_products'] ?? 0),
            max_warehouses: (int) ($data['max_warehouses'] ?? 0),
            max_orders_per_month: (int) ($data['max_orders_per_month'] ?? 0),
            storage_limit_mb: (int) ($data['storage_limit_mb'] ?? 0),
            default_sms_credits: (int) ($data['default_sms_credits'] ?? 0),
            sms_package_id: ! empty($data['sms_package_id']) ? (int) $data['sms_package_id'] : null,
            features: is_array($data['features'] ?? null) ? $data['features'] : null,
            is_active: (bool) ($data['is_active'] ?? true),
            sort_order: (int) ($data['sort_order'] ?? 0),
            modules: isset($data['modules']) && is_array($data['modules']) ? array_map('intval', $data['modules']) : null,
        );
    }
}
