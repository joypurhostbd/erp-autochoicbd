<?php

declare(strict_types=1);

namespace App\Modules\Crm\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateCustomerDto extends Dto
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $business_name = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
        public readonly ?string $date_of_birth = null,
        public readonly ?string $gender = null,
        public readonly ?string $address = null,
        public readonly ?string $city = null,
        public readonly ?string $state = null,
        public readonly ?string $zip_code = null,
        public readonly ?string $country = null,
        public readonly ?float $loyalty_points = null,
        public readonly ?string $loyalty_level = null,
        public readonly ?string $customer_group = null,
        public readonly ?int $assigned_user_id = null,
        public readonly ?int $assigned_employee_id = null,
        public readonly ?float $store_credit_balance = null,
        public readonly ?float $due_balance = null,
        public readonly ?float $credit_limit = null,
        public readonly ?string $payment_terms = null,
        public readonly ?string $tax_id = null,
        public readonly ?string $notes = null,
        public readonly ?bool $is_active = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
