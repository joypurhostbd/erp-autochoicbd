<?php

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\LedgerAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ExpenseCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = ExpenseCategory::with('ledgerAccount')
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($request->is_active !== null && $request->is_active !== '', fn ($q) => $q->where('is_active', $request->is_active))
            ->orderBy('sort_order')
            ->orderBy('name');

        $categories = $query->paginate(20);

        // Aggregated query to count and sum expenses per category (avoid N+1 queries)
        $categoryNames = $categories->pluck('name')->toArray();
        $expenseStats = Expense::query()
            ->whereIn('category', $categoryNames)
            ->select('category', DB::raw('count(*) as count'), DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->get()
            ->keyBy('category');

        foreach ($categories as $category) {
            $category->expenses_count = $expenseStats[$category->name]->count ?? 0;
            $category->expenses_total = (float) ($expenseStats[$category->name]->total ?? 0);
        }

        // Statistics
        $stats = [
            'total' => ExpenseCategory::query()->count(),
            'active' => ExpenseCategory::query()->where('is_active', true)->count(),
            'inactive' => ExpenseCategory::query()->where('is_active', false)->count(),
            'total_expenses' => Expense::whereNotNull('category')->count(),
            'total_amount' => (float) Expense::sum('amount'),
        ];

        return view('accounting.expense-categories.index', compact('categories', 'stats'));
    }

    public function create()
    {
        $expenseAccounts = LedgerAccount::where('type', 'expense')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
        $accountGroups = AccountGroup::where('type', 'expense')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('accounting.expense-categories.create', compact('expenseAccounts', 'accountGroups'));
    }

    public function store(Request $request)
    {
        $tenantId = tenant('id');
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_categories', 'name')->where('tenant_id', $tenantId),
            ],
            'description' => 'nullable|string|max:500',
            'ledger_account_id' => 'nullable|integer',
            'account_group_id' => 'nullable|integer',
            'balance_sheet_type' => 'nullable|in:asset,liability,equity',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['tenant_id'] = $tenantId;
        $validated['balance_sheet_type'] = $validated['balance_sheet_type'] ?? 'liability';
        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        // If no ledger account chosen, auto-create one under the chosen or default expense group
        if (empty($validated['ledger_account_id'])) {
            $groupId = $validated['account_group_id'] ?? null;
            $group = $groupId ? AccountGroup::find($groupId) : null;
            if (! $group) {
                $group = AccountGroup::where('code', 'OP_EXPENSE')
                    ->where('tenant_id', $tenantId)
                    ->first()
                    ?? AccountGroup::where('type', 'expense')
                        ->where('tenant_id', $tenantId)
                        ->first();
            }

            if ($group) {
                $codePrefix = 'EXP_'.strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['name']), 0, 6));
                if (strlen($codePrefix) < 5) {
                    $codePrefix = 'EXP_GEN';
                }
                $count = LedgerAccount::where('code', 'like', "{$codePrefix}%")
                    ->where('tenant_id', $tenantId)
                    ->count();
                $code = $codePrefix.sprintf('%03d', $count + 1);

                $acc = LedgerAccount::create([
                    'tenant_id' => $tenantId,
                    'account_group_id' => $group->id,
                    'name' => $validated['name'],
                    'code' => $code,
                    'type' => 'expense',
                    'balance_type' => 'debit',
                    'opening_balance' => 0.00,
                    'current_balance' => 0.00,
                    'is_active' => true,
                    'is_system' => false,
                    'sort_order' => 50,
                ]);
                $validated['ledger_account_id'] = $acc->id;
                $validated['account_group_id'] = $group->id;
            }
        }

        ExpenseCategory::query()->create($validated);

        return redirect()->route('expense-categories.index')
            ->with('success', 'Expense category created and linked to Chart of Accounts successfully!');
    }

    public function show($id)
    {
        $category = ExpenseCategory::with('ledgerAccount')->findOrFail($id);
        $expenses = Expense::query()->where('category', $category->name)
            ->orderBy('expense_date', 'desc')
            ->paginate(10);

        $category->expenses_count = $expenses->total();
        $category->expenses_total = (float) Expense::query()->where('category', $category->name)->sum('amount');

        return view('accounting.expense-categories.show', compact('category', 'expenses'));
    }

    public function edit($id)
    {
        $category = ExpenseCategory::query()->findOrFail($id);
        $expenseAccounts = LedgerAccount::where('type', 'expense')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
        $accountGroups = AccountGroup::where('type', 'expense')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('accounting.expense-categories.edit', compact('category', 'expenseAccounts', 'accountGroups'));
    }

    public function update(Request $request, $id)
    {
        $category = ExpenseCategory::query()->findOrFail($id);
        $tenantId = tenant('id');

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_categories', 'name')->ignore($category->id)->where('tenant_id', $tenantId),
            ],
            'description' => 'nullable|string|max:500',
            'ledger_account_id' => 'nullable|integer',
            'account_group_id' => 'nullable|integer',
            'balance_sheet_type' => 'nullable|in:asset,liability,equity',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $oldName = $category->name;
        $newName = $validated['name'];

        $validated['balance_sheet_type'] = $validated['balance_sheet_type'] ?? ($category->balance_sheet_type ?? 'liability');
        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : false;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $category->update($validated);

        // If category name was changed, cascade update expenses referencing the old category name
        if ($oldName !== $newName) {
            Expense::query()->where('category', $oldName)->update(['category' => $newName]);
        }

        return redirect()->route('expense-categories.index')
            ->with('success', 'Expense category updated successfully!');
    }

    public function destroy($id)
    {
        $category = ExpenseCategory::query()->findOrFail($id);

        // Check if category has expenses
        $expenseCount = Expense::query()->where('category', $category->name)->count();
        if ($expenseCount > 0) {
            return redirect()->route('expense-categories.index')
                ->withErrors(['error' => "Cannot delete category. It has {$expenseCount} expense(s) associated with it."]);
        }

        $category->delete();

        return redirect()->route('expense-categories.index')
            ->with('success', 'Expense category deleted successfully!');
    }
}
