<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class PurchaseReceiveDto extends Dto
{
    /**
     * @param  array<int, array{id: int, received_quantity: float, serial_imei?: string|null, batch_number?: string|null, manufacturing_date?: string|null, expiry_date?: string|null, batch_notes?: string|null}>  $items
     */
    public function __construct(
        public readonly array $items = [],
        public readonly ?string $received_date = null,
        public readonly ?string $notes = null,
        public readonly ?string $idempotency_token = null,
    ) {}
}
