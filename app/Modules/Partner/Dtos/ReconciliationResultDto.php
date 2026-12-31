<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ReconciliationResultDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public int $billing_account_id,
        public float $cached_balance,
        public float $calculated_balance,
        public float $drift_amount,
        public bool $is_reconciled,
        public int $total_transactions,
        public float $total_credits,
        public float $total_debits,
    ) {}
}
