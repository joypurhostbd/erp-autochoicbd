<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Policies;

use App\Modules\Accounting\Models\Expense;
use App\Modules\Identity\Models\User;

class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('accounting.view');
    }

    public function view(User $user, Expense $expense): bool
    {
        return $user->hasPermission('accounting.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('accounting.expenses.create');
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->hasPermission('accounting.expenses.edit');
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->hasPermission('accounting.expenses.delete');
    }
}
