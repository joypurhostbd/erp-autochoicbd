<?php

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\CreateCapitalAmountAction;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\CreateCapitalAmountDto;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\CapitalAmount;
use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Requests\StoreCapitalAmountRequest;
use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;

class CapitalAmountController extends Controller
{
    /**
     * Display a listing of capital amounts.
     */
    public function index(Request $request)
    {
        $query = CapitalAmount::query()->with(['warehouse', 'user', 'creator'])
            ->when($request->search, function ($q, $search) {
                return $q->where('capital_number', 'like', "%{$search}%")
                    ->orWhere('capital_title', 'like', "%{$search}%")
                    ->orWhere('details', 'like', "%{$search}%");
            })
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->date_from, fn ($q, $date) => $q->whereDate('capital_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->whereDate('capital_date', '<=', $date))
            ->orderBy('capital_date', 'desc')
            ->orderBy('created_at', 'desc');

        $capitalAmounts = $query->paginate(20);

        // Get statistics
        $stats = [
            'total' => CapitalAmount::query()->count(),
            'total_amount' => CapitalAmount::query()->sum('amount'),
            'this_month' => CapitalAmount::whereMonth('capital_date', now()->month)
                ->whereYear('capital_date', now()->year)
                ->sum('amount'),
            'this_week' => CapitalAmount::whereBetween('capital_date', [now()->startOfWeek(), now()->endOfWeek()])
                ->sum('amount'),
            'today' => CapitalAmount::whereDate('capital_date', today())
                ->sum('amount'),
        ];

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $users = User::query()->orderBy('name')->get();

        return view('accounting.capital-amounts.index', compact('capitalAmounts', 'stats', 'warehouses', 'users'));
    }

    /**
     * Show the form for creating a new capital amount.
     */
    public function create(AccountingRepositoryInterface $accountingRepo)
    {
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $users = User::query()->orderBy('name')->get();
        $banks = Bank::query()->orderBy('name')->get();

        $defaultWarehouseId = session('warehouse_id')
            ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
            ?? $warehouses->first()?->id;

        $walletKpi = $accountingRepo->getWalletKpiData();
        $storeCashBalance = (float) ($walletKpi['total_cash_balance'] ?? 0);
        $currency = $walletKpi['currency'] ?? Setting::getValue('currency', 'BDT');

        return view('accounting.capital-amounts.create', compact('warehouses', 'users', 'banks', 'storeCashBalance', 'currency', 'defaultWarehouseId'));
    }

    /**
     * Store a newly created capital amount.
     */
    public function store(
        StoreCapitalAmountRequest $request,
        CreateCapitalAmountAction $action
    ) {
        try {
            $dto = CreateCapitalAmountDto::fromRequest($request);
            $capitalAmount = $action->run($dto);

            return redirect()->route('capital-amounts.show', $capitalAmount->id)
                ->with('success', 'Capital amount created, deposited and ledger voucher posted successfully!');
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'Failed to create capital amount: '.$e->getMessage()]);
        }
    }

    /**
     * Display the specified capital amount.
     */
    public function show($id)
    {
        $capitalAmount = CapitalAmount::query()->with(['warehouse', 'user', 'creator', 'depositBank', 'cashMovement', 'voucher'])->findOrFail($id);

        return view('accounting.capital-amounts.show', compact('capitalAmount'));
    }

    /**
     * Show the form for editing the specified capital amount (Disabled - Immutable records).
     */
    public function edit($id)
    {
        return redirect()->route('capital-amounts.show', $id)
            ->with('error', 'Capital investment entries are immutable financial records and cannot be edited.');
    }

    /**
     * Update the specified capital amount (Disabled - Immutable records).
     */
    public function update(Request $request, $id)
    {
        return redirect()->route('capital-amounts.show', $id)
            ->with('error', 'Capital investment entries are immutable financial records and cannot be edited.');
    }

    /**
     * Remove the specified capital amount (Disabled - Immutable records).
     */
    public function destroy($id)
    {
        return redirect()->route('capital-amounts.show', $id)
            ->with('error', 'Capital investment entries are immutable financial records and cannot be deleted.');
    }

    private function createDepositMovement(CapitalAmount $capitalAmount, float $amount, $warehouseId, array $data): CashBankMovement
    {
        $depositType = $data['deposit_type'] ?? 'cash';
        $bankId = ($depositType === 'bank' && ! empty($data['deposit_bank_id'])) ? $data['deposit_bank_id'] : null;

        if ($depositType === 'bank' && $bankId) {
            $bank = Bank::whereKey($bankId)->lockForUpdate()->firstOrFail();

            $movement = CashBankMovement::query()->create([
                'tenant_id' => tenant('id'),
                'type' => CashBankMovement::TYPE_DEPOSIT,
                'bank_id' => $bank->id,
                'warehouse_id' => $warehouseId,
                'amount' => $amount,
                'transferred_at' => $capitalAmount->capital_date,
                'notes' => 'Capital: '.$capitalAmount->capital_number,
                'created_by' => auth()->id(),
            ]);

            $bank->increment('opening_balance', $amount);
        } else {
            $cashBalance = (float) Setting::getValue('store_cash_balance', 0);

            $movement = CashBankMovement::query()->create([
                'tenant_id' => tenant('id'),
                'type' => CashBankMovement::TYPE_ADD_CASH,
                'bank_id' => null,
                'warehouse_id' => $warehouseId,
                'amount' => $amount,
                'transferred_at' => $capitalAmount->capital_date,
                'notes' => 'Capital: '.$capitalAmount->capital_number,
                'created_by' => auth()->id(),
            ]);

            Setting::setValue('store_cash_balance', (string) ($cashBalance + $amount), 'float', 'store', 'Store cash on hand');
        }

        return $movement;
    }

    private function reverseDepositMovement(CapitalAmount $capitalAmount, float $amount, $warehouseId): void
    {
        // 1. Reverse Cash / Bank Balance & Movement
        if ($capitalAmount->deposit_type === 'bank' && $capitalAmount->deposit_bank_id) {
            $bank = Bank::whereKey($capitalAmount->deposit_bank_id)->lockForUpdate()->first();

            if ($bank) {
                CashBankMovement::query()->create([
                    'tenant_id' => tenant('id'),
                    'type' => CashBankMovement::TYPE_WITHDRAWAL,
                    'bank_id' => $bank->id,
                    'warehouse_id' => $warehouseId,
                    'amount' => $amount,
                    'transferred_at' => now(),
                    'notes' => 'Reverse Capital: '.$capitalAmount->capital_number,
                    'created_by' => auth()->id(),
                ]);

                $bank->decrement('opening_balance', $amount);
            }
        } else {
            $cashBalance = (float) Setting::getValue('store_cash_balance', 0);

            CashBankMovement::query()->create([
                'tenant_id' => tenant('id'),
                'type' => CashBankMovement::TYPE_REMOVE_CASH,
                'bank_id' => null,
                'warehouse_id' => $warehouseId,
                'amount' => $amount,
                'transferred_at' => now(),
                'notes' => 'Reverse Capital: '.$capitalAmount->capital_number,
                'created_by' => auth()->id(),
            ]);

            Setting::setValue('store_cash_balance', (string) max(0, $cashBalance - $amount), 'float', 'store', 'Store cash on hand');
        }

        // 2. Reverse Accounting Ledger Voucher (if exists and posted)
        if ($capitalAmount->voucher_id && $voucher = Voucher::with('entries')->find($capitalAmount->voucher_id)) {
            if ($voucher->status === 'posted') {
                $accountingRepo = app(AccountingRepositoryInterface::class);
                $reversalVoucherNumber = $accountingRepo->generateVoucherNumber('journal');
                $userId = auth()->id() ?? $capitalAmount->user_id ?? $capitalAmount->created_by ?? 1;
                $reversalVoucherData = [
                    'tenant_id' => tenant('id'),
                    'voucher_type' => 'journal',
                    'voucher_number' => $reversalVoucherNumber,
                    'voucher_date' => now()->toDateString(),
                    'reference_number' => 'REV-'.$capitalAmount->capital_number,
                    'total_amount' => (float) $capitalAmount->amount,
                    'status' => 'posted',
                    'posted_by' => $userId,
                    'posted_at' => now(),
                    'created_by' => $userId,
                    'narration' => 'Reversal of Capital: '.$capitalAmount->capital_number,
                ];

                $reversalEntries = [];
                foreach ($voucher->entries as $entry) {
                    $reversalEntries[] = [
                        'ledger_account_id' => $entry->ledger_account_id,
                        'entry_type' => $entry->entry_type === 'debit' ? 'credit' : 'debit',
                        'amount' => (float) $entry->amount,
                        'narration' => 'Reversal: '.($entry->narration ?? $capitalAmount->capital_title),
                        'reference' => 'REV-'.$capitalAmount->capital_number,
                    ];
                }

                $reversalVoucher = $accountingRepo->createVoucherWithEntries($reversalVoucherData, $reversalEntries);
                $accountingRepo->markVoucherReversed($voucher, $reversalVoucher->id, $userId);
            }
        }
    }

    private function postCapitalVoucher(CapitalAmount $capitalAmount, float $amount, array $data): ?Voucher
    {
        $depositType = $data['deposit_type'] ?? 'cash';
        $bankId = ($depositType === 'bank' && ! empty($data['deposit_bank_id'])) ? $data['deposit_bank_id'] : null;

        // 1. Resolve Debit Account (Cash in Hand or Bank Asset Account)
        $debitAccount = null;
        if ($depositType === 'bank' && $bankId) {
            $bank = Bank::find($bankId);
            $debitAccount = LedgerAccount::where('type', 'asset')
                ->where(function ($q) use ($bank) {
                    if ($bank && $bank->name) {
                        $q->where('name', 'like', '%'.$bank->name.'%')
                            ->orWhere('name', 'like', '%bank%');
                    } else {
                        $q->where('name', 'like', '%bank%');
                    }
                })
                ->active()
                ->first();
        } else {
            $debitAccount = LedgerAccount::getPrimaryCashAccount();
        }

        // Auto-provision Cash/Bank Account if not present in Chart of Accounts
        if (! $debitAccount) {
            $assetGroup = $depositType === 'bank'
                ? (AccountGroup::where('code', 'BANK')->first() ?? AccountGroup::where('type', 'asset')->first())
                : (AccountGroup::where('code', 'CASH')->first() ?? AccountGroup::where('type', 'asset')->first());

            $debitAccount = LedgerAccount::create([
                'tenant_id' => tenant('id'),
                'account_group_id' => $assetGroup?->id,
                'code' => $depositType === 'bank' ? 'BANK001' : 'CASH001',
                'name' => $depositType === 'bank' ? ($bank?->name ?? 'Primary Bank Account') : 'Main Cash Account',
                'type' => 'asset',
                'balance_type' => 'debit',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ]);
        }

        // 2. Resolve Credit Account (Owner's Capital / Equity Account)
        $creditAccount = LedgerAccount::where('type', 'equity')
            ->where(function ($q) {
                $q->where('name', 'like', '%capital%')
                    ->orWhere('name', 'like', '%equity%')
                    ->orWhere('code', '3010');
            })
            ->active()
            ->first();

        // Auto-provision Capital Account if not present in Chart of Accounts
        if (! $creditAccount) {
            $equityGroup = AccountGroup::where('code', 'CAPITAL')->first() ?? AccountGroup::where('type', 'equity')->first();
            $creditAccount = LedgerAccount::create([
                'tenant_id' => tenant('id'),
                'account_group_id' => $equityGroup?->id,
                'code' => 'CAP001',
                'name' => "Owner's Capital",
                'type' => 'equity',
                'balance_type' => 'credit',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ]);
        }

        /** @var AccountingRepositoryInterface $accountingRepo */
        $accountingRepo = app(AccountingRepositoryInterface::class);
        $voucherDate = $capitalAmount->capital_date ? $capitalAmount->capital_date->toDateString() : now()->toDateString();
        $voucherNumber = $accountingRepo->generateVoucherNumber('receipt');

        $voucherData = [
            'tenant_id' => tenant('id'),
            'voucher_type' => 'receipt',
            'voucher_number' => $voucherNumber,
            'voucher_date' => $voucherDate,
            'reference_number' => $capitalAmount->capital_number,
            'total_amount' => $amount,
            'status' => 'posted',
            'posted_by' => auth()->id(),
            'posted_at' => now(),
            'created_by' => auth()->id(),
            'narration' => 'Capital Deposit: '.$capitalAmount->capital_title,
        ];

        $entriesData = [
            [
                'ledger_account_id' => $debitAccount->id,
                'entry_type' => 'debit',
                'amount' => $amount,
                'narration' => 'Capital received in '.($depositType === 'bank' ? 'Bank' : 'Cash'),
                'reference' => $capitalAmount->capital_number,
            ],
            [
                'ledger_account_id' => $creditAccount->id,
                'entry_type' => 'credit',
                'amount' => $amount,
                'narration' => 'Capital injection: '.$capitalAmount->capital_title,
                'reference' => $capitalAmount->capital_number,
            ],
        ];

        return $accountingRepo->createVoucherWithEntries($voucherData, $entriesData);
    }
}
