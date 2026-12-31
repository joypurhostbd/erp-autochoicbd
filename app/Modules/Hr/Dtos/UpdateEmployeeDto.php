<?php

declare(strict_types=1);

namespace App\Modules\Hr\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdateEmployeeDto extends Dto
{
    public function __construct(
        public readonly ?string $first_name = null,
        public readonly ?string $last_name = null,
        public readonly ?string $employee_id = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
        public readonly ?string $position = null,
        public readonly ?string $department = null,
        public readonly ?string $hire_date = null,
        public readonly ?string $birth_date = null,
        public readonly ?string $gender = null,
        public readonly ?float $salary = null,
        public readonly ?string $employment_type = null,
        public readonly ?string $status = null,
        public readonly ?string $address = null,
        public readonly ?string $city = null,
        public readonly ?string $state = null,
        public readonly ?string $zip_code = null,
        public readonly ?string $country = null,
        public readonly ?string $emergency_contact_name = null,
        public readonly ?string $emergency_contact_phone = null,
        public readonly ?string $emergency_contact_relationship = null,
        public readonly ?string $termination_date = null,
        public readonly ?string $termination_reason = null,
        public readonly ?string $photo = null,
        public readonly ?string $notes = null,
        public readonly ?array $attributes = null,
        public readonly ?int $user_id = null,
        public readonly ?bool $create_user = false,
        public readonly ?string $user_password = null,
        public readonly ?int $role_id = null,
    ) {}

    public function onlyChanged(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
