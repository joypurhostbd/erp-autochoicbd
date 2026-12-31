<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Services;

use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Banking\Models\Bank;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\EmployeeActivityLog;
use App\Modules\Hr\Models\EmployeeCommission;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ExpenseAccountingService
{
    public function postExpense(Expense $expense): ?Voucher
    {
        $amount = (float) $expense->amount;
        if ($amount <= 0) {
            return null;
        }

        $tenantId = function_exists('tenant') ? tenant('id') : ($expense->tenant_id ?? null);

        // Check if voucher already exists for this expense
        $existing = Voucher::where('reference_number', $expense->expense_number)
            ->where('voucher_type', 'payment')
            ->first();

        if ($existing) {
            return $existing;
        }

        // 1. Resolve Expense Category Account (Debit: Expense)
        $expenseAccount = $this->resolveExpenseAccount($expense, $tenantId);

        // 2. Resolve Cash/Bank Account (Credit: Asset)
        $paymentAccount = $this->resolvePaymentAccount($expense, $tenantId);

        if (! $expenseAccount || ! $paymentAccount) {
            Log::warning('Ledger accounts could not be resolved for expense posting', [
                'expense_id' => $expense->id,
                'tenant_id' => $tenantId,
            ]);

            return null;
        }

        $voucherNumber = $this->generateVoucherNumber('payment');

        $methodLabel = ucfirst(str_replace('_', ' ', $expense->payment_method ?? 'cash'));
        $refText = $expense->payment_reference ? " (Ref: {$expense->payment_reference})" : '';
        $narration = "Expense: {$expense->expense_title}".($expense->category ? " ({$expense->category})" : '')." - {$methodLabel}{$refText}";

        $voucher = Voucher::create([
            'tenant_id' => $tenantId,
            'voucher_number' => $voucherNumber,
            'voucher_type' => 'payment',
            'voucher_date' => $expense->expense_date ?? now(),
            'reference_number' => $expense->expense_number,
            'narration' => $narration,
            'total_amount' => $amount,
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => Auth::id() ?? ($expense->created_by ?? 1),
        ]);

        // Entry 1: Debit Expense Account (+Expense)
        $vEntry1 = VoucherEntry::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'ledger_account_id' => $expenseAccount->id,
            'entry_type' => 'debit',
            'amount' => $amount,
            'narration' => "Expense Debit: {$expense->expense_title}",
        ]);
        $expenseAccount->updateBalance($amount, 'debit');
        LedgerTransaction::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'voucher_entry_id' => $vEntry1->id,
            'ledger_account_id' => $expenseAccount->id,
            'transaction_date' => $expense->expense_date ?? now(),
            'entry_type' => 'debit',
            'amount' => $amount,
            'balance_after' => $expenseAccount->fresh()->current_balance,
            'narration' => "Expense: {$expense->expense_title}",
            'reference' => $expense->expense_number,
            'created_by' => Auth::id() ?? ($expense->created_by ?? 1),
        ]);

        // Entry 2: Credit Payment Account (-Asset) or Payable Account (+Liability if Due)
        $isDue = ($expense->payment_status === 'due');
        $creditNarration = $isDue
            ? "Accrued Expense Payable: {$expense->expense_title} (Due)"
            : "Paid for Expense: {$expense->expense_title} via {$methodLabel}";

        $vEntry2 = VoucherEntry::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'ledger_account_id' => $paymentAccount->id,
            'entry_type' => 'credit',
            'amount' => $amount,
            'narration' => $creditNarration,
        ]);
        $paymentAccount->updateBalance($amount, 'credit');
        LedgerTransaction::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'voucher_entry_id' => $vEntry2->id,
            'ledger_account_id' => $paymentAccount->id,
            'transaction_date' => $expense->expense_date ?? now(),
            'entry_type' => 'credit',
            'amount' => $amount,
            'balance_after' => $paymentAccount->fresh()->current_balance,
            'narration' => $isDue ? "Expense Accrual: {$expense->expense_title}" : "Expense Payment: {$expense->expense_title} via {$methodLabel}",
            'reference' => $expense->expense_number,
            'created_by' => Auth::id() ?? ($expense->created_by ?? 1),
        ]);

        return $voucher;
    }

    public function reverseExpense(Expense $expense): void
    {
        $voucher = Voucher::where('reference_number', $expense->expense_number)
            ->where('voucher_type', 'payment')
            ->first();

        if (! $voucher) {
            return;
        }

        $this->reverseExpenseVoucher($voucher);
    }

    public function reverseExpenseVoucher(Voucher $voucher): void
    {
        // Reverse entries balances
        foreach ($voucher->entries as $entry) {
            $reversedType = $entry->entry_type === 'debit' ? 'credit' : 'debit';
            $acc = $entry->ledgerAccount;
            if ($acc) {
                $acc->updateBalance((float) $entry->amount, $reversedType);
            }
        }

        // Clean up transactions and entries
        LedgerTransaction::where('voucher_id', $voucher->id)->delete();
        $voucher->entries()->delete();
        $voucher->delete();
    }

    protected function resolveExpenseAccount(Expense $expense, ?string $tenantId): ?LedgerAccount
    {
        // 1. Direct link to LedgerAccount from ExpenseCategory model
        if ($expense->categoryModel && $expense->categoryModel->ledger_account_id) {
            $linkedAccount = LedgerAccount::where('id', $expense->categoryModel->ledger_account_id)
                ->where('is_active', true)
                ->first();
            if ($linkedAccount) {
                return $linkedAccount;
            }
        }

        $catModel = ExpenseCategory::where('name', $expense->category)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->first();
        if ($catModel && $catModel->ledger_account_id) {
            $linkedAccount = LedgerAccount::where('id', $catModel->ledger_account_id)
                ->where('is_active', true)
                ->first();
            if ($linkedAccount) {
                return $linkedAccount;
            }
        }

        $categoryName = trim((string) ($expense->category ?: 'General Expenses'));

        // 2. Match existing ledger account by name or code
        $account = LedgerAccount::where('type', 'expense')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where(function ($q) use ($categoryName) {
                $q->whereRaw('LOWER(name) = ?', [strtolower($categoryName)])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%'.strtolower($categoryName).'%']);
            })
            ->where('is_active', true)
            ->first();

        if ($account) {
            return $account;
        }

        // 3. Find or create Operating Expenses Group
        $groupId = $catModel?->account_group_id;
        $group = $groupId ? AccountGroup::find($groupId) : null;

        if (! $group) {
            $group = AccountGroup::where(function ($q) {
                $q->where('code', 'OP_EXPENSE')
                    ->orWhere('type', 'expense');
            })->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();
        }

        if (! $group) {
            $group = AccountGroup::firstOrCreate(
                ['code' => 'OP_EXPENSE', 'tenant_id' => $tenantId],
                [
                    'name' => 'Operating Expenses',
                    'type' => 'expense',
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 40,
                ]
            );
        }

        $codePrefix = 'EXP_'.strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $categoryName), 0, 6));
        if (strlen($codePrefix) < 5) {
            $codePrefix = 'EXP_GEN';
        }
        $code = $codePrefix.'001';

        // Ensure code uniqueness
        $count = LedgerAccount::where('code', 'like', "{$codePrefix}%")
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->count();
        if ($count > 0) {
            $code = $codePrefix.sprintf('%03d', $count + 1);
        }

        $newAccount = LedgerAccount::create([
            'tenant_id' => $tenantId,
            'account_group_id' => $group->id,
            'name' => ucwords(str_replace('_', ' ', $categoryName)),
            'code' => $code,
            'type' => 'expense',
            'balance_type' => 'debit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
            'is_active' => true,
            'is_system' => false,
            'sort_order' => 50,
        ]);

        if ($catModel && ! $catModel->ledger_account_id) {
            $catModel->update(['ledger_account_id' => $newAccount->id]);
        }

        return $newAccount;
    }

    public function resolvePaymentAccount(Expense $expense, ?string $tenantId): ?LedgerAccount
    {
        // 0. If payment status is due / unpaid, resolve to Accrued Expenses / Payable liability account
        if ($expense->payment_status === 'due') {
            $payableAccount = LedgerAccount::where('type', 'liability')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where(function ($q) {
                    $q->where('code', 'ACC_EXP_PAY')
                        ->orWhere('code', 'PAY001')
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%accrued%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%payable%']);
                })
                ->where('is_active', true)
                ->first();

            if (! $payableAccount) {
                $liabGroup = AccountGroup::where('code', 'PAYABLE')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first()
                    ?? AccountGroup::where('code', 'CUR_LIABILITY')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first()
                    ?? AccountGroup::where('type', 'liability')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();

                $payableAccount = LedgerAccount::firstOrCreate(
                    ['code' => 'ACC_EXP_PAY', 'tenant_id' => $tenantId],
                    [
                        'account_group_id' => $liabGroup?->id,
                        'name' => 'Accrued Expenses Payable',
                        'type' => 'liability',
                        'balance_type' => 'credit',
                        'opening_balance' => 0,
                        'current_balance' => 0,
                        'is_active' => true,
                    ]
                );
            }

            return $payableAccount;
        }

        // 1. Explicit Ledger Account specified
        if ($expense->payment_account_id) {
            $acc = LedgerAccount::where('id', $expense->payment_account_id)
                ->where('is_active', true)
                ->first();
            if ($acc) {
                return $acc;
            }
        }

        return $this->resolveAccountByMethod(
            $expense->payment_method ?? 'cash',
            $expense->bank_id ? (int) $expense->bank_id : null,
            $tenantId
        );
    }

    public function resolveAccountByMethod(string $method, ?int $bankId = null, ?string $tenantId = null): ?LedgerAccount
    {
        $method = strtolower(trim($method));

        // 1. Mobile Banking (bKash, Nagad, Rocket)
        if (in_array($method, ['bkash', 'nagad', 'rocket', 'mobile_banking'])) {
            $mobileAcc = LedgerAccount::where('type', 'asset')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where(function ($q) use ($method) {
                    $q->where('code', 'MBANK001')
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%'.$method.'%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%mobile%']);
                })
                ->where('is_active', true)
                ->first();

            if ($mobileAcc) {
                return $mobileAcc;
            }
        }

        // 2. Bank Payment (Bank Account or specific bank)
        if (in_array($method, ['bank', 'bank_transfer', 'cheque', 'card']) || $bankId) {
            if ($bankId) {
                $bank = Bank::find($bankId);
                if ($bank) {
                    $code = 'BANK'.str_pad((string) $bank->id, 3, '0', STR_PAD_LEFT);
                    $acc = LedgerAccount::where('code', $code)
                        ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                        ->first();
                    if ($acc) {
                        return $acc;
                    }
                }
            }

            // Fallback to general Bank Account
            $bankAcc = LedgerAccount::where('type', 'asset')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where(function ($q) {
                    $q->where('code', 'BANK001')
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%bank%']);
                })
                ->where('is_active', true)
                ->first();

            if ($bankAcc) {
                return $bankAcc;
            }
        }

        // 3. Petty Cash Payment
        if ($method === 'petty_cash') {
            $petty = LedgerAccount::getPettyCashAccount($tenantId);
            if ($petty) {
                return $petty;
            }
        }

        // 4. Default to Main Cash Account
        $cashAccount = LedgerAccount::getPrimaryCashAccount($tenantId);

        if (! $cashAccount) {
            $assetGroup = AccountGroup::where('code', 'CASH')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first()
                ?? AccountGroup::where('type', 'asset')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();

            $cashAccount = LedgerAccount::firstOrCreate(
                ['code' => 'CASH001', 'tenant_id' => $tenantId],
                [
                    'account_group_id' => $assetGroup?->id,
                    'name' => 'Main Cash Account',
                    'type' => 'asset',
                    'balance_type' => 'debit',
                    'opening_balance' => 0,
                    'current_balance' => 0,
                    'is_active' => true,
                ]
            );
        }

        return $cashAccount;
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

    public function postHrCommissionPayment(EmployeeCommission $commission): ?Voucher
    {
        $amount = (float) $commission->amount;
        if ($amount <= 0) {
            return null;
        }

        $tenantId = function_exists('tenant') ? tenant('id') : ($commission->tenant_id ?? null);

        $existing = Voucher::where('reference_number', 'COMM-'.$commission->id)
            ->where('voucher_type', 'payment')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->first();

        if ($existing) {
            return $existing;
        }

        // Commission Expense Account (Debit)
        $expenseGroup = AccountGroup::where(function ($q) {
            $q->where('code', 'OP_EXPENSE')
                ->orWhere('type', 'expense');
        })->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();

        if (! $expenseGroup) {
            $expenseGroup = AccountGroup::firstOrCreate(
                ['code' => 'OP_EXPENSE', 'tenant_id' => $tenantId],
                [
                    'name' => 'Operating Expenses',
                    'type' => 'expense',
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 40,
                ]
            );
        }

        $expenseAccount = LedgerAccount::firstOrCreate(
            ['code' => 'EXP_COMM001', 'tenant_id' => $tenantId],
            [
                'account_group_id' => $expenseGroup->id,
                'name' => 'Staff Commission Expense',
                'type' => 'expense',
                'balance_type' => 'debit',
                'opening_balance' => 0.00,
                'current_balance' => 0.00,
                'is_active' => true,
            ]
        );

        // Credit Payment Account (Credit) resolved dynamically
        $paymentAccount = $this->resolveAccountByMethod(
            $commission->payment_method ?? 'cash',
            $commission->payment_bank_id ? (int) $commission->payment_bank_id : null,
            $tenantId
        );

        if (! $expenseAccount || ! $paymentAccount) {
            return null;
        }

        $voucherNumber = $this->generateVoucherNumber('payment');
        $reference = 'COMM-'.$commission->id;
        $employeeName = $commission->employee?->full_name ?? ($commission->employee?->first_name.' '.$commission->employee?->last_name);
        $refText = ! empty($commission->payment_reference) ? " (Ref: {$commission->payment_reference})" : '';
        $narration = "Staff Commission Payment: {$employeeName} - {$orderInfo}{$refText}";

        $voucher = Voucher::create([
            'tenant_id' => $tenantId,
            'voucher_number' => $voucherNumber,
            'voucher_type' => 'payment',
            'voucher_date' => now(),
            'reference_number' => $reference,
            'narration' => $narration,
            'total_amount' => $amount,
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => Auth::id() ?? ($commission->paid_by ?? 1),
        ]);

        // Debit Expense Account (+Expense)
        $vEntry1 = VoucherEntry::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'ledger_account_id' => $expenseAccount->id,
            'entry_type' => 'debit',
            'amount' => $amount,
            'narration' => $narration,
        ]);
        $expenseAccount->updateBalance($amount, 'debit');
        LedgerTransaction::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'voucher_entry_id' => $vEntry1->id,
            'ledger_account_id' => $expenseAccount->id,
            'transaction_date' => now(),
            'entry_type' => 'debit',
            'amount' => $amount,
            'balance_after' => $expenseAccount->fresh()->current_balance,
            'narration' => $narration,
            'reference' => $reference,
            'created_by' => Auth::id() ?? ($commission->paid_by ?? 1),
        ]);

        // Credit Payment Account (-Asset)
        $vEntry2 = VoucherEntry::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'ledger_account_id' => $paymentAccount->id,
            'entry_type' => 'credit',
            'amount' => $amount,
            'narration' => $narration,
        ]);
        $paymentAccount->updateBalance($amount, 'credit');
        LedgerTransaction::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'voucher_entry_id' => $vEntry2->id,
            'ledger_account_id' => $paymentAccount->id,
            'transaction_date' => now(),
            'entry_type' => 'credit',
            'amount' => $amount,
            'balance_after' => $paymentAccount->fresh()->current_balance,
            'narration' => $narration,
            'reference' => $reference,
            'created_by' => Auth::id() ?? ($commission->paid_by ?? 1),
        ]);

        // Synchronize Centralized Expense Record
        Expense::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'expense_number' => 'EXP-COMM-'.$commission->id,
            ],
            [
                'expense_date' => $commission->paid_at ? Carbon::parse($commission->paid_at)->toDateString() : now()->toDateString(),
                'ledger_account_id' => $expenseAccount->id,
                'category' => 'Staff Commissions',
                'vendor_name' => $employeeName,
                'amount' => $amount,
                'payment_method' => $commission->payment_method ?? 'cash',
                'bank_id' => $commission->payment_bank_id ? (int) $commission->payment_bank_id : null,
                'payment_account_id' => $paymentAccount->id,
                'payment_reference' => $commission->payment_reference ?? $reference,
                'status' => 'paid',
                'payment_status' => 'paid',
                'paid_amount' => $amount,
                'due_amount' => 0.00,
                'description' => $narration,
                'created_by' => Auth::id() ?? ($commission->paid_by ?? 1),
            ]
        );

        return $voucher;
    }

    public function postHrSalaryPayment(
        Employee $employee,
        float $amount,
        string $monthYear,
        string $paymentMethod = 'cash',
        ?int $bankId = null,
        ?string $notes = null
    ): ?Voucher {
        if ($amount <= 0) {
            return null;
        }

        $tenantId = function_exists('tenant') ? tenant('id') : ($employee->tenant_id ?? null);
        $reference = 'SAL-EMP'.$employee->id.'-'.$monthYear;

        // Prevent duplicate salary payment voucher for the same employee and month
        $existing = Voucher::where('reference_number', $reference)
            ->where('voucher_type', 'payment')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->first();

        if ($existing) {
            return $existing;
        }

        // Staff Salary Expense Account (Debit)
        $expenseGroup = AccountGroup::where(function ($q) {
            $q->where('code', 'OP_EXPENSE')
                ->orWhere('type', 'expense');
        })->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();

        if (! $expenseGroup) {
            $expenseGroup = AccountGroup::firstOrCreate(
                ['code' => 'OP_EXPENSE', 'tenant_id' => $tenantId],
                [
                    'name' => 'Operating Expenses',
                    'type' => 'expense',
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 40,
                ]
            );
        }

        $expenseAccount = LedgerAccount::firstOrCreate(
            ['code' => 'EXP_SAL001', 'tenant_id' => $tenantId],
            [
                'account_group_id' => $expenseGroup->id,
                'name' => 'Staff Salaries & Wages Expense',
                'type' => 'expense',
                'balance_type' => 'debit',
                'opening_balance' => 0.00,
                'current_balance' => 0.00,
                'is_active' => true,
            ]
        );

        // Resolve Credit Payment Account (Credit)
        $paymentAccount = $this->resolveAccountByMethod($paymentMethod, $bankId, $tenantId);

        if (! $expenseAccount || ! $paymentAccount) {
            return null;
        }

        $voucherNumber = $this->generateVoucherNumber('payment');
        $employeeName = $employee->full_name;
        $narration = "Staff Salary Payment ({$monthYear}): {$employeeName}".($notes ? " - {$notes}" : '');

        $voucher = Voucher::create([
            'tenant_id' => $tenantId,
            'voucher_number' => $voucherNumber,
            'voucher_type' => 'payment',
            'voucher_date' => now(),
            'reference_number' => $reference,
            'narration' => $narration,
            'total_amount' => $amount,
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => Auth::id() ?? ($employee->user_id ?? 1),
        ]);

        // Debit Salary Expense Account (+Expense)
        $vEntry1 = VoucherEntry::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'ledger_account_id' => $expenseAccount->id,
            'entry_type' => 'debit',
            'amount' => $amount,
            'narration' => $narration,
        ]);
        $expenseAccount->updateBalance($amount, 'debit');
        LedgerTransaction::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'voucher_entry_id' => $vEntry1->id,
            'ledger_account_id' => $expenseAccount->id,
            'transaction_date' => now(),
            'entry_type' => 'debit',
            'amount' => $amount,
            'balance_after' => $expenseAccount->fresh()->current_balance,
            'narration' => $narration,
            'reference' => $reference,
            'created_by' => Auth::id() ?? ($employee->user_id ?? 1),
        ]);

        // Credit Payment Account (-Asset)
        $vEntry2 = VoucherEntry::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'ledger_account_id' => $paymentAccount->id,
            'entry_type' => 'credit',
            'amount' => $amount,
            'narration' => $narration,
        ]);
        $paymentAccount->updateBalance($amount, 'credit');
        LedgerTransaction::create([
            'tenant_id' => $tenantId,
            'voucher_id' => $voucher->id,
            'voucher_entry_id' => $vEntry2->id,
            'ledger_account_id' => $paymentAccount->id,
            'transaction_date' => now(),
            'entry_type' => 'credit',
            'amount' => $amount,
            'balance_after' => $paymentAccount->fresh()->current_balance,
            'narration' => $narration,
            'reference' => $reference,
            'created_by' => Auth::id() ?? ($employee->user_id ?? 1),
        ]);

        // Log in employee activity
        EmployeeActivityLog::log(
            $employee->id,
            'salary_paid',
            'Salary of '.number_format($amount, 2)." for {$monthYear} disbursed via ".strtoupper($paymentMethod)." (Voucher: {$voucherNumber}).",
            ['voucher_id' => $voucher->id, 'amount' => $amount, 'month_year' => $monthYear]
        );

        // Synchronize Centralized Expense Record
        Expense::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'expense_number' => 'EXP-'.$reference,
            ],
            [
                'expense_date' => now()->toDateString(),
                'ledger_account_id' => $expenseAccount->id,
                'category' => 'Salaries & Wages',
                'vendor_name' => $employeeName,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'bank_id' => $bankId,
                'payment_account_id' => $paymentAccount->id,
                'payment_reference' => $reference,
                'status' => 'paid',
                'payment_status' => 'paid',
                'paid_amount' => $amount,
                'due_amount' => 0.00,
                'description' => $narration,
                'notes' => $notes,
                'created_by' => Auth::id() ?? ($employee->user_id ?? 1),
            ]
        );

        return $voucher;
    }

    /**
     * Cancel / reverse commission voucher and synchronize cancellation to expense register.
     */
    public function cancelHrCommissionExpense(EmployeeCommission $commission): void
    {
        $tenantId = function_exists('tenant') ? tenant('id') : ($commission->tenant_id ?? null);
        $reference = 'COMM-'.$commission->id;

        $voucher = Voucher::where('reference_number', $reference)
            ->where('voucher_type', 'payment')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->first();

        if ($voucher) {
            $this->reverseExpenseVoucher($voucher);
        }

        $expense = Expense::where('expense_number', 'EXP-COMM-'.$commission->id)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->first();

        if ($expense) {
            $expense->update([
                'status' => 'cancelled',
                'payment_status' => 'cancelled',
            ]);
        }
    }
}
