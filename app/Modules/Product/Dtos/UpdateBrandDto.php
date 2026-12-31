<?php

declare(strict_types=1);

namespace App\Modules\Product\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateBrandDto extends Dto
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $slug = null,
        public readonly ?string $description = null,
        public readonly ?int $sort_order = null,
        public readonly ?bool $is_active = null,
    ) {}
}
