<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateWarehouseDto extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $code = null,
        public readonly ?string $address = null,
        public readonly ?string $city = null,
        public readonly ?string $phone = null,
        public readonly ?string $email = null,
        public readonly ?bool $is_default = false,
        public readonly ?bool $is_active = true,
    ) {}
}
