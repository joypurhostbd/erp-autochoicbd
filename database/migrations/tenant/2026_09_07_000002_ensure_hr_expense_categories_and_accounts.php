<?php

use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\LedgerAccount;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        // 1. Ensure Operating Expenses Account Group exists
        $group = AccountGroup::where(function ($q) {
            $q->where('code', 'OP_EXPENSE')
                ->orWhere('type', 'expense');
        })->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();

        if (! $group) {
            $group = AccountGroup::firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'code' => 'OP_EXPENSE',
                ],
                [
                    'name' => 'Operating Expenses',
                    'type' => 'expense',
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 40,
                ]
            );
        }

        // 2. Ensure Staff Salaries & Wages Expense Ledger Account (EXP_SAL001)
        $salAccount = LedgerAccount::where('code', 'EXP_SAL001')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->first();

        if (! $salAccount) {
            $salAccount = LedgerAccount::create([
                'tenant_id' => $tenantId,
                'account_group_id' => $group->id,
                'name' => 'Staff Salaries & Wages Expense',
                'code' => 'EXP_SAL001',
                'type' => 'expense',
                'balance_type' => 'debit',
                'opening_balance' => 0.00,
                'current_balance' => 0.00,
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 41,
            ]);
        }

        // 3. Ensure Staff Commission Expense Ledger Account (EXP_COMM001)
        $commAccount = LedgerAccount::where('code', 'EXP_COMM001')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->first();

        if (! $commAccount) {
            $commAccount = LedgerAccount::create([
                'tenant_id' => $tenantId,
                'account_group_id' => $group->id,
                'name' => 'Staff Commission Expense',
                'code' => 'EXP_COMM001',
                'type' => 'expense',
                'balance_type' => 'debit',
                'opening_balance' => 0.00,
                'current_balance' => 0.00,
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 42,
            ]);
        }

        // 4. Ensure Expense Categories in expense_categories table
        ExpenseCategory::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'name' => 'Salaries & Wages',
            ],
            [
                'description' => 'Staff Salaries, Wages & Allowances',
                'ledger_account_id' => $salAccount->id,
                'account_group_id' => $group->id,
                'balance_sheet_type' => 'liability',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        ExpenseCategory::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'name' => 'Staff Commissions',
            ],
            [
                'description' => 'Employee Sales & Service Commissions',
                'ledger_account_id' => $commAccount->id,
                'account_group_id' => $group->id,
                'balance_sheet_type' => 'liability',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        ExpenseCategory::where('tenant_id', $tenantId)
            ->whereIn('name', ['Salaries & Wages', 'Staff Commissions'])
            ->delete();

        LedgerAccount::where('tenant_id', $tenantId)
            ->whereIn('code', ['EXP_SAL001', 'EXP_COMM001'])
            ->delete();
    }
};
