<?php

namespace Database\Seeders\tenant;

use App\Modules\Accounting\Models\AccountGroup;
use Illuminate\Database\Seeder;

class DefaultAccountGroupsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenantId = tenant('id');

        $groups = [
            // Assets
            ['code' => 'ASSET', 'name' => 'Assets', 'type' => 'asset', 'is_system' => true, 'sort_order' => 1],
            ['code' => 'CUR_ASSET', 'name' => 'Current Assets', 'type' => 'asset', 'parent_code' => 'ASSET', 'is_system' => true, 'sort_order' => 2],
            ['code' => 'FIX_ASSET', 'name' => 'Fixed Assets', 'type' => 'asset', 'parent_code' => 'ASSET', 'is_system' => true, 'sort_order' => 3],
            ['code' => 'CASH', 'name' => 'Cash', 'type' => 'asset', 'parent_code' => 'CUR_ASSET', 'is_system' => true, 'sort_order' => 4],
            ['code' => 'BANK', 'name' => 'Bank', 'type' => 'asset', 'parent_code' => 'CUR_ASSET', 'is_system' => true, 'sort_order' => 5],
            ['code' => 'RECEIVABLE', 'name' => 'Receivables', 'type' => 'asset', 'parent_code' => 'CUR_ASSET', 'is_system' => true, 'sort_order' => 6],
            ['code' => 'INVENTORY', 'name' => 'Inventory', 'type' => 'asset', 'parent_code' => 'CUR_ASSET', 'is_system' => true, 'sort_order' => 7],

            // Liabilities
            ['code' => 'LIABILITY', 'name' => 'Liabilities', 'type' => 'liability', 'is_system' => true, 'sort_order' => 10],
            ['code' => 'CUR_LIABILITY', 'name' => 'Current Liabilities', 'type' => 'liability', 'parent_code' => 'LIABILITY', 'is_system' => true, 'sort_order' => 11],
            ['code' => 'LONG_LIABILITY', 'name' => 'Long Term Liabilities', 'type' => 'liability', 'parent_code' => 'LIABILITY', 'is_system' => true, 'sort_order' => 12],
            ['code' => 'PAYABLE', 'name' => 'Payables', 'type' => 'liability', 'parent_code' => 'CUR_LIABILITY', 'is_system' => true, 'sort_order' => 13],
            ['code' => 'LOAN', 'name' => 'Loans', 'type' => 'liability', 'parent_code' => 'LONG_LIABILITY', 'is_system' => true, 'sort_order' => 14],

            // Equity
            ['code' => 'EQUITY', 'name' => 'Equity', 'type' => 'equity', 'is_system' => true, 'sort_order' => 20],
            ['code' => 'CAPITAL', 'name' => 'Capital', 'type' => 'equity', 'parent_code' => 'EQUITY', 'is_system' => true, 'sort_order' => 21],
            ['code' => 'RETAINED', 'name' => 'Retained Earnings', 'type' => 'equity', 'parent_code' => 'EQUITY', 'is_system' => true, 'sort_order' => 22],

            // Income
            ['code' => 'INCOME', 'name' => 'Income', 'type' => 'income', 'is_system' => true, 'sort_order' => 30],
            ['code' => 'SALES', 'name' => 'Sales', 'type' => 'income', 'parent_code' => 'INCOME', 'is_system' => true, 'sort_order' => 31],
            ['code' => 'OTHER_INCOME', 'name' => 'Other Income', 'type' => 'income', 'parent_code' => 'INCOME', 'is_system' => true, 'sort_order' => 32],

            // Expenses
            ['code' => 'EXPENSE', 'name' => 'Expenses', 'type' => 'expense', 'is_system' => true, 'sort_order' => 40],
            ['code' => 'COGS', 'name' => 'Cost of Goods Sold', 'type' => 'expense', 'parent_code' => 'EXPENSE', 'is_system' => true, 'sort_order' => 41],
            ['code' => 'OP_EXPENSE', 'name' => 'Operating Expenses', 'type' => 'expense', 'parent_code' => 'EXPENSE', 'is_system' => true, 'sort_order' => 42],
            ['code' => 'ADMIN_EXP', 'name' => 'Administrative Expenses', 'type' => 'expense', 'parent_code' => 'OP_EXPENSE', 'is_system' => true, 'sort_order' => 43],
            ['code' => 'SALES_EXP', 'name' => 'Sales Expenses', 'type' => 'expense', 'parent_code' => 'OP_EXPENSE', 'is_system' => true, 'sort_order' => 44],
        ];

        $createdGroups = [];

        foreach ($groups as $group) {
            $parentId = null;
            if (isset($group['parent_code'])) {
                $parent = $createdGroups[$group['parent_code']] ?? null;
                $parentId = $parent ? $parent->id : null;
            }

            $createdGroup = AccountGroup::firstOrCreate(
                ['code' => $group['code']],
                [
                    'tenant_id' => $tenantId,
                    'name' => $group['name'],
                    'type' => $group['type'],
                    'parent_id' => $parentId,
                    'is_system' => $group['is_system'] ?? false,
                    'is_active' => true,
                    'sort_order' => $group['sort_order'],
                ]
            );

            $createdGroups[$group['code']] = $createdGroup;
        }
    }
}
