<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Support\Str;

class CreatePartnerPackageDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public string $name,
        public float $retail_price,
        public ?string $slug = null,
        public ?string $description = null,
        public ?float $yearly_price = null,
        public string $billing_period = 'monthly',
        public int $trial_days = 0,
        public ?int $max_users = null,
        public ?int $max_products = null,
        public ?int $max_warehouses = null,
        public ?int $max_orders_per_month = null,
        public ?int $storage_limit_mb = null,
        public int $default_sms_credits = 0,
        public array $module_ids = [],
        public ?array $features = null,
        public bool $is_active = true,
        public int $sort_order = 0,
    ) {
        if (empty($this->slug)) {
            $this->slug = Str::slug($this->name);
        }
    }

    public static function fromValidated(array $data, int $partnerId): static
    {
        return new static(
            partner_id: $partnerId,
            name: (string) $data['name'],
            retail_price: (float) $data['retail_price'],
            slug: ! empty($data['slug']) ? (string) $data['slug'] : null,
            description: ! empty($data['description']) ? (string) $data['description'] : null,
            yearly_price: isset($data['yearly_price']) && $data['yearly_price'] !== '' && $data['yearly_price'] !== null ? (float) $data['yearly_price'] : null,
            billing_period: (string) ($data['billing_period'] ?? 'monthly'),
            trial_days: (int) ($data['trial_days'] ?? 0),
            max_users: isset($data['max_users']) && $data['max_users'] !== '' && $data['max_users'] !== null ? (int) $data['max_users'] : null,
            max_products: isset($data['max_products']) && $data['max_products'] !== '' && $data['max_products'] !== null ? (int) $data['max_products'] : null,
            max_warehouses: isset($data['max_warehouses']) && $data['max_warehouses'] !== '' && $data['max_warehouses'] !== null ? (int) $data['max_warehouses'] : null,
            max_orders_per_month: isset($data['max_orders_per_month']) && $data['max_orders_per_month'] !== '' && $data['max_orders_per_month'] !== null ? (int) $data['max_orders_per_month'] : null,
            storage_limit_mb: isset($data['storage_limit_mb']) && $data['storage_limit_mb'] !== '' && $data['storage_limit_mb'] !== null ? (int) $data['storage_limit_mb'] : null,
            default_sms_credits: (int) ($data['default_sms_credits'] ?? 0),
            module_ids: is_array($data['module_ids'] ?? null) ? array_values(array_unique(array_map('intval', $data['module_ids']))) : [],
            features: is_array($data['features'] ?? null) ? $data['features'] : null,
            is_active: (bool) ($data['is_active'] ?? true),
            sort_order: (int) ($data['sort_order'] ?? 0),
        );
    }
}
