<?php

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\CreateExpenseAction;
use App\Modules\Accounting\Actions\DeleteExpenseAction;
use App\Modules\Accounting\Actions\GetExpenseAction;
use App\Modules\Accounting\Actions\SearchExpensesAction;
use App\Modules\Accounting\Actions\UpdateExpenseAction;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Settings\Models\Setting;
use App\Services\QuerySearchService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        return SearchExpensesAction::make()->asController($request);
    }

    public function create(Request $request)
    {
        $expenseCategories = ExpenseCategory::query()->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $banks = class_exists(Bank::class)
            ? Bank::where('is_active', true)->orderBy('name')->get()
            : collect();
        $paymentAccounts = LedgerAccount::where('type', 'asset')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('code', 'like', 'CASH%')
                    ->orWhere('code', 'like', 'BANK%')
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%cash%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%bank%']);
            })
            ->orderBy('code')
            ->get();

        $defaultWarehouseId = $request->warehouse_id
            ?? Warehouse::resolveDefaultWarehouseId(auth()->id());

        return view('accounting.expenses.create', compact(
            'expenseCategories',
            'warehouses',
            'users',
            'banks',
            'paymentAccounts',
            'defaultWarehouseId'
        ));
    }

    public function store(Request $request)
    {
        return CreateExpenseAction::make()->asController($request);
    }

    public function show($id)
    {
        return GetExpenseAction::make()->asController(request());
    }

    public function edit($id)
    {
        $expense = Expense::findOrFail($id);

        $expenseCategories = ExpenseCategory::query()->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $users = User::orderBy('name')->get();
        $banks = class_exists(Bank::class)
            ? Bank::where('is_active', true)->orderBy('name')->get()
            : collect();
        $paymentAccounts = LedgerAccount::where('type', 'asset')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('code', 'like', 'CASH%')
                    ->orWhere('code', 'like', 'BANK%')
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%cash%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%bank%']);
            })
            ->orderBy('code')
            ->get();

        // Get active cash register sessions for each warehouse
        $cashRegisterSessions = CashRegisterSession::query()->where('status', CashRegisterSession::STATUS_OPEN)
            ->with(['warehouse', 'user'])
            ->get()
            ->mapWithKeys(function ($session) use ($expense) {
                $expectedCash = $session->calculateExpectedCash();
                // Calculate cash expenses for this session (only cash, excluding current)
                $expensesDuringSession = Expense::query()->where('warehouse_id', $session->warehouse_id)
                    ->where('id', '!=', $expense->id)
                    ->where(function ($q) {
                        $q->where('payment_method', 'cash')
                            ->orWhereNull('payment_method');
                    })
                    ->whereBetween('expense_date', [$session->opened_at, $session->closed_at ?? now()])
                    ->sum('amount') ?? 0;

                // Calculate cash purchase payments during session
                $cashPurchasePayments = PurchaseOrderPayment::whereHas('purchaseOrder', function ($query) use ($session) {
                    $query->where('warehouse_id', $session->warehouse_id);
                })
                    ->where('payment_method', 'cash')
                    ->where('status', PurchaseOrderPayment::STATUS_COMPLETED)
                    ->whereBetween('paid_at', [$session->opened_at, $session->closed_at ?? now()])
                    ->sum('amount') ?? 0;

                // Calculate cash sales
                $cashSales = Payment::whereHas('salesOrder', function ($query) use ($session) {
                    $query->where('warehouse_id', $session->warehouse_id)
                        ->where('status', SalesOrder::STATUS_COMPLETED)
                        ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()]);
                })
                    ->where('payment_method', 'cash')
                    ->where('status', Payment::STATUS_COMPLETED)
                    ->sum('amount') ?? 0;

                // Current balance = opening + cash sales - cash purchases - cash expenses
                $currentBalance = $session->opening_cash + $cashSales - $cashPurchasePayments - $expensesDuringSession;

                return [$session->warehouse_id => [
                    'session_id' => $session->id,
                    'session_number' => $session->session_number,
                    'opening_cash' => $session->opening_cash,
                    'expected_cash' => $expectedCash,
                    'cash_sales' => $cashSales,
                    'cash_purchase_payments' => $cashPurchasePayments,
                    'expenses_during_session' => $expensesDuringSession,
                    'current_balance' => $currentBalance,
                    'opened_at' => $session->opened_at,
                ]];
            });

        return view('accounting.expenses.edit', compact('expense', 'expenseCategories', 'warehouses', 'users', 'cashRegisterSessions', 'banks', 'paymentAccounts'));
    }

    public function update(Request $request, $id)
    {
        return UpdateExpenseAction::make()->asController($request);
    }

    public function destroy($id)
    {
        return DeleteExpenseAction::make()->asController(request());
    }

    /**
     * Export expenses and purchase orders as PDF report.
     */
    public function export(Request $request)
    {
        // Get expenses
        $expenseQuery = Expense::with(['warehouse', 'user', 'creator'])
            ->when($request->search, fn ($q, $search) => app(QuerySearchService::class)->apply($q, $search, ['expense_number', 'expense_title', 'category', 'details']))
            ->when($request->category, fn ($q, $category) => $q->where('category', $category))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->date_from, fn ($q, $date) => $q->whereDate('expense_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->whereDate('expense_date', '<=', $date))
            ->orderBy('expense_date', 'desc')
            ->orderBy('created_at', 'desc');

        $expenses = $expenseQuery->get();

        $totalExpenses = $expenses->count();
        $totalAmount = $expenses->sum('amount');

        // Get purchase orders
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

        $purchaseOrders = $purchaseQuery->get();

        $poStats = [
            'total' => $purchaseOrders->count(),
            'total_amount' => $purchaseOrders->sum('total_amount'),
            'total_paid' => $purchaseOrders->sum('paid_amount'),
            'total_due' => $purchaseOrders->sum('due_amount'),
        ];

        // Get filter names
        $warehouseName = null;
        $userName = null;
        $supplierName = null;
        if ($request->warehouse_id) {
            $warehouse = Warehouse::query()->find($request->warehouse_id);
            $warehouseName = $warehouse ? $warehouse->name : null;
        }
        if ($request->user_id) {
            $user = User::query()->find($request->user_id);
            $userName = $user ? $user->name : null;
        }
        if ($request->po_supplier_id) {
            $supplier = Supplier::query()->find($request->po_supplier_id);
            $supplierName = $supplier ? $supplier->name : null;
        }

        $filters = [
            'search' => $request->search,
            'category' => $request->category,
            'warehouse_id' => $request->warehouse_id,
            'warehouse_name' => $warehouseName,
            'user_id' => $request->user_id,
            'user_name' => $userName,
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
            'po_search' => $request->po_search,
            'po_status' => $request->po_status,
            'po_supplier_id' => $request->po_supplier_id,
            'po_supplier_name' => $supplierName,
            'po_warehouse_id' => $request->po_warehouse_id,
            'po_date_from' => $request->po_date_from,
            'po_date_to' => $request->po_date_to,
        ];

        $storeCurrency = Setting::getValue('store_currency', 'BDT');
        $fileName = 'Expenses_Purchase_Report_'.date('Y-m-d').'.pdf';

        $pdf = Pdf::loadView('accounting.expenses.export', compact('expenses', 'purchaseOrders', 'filters', 'totalExpenses', 'totalAmount', 'poStats', 'storeCurrency'));

        return $pdf->download($fileName);
    }
}
