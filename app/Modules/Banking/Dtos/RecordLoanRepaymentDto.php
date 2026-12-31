<?php

declare(strict_types=1);

namespace App\Modules\Banking\Dtos;

use Illuminate\Http\Request;

class RecordLoanRepaymentDto
{
    public function __construct(
        public int $loan_id,
        public ?int $loan_installment_id,
        public float $principal_paid,
        public float $interest_paid,
        public string $payment_date,
        public string $payment_method,
        public ?int $bank_id = null,
        public ?int $warehouse_id = null,
        public ?string $notes = null,
    ) {}

    public static function fromRequest(Request $request, int $loanId): self
    {
        return new self(
            loan_id: $loanId,
            loan_installment_id: $request->filled('loan_installment_id') ? (int) $request->input('loan_installment_id') : null,
            principal_paid: (float) $request->input('principal_paid', 0),
            interest_paid: (float) $request->input('interest_paid', 0),
            payment_date: (string) $request->input('payment_date', now()->toDateString()),
            payment_method: (string) $request->input('payment_method', 'cash'),
            bank_id: $request->filled('bank_id') ? (int) $request->input('bank_id') : null,
            warehouse_id: $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null,
            notes: $request->input('notes'),
        );
    }
}
