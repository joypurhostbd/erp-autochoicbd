<?php

namespace Database\Seeders\tenant;

use App\Modules\Accounting\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenantId = function_exists('tenant') && tenant('id')
            ? (string) tenant('id')
            : (string) (config('tenancy.standalone_tenant_id') ?: (config('tenancy.standalone_mode') ? 'standalone' : 'default'));

        $this->command->info('Seeding Expense Categories...');

        $categories = [
            [
                'name' => 'Office Supplies',
                'description' => 'Stationery, paper, pens, and other office materials',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Utilities',
                'description' => 'Electricity, water, gas, internet, and phone bills',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Rent',
                'description' => 'Office or warehouse rent payments',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Transportation',
                'description' => 'Fuel, vehicle maintenance, delivery costs, and travel expenses',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Marketing & Advertising',
                'description' => 'Advertising campaigns, promotional materials, and marketing expenses',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'name' => 'Professional Services',
                'description' => 'Legal, accounting, consulting, and other professional fees',
                'sort_order' => 6,
                'is_active' => true,
            ],
            [
                'name' => 'Maintenance & Repairs',
                'description' => 'Equipment maintenance, building repairs, and facility upkeep',
                'sort_order' => 7,
                'is_active' => true,
            ],
            [
                'name' => 'Insurance',
                'description' => 'Business insurance, health insurance, and other insurance premiums',
                'sort_order' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Software & Subscriptions',
                'description' => 'Software licenses, cloud services, and subscription fees',
                'sort_order' => 9,
                'is_active' => true,
            ],
            [
                'name' => 'Training & Development',
                'description' => 'Employee training, courses, workshops, and professional development',
                'sort_order' => 10,
                'is_active' => true,
            ],
            [
                'name' => 'Meals & Entertainment',
                'description' => 'Business meals, client entertainment, and hospitality expenses',
                'sort_order' => 11,
                'is_active' => true,
            ],
            [
                'name' => 'Bank Charges',
                'description' => 'Bank fees, transaction charges, and service fees',
                'sort_order' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Taxes & Licenses',
                'description' => 'Business licenses, permits, and tax-related expenses',
                'sort_order' => 13,
                'is_active' => true,
            ],
            [
                'name' => 'Security',
                'description' => 'Security services, CCTV, alarms, and security equipment',
                'sort_order' => 14,
                'is_active' => true,
            ],
            [
                'name' => 'Cleaning & Janitorial',
                'description' => 'Cleaning services, supplies, and janitorial expenses',
                'sort_order' => 15,
                'is_active' => true,
            ],
            [
                'name' => 'Miscellaneous',
                'description' => 'Other expenses that do not fit into specific categories',
                'sort_order' => 99,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $categoryData) {
            $categoryData['tenant_id'] = $tenantId;
            ExpenseCategory::firstOrCreate(
                [
                    'name' => $categoryData['name'],
                    'tenant_id' => $tenantId,
                ],
                $categoryData
            );
        }

        $this->command->info('✅ Expense categories seeded successfully!');
        $this->command->info('Created '.count($categories).' expense categories.');
    }
}
