<?php

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Granular permissions definitions.
     */
    protected array $granularPermissions = [
        // Scoped Customer Permissions
        [
            'name' => 'View All Customers',
            'slug' => 'customers.view.all',
            'group' => 'Customers',
            'description' => 'Can view all customers across the organization',
        ],
        [
            'name' => 'View Own Customers Only',
            'slug' => 'customers.view.own',
            'group' => 'Customers',
            'description' => 'Can only view customers created by or assigned to self',
        ],
        [
            'name' => 'Edit All Customers',
            'slug' => 'customers.edit.all',
            'group' => 'Customers',
            'description' => 'Can edit any customer profile and financial settings',
        ],
        [
            'name' => 'Edit Own Customers Only',
            'slug' => 'customers.edit.own',
            'group' => 'Customers',
            'description' => 'Can only edit customers created by or assigned to self',
        ],
        [
            'name' => 'Delete All Customers',
            'slug' => 'customers.delete.all',
            'group' => 'Customers',
            'description' => 'Can delete any customer in the system',
        ],
        [
            'name' => 'Delete Own Customers Only',
            'slug' => 'customers.delete.own',
            'group' => 'Customers',
            'description' => 'Can only delete own created customers',
        ],

        // Scoped & Approval Sales Orders Permissions
        [
            'name' => 'View All Sales Orders',
            'slug' => 'sales-orders.view.all',
            'group' => 'Sales',
            'description' => 'Can view all sales orders across all users and cashiers',
        ],
        [
            'name' => 'View Own Sales Orders Only',
            'slug' => 'sales-orders.view.own',
            'group' => 'Sales',
            'description' => 'Can only view sales orders created by logged-in user',
        ],
        [
            'name' => 'Edit All Sales Orders',
            'slug' => 'sales-orders.edit.all',
            'group' => 'Sales',
            'description' => 'Can edit any sales order directly',
        ],
        [
            'name' => 'Edit Own Sales Orders Only',
            'slug' => 'sales-orders.edit.own',
            'group' => 'Sales',
            'description' => 'Can only edit sales orders created by logged-in user',
        ],
        [
            'name' => 'Edit Order (Requires Manager Approval)',
            'slug' => 'sales-orders.edit.require-manager',
            'group' => 'Sales',
            'description' => 'Cannot edit orders directly; requires Manager PIN authorization',
        ],
        [
            'name' => 'Delete All Sales Orders',
            'slug' => 'sales-orders.delete.all',
            'group' => 'Sales',
            'description' => 'Can delete any sales order directly',
        ],
        [
            'name' => 'Delete Own Sales Orders Only',
            'slug' => 'sales-orders.delete.own',
            'group' => 'Sales',
            'description' => 'Can only delete own sales orders directly',
        ],
        [
            'name' => 'Delete Order (Requires Manager Approval)',
            'slug' => 'sales-orders.delete.require-manager',
            'group' => 'Sales',
            'description' => 'Cannot delete orders directly; requires Manager PIN authorization',
        ],
        [
            'name' => 'Authorize Order Overrides (Manager)',
            'slug' => 'sales-orders.approve-overrides',
            'group' => 'Sales',
            'description' => 'Manager privilege to approve order edit/delete/void operations via PIN',
        ],
        [
            'name' => 'POS Discount (Requires Manager Approval)',
            'slug' => 'pos.discount.require-manager',
            'group' => 'Sales',
            'description' => 'Applying cart or item discounts requires Manager PIN authorization',
        ],
        [
            'name' => 'POS Void (Requires Manager Approval)',
            'slug' => 'pos.void.require-manager',
            'group' => 'Sales',
            'description' => 'Voiding a sales order in POS requires Manager PIN authorization',
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        $createdPermissionIds = [];

        foreach ($this->granularPermissions as $permissionData) {
            $perm = Permission::firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'slug' => $permissionData['slug'],
                ],
                [
                    'name' => $permissionData['name'],
                    'group' => $permissionData['group'],
                    'description' => $permissionData['description'],
                ]
            );

            $createdPermissionIds[] = $perm->id;
        }

        // Automatically assign .all and manager permissions to Admin roles
        $adminRoles = Role::where('tenant_id', $tenantId)
            ->whereIn('slug', ['admin', 'super-admin', 'administrator'])
            ->get();

        foreach ($adminRoles as $adminRole) {
            $adminRole->permissions()->syncWithoutDetaching($createdPermissionIds);
        }

        // Assign .all and .approve-overrides to Manager role if it exists
        $managerRole = Role::where('tenant_id', $tenantId)
            ->where('slug', 'manager')
            ->first();

        if ($managerRole) {
            $managerPermSlugs = [
                'customers.view.all',
                'customers.edit.all',
                'sales-orders.view.all',
                'sales-orders.edit.all',
                'sales-orders.approve-overrides',
            ];
            $managerPermIds = Permission::where('tenant_id', $tenantId)
                ->whereIn('slug', $managerPermSlugs)
                ->pluck('id')
                ->toArray();

            $managerRole->permissions()->syncWithoutDetaching($managerPermIds);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $slugs = array_column($this->granularPermissions, 'slug');

        Permission::where('tenant_id', $tenantId)
            ->whereIn('slug', $slugs)
            ->delete();
    }
};
