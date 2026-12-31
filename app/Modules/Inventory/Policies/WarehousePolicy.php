<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['inventory.view', 'warehouses.view']);
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $user->hasAnyPermission(['inventory.view', 'warehouses.view']);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('warehouses.create');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $user->hasPermission('warehouses.edit');
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $user->hasPermission('warehouses.delete');
    }
}
