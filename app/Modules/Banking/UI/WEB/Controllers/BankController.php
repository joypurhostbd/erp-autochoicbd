<?php

namespace App\Modules\Banking\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Services\BankingAccountingService;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Banking\Actions\CreateBankAction;
use App\Modules\Banking\Actions\DeleteBankAction;
use App\Modules\Banking\Actions\GetBankAction;
use App\Modules\Banking\Actions\ListBanksAction;
use App\Modules\Banking\Actions\UpdateBankAction;
use App\Modules\Banking\Models\Bank;
use App\Modules\Banking\Models\BankTransfer;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Sales\Models\Payment;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BankController extends Controller
{
    private function currencyCode(): string
    {
        return (string) Setting::getValue('currency', 'BDT');
    }

    private function calculateAvailableCashForWarehouse(int $warehouseId): ?float
    {
        $result = app(CashRegisterSessionService::class)->calculateAvailableCashForWarehouse($warehouseId, auth()->id());

        return (float) $result['available'];
    }

    /**
     * JSON endpoint for fund transfer modal "Available" balance (cash or bank).
     */
    public function availableBalance(Request $request)
    {
        $validated = $request->validate([
            'source' => 'required|string|in:cash,bank',
            'bank_id' => 'nullable|integer',
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
        ]);

        if ($validated['source'] === 'bank') {
            $bankId = (int) ($validated['bank_id'] ?? 0);
            $bank = $bankId ? Bank::query()->find($bankId) : null;
            if (! $bank) {
                return response()->json(['available' => null], 404);
            }

            return response()->json(['available' => (float) $bank->opening_balance]);
        }

        $storeCash = (float) Setting::getValue('store_cash_balance', 0);

        $warehouseId = $validated['warehouse_id']
            ?? (CashRegisterSession::query()
                ->where('user_id', auth()->id())
                ->where('status', CashRegisterSession::STATUS_OPEN)
                ->orderByDesc('opened_at')
                ->value('warehouse_id'))
            ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
            ?? Warehouse::query()->where('is_active', true)->value('id');

        if (! $warehouseId) {
            return response()->json(['available' => max(0, $storeCash)]);
        }

        $available = $this->calculateAvailableCashForWarehouse((int) $warehouseId);

        return response()->json(['available' => max(0, (float) ($available ?? $storeCash))]);
    }

    public function index(Request $request)
    {
        return ListBanksAction::make()->asController($request);
    }

    /**
     * JSON endpoint for AJAX transaction volume by bank (date + search).
     */
    public function transactionSummary(Request $request)
    {
        $dateFrom = $request->filled('date_from') ? $request->get('date_from') : null;
        $dateTo = $request->filled('date_to') ? $request->get('date_to') : null;
        $search = $request->filled('search') ? trim($request->get('search')) : null;

        $totalsByBank = Payment::query()
            ->whereNotNull('bank_id')
            ->where('status', Payment::STATUS_COMPLETED)
            ->when($dateFrom, fn ($q) => $q->whereDate('paid_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('paid_at', '<=', $dateTo))
            ->selectRaw('bank_id, sum(amount) as total, count(*) as count')
            ->groupBy('bank_id')
            ->get()
            ->keyBy('bank_id');

        $bankIds = $totalsByBank->keys()->toArray();
        $banksQuery = Bank::whereIn('id', $bankIds);
        if ($search) {
            $term = '%'.$search.'%';
            $banksQuery->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)->orWhere('code', 'like', $term);
            });
        }
        $banksForTotals = $bankIds ? $banksQuery->get()->keyBy('id') : collect();

        $transactionSummary = $totalsByBank->map(function ($row) use ($banksForTotals) {
            $bank = $banksForTotals->get($row->bank_id);
            if (! $bank) {
                return null;
            }

            return [
                'bank_name' => $bank->name,
                'total' => (float) $row->total,
                'count' => (int) $row->count,
            ];
        })->filter()->sortByDesc('total')->values();

        $grandTotalByBank = $transactionSummary->sum('total');
        $totalCount = $transactionSummary->sum('count');

        $cashQuery = Payment::query()
            ->where('payment_method', Payment::METHOD_CASH)
            ->where('status', Payment::STATUS_COMPLETED)
            ->when($dateFrom, fn ($q) => $q->whereDate('paid_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('paid_at', '<=', $dateTo));
        $cashTotal = (float) (clone $cashQuery)->sum('amount');
        $cashCount = (int) (clone $cashQuery)->count();

        return response()->json([
            'transaction_summary' => $transactionSummary->values()->all(),
            'grand_total' => $grandTotalByBank,
            'total_count' => $totalCount,
            'cash_total' => $cashTotal,
            'cash_count' => $cashCount,
        ]);
    }

    public function show(Request $request, Bank $bank)
    {
        return GetBankAction::make()->asController(request());
    }

    /**
     * JSON endpoint for AJAX transaction list (filter + search + pagination).
     */
    public function transactions(Request $request, Bank $bank)
    {
        $dateFrom = $request->filled('date_from') ? $request->get('date_from') : null;
        $dateTo = $request->filled('date_to') ? $request->get('date_to') : null;
        $search = $request->filled('search') ? trim($request->get('search')) : null;

        $paymentsQuery = $bank->payments()
            ->where('status', Payment::STATUS_COMPLETED)
            ->when($dateFrom, fn ($q) => $q->whereDate('paid_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('paid_at', '<=', $dateTo))
            ->when($search, function ($q) use ($search) {
                $term = '%'.$search.'%';
                $q->where(function ($q2) use ($term) {
                    $q2->where('reference_number', 'like', $term)
                        ->orWhere('payment_number', 'like', $term)
                        ->orWhereHas('salesOrder', fn ($o) => $o->where('order_number', 'like', $term));
                });
            })
            ->with('salesOrder:id,order_number');

        $totalAmount = (clone $paymentsQuery)->sum('amount');
        $transactionCount = (clone $paymentsQuery)->count();
        $payments = $paymentsQuery->orderByDesc('paid_at')->paginate(15);

        $items = $payments->getCollection()->map(function ($payment) {
            $order = $payment->salesOrder;

            return [
                'paid_at' => $payment->paid_at ? $payment->paid_at->format('M j, Y H:i') : '—',
                'amount' => number_format($payment->amount, 2),
                'reference' => $payment->reference_number ?? $payment->payment_number ?? '—',
                'order_number' => $order ? $order->order_number : null,
                'order_id' => $order ? $order->id : null,
                'order_url' => $order ? route('sales-orders.show', $order) : null,
            ];
        });

        return response()->json([
            'total_amount' => (float) $totalAmount,
            'transaction_count' => (int) $transactionCount,
            'payments' => $items,
            'pagination' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
                'prev_url' => $payments->previousPageUrl(),
                'next_url' => $payments->nextPageUrl(),
            ],
        ]);
    }

    public function create()
    {
        return view('banks.create');
    }

    public function store(Request $request)
    {
        return CreateBankAction::make()->asController($request);
    }

    public function edit(Bank $bank)
    {
        return view('banks.edit', compact('bank'));
    }

    public function update(Request $request, Bank $bank)
    {
        return UpdateBankAction::make()->asController($request);
    }

    public function destroy(Bank $bank)
    {
        return DeleteBankAction::make()->asController(request());
    }

    /**
     * Store a fund transfer: Cash↔Bank or Bank→Bank.
     */
    public function storeFundTransfer(Request $request)
    {
        $currency = $this->currencyCode();
        $validator = Validator::make($request->all(), [
            'from_bank_id' => 'required|string',
            'to_bank_id' => 'required|string|different:from_bank_id',
            'amount' => 'required|numeric|min:0.01',
            'transferred_at' => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
            'warehouse_id' => 'nullable|exists:warehouses,id',
        ]);
        if ($validator->fails()) {
            return redirect()->route('banks.index')->withInput()->withErrors($validator)->with('open_modal', 'fund-transfer');
        }
        $validated = $validator->validated();

        $from = $validated['from_bank_id'];
        $to = $validated['to_bank_id'];
        $amount = (float) $validated['amount'];
        $warehouseId = $validated['warehouse_id'] ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
            ?? Warehouse::query()->where('is_active', true)->value('id');
        $transferredAt = app(CashRegisterSessionService::class)->normalizeTransferDateTime($validated['transferred_at'] ?? null);

        // Cash → Bank (deposit)
        if ($from === 'cash' && $to !== 'cash') {
            $bank = Bank::query()->find($to);
            if (! $bank) {
                return redirect()->route('banks.index')->withInput()->withErrors(['to_bank_id' => 'Invalid destination bank.'])->with('open_modal', 'fund-transfer');
            }
            $tenantId = tenant('id');
            $availableCash = $this->calculateAvailableCashForWarehouse((int) $warehouseId);
            if ($availableCash === null) {
                return redirect()->route('banks.index')
                    ->withInput()
                    ->with('error', 'No open cash register session found for this warehouse.')
                    ->with('open_modal', 'fund-transfer');
            }
            if ($availableCash < $amount) {
                return redirect()->route('banks.index')
                    ->withInput()
                    ->with('error', 'Insufficient cash. Available: '.number_format($availableCash, 2).' '.$currency.'.')
                    ->with('open_modal', 'fund-transfer');
            }

            app('db')->transaction(function () use ($tenantId, $validated, $bank, $amount, $warehouseId, $transferredAt) {
                $lockedBank = Bank::whereKey($bank->id)->lockForUpdate()->firstOrFail();

                $movement = CashBankMovement::query()->create([
                    'tenant_id' => $tenantId,
                    'type' => CashBankMovement::TYPE_DEPOSIT,
                    'bank_id' => $lockedBank->id,
                    'warehouse_id' => $warehouseId,
                    'amount' => $amount,
                    'transferred_at' => $transferredAt,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                $lockedBank->increment('opening_balance', $amount);

                $cashBalance = (float) Setting::getValue('store_cash_balance', 0);
                Setting::setValue('store_cash_balance', (string) max(0, $cashBalance - $amount), 'float', 'store', 'Store cash on hand');

                if (class_exists(BankingAccountingService::class)) {
                    app(BankingAccountingService::class)->postCashMovement($movement);
                }
            });

            return redirect()->route('banks.index')
                ->with('success', 'Transferred '.number_format($amount, 2).' '.$currency.' from Cash to '.$bank->name.'.');
        }

        // Bank → Cash (withdrawal)
        if ($to === 'cash' && $from !== 'cash') {
            $bank = Bank::query()->find($from);
            if (! $bank) {
                return redirect()->route('banks.index')->withInput()->withErrors(['from_bank_id' => 'Invalid source bank.'])->with('open_modal', 'fund-transfer');
            }
            $tenantId = tenant('id');
            try {
                app('db')->transaction(function () use ($tenantId, $validated, $bank, $amount, $warehouseId, $transferredAt) {
                    $lockedBank = Bank::whereKey($bank->id)->lockForUpdate()->firstOrFail();
                    $bankBalance = (float) $lockedBank->opening_balance;
                    if ($bankBalance < $amount) {
                        throw new \RuntimeException('INSUFFICIENT_BANK:'.$bankBalance);
                    }

                    $movement = CashBankMovement::query()->create([
                        'tenant_id' => $tenantId,
                        'type' => CashBankMovement::TYPE_WITHDRAWAL,
                        'bank_id' => $lockedBank->id,
                        'warehouse_id' => $warehouseId,
                        'amount' => $amount,
                        'transferred_at' => $transferredAt,
                        'reference_number' => $validated['reference_number'] ?? null,
                        'notes' => $validated['notes'] ?? null,
                        'created_by' => auth()->id(),
                    ]);

                    $lockedBank->decrement('opening_balance', $amount);

                    $cashBalance = (float) Setting::getValue('store_cash_balance', 0);
                    Setting::setValue('store_cash_balance', (string) ($cashBalance + $amount), 'float', 'store', 'Store cash on hand');

                    if (class_exists(BankingAccountingService::class)) {
                        app(BankingAccountingService::class)->postCashMovement($movement);
                    }
                });
            } catch (\RuntimeException $e) {
                if (str_starts_with($e->getMessage(), 'INSUFFICIENT_BANK:')) {
                    $available = (float) str_replace('INSUFFICIENT_BANK:', '', $e->getMessage());

                    return redirect()->route('banks.index')
                        ->withInput()
                        ->with('error', 'Insufficient balance in '.$bank->name.'. Available: '.number_format($available, 2).' '.$currency.'.')
                        ->with('open_modal', 'fund-transfer');
                }
                throw $e;
            }

            return redirect()->route('banks.index')
                ->with('success', 'Transferred '.number_format($amount, 2).' '.$currency.' from '.$bank->name.' to Cash.');
        }

        // Bank → Bank
        $fromBank = Bank::query()->find($from);
        $toBank = Bank::query()->find($to);
        if (! $fromBank || ! $toBank) {
            return redirect()->route('banks.index')->withInput()->withErrors(['from_bank_id' => 'Invalid bank selection.'])->with('open_modal', 'fund-transfer');
        }

        $tenantId = tenant('id');
        try {
            app('db')->transaction(function () use ($tenantId, $validated, $fromBank, $toBank, $amount, $transferredAt) {
                // Lock banks in a consistent order to avoid deadlocks
                $ids = [$fromBank->id, $toBank->id];
                sort($ids);
                $lockedBanks = Bank::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

                $lockedFrom = $lockedBanks->get($fromBank->id);
                $lockedTo = $lockedBanks->get($toBank->id);
                if (! $lockedFrom || ! $lockedTo) {
                    throw new \RuntimeException('INVALID_BANKS');
                }

                $fromBalance = (float) $lockedFrom->opening_balance;
                if ($fromBalance < $amount) {
                    throw new \RuntimeException('INSUFFICIENT_BANK:'.$fromBalance);
                }

                $transfer = BankTransfer::query()->create([
                    'tenant_id' => $tenantId,
                    'from_bank_id' => $lockedFrom->id,
                    'to_bank_id' => $lockedTo->id,
                    'amount' => $amount,
                    'transferred_at' => $transferredAt,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                $lockedFrom->decrement('opening_balance', $amount);
                $lockedTo->increment('opening_balance', $amount);

                if (class_exists(BankingAccountingService::class)) {
                    app(BankingAccountingService::class)->postBankTransfer($transfer);
                }
            });
        } catch (\RuntimeException $e) {
            if (str_starts_with($e->getMessage(), 'INSUFFICIENT_BANK:')) {
                $available = (float) str_replace('INSUFFICIENT_BANK:', '', $e->getMessage());

                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Insufficient balance in source bank. Available: '.number_format($available, 2).' '.$currency.'.')
                    ->with('open_modal', 'fund-transfer');
            }
            throw $e;
        }

        return redirect()->route('banks.index')
            ->with('success', 'Fund transfer of '.number_format($amount, 2).' '.$currency.' from '.$fromBank->name.' to '.$toBank->name.' completed.');
    }

    /**
     * Deposit cash to a bank (cash → bank).
     */
    public function storeCashDeposit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'bank_id' => 'required|exists:banks,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'amount' => 'required|numeric|min:0.01',
            'transferred_at' => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return redirect()->route('banks.index')->withInput()->withErrors($validator)->with('open_modal', 'deposit');
        }
        $validated = $validator->validated();

        $bank = Bank::findOrFail($validated['bank_id']);
        $warehouseId = $validated['warehouse_id'] ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
            ?? Warehouse::query()->where('is_active', true)->value('id');
        $amount = (float) $validated['amount'];
        $transferredAt = app(CashRegisterSessionService::class)->normalizeTransferDateTime($validated['transferred_at'] ?? null);

        $lockKey = 'store_cash_balance_'.tenant('id');

        return Cache::lock($lockKey, 10)->block(5, function () use ($validated, $bank, $amount, $transferredAt, $warehouseId) {
            $cashBalance = (float) Setting::getValue('store_cash_balance', 0);
            if ($cashBalance < $amount) {
                return redirect()->route('banks.index')
                    ->withInput()
                    ->with('error', 'Insufficient cash on hand. Available: '.number_format($cashBalance, 2).' BDT.')
                    ->with('open_modal', 'deposit');
            }

            app('db')->transaction(function () use ($validated, $bank, $amount, $cashBalance, $warehouseId, $transferredAt) {
                $movement = CashBankMovement::query()->create([
                    'tenant_id' => tenant('id'),
                    'type' => CashBankMovement::TYPE_DEPOSIT,
                    'bank_id' => $bank->id,
                    'warehouse_id' => $warehouseId,
                    'amount' => $amount,
                    'transferred_at' => $transferredAt,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);
                Setting::setValue('store_cash_balance', (string) ($cashBalance - $amount), 'float', 'store', 'Store cash on hand');
                $bank->increment('opening_balance', $amount);

                if (class_exists(BankingAccountingService::class)) {
                    app(BankingAccountingService::class)->postCashMovement($movement);
                }
            });

            return redirect()->route('banks.index')
                ->with('success', 'Deposited '.number_format($amount, 2).' BDT to '.$bank->name.'.');
        });
    }

    /**
     * Withdraw cash from a bank (bank → cash).
     */
    public function storeCashWithdrawal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'bank_id' => 'required|exists:banks,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'amount' => 'required|numeric|min:0.01',
            'transferred_at' => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return redirect()->route('banks.index')->withInput()->withErrors($validator)->with('open_modal', 'withdraw');
        }
        $validated = $validator->validated();

        $bank = Bank::findOrFail($validated['bank_id']);
        $warehouseId = $validated['warehouse_id'] ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
            ?? Warehouse::query()->where('is_active', true)->value('id');
        $amount = (float) $validated['amount'];
        $transferredAt = app(CashRegisterSessionService::class)->normalizeTransferDateTime($validated['transferred_at'] ?? null);

        $lockKey = 'store_cash_balance_'.tenant('id');

        return Cache::lock($lockKey, 10)->block(5, function () use ($validated, $bank, $amount, $transferredAt, $warehouseId) {
            $bank->refresh();
            $bankBalance = (float) $bank->opening_balance;
            $cashBalance = (float) Setting::getValue('store_cash_balance', 0);

            if ($bankBalance < $amount) {
                return redirect()->route('banks.index')
                    ->withInput()
                    ->with('error', 'Insufficient balance in bank. Available: '.number_format($bankBalance, 2).' BDT.')
                    ->with('open_modal', 'withdraw');
            }

            app('db')->transaction(function () use ($validated, $bank, $amount, $cashBalance, $warehouseId, $transferredAt) {
                $movement = CashBankMovement::query()->create([
                    'tenant_id' => tenant('id'),
                    'type' => CashBankMovement::TYPE_WITHDRAWAL,
                    'bank_id' => $bank->id,
                    'warehouse_id' => $warehouseId,
                    'amount' => $amount,
                    'transferred_at' => $transferredAt,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);
                $bank->decrement('opening_balance', $amount);
                Setting::setValue('store_cash_balance', (string) ($cashBalance + $amount), 'float', 'store', 'Store cash on hand');

                if (class_exists(BankingAccountingService::class)) {
                    app(BankingAccountingService::class)->postCashMovement($movement);
                }
            });

            return redirect()->route('banks.index')
                ->with('success', 'Withdrew '.number_format($amount, 2).' BDT from '.$bank->name.' to cash.');
        });
    }

    /**
     * Add cash to store (increase cash on hand).
     */
    public function storeAddCash(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'amount' => 'required|numeric|min:0.01',
            'transferred_at' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return redirect()->route('banks.index')->withInput()->withErrors($validator)->with('open_modal', 'add_cash');
        }
        $validated = $validator->validated();

        $amount = (float) $validated['amount'];
        $warehouseId = $validated['warehouse_id'] ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
            ?? Warehouse::query()->where('is_active', true)->value('id');
        $transferredAt = app(CashRegisterSessionService::class)->normalizeTransferDateTime($validated['transferred_at'] ?? null);

        $lockKey = 'store_cash_balance_'.tenant('id');

        return Cache::lock($lockKey, 10)->block(5, function () use ($validated, $amount, $warehouseId, $transferredAt) {
            $cashBalance = (float) Setting::getValue('store_cash_balance', 0);

            app('db')->transaction(function () use ($validated, $amount, $cashBalance, $warehouseId, $transferredAt) {
                $movement = CashBankMovement::query()->create([
                    'tenant_id' => tenant('id'),
                    'type' => CashBankMovement::TYPE_ADD_CASH,
                    'bank_id' => null,
                    'warehouse_id' => $warehouseId,
                    'amount' => $amount,
                    'transferred_at' => $transferredAt,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);
                Setting::setValue('store_cash_balance', (string) ($cashBalance + $amount), 'float', 'store', 'Store cash on hand');

                if (class_exists(BankingAccountingService::class)) {
                    app(BankingAccountingService::class)->postCashMovement($movement);
                }
            });

            return redirect()->route('banks.index')
                ->with('success', 'Added '.number_format($amount, 2).' BDT to cash on hand.');
        });
    }

    /**
     * Remove cash from store (decrease cash on hand).
     */
    public function storeRemoveCash(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'amount' => 'required|numeric|min:0.01',
            'transferred_at' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return redirect()->route('banks.index')->withInput()->withErrors($validator)->with('open_modal', 'remove_cash');
        }
        $validated = $validator->validated();

        $amount = (float) $validated['amount'];
        $warehouseId = $validated['warehouse_id'] ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
            ?? Warehouse::query()->where('is_active', true)->value('id');
        $transferredAt = app(CashRegisterSessionService::class)->normalizeTransferDateTime($validated['transferred_at'] ?? null);

        $lockKey = 'store_cash_balance_'.tenant('id');

        return Cache::lock($lockKey, 10)->block(5, function () use ($validated, $amount, $warehouseId, $transferredAt) {
            $cashBalance = (float) Setting::getValue('store_cash_balance', 0);
            if ($cashBalance < $amount) {
                return redirect()->route('banks.index')
                    ->withInput()
                    ->with('error', 'Insufficient cash on hand. Available: '.number_format($cashBalance, 2).' BDT.')
                    ->with('open_modal', 'remove_cash');
            }

            app('db')->transaction(function () use ($validated, $amount, $cashBalance, $warehouseId, $transferredAt) {
                $movement = CashBankMovement::query()->create([
                    'tenant_id' => tenant('id'),
                    'type' => CashBankMovement::TYPE_REMOVE_CASH,
                    'bank_id' => null,
                    'warehouse_id' => $warehouseId,
                    'amount' => $amount,
                    'transferred_at' => $transferredAt,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);
                Setting::setValue('store_cash_balance', (string) ($cashBalance - $amount), 'float', 'store', 'Store cash on hand');

                if (class_exists(BankingAccountingService::class)) {
                    app(BankingAccountingService::class)->postCashMovement($movement);
                }
            });

            return redirect()->route('banks.index')
                ->with('success', 'Removed '.number_format($amount, 2).' BDT from cash on hand.');
        });
    }
}
