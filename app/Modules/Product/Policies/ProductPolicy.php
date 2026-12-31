<?php

declare(strict_types=1);

namespace App\Modules\Product\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Product\Models\Product;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('products.view');
    }

    public function view(User $user, ?Product $product = null): bool
    {
        return $user->hasPermission('products.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('products.create');
    }

    public function update(User $user, ?Product $product = null): bool
    {
        return $user->hasPermission('products.edit');
    }

    public function delete(User $user, ?Product $product = null): bool
    {
        return $user->hasPermission('products.delete');
    }

    public function archive(User $user, ?Product $product = null): bool
    {
        return $user->hasPermission('products.edit');
    }
}
