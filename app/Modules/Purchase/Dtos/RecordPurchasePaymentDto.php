<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class RecordPurchasePaymentDto extends Dto
{
    public function __construct(
        public readonly float $amount,
        public readonly string $payment_method,
        public readonly ?int $payment_bank_id = null,
        public readonly ?int $bank_id = null,
        public readonly ?string $reference = null,
        public readonly ?string $reference_number = null,
        public readonly ?string $notes = null,
    ) {}

    public function getBankId(): ?int
    {
        return $this->bank_id ?? $this->payment_bank_id;
    }

    public function getReference(): ?string
    {
        $ref = $this->reference_number ?? $this->reference;

        return ($ref !== null && trim($ref) !== '') ? trim($ref) : null;
    }
}
