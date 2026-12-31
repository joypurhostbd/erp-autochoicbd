<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ReleaseWholesaleReservationDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public string $reservation_transaction_number,
        public ?string $reason = null,
        public ?string $idempotency_key = null,
        public ?array $metadata = null,
    ) {}
}
