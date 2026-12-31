<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Policies;

use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Identity\Models\User;

class LedgerAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('accounting.view');
    }

    public function view(User $user, ?LedgerAccount $ledgerAccount = null): bool
    {
        return $user->hasPermission('accounting.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('accounting.create');
    }

    public function update(User $user, LedgerAccount $ledgerAccount): bool
    {
        return $user->hasPermission('accounting.update');
    }

    public function delete(User $user, LedgerAccount $ledgerAccount): bool
    {
        return $user->hasPermission('accounting.delete');
    }
}
