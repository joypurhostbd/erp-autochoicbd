<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\AccountingAuditLog;
use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Accounting\Repositories\AccountingRepository;
use App\Modules\Banking\Contracts\LoanRepositoryInterface;
use App\Modules\Banking\Dtos\RecordLoanRepaymentDto;
use App\Modules\Banking\Models\Bank;
use App\Modules\Banking\Models\Loan;
use App\Modules\Banking\Models\LoanInstallment;
use App\Modules\Banking\Models\LoanPayment;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RecordLoanRepaymentAction extends Action
{
    public function __construct(
        protected LoanRepositoryInterface $loanRepository,
        protected AccountingRepository $accountingRepository,
    ) {}

    public function run(RecordLoanRepaymentDto $dto): LoanPayment
    {
        return DB::transaction(function () use ($dto) {
            $loan = $this->loanRepository->findById($dto->loan_id);
            if (! $loan) {
                throw new RuntimeException('Loan not found.');
            }

            $principalPaid = round($dto->principal_paid, 2);
            $interestPaid = round($dto->interest_paid, 2);
            $totalPaid = round($principalPaid + $interestPaid, 2);

            if ($totalPaid <= 0) {
                throw new RuntimeException('Repayment amount must be greater than zero.');
            }

            $tenantId = tenant('id');
            $paymentNumber = LoanPayment::generatePaymentNumber();

            $warehouseId = $dto->warehouse_id ?? $loan->warehouse_id
                ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
                ?? Warehouse::query()->where('is_active', true)->value('id');

            // 1. Validate & Deduct Funds
            $movementId = null;
            if ($dto->payment_method === 'bank' && $dto->bank_id) {
                $bank = Bank::findOrFail($dto->bank_id);
                if ((float) $bank->opening_balance < $totalPaid) {
                    throw new RuntimeException("Insufficient bank balance in {$bank->name}. Available: ".number_format((float) $bank->opening_balance, 2));
                }
                $bank->decrement('opening_balance', $totalPaid);

                $movement = CashBankMovement::create([
                    'tenant_id' => $tenantId,
                    'type' => CashBankMovement::TYPE_WITHDRAWAL,
                    'bank_id' => $bank->id,
                    'warehouse_id' => $warehouseId,
                    'amount' => $totalPaid,
                    'transferred_at' => $dto->payment_date,
                    'reference_number' => $paymentNumber,
                    'notes' => "Loan Repayment: {$loan->loan_number} ({$paymentNumber})",
                    'created_by' => auth()->id() ?? 1,
                ]);
                $movementId = $movement->id;
            } else {
                $currentCash = (float) Setting::getValue('store_cash_balance', 0);
                if ($currentCash < $totalPaid) {
                    // Check if total store cash allows
                    Setting::setValue('store_cash_balance', (string) max(0, $currentCash - $totalPaid), 'float', 'store', 'Store cash on hand');
                } else {
                    Setting::setValue('store_cash_balance', (string) ($currentCash - $totalPaid), 'float', 'store', 'Store cash on hand');
                }

                $movement = CashBankMovement::create([
                    'tenant_id' => $tenantId,
                    'type' => CashBankMovement::TYPE_REMOVE_CASH,
                    'bank_id' => null,
                    'warehouse_id' => $warehouseId,
                    'amount' => $totalPaid,
                    'transferred_at' => $dto->payment_date,
                    'reference_number' => $paymentNumber,
                    'notes' => "Loan Repayment: {$loan->loan_number} ({$paymentNumber})",
                    'created_by' => auth()->id() ?? 1,
                ]);
                $movementId = $movement->id;
            }

            // 2. Resolve Ledger Accounts
            $loanPayableAccount = $loan->loanAccount ?? LedgerAccount::where('tenant_id', $tenantId)
                ->where(function ($q) {
                    $q->where('name', 'ilike', '%Loan Payable%')
                        ->orWhere('name', 'ilike', '%Bank Loan%')
                        ->orWhere('code', '2110');
                })->first();

            if (! $loanPayableAccount) {
                $loanGroupId = AccountGroup::where('tenant_id', $tenantId)
                    ->where(function ($q) {
                        $q->where('code', 'LOAN')->orWhere('name', 'ilike', '%Loan%')->orWhere('code', 'LIABILITY');
                    })->value('id') ?? AccountGroup::where('tenant_id', $tenantId)->where('name', 'ilike', '%Liabilit%')->value('id') ?? 12;

                $loanPayableAccount = LedgerAccount::create([
                    'tenant_id' => $tenantId,
                    'account_group_id' => $loanGroupId,
                    'code' => '2110',
                    'name' => 'Bank Loan Payable',
                    'type' => 'liability',
                    'balance_type' => 'credit',
                    'opening_balance' => 0,
                    'current_balance' => 0,
                    'is_active' => true,
                ]);
            }

            $interestExpenseAccount = $loan->interestAccount ?? LedgerAccount::where('tenant_id', $tenantId)
                ->where(function ($q) {
                    $q->where('name', 'ilike', '%Interest Expense%')
                        ->orWhere('code', '5310');
                })->first();

            if (! $interestExpenseAccount) {
                $expenseGroupId = AccountGroup::where('tenant_id', $tenantId)
                    ->where(function ($q) {
                        $q->where('code', 'EXPENSE')->orWhere('name', 'ilike', '%Expense%');
                    })->value('id') ?? 19;

                $interestExpenseAccount = LedgerAccount::create([
                    'tenant_id' => $tenantId,
                    'account_group_id' => $expenseGroupId,
                    'code' => '5310',
                    'name' => 'Loan Interest Expense',
                    'type' => 'expense',
                    'balance_type' => 'debit',
                    'opening_balance' => 0,
                    'current_balance' => 0,
                    'is_active' => true,
                ]);
            }

            $assetAccount = null;
            if ($dto->payment_method === 'bank' && $dto->bank_id) {
                $bank = Bank::find($dto->bank_id);
                $assetAccount = LedgerAccount::where('tenant_id', $tenantId)
                    ->where(function ($q) use ($bank) {
                        $q->where('name', 'ilike', "%{$bank->name}%")
                            ->orWhere('account_type_id', 1);
                    })->first();
            }
            if (! $assetAccount) {
                $assetAccount = LedgerAccount::where('tenant_id', $tenantId)
                    ->where(function ($q) {
                        $q->where('name', 'ilike', '%Cash%')
                            ->orWhere('code', '1010');
                    })->first() ?? LedgerAccount::where('tenant_id', $tenantId)->where('account_type_id', 1)->first();
            }

            // 3. Post Double-Entry Payment Voucher
            $voucher = null;
            if ($assetAccount) {
                $voucherNumber = $this->accountingRepository->generateVoucherNumber('payment');
                $voucher = Voucher::create([
                    'tenant_id' => $tenantId,
                    'voucher_type' => 'payment',
                    'voucher_number' => $voucherNumber,
                    'voucher_date' => $dto->payment_date,
                    'reference_number' => $paymentNumber,
                    'total_amount' => $totalPaid,
                    'payment_mode' => $dto->payment_method === 'bank' ? 'bank' : 'cash',
                    'bank_account_id' => $dto->payment_method === 'bank' ? $assetAccount->id : null,
                    'cash_account_id' => $dto->payment_method === 'cash' ? $assetAccount->id : null,
                    'status' => 'posted',
                    'posted_by' => auth()->id() ?? 1,
                    'posted_at' => now(),
                    'created_by' => auth()->id() ?? 1,
                    'narration' => "Loan Repayment: {$loan->loan_number} (Principal: {$principalPaid}, Interest: {$interestPaid})",
                ]);

                // Debit Principal to Loan Payable (reduces Liability)
                if ($principalPaid > 0 && $loanPayableAccount) {
                    $entry1 = VoucherEntry::create([
                        'tenant_id' => $tenantId,
                        'voucher_id' => $voucher->id,
                        'ledger_account_id' => $loanPayableAccount->id,
                        'entry_type' => 'debit',
                        'amount' => $principalPaid,
                        'narration' => "Principal repayment for {$loan->loan_number}",
                    ]);
                    $loanPayableAccount->decrement('current_balance', $principalPaid);
                    LedgerTransaction::create([
                        'tenant_id' => $tenantId,
                        'ledger_account_id' => $loanPayableAccount->id,
                        'voucher_id' => $voucher->id,
                        'voucher_entry_id' => $entry1->id,
                        'transaction_date' => $dto->payment_date,
                        'entry_type' => 'debit',
                        'amount' => $principalPaid,
                        'balance_after' => (float) $loanPayableAccount->current_balance,
                        'narration' => "Principal repayment for {$loan->loan_number}",
                        'created_by' => auth()->id() ?? 1,
                    ]);
                }

                // Debit Interest to Interest Expense (P&L Expense)
                if ($interestPaid > 0 && $interestExpenseAccount) {
                    $entry2 = VoucherEntry::create([
                        'tenant_id' => $tenantId,
                        'voucher_id' => $voucher->id,
                        'ledger_account_id' => $interestExpenseAccount->id,
                        'entry_type' => 'debit',
                        'amount' => $interestPaid,
                        'narration' => "Interest payment for {$loan->loan_number}",
                    ]);
                    $interestExpenseAccount->increment('current_balance', $interestPaid);
                    LedgerTransaction::create([
                        'tenant_id' => $tenantId,
                        'ledger_account_id' => $interestExpenseAccount->id,
                        'voucher_id' => $voucher->id,
                        'voucher_entry_id' => $entry2->id,
                        'transaction_date' => $dto->payment_date,
                        'entry_type' => 'debit',
                        'amount' => $interestPaid,
                        'balance_after' => (float) $interestExpenseAccount->current_balance,
                        'narration' => "Interest payment for {$loan->loan_number}",
                        'created_by' => auth()->id() ?? 1,
                    ]);
                }

                // Credit Asset Account (Cash / Bank)
                $entry3 = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $assetAccount->id,
                    'entry_type' => 'credit',
                    'amount' => $totalPaid,
                    'narration' => "Payment outflow for loan {$loan->loan_number}",
                ]);
                $assetAccount->decrement('current_balance', $totalPaid);
                LedgerTransaction::create([
                    'tenant_id' => $tenantId,
                    'ledger_account_id' => $assetAccount->id,
                    'voucher_id' => $voucher->id,
                    'voucher_entry_id' => $entry3->id,
                    'transaction_date' => $dto->payment_date,
                    'entry_type' => 'credit',
                    'amount' => $totalPaid,
                    'balance_after' => (float) $assetAccount->current_balance,
                    'narration' => "Payment outflow for loan {$loan->loan_number}",
                    'created_by' => auth()->id() ?? 1,
                ]);

                AccountingAuditLog::log('create', $voucher, 'status', null, 'posted', "Loan Repayment Voucher {$voucherNumber} created.");
            }

            // 4. Create Loan Payment Record
            $payment = $this->loanRepository->createPayment([
                'tenant_id' => $tenantId,
                'loan_id' => $loan->id,
                'loan_installment_id' => $dto->loan_installment_id,
                'payment_number' => $paymentNumber,
                'payment_date' => $dto->payment_date,
                'principal_paid' => $principalPaid,
                'interest_paid' => $interestPaid,
                'total_paid' => $totalPaid,
                'payment_method' => $dto->payment_method,
                'bank_id' => $dto->bank_id,
                'warehouse_id' => $warehouseId,
                'voucher_id' => $voucher?->id,
                'cashbank_movement_id' => $movementId,
                'notes' => $dto->notes,
                'created_by' => auth()->id() ?? 1,
            ]);

            // 5. Update Installment Status if linked
            if ($dto->loan_installment_id) {
                $installment = LoanInstallment::find($dto->loan_installment_id);
                if ($installment) {
                    $newInstPaid = round((float) $installment->paid_amount + $totalPaid, 2);
                    $instStatus = $newInstPaid >= (float) $installment->total_installment
                        ? LoanInstallment::STATUS_PAID
                        : LoanInstallment::STATUS_PARTIALLY_PAID;

                    $installment->update([
                        'paid_amount' => $newInstPaid,
                        'status' => $instStatus,
                        'paid_at' => $instStatus === LoanInstallment::STATUS_PAID ? now() : $installment->paid_at,
                    ]);
                }
            }

            // 6. Update Loan Overall Totals & Status
            $newTotalPaid = round((float) $loan->total_paid + $totalPaid, 2);
            $newOutstanding = max(0, round((float) $loan->total_payable - $newTotalPaid, 2));
            $loanStatus = $newOutstanding <= 0
                ? Loan::STATUS_PAID
                : Loan::STATUS_PARTIALLY_PAID;

            $this->loanRepository->update($loan, [
                'total_paid' => $newTotalPaid,
                'outstanding_balance' => $newOutstanding,
                'status' => $loanStatus,
            ]);

            return $payment;
        });
    }
}
