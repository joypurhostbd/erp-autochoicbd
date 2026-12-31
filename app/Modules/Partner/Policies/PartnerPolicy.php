<?php

declare(strict_types=1);

namespace App\Modules\Partner\Policies;

use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerUser;

class PartnerPolicy
{
    /**
     * Determine whether the staff user can view the partner profile and metrics.
     */
    public function view(PartnerUser $user, Partner $partner): bool
    {
        return (int) $user->partner_id === (int) $partner->id;
    }

    /**
     * Determine whether the staff user can update partner settings and white-label branding.
     */
    public function update(PartnerUser $user, Partner $partner): bool
    {
        return (int) $user->partner_id === (int) $partner->id && $user->isAdmin();
    }

    /**
     * Determine whether the staff user can manage billing, credit limits, and deposits.
     */
    public function manageBilling(PartnerUser $user, Partner $partner): bool
    {
        return (int) $user->partner_id === (int) $partner->id && $user->canManageBilling();
    }

    /**
     * Determine whether the staff user can provision new customer ERP instances.
     */
    public function provisionTenants(PartnerUser $user, Partner $partner): bool
    {
        return (int) $user->partner_id === (int) $partner->id
            && $user->canProvisionTenants()
            && $partner->canProvision();
    }
}
