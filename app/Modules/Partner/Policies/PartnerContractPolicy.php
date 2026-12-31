<?php

declare(strict_types=1);

namespace App\Modules\Partner\Policies;

use App\Modules\Partner\Models\PartnerContract;
use App\Modules\Partner\Models\PartnerUser;

class PartnerContractPolicy
{
    public function view(PartnerUser $user, PartnerContract $contract): bool
    {
        return (int) $user->partner_id === (int) $contract->partner_id;
    }

    public function acceptTerms(PartnerUser $user, PartnerContract $contract): bool
    {
        return (int) $user->partner_id === (int) $contract->partner_id && $user->isOwner();
    }
}
