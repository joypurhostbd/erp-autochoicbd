<?php

namespace Database\Seeders;

use App\Modules\Accounting\Models\CapitalAmount;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\Income;
use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Sales\Models\Coupon;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use Illuminate\Database\Seeder;

class DummyDataSeeder extends Seeder
{
    protected $stockService;

    protected $defaultUserId = 1;

    public function __construct()
    {
        $this->stockService = app(StockService::class);
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🌱 Starting comprehensive dummy data seeding...');
        $this->command->newLine();

        // Ensure permissions and roles are seeded first
        $this->command->info('Seeding permissions and roles...');
        $this->call(PermissionSeeder::class);

        // Get or create users with different roles
        $this->createUsersWithRoles();

        // Get default user for expenses/incomes
        $defaultUser = User::where('email', 'admin@indra.com')->first();
        if (! $defaultUser) {
            $defaultUser = User::first();
        }
        $this->defaultUserId = $defaultUser ? $defaultUser->id : 1;

        // Create warehouses
        $warehouses = $this->createWarehouses();
        $mainWarehouse = $warehouses[0];

        // Create categories
        $categories = $this->createCategories();

        // Create products
        $products = $this->createProducts($categories, $mainWarehouse);

        // Create suppliers
        $suppliers = $this->createSuppliers();

        // Create customers
        $customers = $this->createCustomers();

        // Create coupons
        $this->createCoupons();

        // Create expense categories and expenses
        $expenseCategories = $this->createExpenseCategories();
        $this->createExpenses($expenseCategories);

        // Create capital amounts
        $this->createCapitalAmounts($mainWarehouse);

        // Create purchase orders with stock IN
        $this->createPurchaseOrders($suppliers, $mainWarehouse, $products);

        // Create sales orders with stock OUT
        $this->createSalesOrders($customers, $mainWarehouse, $products);

        // Create incomes
        $this->createIncomes();

        $this->command->newLine();
        $this->command->info('✅ Comprehensive dummy data seeded successfully!');
        $this->command->info('📊 Summary:');
        $this->command->info('   - Users: '.User::count());
        $this->command->info('   - Roles: '.Role::count());
        $this->command->info('   - Permissions: '.Permission::count());
        $this->command->info('   - Warehouses: '.Warehouse::count());
        $this->command->info('   - Categories: '.Category::count());
        $this->command->info('   - Products: '.Product::count());
        $this->command->info('   - Suppliers: '.Supplier::count());
        $this->command->info('   - Customers: '.Customer::count());
        $this->command->info('   - Purchase Orders: '.PurchaseOrder::count());
        $this->command->info('   - Sales Orders: '.SalesOrder::count());
        $this->command->info('   - Payments: '.Payment::count());
        $this->command->info('   - Stock Ledger Entries: '.StockLedger::count());
        $this->command->info('   - Expenses: '.Expense::count());
        $this->command->info('   - Capital Amounts: '.CapitalAmount::count());
    }

    /**
     * Create users with different roles
     */
    private function createUsersWithRoles(): void
    {
        $this->command->info('Creating users with roles...');

        // Get roles
        $adminRole = Role::where('slug', 'admin')->first();
        $managerRole = Role::where('slug', 'manager')->first();
        $cashierRole = Role::where('slug', 'cashier')->first();

        if (! $adminRole || ! $managerRole || ! $cashierRole) {
            $this->command->warn('  ⚠ Roles not found. Please run PermissionSeeder first.');

            return;
        }

        // Create admin user
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@indra.com'],
            [
                'name' => 'Admin User',
                'password' => bcrypt('password'),
            ]
        );
        if (! $adminUser->hasRole('admin')) {
            $adminUser->assignRole($adminRole->id);
        }
        $this->command->info('  ✓ Created/Updated Admin User (admin@indra.com / password)');

        // Create manager user
        $managerUser = User::updateOrCreate(
            ['email' => 'manager@indra.com'],
            [
                'name' => 'Manager User',
                'password' => bcrypt('password'),
            ]
        );
        if (! $managerUser->hasRole('manager')) {
            $managerUser->syncRoles([$managerRole->id]);
        }
        $this->command->info('  ✓ Created/Updated Manager User (manager@indra.com / password)');

        // Create cashier user
        $cashierUser = User::updateOrCreate(
            ['email' => 'cashier@indra.com'],
            [
                'name' => 'Cashier User',
                'password' => bcrypt('password'),
            ]
        );
        if (! $cashierUser->hasRole('cashier')) {
            $cashierUser->syncRoles([$cashierRole->id]);
        }
        $this->command->info('  ✓ Created/Updated Cashier User (cashier@indra.com / password)');

