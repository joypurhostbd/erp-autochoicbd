<?php

declare(strict_types=1);

namespace App\Modules\Crm\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class PayCustomerDueDto extends Dto
{
    public function __construct(
        public readonly float $amount,
        public readonly ?string $payment_method = 'cash',
        public readonly ?string $note = null,
        public readonly ?int $payment_bank_id = null,
        public readonly string $due_type = 'invoice_due',
        public readonly float $settlement_adjustment = 0.00,
        public readonly array $payments = [],
    ) {}

    public static function fromArray(array $data): static
    {
        $method = $data['payment_method'] ?? $data['method'] ?? 'cash';
        $bankId = isset($data['payment_bank_id']) ? (int) $data['payment_bank_id'] : null;

        if (preg_match('/^bank_(\d+)$/', (string) $method, $m)) {
            $method = 'bank';
            $bankId = (int) $m[1];
        }

        $dueType = $data['due_type'] ?? $data['allocation_type'] ?? 'invoice_due';

        return new static(
            amount: (float) ($data['amount'] ?? 0.0),
            payment_method: $method,
            note: $data['note'] ?? $data['notes'] ?? null,
            payment_bank_id: $bankId,
            due_type: in_array($dueType, ['smart_all', 'invoice_due', 'opening_due'], true) ? $dueType : 'smart_all',
            settlement_adjustment: max(0.0, (float) ($data['settlement_adjustment'] ?? 0.0)),
            payments: (array) ($data['payments'] ?? []),
        );
    }
}
