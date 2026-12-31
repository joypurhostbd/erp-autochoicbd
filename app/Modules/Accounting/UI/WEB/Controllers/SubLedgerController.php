<?php

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\AccountingAuditLog;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\SubLedger;
use App\Modules\Crm\Models\Customer;
use App\Modules\Hr\Models\Employee;
use App\Modules\Purchase\Models\Supplier;
use Illuminate\Http\Request;

class SubLedgerController extends Controller
{
    public function index(Request $request)
    {
        $query = SubLedger::query()->with('ledgerAccount')
            ->orderBy('name');

        if ($request->filled('type')) {
            $query->where('sub_ledger_type', $request->type);
        }
        if ($request->filled('ledger_account_id')) {
            $query->where('ledger_account_id', $request->ledger_account_id);
        }

        // If AJAX request, return JSON
        if ($request->wantsJson() || $request->ajax()) {
            $subLedgers = $query->active()->get()->map(function ($subLedger) {
                return [
                    'id' => $subLedger->id,
                    'name' => $subLedger->name,
                    'code' => $subLedger->code,
                    'ledger_account_id' => $subLedger->ledger_account_id,
                ];
            });

            return response()->json($subLedgers);
        }

        $subLedgers = $query->paginate(20);
        $controlAccounts = LedgerAccount::controlAccounts()->active()->orderBy('name')->get();

        // Statistics
        $stats = [
            'total' => SubLedger::query()->count(),
            'active' => SubLedger::query()->where('is_active', true)->count(),
            'customers' => SubLedger::query()->where('sub_ledger_type', 'customer')->count(),
            'suppliers' => SubLedger::query()->where('sub_ledger_type', 'supplier')->count(),
            'with_balance' => SubLedger::query()->where('current_balance', '!=', 0)->count(),
        ];

        return view('accounting.sub-ledgers.index', compact('subLedgers', 'controlAccounts', 'stats'));
    }

    public function create(Request $request)
    {
        $controlAccounts = LedgerAccount::controlAccounts()->active()->orderBy('name')->get();
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();
        $employees = Employee::query()->where('status', Employee::STATUS_ACTIVE)->orderBy('first_name')->orderBy('last_name')->get();

        return view('accounting.sub-ledgers.create', compact('controlAccounts', 'customers', 'suppliers', 'employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ledger_account_id' => ['required', 'exists:ledger_accounts,id'],
            'sub_ledger_type' => ['required', 'in:customer,supplier,employee,bank,cash'],
            'reference_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'opening_balance' => ['nullable', 'numeric'],
            'balance_type' => ['required', 'in:debit,credit'],
        ]);

        // Validate reference based on type
        if ($validated['sub_ledger_type'] === 'customer' && $validated['reference_id']) {
            $request->validate(['reference_id' => 'exists:customers,id']);
            $validated['reference_type'] = Customer::class;
        } elseif ($validated['sub_ledger_type'] === 'supplier' && $validated['reference_id']) {
            $request->validate(['reference_id' => 'exists:suppliers,id']);
            $validated['reference_type'] = Supplier::class;
        } elseif ($validated['sub_ledger_type'] === 'employee' && $validated['reference_id']) {
            $request->validate(['reference_id' => 'exists:employees,id']);
            $validated['reference_type'] = Employee::class;
        }

        $validated['tenant_id'] = tenant('id');
        $validated['current_balance'] = $validated['opening_balance'] ?? 0;

        $subLedger = SubLedger::query()->create($validated);

        AccountingAuditLog::log('create', $subLedger, null, null, null, 'Sub-ledger created');

        return redirect()->route('sub-ledgers.index')
            ->with('success', 'Sub-ledger created successfully.');
    }

    public function edit(SubLedger $subLedger)
    {
        $controlAccounts = LedgerAccount::controlAccounts()->active()->orderBy('name')->get();
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();
        $employees = Employee::query()->where('status', Employee::STATUS_ACTIVE)->orderBy('first_name')->orderBy('last_name')->get();

        return view('accounting.sub-ledgers.edit', compact('subLedger', 'controlAccounts', 'customers', 'suppliers', 'employees'));
    }

    public function update(Request $request, SubLedger $subLedger)
    {
        $validated = $request->validate([
            'ledger_account_id' => ['required', 'exists:ledger_accounts,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $oldValues = $subLedger->toArray();
        $subLedger->update($validated);

        AccountingAuditLog::log('update', $subLedger, null, $oldValues, $subLedger->toArray(), 'Sub-ledger updated');

        return redirect()->route('sub-ledgers.index')
            ->with('success', 'Sub-ledger updated successfully.');
    }

    public function destroy(SubLedger $subLedger)
    {
        if ($subLedger->voucherEntries()->count() > 0) {
            return redirect()->route('sub-ledgers.index')
                ->with('error', 'Cannot delete sub-ledger with transactions.');
        }

        AccountingAuditLog::log('delete', $subLedger, null, $subLedger->toArray(), null, 'Sub-ledger deleted');

        $subLedger->delete();

        return redirect()->route('sub-ledgers.index')
            ->with('success', 'Sub-ledger deleted successfully.');
    }
}
