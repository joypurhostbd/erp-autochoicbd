<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Contracts;

use App\Modules\Accounting\Dtos\BalanceSheetQueryDto;
use App\Modules\Accounting\Dtos\CashFlowQueryDto;
use App\Modules\Accounting\Dtos\IncomeStatementQueryDto;
use App\Modules\Accounting\Dtos\LedgerStatementQueryDto;
use App\Modules\Accounting\Dtos\OutstandingReportQueryDto;
use App\Modules\Accounting\Dtos\TrialBalanceQueryDto;
use App\Modules\Accounting\Models\AccountingYear;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface AccountingRepositoryInterface
{
    public function findExpenseById(int|string $id): ?Expense;

    public function generateExpenseNumber(): string;

    public function searchExpenses(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function getExpenseIndexData(Request $request): array;

    public function createExpense(array $data): Expense;

    public function updateExpense(Expense $expense, array $data): Expense;

    public function deleteExpense(Expense $expense): bool;

    public function findAccountById(int|string $id): ?LedgerAccount;

    public function findAccountByCode(string $code): ?LedgerAccount;

    public function findAccountByNameLike(string $name, string $type): ?LedgerAccount;

    public function findOrCreateTaxPayableAccount(?string $tenantId = null): ?LedgerAccount;

    public function findOrCreateStoreCreditAccount(?string $tenantId = null): ?LedgerAccount;

    public function listAccounts(bool $activeOnly = true): Collection;

    public function createAccount(array $data): LedgerAccount;

    public function updateAccount(LedgerAccount $account, array $data): LedgerAccount;

    public function deleteAccount(LedgerAccount $account): bool;

    public function findVoucherById(int|string $id): ?Voucher;

    public function findVoucherByNumber(string $voucherNumber): ?Voucher;

    public function findVoucherByToken(string $token): ?Voucher;

    public function findVoucherByReference(string $referenceNumber, string $voucherType = 'sales'): ?Voucher;

    public function lockVoucherForUpdate(int|string $id): ?Voucher;

    public function searchVouchers(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function getVoucherIndexData(array $filters = [], int $perPage = 20): array;

    public function getVoucherCreationOptions(): array;

    public function createVoucher(array $data): Voucher;

    public function generateVoucherNumber(string $voucherType): string;

    public function createVoucherWithEntries(array $voucherData, array $entriesData): Voucher;

    /**
     * Post an existing draft voucher to ledger.
     */
    public function postDraftVoucher(Voucher $voucher, int|string|null $postedBy = null): Voucher;

    /**
     * Update a voucher. Rejects updates to posted or reversed vouchers.
     */
    public function updateVoucher(Voucher $voucher, array $data): Voucher;

    /**
     * Delete a voucher. Rejects deletes of posted or reversed vouchers.
     */
    public function deleteVoucher(Voucher $voucher): bool;

    /**
     * Mark a voucher as reversed (sets status, reversed_by, reversed_at).
     */
    public function markVoucherReversed(Voucher $voucher, int $reversalVoucherId, ?int $reversedBy): Voucher;

    public function isAccountingYearLocked(string $date): bool;

    public function getAccountingYearForDate(string $date): ?AccountingYear;

    public function getFinancialReportData(): array;

    public function getLedgerStatementData(LedgerStatementQueryDto $dto): array;

    public function getTrialBalanceData(TrialBalanceQueryDto $dto): array;

    public function getIncomeStatementData(IncomeStatementQueryDto $dto, bool $hasAccountingModule = true): array;

    public function getBalanceSheetData(BalanceSheetQueryDto $dto, bool $hasAccountsModule = true, bool $hasAccountingModule = true): array;

    public function getCashFlowData(CashFlowQueryDto $dto): array;

    public function getOutstandingReportData(OutstandingReportQueryDto $dto): array;

    public function getWalletKpiData(): array;

    public function getPrimaryCashAccount(?string $tenantId = null): ?LedgerAccount;

    public function getPettyCashAccount(?string $tenantId = null): ?LedgerAccount;
}
