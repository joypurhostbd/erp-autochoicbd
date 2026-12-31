<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Modules\Partner\Enums\PartnerUserRole;
use App\Ship\Abstracts\Dtos\Dto;

class CreatePartnerStaffDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public string $name,
        public string $email,
        public string $password,
        public PartnerUserRole $role = PartnerUserRole::PARTNER_ADMIN,
        public bool $is_active = true,
    ) {}

    public static function fromValidated(array $data, int $partnerId): static
    {
        $role = $data['role'] instanceof PartnerUserRole
            ? $data['role']
            : PartnerUserRole::from((string) ($data['role'] ?? PartnerUserRole::PARTNER_ADMIN->value));

        return new static(
            partner_id: $partnerId,
            name: (string) $data['name'],
            email: strtolower(trim((string) $data['email'])),
            password: (string) $data['password'],
            role: $role,
            is_active: isset($data['is_active']) ? (bool) $data['is_active'] : true,
        );
    }
}
