<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Policies;

use App\Modules\Accounting\Models\Voucher;
use App\Modules\Identity\Models\User;

class VoucherPolicy
{
    public function viewAny(User $user): bool
    {
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('accounting.view');
    }

    public function view(User $user, Voucher $voucher): bool
    {
        $currentTenant = function_exists('tenant') ? tenant('id') : null;
        if ($currentTenant !== null && $voucher->tenant_id !== $currentTenant) {
            return false;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('accounting.view');
    }

    public function create(User $user): bool
    {
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('accounting.create') || $user->hasPermission('accounting.post');
    }

    public function post(User $user, Voucher $voucher): bool
    {
        $currentTenant = function_exists('tenant') ? tenant('id') : null;
        if ($currentTenant !== null && $voucher->tenant_id !== $currentTenant) {
            return false;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('accounting.post');
    }

    public function reverse(User $user, Voucher $voucher): bool
    {
        $currentTenant = function_exists('tenant') ? tenant('id') : null;
        if ($currentTenant !== null && $voucher->tenant_id !== $currentTenant) {
            return false;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('accounting.post');
    }

    public function cancel(User $user, Voucher $voucher): bool
    {
        return $this->reverse($user, $voucher);
    }

    public function delete(User $user, Voucher $voucher): bool
    {
        $currentTenant = function_exists('tenant') ? tenant('id') : null;
        if ($currentTenant !== null && $voucher->tenant_id !== $currentTenant) {
            return false;
        }

        if ($voucher->status !== 'draft') {
            return false;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('accounting.post');
    }
}
