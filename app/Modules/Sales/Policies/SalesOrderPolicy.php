<?php

declare(strict_types=1);

namespace App\Modules\Sales\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\SalesOrder;

class SalesOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['sales.view', 'sales-orders.view', 'pos.access']);
    }

    public function view(User $user, SalesOrder $order): bool
    {
        if ($user->canViewAllSalesOrders()) {
            return true;
        }

        if ($user->canViewOwnSalesOrdersOnly()) {
            return (int) $order->created_by === (int) $user->id;
        }

        return $user->hasAnyPermission(['sales.view', 'sales-orders.view', 'pos.access']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyPermission(['sales.create', 'sales-orders.create', 'pos.access']);
    }

    public function update(User $user, SalesOrder $order): bool
    {
        if ($order->status === SalesOrder::STATUS_CANCELLED) {
            return false;
        }

        if ($user->requiresManagerApprovalFor('sales-orders.edit')) {
            return request()->filled('_verified_pin') || request()->filled('manager_pin');
        }

        if ($user->canEditAllSalesOrders()) {
            return true;
        }

        if ($user->canEditOwnSalesOrdersOnly()) {
            return (int) $order->created_by === (int) $user->id;
        }

        return $user->hasPermission('sales.edit');
    }

    public function cancel(User $user, SalesOrder $order): bool
    {
        if ($order->status === SalesOrder::STATUS_CANCELLED) {
            return false;
        }

        if ($user->requiresManagerApprovalFor('sales-orders.delete') || $user->requiresManagerApprovalFor('sales-orders.edit')) {
            return request()->filled('_verified_pin') || request()->filled('manager_pin');
        }

        if ($user->canDeleteAllSalesOrders() || $user->canEditAllSalesOrders()) {
            return true;
        }

        if ($user->canDeleteOwnSalesOrdersOnly() || $user->canEditOwnSalesOrdersOnly()) {
            return (int) $order->created_by === (int) $user->id;
        }

        return $user->hasAnyPermission(['sales.edit', 'sales.delete']);
    }

    public function delete(User $user, SalesOrder $order): bool
    {
        if ($user->requiresManagerApprovalFor('sales-orders.delete')) {
            return request()->filled('_verified_pin') || request()->filled('manager_pin');
        }

        if ($user->canDeleteAllSalesOrders()) {
            return true;
        }

        if ($user->canDeleteOwnSalesOrdersOnly()) {
            return (int) $order->created_by === (int) $user->id;
        }

        return $user->hasPermission('sales.delete');
    }
}
