<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ChangePartnerTenantPackageDto extends Dto
{
    public function __construct(
        public int $new_package_id,
        public ?string $notes = null,
    ) {}

    public static function fromValidated(array $data): static
    {
        return new static(
            new_package_id: (int) ($data['new_package_id'] ?? $data['package_id']),
            notes: ! empty($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
