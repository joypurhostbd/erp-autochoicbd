<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Repositories;

use App\Models\Setting;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\BalanceSheetQueryDto;
use App\Modules\Accounting\Dtos\CashFlowQueryDto;
use App\Modules\Accounting\Dtos\IncomeStatementQueryDto;
use App\Modules\Accounting\Dtos\LedgerStatementQueryDto;
use App\Modules\Accounting\Dtos\OutstandingReportQueryDto;
use App\Modules\Accounting\Dtos\TrialBalanceQueryDto;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\AccountingAuditLog;
use App\Modules\Accounting\Models\AccountingYear;
use App\Modules\Accounting\Models\CapitalAmount;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\SubLedger;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class AccountingRepository implements AccountingRepositoryInterface
{
    public function findExpenseById(int|string $id): ?Expense
    {
        return Expense::with(['warehouse', 'user', 'creator'])->find($id);
    }

    public function generateExpenseNumber(): string
    {
        return Expense::generateExpenseNumber();
    }

    public function searchExpenses(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Expense::query()->with(['warehouse', 'user', 'creator', 'bank', 'paymentAccount']);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('expense_title', 'like', "%{$search}%")
                    ->orWhere('expense_number', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('details', 'like', "%{$search}%")
                    ->orWhere('payment_reference', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        } elseif (! empty($filters['category_id'])) {
            $query->where('category', $filters['category_id']);
        }

        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (! empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('expense_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('expense_date', '<=', $filters['date_to']);
        }

        return $query->orderBy('expense_date', 'desc')->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function getExpenseIndexData(Request $request): array
    {
        $stats = [
            'total' => Expense::count(),
            'total_amount' => Expense::sum('amount'),
            'this_month' => Expense::whereMonth('expense_date', now()->month)
                ->whereYear('expense_date', now()->year)->sum('amount'),
            'this_week' => Expense::whereBetween('expense_date', [now()->startOfWeek(), now()->endOfWeek()])->sum('amount'),
            'today' => Expense::whereDate('expense_date', today())->sum('amount'),
        ];

        $expenseCategories = ExpenseCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $categories = Expense::whereNotNull('category')->distinct()->pluck('category')->sort()->values();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $users = User::orderBy('name')->get();

        $purchaseQuery = PurchaseOrder::with(['supplier', 'warehouse'])
            ->when($request->po_search, function ($q, $search) {
                return $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            })
            ->when($request->po_status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->po_supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->po_warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->po_date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->po_date_to, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        $purchaseOrders = $purchaseQuery->paginate(20, ['*'], 'po_page');

        $poStats = [
            'total' => PurchaseOrder::count(),
            'total_amount' => PurchaseOrder::sum('total_amount'),
            'total_paid' => PurchaseOrder::sum('paid_amount'),
            'total_due' => PurchaseOrder::sum('due_amount'),
        ];

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return compact(
            'stats', 'categories', 'expenseCategories',
            'warehouses', 'users', 'purchaseOrders', 'poStats', 'suppliers'
        );
    }

    public function createExpense(array $data): Expense
    {
        return Expense::create($data);
    }

    public function updateExpense(Expense $expense, array $data): Expense
    {
        $expense->update($data);

        return $expense->fresh();
    }

    public function deleteExpense(Expense $expense): bool
    {
        return (bool) $expense->delete();
    }

    public function findAccountById(int|string $id): ?LedgerAccount
    {
        return LedgerAccount::withoutGlobalScopes()->with(['accountGroup', 'subLedgers'])->find($id);
    }

    public function findAccountByCode(string $code): ?LedgerAccount
    {
        return LedgerAccount::where('code', $code)->where('is_active', true)->first();
    }

    public function findAccountByNameLike(string $name, string $type): ?LedgerAccount
    {
        return LedgerAccount::where('type', $type)
            ->whereRaw('LOWER(name) LIKE ?', ['%'.strtolower($name).'%'])
            ->where('is_active', true)
            ->first();
    }

    public function findOrCreateTaxPayableAccount(?string $tenantId = null): ?LedgerAccount
    {
        $tenantId = $tenantId ?: (function_exists('tenant') && tenant('id') ? (string) tenant('id') : null);

        $query = LedgerAccount::query();
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $account = (clone $query)->where('type', 'liability')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('code', 'TAX001')
                    ->orWhere('name', 'like', '%Tax Payable%')
                    ->orWhere('name', 'like', '%Sales Tax%')
                    ->orWhere('name', 'like', '%VAT%');
            })
            ->orderByRaw("CASE WHEN code = 'TAX001' THEN 1 ELSE 2 END")
            ->first();

        if ($account) {
            return $account;
        }

        if (! Schema::hasTable('ledger_accounts')) {
            return null;
        }

        $groupId = null;
        if (Schema::hasTable('account_groups')) {
            $groupQuery = AccountGroup::query();
            if ($tenantId) {
                $groupQuery->where('tenant_id', $tenantId);
            }

            $group = (clone $groupQuery)->where(function ($q) {
                $q->where('code', 'CUR_LIABILITY')
                    ->orWhere('code', 'LIABILITY')
                    ->orWhere('code', 'PAYABLE')
                    ->orWhere('type', 'liability');
            })->first();

            if (! $group) {
                $groupData = [
                    'code' => 'CUR_LIABILITY',
                    'name' => 'Current Liabilities',
                    'type' => 'liability',
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 20,
                ];
                if ($tenantId) {
                    $groupData['tenant_id'] = $tenantId;
                    $group = AccountGroup::firstOrCreate(['tenant_id' => $tenantId, 'code' => 'CUR_LIABILITY'], $groupData);
                } else {
                    $group = AccountGroup::firstOrCreate(['code' => 'CUR_LIABILITY'], $groupData);
                }
            }

            $groupId = $group?->id;
        }

        $accountData = [
            'name' => 'Tax / VAT Payable',
            'type' => 'liability',
            'balance_type' => 'credit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
            'is_active' => true,
            'is_system' => true,
            'is_control_account' => false,
        ];

        if (Schema::hasColumn('ledger_accounts', 'is_tax_related')) {
            $accountData['is_tax_related'] = true;
        }

        if (Schema::hasColumn('ledger_accounts', 'sort_order')) {
            $accountData['sort_order'] = 45;
        }

        if ($groupId) {
            $accountData['account_group_id'] = $groupId;
        }

        if ($tenantId) {
            $accountData['tenant_id'] = $tenantId;

            return LedgerAccount::firstOrCreate(['tenant_id' => $tenantId, 'code' => 'TAX001'], $accountData);
        }

        return LedgerAccount::firstOrCreate(['code' => 'TAX001'], $accountData);
    }

    public function findOrCreateStoreCreditAccount(?string $tenantId = null): ?LedgerAccount
    {
        $tenantId = $tenantId ?: (function_exists('tenant') && tenant('id') ? (string) tenant('id') : null);

        $query = LedgerAccount::query();
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $account = (clone $query)->where('type', 'liability')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('code', 'STCRED001')
                    ->orWhere('name', 'like', '%Store Credit%')
                    ->orWhere('name', 'like', '%Customer Credit%');
            })
            ->orderByRaw("CASE WHEN code = 'STCRED001' THEN 1 ELSE 2 END")
            ->first();

        if ($account) {
            return $account;
        }

        if (! Schema::hasTable('ledger_accounts')) {
            return null;
        }

        $groupId = null;
        if (Schema::hasTable('account_groups')) {
            $groupQuery = AccountGroup::query();
            if ($tenantId) {
                $groupQuery->where('tenant_id', $tenantId);
            }

            $group = (clone $groupQuery)->where(function ($q) {
                $q->where('code', 'PAYABLE')
                    ->orWhere('code', 'CUR_LIABILITY')
                    ->orWhere('code', 'LIABILITY')
                    ->orWhere('type', 'liability');
            })->first();

            if (! $group) {
                $groupData = [
                    'code' => 'CUR_LIABILITY',
                    'name' => 'Current Liabilities',
                    'type' => 'liability',
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 20,
                ];
                if ($tenantId) {
                    $groupData['tenant_id'] = $tenantId;
                    $group = AccountGroup::firstOrCreate(['tenant_id' => $tenantId, 'code' => 'CUR_LIABILITY'], $groupData);
                } else {
                    $group = AccountGroup::firstOrCreate(['code' => 'CUR_LIABILITY'], $groupData);
                }
            }

            $groupId = $group?->id;
        }

        $accountData = [
            'name' => 'Customer Store Credit Liability',
            'type' => 'liability',
            'balance_type' => 'credit',
            'opening_balance' => 0.00,
            'current_balance' => 0.00,
            'is_active' => true,
            'is_system' => false,
            'is_control_account' => false,
        ];

        if (Schema::hasColumn('ledger_accounts', 'sort_order')) {
            $accountData['sort_order'] = 50;
        }

        if ($groupId) {
            $accountData['account_group_id'] = $groupId;
        }

        if ($tenantId) {
            $accountData['tenant_id'] = $tenantId;

            return LedgerAccount::firstOrCreate(['tenant_id' => $tenantId, 'code' => 'STCRED001'], $accountData);
        }

        return LedgerAccount::firstOrCreate(['code' => 'STCRED001'], $accountData);
    }

    public function listAccounts(bool $activeOnly = true): Collection
    {
        $query = LedgerAccount::query()->with('accountGroup');
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('account_code')->get();
    }

    public function createAccount(array $data): LedgerAccount
    {
        return LedgerAccount::create($data);
    }

    public function updateAccount(LedgerAccount $account, array $data): LedgerAccount
    {
        $account->update($data);

        return $account->fresh();
    }

    public function deleteAccount(LedgerAccount $account): bool
    {
        return (bool) $account->delete();
    }

    public function findVoucherById(int|string $id): ?Voucher
    {
        return Voucher::with([
            'entries.ledgerAccount',
            'entries.subLedger',
            'bankAccount',
            'cashAccount',
            'approver',
            'postedBy',
            'createdBy',
            'reversedBy',
            'reversalOf',
        ])->find($id);
    }

    public function findVoucherByNumber(string $voucherNumber): ?Voucher
    {
        return Voucher::with(['entries.ledgerAccount', 'entries.subLedger'])
            ->where('voucher_number', $voucherNumber)
            ->first();
    }

    public function findVoucherByToken(string $token): ?Voucher
    {
        return Voucher::with(['entries.ledgerAccount', 'entries.subLedger'])
            ->where('idempotency_token', $token)
            ->first();
    }

    public function findVoucherByReference(string $referenceNumber, string $voucherType = 'sales'): ?Voucher
    {
        return Voucher::where('reference_number', $referenceNumber)
            ->where('voucher_type', $voucherType)
            ->first();
    }

    public function lockVoucherForUpdate(int|string $id): ?Voucher
    {
        return Voucher::where('id', $id)->lockForUpdate()->first();
    }

    public function searchVouchers(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Voucher::with(['entries.ledgerAccount', 'bankAccount', 'cashAccount'])
            ->orderBy('voucher_date', 'desc')
            ->orderBy('id', 'desc');

        if (! empty($filters['voucher_type'])) {
            $query->where('voucher_type', $filters['voucher_type']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $query->where('voucher_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where('voucher_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('narration', 'like', "%{$search}%");
            });
        }

        return $query->paginate($perPage);
    }

    public function getVoucherIndexData(array $filters = [], int $perPage = 20): array
    {
        $vouchers = $this->searchVouchers($filters, $perPage);
        $currency = Setting::getValue('currency', 'BDT');

        $stats = [
            'total' => Voucher::count(),
            'draft' => Voucher::where('status', 'draft')->count(),
            'posted' => Voucher::where('status', 'posted')->count(),
            'reversed' => Voucher::where('status', 'reversed')->count(),
            'cancelled' => Voucher::where('status', 'cancelled')->count(),
            'this_month' => Voucher::whereMonth('voucher_date', now()->month)
                ->whereYear('voucher_date', now()->year)->count(),
            'total_amount' => (float) Voucher::where('status', 'posted')->sum('total_amount'),
        ];

        return compact('vouchers', 'stats', 'currency');
    }

    public function getVoucherCreationOptions(): array
    {
        $currency = Setting::getValue('currency', 'BDT');
        $ledgerAccounts = LedgerAccount::with('accountGroup')->active()->orderBy('name')->get();
        $accountGroups = AccountGroup::active()->orderBy('name')->get();
        $bankAccounts = LedgerAccount::where('type', 'asset')
            ->where(function ($q) {
                $q->where('name', 'like', '%bank%')
                    ->orWhere('name', 'like', '%account%');
            })
            ->active()
            ->get();
        $cashAccounts = LedgerAccount::where('type', 'asset')
            ->where('name', 'like', '%cash%')
            ->active()
            ->get();

        return compact('ledgerAccounts', 'accountGroups', 'bankAccounts', 'cashAccounts', 'currency');
    }

    public function createVoucher(array $data): Voucher
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        if (! isset($data['tenant_id']) && $tenantId !== null) {
            $data['tenant_id'] = $tenantId;
        }

        return Voucher::create($data);
    }

    public function generateVoucherNumber(string $voucherType): string
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $datePrefix = date('Ymd');
        $typePrefix = strtoupper(substr($voucherType, 0, 3));
        $prefix = sprintf('VOU-%s-%s-', $typePrefix, $datePrefix);

        $existingNumbers = Voucher::withTrashed()
            ->where('tenant_id', $tenantId)
            ->where('voucher_number', 'like', "{$prefix}%")
            ->pluck('voucher_number')
            ->toArray();

        $maxNumber = 0;
        foreach ($existingNumbers as $number) {
            $numberPart = substr($number, strlen($prefix));
            $numberPart = preg_replace('/-[0-9]+$/', '', $numberPart);
            $num = (int) $numberPart;
            if ($num > $maxNumber) {
                $maxNumber = $num;
            }
        }

        $nextNumber = str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);

        return $prefix.$nextNumber;
    }

    public function createVoucherWithEntries(array $voucherData, array $entriesData): Voucher
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $voucherData['tenant_id'] = $tenantId;

        /** @var Voucher $voucher */
        $voucher = Voucher::create($voucherData);

        foreach ($entriesData as $index => $entryData) {
            $amount = number_format((float) $entryData['amount'], 2, '.', '');

            $entryPayload = [
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $entryData['ledger_account_id'],
                'sub_ledger_id' => $entryData['sub_ledger_id'] ?? null,
                'entry_type' => $entryData['entry_type'],
                'amount' => $amount,
                'narration' => $entryData['narration'] ?? ($entryData['description'] ?? null),
                'sort_order' => $index,
            ];
            if (! empty($entryData['reference'])) {
                $entryPayload['reference'] = $entryData['reference'];
            }

            $voucherEntry = VoucherEntry::create($entryPayload);

            // Authoritative sync balance update — same DB transaction as voucher creation
            $ledgerAccount = LedgerAccount::find($entryData['ledger_account_id']);
            if ($ledgerAccount) {
                $ledgerAccount->updateBalance((float) $amount, $entryData['entry_type']);
            }

            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'ledger_account_id' => $entryData['ledger_account_id'],
                'sub_ledger_id' => $entryData['sub_ledger_id'] ?? null,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $voucherEntry->id,
                'transaction_date' => $voucherData['voucher_date'],
                'entry_type' => $entryData['entry_type'],
                'amount' => $amount,
                'balance_after' => $ledgerAccount ? $ledgerAccount->fresh()->current_balance : null,
                'narration' => $entryData['narration'] ?? ($entryData['description'] ?? ($voucherData['narration'] ?? 'Voucher posting')),
                'reference' => $entryData['reference'] ?? ($voucherData['reference_number'] ?? null),
                'created_by' => auth()->id() ?? ($voucherData['created_by'] ?? ($voucherData['posted_by'] ?? 1)),
            ]);
        }

        if (Schema::hasTable('accounting_audit_logs')) {
            AccountingAuditLog::log(
                'post',
                $voucher,
                null,
                null,
                null,
                "Voucher #{$voucher->voucher_number} posted"
            );
        }

        return $voucher->fresh(['entries.ledgerAccount']);
    }

    public function postDraftVoucher(Voucher $voucher, int|string|null $postedBy = null): Voucher
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $voucherDate = $voucher->voucher_date ? $voucher->voucher_date->toDateString() : now()->toDateString();

        foreach ($voucher->entries as $entry) {
            $amount = number_format((float) $entry->amount, 2, '.', '');
            $account = LedgerAccount::find($entry->ledger_account_id);
            if ($account) {
                $account->updateBalance((float) $amount, $entry->entry_type);
            }

            LedgerTransaction::create([
                'tenant_id' => $voucher->tenant_id ?? $tenantId,
                'ledger_account_id' => $entry->ledger_account_id,
                'sub_ledger_id' => $entry->sub_ledger_id,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $entry->id,
                'transaction_date' => $voucherDate,
                'entry_type' => $entry->entry_type,
                'amount' => $amount,
                'balance_after' => $account ? $account->fresh()->current_balance : null,
                'narration' => $entry->narration ?? ($voucher->narration ?? 'Voucher posting'),
                'reference' => $entry->reference ?? $voucher->reference_number,
                'created_by' => $postedBy ?? auth()->id(),
            ]);
        }

        $voucher->update([
            'status' => 'posted',
            'posted_by' => $postedBy ?? auth()->id(),
            'posted_at' => now(),
        ]);

        if (Schema::hasTable('accounting_audit_logs')) {
            AccountingAuditLog::log('post', $voucher, null, null, null, "Draft Voucher #{$voucher->voucher_number} posted to ledger");
        }

        return $voucher->fresh(['entries.ledgerAccount']);
    }

    /**
     * Update a voucher. Rejects updates to posted or reversed vouchers.
     *
     * @throws RuntimeException
     */
    public function updateVoucher(Voucher $voucher, array $data): Voucher
    {
        $this->assertVoucherIsMutable($voucher);

        $voucher->update($data);

        return $voucher->fresh();
    }

    /**
     * Delete a voucher. Rejects deletes of posted or reversed vouchers.
     *
     * @throws RuntimeException
     */
    public function deleteVoucher(Voucher $voucher): bool
    {
        $this->assertVoucherIsMutable($voucher);

        return (bool) $voucher->delete();
    }

    /**
     * Mark a voucher as reversed by setting status, reversal tracking fields.
     */
    public function markVoucherReversed(Voucher $voucher, int $reversalVoucherId, ?int $reversedBy): Voucher
    {
        $voucher->update([
            'status' => 'reversed',
            'reversal_of' => $reversalVoucherId,
            'reversed_by' => $reversedBy,
            'reversed_at' => now(),
        ]);

        if (Schema::hasTable('accounting_audit_logs')) {
            AccountingAuditLog::log(
                'reverse',
                $voucher,
                null,
                null,
                null,
                "Voucher #{$voucher->voucher_number} reversed by reversal voucher #{$reversalVoucherId}"
            );
        }

        return $voucher->fresh();
    }

    public function isAccountingYearLocked(string $date): bool
    {
        $year = $this->getAccountingYearForDate($date);

        return $year ? (bool) $year->is_locked : false;
    }

    public function getAccountingYearForDate(string $date): ?AccountingYear
    {
        return AccountingYear::where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();
    }

    /**
     * Ensure a voucher can be modified (only draft vouchers are mutable).
     *
     * @throws RuntimeException
     */
    private function assertVoucherIsMutable(Voucher $voucher): void
    {
        if ($voucher->status === 'posted' || $voucher->status === 'reversed') {
            throw new RuntimeException(
                "Cannot modify voucher #{$voucher->voucher_number}: "
                ."posted/reversed vouchers are immutable. Current status: '{$voucher->status}'."
            );
        }
    }

    public function getLedgerStatementData(LedgerStatementQueryDto $dto): array
    {
        $currency = Setting::getValue('currency', 'BDT');
        $ledgerAccounts = LedgerAccount::with('accountGroup')->active()->orderBy('name')->get();
        $accountGroups = AccountGroup::active()->orderBy('name')->get();

        if ($dto->ledgerAccountId === null) {
            return [
                'ledgerAccount' => null,
                'ledgerAccounts' => $ledgerAccounts,
                'accountGroups' => $accountGroups,
                'transactions' => collect(),
                'openingBalance' => 0.0,
                'closingBalance' => 0.0,
                'totalDebits' => 0.0,
                'totalCredits' => 0.0,
                'netMovement' => 0.0,
                'currency' => $currency,
                'date_from' => $dto->dateFrom ?: date('Y-m-01'),
                'date_to' => $dto->dateTo ?: date('Y-m-d'),
                'request' => (object) [
                    'ledger_account_id' => null,
                    'date_from' => $dto->dateFrom ?: date('Y-m-01'),
                    'date_to' => $dto->dateTo ?: date('Y-m-d'),
                ],
            ];
        }

        $ledgerAccount = LedgerAccount::with('accountGroup')->findOrFail($dto->ledgerAccountId);
        $dateFrom = $dto->dateFrom ?: date('Y-m-01');
        $dateTo = $dto->dateTo ?: date('Y-m-d');

        // Opening balance calculation strictly before date_from
        $openingFromTx = (float) (LedgerTransaction::where('ledger_account_id', $ledgerAccount->id)
            ->where('transaction_date', '<', $dateFrom)
            ->selectRaw('SUM(CASE WHEN entry_type = ? THEN amount ELSE -amount END) as balance', [$ledgerAccount->balance_type])
            ->value('balance') ?? 0);

        $openingBalance = (float) $ledgerAccount->opening_balance + $openingFromTx;

        // Transactions in date range
        $transactions = LedgerTransaction::with(['voucher', 'subLedger'])
            ->where('ledger_account_id', $ledgerAccount->id)
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totalDebits = 0.0;
        $totalCredits = 0.0;
        $runningBalance = $openingBalance;
        foreach ($transactions as $transaction) {
            $amount = (float) $transaction->amount;
            if ($transaction->entry_type === 'debit') {
                $totalDebits += $amount;
            } else {
                $totalCredits += $amount;
            }

            if ($ledgerAccount->balance_type === 'debit') {
                $runningBalance += ($transaction->entry_type === 'debit' ? $amount : -$amount);
            } else {
                $runningBalance += ($transaction->entry_type === 'credit' ? $amount : -$amount);
            }
            $transaction->running_balance = round($runningBalance, 4);
        }

        $closingBalance = round($runningBalance, 4);
        $netMovement = $ledgerAccount->balance_type === 'debit' ? ($totalDebits - $totalCredits) : ($totalCredits - $totalDebits);

        return [
            'ledgerAccount' => $ledgerAccount,
            'ledgerAccounts' => $ledgerAccounts,
            'accountGroups' => $accountGroups,
            'transactions' => $transactions,
            'openingBalance' => $openingBalance,
            'closingBalance' => $closingBalance,
            'totalDebits' => $totalDebits,
            'totalCredits' => $totalCredits,
            'netMovement' => $netMovement,
            'currency' => $currency,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'request' => (object) [
                'ledger_account_id' => $ledgerAccount->id,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ];
    }

    public function getTrialBalanceData(TrialBalanceQueryDto $dto): array
    {
        $date = $dto->date ?: now()->format('Y-m-d');
        $currency = Setting::getValue('currency', 'BDT');

        $accounts = LedgerAccount::with('accountGroup')
            ->active()
            ->get();

        $accountIds = $accounts->pluck('id')->all();

        $txTotals = empty($accountIds)
            ? collect()
            : LedgerTransaction::whereIn('ledger_account_id', $accountIds)
                ->where('transaction_date', '<=', $date)
                ->selectRaw('ledger_account_id, entry_type, SUM(amount) as total')
                ->groupBy('ledger_account_id', 'entry_type')
                ->get()
                ->groupBy('ledger_account_id');

        $mappedAccounts = $accounts->map(function ($account) use ($txTotals) {
            $accountTx = $txTotals->get($account->id, collect());
            $debitTotal = (float) ($accountTx->firstWhere('entry_type', 'debit')?->total ?? 0);
            $creditTotal = (float) ($accountTx->firstWhere('entry_type', 'credit')?->total ?? 0);

            if ($account->balance_type === 'debit') {
                $debitTotal += (float) $account->opening_balance;
            } else {
                $creditTotal += (float) $account->opening_balance;
            }

            // Normal double-entry net balance resolution
            $netBalance = $debitTotal - $creditTotal; // Positive = Net Debit, Negative = Net Credit

            if ($netBalance > 0) {
                $finalDebit = $netBalance;
                $finalCredit = 0.0;
            } elseif ($netBalance < 0) {
                $finalDebit = 0.0;
                $finalCredit = abs($netBalance);
            } else {
                $finalDebit = 0.0;
                $finalCredit = 0.0;
            }

            return [
                'account' => $account,
                'account_group_name' => $account->accountGroup ? $account->accountGroup->name : ucfirst($account->type),
                'type' => $account->type,
                'debit' => $finalDebit,
                'credit' => $finalCredit,
            ];
        })->filter(function ($item) {
            return $item['debit'] > 0 || $item['credit'] > 0;
        });

        // Group accounts by account group for structured ERP presentation
        $groupedAccounts = $mappedAccounts->groupBy('account_group_name')->map(function ($items, $groupName) {
            return [
                'group_name' => $groupName,
                'items' => $items,
                'subtotal_debit' => (float) $items->sum('debit'),
                'subtotal_credit' => (float) $items->sum('credit'),
            ];
        });

        $totalDebit = (float) $mappedAccounts->sum('debit');
        $totalCredit = (float) $mappedAccounts->sum('credit');
        $difference = abs($totalDebit - $totalCredit);

        return [
            'accounts' => $mappedAccounts,
            'groupedAccounts' => $groupedAccounts,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'difference' => $difference,
            'currency' => $currency,
            'date' => $date,
        ];
    }

    public function getIncomeStatementData(IncomeStatementQueryDto $dto, bool $hasAccountingModule = true): array
    {
        $dateFrom = $dto->dateFrom;
        $dateTo = $dto->dateTo;

        // Revenue accounts
        $revenueAccounts = LedgerAccount::where('type', 'income')
            ->with('accountGroup')
            ->active()
            ->orderBy('sort_order')
            ->get();

        // COGS Accounts (Cost of Goods Sold - matches group hierarchy, codes, and names case-insensitively)
        $cogsAccounts = LedgerAccount::where('type', 'expense')
            ->where(function ($q) {
                $q->whereHas('accountGroup', function ($gq) {
                    $gq->where('code', 'COGS')
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%cost of goods%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%cost of sales%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%cogs%']);
                })
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%cost of goods%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%cost of sales%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%cogs%'])
                    ->orWhereRaw('LOWER(code) LIKE ?', ['%cogs%']);
            })
            ->with('accountGroup')
            ->active()
            ->orderBy('sort_order')
            ->get();

        // Operating Expenses - Exclude COGS accounts
        $cogsAccountIds = $cogsAccounts->pluck('id');
        $expenseAccounts = LedgerAccount::where('type', 'expense')
            ->whereNotIn('id', $cogsAccountIds)
            ->with('accountGroup')
            ->active()
            ->orderBy('sort_order')
            ->get();

        $allTargetAccountIds = $revenueAccounts->pluck('id')
            ->merge($cogsAccounts->pluck('id'))
            ->merge($expenseAccounts->pluck('id'))
            ->unique()
            ->values()
            ->all();

        $allTxTotals = empty($allTargetAccountIds)
            ? collect()
            : LedgerTransaction::whereIn('ledger_account_id', $allTargetAccountIds)
                ->whereBetween('transaction_date', [$dateFrom, $dateTo])
                ->selectRaw('ledger_account_id, entry_type, SUM(amount) as total')
                ->groupBy('ledger_account_id', 'entry_type')
                ->get()
                ->groupBy('ledger_account_id');

        // Direct sales auxiliary data
        $salesRevenue = 0.0;
        $salesRevenueCollected = 0.0;
        $posSales = 0.0;
        $salesByType = collect();

        if (class_exists(SalesOrder::class) && Schema::hasTable('sales_orders')) {
            $salesOrdersQuery = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
                ->whereBetween('order_date', [$dateFrom, $dateTo]);

            $salesRevenue = round((float) (clone $salesOrdersQuery)->sum('total_amount'), 2);
            $salesRevenueCollected = round((float) (clone $salesOrdersQuery)->sum('paid_amount'), 2);
            $posSales = round((float) (clone $salesOrdersQuery)->where('order_type', 'pos')->sum('total_amount'), 2);

            $salesByType = (clone $salesOrdersQuery)
                ->select('order_type', DB::raw('SUM(total_amount) as total'), DB::raw('COUNT(*) as count'))
                ->groupBy('order_type')
                ->get();
        }

        // Direct purchase costs
        $purchaseCosts = 0.0;
        if (Schema::hasTable('purchase_order_items') && Schema::hasTable('purchase_orders')) {
            $purchaseCosts = round((float) (DB::table('purchase_order_items')
                ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
                ->whereIn('purchase_orders.status', ['approved', 'partially_received', 'received'])
                ->whereBetween('purchase_orders.order_date', [$dateFrom, $dateTo])
                ->sum('purchase_order_items.total_amount') ?? 0), 2);
        }

        // Sales COGS (Direct Item Cost)
        $salesCogs = 0.0;
        if (Schema::hasTable('sales_order_items') && Schema::hasTable('sales_orders')) {
            $salesCogs = round((float) (DB::table('sales_order_items')
                ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
                ->leftJoin('products', 'sales_order_items.product_id', '=', 'products.id')
                ->where('sales_orders.status', 'completed')
                ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
                ->sum(DB::raw('sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)')) ?? 0), 2);
        }

        // Capital injections (for audit/display)
        $totalCapital = 0.0;
        if (class_exists(CapitalAmount::class) && Schema::hasTable('capital_amounts')) {
            $totalCapital = round((float) (CapitalAmount::whereBetween('capital_date', [$dateFrom, $dateTo])->sum('amount') ?? 0), 2);
        }

        return [
            'revenueAccounts' => $revenueAccounts,
            'cogsAccounts' => $cogsAccounts,
            'expenseAccounts' => $expenseAccounts,
            'allTxTotals' => $allTxTotals,
            'salesRevenue' => $salesRevenue,
            'salesRevenueCollected' => $salesRevenueCollected,
            'posSales' => $posSales,
            'salesByType' => $salesByType,
            'purchaseCosts' => $purchaseCosts,
            'salesCogs' => $salesCogs,
            'totalCapital' => $totalCapital,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ];
    }

    public function getBalanceSheetData(BalanceSheetQueryDto $dto, bool $hasAccountsModule = true, bool $hasAccountingModule = true): array
    {
        $date = $dto->date;

        $assetGroups = collect();
        $liabilityGroups = collect();
        $equityGroups = collect();
        $assetsFromLedger = 0.0;
        $liabilitiesFromLedger = 0.0;
        $equityFromLedger = 0.0;

        // Phase 1: Aggregate Customer Direct Dues (Opening Balances / Adjustments)
        $customerDirectDuesNet = 0.0;
        if (class_exists(CustomerDueTransaction::class) && Schema::hasTable('customer_due_transactions')) {
            $directDebit = (float) (CustomerDueTransaction::where('type', 'debit')
                ->where('created_at', '<=', $date.' 23:59:59')
                ->sum('amount') ?? 0);

            $directCredit = (float) (CustomerDueTransaction::whereIn('type', ['payment', 'credit'])
                ->where('created_at', '<=', $date.' 23:59:59')
                ->sum('amount') ?? 0);

            $customerDirectDuesNet = round($directDebit - $directCredit, 2);
        }

        // Determine how much of the direct dues are already vouched in General Ledger (REC001)
        $vouchedDirectDebits = 0.0;
        if (class_exists(VoucherEntry::class) && Schema::hasTable('voucher_entries')) {
            $vouchedDirectDebits = (float) VoucherEntry::whereHas('voucher', function ($q) use ($date) {
                $q->where('voucher_type', 'journal')
                    ->where('status', 'posted')
                    ->where('voucher_date', '<=', $date.' 23:59:59')
                    ->where(function ($vq) {
                        $vq->where('reference_number', 'LIKE', 'CUST-OP-%')
                            ->orWhere('reference_number', 'LIKE', 'CUST-DUE-%');
                    });
            })->where('entry_type', 'debit')
                ->whereHas('ledgerAccount', function ($aq) {
                    $aq->where('code', 'REC001');
                })->sum('amount');
        }

        // Only inject unvouched direct dues to strictly prevent double-counting assets/equity
        $unvouchedDirectDuesNet = max(0.0, round($customerDirectDuesNet - $vouchedDirectDebits, 2));

        if ($hasAccountingModule) {
            $assetGroups = collect($this->getAccountsByTypeGrouped('asset', $date));
            $liabilityGroups = collect($this->getAccountsByTypeGrouped('liability', $date));
            $equityGroups = collect($this->getAccountsByTypeGrouped('equity', $date));

            // Inject unvouched Direct Dues into Ledger representation for Balance Sheet (if any)
            if ($unvouchedDirectDuesNet > 0) {
                $assetGroups->push([
                    'name' => 'Trade Debtors (Accounts Receivable)',
                    'total' => $unvouchedDirectDuesNet,
                    'accounts' => [
                        [
                            'account' => (object) ['name' => 'Customer Opening Balances / Direct Dues', 'code' => 'AR-DIRECT'],
                            'balance' => $unvouchedDirectDuesNet,
                        ],
                    ],
                ]);

                $equityGroups->push([
                    'name' => 'Capital',
                    'total' => $unvouchedDirectDuesNet,
                    'accounts' => [
                        [
                            'account' => (object) ['name' => 'Opening Balance Equity (Customer Dues)', 'code' => 'CAP-DIRECT'],
                            'balance' => $unvouchedDirectDuesNet,
                        ],
                    ],
                ]);
            }

            // Phase 1.5: Dynamic Multi-Tenant Cash & Multi-Bank Harmonization
            $hasLiveCash = false;
            $liveCash = 0.0;
            if (Schema::hasTable('cash_register_sessions') && class_exists(CashRegisterSession::class)) {
                $openSessions = CashRegisterSession::query()
                    ->where('status', CashRegisterSession::STATUS_OPEN)
                    ->get();

                if ($openSessions->isNotEmpty()) {
                    $sessionService = app(CashRegisterSessionService::class);
                    foreach ($openSessions as $s) {
                        $breakdown = $sessionService->calculateSessionCashBreakdown($s);
                        $liveCash += (float) ($breakdown['expected_cash'] ?? 0);
                    }
                    $hasLiveCash = true;
                }
            }

            if (! $hasLiveCash && class_exists(Setting::class)) {
                $storeCash = Setting::getValue('store_cash_balance');
                if ($storeCash !== null) {
                    $liveCash = (float) $storeCash;
                    $hasLiveCash = true;
                }
            }

            // Dynamic Multi-Bank Resolution (Entirely database-driven for all tenants, zero hardcoding)
            $hasLiveBanks = false;
            $liveBankAccounts = [];
            $liveBankTotal = 0.0;
            if (Schema::hasTable('banks') && class_exists(Bank::class)) {
                $tenantBanks = Bank::query()
                    ->where('is_active', true)
                    ->get();

                if ($tenantBanks->isNotEmpty()) {
                    $hasLiveBanks = true;
                    foreach ($tenantBanks as $bank) {
                        $bal = (float) $bank->opening_balance;
                        $liveBankTotal += $bal;

                        if ($bal != 0 || $tenantBanks->count() === 1) {
                            $displayName = $bank->name.($bank->account_number ? ' ('.$bank->account_number.')' : '');
                            $bankCode = ! empty($bank->code) ? $bank->code : ('BANK'.str_pad((string) $bank->id, 3, '0', STR_PAD_LEFT));

                            $liveBankAccounts[] = [
                                'account' => (object) [
                                    'name' => $displayName,
                                    'code' => $bankCode,
                                ],
                                'balance' => round($bal, 2),
                            ];
                        }
                    }
                    $liveBankTotal = round($liveBankTotal, 2);
                }
            }

            $previousCashTotal = 0.0;
            $previousBankTotal = 0.0;
            $cashGroupIndex = null;
            $bankGroupIndex = null;

            foreach ($assetGroups as $idx => $group) {
                $gName = strtolower(trim((string) $group['name']));
                if ($gName === 'cash' || str_contains($gName, 'cash')) {
                    $cashGroupIndex = $idx;
                    $previousCashTotal = (float) ($group['total'] ?? 0);
                } elseif ($gName === 'bank' || str_contains($gName, 'bank')) {
                    $bankGroupIndex = $idx;
                    $previousBankTotal = (float) ($group['total'] ?? 0);
                }
            }

            $netCashAdjustment = 0.0;
            $netBankAdjustment = 0.0;

            if ($hasLiveCash) {
                $cashGroupData = [
                    'name' => 'Cash',
                    'total' => round($liveCash, 2),
                    'accounts' => [
                        [
                            'account' => (object) ['name' => 'Cash in Hand (Store / Till)', 'code' => 'CASH001'],
                            'balance' => round($liveCash, 2),
                        ],
                    ],
                ];

                if ($cashGroupIndex !== null) {
                    $netCashAdjustment = round($liveCash - $previousCashTotal, 2);
                    $assetGroups->put($cashGroupIndex, $cashGroupData);
                } else {
                    $netCashAdjustment = round($liveCash, 2);
                    $assetGroups->push($cashGroupData);
                }
            }

            if ($hasLiveBanks) {
                $bankGroupData = [
                    'name' => 'Bank',
                    'total' => $liveBankTotal,
                    'accounts' => $liveBankAccounts,
                ];

                if ($bankGroupIndex !== null) {
                    $netBankAdjustment = round($liveBankTotal - $previousBankTotal, 2);
                    $assetGroups->put($bankGroupIndex, $bankGroupData);
                } else {
                    $netBankAdjustment = round($liveBankTotal, 2);
                    $assetGroups->push($bankGroupData);
                }
            }

            $totalLiquidAdjustment = round($netCashAdjustment + $netBankAdjustment, 2);
            if (abs($totalLiquidAdjustment) > 0.001) {
                $capitalGroup = $equityGroups->first(function ($g) {
                    $name = strtolower((string) ($g['name'] ?? ''));

                    return $name === 'capital' || str_contains($name, 'capital') || str_contains($name, 'equity');
                });

                if ($capitalGroup) {
                    $equityGroups = $equityGroups->map(function ($g) use ($capitalGroup, $totalLiquidAdjustment) {
                        if ($g['name'] === $capitalGroup['name']) {
                            $g['total'] = round($g['total'] + $totalLiquidAdjustment, 2);
                            $g['accounts'][] = [
                                'account' => (object) [
                                    'name' => 'Cash & Bank Operational Harmonization',
                                    'code' => 'EQ-HARMONY',
                                ],
                                'balance' => $totalLiquidAdjustment,
                            ];
                        }

                        return $g;
                    });
                } else {
                    $equityGroups->push([
                        'name' => 'Capital',
                        'total' => $totalLiquidAdjustment,
                        'accounts' => [
                            [
                                'account' => (object) [
                                    'name' => 'Cash & Bank Operational Harmonization',
                                    'code' => 'EQ-HARMONY',
                                ],
                                'balance' => $totalLiquidAdjustment,
                            ],
                        ],
                    ]);
                }
            }

            $assetsFromLedger = (float) $assetGroups->sum('total');
            $liabilitiesFromLedger = (float) $liabilityGroups->sum('total');
            $equityFromLedger = (float) $equityGroups->sum('total');
        }

        // Direct Transaction Data
        $inventoryValue = 0.0;
        if (Schema::hasTable('products')) {
            $inventoryValue = (float) (DB::table('products')
                ->where('track_inventory', true)
                ->sum(DB::raw('stock_quantity * cost_price')) ?? 0);
        }

        $accountsReceivable = 0.0;
        $cashFromSales = 0.0;
        if (class_exists(SalesOrder::class) && Schema::hasTable('sales_orders')) {
            $accountsReceivable = (float) (SalesOrder::where('due_amount', '>', 0)
                ->whereNotIn('status', ['voided', 'cancelled', 'refunded'])
                ->where('order_date', '<=', $date)
                ->sum('due_amount') ?? 0);

            $cashFromSales = (float) (SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
                ->where('order_date', '<=', $date)
                ->sum('paid_amount') ?? 0);
        }

        $accountsPayable = 0.0;
        if (class_exists(PurchaseOrder::class) && Schema::hasTable('purchase_orders')) {
            $accountsPayable = (float) (PurchaseOrder::where('due_amount', '>', 0)
                ->where('status', '!=', 'cancelled')
                ->where('order_date', '<=', $date)
                ->sum('due_amount') ?? 0);
        }

        $capitalAmounts = 0.0;
        if (class_exists(CapitalAmount::class) && Schema::hasTable('capital_amounts')) {
            $capitalAmounts = (float) (CapitalAmount::where('capital_date', '<=', $date)->sum('amount') ?? 0);
        }

        // Phase 2 & 3: Apply to Assets and Balance with Equity (for non-ledger view)
        $accountsReceivable = round($accountsReceivable + $customerDirectDuesNet, 2);
        $capitalAmounts = round($capitalAmounts + $customerDirectDuesNet, 2);

        $expensesAsAssets = 0.0;
        $expensesAsLiabilities = 0.0;
        $expensesAsEquity = 0.0;
        $expensesByCategory = collect();
        $expensesByCategoryDetailed = collect();
        $expensesByBalanceSheetType = [
            'asset' => collect(),
            'liability' => collect(),
            'equity' => collect(),
        ];

        if ($hasAccountsModule && class_exists(ExpenseCategory::class) && Schema::hasTable('expense_categories') && Schema::hasTable('expenses')) {
            $expenseCategories = ExpenseCategory::active()->orderBy('sort_order')->orderBy('name')->get();
            $expensesByCategoryDetailed = $expenseCategories->map(function ($category) use ($date) {
                $expenses = Expense::where('category', $category->name)
                    ->whereDate('expense_date', '<=', $date)
                    ->get();
                $total = (float) $expenses->sum('amount');

                return [
                    'category' => $category->name,
                    'category_id' => $category->id,
                    'description' => $category->description,
                    'balance_sheet_type' => $category->balance_sheet_type ?? 'liability',
                    'total' => $total,
                    'count' => $expenses->count(),
                    'expenses' => $expenses,
                ];
            })->filter(fn ($item) => $item['total'] > 0)->values();

            foreach ($expensesByCategoryDetailed as $categoryData) {
                $type = $categoryData['balance_sheet_type'];
                if (isset($expensesByBalanceSheetType[$type])) {
                    $expensesByBalanceSheetType[$type]->push($categoryData);
                }
            }

            $expensesAsAssets = (float) $expensesByBalanceSheetType['asset']->sum('total');
            $expensesAsLiabilities = (float) $expensesByBalanceSheetType['liability']->sum('total');
            $expensesAsEquity = (float) $expensesByBalanceSheetType['equity']->sum('total');

            $expensesByCategory = Expense::whereDate('expense_date', '<=', $date)
                ->select('category', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
                ->groupBy('category')
                ->get();
        }

        $ledgerIncome = $hasAccountingModule ? $this->sumAccountsByType('income', $date) : 0.0;
        $ledgerExpense = $hasAccountingModule ? $this->sumAccountsByType('expense', $date) : 0.0;

        return [
            'hasAccountsModule' => $hasAccountsModule,
            'hasAccountingModule' => $hasAccountingModule,
            'assetGroups' => $assetGroups,
            'liabilityGroups' => $liabilityGroups,
            'equityGroups' => $equityGroups,
            'assetsFromLedger' => round((float) $assetsFromLedger, 2),
            'liabilitiesFromLedger' => round((float) $liabilitiesFromLedger, 2),
            'equityFromLedger' => round((float) $equityFromLedger, 2),
            'ledgerIncome' => $ledgerIncome,
            'ledgerExpense' => $ledgerExpense,
            'inventoryValue' => round((float) $inventoryValue, 2),
            'accountsReceivable' => round((float) $accountsReceivable, 2),
            'cashFromSales' => round((float) $cashFromSales, 2),
            'accountsPayable' => round((float) $accountsPayable, 2),
            'capitalAmounts' => round((float) $capitalAmounts, 2),
            'expensesAsAssets' => round((float) $expensesAsAssets, 2),
            'expensesAsLiabilities' => round((float) $expensesAsLiabilities, 2),
            'expensesAsEquity' => round((float) $expensesAsEquity, 2),
            'expensesByCategory' => $expensesByCategory,
            'expensesByCategoryDetailed' => $expensesByCategoryDetailed,
            'expensesByBalanceSheetType' => $expensesByBalanceSheetType,
            'date' => $date,
        ];
    }

    private function sumAccountsByType(string $type, string $date): float
    {
        return round((float) collect($this->getAccountsByTypeGrouped($type, $date))->sum('total'), 2);
    }

    private function getAccountsByTypeGrouped(string $type, string $date): array
    {
        $accounts = LedgerAccount::where('type', $type)
            ->with('accountGroup')
            ->active()
            ->orderBy('account_group_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $accountIds = $accounts->pluck('id')->all();
        $txTotals = empty($accountIds)
            ? collect()
            : LedgerTransaction::whereIn('ledger_account_id', $accountIds)
                ->where('transaction_date', '<=', $date)
                ->selectRaw('ledger_account_id, entry_type, SUM(amount) as total')
                ->groupBy('ledger_account_id', 'entry_type')
                ->get()
                ->groupBy('ledger_account_id');

        $grouped = [];

        foreach ($accounts as $account) {
            $accountTx = $txTotals->get($account->id, collect());
            $debitTotal = (float) ($accountTx->firstWhere('entry_type', 'debit')?->total ?? 0);
            $creditTotal = (float) ($accountTx->firstWhere('entry_type', 'credit')?->total ?? 0);

            $balance = round($account->balance_type === 'debit'
                ? ((float) $account->opening_balance + $debitTotal - $creditTotal)
                : ((float) $account->opening_balance + $creditTotal - $debitTotal), 2);

            if (abs($balance) < 0.001) {
                continue;
            }

            $groupId = $account->account_group_id ?: 0;
            $groupName = $account->accountGroup ? $account->accountGroup->name : 'Uncategorized';

            if (! isset($grouped[$groupId])) {
                $grouped[$groupId] = [
                    'name' => $groupName,
                    'accounts' => [],
                    'total' => 0.0,
                ];
            }

            $grouped[$groupId]['accounts'][] = [
                'account' => $account,
                'balance' => $balance,
            ];
            $grouped[$groupId]['total'] = round($grouped[$groupId]['total'] + $balance, 2);
        }

        return array_values($grouped);
    }

    public function getCashFlowData(CashFlowQueryDto $dto): array
    {
        $dateFrom = $dto->dateFrom;
        $dateTo = $dto->dateTo;
        $currency = Setting::getValue('currency', 'BDT');

        // Cash and Bank Accounts
        $cashBankAccounts = LedgerAccount::where('type', 'asset')
            ->where(function ($q) {
                $q->where('name', 'like', '%cash%')
                    ->orWhere('name', 'like', '%bank%')
                    ->orWhere('name', 'like', '%petty%')
                    ->orWhere('code', 'like', '10%');
            })
            ->active()
            ->get();

        $cashAccountIds = $cashBankAccounts->pluck('id')->all();

        // 1. Opening Cash Balance strictly before dateFrom
        $openingCashFromTx = empty($cashAccountIds) ? 0.0 : (float) (LedgerTransaction::whereIn('ledger_account_id', $cashAccountIds)
            ->where('transaction_date', '<', $dateFrom)
            ->selectRaw('SUM(CASE WHEN entry_type = "debit" THEN amount ELSE -amount END) as net_cash')
            ->value('net_cash') ?? 0);

        $openingCash = (float) $cashBankAccounts->sum('opening_balance') + $openingCashFromTx;

        // 2. Operating Activities
        $txTotals = empty($cashAccountIds)
            ? collect()
            : LedgerTransaction::whereIn('ledger_account_id', $cashAccountIds)
                ->whereBetween('transaction_date', [$dateFrom, $dateTo])
                ->selectRaw('entry_type, SUM(amount) as total')
                ->groupBy('entry_type')
                ->get();

        $operatingInflows = (float) ($txTotals->firstWhere('entry_type', 'debit')?->total ?? 0);
        $operatingOutflows = (float) ($txTotals->firstWhere('entry_type', 'credit')?->total ?? 0);

        // Also incorporate direct POS receipts if cash accounts didn't have entries
        if ($operatingInflows == 0 && class_exists(SalesOrder::class) && Schema::hasTable('sales_orders')) {
            $directSalesCollected = (float) SalesOrder::whereNotIn('status', ['voided', 'cancelled', 'refunded'])
                ->whereBetween('order_date', [$dateFrom, $dateTo])
                ->sum('paid_amount');
            if ($directSalesCollected > 0) {
                $operatingInflows += $directSalesCollected;
            }
        }

        $operatingActivities = [
            'inflows' => $operatingInflows,
            'outflows' => $operatingOutflows,
            'total' => $operatingInflows - $operatingOutflows,
        ];

        // 3. Investing Activities (Fixed Assets / Equipment)
        $investingAccounts = LedgerAccount::where('type', 'asset')
            ->where(function ($q) {
                $q->where('name', 'like', '%asset%')
                    ->orWhere('name', 'like', '%equipment%')
                    ->orWhere('name', 'like', '%furniture%')
                    ->orWhere('name', 'like', '%vehicle%')
                    ->orWhere('name', 'like', '%property%');
            })
            ->active()
            ->pluck('id')
            ->all();

        $investingTx = empty($investingAccounts) ? collect() : LedgerTransaction::whereIn('ledger_account_id', $investingAccounts)
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->selectRaw('entry_type, SUM(amount) as total')
            ->groupBy('entry_type')
            ->get();

        $investingInflows = (float) ($investingTx->firstWhere('entry_type', 'credit')?->total ?? 0); // Asset sales
        $investingOutflows = (float) ($investingTx->firstWhere('entry_type', 'debit')?->total ?? 0); // Asset purchase

        $investingActivities = [
            'inflows' => $investingInflows,
            'outflows' => $investingOutflows,
            'total' => $investingInflows - $investingOutflows,
        ];

        // 4. Financing Activities (Capital / Equity / Loans)
        $financingAccounts = LedgerAccount::whereIn('type', ['equity', 'liability'])
            ->where(function ($q) {
                $q->where('name', 'like', '%capital%')
                    ->orWhere('name', 'like', '%loan%')
                    ->orWhere('name', 'like', '%drawing%')
                    ->orWhere('name', 'like', '%equity%');
            })
            ->active()
            ->pluck('id')
            ->all();

        $financingTx = empty($financingAccounts) ? collect() : LedgerTransaction::whereIn('ledger_account_id', $financingAccounts)
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->selectRaw('entry_type, SUM(amount) as total')
            ->groupBy('entry_type')
            ->get();

        $financingInflows = (float) ($financingTx->firstWhere('entry_type', 'credit')?->total ?? 0); // Capital addition / Loans
        $financingOutflows = (float) ($financingTx->firstWhere('entry_type', 'debit')?->total ?? 0); // Drawings / Repayments

        $financingActivities = [
            'inflows' => $financingInflows,
            'outflows' => $financingOutflows,
            'total' => $financingInflows - $financingOutflows,
        ];

        $netCashFlow = $operatingActivities['total'] + $investingActivities['total'] + $financingActivities['total'];
        $closingCash = $openingCash + $netCashFlow;

        return [
            'operatingActivities' => $operatingActivities,
            'investingActivities' => $investingActivities,
            'financingActivities' => $financingActivities,
            'openingCash' => $openingCash,
            'closingCash' => $closingCash,
            'netCashFlow' => $netCashFlow,
            'currency' => $currency,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ];
    }

    public function getOutstandingReportData(OutstandingReportQueryDto $dto): array
    {
        $type = $dto->type; // receivable, payable
        $date = $dto->date ?: now()->format('Y-m-d');
        $currency = Setting::getValue('currency', 'BDT');
        $referenceDate = Carbon::parse($date)->startOfDay();

        $targetSubLedgerType = $type === 'receivable' ? 'customer' : 'supplier';
        $items = collect();

        // 1. Fetch from SubLedger if available
        if (class_exists(SubLedger::class)) {
            $subLedgers = SubLedger::where('sub_ledger_type', $targetSubLedgerType)
                ->with(['ledgerAccount', 'reference'])
                ->where('current_balance', '>', 0)
                ->get();

            $subLedgerIds = $subLedgers->pluck('id')->all();
            $allTransactions = empty($subLedgerIds)
                ? collect()
                : LedgerTransaction::whereIn('sub_ledger_id', $subLedgerIds)
                    ->where('transaction_date', '<=', $date)
                    ->orderBy('transaction_date', 'desc')
                    ->get()
                    ->groupBy('sub_ledger_id');

            $increaseType = $type === 'receivable' ? 'debit' : 'credit';

            foreach ($subLedgers as $subLedger) {
                $dueBal = (float) $subLedger->current_balance;
                $txList = $allTransactions->get($subLedger->id, collect());

                $current = 0.0;
                $days30 = 0.0;
                $days60 = 0.0;
                $days90 = 0.0;
                $over90 = 0.0;
                $remaining = $dueBal;
                $maxDaysOld = 0;

                // Sort increase transactions by transaction_date desc (most recent first) for FIFO aging
                $debtTransactions = $txList->filter(fn ($tx) => $tx->entry_type === $increaseType && (float) $tx->amount > 0)
                    ->sortByDesc('transaction_date');

                foreach ($debtTransactions as $tx) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $allocAmount = min($remaining, (float) $tx->amount);
                    $txDate = Carbon::parse($tx->transaction_date)->startOfDay();
                    $age = (int) max(0, $txDate->diffInDays($referenceDate, false));
                    $maxDaysOld = max($maxDaysOld, $age);

                    if ($age <= 30) {
                        $current += $allocAmount;
                    } elseif ($age <= 60) {
                        $days30 += $allocAmount;
                    } elseif ($age <= 90) {
                        $days60 += $allocAmount;
                    } elseif ($age <= 120) {
                        $days90 += $allocAmount;
                    } else {
                        $over90 += $allocAmount;
                    }

                    $remaining -= $allocAmount;
                }

                // If any remaining balance could not be matched with recent transactions, place in oldest bucket
                if ($remaining > 0) {
                    $over90 += $remaining;
                    $maxDaysOld = max($maxDaysOld, 91);
                }

                $items->push((object) [
                    'id' => $subLedger->id,
                    'name' => $subLedger->name,
                    'code' => $subLedger->code,
                    'account_name' => $subLedger->ledgerAccount?->name ?? ($type === 'receivable' ? 'Accounts Receivable' : 'Accounts Payable'),
                    'current_balance' => $dueBal,
                    'days_old' => $maxDaysOld,
                    'ageing' => [
                        'current' => round($current, 2),
                        'days30' => round($days30, 2),
                        'days60' => round($days60, 2),
                        'days90' => round($days90, 2),
                        'over90' => round($over90, 2),
                    ],
                ]);
            }
        }

        // 2. Also incorporate Customer/Supplier entity dues if subledger has 0 records
        if ($items->isEmpty()) {
            if ($type === 'receivable' && class_exists(SalesOrder::class) && Schema::hasTable('sales_orders')) {
                $orders = SalesOrder::where('due_amount', '>', 0)
                    ->whereNotIn('status', ['voided', 'cancelled', 'refunded'])
                    ->whereDate('order_date', '<=', $date)
                    ->with('customer')
                    ->get()
                    ->groupBy('customer_id');

                foreach ($orders as $customerId => $custOrders) {
                    $customer = $custOrders->first()->customer;
                    $custName = $customer ? $customer->name : 'Walk-in / POS Customer';
                    $totalDue = (float) $custOrders->sum('due_amount');
                    $oldestOrder = $custOrders->sortBy('order_date')->first();
                    $daysOld = $oldestOrder ? (int) max(0, Carbon::parse($oldestOrder->order_date)->diffInDays($referenceDate, false)) : 0;

                    $current = 0.0;
                    $days30 = 0.0;
                    $days60 = 0.0;
                    $days90 = 0.0;
                    $over90 = 0.0;
                    if ($daysOld <= 30) {
                        $current = $totalDue;
                    } elseif ($daysOld <= 60) {
                        $days30 = $totalDue;
                    } elseif ($daysOld <= 90) {
                        $days60 = $totalDue;
                    } elseif ($daysOld <= 120) {
                        $days90 = $totalDue;
                    } else {
                        $over90 = $totalDue;
                    }

                    $items->push((object) [
                        'id' => $customerId,
                        'name' => $custName,
                        'code' => $customer?->customer_code ?? 'CUST-'.$customerId,
                        'account_name' => 'Trade Debtors (Accounts Receivable)',
                        'current_balance' => $totalDue,
                        'days_old' => $daysOld,
                        'ageing' => [
                            'current' => $current,
                            'days30' => $days30,
                            'days60' => $days60,
                            'days90' => $days90,
                            'over90' => $over90,
                        ],
                    ]);
                }
            } elseif ($type === 'payable' && class_exists(PurchaseOrder::class) && Schema::hasTable('purchase_orders')) {
                $pos = PurchaseOrder::where('due_amount', '>', 0)
                    ->whereNotIn('status', ['cancelled', 'voided'])
                    ->whereDate('order_date', '<=', $date)
                    ->with('supplier')
                    ->get()
                    ->groupBy('supplier_id');

                foreach ($pos as $supplierId => $suppPos) {
                    $supplier = $suppPos->first()->supplier;
                    $suppName = $supplier ? $supplier->name : 'Supplier #'.$supplierId;
                    $totalDue = (float) $suppPos->sum('due_amount');
                    $oldestPo = $suppPos->sortBy('order_date')->first();
                    $daysOld = $oldestPo ? (int) max(0, Carbon::parse($oldestPo->order_date)->diffInDays($referenceDate, false)) : 0;

                    $current = 0.0;
                    $days30 = 0.0;
                    $days60 = 0.0;
                    $days90 = 0.0;
                    $over90 = 0.0;
                    if ($daysOld <= 30) {
                        $current = $totalDue;
                    } elseif ($daysOld <= 60) {
                        $days30 = $totalDue;
                    } elseif ($daysOld <= 90) {
                        $days60 = $totalDue;
                    } elseif ($daysOld <= 120) {
                        $days90 = $totalDue;
                    } else {
                        $over90 = $totalDue;
                    }

                    $items->push((object) [
                        'id' => $supplierId,
                        'name' => $suppName,
                        'code' => $supplier?->code ?? 'SUPP-'.$supplierId,
                        'account_name' => 'Trade Creditors (Accounts Payable)',
                        'current_balance' => $totalDue,
                        'days_old' => $daysOld,
                        'ageing' => [
                            'current' => $current,
                            'days30' => $days30,
                            'days60' => $days60,
                            'days90' => $days90,
                            'over90' => $over90,
                        ],
                    ]);
                }
            }
        }

        $totalOutstanding = (float) $items->sum('current_balance');
        $totalCurrent = (float) $items->sum(fn ($i) => $i->ageing['current']);
        $total30_90 = (float) $items->sum(fn ($i) => $i->ageing['days30'] + $i->ageing['days60']);
        $totalOver90 = (float) $items->sum(fn ($i) => $i->ageing['days90'] + $i->ageing['over90']);
        $overduePercentage = $totalOutstanding > 0 ? (($total30_90 + $totalOver90) / $totalOutstanding) * 100 : 0;

        $summary = [
            'total_outstanding' => $totalOutstanding,
            'total_current' => $totalCurrent,
            'total_30_90' => $total30_90,
            'total_over90' => $totalOver90,
            'overdue_percentage' => $overduePercentage,
            'total_entities' => $items->count(),
        ];

        return [
            'subLedgers' => $items,
            'summary' => $summary,
            'type' => $type,
            'currency' => $currency,
            'date' => $date,
        ];
    }

    public function getFinancialReportData(): array
    {
        $totalSales = 0.0;
        if (class_exists(SalesOrder::class)) {
            $totalSales = (float) SalesOrder::where('status', 'completed')->sum('total_amount');
        }
        $totalExpenses = (float) Expense::sum('amount');
        $netIncome = $totalSales - $totalExpenses;

        $totalAssets = (float) LedgerAccount::where('type', 'asset')->sum('current_balance');
        $totalLiabilities = (float) LedgerAccount::where('type', 'liability')->sum('current_balance');
        $totalEquity = (float) LedgerAccount::where('type', 'equity')->sum('current_balance');

        return [
            'total_sales' => $totalSales,
            'total_expenses' => $totalExpenses,
            'net_income' => $netIncome,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
        ];
    }

    public function getWalletKpiData(): array
    {
        $currency = Setting::getValue('currency', 'BDT');

        // Fetch active asset ledger accounts with their account groups
        $accounts = LedgerAccount::with('accountGroup')
            ->where('type', 'asset')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // 1. Calculate operational unposted movements for high-integrity live balance
        $hasLedgerTransactions = Schema::hasTable('ledger_transactions') && LedgerTransaction::exists();
        $directCashSales = 0.0;
        $directCashPurchases = 0.0;
        $directCashExpenses = 0.0;
        $directCashCapital = 0.0;

        if (! $hasLedgerTransactions) {
            if (Schema::hasTable('payments') && class_exists(Payment::class)) {
                $directCashSales = (float) (Payment::where('payment_method', 'cash')->where('status', 'completed')->sum('amount') ?? 0);
            }
            if (Schema::hasTable('purchase_order_payments') && class_exists(PurchaseOrderPayment::class)) {
                $directCashPurchases = (float) (PurchaseOrderPayment::where('payment_method', 'cash')->sum('amount') ?? 0);
            }
            if (Schema::hasTable('expenses') && class_exists(Expense::class)) {
                $directCashExpenses = (float) (Expense::sum('amount') ?? 0);
            }
            if (Schema::hasTable('capital_amounts') && class_exists(CapitalAmount::class)) {
                $directCashCapital = (float) (CapitalAmount::where('deposit_type', 'cash')->sum('amount') ?? 0);
            }
        }

        $netDirectCash = ($directCashSales + $directCashCapital) - ($directCashPurchases + $directCashExpenses);

        // Operational physical cash in drawer and store safe
        $storeCash = (float) (\App\Modules\Settings\Models\Setting::getValue('store_cash_balance', 0) ?? 0);
        $openSessionCash = 0.0;
        if (Schema::hasTable('cash_register_sessions') && class_exists(CashRegisterSession::class)) {
            $openSessions = CashRegisterSession::query()->where('status', 'open')->get();
            foreach ($openSessions as $session) {
                $openSessionCash += (float) ($session->opening_cash ?? 0);
            }
        }
        $totalOperationalCash = $storeCash + $openSessionCash;

        $wallets = collect();
        $primaryCashAssigned = false;

        foreach ($accounts as $account) {
            $groupCode = strtoupper((string) ($account->accountGroup?->code ?? ''));
            $groupName = strtolower((string) ($account->accountGroup?->name ?? ''));
            $accName = strtolower((string) $account->name);
            $accCode = strtolower((string) $account->code);

            $isMobileBanking = str_contains($accName, 'bkash') || str_contains($accName, 'nagad')
                || str_contains($accName, 'rocket') || str_contains($accName, 'upay')
                || str_contains($accName, 'cellfin') || str_contains($accName, 'mfs')
                || str_contains($accName, 'wallet') || str_contains($accCode, 'mfs')
                || str_contains($accCode, 'bkas') || str_contains($accCode, 'nag');

            $isCash = $groupCode === 'CASH' || str_contains($groupName, 'cash')
                || str_contains($accName, 'cash') || str_contains($accName, 'petty')
                || str_contains($accName, 'drawer') || str_contains($accCode, 'cash');

            $isBank = ($groupCode === 'BANK' || str_contains($groupName, 'bank')
                || str_contains($accName, 'bank') || str_contains($accCode, 'bank')
                || str_contains($accName, 'branch') || str_contains($accName, 'savings')
                || str_contains($accName, 'current account')) && ! $isMobileBanking;

            // Only include accounts that are cash, bank, mobile banking, or under liquid current assets
            if (! $isMobileBanking && ! $isCash && ! $isBank) {
                if ($groupCode !== 'CUR_ASSET' && ! str_contains($groupName, 'current asset')) {
                    continue;
                }
                // Under CUR_ASSET, exclude Inventory and Receivables from liquid wallet KPI
                if (str_contains($groupName, 'inventory') || str_contains($groupName, 'receivable')
                    || str_contains($accName, 'receivable') || str_contains($accName, 'inventory')
                    || str_contains($accCode, 'inv') || str_contains($accCode, 'rec')) {
                    continue;
                }
            }

            // Determine specific category, color, icon and label
            if ($isMobileBanking) {
                $category = 'mobile_banking';
                $categoryLabel = 'Mobile Banking';
                $icon = 'fas fa-mobile-alt';
                $color = 'purple';
                $badgeBg = 'bg-purple-100 text-purple-800 border-purple-200';
            } elseif ($isCash) {
                $category = 'cash';
                $categoryLabel = 'Cash in Hand';
                $icon = 'fas fa-money-bill-wave';
                $color = 'emerald';
                $badgeBg = 'bg-emerald-100 text-emerald-800 border-emerald-200';
            } elseif ($isBank) {
                $category = 'bank';
                $categoryLabel = 'Bank Account';
                $icon = 'fas fa-university';
                $color = 'blue';
                $badgeBg = 'bg-blue-100 text-blue-800 border-blue-200';
            } else {
                $category = 'other';
                $categoryLabel = 'Liquid Fund';
                $icon = 'fas fa-coins';
                $color = 'amber';
                $badgeBg = 'bg-amber-100 text-amber-800 border-amber-200';
            }

            $currentBalance = (float) $account->current_balance;

            // If account has 0 ledger balance, synchronize with operational physical cash or unposted direct movements
            if ($isCash && ! $primaryCashAssigned && (str_contains($accName, 'main') || $accCode === 'cash001' || $accounts->where('type', 'asset')->count() === 1)) {
                if ($currentBalance == 0 && (float) $account->opening_balance == 0) {
                    if ($totalOperationalCash > 0) {
                        $currentBalance += $totalOperationalCash;
                    } elseif ($netDirectCash != 0) {
                        $currentBalance += $netDirectCash;
                    }
                }
                $primaryCashAssigned = true;
            }

            $status = 'zero';
            if ($currentBalance > 0.0001) {
                $status = 'positive';
            } elseif ($currentBalance < -0.0001) {
                $status = 'negative';
            }

            $wallets->push([
                'id' => $account->id,
                'name' => $account->name,
                'code' => $account->code,
                'account_group_name' => $account->accountGroup?->name ?? 'Current Assets',
                'category' => $category,
                'category_label' => $categoryLabel,
                'icon' => $icon,
                'color' => $color,
                'badge_bg' => $badgeBg,
                'current_balance' => $currentBalance,
                'display_balance' => abs($currentBalance),
                'formatted_balance' => number_format($currentBalance, 2),
                'status' => $status,
                'is_system' => (bool) $account->is_system,
                'statement_url' => route('accounting.reports.ledger-statement', ['ledger_account_id' => $account->id]),
            ]);
        }

        // Check active banks in `banks` table that are not yet in ledger accounts
        if (Schema::hasTable('banks') && class_exists(Bank::class)) {
            $banks = Bank::where('is_active', true)->get();
            $hasBankIdInPayments = Schema::hasColumn('payments', 'bank_id');
            $hasBankIdInPoPayments = Schema::hasColumn('purchase_order_payments', 'bank_id');

            foreach ($banks as $b) {
                $alreadyInWallets = $wallets->contains(function ($w) use ($b) {
                    return str_contains(strtolower($w['name']), strtolower($b->name)) || strtolower($w['code']) === strtolower($b->code ?? '');
                });

                if (! $alreadyInWallets) {
                    $bankPayments = $hasBankIdInPayments
                        ? (float) (Payment::where('bank_id', $b->id)->where('status', 'completed')->sum('amount') ?? 0)
                        : 0.0;
                    $bankPurchases = $hasBankIdInPoPayments
                        ? (float) (PurchaseOrderPayment::where('bank_id', $b->id)->sum('amount') ?? 0)
                        : 0.0;
                    $bankBalance = (float) $b->opening_balance + $bankPayments - $bankPurchases;

                    $isMfs = str_contains(strtolower($b->name), 'bkash') || str_contains(strtolower($b->name), 'nagad') || str_contains(strtolower($b->name), 'rocket') || str_contains(strtolower($b->name), 'mfs');

                    $wallets->push([
                        'id' => 'bank-'.$b->id,
                        'name' => $b->name,
                        'code' => $b->code ?? 'BANK-'.$b->id,
                        'account_group_name' => $isMfs ? 'Mobile Banking' : 'Bank Accounts',
                        'category' => $isMfs ? 'mobile_banking' : 'bank',
                        'category_label' => $isMfs ? 'Mobile Banking' : 'Bank Account',
                        'icon' => $isMfs ? 'fas fa-mobile-alt' : 'fas fa-university',
                        'color' => $isMfs ? 'purple' : 'blue',
                        'badge_bg' => $isMfs ? 'bg-purple-100 text-purple-800 border-purple-200' : 'bg-blue-100 text-blue-800 border-blue-200',
                        'current_balance' => $bankBalance,
                        'display_balance' => abs($bankBalance),
                        'formatted_balance' => number_format($bankBalance, 2),
                        'status' => $bankBalance > 0.0001 ? 'positive' : ($bankBalance < -0.0001 ? 'negative' : 'zero'),
                        'is_system' => false,
                        'statement_url' => route('banks.index'),
                    ]);
                }
            }
        }

        // Sort: Positive balances first, then by balance desc
        $sortedWallets = $wallets->sortByDesc('current_balance')->values();

        $totalCash = (float) $sortedWallets->where('category', 'cash')->sum('current_balance');
        $totalBank = (float) $sortedWallets->where('category', 'bank')->sum('current_balance');
        $totalMobile = (float) $sortedWallets->where('category', 'mobile_banking')->sum('current_balance');
        $totalOther = (float) $sortedWallets->where('category', 'other')->sum('current_balance');
        $totalLiquid = $totalCash + $totalBank + $totalMobile + $totalOther;

        return [
            'currency' => $currency,
            'wallets' => $sortedWallets,
            'wallets_count' => $sortedWallets->count(),
            'total_liquid_balance' => round($totalLiquid, 2),
            'total_cash_balance' => round($totalCash, 2),
            'total_bank_balance' => round($totalBank, 2),
            'total_mobile_banking_balance' => round($totalMobile, 2),
            'total_other_balance' => round($totalOther, 2),
            'positive_wallets_count' => $sortedWallets->where('status', 'positive')->count(),
            'zero_wallets_count' => $sortedWallets->where('status', 'zero')->count(),
            'negative_wallets_count' => $sortedWallets->where('status', 'negative')->count(),
        ];
    }

    public function getPrimaryCashAccount(?string $tenantId = null): ?LedgerAccount
    {
        return LedgerAccount::getPrimaryCashAccount($tenantId);
    }

    public function getPettyCashAccount(?string $tenantId = null): ?LedgerAccount
    {
        return LedgerAccount::getPettyCashAccount($tenantId);
    }
}
