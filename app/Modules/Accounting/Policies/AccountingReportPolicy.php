<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Policies;

use App\Modules\Identity\Models\User;

class AccountingReportPolicy
{
    public function view(User $user): bool
    {
        $currentTenant = function_exists('tenant') ? tenant('id') : null;
        if ($currentTenant !== null && isset($user->tenant_id) && $user->tenant_id !== null && $user->tenant_id !== $currentTenant) {
            return false;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('accounting.reports.view')
            || $user->hasPermission('accounting.view')
            || $user->hasPermission('reports.view');
    }

    public function viewAny(User $user): bool
    {
        return $this->view($user);
    }
}
