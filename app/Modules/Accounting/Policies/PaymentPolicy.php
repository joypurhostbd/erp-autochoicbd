<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\Payment;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['sales.view', 'sales-orders.view', 'purchase.view', 'purchase-orders.view', 'banking.view']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyPermission(['sales.create', 'sales-orders.create', 'purchase.create', 'purchase-orders.create', 'pos.access']);
    }

    public function refund(User $user): bool
    {
        return $user->hasAnyPermission(['sales.edit', 'returns.approve']);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->hasPermission('sales.delete');
    }
}
