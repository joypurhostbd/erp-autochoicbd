<?php

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\GetWalletKpiDataAction;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\AccountingAuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountGroupController extends Controller
{
    public function index(Request $request, GetWalletKpiDataAction $getWalletKpiDataAction)
    {
        $query = AccountGroup::query()->with('parent', 'children', 'ledgerAccounts');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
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

        $groups = $query->orderBy('sort_order')->get()->groupBy('type');

        // Statistics
        $stats = [
            'total' => AccountGroup::query()->count(),
            'active' => AccountGroup::query()->where('is_active', true)->count(),
            'inactive' => AccountGroup::query()->where('is_active', false)->count(),
            'system' => AccountGroup::query()->where('is_system', true)->count(),
            'with_accounts' => AccountGroup::has('ledgerAccounts')->count(),
        ];

        $walletKpi = $getWalletKpiDataAction->run();

        return view('accounting.account-groups.index', compact('groups', 'stats', 'walletKpi'));
    }

    public function toggleStatus(AccountGroup $accountGroup)
    {
        if ($accountGroup->is_system) {
            return back()->with('error', 'System account groups cannot be deactivated.');
        }

        $accountGroup->is_active = ! $accountGroup->is_active;
        $accountGroup->save();

        $status = $accountGroup->is_active ? 'activated' : 'deactivated';
        AccountingAuditLog::log('update', $accountGroup, 'is_active', ! $accountGroup->is_active, $accountGroup->is_active, "Account group {$status}");

        return back()->with('success', "Account group {$status} successfully.");
    }

    public function create()
    {
        $parentGroups = AccountGroup::query()->active()->orderBy('name')->get();

        return view('accounting.account-groups.create', compact('parentGroups'));
    }

    public function store(Request $request)
    {
        $tenantId = tenant('id');
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('account_groups', 'code')->where('tenant_id', $tenantId)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'income', 'expense'])],
            'parent_id' => ['nullable', 'exists:account_groups,id'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $validated['tenant_id'] = $tenantId;
        $validated['is_system'] = false;

        $group = AccountGroup::query()->create($validated);

        AccountingAuditLog::log('create', $group, null, null, null, 'Account group created');

        return redirect()->route('account-groups.index')
            ->with('success', 'Account group created successfully.');
    }

    public function edit(AccountGroup $accountGroup)
    {
        if ($accountGroup->is_system) {
            return redirect()->route('account-groups.index')
                ->with('error', 'System account groups cannot be edited.');
        }

        $parentGroups = AccountGroup::query()->where('id', '!=', $accountGroup->id)
            ->active()
            ->orderBy('name')
            ->get();

        return view('accounting.account-groups.edit', compact('accountGroup', 'parentGroups'));
    }

    public function update(Request $request, AccountGroup $accountGroup)
    {
        if ($accountGroup->is_system) {
            return redirect()->route('account-groups.index')
                ->with('error', 'System account groups cannot be edited.');
        }

        $tenantId = tenant('id');
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('account_groups', 'code')->ignore($accountGroup->id)->where('tenant_id', $tenantId)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'income', 'expense'])],
            'parent_id' => ['nullable', 'exists:account_groups,id'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $oldValues = $accountGroup->toArray();
        $accountGroup->update($validated);

        AccountingAuditLog::log('update', $accountGroup, null, $oldValues, $accountGroup->toArray(), 'Account group updated');

        return redirect()->route('account-groups.index')
            ->with('success', 'Account group updated successfully.');
    }

    public function destroy(AccountGroup $accountGroup)
    {
        if ($accountGroup->is_system) {
            return redirect()->route('account-groups.index')
                ->with('error', 'System account groups cannot be deleted.');
        }

        if ($accountGroup->ledgerAccounts()->count() > 0) {
            return redirect()->route('account-groups.index')
                ->with('error', 'Cannot delete account group with ledger accounts.');
        }

        AccountingAuditLog::log('delete', $accountGroup, null, $accountGroup->toArray(), null, 'Account group deleted');

        $accountGroup->delete();

        return redirect()->route('account-groups.index')
            ->with('success', 'Account group deleted successfully.');
    }
}