        // Create additional staff users
        $staffUsers = [
            [
                'name' => 'Sales Manager',
                'email' => 'sales.manager@indra.com',
                'role' => $managerRole,
            ],
            [
                'name' => 'Inventory Manager',
                'email' => 'inventory.manager@indra.com',
                'role' => $managerRole,
            ],
            [
                'name' => 'POS Cashier 1',
                'email' => 'cashier1@indra.com',
                'role' => $cashierRole,
            ],
            [
                'name' => 'POS Cashier 2',
                'email' => 'cashier2@indra.com',
                'role' => $cashierRole,
            ],
        ];

        foreach ($staffUsers as $staffData) {
            $user = User::updateOrCreate(
                ['email' => $staffData['email']],
                [
                    'name' => $staffData['name'],
                    'password' => bcrypt('password'),
                ]
            );
            if (! $user->hasRole($staffData['role']->slug)) {
                $user->syncRoles([$staffData['role']->id]);
            }
        }

        $this->command->info('  ✓ Created/Updated '.count($staffUsers).' additional staff users');
        $this->command->info('  📝 All users have password: "password"');
    }

    /**
     * Create warehouses
     */
    private function createWarehouses(): array
    {
        $this->command->info('Creating warehouses...');

        $warehouses = [
            Warehouse::updateOrCreate(
                ['code' => 'WH-001'],
                [
                    'name' => 'Main Warehouse',
                    'address' => '123 Main Street, Gulshan',
                    'city' => 'Dhaka',
                    'state' => 'Dhaka',
                    'zip_code' => '1212',
                    'country' => 'Bangladesh',
                    'phone' => '+880-1972101994',
                    'email' => 'main@indra.com',
                    'is_default' => true,
                    'is_active' => true,
                ]
            ),
            Warehouse::updateOrCreate(
                ['code' => 'WH-002'],
                [
                    'name' => 'Branch Warehouse',
                    'address' => '456 Branch Road, Dhanmondi',
                    'city' => 'Dhaka',
                    'state' => 'Dhaka',
                    'zip_code' => '1205',
                    'country' => 'Bangladesh',
                    'phone' => '+880-1972101994',
                    'email' => 'branch@indra.com',
                    'is_default' => false,
                    'is_active' => true,
                ]
            ),
        ];

        $this->command->info('  ✓ Created/Updated '.count($warehouses).' warehouses');

        return $warehouses;
    }

    /**
     * Create categories
     */
    private function createCategories(): array
    {
        $this->command->info('Creating categories...');

        $categories = [
            Category::updateOrCreate(
                ['slug' => 'electronics'],
                [
                    'name' => 'Electronics',
                    'description' => 'Electronic devices and gadgets',
                    'is_active' => true,
                    'sort_order' => 1,
                ]
            ),
            Category::updateOrCreate(
                ['slug' => 'clothing-apparel'],
                [
                    'name' => 'Clothing & Apparel',
                    'description' => 'Clothing, shoes, and accessories',
                    'is_active' => true,
                    'sort_order' => 2,
                ]
            ),
            Category::updateOrCreate(
                ['slug' => 'food-beverages'],
                [
                    'name' => 'Food & Beverages',
                    'description' => 'Food items and beverages',
                    'is_active' => true,
                    'sort_order' => 3,
                ]
            ),
            Category::updateOrCreate(
                ['slug' => 'home-kitchen'],
                [
                    'name' => 'Home & Kitchen',
                    'description' => 'Home and kitchen products',
                    'is_active' => true,
                    'sort_order' => 4,
                ]
            ),
            Category::updateOrCreate(
                ['slug' => 'sports-fitness'],
                [
                    'name' => 'Sports & Fitness',
                    'description' => 'Sports equipment and fitness products',
                    'is_active' => true,
                    'sort_order' => 5,
                ]
            ),
            Category::updateOrCreate(
                ['slug' => 'books-stationery'],
                [
                    'name' => 'Books & Stationery',
                    'description' => 'Books, notebooks, and stationery items',
                    'is_active' => true,
                    'sort_order' => 6,
                ]
            ),
        ];

        $this->command->info('  ✓ Created/Updated '.count($categories).' categories');

        return $categories;
    }

    /**
     * Create products
     */
    private function createProducts(array $categories, Warehouse $warehouse): array
    {
        $this->command->info('Creating products...');

        $productsData = [
            // Electronics
            [
                'category_id' => $categories[0]->id,
                'name' => 'Samsung Galaxy S24',
                'sku' => 'ELEC-001',
                'barcode' => '8806091234567',
                'description' => 'Latest Samsung smartphone with 128GB storage',
                'cost_price' => 45000,
                'selling_price' => 55000,
                'unit' => 'pcs',
                'stock_quantity' => 25,
                'min_stock_level' => 5,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'fifo',
            ],
            [
                'category_id' => $categories[0]->id,
                'name' => 'iPhone 15 Pro',
                'sku' => 'ELEC-002',
                'barcode' => '8806091234568',
                'description' => 'Apple iPhone 15 Pro 256GB',
                'cost_price' => 95000,
                'selling_price' => 115000,
                'unit' => 'pcs',
                'stock_quantity' => 15,
                'min_stock_level' => 3,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'fifo',
            ],
            [
                'category_id' => $categories[0]->id,
                'name' => 'Dell Laptop XPS 15',
                'sku' => 'ELEC-003',
                'barcode' => '8806091234569',
                'description' => 'Dell XPS 15 inch laptop, 16GB RAM, 512GB SSD',
                'cost_price' => 85000,
                'selling_price' => 105000,
                'unit' => 'pcs',
                'stock_quantity' => 10,
                'min_stock_level' => 2,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'fifo',
            ],
            [
                'category_id' => $categories[0]->id,
                'name' => 'Wireless Mouse',
                'sku' => 'ELEC-004',
                'barcode' => '8806091234570',
                'description' => 'Logitech wireless mouse',
                'cost_price' => 800,
                'selling_price' => 1200,
                'unit' => 'pcs',
                'stock_quantity' => 50,
                'min_stock_level' => 10,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],
            [
                'category_id' => $categories[0]->id,
                'name' => 'USB-C Cable',
                'sku' => 'ELEC-005',
                'barcode' => '8806091234571',
                'description' => 'Fast charging USB-C cable 2m',
                'cost_price' => 200,
                'selling_price' => 350,
                'unit' => 'pcs',
                'stock_quantity' => 100,
                'min_stock_level' => 20,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],

            // Clothing
            [
                'category_id' => $categories[1]->id,
                'name' => 'Cotton T-Shirt',
                'sku' => 'CLOTH-001',
                'barcode' => '8806091234572',
                'description' => 'Premium cotton t-shirt, various sizes',
                'cost_price' => 400,
                'selling_price' => 650,
                'unit' => 'pcs',
                'stock_quantity' => 150,
                'min_stock_level' => 30,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],
            [
                'category_id' => $categories[1]->id,
                'name' => 'Denim Jeans',
                'sku' => 'CLOTH-002',
                'barcode' => '8806091234573',
                'description' => 'Classic fit denim jeans',
                'cost_price' => 1200,
                'selling_price' => 1800,
                'unit' => 'pcs',
                'stock_quantity' => 80,
                'min_stock_level' => 15,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],
            [
                'category_id' => $categories[1]->id,
                'name' => 'Running Shoes',
                'sku' => 'CLOTH-003',
                'barcode' => '8806091234574',
                'description' => 'Sports running shoes, size 7-11',
                'cost_price' => 2500,
                'selling_price' => 3500,
                'unit' => 'pcs',
                'stock_quantity' => 40,
                'min_stock_level' => 8,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],
            [
                'category_id' => $categories[1]->id,
                'name' => 'Winter Jacket',
                'sku' => 'CLOTH-004',
                'barcode' => '8806091234575',
                'description' => 'Warm winter jacket, waterproof',
                'cost_price' => 3500,
                'selling_price' => 5000,
                'unit' => 'pcs',
                'stock_quantity' => 25,
                'min_stock_level' => 5,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],

            // Food & Beverages
            [
                'category_id' => $categories[2]->id,
                'name' => 'Premium Rice (5kg)',
                'sku' => 'FOOD-001',
                'barcode' => '8806091234576',
                'description' => 'Premium quality basmati rice 5kg pack',
                'cost_price' => 450,
                'selling_price' => 550,
                'unit' => 'kg',
                'stock_quantity' => 200,
                'min_stock_level' => 50,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'fifo',
            ],
            [
                'category_id' => $categories[2]->id,
                'name' => 'Cooking Oil (5L)',
                'sku' => 'FOOD-002',
                'barcode' => '8806091234577',
                'description' => 'Pure vegetable cooking oil 5 liter',
                'cost_price' => 750,
                'selling_price' => 900,
                'unit' => 'liter',
                'stock_quantity' => 120,
                'min_stock_level' => 30,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'fifo',
            ],
            [
                'category_id' => $categories[2]->id,
                'name' => 'Sugar (1kg)',
                'sku' => 'FOOD-003',
                'barcode' => '8806091234578',
                'description' => 'White refined sugar 1kg',
                'cost_price' => 90,
                'selling_price' => 110,
                'unit' => 'kg',
                'stock_quantity' => 300,
                'min_stock_level' => 60,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'fifo',
            ],
            [
                'category_id' => $categories[2]->id,
                'name' => 'Tea (500g)',
                'sku' => 'FOOD-004',
                'barcode' => '8806091234579',
                'description' => 'Premium tea leaves 500g',
                'cost_price' => 350,
                'selling_price' => 450,
                'unit' => 'g',
                'stock_quantity' => 80,
                'min_stock_level' => 20,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'fifo',
            ],

            // Home & Kitchen
            [
                'category_id' => $categories[3]->id,
                'name' => 'Non-Stick Pan Set',
                'sku' => 'HOME-001',
                'barcode' => '8806091234580',
                'description' => '3-piece non-stick cookware set',
                'cost_price' => 2500,
                'selling_price' => 3500,
                'unit' => 'set',
                'stock_quantity' => 30,
                'min_stock_level' => 5,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],
            [
                'category_id' => $categories[3]->id,
                'name' => 'Dinner Set (20pcs)',
                'sku' => 'HOME-002',
                'barcode' => '8806091234581',
                'description' => 'Ceramic dinner set for 4 people',
                'cost_price' => 1800,
                'selling_price' => 2500,
                'unit' => 'set',
                'stock_quantity' => 20,
                'min_stock_level' => 4,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],

            // Sports & Fitness
            [
                'category_id' => $categories[4]->id,
                'name' => 'Yoga Mat',
                'sku' => 'SPORT-001',
                'barcode' => '8806091234582',
                'description' => 'Premium yoga mat, non-slip',
                'cost_price' => 800,
                'selling_price' => 1200,
                'unit' => 'pcs',
                'stock_quantity' => 35,
                'min_stock_level' => 7,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],
            [
                'category_id' => $categories[4]->id,
                'name' => 'Dumbbell Set (10kg)',
                'sku' => 'SPORT-002',
                'barcode' => '8806091234583',
                'description' => 'Adjustable dumbbell set 10kg',
                'cost_price' => 3500,
                'selling_price' => 4800,
                'unit' => 'set',
                'stock_quantity' => 15,
                'min_stock_level' => 3,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],

            // Books & Stationery
            [
                'category_id' => $categories[5]->id,
                'name' => 'Notebook Set (5pcs)',
                'sku' => 'BOOK-001',
                'barcode' => '8806091234584',
                'description' => 'A4 size notebook set, 5 pieces',
                'cost_price' => 250,
                'selling_price' => 350,
                'unit' => 'set',
                'stock_quantity' => 100,
                'min_stock_level' => 20,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],
            [
                'category_id' => $categories[5]->id,
                'name' => 'Pen Set (10pcs)',
                'sku' => 'BOOK-002',
                'barcode' => '8806091234585',
                'description' => 'Ballpoint pen set, 10 pieces',
                'cost_price' => 150,
                'selling_price' => 250,
                'unit' => 'set',
                'stock_quantity' => 200,
                'min_stock_level' => 40,
                'is_active' => true,
                'track_inventory' => true,
                'inventory_method' => 'average',
            ],
        ];

        // Create products using updateOrCreate
        $createdProducts = [];
        foreach ($productsData as $productData) {
            $createdProducts[] = Product::updateOrCreate(
                ['sku' => $productData['sku']],
                $productData
            );
        }

        $this->command->info('  ✓ Created/Updated '.count($createdProducts).' products');

        return $createdProducts;
    }

    /**
     * Create suppliers
     */
    private function createSuppliers(): array
    {
        $this->command->info('Creating suppliers...');

        $suppliersData = [
            [
                'name' => 'Rahim Uddin',
                'company_name' => 'Tech Solutions BD Ltd.',
                'email' => 'rahim@techsolutions.com',
                'phone' => '+880-1972101994',
                'address' => '789 Tech Park, Banani',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1213',
                'country' => 'Bangladesh',
                'credit_limit' => 500000,
                'is_active' => true,
            ],
            [
                'name' => 'Fatima Khatun',
                'company_name' => 'Fashion World Import',
                'email' => 'fatima@fashionworld.com',
                'phone' => '+880-1972101994',
                'address' => '456 Fashion Street, Dhanmondi',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1205',
                'country' => 'Bangladesh',
                'credit_limit' => 300000,
                'is_active' => true,
            ],
            [
                'name' => 'Karim Ahmed',
                'company_name' => 'Food Distributors Ltd.',
                'email' => 'karim@fooddist.com',
                'phone' => '+880-1972101994',
                'address' => '123 Food Market, Tejgaon',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1208',
                'country' => 'Bangladesh',
                'credit_limit' => 200000,
                'is_active' => true,
            ],
            [
                'name' => 'Ayesha Begum',
                'company_name' => 'Home Essentials Co.',
                'email' => 'ayesha@homeessentials.com',
                'phone' => '+880-1972101994',
                'address' => '321 Home Plaza, Mirpur',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1216',
                'country' => 'Bangladesh',
                'credit_limit' => 150000,
                'is_active' => true,
            ],
        ];

        $suppliers = [];
        foreach ($suppliersData as $supplierData) {
            $suppliers[] = Supplier::updateOrCreate(
                ['email' => $supplierData['email']],
                $supplierData
            );
        }

        $this->command->info('  ✓ Created/Updated '.count($suppliers).' suppliers');

        return $suppliers;
    }

    /**
     * Create customers
     */
    private function createCustomers(): array
    {
        $this->command->info('Creating customers...');

        $customersData = [
            [
                'name' => 'Mohammad Ali',
                'email' => 'mohammad.ali@example.com',
                'phone' => '+880-1972101994',
                'address' => '123 Main Road, Gulshan',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1212',
                'country' => 'Bangladesh',
                'loyalty_points' => 0.00,
                'loyalty_level' => 'bronze',
                'total_spent' => 0.00,
                'total_orders' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Sultana Rahman',
                'email' => 'sultana@example.com',
                'phone' => '+880-1972101994',
                'address' => '456 Park Avenue, Dhanmondi',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1205',
                'country' => 'Bangladesh',
                'loyalty_points' => 0.00,
                'loyalty_level' => 'bronze',
                'total_spent' => 0.00,
                'total_orders' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Hasan Chowdhury',
                'email' => 'hasan@example.com',
                'phone' => '+880-1972101994',
                'address' => '789 Business Street, Banani',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1213',
                'country' => 'Bangladesh',
                'loyalty_points' => 0.00,
                'loyalty_level' => 'bronze',
                'total_spent' => 0.00,
                'total_orders' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Nadia Islam',
                'email' => 'nadia@example.com',
                'phone' => '+880-1972101994',
                'address' => '321 Garden Road, Uttara',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1230',
                'country' => 'Bangladesh',
                'loyalty_points' => 0.00,
                'loyalty_level' => 'bronze',
                'total_spent' => 0.00,
                'total_orders' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Rashid Khan',
                'email' => 'rashid@example.com',
                'phone' => '+880-1972101994',
                'address' => '654 Market Street, Old Dhaka',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1100',
                'country' => 'Bangladesh',
                'loyalty_points' => 0.00,
                'loyalty_level' => 'bronze',
                'total_spent' => 0.00,
                'total_orders' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Tasnim Akter',
                'email' => 'tasnim@example.com',
                'phone' => '+880-1972101994',
                'address' => '987 Lake View, Gulshan',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'zip_code' => '1212',
                'country' => 'Bangladesh',
                'loyalty_points' => 0.00,
                'loyalty_level' => 'bronze',
                'total_spent' => 0.00,
                'total_orders' => 0,
                'is_active' => true,
            ],
        ];

        $customers = [];
        foreach ($customersData as $customerData) {
            $customers[] = Customer::updateOrCreate(
                ['email' => $customerData['email']],
                $customerData
            );
        }

        $this->command->info('  ✓ Created/Updated '.count($customers).' customers');

        return $customers;
    }

    /**
     * Create coupons
     */
    private function createCoupons(): void
    {
        $this->command->info('Creating coupons...');

        $couponsData = [
            [
                'code' => 'WELCOME20',
                'name' => 'Welcome Discount 20%',
                'description' => '20% off for new customers on first order',
                'type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 20,
                'minimum_purchase' => 1000,
                'maximum_discount' => 2000,
                'usage_limit' => 200,
                'usage_limit_per_customer' => 1,
                'first_order_only' => true,
                'is_active' => true,
                'valid_from' => now()->toDateString(),
                'valid_until' => now()->addMonths(6)->toDateString(),
            ],
            [
                'code' => 'SAVE1000',
                'name' => 'Save 1000 BDT',
                'description' => 'Flat 1000 BDT discount on orders above 8000',
                'type' => Coupon::TYPE_FIXED,
                'discount_value' => 1000,
                'minimum_purchase' => 8000,
                'usage_limit' => 100,
                'usage_limit_per_customer' => 3,
                'is_active' => true,
                'valid_from' => now()->toDateString(),
                'valid_until' => now()->addMonths(12)->toDateString(),
            ],
            [
                'code' => 'FESTIVAL15',
                'name' => 'Festival Special',
                'description' => '15% off on all products during festival',
                'type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 15,
                'minimum_purchase' => 2000,
                'maximum_discount' => 5000,
                'usage_limit' => 500,
                'usage_limit_per_customer' => 5,
                'is_active' => true,
                'valid_from' => now()->toDateString(),
                'valid_until' => now()->addMonths(3)->toDateString(),
            ],
        ];

        foreach ($couponsData as $couponData) {
            Coupon::updateOrCreate(
                ['code' => $couponData['code']],
                $couponData
            );
        }

        $this->command->info('  ✓ Created/Updated '.count($couponsData).' coupons');
    }

    /**
     * Create expense categories
     */
    private function createExpenseCategories(): array
    {
        $this->command->info('Creating expense categories...');

        $categoriesData = [
            [
                'name' => 'Rent & Utilities',
                'description' => 'Office rent, electricity, water, internet',
                'is_active' => true,
            ],
            [
                'name' => 'Salaries & Wages',
                'description' => 'Employee salaries and wages',
                'is_active' => true,
            ],
            [
                'name' => 'Marketing & Advertising',
                'description' => 'Marketing campaigns and advertising costs',
                'is_active' => true,
            ],
            [
                'name' => 'Transportation',
                'description' => 'Vehicle fuel, maintenance, delivery costs',
                'is_active' => true,
            ],
            [
                'name' => 'Office Supplies',
                'description' => 'Stationery, office equipment, supplies',
                'is_active' => true,
            ],
            [
                'name' => 'Maintenance & Repairs',
                'description' => 'Equipment maintenance and repairs',
                'is_active' => true,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $categoryData) {
            $categories[] = ExpenseCategory::updateOrCreate(
                ['name' => $categoryData['name']],
                $categoryData
            );
        }

        $this->command->info('  ✓ Created/Updated '.count($categories).' expense categories');

        return $categories;
    }

    /**
     * Create expenses
     */
    private function createExpenses(array $categories): void
    {
        $this->command->info('Creating expenses...');

        $expenses = [
            Expense::create([
                'expense_number' => Expense::generateExpenseNumber(),
                'expense_title' => 'Monthly Office Rent',
                'expense_date' => now()->subDays(5),
                'category' => $categories[0]->name,
                'amount' => 50000,
                'details' => 'Monthly office rent payment',
                'warehouse_id' => null,
                'user_id' => $this->defaultUserId,
            ]),
            Expense::create([
                'expense_number' => Expense::generateExpenseNumber(),
                'expense_title' => 'Electricity Bill',
                'expense_date' => now()->subDays(3),
                'category' => $categories[0]->name,
                'amount' => 8500,
                'details' => 'Electricity bill for December',
                'warehouse_id' => null,
                'user_id' => $this->defaultUserId,
            ]),
            Expense::create([
                'expense_number' => Expense::generateExpenseNumber(),
                'expense_title' => 'Monthly Salaries',
                'expense_date' => now()->subDays(10),
                'category' => $categories[1]->name,
                'amount' => 150000,
                'details' => 'Monthly salaries payment for all employees',
                'warehouse_id' => null,
                'user_id' => $this->defaultUserId,
            ]),
            Expense::create([
                'expense_number' => Expense::generateExpenseNumber(),
                'expense_title' => 'Marketing Campaign',
                'expense_date' => now()->subDays(7),
                'category' => $categories[2]->name,
                'amount' => 25000,
                'details' => 'Facebook and Google ads campaign',
                'warehouse_id' => null,
                'user_id' => $this->defaultUserId,
            ]),
            Expense::create([
                'expense_number' => Expense::generateExpenseNumber(),
                'expense_title' => 'Transportation Cost',
                'expense_date' => now()->subDays(2),
                'category' => $categories[3]->name,
                'amount' => 12000,
                'details' => 'Delivery van fuel and maintenance',
                'warehouse_id' => null,
                'user_id' => $this->defaultUserId,
            ]),
        ];

        $this->command->info('  ✓ Created '.count($expenses).' expenses');
    }

    /**
     * Create capital amounts
     */
    private function createCapitalAmounts(Warehouse $warehouse): void
    {
        $this->command->info('Creating capital amounts...');

        $capitalAmountsData = [
            [
                'capital_date' => now()->subMonths(2)->toDateString(),
                'capital_title' => 'Initial Business Investment',
                'warehouse_id' => $warehouse->id,
                'amount' => 500000,
                'details' => 'Initial capital investment for business startup',
            ],
            [
                'capital_date' => now()->subMonths(1)->toDateString(),
                'capital_title' => 'Additional Investment',
                'warehouse_id' => $warehouse->id,
                'amount' => 200000,
                'details' => 'Additional capital for expansion',
            ],
            [
                'capital_date' => now()->subDays(15)->toDateString(),
                'capital_title' => 'Equipment Purchase',
                'warehouse_id' => $warehouse->id,
                'amount' => 150000,
                'details' => 'Capital for purchasing new equipment',
            ],
        ];

        $capitalAmounts = [];
        foreach ($capitalAmountsData as $capitalData) {
            // Generate unique capital number
            $capitalNumber = $this->generateCapitalNumber();
            $capitalAmounts[] = CapitalAmount::updateOrCreate(
                ['capital_number' => $capitalNumber],
                array_merge($capitalData, ['capital_number' => $capitalNumber])
            );
        }

        $this->command->info('  ✓ Created/Updated '.count($capitalAmounts).' capital amounts');
    }

    /**
     * Generate unique capital number
     */
    private function generateCapitalNumber(): string
    {
        return CapitalAmount::generateCapitalNumber();
    }

    /**
     * Create purchase orders with stock IN
     */
    private function createPurchaseOrders(array $suppliers, Warehouse $warehouse, array $products): void
    {
        $this->command->info('Creating purchase orders...');

        $purchaseOrders = [];

        // Create 8 purchase orders
        for ($i = 1; $i <= 8; $i++) {
            $supplier = $suppliers[($i - 1) % count($suppliers)];
            $orderDate = now()->subDays(30 - ($i * 3))->toDateString();
            $statuses = [
                PurchaseOrder::STATUS_RECEIVED,
                PurchaseOrder::STATUS_APPROVED,
                PurchaseOrder::STATUS_PENDING,
            ];
            $status = $statuses[($i - 1) % count($statuses)];

            $poNumber = PurchaseOrder::generatePONumber();
            $po = PurchaseOrder::updateOrCreate(
                ['po_number' => $poNumber],
                [
                    'supplier_id' => $supplier->id,
                    'warehouse_id' => $warehouse->id,
                    'order_date' => $orderDate,
                    'expected_delivery_date' => now()->subDays(30 - ($i * 3) - 2)->toDateString(),
                    'status' => $status,
                    'subtotal' => 0,
                    'discount_type' => 'percentage',
                    'discount_amount' => 0,
                    'shipping_cost' => rand(500, 2000),
                    'total_amount' => 0,
                    'paid_amount' => 0,
                    'due_amount' => 0,
                ]
            );

            // Add 2-4 items per purchase order
            $itemCount = rand(2, 4);
            $selectedProducts = collect($products)->random($itemCount);
            $subtotal = 0;

            foreach ($selectedProducts as $product) {
                $quantity = rand(10, 50);
                $unitCost = $product->cost_price;
                $discountRate = rand(0, 10);
                $itemSubtotal = $quantity * $unitCost;
                $discountAmount = ($itemSubtotal * $discountRate) / 100;
                $itemTotal = $itemSubtotal - $discountAmount;
                $subtotal += $itemTotal;

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'received_quantity' => $status === PurchaseOrder::STATUS_RECEIVED ? $quantity : rand(0, $quantity),
                    'unit_cost' => $unitCost,
                    'discount_rate' => $discountRate,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $itemSubtotal,
                    'total_amount' => $itemTotal,
                ]);

                // Record stock IN if received
                if ($status === PurchaseOrder::STATUS_RECEIVED) {
                    $receivedQty = $quantity;
                    $this->stockService->recordTransaction(
                        $product,
                        $warehouse,
                        StockLedger::TYPE_IN,
                        $receivedQty,
                        $unitCost,
                        PurchaseOrder::class,
                        $po->id,
                        "Purchase: {$po->po_number}"
                    );
                }
            }

            $totalAmount = $subtotal + $po->shipping_cost;
            $po->update([
                'subtotal' => $subtotal,
                'total_amount' => $totalAmount,
                'due_amount' => $status === PurchaseOrder::STATUS_RECEIVED ? 0 : $totalAmount,
                'paid_amount' => $status === PurchaseOrder::STATUS_RECEIVED ? $totalAmount : 0,
                'received_date' => $status === PurchaseOrder::STATUS_RECEIVED ? $orderDate : null,
            ]);

            $purchaseOrders[] = $po;
        }

        $this->command->info('  ✓ Created '.count($purchaseOrders).' purchase orders');
    }

    /**
     * Create sales orders with stock OUT
     */
    private function createSalesOrders(array $customers, Warehouse $warehouse, array $products): void
    {
        $this->command->info('Creating sales orders...');

        $salesOrders = [];
        $orderTypes = ['pos', 'online', 'wholesale', 'retail'];
        $statuses = [
            SalesOrder::STATUS_COMPLETED,
            SalesOrder::STATUS_PENDING,
            SalesOrder::STATUS_CONFIRMED,
            SalesOrder::STATUS_PROCESSING,
        ];
        $paymentMethods = ['cash', 'card', 'bkash', 'credit', 'store_credit'];

        // Create 15 sales orders
        for ($i = 1; $i <= 15; $i++) {
            $customer = $customers[($i - 1) % count($customers)];
            $orderType = $orderTypes[($i - 1) % count($orderTypes)];
            $status = $statuses[($i - 1) % count($statuses)];
            $orderDate = now()->subDays(20 - ($i))->toDateString();

            $orderNumber = SalesOrder::generateOrderNumber();
            $salesOrder = SalesOrder::updateOrCreate(
                ['order_number' => $orderNumber],
                [
                    'customer_id' => $customer->id,
                    'warehouse_id' => $warehouse->id,
                    'order_date' => $orderDate,
                    'order_type' => $orderType,
                    'status' => $status,
                    'subtotal' => 0,
                    'discount_rate' => 0,
                    'discount_amount' => 0,
                    'shipping_cost' => rand(0, 500),
                    'total_amount' => 0,
                    'paid_amount' => 0,
                    'due_amount' => 0,
                    'payment_status' => $status === SalesOrder::STATUS_COMPLETED ? 'paid' : 'pending',
                    'payment_method' => $status === SalesOrder::STATUS_COMPLETED ? $paymentMethods[($i - 1) % count($paymentMethods)] : null,
                    'completed_at' => $status === SalesOrder::STATUS_COMPLETED ? $orderDate : null,
                    'created_by' => $this->defaultUserId,
                ]
            );

            // Add 1-5 items per sales order
            $itemCount = rand(1, 5);
            $selectedProducts = collect($products)->random(min($itemCount, count($products)));
            $subtotal = 0;

            foreach ($selectedProducts as $product) {
                $quantity = rand(1, 10);
                $unitPrice = $product->selling_price;
                $discountRate = rand(0, 15);
                $itemSubtotal = $quantity * $unitPrice;
                $discountAmount = ($itemSubtotal * $discountRate) / 100;
                $itemTotal = $itemSubtotal - $discountAmount;
                $subtotal += $itemTotal;

                SalesOrderItem::create([
                    'sales_order_id' => $salesOrder->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $product->cost_price ?? ($unitPrice * 0.7),
                    'discount_rate' => $discountRate,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $itemSubtotal,
                    'total_amount' => $itemTotal,
                ]);

                // Record stock OUT if completed
                if ($status === SalesOrder::STATUS_COMPLETED && $product->track_inventory) {
                    $unitCost = $product->cost_price ?? ($unitPrice * 0.7);
                    $this->stockService->recordTransaction(
                        $product,
                        $warehouse,
                        StockLedger::TYPE_OUT,
                        $quantity,
                        $unitCost,
                        SalesOrder::class,
                        $salesOrder->id,
                        "Sale ({$orderType}): {$salesOrder->order_number}"
                    );
                }
            }

            $totalAmount = $subtotal + $salesOrder->shipping_cost;
            $paidAmount = $status === SalesOrder::STATUS_COMPLETED ? $totalAmount : rand(0, (int) ($totalAmount * 0.5));
            $dueAmount = $totalAmount - $paidAmount;

            $salesOrder->update([
                'subtotal' => $subtotal,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_status' => $dueAmount <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'pending'),
            ]);

            // Create payment if paid
            if ($paidAmount > 0) {
                Payment::create([
                    'sales_order_id' => $salesOrder->id,
                    'amount' => $paidAmount,
                    'payment_method' => $salesOrder->payment_method ?? 'cash',
                    'status' => Payment::STATUS_COMPLETED,
                    'paid_at' => $orderDate,
                    'processed_by' => $this->defaultUserId,
                ]);
            }

            // Update customer totals if completed
            if ($status === SalesOrder::STATUS_COMPLETED) {
                $customer->increment('total_spent', $totalAmount);
                $customer->increment('total_orders', 1);
                $customer->updateLoyaltyLevel();
            }

            $salesOrders[] = $salesOrder;
        }

        $this->command->info('  ✓ Created '.count($salesOrders).' sales orders');
        $this->command->info('  ✓ Created '.Payment::count().' payments');
    }

    /**
     * Create incomes
     */
    private function createIncomes(): void
    {
        $this->command->info('Creating incomes...');

        $incomes = [
            Income::create([
                'income_number' => Income::generateIncomeNumber(),
                'income_title' => 'Service Income',
                'income_date' => now()->subDays(10),
                'category' => 'Service',
                'amount' => 50000,
                'details' => 'Service income from consulting',
                'warehouse_id' => null,
                'user_id' => $this->defaultUserId,
            ]),
            Income::create([
                'income_number' => Income::generateIncomeNumber(),
                'income_title' => 'Rental Income',
                'income_date' => now()->subDays(5),
                'category' => 'Rental',
                'amount' => 25000,
                'details' => 'Rental income from property',
                'warehouse_id' => null,
                'user_id' => $this->defaultUserId,
            ]),
            Income::create([
                'income_number' => Income::generateIncomeNumber(),
                'income_title' => 'Interest Income',
                'income_date' => now()->subDays(2),
                'category' => 'Investment',
                'amount' => 15000,
                'details' => 'Interest income from investment',
                'warehouse_id' => null,
                'user_id' => $this->defaultUserId,
            ]),
        ];

        $this->command->info('  ✓ Created '.count($incomes).' incomes');
    }
}
