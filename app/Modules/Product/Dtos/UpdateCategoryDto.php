<?php

declare(strict_types=1);

namespace App\Modules\Product\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateCategoryDto extends Dto
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $slug = null,
        public readonly ?int $parent_id = null,
        public readonly ?string $description = null,
        public readonly ?bool $is_active = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
