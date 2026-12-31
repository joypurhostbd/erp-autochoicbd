<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateSupplierDto extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $company_name = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
        public readonly ?string $address = null,
        public readonly ?string $city = null,
        public readonly ?string $state = null,
        public readonly ?string $zip_code = null,
        public readonly ?string $country = null,
        public readonly ?string $tax_id = null,
        public readonly ?float $credit_limit = 0,
        public readonly ?float $opening_balance = 0,
        public readonly ?float $balance_due = 0,
        public readonly ?string $notes = null,
        public readonly ?bool $is_active = true,
    ) {}
}
