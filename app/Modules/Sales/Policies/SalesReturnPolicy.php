<?php

declare(strict_types=1);

namespace App\Modules\Sales\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\SalesReturn;

class SalesReturnPolicy
{
    public const PERM_VIEW = 'returns.view';

    public const PERM_CREATE = 'returns.create';

    public const PERM_APPROVE = 'returns.approve';

    public const PERM_RECEIVE = 'returns.receive';

    public const PERM_INSPECT = 'returns.inspect';

    public const PERM_REFUND = 'returns.refund';

    public const PERM_OVERRIDE = 'returns.override';

    public const PERM_CANCEL = 'returns.cancel';

    public const PERM_DELETE = 'sales.delete';

    private function checkTenantOwnership(?User $user, ?SalesReturn $return): bool
    {
        if ($return && $return->tenant_id) {
            $activeTenantId = tenant('id');
            if ($activeTenantId && $return->tenant_id !== $activeTenantId) {
                return false;
            }
            if ($user && $user->tenant_id && $user->tenant_id !== $return->tenant_id) {
                return false;
            }
        }

        return true;
    }

    public function viewAny(User $user): bool
    {
        return $user->is_super_admin || $user->hasAnyPermission([self::PERM_VIEW, 'sales.view', 'pos.access']);
    }

    public function view(User $user, SalesReturn $return): bool
    {
        if (! $this->checkTenantOwnership($user, $return)) {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyPermission([self::PERM_VIEW, 'sales.view', 'pos.access']);
    }

    public function create(User $user, mixed $order = null): bool
    {
        return $user->is_super_admin || $user->hasAnyPermission([self::PERM_CREATE, 'sales.create', 'sales-orders.create', 'pos.access']);
    }

    public function approve(User $user, SalesReturn $return): bool
    {
        if (! $this->checkTenantOwnership($user, $return)) {
            return false;
        }
        if ($return->status !== SalesReturn::STATUS_PENDING_APPROVAL && $return->status !== 'pending') {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyPermission([self::PERM_APPROVE, 'sales.edit', 'sales-orders.edit']);
    }

    public function receive(User $user, SalesReturn $return): bool
    {
        if (! $this->checkTenantOwnership($user, $return)) {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyPermission([self::PERM_RECEIVE, 'sales.edit', 'sales-orders.edit']);
    }

    public function inspect(User $user, SalesReturn $return): bool
    {
        if (! $this->checkTenantOwnership($user, $return)) {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyPermission([self::PERM_INSPECT, 'sales.edit', 'sales-orders.edit']);
    }

    public function refund(User $user, SalesReturn $return): bool
    {
        if (! $this->checkTenantOwnership($user, $return)) {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyPermission([self::PERM_REFUND, 'sales.edit', 'sales-orders.refund', 'sales-orders.edit']);
    }

    public function cancel(User $user, SalesReturn $return): bool
    {
        if (! $this->checkTenantOwnership($user, $return)) {
            return false;
        }
        if (in_array($return->status, [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REFUNDED], true)) {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyPermission([self::PERM_CANCEL, self::PERM_OVERRIDE, 'sales.delete', 'sales.edit']);
    }

    public function reverseRefund(User $user, SalesReturn $return): bool
    {
        if (! $this->checkTenantOwnership($user, $return)) {
            return false;
        }

        return $user->is_super_admin || $user->hasAnyPermission([self::PERM_REFUND, self::PERM_OVERRIDE, 'sales.edit']);
    }
}
