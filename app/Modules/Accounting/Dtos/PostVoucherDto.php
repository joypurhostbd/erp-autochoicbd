<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class PostVoucherDto extends Dto
{
    /**
     * @param  string  $voucher_type  journal|debit|credit|contra|payment|receipt|opening_balance
     * @param  string  $voucher_date  Date string (Y-m-d)
     * @param  array  $entries  Array of entry arrays: [ledger_account_id, entry_type, amount, narration, reference, sub_ledger_id]
     * @param  string|null  $reference_type  Optional reference type (e.g., 'sale', 'purchase')
     * @param  int|null  $reference_id  Optional reference ID
     * @param  string|null  $narration  Optional narration/description
     * @param  string|null  $reference_number  Optional reference number
     * @param  string|null  $payment_mode  Optional payment mode (cash, bank, cheque, online, other)
     * @param  int|null  $bank_account_id  Optional bank account ID
     * @param  int|null  $cash_account_id  Optional cash account ID
     * @param  string|null  $notes  Optional notes
     * @param  string|null  $idempotency_token  Optional idempotency token
     */
    public function __construct(
        public readonly string $voucher_type,
        public readonly string $voucher_date,
        public readonly array $entries,
        public readonly ?string $reference_type = null,
        public readonly ?int $reference_id = null,
        public readonly ?string $narration = null,
        public readonly ?string $reference_number = null,
        public readonly ?string $payment_mode = null,
        public readonly ?int $bank_account_id = null,
        public readonly ?int $cash_account_id = null,
        public readonly ?string $notes = null,
        public readonly ?string $idempotency_token = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        $validated = method_exists($request, 'validated') ? $request->validated() : $request->all();

        return new static(
            voucher_type: (string) ($validated['voucher_type'] ?? 'journal'),
            voucher_date: (string) ($validated['voucher_date'] ?? now()->toDateString()),
            entries: (array) ($validated['entries'] ?? []),
            reference_type: isset($validated['reference_type']) ? (string) $validated['reference_type'] : null,
            reference_id: isset($validated['reference_id']) ? (int) $validated['reference_id'] : null,
            narration: isset($validated['narration']) ? (string) $validated['narration'] : null,
            reference_number: isset($validated['reference_number']) ? (string) $validated['reference_number'] : null,
            payment_mode: isset($validated['payment_mode']) ? (string) $validated['payment_mode'] : null,
            bank_account_id: isset($validated['bank_account_id']) ? (int) $validated['bank_account_id'] : null,
            cash_account_id: isset($validated['cash_account_id']) ? (int) $validated['cash_account_id'] : null,
            notes: isset($validated['notes']) ? (string) $validated['notes'] : null,
            idempotency_token: $request->header('X-Idempotency-Key') ?? ($validated['idempotency_token'] ?? null),
        );
    }
}
