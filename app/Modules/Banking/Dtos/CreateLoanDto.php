<?php

declare(strict_types=1);

namespace App\Modules\Banking\Dtos;

use Illuminate\Http\Request;

class CreateLoanDto
{
    public function __construct(
        public string $lender_name,
        public string $lender_type,
        public float $principal_amount,
        public float $interest_rate,
        public string $interest_type,
        public string $disbursed_date,
        public string $repayment_frequency,
        public int $total_installments,
        public string $deposit_type,
        public ?int $deposit_bank_id = null,
        public ?int $warehouse_id = null,
        public ?string $notes = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            lender_name: (string) $request->input('lender_name'),
            lender_type: (string) $request->input('lender_type', 'bank'),
            principal_amount: (float) $request->input('principal_amount'),
            interest_rate: (float) $request->input('interest_rate', 0),
            interest_type: (string) $request->input('interest_type', 'flat'),
            disbursed_date: (string) $request->input('disbursed_date', now()->toDateString()),
            repayment_frequency: (string) $request->input('repayment_frequency', 'monthly'),
            total_installments: (int) $request->input('total_installments', 1),
            deposit_type: (string) $request->input('deposit_type', 'bank'),
            deposit_bank_id: $request->filled('deposit_bank_id') ? (int) $request->input('deposit_bank_id') : null,
            warehouse_id: $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null,
            notes: $request->input('notes'),
        );
    }
}
