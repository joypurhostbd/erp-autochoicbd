<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Module;
use Illuminate\Support\Facades\DB;

/**
 * Policy governing module management operations.
 *
 * All actions require the user to be a Super Admin.
 */
class ModulePolicy
{
    /**
     * Determine whether the user can view any modules list.
     */
    public function viewAny(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Determine whether the user can view a specific module.
     */
    public function view(User $user, Module $module): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Determine whether the user can create a module.
     */
    public function create(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Determine whether the user can update a module.
     */
    public function update(User $user, Module $module): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Determine whether the user can delete a module.
     */
    public function delete(User $user, Module $module): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Determine whether the user can trigger module reseeding.
     */
    public function seed(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Check if the user is a super-admin on the central connection.
     */
    private function isSuperAdmin(User $user): bool
    {
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        if (isset($user->is_super_admin) && (bool) $user->is_super_admin) {
            return true;
        }

        return (bool) DB::connection('central')
            ->table('users')
            ->where('id', $user->id)
            ->where('is_super_admin', true)
            ->exists();
    }
}
