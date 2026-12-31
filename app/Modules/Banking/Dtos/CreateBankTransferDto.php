<?php

declare(strict_types=1);

namespace App\Modules\Banking\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateBankTransferDto extends Dto
{
    public function __construct(
        public readonly int $from_bank_id,
        public readonly int $to_bank_id,
        public readonly float $amount,
        public readonly ?string $transferred_at = null,
        public readonly ?string $reference_number = null,
        public readonly ?string $notes = null,
    ) {}
}
