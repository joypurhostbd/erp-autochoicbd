<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class UpdatePartnerTenantDto extends Dto
{
    public function __construct(
        public ?string $contact_email = null,
        public ?string $contact_phone = null,
        public ?string $notes = null,
        public ?int $storage_destination_id = null,
    ) {}

    public static function fromValidated(array $data): static
    {
        return new static(
            contact_email: ! empty($data['contact_email']) ? (string) $data['contact_email'] : null,
            contact_phone: ! empty($data['contact_phone']) ? (string) $data['contact_phone'] : null,
            notes: array_key_exists('notes', $data) ? ($data['notes'] !== null ? (string) $data['notes'] : null) : null,
            storage_destination_id: array_key_exists('storage_destination_id', $data) ? ($data['storage_destination_id'] !== null ? (int) $data['storage_destination_id'] : null) : null,
        );
    }
}
