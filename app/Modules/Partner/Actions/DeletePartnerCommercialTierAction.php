<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\PartnerCommercialTier;
use App\Ship\Abstracts\Actions\Action;
use DomainException;

/**
 * Deletes a dynamic commercial tier if no active partners are assigned to it.
 */
class DeletePartnerCommercialTierAction extends Action
{
    public function run(PartnerCommercialTier $tier): bool
    {
        $assignedCount = $tier->partners()->count();

        if ($assignedCount > 0) {
            throw new DomainException(
                "Cannot delete commercial tier [{$tier->name}] because it is currently assigned to {$assignedCount} partner(s). Please reassign them first."
            );
        }

        return (bool) $tier->delete();
    }
}
