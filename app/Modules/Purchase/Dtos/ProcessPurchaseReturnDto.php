<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ProcessPurchaseReturnDto extends Dto
{
    /**
     * @param  array<int, array{purchase_order_item_id: int, quantity: float, serial_imei?: string|null, batch_number?: string|null}>  $items
     */
    public function __construct(
        public readonly int|string|null $purchase_order_id = null,
        public readonly ?string $return_date = null,
        public readonly ?string $reason = null,
        public readonly array $items = [],
        public readonly ?float $refund_amount = null,
        public readonly ?string $refund_method = null,
        public readonly ?string $refund_date = null,
        public readonly ?string $refund_notes = null,
        public readonly ?string $refund_reference = null,
        public readonly ?string $idempotency_token = null,
    ) {}
}
