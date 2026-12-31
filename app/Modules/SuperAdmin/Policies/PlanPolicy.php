<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Plan;
use Illuminate\Support\Facades\DB;

/**
 * Policy governing plan management operations.
 *
 * All methods require the acting user to be a super-admin.
 */
class PlanPolicy
{
    /**
     * View any plan listing.
     */
    public function viewAny(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * View a specific plan.
     */
    public function view(User $user, Plan $plan): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Create a new plan.
     */
    public function create(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Update a plan.
     */
    public function update(User $user, Plan $plan): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Delete a plan.
     */
    public function delete(User $user, Plan $plan): bool
    {
        return $this->isSuperAdmin($user);
    }

    /**
     * Assign modules to a plan.
     */
    public function assignModules(User $user, Plan $plan): bool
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
