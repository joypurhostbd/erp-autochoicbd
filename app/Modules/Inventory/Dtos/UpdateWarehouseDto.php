<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateWarehouseDto extends Dto
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $code = null,
        public readonly ?string $address = null,
        public readonly ?string $city = null,
        public readonly ?string $phone = null,
        public readonly ?string $email = null,
        public readonly ?bool $is_default = null,
        public readonly ?bool $is_active = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
