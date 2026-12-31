<?php

declare(strict_types=1);

namespace App\Modules\Hr\Policies;

use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('employees.manage') || $user->hasPermission('hr.view');
    }

    public function view(User $user, Employee $employee): bool
    {
        return $user->hasPermission('employees.manage') || $user->hasPermission('hr.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('employees.manage') || $user->hasPermission('hr.employees.create');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->hasPermission('employees.manage') || $user->hasPermission('hr.employees.edit');
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $user->hasPermission('employees.manage') || $user->hasPermission('hr.employees.delete');
    }
}
