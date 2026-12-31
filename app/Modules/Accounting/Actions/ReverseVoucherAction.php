<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\ReverseVoucherDto;
use App\Modules\Accounting\Events\VoucherReversedEvent;
use App\Modules\Accounting\Models\Voucher;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ReverseVoucherAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
            'reversal_date' => ['nullable', 'date', 'before_or_equal:today'],
            'idempotency_token' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Reverse a posted voucher by creating an offsetting reversal voucher
     * and marking the original as reversed.
     *
     * @param  Voucher  $voucher  The voucher to reverse
     * @param  ReverseVoucherDto|Request|array  $input  Reversal parameters
     * @return Voucher The newly created reversal voucher
     */
    public function run(Voucher $voucher, ReverseVoucherDto|Request|array $input): Voucher
    {
        if ($input instanceof ReverseVoucherDto) {
            $reason = $input->reason;
            $reversalDate = $input->reversal_date ?? now()->toDateString();
        } elseif ($input instanceof Request) {
            $validated = $this->validateRequest($input);
            $reason = (string) $validated['reason'];
            $reversalDate = (string) ($validated['reversal_date'] ?? now()->toDateString());
        } else {
            $reason = (string) ($input['reason'] ?? 'Voucher reversal');
            $reversalDate = (string) ($input['reversal_date'] ?? now()->toDateString());
        }

        return $this->transaction(function () use ($voucher, $reason, $reversalDate) {
            // Concurrency protection: lock the voucher row
            $locked = $this->accountingRepository->lockVoucherForUpdate($voucher->id);
            if (! $locked) {
                throw new RuntimeException('Voucher not found.');
            }

            // 1. Guard: prevent double-reversal or reversing a reversal voucher
            if ($locked->status === 'reversed' || $locked->reversal_of !== null) {
                throw new RuntimeException(
                    "Voucher #{$locked->voucher_number} has already been reversed."
                );
            }

            // 2. Validate voucher is posted
            if ($locked->status !== 'posted') {
                throw new RuntimeException(
                    "Only posted vouchers can be reversed. Current status: '{$locked->status}'."
                );
            }

            // 3. Enforce Fiscal Period Lock on Reversal Date
            if ($this->accountingRepository->isAccountingYearLocked($reversalDate)) {
                $year = $this->accountingRepository->getAccountingYearForDate($reversalDate);
                $yearName = $year?->year_name ?? 'Closed Period';
                throw new RuntimeException(
                    "Cannot reverse voucher in locked fiscal period '{$yearName}' for date {$reversalDate}."
                );
            }

            // 4. Build reversal entries: swap debit ↔ credit
            $reversalEntries = [];
            foreach ($locked->entries as $entry) {
                $reversalEntries[] = [
                    'ledger_account_id' => $entry->ledger_account_id,
                    'sub_ledger_id' => $entry->sub_ledger_id,
                    'entry_type' => $entry->entry_type === 'debit' ? 'credit' : 'debit',
                    'amount' => (string) $entry->amount,
                    'narration' => "Reversal of entry #{$entry->id}: ".($entry->narration ?? $entry->description ?? ''),
                    'reference' => "REV-{$locked->voucher_number}",
                ];
            }

            // 5. Generate reversal voucher number
            $reversalVoucherNumber = $this->accountingRepository->generateVoucherNumber(
                $locked->voucher_type
            );

            // 6. Create reversal voucher with opposite entries
            $reversalVoucherData = [
                'voucher_number' => $reversalVoucherNumber,
                'voucher_type' => $locked->voucher_type,
                'voucher_date' => $reversalDate,
                'total_amount' => $locked->total_amount,
                'narration' => "Reversal of Voucher #{$locked->voucher_number}. Reason: {$reason}",
                'reference_number' => "REV-{$locked->voucher_number}",
                'payment_mode' => $locked->payment_mode,
                'bank_account_id' => $locked->bank_account_id,
                'cash_account_id' => $locked->cash_account_id,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id(),
                'created_by' => auth()->id(),
                'reversal_of' => $locked->id,
            ];

            $reversalVoucher = $this->accountingRepository->createVoucherWithEntries(
                $reversalVoucherData,
                $reversalEntries
            );

            // 7. Mark original voucher as reversed
            $this->accountingRepository->markVoucherReversed(
                $locked,
                $reversalVoucher->id,
                auth()->id()
            );

            // 8. Dispatch event for audit trail / side effects
            event(new VoucherReversedEvent($locked->fresh(), $reversalVoucher, $reason));

            return $reversalVoucher;
        });
    }

    public function htmlResponse($data = null): RedirectResponse
    {
        /** @var Voucher $data */
        return redirect()->route('vouchers.show', $data)
            ->with('success', "Voucher reversed successfully. Reversal voucher #{$data->voucher_number} created.");
    }

    public function jsonResponse($data = null, $status = 201): JsonResponse
    {
        /** @var Voucher $data */
        return response()->json([
            'success' => true,
            'message' => "Voucher reversed successfully. Reversal voucher #{$data->voucher_number} created.",
            'data' => $data,
        ], $status);
    }
}
