<?php

declare(strict_types=1);

namespace App\Modules\Identity\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Requests\StoreRoleRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    /**
     * Standard role permission presets mapping.
     */
    protected const ROLE_PRESETS = [
        'manager' => [
            'products.view', 'products.create', 'products.edit',
            'categories.view', 'categories.create', 'categories.edit',
            'sales-orders.view', 'sales-orders.view.all', 'sales-orders.create', 'sales-orders.edit', 'sales-orders.edit.all', 'sales-orders.cancel', 'sales-orders.refund', 'sales-orders.approve-overrides',
            'returns.view', 'returns.create', 'returns.approve', 'returns.receive',
            'pos.access', 'pos.payments', 'pos.discounts', 'pos.checkout',
            'purchase-orders.view', 'purchase-orders.create', 'purchase-orders.edit', 'purchase-orders.approve', 'purchase-orders.receive',
            'inventory.view', 'inventory.adjust', 'inventory.transfer', 'inventory.ledger',
            'customers.view', 'customers.view.all', 'customers.create', 'customers.edit', 'customers.edit.all',
            'suppliers.view', 'suppliers.create', 'suppliers.edit',
            'warehouses.view', 'warehouses.create', 'warehouses.edit',
            'cash-register.view', 'cash-register.open', 'cash-register.close',
            'shifts.view', 'shifts.start', 'shifts.end', 'shifts.manage',
            'attendance.view', 'attendance.clock', 'attendance.manage',
            'employee-activity.view', 'reports.view', 'banks.view',
        ],
        'cashier' => [
            'products.view',
            'sales-orders.view', 'sales-orders.view.own', 'sales-orders.create', 'sales-orders.edit.require-manager', 'sales-orders.delete.require-manager',
            'pos.access', 'pos.payments', 'pos.discounts', 'pos.checkout', 'pos.discount.require-manager', 'pos.void.require-manager',
            'customers.view', 'customers.view.own', 'customers.create', 'customers.edit.own',
            'cash-register.open', 'cash-register.close', 'cash-register.view',
            'shifts.view', 'shifts.start', 'shifts.end',
            'attendance.view', 'attendance.clock',
        ],
        'inventory' => [
            'products.view', 'products.create', 'products.edit',
            'categories.view', 'categories.create', 'categories.edit',
            'purchase-orders.view', 'purchase-orders.create', 'purchase-orders.edit', 'purchase-orders.receive',
            'inventory.view', 'inventory.adjust', 'inventory.transfer', 'inventory.ledger',
            'warehouses.view', 'warehouses.create', 'warehouses.edit',
            'suppliers.view', 'suppliers.create', 'suppliers.edit',
        ],
        'accountant' => [
            'accounts.view', 'accounts.create', 'accounts.edit',
            'vouchers.view', 'vouchers.create', 'vouchers.approve', 'vouchers.post',
            'expenses.view', 'expenses.create', 'expenses.edit', 'expenses.approve',
            'banks.view', 'banks.create', 'banks.manage',
            'reports.view', 'loans.view', 'loans.create', 'loans.repay',
            'sales-orders.view', 'purchase-orders.view', 'inventory.view', 'customers.view', 'suppliers.view',
        ],
        'hr' => [
            'shifts.view', 'shifts.start', 'shifts.end', 'shifts.manage',
            'attendance.view', 'attendance.clock', 'attendance.manage',
            'employee-activity.view',
        ],
    ];

    /**
     * Display a listing of roles.
     */
    public function index(Request $request)
    {
        $query = Role::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($type = $request->input('type')) {
            if ($type === 'system') {
                $query->where('is_system', true);
            } elseif ($type === 'custom') {
                $query->where('is_system', false);
            }
        }

        $roles = $query->withCount(['permissions', 'users'])
            ->orderBy('is_system', 'desc')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total_roles' => Role::count(),
            'active_roles' => Role::where('is_active', true)->count(),
            'system_roles' => Role::where('is_system', true)->count(),
            'custom_roles' => Role::where('is_system', false)->count(),
            'total_assigned_users' => User::has('roles')->count(),
        ];

        return view('roles.index', compact('roles', 'stats'));
    }

    /**
     * Map preset slugs to permission IDs for quick client-side selection.
     *
     * @return array<string, array<int>>
     */
    protected function getRolePresets(): array
    {
        $allPermissions = Permission::all(['id', 'slug']);
        $presets = [];
        foreach (self::ROLE_PRESETS as $presetKey => $slugs) {
            $presets[$presetKey] = $allPermissions->whereIn('slug', $slugs)->pluck('id')->values()->toArray();
        }

        return $presets;
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(Request $request)
    {
        $permissions = Permission::getGrouped();
        $totalPermissionsCount = Permission::count();
        $clonedRole = null;
        $clonedPermissionIds = [];

        if ($cloneFromId = $request->input('clone_from')) {
            $clonedRole = Role::with('permissions')->find($cloneFromId);
            if ($clonedRole) {
                $clonedPermissionIds = $clonedRole->permissions->pluck('id')->toArray();
            }
        }

        $presets = $this->getRolePresets();

        return view('roles.create', compact('permissions', 'totalPermissionsCount', 'clonedRole', 'clonedPermissionIds', 'presets'));
    }

    /**
     * Store a newly created role.
     */
    public function store(Request $request)
    {
        $tenantId = tenant('id');

        $validated = $request instanceof StoreRoleRequest
            ? $request->validated()
            : $request->validate(StoreRoleRequest::getRules());

        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);

        // Check if generated slug already exists, if so append increment to prevent collision
        $baseSlug = $slug;
        $counter = 1;
        while (Role::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $role = DB::transaction(function () use ($tenantId, $validated, $slug, $request) {
            $role = Role::create([
                'tenant_id' => $tenantId,
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if (! empty($validated['permissions'])) {
                $role->assignPermissions($validated['permissions']);
            }

            return $role;
        });

        return redirect()
            ->route('roles.show', $role->id)
            ->with('success', "Role '{$role->name}' created successfully!");
    }

    /**
     * Display the specified role.
     */
    public function show($id)
    {
        $role = Role::with(['permissions', 'users'])->withCount(['permissions', 'users'])->findOrFail($id);
        $permissions = Permission::getGrouped();
        $totalPermissionsCount = Permission::count();

        // Get tenant users not assigned to this role
        $unassignedUsers = User::whereDoesntHave('roles', function ($q) use ($id) {
            $q->where('roles.id', $id);
        })->orderBy('name')->get(['id', 'name', 'email']);

        return view('roles.show', compact('role', 'permissions', 'totalPermissionsCount', 'unassignedUsers'));
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit($id)
    {
        $role = Role::with('permissions')->findOrFail($id);

        if ($role->isSystemRole()) {
            return redirect()
                ->route('roles.show', $role->id)
                ->with('error', 'System core roles are protected and cannot be edited.');
        }

        $permissions = Permission::getGrouped();
        $totalPermissionsCount = Permission::count();
        $assignedPermissionIds = $role->permissions->pluck('id')->toArray();
        $presets = $this->getRolePresets();

        return view('roles.edit', compact('role', 'permissions', 'totalPermissionsCount', 'assignedPermissionIds', 'presets'));
    }

    /**
     * Update the specified role.
     */
    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        if ($role->isSystemRole()) {
            return redirect()
                ->route('roles.show', $role->id)
                ->with('error', 'System core roles are protected and cannot be edited.');
        }

        $tenantId = tenant('id');

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->ignore($role->id)->where(function ($q) use ($tenantId) {
                    return $tenantId ? $q->where('tenant_id', $tenantId) : $q;
                }),
            ],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('roles', 'slug')->ignore($role->id)->where(function ($q) use ($tenantId) {
                    return $tenantId ? $q->where('tenant_id', $tenantId) : $q;
                }),
            ],
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : $role->slug;

        DB::transaction(function () use ($role, $validated, $slug, $request) {
            $role->update([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if (isset($validated['permissions'])) {
                $role->assignPermissions($validated['permissions']);
            } else {
                $role->permissions()->detach();
            }
        });

        return redirect()
            ->route('roles.show', $role->id)
            ->with('success', "Role '{$role->name}' updated successfully!");
    }

    /**
     * Remove the specified role.
     */
    public function destroy($id)
    {
        $role = Role::withCount('users')->findOrFail($id);

        if ($role->isSystemRole()) {
            return redirect()
                ->route('roles.index')
                ->with('error', 'System core roles are protected and cannot be deleted.');
        }

        // Check if role is assigned to any users
        if ($role->users_count > 0) {
            return redirect()
                ->route('roles.index')
                ->with('error', "Cannot delete role '{$role->name}' because {$role->users_count} user(s) are currently assigned to it. Please remove or reassign users first.");
        }

        $roleName = $role->name;

        DB::transaction(function () use ($role) {
            $role->permissions()->detach();
            $role->delete();
        });

        return redirect()
            ->route('roles.index')
            ->with('success', "Role '{$roleName}' deleted successfully!");
    }

    /**
     * Assign role to user.
     */
    public function assignUser(Request $request, $id)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $role = Role::findOrFail($id);
        $user = User::findOrFail($validated['user_id']);

        $user->assignRole($role->id);

        return redirect()
            ->route('roles.show', $role->id)
            ->with('success', "User '{$user->name}' assigned to role '{$role->name}' successfully!");
    }

    /**
     * Remove role from user.
     */
    public function removeUser(Request $request, $id)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $role = Role::findOrFail($id);
        $user = User::findOrFail($validated['user_id']);

        $user->removeRole($role->id);

        return redirect()
            ->route('roles.show', $role->id)
            ->with('success', "User '{$user->name}' removed from role '{$role->name}' successfully!");
    }
}
