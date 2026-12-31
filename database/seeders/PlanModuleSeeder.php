<?php

namespace Database\Seeders;

use App\Modules\SuperAdmin\Models\Module;
use App\Modules\SuperAdmin\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding plans with hierarchical module structure...');

        // Don't delete modules - they should already exist from ModuleSeeder
        // Just clear plan-module relationships
        DB::connection('central')->table('plan_module')->truncate();

        // Delete all plans to recreate them
        Plan::query()->delete();

        // Get all modules (including sub-modules) for reference
        $allModules = Module::all()->keyBy('slug');

        // Helper function to get module IDs by slugs (includes parent and sub-modules)
        $getModuleIds = function (array $slugs) use ($allModules) {
            $ids = [];
            foreach ($slugs as $slug) {
                if (isset($allModules[$slug])) {
                    $ids[] = $allModules[$slug]->id;
                    // Also include sub-modules if this is a parent module
                    $module = $allModules[$slug];
                    if ($module->children()->exists()) {
                        $ids = array_merge($ids, $module->children()->pluck('id')->toArray());
                    }
                }
            }

            return array_unique($ids);
        };

        // Create Plans
        $plans = [
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'description' => 'Perfect for small businesses getting started',
                'price' => 0,
                'billing_period' => 'monthly',
                'trial_days' => 14,
                'max_users' => 3,
                'max_products' => 100,
                'max_warehouses' => 1,
                'max_orders_per_month' => 500,
                'storage_limit_mb' => 1000,
                'is_active' => true,
                'sort_order' => 1,
                'modules' => [
                    'master-data', // Includes: Products, Categories, Customers, Suppliers, Warehouses
                    'orders', // Includes: Sales Orders, Cash Register
                    'reports',
                ],
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'description' => 'For growing businesses with advanced needs',
                'price' => 99.99,
                'billing_period' => 'monthly',
                'trial_days' => 30,
                'max_users' => 10,
                'max_products' => 1000,
                'max_warehouses' => 5,
                'max_orders_per_month' => 5000,
                'storage_limit_mb' => 10000,
                'is_active' => true,
                'sort_order' => 2,
                'modules' => [
                    'master-data', // All master data sub-modules
                    'orders', // All order sub-modules
                    'inventory', // All inventory sub-modules
                    'reports',
                    'accounts', // Includes: Expenses, Expense Categories, Income, Capital Amounts, Loans, Banks
                ],
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'Full-featured solution for large enterprises',
                'price' => 299.99,
                'billing_period' => 'monthly',
                'trial_days' => 30,
                'max_users' => null,
                'max_products' => null,
                'max_warehouses' => null,
                'max_orders_per_month' => null,
                'storage_limit_mb' => null,
                'is_active' => true,
                'sort_order' => 3,
                'modules' => [
                    'master-data',
                    'orders',
                    'inventory',
                    'reports',
                    'accounts', // Includes: Expenses, Expense Categories, Income, Capital Amounts, Loans, Banks
                    'accounting', // Includes: Chart of Accounts, Vouchers, Financial Reports
                ],
            ],
        ];

        foreach ($plans as $planData) {
            $moduleSlugs = $planData['modules'];
            unset($planData['modules']);

            $plan = Plan::create($planData);

            // Get module IDs for all modules (including sub-modules of selected parent modules)
            $moduleIds = $getModuleIds($moduleSlugs);

            $plan->modules()->sync($moduleIds);

            $this->command->info("Created plan: {$planData['name']} with ".count($moduleIds).' modules');
        }

        $this->command->info('');
        $this->command->info('✅ Plans and modules linked successfully!');
        $this->command->info('Total Plans: '.Plan::count());
        $this->command->info('Total Modules Available: '.Module::count());
    }
}
