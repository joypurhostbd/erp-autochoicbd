<?php

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class UserEmployeeSyncService
{
    /**
     * Recursion guard to prevent infinite loops when syncing between User and Employee.
     */
    protected static bool $isSyncing = false;

    /**
     * Determine if a sync operation is currently active.
     */
    public static function isSyncing(): bool
    {
        return static::$isSyncing;
    }

    /**
     * Execute a callback while suppressing auto-sync hooks.
     */
    public static function runWithoutSync(callable $callback): mixed
    {
        $previous = static::$isSyncing;
        static::$isSyncing = true;
        try {
            return $callback();
        } finally {
            static::$isSyncing = $previous;
        }
    }

    /**
     * Synchronize a User to an Employee record.
     * Auto-creates the employee if missing, links user_id, and sets position to match primary role.
     */
    public function syncUserToEmployee(User $user, array $additionalData = []): ?Employee
    {
        if (! Schema::hasTable('employees')) {
            return null;
        }

        if (static::$isSyncing) {
            if (Schema::hasColumn('employees', 'user_id')) {
                return Employee::where('user_id', $user->id)->first();
            }

            return ! empty($user->email) ? Employee::where('email', $user->email)->first() : null;
        }

        $previous = static::$isSyncing;
        static::$isSyncing = true;

        try {
            $tenantId = $user->tenant_id ?? (function_exists('tenant') && tenant('id') ? tenant('id') : null);

            // Try locating employee by user_id first if column exists, then fallback to email
            $employee = null;
            if (Schema::hasColumn('employees', 'user_id')) {
                $employee = Employee::where('user_id', $user->id)->first();
            }
            if (! $employee && ! empty($user->email)) {
                $employee = Employee::where('email', $user->email)->first();
            }

            // Determine primary role name from fresh relations
            $user->unsetRelation('roles');
            $user->load('roles');
            $primaryRole = $user->roles->first()?->name ?? 'Staff';

            if (! $employee) {
                // Split name into first and last name
                $parts = explode(' ', trim($user->name), 2);
                $firstName = ! empty($parts[0]) ? $parts[0] : 'Staff';
                $lastName = ! empty($parts[1]) ? $parts[1] : 'User';

                // Generate unique employee ID code
                $empCode = $additionalData['employee_id'] ?? ('EMP-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT));
                if (Employee::withTrashed()->where('employee_id', $empCode)->exists()) {
                    $empCode = 'EMP-'.date('Ymd').'-'.substr((string) crc32(uniqid((string) $user->id, true)), 0, 4);
                }

                $createData = [
                    'tenant_id' => $tenantId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $user->email,
                    'phone' => $additionalData['phone'] ?? null,
                    'position' => $additionalData['position'] ?? $primaryRole,
                    'department' => $additionalData['department'] ?? 'General',
                    'salary' => isset($additionalData['salary']) ? (float) $additionalData['salary'] : 0.00,
                    'employee_id' => $empCode,
                    'status' => Employee::STATUS_ACTIVE,
                    'employment_type' => Employee::TYPE_FULL_TIME,
                    'hire_date' => now()->toDateString(),
                ];

                if (Schema::hasColumn('employees', 'user_id')) {
                    $createData['user_id'] = $user->id;
                }

                $employee = Employee::create($createData);
            } else {
                $dirty = false;

                if (Schema::hasColumn('employees', 'user_id') && $employee->user_id !== $user->id) {
                    $employee->user_id = $user->id;
                    $dirty = true;
                }

                if ($employee->email !== $user->email) {
                    $employee->email = $user->email;
                    $dirty = true;
                }

                // Sync position if user has a role and position doesn't match
                if (! empty($primaryRole) && $employee->position !== $primaryRole) {
                    $employee->position = $primaryRole;
                    $dirty = true;
                }

                if (! empty($additionalData['phone']) && $employee->phone !== $additionalData['phone']) {
                    $employee->phone = $additionalData['phone'];
                    $dirty = true;
                }

                if (! empty($additionalData['department']) && $employee->department !== $additionalData['department']) {
                    $employee->department = $additionalData['department'];
                    $dirty = true;
                }

                if (isset($additionalData['salary'])) {
                    $salaryVal = (float) $additionalData['salary'];
                    if ((float) $employee->salary !== $salaryVal) {
                        $employee->salary = $salaryVal;
                        $dirty = true;
                    }
                }

                if ($dirty) {
                    $employee->save();
                }
            }

            return $employee;
        } finally {
            static::$isSyncing = $previous;
        }
    }

    /**
     * Synchronize an Employee to a User record.
     * Optionally creates a system user account, links user_id, and synchronizes role and position.
     */
    public function syncEmployeeToUser(Employee $employee, ?string $password = null, ?int $roleId = null): ?User
    {
        if (! Schema::hasTable('users')) {
            return null;
        }

        if (static::$isSyncing) {
            if (! empty($employee->user_id)) {
                return User::find($employee->user_id);
            }

            return ! empty($employee->email) ? User::where('email', $employee->email)->first() : null;
        }

        $previous = static::$isSyncing;
        static::$isSyncing = true;

        try {
            $tenantId = $employee->tenant_id ?? (function_exists('tenant') && tenant('id') ? tenant('id') : null);

            $user = null;
            if (! empty($employee->user_id)) {
                $user = User::find($employee->user_id);
            }

            if (! $user && ! empty($employee->email)) {
                $user = User::where('email', $employee->email)->first();
            }

            // Create new user if requested with a password
            if (! $user && ! empty($password)) {
                if (empty($employee->email)) {
                    throw new RuntimeException('Cannot create user login account: Employee email is empty.');
                }

                if (class_exists(ResourceLimitService::class)) {
                    try {
                        $limitError = ResourceLimitService::getLimitError('users');
                        if ($limitError) {
                            throw new RuntimeException($limitError);
                        }
                    } catch (\Throwable $e) {
                        if (! str_contains($e->getMessage(), 'no such table')) {
                            throw $e;
                        }
                    }
                }

                $user = User::create([
                    'tenant_id' => $tenantId,
                    'name' => $employee->full_name,
                    'email' => $employee->email,
                    'password' => Hash::make($password),
                ]);

                if (Schema::hasColumn('employees', 'user_id')) {
                    $employee->user_id = $user->id;
                    $employee->saveQuietly();
                }
            }

            // If user exists, ensure user_id is linked on employee
            if ($user && Schema::hasColumn('employees', 'user_id') && $employee->user_id !== $user->id) {
                $employee->user_id = $user->id;
                $employee->saveQuietly();
            }

            // Handle Role <-> Position synchronization
            if ($roleId) {
                $role = Role::find($roleId);
                if ($role) {
                    if ($user) {
                        $user->assignRole($role->id);
                    }
                    if ($employee->position !== $role->name) {
                        $employee->position = $role->name;
                        $employee->saveQuietly();
                    }
                }
            } elseif (! empty($employee->position) && $user) {
                // Find if a role matches the employee's position name
                $matchingRole = Role::where('name', $employee->position)->first();
                if ($matchingRole) {
                    $user->assignRole($matchingRole->id);
                }
            } elseif ($user && empty($employee->position)) {
                // Set employee position from user's primary role
                $user->loadMissing('roles');
                $userRole = $user->roles->first();
                if ($userRole) {
                    $employee->position = $userRole->name;
                    $employee->saveQuietly();
                }
            }

            return $user;
        } finally {
            static::$isSyncing = $previous;
        }
    }

    /**
     * Batch synchronize all existing Users and Employees in the current tenant.
     * Backfills missing employee profiles, links unlinked accounts, and aligns positions with roles.
     */
    public function syncAll(): array
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('employees')) {
            return [
                'users_synced' => 0,
                'employees_created' => 0,
                'positions_updated' => 0,
            ];
        }
        $usersSynced = 0;
        $employeesCreated = 0;
        $positionsUpdated = 0;

        // 1. Sync all Users -> Employees
        $users = User::with('roles')->get();
        foreach ($users as $user) {
            $hadEmployee = false;
            if (Schema::hasColumn('employees', 'user_id')) {
                $hadEmployee = Employee::where('user_id', $user->id)->exists();
            }
            if (! $hadEmployee && ! empty($user->email)) {
                $hadEmployee = Employee::where('email', $user->email)->exists();
            }

            $this->syncUserToEmployee($user);
            $usersSynced++;

            if (! $hadEmployee) {
                $employeesCreated++;
            }
        }

        // 2. Scan Employees: link user_id if matched by email and position alignment
        if (Schema::hasColumn('employees', 'user_id')) {
            $unlinkedEmployees = Employee::whereNull('user_id')->get();
            foreach ($unlinkedEmployees as $employee) {
                if (! empty($employee->email)) {
                    $matchingUser = User::where('email', $employee->email)->first();
                    if ($matchingUser) {
                        $employee->user_id = $matchingUser->id;
                        if (empty($employee->position) && $matchingUser->roles()->exists()) {
                            $employee->position = $matchingUser->roles->first()->name;
                            $positionsUpdated++;
                        }
                        $employee->saveQuietly();
                    }
                }
            }
        }

        return [
            'users_synced' => $usersSynced,
            'employees_created' => $employeesCreated,
            'positions_updated' => $positionsUpdated,
        ];
    }
}
