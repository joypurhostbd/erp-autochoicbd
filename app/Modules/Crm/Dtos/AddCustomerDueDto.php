<?php

declare(strict_types=1);

namespace App\Modules\Crm\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class AddCustomerDueDto extends Dto
{
    public function __construct(
        public float $amount,
        public string $due_type = 'opening_due',
        public ?string $effective_date = null,
        public ?string $reference_no = null,
        public ?string $note = null,
        public string $adjustment_direction = 'increase',
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            amount: (float) ($data['amount'] ?? 0),
            due_type: (string) ($data['due_type'] ?? 'opening_due'),
            effective_date: ! empty($data['effective_date']) ? (string) $data['effective_date'] : now()->format('Y-m-d'),
            reference_no: ! empty($data['reference_no']) ? (string) $data['reference_no'] : null,
            note: ! empty($data['note']) ? (string) $data['note'] : null,
            adjustment_direction: (string) ($data['adjustment_direction'] ?? ($data['direction'] ?? 'increase')),
        );
    }

    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'due_type' => $this->due_type,
            'effective_date' => $this->effective_date,
            'reference_no' => $this->reference_no,
            'note' => $this->note,
            'adjustment_direction' => $this->adjustment_direction,
        ];
    }
}
