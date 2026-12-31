<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateSupplierDto extends Dto
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $company_name = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
        public readonly ?string $address = null,
        public readonly ?string $city = null,
        public readonly ?string $state = null,
        public readonly ?string $zip_code = null,
        public readonly ?string $country = null,
        public readonly ?string $tax_id = null,
        public readonly ?float $credit_limit = null,
        public readonly ?float $opening_balance = null,
        public readonly ?float $balance_due = null,
        public readonly ?string $notes = null,
        public readonly ?bool $is_active = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
