<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Ship\Abstracts\Dtos\Dto;

class AdjustWalletBalanceDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public float $amount,
        public WalletTransactionDirection $direction,
        public string $reason,
        public ?string $idempotency_key = null,
        public ?int $created_by = null,
        public ?array $metadata = null,
    ) {}

    public static function fromValidated(array $data, int $partnerId, ?int $createdBy = null): static
    {
        $direction = is_string($data['direction'])
            ? WalletTransactionDirection::from($data['direction'])
            : $data['direction'];

        return new static(
            partner_id: $partnerId,
            amount: (float) $data['amount'],
            direction: $direction,
            reason: (string) $data['reason'],
            idempotency_key: ! empty($data['idempotency_key']) ? (string) $data['idempotency_key'] : null,
            created_by: $createdBy ?? (! empty($data['created_by']) ? (int) $data['created_by'] : null),
            metadata: ! empty($data['metadata']) && is_array($data['metadata']) ? $data['metadata'] : null,
        );
    }
}
