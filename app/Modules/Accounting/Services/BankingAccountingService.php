<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Services;

use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Banking\Models\Bank;
use App\Modules\Banking\Models\BankTransfer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class BankingAccountingService
{
    public function postBankTransfer(BankTransfer $transfer): ?Voucher
    {
        $amount = (float) $transfer->amount;
        if ($amount <= 0) {
            return null;
        }

        $tenantId = function_exists('tenant') ? tenant('id') : ($transfer->tenant_id ?? null);

        // Ensure reference number is set
        if (empty($transfer->reference_number)) {
            $transfer->reference_number = 'TRF-'.$transfer->id.'-'.time();
            $transfer->saveQuietly();
        }

        $existing = Voucher::where('reference_number', $transfer->reference_number)
            ->where('voucher_type', 'contra')
            ->first();

        if ($existing) {
            return $existing;
        }

        $fromAccount = $this->resolveBankAccount($transfer->from_bank_id, $tenantId);
        $toAccount = $this->resolveBankAccount($transfer->to_bank_id, $tenantId);

        if (! $fromAccount || ! $toAccount) {
            Log::warning('Bank accounts could not be resolved for bank transfer', [
                'transfer_id' => $transfer->id,
            ]);

            return null;
        }

        $voucherNumber = $this->generateVoucherNumber('contra');

        $voucher = Voucher::create([
            'tenant_id' => $tenantId,
            'voucher_number' => $voucherNumber,
            'voucher_type' => 'contra',
            'voucher_date' => $transfer->transferred_at ?? now(),
            'reference_number' => $transfer->reference_number,
            'narration' => "Bank Transfer: From {$fromAccount->name} To {$toAccount->name}",
            'total_amount' => $amount,
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => Auth::id() ?? $transfer->created_by ?? 1,
            'created_by' => Auth::id() ?? $transfer->created_by ?? 1,
        ]);

        // Debit To Bank (+Asset)
        $this->createEntryAndTransaction($voucher, $toAccount, 'debit', $amount, "Received Transfer from {$fromAccount->name}", $transfer);

        // Credit From Bank (-Asset)
        $this->createEntryAndTransaction($voucher, $fromAccount, 'credit', $amount, "Transferred to {$toAccount->name}", $transfer);

        return $voucher;
    }

    public function postCashMovement(CashBankMovement $movement): ?Voucher
    {
        $amount = (float) $movement->amount;
        if ($amount <= 0) {
            return null;
        }

        // Check if this movement is already covered by another module (e.g. Capital or Loan)
        if (! empty($movement->notes) && (
            str_starts_with($movement->notes, 'Capital:') ||
            str_starts_with($movement->notes, 'Disbursed Loan:') ||
            str_starts_with($movement->notes, 'Loan Repayment:')
        )) {
            return null;
        }

        $tenantId = function_exists('tenant') ? tenant('id') : ($movement->tenant_id ?? null);

        // Ensure reference number is set
        if (empty($movement->reference_number)) {
            $movement->reference_number = strtoupper($movement->type).'-'.$movement->id.'-'.time();
            $movement->saveQuietly();
        }

        $existing = Voucher::where('reference_number', $movement->reference_number)
            ->whereIn('voucher_type', ['contra', 'journal'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $cashAccount = $this->resolveCashAccount($tenantId);
        $bankAccount = $movement->bank_id ? $this->resolveBankAccount($movement->bank_id, $tenantId) : null;

        if (! $cashAccount) {
            Log::warning('Cash account could not be resolved for cash movement', [
                'movement_id' => $movement->id,
            ]);

            return null;
        }

        $type = 'contra';
        $debitAccount = null;
        $creditAccount = null;
        $narration = $movement->notes;

        switch ($movement->type) {
            case CashBankMovement::TYPE_DEPOSIT:
                if (! $bankAccount) {
                    return null;
                }
                // Deposit: Debit Bank, Credit Cash
                $type = 'contra';
                $debitAccount = $bankAccount;
                $creditAccount = $cashAccount;
                $narration = $narration ?: "Cash Deposit to {$bankAccount->name}";
                break;

            case CashBankMovement::TYPE_WITHDRAWAL:
                if (! $bankAccount) {
                    return null;
                }
                // Withdrawal: Debit Cash, Credit Bank
                $type = 'contra';
                $debitAccount = $cashAccount;
                $creditAccount = $bankAccount;
                $narration = $narration ?: "Cash Withdrawal from {$bankAccount->name}";
                break;

            case CashBankMovement::TYPE_ADD_CASH:
                $type = 'journal';
                // Add Cash (Capital/Inflow): Debit Cash, Credit Equity/Capital
                $debitAccount = $cashAccount;
                $creditAccount = $this->resolveCapitalAccount($tenantId);
                $narration = $narration ?: 'Add Cash to store';
                break;

            case CashBankMovement::TYPE_REMOVE_CASH:
                $type = 'journal';
                // Remove Cash (Drawings/Outflow): Debit Drawings/Expense, Credit Cash
                $debitAccount = $this->resolveDrawingsAccount($tenantId);
                $creditAccount = $cashAccount;
                $narration = $narration ?: 'Remove Cash from store';
                break;
        }

        if (! $debitAccount || ! $creditAccount) {
            return null;
        }

        $voucherNumber = $this->generateVoucherNumber($type);

        $voucher = Voucher::create([
            'tenant_id' => $tenantId,
            'voucher_number' => $voucherNumber,
            'voucher_type' => $type,
            'voucher_date' => $movement->transferred_at ?? now(),
            'reference_number' => $movement->reference_number,
            'narration' => $narration,
            'total_amount' => $amount,
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => Auth::id() ?? $movement->created_by ?? 1,
            'created_by' => Auth::id() ?? $movement->created_by ?? 1,
        ]);

        $this->createEntryAndTransaction($voucher, $debitAccount, 'debit', $amount, $narration.' (Debit)', $movement);
        $this->createEntryAndTransaction($voucher, $creditAccount, 'credit', $amount, $narration.' (Credit)', $movement);

        return $voucher;
    }

    protected function createEntryAndTransaction($voucher, $account, $type, $amount, $narration, $referenceModel)
    {
        $vEntry = VoucherEntry::create([
            'tenant_id' => $voucher->tenant_id,
            'voucher_id' => $voucher->id,
            'ledger_account_id' => $account->id,
            'entry_type' => $type,
            'amount' => $amount,
            'narration' => $narration,
        ]);

        $account->updateBalance($amount, $type);

        LedgerTransaction::create([
            'tenant_id' => $voucher->tenant_id,
            'voucher_id' => $voucher->id,
            'voucher_entry_id' => $vEntry->id,
            'ledger_account_id' => $account->id,
            'transaction_date' => $voucher->voucher_date,
            'entry_type' => $type,
            'amount' => $amount,
            'balance_after' => $account->fresh()->current_balance,
            'narration' => $narration,
            'reference' => $referenceModel->reference_number ?? (string) $referenceModel->id,
            'created_by' => Auth::id() ?? $referenceModel->created_by ?? 1,
        ]);
    }

    public function resolveBankAccount($bankId, ?string $tenantId = null): ?LedgerAccount
    {
        $bank = Bank::find($bankId);
        if (! $bank) {
            return null;
        }

        $tenantId = $tenantId ?: (function_exists('tenant') ? tenant('id') : $bank->tenant_id);

        // 1. Direct link via ledger_account_id
        if (! empty($bank->ledger_account_id)) {
            $account = LedgerAccount::where('id', $bank->ledger_account_id)
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->first();
            if ($account) {
                return $account;
            }
        }

        // 2. Lookup by code (e.g. BANK001, BANK002)
        $code = ! empty($bank->code) ? $bank->code : 'BANK'.str_pad((string) $bank->id, 3, '0', STR_PAD_LEFT);

        $account = LedgerAccount::where('code', $code)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->first();

        if ($account) {
            // Update name if it's a generic placeholder
            if (in_array(strtolower($account->name), ['savings account', 'primary bank account', 'bank account', 'bank'])) {
                $accountName = $bank->name.($bank->account_number ? ' ('.$bank->account_number.')' : '');
                $account->update(['name' => $accountName]);
            }
            // Link bank to ledger account
            $bank->updateQuietly(['ledger_account_id' => $account->id]);

            return $account;
        }

        // 3. Fallback: Lookup by bank name
        $account = LedgerAccount::where('type', 'asset')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('name', $bank->name)
            ->first();

        if ($account) {
            $bank->updateQuietly(['ledger_account_id' => $account->id]);

            return $account;
        }

        // 4. Create new LedgerAccount for this bank under Bank Accounts group
        $group = AccountGroup::where('code', 'BANK')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first()
            ?? AccountGroup::where('type', 'asset')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();

        $accountName = $bank->name.($bank->account_number ? ' ('.$bank->account_number.')' : '');

        $newAccount = LedgerAccount::create([
            'tenant_id' => $tenantId,
            'account_group_id' => $group?->id,
            'name' => $accountName,
            'code' => $code,
            'type' => 'asset',
            'balance_type' => 'debit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
            'is_active' => true,
        ]);

        $bank->updateQuietly(['ledger_account_id' => $newAccount->id]);

        return $newAccount;
    }

    public function resolveCashAccount(?string $tenantId = null): ?LedgerAccount
    {
        $tenantId = $tenantId ?: (function_exists('tenant') ? tenant('id') : null);

        // 1. Primary cash account (CASH001)
        $cashAccount = LedgerAccount::getPrimaryCashAccount($tenantId);
        if ($cashAccount) {
            return $cashAccount;
        }

        // 2. Fallback to CASH001 by code
        $cashAccount = LedgerAccount::where('type', 'asset')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('code', LedgerAccount::CODE_PRIMARY_CASH)
            ->first();

        if ($cashAccount) {
            return $cashAccount;
        }

        // 3. Fallback to any account in CASH group
        $cashGroup = AccountGroup::where('code', 'CASH')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();
        if ($cashGroup) {
            return LedgerAccount::where('account_group_id', $cashGroup->id)->where('is_active', true)->first();
        }

        return null;
    }

    public function resolveCapitalAccount(?string $tenantId = null): ?LedgerAccount
    {
        $tenantId = $tenantId ?: (function_exists('tenant') ? tenant('id') : null);

        $capitalGroup = AccountGroup::where('code', 'CAPITAL')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first()
            ?? AccountGroup::where('type', 'equity')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();

        return LedgerAccount::firstOrCreate(
            ['code' => 'CAP001', 'tenant_id' => $tenantId],
            [
                'account_group_id' => $capitalGroup?->id,
                'name' => 'Owner Capital',
                'type' => 'equity',
                'balance_type' => 'credit',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ]
        );
    }

    public function resolveDrawingsAccount(?string $tenantId = null): ?LedgerAccount
    {
        $tenantId = $tenantId ?: (function_exists('tenant') ? tenant('id') : null);

        $equityGroup = AccountGroup::where('code', 'EQUITY')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first()
            ?? AccountGroup::where('type', 'equity')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();

        return LedgerAccount::firstOrCreate(
            ['code' => 'DRW001', 'tenant_id' => $tenantId],
            [
                'account_group_id' => $equityGroup?->id,
                'name' => 'Owner Drawings',
                'type' => 'equity',
                'balance_type' => 'debit',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ]
        );
    }

    /**
     * Synchronize all historical unvouched movements and transfers for a tenant.
     */
    public function syncHistoricalMovements(?string $tenantId = null): array
    {
        $tenantId = $tenantId ?: (function_exists('tenant') ? tenant('id') : null);

        // 1. Link all banks to ledger accounts
        $banks = Bank::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->get();
        foreach ($banks as $bank) {
            $this->resolveBankAccount($bank->id, $tenantId);
        }

        $vouchedTransfers = 0;
        $vouchedMovements = 0;

        // 2. Sync Bank Transfers
        $transfers = BankTransfer::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->get();
        foreach ($transfers as $transfer) {
            $voucher = $this->postBankTransfer($transfer);
            if ($voucher && $voucher->wasRecentlyCreated) {
                $vouchedTransfers++;
            }
        }

        // 3. Sync Cash Bank Movements
        $movements = CashBankMovement::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->get();
        foreach ($movements as $movement) {
            $voucher = $this->postCashMovement($movement);
            if ($voucher && $voucher->wasRecentlyCreated) {
                $vouchedMovements++;
            }
        }

        return [
            'vouched_transfers' => $vouchedTransfers,
            'vouched_movements' => $vouchedMovements,
        ];
    }

    protected function generateVoucherNumber(string $type, ?string $tenantId = null): string
    {
        $tenantId = $tenantId ?: (function_exists('tenant') ? tenant('id') : null);
        $typePrefix = strtoupper(substr($type, 0, 3));
        $datePrefix = date('Ymd');
        $fullPrefix = "{$typePrefix}-{$datePrefix}-";

        $existingNumbers = Voucher::withTrashed()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('voucher_number', 'like', "{$fullPrefix}%")
            ->pluck('voucher_number')
            ->toArray();

        $maxNumber = 0;
        foreach ($existingNumbers as $numStr) {
            $suffix = substr($numStr, strlen($fullPrefix));
            $suffix = preg_replace('/[^0-9].*$/', '', $suffix);
            $val = (int) $suffix;
            if ($val > $maxNumber) {
                $maxNumber = $val;
            }
        }

        $nextNumber = $maxNumber + 1;

        do {
            $candidate = sprintf('%s%04d', $fullPrefix, $nextNumber);
            $exists = Voucher::withTrashed()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('voucher_number', $candidate)
                ->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }
}
