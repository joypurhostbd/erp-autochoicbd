<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\PartnerUser;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Validation\ValidationException;

class DeletePartnerStaffAction extends Action
{
    public function run(PartnerUser $targetUser): bool
    {
        return $this->transaction(function () use ($targetUser) {
            if ($targetUser->isOwner()) {
                throw ValidationException::withMessages([
                    'user' => 'Cannot delete an organization owner.',
                ]);
            }

            return (bool) $targetUser->delete();
        });
    }
}
