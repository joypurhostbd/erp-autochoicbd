<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Subscription;
use Illuminate\Support\Facades\DB;

/**
 * Policy governing subscription management operations.
 */
class SubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function renew(User $user, Subscription $subscription): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function cancel(User $user, Subscription $subscription): bool
    {
        return $this->isSuperAdmin($user);
    }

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
