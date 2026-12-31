<?php

namespace App\Modules\Banking\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;

class CashRegisterController extends Controller
{
    /**
     * Display cash register sessions.
     */
    public function index(Request $request)
    {
        $query = CashRegisterSession::with(['warehouse', 'user', 'closer'])
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->date_from, fn ($q, $date) => $q->whereDate('opened_at', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->whereDate('opened_at', '<=', $date));

        $sessions = $query->orderBy('opened_at', 'desc')->paginate(20);
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('cash-register.index', compact('sessions', 'warehouses'));
    }

    /**
     * Show form to open cash register session.
     */
    public function create(Request $request)
    {
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        $defaultWarehouseId = $request->warehouse_id
            ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
            ?? $warehouses->first()?->id;

        $lastSession = null;
        $suggestedOpeningCash = 0;
        $activeWarehouseSession = null;

        if ($defaultWarehouseId) {
            $activeWarehouseSession = CashRegisterSession::query()
                ->where('warehouse_id', $defaultWarehouseId)
                ->where('status', CashRegisterSession::STATUS_OPEN)
                ->with(['user'])
                ->first();

            $lastSession = CashRegisterSession::query()->where('warehouse_id', $defaultWarehouseId)
                ->where('status', CashRegisterSession::STATUS_CLOSED)
                ->orderBy('closed_at', 'desc')
                ->with(['user', 'closer'])
                ->first();

            if ($lastSession && $lastSession->actual_cash) {
                $suggestedOpeningCash = $lastSession->actual_cash;
            }
        }

        // Optional: default session closing time (HH:MM, 24h) from tenant settings
        $defaultClosingTime = Setting::getValue('cash_session_default_closing_time', null);

        return view('cash-register.create', compact('warehouses', 'lastSession', 'suggestedOpeningCash', 'defaultWarehouseId', 'defaultClosingTime', 'activeWarehouseSession'));
    }

