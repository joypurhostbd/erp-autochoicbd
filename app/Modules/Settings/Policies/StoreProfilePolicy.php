<?php

declare(strict_types=1);

namespace App\Modules\Settings\Policies;

use App\Modules\Identity\Models\User;

class StoreProfilePolicy
{
    /**
     * View store profile settings.
     */
    public function view(User $user): bool
    {
        return $user->hasPermission('settings.view')
            || $user->hasPermission('settings.manage');
    }

    /**
     * Update store profile settings.
     */
    public function update(User $user): bool
    {
        return $user->hasPermission('settings.manage');
    }
}
