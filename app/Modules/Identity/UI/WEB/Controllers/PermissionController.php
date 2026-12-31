<?php

declare(strict_types=1);

namespace App\Modules\Identity\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    /**
     * Display a listing of permissions.
     */
    public function index()
    {
        $permissions = Permission::orderBy('group')
            ->orderBy('name')
            ->get()
            ->groupBy('group');

        return view('permissions.index', compact('permissions'));
    }

    /**
     * Permission matrix: CRUD + module level by role.
     */
    public function matrix(Request $request)
    {
        $roles = Role::where('is_active', true)->orderBy('name')->get();
        $roleId = $request->get('role_id', $roles->first()?->id);
        $role = $roleId ? Role::with('permissions')->find($roleId) : null;

        $permissions = Permission::orderBy('group')->orderBy('slug')->get();
        $grouped = [];
        $standardActions = ['view', 'create', 'edit', 'delete'];
        foreach ($permissions as $p) {
            $group = $p->group;
            if (! isset($grouped[$group])) {
                $grouped[$group] = ['view' => [], 'create' => [], 'edit' => [], 'delete' => [], 'other' => []];
            }
            $action = preg_replace('/^[^.]+\./', '', $p->slug);
            if (in_array($action, $standardActions, true)) {
                $grouped[$group][$action][] = $p;
            } else {
                $grouped[$group]['other'][] = $p;
            }
        }

        $rolePermissionIds = $role ? $role->permissions->pluck('id')->toArray() : [];

        return view('permissions.matrix', compact('roles', 'role', 'grouped', 'rolePermissionIds'));
    }

    /**
     * Update role permissions from matrix form.
     */
    public function updateMatrix(Request $request)
    {
        $validated = $request->validate([
            'role_id' => 'required|exists:roles,id',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role = Role::findOrFail($validated['role_id']);
        if ($role->is_system && in_array($role->slug, ['admin'], true)) {
            return redirect()->route('permissions.matrix', ['role_id' => $role->id])
                ->with('error', 'Cannot change permissions for system Admin role.');
        }
        $role->assignPermissions($validated['permissions'] ?? []);

        return redirect()->route('permissions.matrix', ['role_id' => $role->id])
            ->with('success', 'Permissions updated successfully.');
    }
}