    /**
     * Open a new cash register session.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'opening_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Check if an active session already exists for this warehouse
        $activeWarehouseSession = CashRegisterSession::query()
            ->where('warehouse_id', $validated['warehouse_id'])
            ->where('status', CashRegisterSession::STATUS_OPEN)
            ->with(['user'])
            ->first();

        if ($activeWarehouseSession) {
            session()->forget('cash_session_required');

            if ($activeWarehouseSession->user_id === auth()->id()) {
                return redirect()
                    ->route('cash-register.show', $activeWarehouseSession->id)
                    ->with('info', 'You already have an open session for this warehouse.');
            }

            $openerName = $activeWarehouseSession->user?->name ?? 'Staff';

            return redirect()
                ->route('cash-register.show', $activeWarehouseSession->id)
                ->with('info', "An active cash register session ({$activeWarehouseSession->session_number}) opened by {$openerName} is already running for this warehouse.");
        }

        $session = CashRegisterSession::query()->create([
            'tenant_id' => tenant('id'),
            'warehouse_id' => $validated['warehouse_id'],
            'user_id' => auth()->id(),
            'opening_cash' => $validated['opening_cash'],
            'notes' => $validated['notes'] ?? null,
            'status' => CashRegisterSession::STATUS_OPEN,
        ]);

        session()->forget('cash_session_required');

        return redirect()
            ->route('cash-register.show', $session->id)
            ->with('success', 'Cash register session opened successfully!');
    }

    /**
     * Show cash register session details.
     */
    public function show($id)
    {
        $session = CashRegisterSession::with(['warehouse', 'user', 'closer'])->findOrFail($id);

        // Get sales orders for this session
        $salesOrders = SalesOrder::query()->where('warehouse_id', $session->warehouse_id)
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()])
            ->with(['customer', 'items'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Ensure all sales orders have up-to-date totals
        foreach ($salesOrders as $order) {
            $order->calculateTotals();
            $order->refresh();
        }

        // Get purchase orders for this session
        $purchaseOrders = PurchaseOrder::query()->where('warehouse_id', $session->warehouse_id)
            ->where('status', PurchaseOrder::STATUS_RECEIVED)
            ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()])
            ->with(['supplier', 'items', 'payments'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Ensure all purchase orders have up-to-date totals
        foreach ($purchaseOrders as $order) {
            $order->calculateTotals();
            $order->refresh();
        }

        // Get all cash payments made for purchase orders during this session
        // This includes payments made from both PO page and supplier page (via PurchaseOrderPayment records)
        $cashPurchasePayments = PurchaseOrderPayment::whereHas('purchaseOrder', function ($query) use ($session) {
            $query->where('warehouse_id', $session->warehouse_id);
        })
            ->where('payment_method', 'cash')
            ->where('status', PurchaseOrderPayment::STATUS_COMPLETED)
            ->whereBetween('paid_at', [$session->opened_at, $session->closed_at ?? now()])
            ->sum('amount') ?? 0;

        // Get adjustments (stock adjustments) for this session
        $adjustments = StockLedger::query()->where('warehouse_id', $session->warehouse_id)
            ->where('transaction_type', StockLedger::TYPE_ADJUSTMENT)
            ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()])
            ->with(['product', 'batch', 'creator'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Get cash expenses for this session
        $expenses = Expense::query()
            ->where(function ($q) use ($session) {
                $q->where('warehouse_id', $session->warehouse_id)
                    ->orWhereNull('warehouse_id');
            })
            ->where(function ($q) {
                $q->where('payment_method', 'cash')
                    ->orWhereNull('payment_method');
            })
            ->whereBetween('expense_date', [$session->opened_at, $session->closed_at ?? now()])
            ->with(['user', 'creator'])
            ->orderBy('expense_date', 'desc')
            ->get();

        // Get order due collections (cash payments on older orders made during this session)
        $orderDuePayments = Payment::query()
            ->whereHas('salesOrder', function ($query) use ($session) {
                $query->where('warehouse_id', $session->warehouse_id)
                    ->where('status', SalesOrder::STATUS_COMPLETED)
                    ->where('created_at', '<', $session->opened_at);
            })
            ->where('payment_method', 'cash')
            ->where('status', Payment::STATUS_COMPLETED)
            ->where(function ($q) use ($session) {
                $q->whereBetween('paid_at', [$session->opened_at, $session->closed_at ?? now()])
                    ->orWhere(function ($fallbackQ) use ($session) {
                        $fallbackQ->whereNull('paid_at')
                            ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()]);
                    });
            })
            ->with(['salesOrder.customer'])
            ->orderBy('paid_at', 'desc')
            ->get();

        // Get direct customer due collections (opening / direct due payments made in cash)
        $directDuePayments = class_exists(CustomerDueTransaction::class)
            ? CustomerDueTransaction::query()
                ->where('type', CustomerDueTransaction::TYPE_PAYMENT)
                ->where('payment_method', 'cash')
                ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()])
                ->with(['customer', 'creator'])
                ->orderBy('created_at', 'desc')
                ->get()
            : collect();

        // Calculate sales by payment method
        $salesByPaymentMethod = SalesOrder::query()->where('warehouse_id', $session->warehouse_id)
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()])
            ->selectRaw('payment_method, COUNT(*) as count, SUM(total_amount) as total, SUM(paid_amount) as paid')
            ->groupBy('payment_method')
            ->get();

        // Calculate purchase payments by payment method
        $purchasePaymentsByMethod = PurchaseOrderPayment::whereHas('purchaseOrder', function ($query) use ($session) {
            $query->where('warehouse_id', $session->warehouse_id);
        })
            ->where('status', PurchaseOrderPayment::STATUS_COMPLETED)
            ->whereBetween('paid_at', [$session->opened_at, $session->closed_at ?? now()])
            ->selectRaw('payment_method, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('payment_method')
            ->get();

        // Calculate totals
        $totalSales = $salesOrders->sum('total_amount');
        $totalSalesPaid = $salesOrders->sum('paid_amount');
        $totalPurchasePayments = $purchasePaymentsByMethod->sum('total');

        // Get supplier summary (suppliers with purchase orders during this session)
        $supplierSummary = PurchaseOrder::query()->where('warehouse_id', $session->warehouse_id)
            ->where('status', PurchaseOrder::STATUS_RECEIVED)
            ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()])
            ->with('supplier')
            ->get()
            ->groupBy('supplier_id')
            ->map(function ($orders, $supplierId) {
                $supplier = $orders->first()->supplier;

                return [
                    'supplier' => $supplier,
                    'order_count' => $orders->count(),
                    'total_amount' => $orders->sum('total_amount'),
                    'paid_amount' => $orders->sum('paid_amount'),
                    'due_amount' => $orders->sum('due_amount'),
                ];
            })
            ->values();

        // Calculate total paid amount from supplier summary (for Cash Summary)
        $supplierSummaryTotalPaid = $supplierSummary->sum('paid_amount');

        // Get supplier cash payments breakdown for display
        $supplierCashPayments = PurchaseOrderPayment::whereHas('purchaseOrder', function ($query) use ($session) {
            $query->where('warehouse_id', $session->warehouse_id);
        })
            ->where('payment_method', 'cash')
            ->where('status', PurchaseOrderPayment::STATUS_COMPLETED)
            ->whereBetween('paid_at', [$session->opened_at, $session->closed_at ?? now()])
            ->with(['purchaseOrder.supplier'])
            ->get()
            ->groupBy(function ($payment) {
                return $payment->purchaseOrder->supplier_id ?? 'unknown';
            })
            ->map(function ($payments, $supplierId) {
                $supplier = $payments->first()->purchaseOrder->supplier ?? null;

                return [
                    'supplier' => $supplier,
                    'payment_count' => $payments->count(),
                    'total_amount' => $payments->sum('amount'),
                ];
            })
            ->values();

        // Calculate supplier cash payments from supplier summary (only cash payments)
        $supplierCashPaymentsFromSummary = PurchaseOrderPayment::whereHas('purchaseOrder', function ($query) use ($session) {
            $query->where('warehouse_id', $session->warehouse_id)
                ->where('status', PurchaseOrder::STATUS_RECEIVED)
                ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()]);
        })
            ->where('payment_method', 'cash')
            ->where('status', PurchaseOrderPayment::STATUS_COMPLETED)
            ->whereBetween('paid_at', [$session->opened_at, $session->closed_at ?? now()])
            ->sum('amount') ?? 0;

        // Use centralized service for accurate, single-source-of-truth session cash calculation
        $breakdown = app(CashRegisterSessionService::class)->calculateSessionCashBreakdown($session);
        $cashSalesNew = $breakdown['cash_sales_new'];
        $cashOrderDues = $breakdown['cash_order_dues'];
        $cashDirectDues = $breakdown['cash_direct_dues'];
        $totalDueCollected = $breakdown['total_due_collected'];
        $cashSales = $breakdown['cash_sales'];
        $cashPurchasePayments = $breakdown['cash_purchase_payments'];
        $expensesDuringSession = $breakdown['expenses'];
        $cashSupplierRefunds = $breakdown['cash_supplier_refunds'];
        $customerCashRefunds = $breakdown['customer_cash_refunds'];
        $cashDeposits = $breakdown['cash_deposits'];
        $cashWithdrawals = $breakdown['cash_withdrawals'];
        $addCash = $breakdown['add_cash'];
        $removeCash = $breakdown['remove_cash'];
        $netCash = $breakdown['net_cash'];
        $recalculatedExpectedCash = $breakdown['expected_cash'];
        $expectedCash = $recalculatedExpectedCash;

        return view('cash-register.show', compact(
            'session',
            'salesOrders',
            'orderDuePayments',
            'directDuePayments',
            'purchaseOrders',
            'adjustments',
            'expenses',
            'expectedCash',
            'breakdown',
            'cashSales',
            'cashSalesNew',
            'cashOrderDues',
            'cashDirectDues',
            'totalDueCollected',
            'cashPurchasePayments',
            'expensesDuringSession',
            'cashDeposits',
            'cashWithdrawals',
            'addCash',
            'removeCash',
            'netCash',
            'recalculatedExpectedCash',
            'salesByPaymentMethod',
            'purchasePaymentsByMethod',
            'totalSales',
            'totalSalesPaid',
            'totalPurchasePayments',
            'supplierSummary',
            'supplierCashPayments',
            'supplierSummaryTotalPaid',
            'supplierCashPaymentsFromSummary',
            'cashSupplierRefunds',
            'customerCashRefunds'
        ));
    }

    /**
     * Show form to close cash register session.
     * Expected cash matches the show page (opening + net cash after payments/expenses/refunds).
     */
    public function closeForm($id)
    {
        $session = CashRegisterSession::with(['warehouse', 'user'])->findOrFail($id);

        if ($session->status === CashRegisterSession::STATUS_CLOSED) {
            return redirect()
                ->route('cash-register.show', $session->id)
                ->with('error', 'This cash register session is already closed.');
        }

        $user = auth()->user();
        $canClose = $user && (
            $session->user_id === $user->id
            || (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
            || (method_exists($user, 'hasRole') && ($user->hasRole('Super Admin') || $user->hasRole('Admin') || $user->hasRole('Store Manager')))
            || (method_exists($user, 'hasPermission') && $user->hasPermission('cash-register.close'))
        );

        if (! $canClose) {
            abort(403, 'Unauthorized to close this cash register session.');
        }

        $expectedCash = $this->getRecalculatedExpectedCash($session);

        $previousSession = CashRegisterSession::query()->where('warehouse_id', $session->warehouse_id)
            ->where('status', CashRegisterSession::STATUS_CLOSED)
            ->where('id', '!=', $session->id)
            ->orderBy('closed_at', 'desc')
            ->with(['user', 'closer'])
            ->first();

        $storeCurrency = Setting::getValue('currency', 'BDT');

        return view('cash-register.close', compact('session', 'expectedCash', 'previousSession', 'storeCurrency'));
    }

    /**
     * Close cash register session.
     */
    public function close(Request $request, $id)
    {
        $validated = $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $session = CashRegisterSession::query()
            ->where('id', $id)
            ->where('status', CashRegisterSession::STATUS_OPEN)
            ->firstOrFail();

        $user = auth()->user();
        $canClose = $user && (
            $session->user_id === $user->id
            || (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
            || (method_exists($user, 'hasRole') && ($user->hasRole('Super Admin') || $user->hasRole('Admin') || $user->hasRole('Store Manager')))
            || (method_exists($user, 'hasPermission') && $user->hasPermission('cash-register.close'))
        );

        if (! $canClose) {
            abort(403, 'Unauthorized to close this cash register session.');
        }

        $expectedCash = $this->getRecalculatedExpectedCash($session);
        $session->close((float) $validated['actual_cash'], $validated['notes'] ?? null, $expectedCash);

        $wasRequired = $request->input('cash_session_required') === 'close' || session()->pull('cash_session_required') === 'close';
        if ($wasRequired) {
            return redirect()
                ->route('cash-register.create')
                ->with('success', 'Session closed. Now register cash to start a new session.')
                ->with('cash_session_required', 'register');
        }

        return redirect()
            ->route('cash-register.show', $session->id)
            ->with('success', 'Cash register session closed successfully!');
    }

    /**
     * Same expected cash logic as show page: opening + (cash sales - cash out for purchases - expenses + supplier refunds - customer refunds).
     */
    private function getRecalculatedExpectedCash(CashRegisterSession $session): float
    {
        $breakdown = app(CashRegisterSessionService::class)->calculateSessionCashBreakdown($session);

        return (float) $breakdown['expected_cash'];
    }
}
