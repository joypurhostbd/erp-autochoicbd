<?php

namespace Database\Seeders;

use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Category;
use Database\Seeders\tenant\AccountingDataSeeder;
use Database\Seeders\tenant\DefaultAccountGroupsSeeder;
use Database\Seeders\tenant\EmiPlanSeeder;
use Database\Seeders\tenant\ExpenseCategorySeeder;
use Database\Seeders\tenant\LoyaltyPointsSettingsSeeder;
use Database\Seeders\tenant\ManagerPinSeeder;
use Database\Seeders\tenant\ProductAttributesPresetSeeder;
use Illuminate\Database\Seeder;

class TenantDatabaseSeeder extends Seeder
{
    /**
     * Seed the tenant database.
     */
    public function run(): void
    {
        $tenantId = (string) (function_exists('tenant') && tenant('id')
            ? tenant('id')
            : (config('tenancy.standalone_tenant_id') ?: (config('tenancy.standalone_mode') ? 'standalone' : 'default')));

        // Create default warehouse (idempotent: skip if already exists)
        $warehouse = Warehouse::firstOrCreate(
            ['code' => 'WH-001'],
            [
                'tenant_id' => $tenantId,
                'name' => 'Main Warehouse',
                'address' => '123 Main Street',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1200',
                'country' => 'Bangladesh',
                'phone' => '+880-1972101994',
                'email' => 'warehouse@example.com',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        // Create categories (idempotent by slug)
        Category::firstOrCreate(
            ['slug' => 'electronics'],
            ['tenant_id' => $tenantId, 'name' => 'Electronics', 'description' => 'Electronic products', 'is_active' => true, 'sort_order' => 1]
        );
        Category::firstOrCreate(
            ['slug' => 'clothing'],
            ['tenant_id' => $tenantId, 'name' => 'Clothing', 'description' => 'Clothing and apparel', 'is_active' => true, 'sort_order' => 2]
        );
        Category::firstOrCreate(
            ['slug' => 'food-beverages'],
            ['tenant_id' => $tenantId, 'name' => 'Food & Beverages', 'description' => 'Food and beverage products', 'is_active' => true, 'sort_order' => 3]
        );

        // Seed expense categories
        $this->call(ExpenseCategorySeeder::class);

        // Seed default EMI plans
        $this->call(EmiPlanSeeder::class);

        // Seed default product attributes (Box, Size, Color)
        $this->call(ProductAttributesPresetSeeder::class);

        // Seed default accounting groups and ledger accounts
        $this->call(DefaultAccountGroupsSeeder::class);
        $this->call(AccountingDataSeeder::class);

        // Seed default loyalty points settings
        $this->call(LoyaltyPointsSettingsSeeder::class);

        // Seed default Manager PIN settings
        $this->call(ManagerPinSeeder::class);

        $this->command->info('Tenant database seeded successfully!');
    }
}
