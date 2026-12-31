<?php

namespace Database\Seeders;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenantId = tenant('id');

        if (! $tenantId) {
            $this->command->error('This seeder must be run within a tenant context.');

            return;
        }

        $permissions = [
            // Products
            ['name' => 'View Products', 'slug' => 'products.view', 'group' => 'Products'],
            ['name' => 'Create Products', 'slug' => 'products.create', 'group' => 'Products'],
            ['name' => 'Edit Products', 'slug' => 'products.edit', 'group' => 'Products'],
            ['name' => 'Delete Products', 'slug' => 'products.delete', 'group' => 'Products'],

            // Categories
            ['name' => 'View Categories', 'slug' => 'categories.view', 'group' => 'Products'],
            ['name' => 'Create Categories', 'slug' => 'categories.create', 'group' => 'Products'],
            ['name' => 'Edit Categories', 'slug' => 'categories.edit', 'group' => 'Products'],
            ['name' => 'Delete Categories', 'slug' => 'categories.delete', 'group' => 'Products'],

            // Sales Orders
            ['name' => 'View Sales Orders', 'slug' => 'sales-orders.view', 'group' => 'Sales'],
            ['name' => 'Create Sales Orders', 'slug' => 'sales-orders.create', 'group' => 'Sales'],
            ['name' => 'Edit Sales Orders', 'slug' => 'sales-orders.edit', 'group' => 'Sales'],
            ['name' => 'Delete Sales Orders', 'slug' => 'sales-orders.delete', 'group' => 'Sales'],
            ['name' => 'Void Sales Orders', 'slug' => 'sales-orders.void', 'group' => 'Sales'],
            ['name' => 'Suspend Sales Orders', 'slug' => 'sales-orders.suspend', 'group' => 'Sales'],
            ['name' => 'Complete Sales Orders', 'slug' => 'sales-orders.complete', 'group' => 'Sales'],
            ['name' => 'Cancel Sales Orders', 'slug' => 'sales-orders.cancel', 'group' => 'Sales'],
            ['name' => 'Resume Sales Orders', 'slug' => 'sales-orders.resume', 'group' => 'Sales'],
            ['name' => 'Refund Sales Orders', 'slug' => 'sales-orders.refund', 'group' => 'Sales'],

            // Product Returns
            ['name' => 'View Product Returns', 'slug' => 'returns.view', 'group' => 'Sales'],
            ['name' => 'Create Product Returns', 'slug' => 'returns.create', 'group' => 'Sales'],
            ['name' => 'Approve Product Returns', 'slug' => 'returns.approve', 'group' => 'Sales'],
            ['name' => 'Receive Product Returns', 'slug' => 'returns.receive', 'group' => 'Sales'],
            ['name' => 'Inspect Product Returns', 'slug' => 'returns.inspect', 'group' => 'Sales'],
            ['name' => 'Refund Product Returns', 'slug' => 'returns.refund', 'group' => 'Sales'],
            ['name' => 'Cancel Product Returns', 'slug' => 'returns.cancel', 'group' => 'Sales'],
            ['name' => 'Override Return Limits', 'slug' => 'returns.override', 'group' => 'Sales'],

            // POS System
            ['name' => 'Access POS', 'slug' => 'pos.access', 'group' => 'Sales'],
            ['name' => 'Process Payments', 'slug' => 'pos.payments', 'group' => 'Sales'],
            ['name' => 'Apply Discounts', 'slug' => 'pos.discounts', 'group' => 'Sales'],
            ['name' => 'Process POS Checkout', 'slug' => 'pos.checkout', 'group' => 'Sales'],

            // Purchase Orders
            ['name' => 'View Purchase Orders', 'slug' => 'purchase-orders.view', 'group' => 'Purchasing'],
            ['name' => 'Create Purchase Orders', 'slug' => 'purchase-orders.create', 'group' => 'Purchasing'],
            ['name' => 'Edit Purchase Orders', 'slug' => 'purchase-orders.edit', 'group' => 'Purchasing'],
            ['name' => 'Approve Purchase Orders', 'slug' => 'purchase-orders.approve', 'group' => 'Purchasing'],
            ['name' => 'Receive Purchase Orders', 'slug' => 'purchase-orders.receive', 'group' => 'Purchasing'],
            ['name' => 'Cancel Purchase Orders', 'slug' => 'purchase-orders.cancel', 'group' => 'Purchasing'],

            // Inventory
            ['name' => 'View Inventory', 'slug' => 'inventory.view', 'group' => 'Inventory'],
            ['name' => 'Adjust Stock', 'slug' => 'inventory.adjust', 'group' => 'Inventory'],
            ['name' => 'Transfer Stock', 'slug' => 'inventory.transfer', 'group' => 'Inventory'],
            ['name' => 'View Stock Ledger', 'slug' => 'inventory.ledger', 'group' => 'Inventory'],

            // Customers
            ['name' => 'View Customers', 'slug' => 'customers.view', 'group' => 'Customers'],
            ['name' => 'Create Customers', 'slug' => 'customers.create', 'group' => 'Customers'],
            ['name' => 'Edit Customers', 'slug' => 'customers.edit', 'group' => 'Customers'],
            ['name' => 'Delete Customers', 'slug' => 'customers.delete', 'group' => 'Customers'],

            // Suppliers
            ['name' => 'View Suppliers', 'slug' => 'suppliers.view', 'group' => 'Suppliers'],
            ['name' => 'Create Suppliers', 'slug' => 'suppliers.create', 'group' => 'Suppliers'],
            ['name' => 'Edit Suppliers', 'slug' => 'suppliers.edit', 'group' => 'Suppliers'],
            ['name' => 'Delete Suppliers', 'slug' => 'suppliers.delete', 'group' => 'Suppliers'],

            // Warehouses
            ['name' => 'View Warehouses', 'slug' => 'warehouses.view', 'group' => 'Warehouses'],
            ['name' => 'Create Warehouses', 'slug' => 'warehouses.create', 'group' => 'Warehouses'],
            ['name' => 'Edit Warehouses', 'slug' => 'warehouses.edit', 'group' => 'Warehouses'],
            ['name' => 'Delete Warehouses', 'slug' => 'warehouses.delete', 'group' => 'Warehouses'],

            // Cash Register
            ['name' => 'Open Cash Register', 'slug' => 'cash-register.open', 'group' => 'Cash Register'],
            ['name' => 'Close Cash Register', 'slug' => 'cash-register.close', 'group' => 'Cash Register'],
            ['name' => 'View Cash Register', 'slug' => 'cash-register.view', 'group' => 'Cash Register'],
            ['name' => 'Cancel Cash Register', 'slug' => 'cash-register.cancel', 'group' => 'Cash Register'],

            // Reports
            ['name' => 'View Reports', 'slug' => 'reports.view', 'group' => 'Reports'],
            ['name' => 'View Profit Report', 'slug' => 'reports.profit', 'group' => 'Reports'],
            ['name' => 'Export Reports', 'slug' => 'reports.export', 'group' => 'Reports'],

            // Settings
            ['name' => 'Manage Settings', 'slug' => 'settings.manage', 'group' => 'Settings'],
            ['name' => 'Manage Roles', 'slug' => 'roles.manage', 'group' => 'Settings'],
            ['name' => 'Manage Employees', 'slug' => 'employees.manage', 'group' => 'Settings'],
            ['name' => 'View Audit Logs', 'slug' => 'audit-logs.view', 'group' => 'Settings'],

            // Coupons
            ['name' => 'View Coupons', 'slug' => 'coupons.view', 'group' => 'Marketing'],
            ['name' => 'Create Coupons', 'slug' => 'coupons.create', 'group' => 'Marketing'],
            ['name' => 'Edit Coupons', 'slug' => 'coupons.edit', 'group' => 'Marketing'],
            ['name' => 'Delete Coupons', 'slug' => 'coupons.delete', 'group' => 'Marketing'],

            // Payments
            ['name' => 'View Payments', 'slug' => 'payments.view', 'group' => 'Payments'],
            ['name' => 'Create Payments', 'slug' => 'payments.create', 'group' => 'Payments'],
            ['name' => 'Edit Payments', 'slug' => 'payments.edit', 'group' => 'Payments'],
            ['name' => 'Delete Payments', 'slug' => 'payments.delete', 'group' => 'Payments'],
            ['name' => 'Process Refunds', 'slug' => 'payments.refund', 'group' => 'Payments'],
            ['name' => 'Update Payment Status', 'slug' => 'payments.status', 'group' => 'Payments'],

            // Accounting
            ['name' => 'View Accounting', 'slug' => 'accounting.view', 'group' => 'Accounting'],
            ['name' => 'Create Accounts', 'slug' => 'accounting.create', 'group' => 'Accounting'],
            ['name' => 'Edit Accounts', 'slug' => 'accounting.edit', 'group' => 'Accounting'],
            ['name' => 'Delete Accounts', 'slug' => 'accounting.delete', 'group' => 'Accounting'],
            ['name' => 'Post Vouchers', 'slug' => 'accounting.post', 'group' => 'Accounting'],
            ['name' => 'View Reports', 'slug' => 'accounting.reports', 'group' => 'Accounting'],

            // Business Loans
            ['name' => 'View Business Loans', 'slug' => 'loans.view', 'group' => 'Accounting'],
            ['name' => 'Create Business Loans', 'slug' => 'loans.create', 'group' => 'Accounting'],
            ['name' => 'Repay Business Loans', 'slug' => 'loans.repay', 'group' => 'Accounting'],
            ['name' => 'Delete Business Loans', 'slug' => 'loans.delete', 'group' => 'Accounting'],

            // Banking
            ['name' => 'View Banks', 'slug' => 'banks.view', 'group' => 'Banking'],
            ['name' => 'Create Banks', 'slug' => 'banks.create', 'group' => 'Banking'],
            ['name' => 'Edit Banks', 'slug' => 'banks.edit', 'group' => 'Banking'],
            ['name' => 'Delete Banks', 'slug' => 'banks.delete', 'group' => 'Banking'],
            ['name' => 'Transfer Funds', 'slug' => 'banking.transfer', 'group' => 'Banking'],

            // Shifts & HR
            ['name' => 'View Shifts', 'slug' => 'shifts.view', 'group' => 'Shifts'],
            ['name' => 'Start Shift', 'slug' => 'shifts.start', 'group' => 'Shifts'],
            ['name' => 'End Shift', 'slug' => 'shifts.end', 'group' => 'Shifts'],
            ['name' => 'Manage Shifts', 'slug' => 'shifts.manage', 'group' => 'Shifts'],
            ['name' => 'View Attendance', 'slug' => 'attendance.view', 'group' => 'Attendance'],
            ['name' => 'Clock In/Out', 'slug' => 'attendance.clock', 'group' => 'Attendance'],
            ['name' => 'Manage Attendance', 'slug' => 'attendance.manage', 'group' => 'Attendance'],
            ['name' => 'View Employee Activity Log', 'slug' => 'employee-activity.view', 'group' => 'Employees'],
            ['name' => 'Log Employee Activity', 'slug' => 'employee-activity.log', 'group' => 'Employees'],

            // Product Warranty
            ['name' => 'View Product Warranty', 'slug' => 'warranty.view', 'group' => 'Warranty'],
            ['name' => 'Manage Product Warranty', 'slug' => 'warranty.manage', 'group' => 'Warranty'],

            // Receipt Templates
            ['name' => 'View Receipt Templates', 'slug' => 'receipt-templates.view', 'group' => 'Receipts'],
            ['name' => 'Create Receipt Templates', 'slug' => 'receipt-templates.create', 'group' => 'Receipts'],
            ['name' => 'Edit Receipt Templates', 'slug' => 'receipt-templates.edit', 'group' => 'Receipts'],
            ['name' => 'Delete Receipt Templates', 'slug' => 'receipt-templates.delete', 'group' => 'Receipts'],
            ['name' => 'Email Receipts', 'slug' => 'receipts.email', 'group' => 'Receipts'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'slug' => $permission['slug'],
                ],
                [
                    'name' => $permission['name'],
                    'group' => $permission['group'],
                    'description' => $permission['name'],
                ]
            );
        }

        // Create default roles
        $adminRole = Role::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'slug' => 'admin',
            ],
            [
                'name' => 'Administrator',
                'description' => 'Full system access',
                'is_system' => true,
                'is_active' => true,
            ]
        );

        $managerRole = Role::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'slug' => 'manager',
            ],
            [
                'name' => 'Manager',
                'description' => 'Can manage sales, inventory, and reports',
                'is_system' => false,
                'is_active' => true,
            ]
        );

        $cashierRole = Role::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'slug' => 'cashier',
            ],
            [
                'name' => 'Cashier',
                'description' => 'Can process sales and handle cash register',
                'is_system' => false,
                'is_active' => true,
            ]
        );

        // Assign all permissions to admin (must be done after all permissions are created)
        $allPermissions = Permission::where('tenant_id', $tenantId)->pluck('id');
        $adminRole->assignPermissions($allPermissions->toArray());

        // Also ensure ALL users in tenant get admin role by default (can be changed later)
        // This ensures modules show up immediately after tenant creation
        $allUsers = User::where('tenant_id', $tenantId)
            ->where('is_super_admin', false)
            ->whereDoesntHave('roles', function ($query) use ($adminRole) {
                $query->where('roles.id', $adminRole->id);
            })
            ->get();

        foreach ($allUsers as $user) {
            $user->assignRole($adminRole->id);
            $this->command->info("Assigned admin role to user: {$user->name} ({$user->email})");
        }

        // Assign manager permissions
        $managerPermissions = Permission::where('tenant_id', $tenantId)
            ->whereIn('slug', [
                'products.view', 'products.create', 'products.edit',
                'sales-orders.view', 'sales-orders.create', 'sales-orders.edit', 'sales-orders.refund',
                'purchase-orders.view', 'purchase-orders.create', 'purchase-orders.edit',
                'inventory.view', 'inventory.adjust', 'inventory.transfer',
                'customers.view', 'customers.create', 'customers.edit',
                'reports.view', 'cash-register.view', 'cash-register.open', 'cash-register.close',
                'shifts.view', 'shifts.start', 'shifts.end', 'shifts.manage',
                'attendance.view', 'attendance.clock', 'attendance.manage',
                'employee-activity.view',
                'warranty.view', 'warranty.manage',
                'loans.view', 'loans.create', 'loans.repay',
                'banks.view',
                'pos.access', 'pos.payments', 'pos.discounts', 'pos.checkout',
            ])
            ->pluck('id');
        $managerRole->assignPermissions($managerPermissions->toArray());

        // Assign cashier permissions
        $cashierPermissions = Permission::where('tenant_id', $tenantId)
            ->whereIn('slug', [
                'products.view',
                'sales-orders.view', 'sales-orders.create',
                'pos.access', 'pos.payments', 'pos.discounts', 'pos.checkout',
                'customers.view', 'customers.create',
                'cash-register.open', 'cash-register.close', 'cash-register.view',
                'shifts.view', 'shifts.start', 'shifts.end',
                'attendance.view', 'attendance.clock',
            ])
            ->pluck('id');
        $cashierRole->assignPermissions($cashierPermissions->toArray());

        $this->command->info('Permissions and default roles created successfully!');
    }
}
