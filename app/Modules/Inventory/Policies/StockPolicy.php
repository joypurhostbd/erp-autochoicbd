<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Policies;

use App\Modules\Identity\Models\User;

class StockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventory.view');
    }

    public function adjust(User $user): bool
    {
        return $user->hasPermission('inventory.adjust');
    }

    public function transfer(User $user): bool
    {
        return $user->hasPermission('inventory.transfer');
    }
}
