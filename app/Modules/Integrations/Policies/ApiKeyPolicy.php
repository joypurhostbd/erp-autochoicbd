<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Policies;

use App\Modules\Identity\Models\ApiKey;
use App\Modules\Identity\Models\User;

class ApiKeyPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin() || $user->hasRole('Super Admin') || $user->hasRole('super_admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.apikeys');
    }

    public function view(User $user, ApiKey $apiKey): bool
    {
        if ($apiKey->tenant_id !== tenant('id')) {
            return false;
        }

        return $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.apikeys');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.apikeys');
    }

    public function delete(User $user, ApiKey $apiKey): bool
    {
        if ($apiKey->tenant_id !== tenant('id')) {
            return false;
        }

        return $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.apikeys');
    }

    public function revoke(User $user, ApiKey $apiKey): bool
    {
        return $this->delete($user, $apiKey);
    }
}
