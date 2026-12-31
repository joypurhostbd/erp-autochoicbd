<?php

declare(strict_types=1);

namespace App\Modules\Product\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateBrandDto extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $slug = null,
        public readonly ?string $description = null,
        public readonly ?int $sort_order = 0,
        public readonly ?bool $is_active = true,
    ) {}
}
