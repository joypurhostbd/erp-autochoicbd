<?php

declare(strict_types=1);

namespace App\Modules\Banking\Policies;

use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\User;

class BankPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('banking.view');
    }

    public function view(User $user, Bank $bank): bool
    {
        return $user->hasPermission('banking.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('banking.create');
    }

    public function update(User $user, Bank $bank): bool
    {
        return $user->hasPermission('banking.edit');
    }

    public function transfer(User $user): bool
    {
        return $user->hasPermission('banking.transfer');
    }

    public function delete(User $user, Bank $bank): bool
    {
        return $user->hasPermission('banking.delete');
    }
}
