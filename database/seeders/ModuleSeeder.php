<?php

namespace Database\Seeders;

use App\Modules\SuperAdmin\Models\Module;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding modules with hierarchical structure...');

        // Backup existing plan-module links by stable module slug.
        $planModuleLinksByPlan = $this->backupPlanModuleLinksBySlug();

        // Clear existing modules and plan-module relationships
        DB::connection('central')->table('plan_module')->truncate();
        Module::query()->delete();

        $this->command->info('Existing modules cleared. Creating new module structure...');

        // Define all modules in a structured array
        $modules = $this->getModulesDefinition();

        // Create modules
        foreach ($modules as $moduleData) {
            $parentSlug = $moduleData['parent_slug'] ?? null;
            $parentId = null;

            // Get parent ID if parent_slug is provided
            if ($parentSlug) {
                $parent = Module::where('slug', $parentSlug)->first();
                if ($parent) {
                    $parentId = $parent->id;
                }
            }

            // Create or update module
            $payload = [
                'parent_id' => $parentId,
                'name' => $moduleData['name'],
                'icon' => $moduleData['icon'],
                'description' => $moduleData['description'],
                'category' => $moduleData['category'],
                'is_core' => $moduleData['is_core'] ?? false,
                'is_active' => $moduleData['is_active'] ?? true,
                'sort_order' => $moduleData['sort_order'],
            ];

            if (Schema::connection('central')->hasColumn('modules', 'actions')) {
                $payload['actions'] = $moduleData['actions'] ?? null;
            }

            Module::updateOrCreate(
                ['slug' => $moduleData['slug']],
                $payload
            );
        }

        $restoredLinks = $this->restorePlanModuleLinksFromSlugBackup($planModuleLinksByPlan);

        $this->command->info('✅ Modules seeded successfully!');
        $this->command->info('Plan-module links restored: '.$restoredLinks);
        $this->command->info('Main Modules: '.Module::whereNull('parent_id')->count());
        $this->command->info('Sub-Modules: '.Module::whereNotNull('parent_id')->count());
        $this->command->info('Total Modules: '.Module::count());
    }

    private function backupPlanModuleLinksBySlug(): array
    {
        $rows = DB::connection('central')
            ->table('plan_module as pm')
            ->join('modules as m', 'm.id', '=', 'pm.module_id')
            ->select('pm.plan_id', 'm.slug')
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $planId = (int) $row->plan_id;
            $slug = (string) $row->slug;
            if ($slug === '') {
                continue;
            }
            $grouped[$planId] ??= [];
            $grouped[$planId][$slug] = true;
        }

        return array_map(
            static fn (array $slugsMap) => array_keys($slugsMap),
            $grouped
        );
    }

    private function restorePlanModuleLinksFromSlugBackup(array $linksByPlan): int
    {
        if (empty($linksByPlan)) {
            return 0;
        }

        $slugToId = Module::query()->pluck('id', 'slug')->all();
        $now = now();
        $rowsToInsert = [];

        foreach ($linksByPlan as $planId => $slugs) {
            foreach ($slugs as $slug) {
                $moduleId = $slugToId[$slug] ?? null;
                if (! $moduleId) {
                    continue;
                }

                $rowsToInsert[] = [
                    'plan_id' => (int) $planId,
                    'module_id' => (int) $moduleId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (empty($rowsToInsert)) {
            return 0;
        }

        DB::connection('central')->table('plan_module')->insert($rowsToInsert);

        return count($rowsToInsert);
    }

    /**
     * Get modules definition array.
     */
    private function getModulesDefinition(): array
    {
        return [
            // ==================== MAIN MODULES (Parent Modules) ====================

            // Master Data Module
            [
                'name' => 'Master Data',
                'slug' => 'master-data',
                'icon' => 'fas fa-database',
                'description' => 'Core master data management including products, customers, suppliers, and more',
                'category' => 'master',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],

            // Orders Module
            [
                'name' => 'Orders',
                'slug' => 'orders',
                'icon' => 'fas fa-shopping-cart',
                'description' => 'Sales and purchase order management system',
                'category' => 'sales',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],

            // Inventory Module
            [
                'name' => 'Inventory',
                'slug' => 'inventory',
                'icon' => 'fas fa-boxes-stacked',
                'description' => 'Inventory management, stock tracking, and adjustments',
                'category' => 'inventory',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],

            // Reports Module
            [
                'name' => 'Reports',
                'slug' => 'reports',
                'icon' => 'fas fa-chart-bar',
                'description' => 'Business intelligence and reporting tools',
                'category' => 'reports',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],

            // Accounting Module
            [
                'name' => 'Accounting',
                'slug' => 'accounting',
                'icon' => 'fas fa-calculator',
                'description' => 'Financial accounting with chart of accounts, vouchers, and financial reports',
                'category' => 'advanced',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 5,
            ],

            // Accounts Module
            [
                'name' => 'Accounts',
                'slug' => 'accounts',
                'icon' => 'fas fa-wallet',
                'description' => 'Business accounts management including expenses and income',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 6,
            ],

            // Marketing Module
            [
                'name' => 'Marketing',
                'slug' => 'marketing',
                'icon' => 'fas fa-bullhorn',
                'description' => 'Marketing tools including coupons, promotions, and loyalty programs',
                'category' => 'marketing',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 7,
            ],

            // ==================== SUB-MODULES UNDER MASTER DATA ====================

            [
                'name' => 'Products',
                'slug' => 'products',
                'parent_slug' => 'master-data',
                'icon' => 'fas fa-box',
                'description' => 'Product catalog and inventory management',
                'category' => 'master',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],

            [
                'name' => 'Product Attributes',
                'slug' => 'product-attributes',
                'parent_slug' => 'master-data',
                'icon' => 'fas fa-tags',
                'description' => 'Manage product attributes, variants, and specifications',
                'category' => 'master',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],

            [
                'name' => 'Composite Products',
                'slug' => 'composite-products',
                'parent_slug' => 'master-data',
                'icon' => 'fas fa-boxes',
                'description' => 'Bundle and kit product management',
                'category' => 'master',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],

            [
                'name' => 'Price Tiers',
                'slug' => 'price-tiers',
                'parent_slug' => 'master-data',
                'icon' => 'fas fa-dollar-sign',
                'description' => 'Customer group and quantity-based pricing tiers',
                'category' => 'master',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],

            [
                'name' => 'Categories',
                'slug' => 'categories',
                'parent_slug' => 'master-data',
                'icon' => 'fas fa-folder',
                'description' => 'Product categorization and organization',
                'category' => 'master',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 5,
            ],

            [
                'name' => 'Customers',
                'slug' => 'customers',
                'parent_slug' => 'master-data',
                'icon' => 'fas fa-users',
                'description' => 'Customer relationship management',
                'category' => 'master',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 6,
            ],

            [
                'name' => 'Suppliers',
                'slug' => 'suppliers',
                'parent_slug' => 'master-data',
                'icon' => 'fas fa-truck',
                'description' => 'Supplier and vendor management',
                'category' => 'master',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 7,
            ],

            [
                'name' => 'Warehouses',
                'slug' => 'warehouses',
                'parent_slug' => 'master-data',
                'icon' => 'fas fa-warehouse',
                'description' => 'Warehouse and location management',
                'category' => 'master',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 8,
            ],

            [
                'name' => 'Employees',
                'slug' => 'employees',
                'parent_slug' => 'master-data',
                'icon' => 'fas fa-user-tie',
                'description' => 'Employee management and access control',
                'category' => 'master',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 9,
            ],

            // ==================== SUB-MODULES UNDER ORDERS ====================

            [
                'name' => 'Sales Orders',
                'slug' => 'sales-orders',
                'parent_slug' => 'orders',
                'icon' => 'fas fa-shopping-bag',
                'description' => 'Sales order processing and management',
                'category' => 'sales',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],

            [
                'name' => 'Purchase Orders',
                'slug' => 'purchase-orders',
                'parent_slug' => 'orders',
                'icon' => 'fas fa-shopping-cart',
                'description' => 'Purchase order creation and tracking',
                'category' => 'sales',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],

            [
                'name' => 'PO Reminders',
                'slug' => 'po-reminders',
                'parent_slug' => 'orders',
                'icon' => 'fas fa-bell',
                'description' => 'Purchase order reminders and notifications',
                'category' => 'sales',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],

            [
                'name' => 'Cash Register',
                'slug' => 'cash-register',
                'parent_slug' => 'orders',
                'icon' => 'fas fa-cash-register',
                'description' => 'Point of Sale (POS) and cash register system',
                'category' => 'sales',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],

            [
                'name' => 'Product Warranty',
                'slug' => 'product-warranty',
                'parent_slug' => 'orders',
                'icon' => 'fas fa-shield-alt',
                'description' => 'Register warranties when selling products; process returns under warranty with valid date',
                'category' => 'sales',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 5,
            ],

            // ==================== SUB-MODULES UNDER INVENTORY ====================

            [
                'name' => 'Stock Ledger',
                'slug' => 'stock-ledger',
                'parent_slug' => 'inventory',
                'icon' => 'fas fa-book',
                'description' => 'Stock movement and transaction history',
                'category' => 'inventory',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],

            [
                'name' => 'Adjustments',
                'slug' => 'adjustments',
                'parent_slug' => 'inventory',
                'icon' => 'fas fa-edit',
                'description' => 'Stock adjustment and reconciliation',
                'category' => 'inventory',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],

            [
                'name' => 'Batches & Expiry',
                'slug' => 'batches',
                'parent_slug' => 'inventory',
                'icon' => 'fas fa-calendar-alt',
                'description' => 'Batch tracking and expiry date management',
                'category' => 'inventory',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],

            // ==================== SUB-MODULES UNDER REPORTS ====================

            [
                'name' => 'Sales Reports',
                'slug' => 'sales-reports',
                'parent_slug' => 'reports',
                'icon' => 'fas fa-chart-line',
                'description' => 'Sales performance and revenue reports',
                'category' => 'reports',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],

            [
                'name' => 'Inventory Reports',
                'slug' => 'inventory-reports',
                'parent_slug' => 'reports',
                'icon' => 'fas fa-warehouse',
                'description' => 'Stock levels, movements, and inventory analysis',
                'category' => 'reports',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],

            [
                'name' => 'Financial Reports',
                'slug' => 'financial-reports',
                'parent_slug' => 'reports',
                'icon' => 'fas fa-dollar-sign',
                'description' => 'Financial statements and profitability analysis',
                'category' => 'reports',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],

            [
                'name' => 'Customer Reports',
                'slug' => 'customer-reports',
                'parent_slug' => 'reports',
                'icon' => 'fas fa-users',
                'description' => 'Customer analytics and behavior reports',
                'category' => 'reports',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],

            [
                'name' => 'Product Reports',
                'slug' => 'product-reports',
                'parent_slug' => 'reports',
                'icon' => 'fas fa-box',
                'description' => 'Product performance and sales analysis',
                'category' => 'reports',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 5,
            ],

            [
                'name' => 'Purchase Reports',
                'slug' => 'purchase-reports',
                'parent_slug' => 'reports',
                'icon' => 'fas fa-shopping-cart',
                'description' => 'Purchase order and supplier reports',
                'category' => 'reports',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 6,
            ],

            // ==================== SUB-MODULES UNDER ACCOUNTING ====================

            [
                'name' => 'Chart of Accounts',
                'slug' => 'chart-of-accounts',
                'parent_slug' => 'accounting',
                'icon' => 'fas fa-list-alt',
                'description' => 'Manage account groups and ledger accounts',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],

            [
                'name' => 'Vouchers',
                'slug' => 'vouchers',
                'parent_slug' => 'accounting',
                'icon' => 'fas fa-file-invoice',
                'description' => 'Payment, receipt, journal, and contra vouchers',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],

            [
                'name' => 'Sub-Ledgers',
                'slug' => 'sub-ledgers',
                'parent_slug' => 'accounting',
                'icon' => 'fas fa-link',
                'description' => 'Customer, supplier, and employee sub-ledgers',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],

            [
                'name' => 'Ledger Statement',
                'slug' => 'ledger-statement',
                'parent_slug' => 'accounting',
                'icon' => 'fas fa-file-alt',
                'description' => 'Individual account ledger statements',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],

            [
                'name' => 'Trial Balance',
                'slug' => 'trial-balance',
                'parent_slug' => 'accounting',
                'icon' => 'fas fa-balance-scale',
                'description' => 'Trial balance report for account verification',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 5,
            ],

            [
                'name' => 'Income Statement',
                'slug' => 'income-statement',
                'parent_slug' => 'accounting',
                'icon' => 'fas fa-chart-pie',
                'description' => 'Profit and loss statement (P&L)',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 6,
            ],

            [
                'name' => 'Balance Sheet',
                'slug' => 'balance-sheet',
                'parent_slug' => 'accounting',
                'icon' => 'fas fa-file-invoice-dollar',
                'description' => 'Balance sheet showing assets, liabilities, and equity',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 7,
            ],

            [
                'name' => 'Cash Flow',
                'slug' => 'cash-flow',
                'parent_slug' => 'accounting',
                'icon' => 'fas fa-money-bill-wave',
                'description' => 'Cash flow statement and analysis',
                'category' => 'advanced',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 8,
            ],

            [
                'name' => 'Outstanding',
                'slug' => 'outstanding',
                'parent_slug' => 'accounting',
                'icon' => 'fas fa-hand-holding-usd',
                'description' => 'Outstanding receivables and payables',
                'category' => 'advanced',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 9,
            ],

            // ==================== SUB-MODULES UNDER ACCOUNTS ====================

            [
                'name' => 'Expenses',
                'slug' => 'expenses',
                'parent_slug' => 'accounts',
                'icon' => 'fas fa-arrow-down',
                'description' => 'Business expense tracking and management',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],

            [
                'name' => 'Expense Categories',
                'slug' => 'expense-categories',
                'parent_slug' => 'accounts',
                'icon' => 'fas fa-tags',
                'description' => 'Manage expense categories and classifications',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],

            [
                'name' => 'Income & Profit',
                'slug' => 'income',
                'parent_slug' => 'accounts',
                'icon' => 'fas fa-arrow-up',
                'description' => 'Income tracking and profit & loss analysis from sales',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],

            [
                'name' => 'Capital Amounts',
                'slug' => 'capital-amounts',
                'parent_slug' => 'accounts',
                'icon' => 'fas fa-coins',
                'description' => 'Capital investment tracking and management',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],

            [
                'name' => 'Business Loans',
                'slug' => 'loans',
                'parent_slug' => 'accounts',
                'icon' => 'fas fa-hand-holding-usd',
                'description' => 'Business loans, liability tracking, disbursements and installment repayments',
                'category' => 'advanced',
                'is_core' => true,
                'is_active' => true,
                'sort_order' => 5,
            ],

            [
                'name' => 'Banks & Cash',
                'slug' => 'banks',
                'parent_slug' => 'accounts',
                'icon' => 'fas fa-university',
                'description' => 'Bank accounts, fund transfers, and cash movements',
                'category' => 'advanced',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 6,
            ],

            // ==================== SUB-MODULES UNDER MARKETING ====================

            [
                'name' => 'Coupons',
                'slug' => 'coupons',
                'parent_slug' => 'marketing',
                'icon' => 'fas fa-ticket-alt',
                'description' => 'Discount coupons and promo codes management',
                'category' => 'marketing',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],

            [
                'name' => 'Loyalty Points',
                'slug' => 'loyalty-points',
                'parent_slug' => 'marketing',
                'icon' => 'fas fa-star',
                'description' => 'Customer loyalty points program and rewards',
                'category' => 'marketing',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],

            [
                'name' => 'Store Credit',
                'slug' => 'store-credit',
                'parent_slug' => 'marketing',
                'icon' => 'fas fa-credit-card',
                'description' => 'Customer store credit and wallet management',
                'category' => 'marketing',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],

            [
                'name' => 'Promotions',
                'slug' => 'promotions',
                'parent_slug' => 'marketing',
                'icon' => 'fas fa-percentage',
                'description' => 'Sales promotions and special offers',
                'category' => 'marketing',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],

            [
                'name' => 'Gift Cards',
                'slug' => 'gift-cards',
                'parent_slug' => 'marketing',
                'icon' => 'fas fa-gift',
                'description' => 'Gift card creation and redemption',
                'category' => 'marketing',
                'is_core' => false,
                'is_active' => true,
                'sort_order' => 5,
            ],
        ];
    }
}
