<?php

declare(strict_types=1);

namespace App\Modules\Partner\Policies;

use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Models\PartnerUser;

class PartnerPackagePolicy
{
    public function view(PartnerUser $user, PartnerPackage $package): bool
    {
        return (int) $user->partner_id === (int) $package->partner_id;
    }

    public function create(PartnerUser $user): bool
    {
        return $user->canManagePackages();
    }

    public function update(PartnerUser $user, PartnerPackage $package): bool
    {
        return (int) $user->partner_id === (int) $package->partner_id && $user->canManagePackages();
    }

    public function delete(PartnerUser $user, PartnerPackage $package): bool
    {
        return (int) $user->partner_id === (int) $package->partner_id && $user->canManagePackages();
    }
}
