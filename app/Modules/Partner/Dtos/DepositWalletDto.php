<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class DepositWalletDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public float $amount,
        public ?string $idempotency_key = null,
        public ?string $description = null,
        public ?string $reference_type = null,
        public ?string $reference_id = null,
        public ?int $created_by = null,
        public ?array $metadata = null,
    ) {}

    public static function fromValidated(array $data, int $partnerId, ?int $createdBy = null): static
    {
        return new static(
            partner_id: $partnerId,
            amount: (float) $data['amount'],
            idempotency_key: ! empty($data['idempotency_key']) ? (string) $data['idempotency_key'] : null,
            description: ! empty($data['description']) ? (string) $data['description'] : null,
            reference_type: ! empty($data['reference_type']) ? (string) $data['reference_type'] : null,
            reference_id: ! empty($data['reference_id']) ? (string) $data['reference_id'] : null,
            created_by: $createdBy ?? (! empty($data['created_by']) ? (int) $data['created_by'] : null),
            metadata: ! empty($data['metadata']) && is_array($data['metadata']) ? $data['metadata'] : null,
        );
    }
}
