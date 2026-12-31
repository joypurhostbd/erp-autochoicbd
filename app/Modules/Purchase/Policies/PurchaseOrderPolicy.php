<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Purchase\Models\PurchaseOrder;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('purchase-orders.view');
    }

    public function view(User $user, PurchaseOrder $po): bool
    {
        return $user->hasPermission('purchase-orders.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('purchase-orders.create');
    }

    public function update(User $user, PurchaseOrder $po): bool
    {
        if (in_array($po->status, ['completed', 'cancelled'])) {
            return false;
        }

        return $user->hasPermission('purchase-orders.edit');
    }

    public function receive(User $user, PurchaseOrder $po): bool
    {
        if (! $user->hasPermission('purchase-orders.receive')) {
            return false;
        }

        if (! in_array($po->status, [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true)) {
            return false;
        }

        return $this->belongsToTenant($po);
    }

    public function delete(User $user, PurchaseOrder $po): bool
    {
        return $user->hasPermission('purchase-orders.delete');
    }

    public function return(User $user, PurchaseOrder $po): bool
    {
        if (in_array($po->status, ['draft', 'pending', 'approved', 'cancelled'])) {
            return false;
        }

        return $user->hasPermission('purchase-orders.edit');
    }

    /**
     * Verify the purchase order belongs to the active tenant (defense-in-depth on
     * top of separate tenant databases + HasTenantScope global scope).
     */
    protected function belongsToTenant(PurchaseOrder $po): bool
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        if ($tenantId === null) {
            return true;
        }

        return (string) $po->tenant_id === (string) $tenantId;
    }
}
