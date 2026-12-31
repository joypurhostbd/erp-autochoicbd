<?php

declare(strict_types=1);

namespace App\Modules\Partner\Policies;

use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Models\PartnerUser;

class PartnerUserPolicy
{
    /**
     * Determine whether the staff user can view the staff directory.
     */
    public function viewAny(PartnerUser $user): bool
    {
        return $user->canManageUsers();
    }

    /**
     * Determine whether the staff user can view another staff member.
     */
    public function view(PartnerUser $user, PartnerUser $target): bool
    {
        return (int) $user->partner_id === (int) $target->partner_id;
    }

    /**
     * Determine whether the staff user can create new staff accounts.
     */
    public function create(PartnerUser $user): bool
    {
        return $user->canManageUsers();
    }

    /**
     * Determine whether the staff user can update a staff member.
     */
    public function update(PartnerUser $user, PartnerUser $target): bool
    {
        if ((int) $user->partner_id !== (int) $target->partner_id) {
            return false;
        }

        // Users can always update their own name/password
        if ((int) $user->id === (int) $target->id) {
            return true;
        }

        // Only owners can update other owners
        if ($target->isOwner() && ! $user->isOwner()) {
            return false;
        }

        return $user->canManageUsers();
    }

    /**
     * Determine whether the staff user can delete a staff member.
     */
    public function delete(PartnerUser $user, PartnerUser $target): bool
    {
        if ((int) $user->partner_id !== (int) $target->partner_id) {
            return false;
        }

        // Cannot delete self
        if ((int) $user->id === (int) $target->id) {
            return false;
        }

        // Cannot delete an organization owner
        if ($target->isOwner()) {
            return false;
        }

        // Only owners and admins can delete staff
        return $user->isOwner() || ($user->isAdmin() && $target->role !== PartnerUserRole::PARTNER_ADMIN);
    }
}
