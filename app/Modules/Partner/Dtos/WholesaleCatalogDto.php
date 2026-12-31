<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class WholesaleCatalogDto extends Dto
{
    /**
     * @param  array<int, array{id: int, name: string, slug: string, category: ?string, icon: ?string, description: ?string}>  $allowed_modules
     * @param  array<string, mixed>  $resource_ceilings
     */
    public function __construct(
        public int $contract_id,
        public int $partner_id,
        public ?int $platform_plan_id,
        public ?string $platform_plan_name,
        public float $wholesale_price,
        public float $minimum_retail_price,
        public ?int $maximum_retail_discount_percent,
        public ?int $max_tenants,
        public array $allowed_modules = [],
        public array $resource_ceilings = [],
        public ?string $billing_frequency = 'monthly',
        public bool $is_operable = true,
        public ?string $starts_at = null,
        public ?string $ends_at = null,
    ) {}
}
