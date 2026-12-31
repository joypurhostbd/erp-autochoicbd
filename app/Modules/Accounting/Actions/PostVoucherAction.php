<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\PostVoucherDto;
use App\Modules\Accounting\Events\VoucherPostedEvent;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PostVoucherAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function rules(): array
    {
        return [
            'voucher_type' => 'required|string|in:journal,payment,receipt,contra,opening_balance,debit,credit',
            'voucher_date' => 'required|date',
            'narration' => 'nullable|string',
            'reference_number' => 'nullable|string|max:100',
            'payment_mode' => 'nullable|string|in:cash,bank,cheque,online,other',
            'bank_account_id' => 'nullable|integer|exists:ledger_accounts,id',
            'cash_account_id' => 'nullable|integer|exists:ledger_accounts,id',
            'notes' => 'nullable|string',
            'entries' => 'required|array|min:2',
            'entries.*.ledger_account_id' => 'required|integer|exists:ledger_accounts,id',
            'entries.*.sub_ledger_id' => 'nullable|integer|exists:sub_ledgers,id',
            'entries.*.entry_type' => 'required|string|in:debit,credit',
            'entries.*.amount' => 'required|numeric|min:0.01',
            'entries.*.narration' => 'nullable|string',
            'entries.*.description' => 'nullable|string',
            'entries.*.reference' => 'nullable|string',
            'idempotency_token' => 'nullable|string|max:255',
        ];
    }

    public function run(PostVoucherDto|Request|array $input): Voucher
    {
        if ($input instanceof PostVoucherDto) {
            $data = [
                'voucher_type' => $input->voucher_type,
                'voucher_date' => $input->voucher_date,
                'entries' => $input->entries,
                'reference_type' => $input->reference_type,
                'reference_id' => $input->reference_id,
                'narration' => $input->narration,
                'reference_number' => $input->reference_number,
                'payment_mode' => $input->payment_mode,
                'bank_account_id' => $input->bank_account_id,
                'cash_account_id' => $input->cash_account_id,
                'notes' => $input->notes,
                'idempotency_token' => $input->idempotency_token,
            ];
        } elseif ($input instanceof Request) {
            $data = $this->validateRequest($input);
        } else {
            $data = $input;
        }

        // 0. Check Idempotency Token
        if (! empty($data['idempotency_token'])) {
            $existing = $this->accountingRepository->findVoucherByToken($data['idempotency_token']);
            if ($existing) {
                return $existing->loadMissing(['entries.ledgerAccount']);
            }
        }

        // 1. Validate line entries & calculate exact cent totals
        $entries = $data['entries'] ?? [];
        if (count($entries) < 2) {
            throw new RuntimeException('A valid voucher must contain at least 2 journal lines.');
        }

        $totalDebitCents = 0;
        $totalCreditCents = 0;

        foreach ($entries as $entry) {
            $amountFloat = (float) ($entry['amount'] ?? 0);
            if ($amountFloat <= 0) {
                throw new RuntimeException('Invalid line amount: each entry amount must be greater than zero.');
            }

            $amountCents = (int) round($amountFloat * 100);
            $entryType = $entry['entry_type'] ?? '';

            if ($entryType === 'debit') {
                $totalDebitCents += $amountCents;
            } elseif ($entryType === 'credit') {
                $totalCreditCents += $amountCents;
            } else {
                throw new RuntimeException("Invalid entry type '{$entryType}': must be either 'debit' or 'credit'.");
            }
        }

        // 2. Enforce Debit = Credit Invariant in exact cents
        if ($totalDebitCents === 0 || $totalDebitCents !== $totalCreditCents) {
            $debitFormatted = number_format($totalDebitCents / 100, 2, '.', '');
            $creditFormatted = number_format($totalCreditCents / 100, 2, '.', '');
            throw new RuntimeException(
                "Accounting integrity violation: Total Debit ({$debitFormatted}) does not equal Total Credit ({$creditFormatted})."
            );
        }

        // 3. Enforce Fiscal Period Lock
        $voucherDate = (string) $data['voucher_date'];
        if ($this->accountingRepository->isAccountingYearLocked($voucherDate)) {
            $year = $this->accountingRepository->getAccountingYearForDate($voucherDate);
            $yearName = $year?->year_name ?? 'Closed Period';
            throw new RuntimeException(
                "Cannot post voucher to locked fiscal period '{$yearName}' for date {$voucherDate}."
            );
        }

        // 4. Validate Account Tenant Scope and Active Status
        $currentTenant = function_exists('tenant') ? tenant('id') : null;
        foreach ($entries as $entry) {
            $accountId = $entry['ledger_account_id'];
            $account = $this->accountingRepository->findAccountById($accountId);
            if (! $account) {
                throw new RuntimeException("Ledger account ID {$accountId} not found.");
            }
            if ($currentTenant !== null && $account->tenant_id !== $currentTenant) {
                throw new RuntimeException("Ledger account ID {$accountId} does not belong to the active tenant.");
            }
            if (! $account->is_active) {
                throw new RuntimeException("Ledger account '{$account->name}' ({$account->code}) is inactive and cannot be used for posting.");
            }
        }

        $totalAmount = number_format($totalDebitCents / 100, 2, '.', '');

        // 5. Execute transactional posting
        return $this->transaction(function () use ($data, $totalAmount) {
            $voucherNumber = $this->accountingRepository->generateVoucherNumber($data['voucher_type']);

            $voucherData = [
                'voucher_number' => $voucherNumber,
                'voucher_type' => $data['voucher_type'],
                'voucher_date' => $data['voucher_date'],
                'total_amount' => $totalAmount,
                'narration' => $data['narration'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'payment_mode' => $data['payment_mode'] ?? null,
                'bank_account_id' => $data['bank_account_id'] ?? null,
                'cash_account_id' => $data['cash_account_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id(),
                'created_by' => auth()->id(),
            ];

            if (! empty($data['idempotency_token'])) {
                $voucherData['idempotency_token'] = $data['idempotency_token'];
            }

            $voucher = $this->accountingRepository->createVoucherWithEntries($voucherData, $data['entries']);

            event(new VoucherPostedEvent($voucher));

            return $voucher;
        });
    }

    /**
     * Post an existing draft voucher to the ledger.
     */
    public function postDraft(Voucher $voucher): Voucher
    {
        return $this->transaction(function () use ($voucher) {
            $locked = $this->accountingRepository->lockVoucherForUpdate($voucher->id);
            if (! $locked) {
                throw new RuntimeException('Voucher not found.');
            }

            if ($locked->status !== 'draft') {
                throw new RuntimeException("Only draft vouchers can be posted. Current status: '{$locked->status}'.");
            }

            $voucherDate = $locked->voucher_date ? $locked->voucher_date->toDateString() : now()->toDateString();
            if ($this->accountingRepository->isAccountingYearLocked($voucherDate)) {
                $year = $this->accountingRepository->getAccountingYearForDate($voucherDate);
                $yearName = $year?->year_name ?? 'Closed Period';
                throw new RuntimeException(
                    "Cannot post voucher to locked fiscal period '{$yearName}' for date {$voucherDate}."
                );
            }

            $entries = $locked->entries;
            if ($entries->count() < 2) {
                throw new RuntimeException('A valid voucher must contain at least 2 journal lines.');
            }

            $totalDebitCents = 0;
            $totalCreditCents = 0;
            $currentTenant = function_exists('tenant') ? tenant('id') : null;

            foreach ($entries as $entry) {
                $amountFloat = (float) $entry->amount;
                if ($amountFloat <= 0) {
                    throw new RuntimeException('Invalid line amount: each entry amount must be greater than zero.');
                }

                $amountCents = (int) round($amountFloat * 100);
                if ($entry->entry_type === 'debit') {
                    $totalDebitCents += $amountCents;
                } elseif ($entry->entry_type === 'credit') {
                    $totalCreditCents += $amountCents;
                }

                $account = $this->accountingRepository->findAccountById($entry->ledger_account_id);
                if (! $account) {
                    throw new RuntimeException("Ledger account ID {$entry->ledger_account_id} not found.");
                }
                if ($currentTenant !== null && $account->tenant_id !== $currentTenant) {
                    throw new RuntimeException("Ledger account ID {$entry->ledger_account_id} does not belong to active tenant.");
                }
                if (! $account->is_active) {
                    throw new RuntimeException("Ledger account '{$account->name}' is inactive.");
                }
            }

            if ($totalDebitCents === 0 || $totalDebitCents !== $totalCreditCents) {
                throw new RuntimeException('Accounting integrity violation: Total Debit does not equal Total Credit.');
            }

            $postedVoucher = $this->accountingRepository->postDraftVoucher($locked, auth()->id());

            event(new VoucherPostedEvent($postedVoucher));

            return $postedVoucher;
        });
    }

    public function htmlResponse($data = null): RedirectResponse
    {
        /** @var Voucher $data */
        return redirect()->route('vouchers.show', $data)
            ->with('success', "Voucher #{$data->voucher_number} posted successfully.");
    }

    public function jsonResponse($data = null, $status = 201): JsonResponse
    {
        /** @var Voucher $data */
        return response()->json([
            'success' => true,
            'message' => "Voucher #{$data->voucher_number} posted successfully.",
            'data' => $data,
        ], $status);
    }
}
