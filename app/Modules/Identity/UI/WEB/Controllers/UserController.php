<?php

declare(strict_types=1);

namespace App\Modules\Identity\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Requests\StoreUserRequest;
use App\Modules\Identity\Services\UserEmployeeSyncService;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Services\QuerySearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(protected ResourceLimitService $resourceLimitService) {}

    /**
     * Display a listing of users.
     */
    public function index(Request $request)
    {
        $query = User::with(['roles', 'employee'])
            ->when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyUserSearch($q, $search))
            ->when($request->role_id, fn ($q, $roleId) => $q->whereHas('roles', fn ($rq) => $rq->where('roles.id', $roleId)));

        $users = $query->orderBy('name')->paginate(20)->withQueryString();
        $roles = Role::where('is_active', true)->orderBy('name')->get();

        return view('users.index', compact('users', 'roles'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create()
    {
        try {
            $limitError = $this->resourceLimitService->getLimitError('users');
            if ($limitError) {
                return redirect()->route('users.index')->withErrors(['error' => $limitError]);
            }
        } catch (\Throwable $e) {
            if (! str_contains($e->getMessage(), 'no such table')) {
                throw $e;
            }
        }

        $roles = Role::where('is_active', true)->orderBy('name')->get();

        return view('users.create', compact('roles'));
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request)
    {
        try {
            $limitError = $this->resourceLimitService->getLimitError('users');
            if ($limitError) {
                return redirect()->route('users.index')->withErrors(['error' => $limitError]);
            }
        } catch (\Throwable $e) {
            if (! str_contains($e->getMessage(), 'no such table')) {
                throw $e;
            }
        }

        $validated = $request instanceof StoreUserRequest
            ? $request->validated()
            : $request->validate(StoreUserRequest::getRules());

        $user = DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'tenant_id' => tenant('id'),
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            if (isset($validated['roles'])) {
                $user->syncRoles($validated['roles']);
            }

            $shouldCreateEmployee = $request->has('create_employee') ? $request->boolean('create_employee') : true;
            if ($shouldCreateEmployee) {
                app(UserEmployeeSyncService::class)->syncUserToEmployee($user, [
                    'phone' => $validated['phone'] ?? null,
                    'department' => $validated['department'] ?? null,
                    'salary' => $validated['salary'] ?? 0.00,
                    'position' => $validated['position'] ?? null,
                ]);
            }

            return $user;
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'User created successfully and employee profile synchronized!');
    }

    /**
     * Display the specified user.
     */
    public function show($id)
    {
        $user = User::with(['roles', 'employee'])->findOrFail($id);
        $roles = Role::where('is_active', true)->orderBy('name')->get();

        return view('users.show', compact('user', 'roles'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit($id)
    {
        $user = User::with(['roles', 'employee'])->findOrFail($id);
        $roles = Role::where('is_active', true)->orderBy('name')->get();

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if (! empty($validated['password'])) {
            $user->update([
                'password' => Hash::make($validated['password']),
            ]);
        }

        if (isset($validated['roles'])) {
            $user->syncRoles($validated['roles']);
        } else {
            $user->roles()->detach();
        }

        // Auto-sync updated user details and role to employee
        app(UserEmployeeSyncService::class)->syncUserToEmployee($user);

        return redirect()
            ->route('users.index')
            ->with('success', 'User updated successfully and employee profile synchronized!');
    }

    /**
     * Remove the specified user.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Prevent deleting yourself
        if ($user->id === auth()->id()) {
            return redirect()
                ->route('users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        // Prevent deleting super admin
        if ($user->isSuperAdmin()) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Cannot delete super admin user.');
        }

        DB::transaction(function () use ($user) {
            if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'user_id')) {
                Employee::where('user_id', $user->id)->update(['user_id' => null]);
            }
            $user->roles()->detach();
            $user->delete();
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'User deleted successfully!');
    }

    /**
     * Assign roles to user.
     */
    public function assignRoles(Request $request, $id)
    {
        $validated = $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user = User::findOrFail($id);
        $user->syncRoles($validated['roles']);

        // Auto-sync new role to employee position
        app(UserEmployeeSyncService::class)->syncUserToEmployee($user);

        return redirect()
            ->route('users.show', $user->id)
            ->with('success', 'Roles assigned and employee position synchronized successfully!');
    }

    /**
     * One-click manual sync between users and employees.
     */
    public function syncEmployees(UserEmployeeSyncService $syncService)
    {
        $result = $syncService->syncAll();

        return redirect()
            ->route('users.index')
            ->with('success', "Synchronization completed: {$result['users_synced']} users checked, {$result['employees_created']} employees created, and {$result['positions_updated']} positions updated.");
    }
}
