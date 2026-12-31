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
use App\Modules\Banking\Dtos\CreateLoanDto;
use App\Modules\Banking\Models\Bank;
use App\Modules\Banking\Models\Loan;
use App\Modules\Banking\Models\LoanInstallment;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CreateLoanAction extends Action
{
    public function __construct(
        protected LoanRepositoryInterface $loanRepository,
        protected AccountingRepository $accountingRepository,
    ) {}

    public function run(CreateLoanDto $dto): Loan
    {
        return DB::transaction(function () use ($dto) {
            $loanNumber = Loan::generateLoanNumber();
            $principal = round($dto->principal_amount, 2);
            $rate = round($dto->interest_rate, 2);
            $installmentsCount = max(1, $dto->total_installments);

            // Calculate total interest and payable
            $years = match ($dto->repayment_frequency) {
                'quarterly' => $installmentsCount * 3 / 12,
                'yearly' => $installmentsCount,
                'one_time' => 1,
                default => $installmentsCount / 12,
            };

            $totalInterest = round($principal * ($rate / 100) * $years, 2);
            $totalPayable = round($principal + $totalInterest, 2);
            $outstandingBalance = $totalPayable;

            // Maturity date
            $disbursedDate = Carbon::parse($dto->disbursed_date);
            $maturityDate = match ($dto->repayment_frequency) {
                'quarterly' => $disbursedDate->copy()->addQuarters($installmentsCount),
                'yearly' => $disbursedDate->copy()->addYears($installmentsCount),
                'one_time' => $disbursedDate->copy()->addMonths($installmentsCount),
                default => $disbursedDate->copy()->addMonths($installmentsCount),
            };

            $warehouseId = $dto->warehouse_id
                ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
                ?? Warehouse::query()->where('is_active', true)->value('id');

            // 1. Process Fund Inflow
            $movementId = null;
            if ($dto->deposit_type === 'bank' && $dto->deposit_bank_id) {
                $bank = Bank::findOrFail($dto->deposit_bank_id);
                $bank->increment('opening_balance', $principal);

                $movement = CashBankMovement::create([
                    'tenant_id' => tenant('id'),
                    'type' => CashBankMovement::TYPE_DEPOSIT,
                    'bank_id' => $bank->id,
                    'warehouse_id' => $warehouseId,
                    'amount' => $principal,
                    'transferred_at' => $dto->disbursed_date,
                    'reference_number' => $loanNumber,
                    'notes' => "Disbursed Loan: {$loanNumber} from {$dto->lender_name}",
                    'created_by' => auth()->id() ?? 1,
                ]);
                $movementId = $movement->id;
            } else {
                $currentCash = (float) Setting::getValue('store_cash_balance', 0);
                Setting::setValue('store_cash_balance', (string) ($currentCash + $principal), 'float', 'store', 'Store cash on hand');

                $movement = CashBankMovement::create([
                    'tenant_id' => tenant('id'),
                    'type' => CashBankMovement::TYPE_ADD_CASH,
                    'bank_id' => null,
                    'warehouse_id' => $warehouseId,
                    'amount' => $principal,
                    'transferred_at' => $dto->disbursed_date,
                    'reference_number' => $loanNumber,
                    'notes' => "Disbursed Loan: {$loanNumber} from {$dto->lender_name}",
                    'created_by' => auth()->id() ?? 1,
                ]);
                $movementId = $movement->id;
            }

            // 2. Resolve Ledger Accounts
            $tenantId = tenant('id');
            $loanPayableAccount = LedgerAccount::where('tenant_id', $tenantId)
                ->where(function ($q) {
                    $q->where('name', 'ilike', '%Loan Payable%')
                        ->orWhere('name', 'ilike', '%Bank Loan%')
                        ->orWhere('code', '2110');
                })->first();

            $loanGroupId = AccountGroup::where('tenant_id', $tenantId)
                ->where(function ($q) {
                    $q->where('code', 'LOAN')->orWhere('name', 'ilike', '%Loan%')->orWhere('code', 'LIABILITY');
                })->value('id') ?? AccountGroup::where('tenant_id', $tenantId)->where('name', 'ilike', '%Liabilit%')->value('id') ?? 12;

            if (! $loanPayableAccount) {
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

            $interestExpenseAccount = LedgerAccount::where('tenant_id', $tenantId)
                ->where(function ($q) {
                    $q->where('name', 'ilike', '%Interest Expense%')
                        ->orWhere('code', '5310');
                })->first();

            $expenseGroupId = AccountGroup::where('tenant_id', $tenantId)
                ->where(function ($q) {
                    $q->where('code', 'EXPENSE')->orWhere('name', 'ilike', '%Expense%');
                })->value('id') ?? 19;

            if (! $interestExpenseAccount) {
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

            // Asset Account (Cash or Bank)
            $assetAccount = null;
            if ($dto->deposit_type === 'bank' && $dto->deposit_bank_id) {
                $bank = Bank::find($dto->deposit_bank_id);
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

            // 3. Post Double-Entry Receipt Voucher
            $voucher = null;
            if ($assetAccount && $loanPayableAccount) {
                $voucherNumber = $this->accountingRepository->generateVoucherNumber('receipt');
                $voucher = Voucher::create([
                    'tenant_id' => $tenantId,
                    'voucher_type' => 'receipt',
                    'voucher_number' => $voucherNumber,
                    'voucher_date' => $dto->disbursed_date,
                    'reference_number' => $loanNumber,
                    'total_amount' => $principal,
                    'payment_mode' => $dto->deposit_type === 'bank' ? 'bank' : 'cash',
                    'bank_account_id' => $dto->deposit_type === 'bank' ? $assetAccount->id : null,
                    'cash_account_id' => $dto->deposit_type === 'cash' ? $assetAccount->id : null,
                    'status' => 'posted',
                    'posted_by' => auth()->id() ?? 1,
                    'posted_at' => now(),
                    'created_by' => auth()->id() ?? 1,
                    'narration' => "Loan Disbursal: {$loanNumber} from {$dto->lender_name}",
                ]);

                // Debit Asset Account
                $entry1 = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $assetAccount->id,
                    'entry_type' => 'debit',
                    'amount' => $principal,
                    'narration' => "Fund received from loan {$loanNumber}",
                ]);
                $assetAccount->increment('current_balance', $principal);
                LedgerTransaction::create([
                    'tenant_id' => $tenantId,
                    'ledger_account_id' => $assetAccount->id,
                    'voucher_id' => $voucher->id,
                    'voucher_entry_id' => $entry1->id,
                    'transaction_date' => $dto->disbursed_date,
                    'entry_type' => 'debit',
                    'amount' => $principal,
                    'balance_after' => (float) $assetAccount->current_balance,
                    'narration' => "Fund received from loan {$loanNumber}",
                    'created_by' => auth()->id() ?? 1,
                ]);

                // Credit Loan Payable Account (Liability)
                $entry2 = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $loanPayableAccount->id,
                    'entry_type' => 'credit',
                    'amount' => $principal,
                    'narration' => "Loan liability recorded for {$loanNumber}",
                ]);
                $loanPayableAccount->increment('current_balance', $principal);
                LedgerTransaction::create([
                    'tenant_id' => $tenantId,
                    'ledger_account_id' => $loanPayableAccount->id,
                    'voucher_id' => $voucher->id,
                    'voucher_entry_id' => $entry2->id,
                    'transaction_date' => $dto->disbursed_date,
                    'entry_type' => 'credit',
                    'amount' => $principal,
                    'balance_after' => (float) $loanPayableAccount->current_balance,
                    'narration' => "Loan liability recorded for {$loanNumber}",
                    'created_by' => auth()->id() ?? 1,
                ]);

                AccountingAuditLog::log('create', $voucher, 'status', null, 'posted', "Loan Disbursal Voucher {$voucherNumber} created.");
            }

            // 4. Create Loan Record
            $loan = $this->loanRepository->create([
                'tenant_id' => $tenantId,
                'loan_number' => $loanNumber,
                'lender_name' => $dto->lender_name,
                'lender_type' => $dto->lender_type,
                'principal_amount' => $principal,
                'interest_rate' => $rate,
                'interest_type' => $dto->interest_type,
                'total_interest' => $totalInterest,
                'total_payable' => $totalPayable,
                'total_paid' => 0,
                'outstanding_balance' => $outstandingBalance,
                'disbursed_date' => $dto->disbursed_date,
                'maturity_date' => $maturityDate->toDateString(),
                'repayment_frequency' => $dto->repayment_frequency,
                'total_installments' => $installmentsCount,
                'deposit_type' => $dto->deposit_type,
                'deposit_bank_id' => $dto->deposit_bank_id,
                'warehouse_id' => $warehouseId,
                'loan_account_id' => $loanPayableAccount?->id,
                'interest_account_id' => $interestExpenseAccount?->id,
                'voucher_id' => $voucher?->id,
                'cashbank_movement_id' => $movementId,
                'status' => Loan::STATUS_ACTIVE,
                'notes' => $dto->notes,
                'created_by' => auth()->id() ?? 1,
            ]);

            // 5. Generate Amortization / Installments Schedule
            $basePrincipal = round($principal / $installmentsCount, 2);
            $baseInterest = round($totalInterest / $installmentsCount, 2);
            $runningPrincipalSum = 0;
            $runningInterestSum = 0;

            for ($i = 1; $i <= $installmentsCount; $i++) {
                $curDueDate = match ($dto->repayment_frequency) {
                    'quarterly' => $disbursedDate->copy()->addQuarters($i),
                    'yearly' => $disbursedDate->copy()->addYears($i),
                    'one_time' => $disbursedDate->copy()->addMonths($i),
                    default => $disbursedDate->copy()->addMonths($i),
                };

                if ($i === $installmentsCount) {
                    $instPrincipal = round($principal - $runningPrincipalSum, 2);
                    $instInterest = round($totalInterest - $runningInterestSum, 2);
                } else {
                    $instPrincipal = $basePrincipal;
                    $instInterest = $baseInterest;
                    $runningPrincipalSum += $instPrincipal;
                    $runningInterestSum += $instInterest;
                }

                $this->loanRepository->createInstallment([
                    'tenant_id' => $tenantId,
                    'loan_id' => $loan->id,
                    'installment_number' => $i,
                    'due_date' => $curDueDate->toDateString(),
                    'principal_portion' => $instPrincipal,
                    'interest_portion' => $instInterest,
                    'total_installment' => round($instPrincipal + $instInterest, 2),
                    'paid_amount' => 0,
                    'status' => LoanInstallment::STATUS_PENDING,
                ]);
            }

            return $loan;
        });
    }
}
