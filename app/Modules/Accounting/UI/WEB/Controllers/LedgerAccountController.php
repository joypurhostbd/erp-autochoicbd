<?php

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\AccountingAuditLog;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Services\QuerySearchService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LedgerAccountController extends Controller
{
    public function index(Request $request)
    {
        $query = LedgerAccount::query()->with('accountGroup');

        // Search functionality
        if ($request->filled('search')) {
            app(QuerySearchService::class)->apply($query, $request->search, ['name', 'code', 'description']);
        }

        // Filter by group
        if ($request->filled('group')) {
            $query->where('account_group_id', $request->group);
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $accounts = $query->orderBy('code')->paginate(20);

        $accountGroups = AccountGroup::query()->active()->orderBy('name')->get();

        // Statistics
        $stats = [
            'total' => LedgerAccount::query()->count(),
            'active' => LedgerAccount::query()->where('is_active', true)->count(),
            'inactive' => LedgerAccount::query()->where('is_active', false)->count(),
            'control_accounts' => LedgerAccount::query()->where('is_control_account', true)->count(),
            'with_balance' => LedgerAccount::query()->where('current_balance', '!=', 0)->count(),
        ];

        $currency = Setting::getValue('currency', 'BDT');

        return view('accounting.ledger-accounts.index', compact('accounts', 'accountGroups', 'stats', 'currency'));
    }

    public function create()
    {
        $accountGroups = AccountGroup::query()->active()->orderBy('name')->get();

        return view('accounting.ledger-accounts.create', compact('accountGroups'));
    }

    public function store(Request $request)
    {
        $tenantId = tenant('id');

        $validated = $request->validate([
            'account_group_id' => ['required', 'exists:account_groups,id'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('ledger_accounts', 'code')->where('tenant_id', $tenantId)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'income', 'expense'])],
            'balance_type' => ['required', Rule::in(['debit', 'credit'])],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'is_tax_related' => ['boolean'],
            'is_control_account' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $validated['tenant_id'] = $tenantId;
        $validated['is_system'] = false;

        // Auto-generate code if not provided
        if (empty($validated['code'])) {
            $group = AccountGroup::query()->find($validated['account_group_id']);
            $lastAccount = LedgerAccount::query()->where('account_group_id', $validated['account_group_id'])
                ->where('tenant_id', $tenantId)
                ->orderBy('id', 'desc')
                ->first();

            $sequence = $lastAccount ? ((int) substr($lastAccount->code, -3)) + 1 : 1;
            $generatedCode = $group->code.str_pad($sequence, 3, '0', STR_PAD_LEFT);

            // Ensure generated code is unique within tenant
            while (LedgerAccount::query()->where('code', $generatedCode)->where('tenant_id', $tenantId)->exists()) {
                $sequence++;
                $generatedCode = $group->code.str_pad($sequence, 3, '0', STR_PAD_LEFT);
            }

            $validated['code'] = $generatedCode;
        }

        $validated['current_balance'] = $validated['opening_balance'] ?? 0;

        $account = LedgerAccount::query()->create($validated);

        AccountingAuditLog::log('create', $account, null, null, null, 'Ledger account created');

        return redirect()->route('ledger-accounts.index')
            ->with('success', 'Ledger account created successfully.');
    }

    public function edit(LedgerAccount $ledgerAccount)
    {
        if ($ledgerAccount->is_system) {
            return redirect()->route('ledger-accounts.index')
                ->with('error', 'System ledger accounts cannot be edited.');
        }

        $accountGroups = AccountGroup::query()->active()->orderBy('name')->get();

        return view('accounting.ledger-accounts.edit', compact('ledgerAccount', 'accountGroups'));
    }

    public function update(Request $request, LedgerAccount $ledgerAccount)
    {
        if ($ledgerAccount->is_system) {
            return redirect()->route('ledger-accounts.index')
                ->with('error', 'System ledger accounts cannot be edited.');
        }

        $tenantId = tenant('id');

        $validated = $request->validate([
            'account_group_id' => ['required', 'exists:account_groups,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('ledger_accounts', 'code')->where('tenant_id', $tenantId)->ignore($ledgerAccount->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'income', 'expense'])],
            'balance_type' => ['required', Rule::in(['debit', 'credit'])],
            'is_tax_related' => ['boolean'],
            'is_control_account' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $oldValues = $ledgerAccount->toArray();
        $ledgerAccount->update($validated);

        AccountingAuditLog::log('update', $ledgerAccount, null, $oldValues, $ledgerAccount->toArray(), 'Ledger account updated');

        return redirect()->route('ledger-accounts.index')
            ->with('success', 'Ledger account updated successfully.');
    }

    public function destroy(LedgerAccount $ledgerAccount)
    {
        if ($ledgerAccount->is_system) {
            return redirect()->route('ledger-accounts.index')
                ->with('error', 'System ledger accounts cannot be deleted.');
        }

        if ($ledgerAccount->voucherEntries()->count() > 0) {
            return redirect()->route('ledger-accounts.index')
                ->with('error', 'Cannot delete ledger account with transactions.');
        }

        AccountingAuditLog::log('delete', $ledgerAccount, null, $ledgerAccount->toArray(), null, 'Ledger account deleted');

        $ledgerAccount->delete();

        return redirect()->route('ledger-accounts.index')
            ->with('success', 'Ledger account deleted successfully.');
    }
}
