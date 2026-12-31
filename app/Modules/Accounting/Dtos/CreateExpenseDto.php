<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateExpenseDto extends Dto
{
    public function __construct(
        public readonly string $expense_title,
        public readonly float $amount,
        public readonly ?string $category = 'general',
        public readonly ?int $warehouse_id = null,
        public readonly ?int $user_id = null,
        public readonly ?string $expense_date = null,
        public readonly ?string $details = null,
        public readonly ?string $payment_method = 'cash',
        public readonly ?int $bank_id = null,
        public readonly ?int $payment_account_id = null,
        public readonly ?string $payment_reference = null,
        public readonly ?string $payment_status = 'paid',
        public readonly ?string $attachment = null,
    ) {}
}
