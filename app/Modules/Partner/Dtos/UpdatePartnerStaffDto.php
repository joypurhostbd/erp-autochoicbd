<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Modules\Partner\Enums\PartnerUserRole;
use App\Ship\Abstracts\Dtos\Dto;

class UpdatePartnerStaffDto extends Dto
{
    public function __construct(
        public ?string $name = null,
        public ?string $email = null,
        public ?string $password = null,
        public ?PartnerUserRole $role = null,
        public ?bool $is_active = null,
    ) {}

    public static function fromValidated(array $data): static
    {
        $role = null;
        if (isset($data['role'])) {
            $role = $data['role'] instanceof PartnerUserRole
                ? $data['role']
                : PartnerUserRole::from((string) $data['role']);
        }

        return new static(
            name: isset($data['name']) ? (string) $data['name'] : null,
            email: isset($data['email']) ? strtolower(trim((string) $data['email'])) : null,
            password: ! empty($data['password']) ? (string) $data['password'] : null,
            role: $role,
            is_active: isset($data['is_active']) ? (bool) $data['is_active'] : null,
        );
    }
}
