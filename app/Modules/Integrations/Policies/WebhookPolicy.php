<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Models\Webhook;

class WebhookPolicy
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
               $user->hasPermission('integrations.webhooks');
    }

    public function view(User $user, Webhook $webhook): bool
    {
        if ($webhook->tenant_id !== tenant('id')) {
            return false;
        }

        return $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.webhooks');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.webhooks');
    }

    public function update(User $user, Webhook $webhook): bool
    {
        if ($webhook->tenant_id !== tenant('id')) {
            return false;
        }

        return $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.webhooks');
    }

    public function delete(User $user, Webhook $webhook): bool
    {
        if ($webhook->tenant_id !== tenant('id')) {
            return false;
        }

        return $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.webhooks');
    }

    public function rotateSecret(User $user, Webhook $webhook): bool
    {
        if ($webhook->tenant_id !== tenant('id')) {
            return false;
        }

        return $user->hasPermission('integrations.manage') ||
               $user->hasPermission('integrations.webhooks');
    }
}
