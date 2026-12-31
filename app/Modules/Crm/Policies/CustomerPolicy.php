<?php

declare(strict_types=1);

namespace App\Modules\Crm\Policies;

use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('customers.view');
    }

    public function view(User $user, Customer $customer): bool
    {
        if ($user->canViewAllCustomers()) {
            return true;
        }

        if ($user->canViewOwnCustomersOnly()) {
            return (int) $customer->assigned_user_id === (int) $user->id;
        }

        return $user->hasPermission('customers.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('customers.create');
    }

    public function update(User $user, Customer $customer): bool
    {
        if ($user->canEditAllCustomers()) {
            return true;
        }

        if ($user->canEditOwnCustomersOnly()) {
            return (int) $customer->assigned_user_id === (int) $user->id;
        }

        return $user->hasPermission('customers.edit');
    }

    public function delete(User $user, Customer $customer): bool
    {
        if ($user->canDeleteAllCustomers()) {
            return true;
        }

        if ($user->canDeleteOwnCustomersOnly()) {
            return (int) $customer->assigned_user_id === (int) $user->id;
        }

        return $user->hasPermission('customers.delete');
    }

    public function assignStaff(User $user, Customer $customer): bool
    {
        if ($user->canEditAllCustomers()) {
            return true;
        }

        return false;
    }
}
