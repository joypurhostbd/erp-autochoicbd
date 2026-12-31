<?php

declare(strict_types=1);

namespace App\Modules\Partner\Services;

use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerUser;
use Illuminate\Support\Facades\Auth;

/**
 * Singleton service holding the active Partner organization context
 * and current Partner Staff user for the executing request lifecycle.
 */
class PartnerContext
{
    protected ?Partner $partner = null;

    protected ?PartnerUser $staffUser = null;

    /**
     * Explicitly set the active Partner context.
     */
    public function setPartner(?Partner $partner): void
    {
        $this->partner = $partner;
    }

    /**
     * Retrieve the active Partner, resolving from authenticated partner guard user if unset.
     */
    public function getPartner(): ?Partner
    {
        if ($this->partner === null) {
            $user = $this->getStaffUser();
            if ($user && $user->partner) {
                $this->partner = $user->partner;
            }
        }

        return $this->partner;
    }

    /**
     * Get the active Partner ID (or null if outside partner context).
     */
    public function partnerId(): ?int
    {
        $partner = $this->getPartner();

        return $partner ? (int) $partner->id : null;
    }

    /**
     * Alias for partnerId().
     */
    public function getPartnerId(): ?int
    {
        return $this->partnerId();
    }

    /**
     * Explicitly set the active Partner Staff user.
     */
    public function setStaffUser(?PartnerUser $user): void
    {
        $this->staffUser = $user;
        if ($user && $user->partner) {
            $this->partner = $user->partner;
        }
    }

    /**
     * Retrieve the active Partner Staff user.
     */
    public function getStaffUser(): ?PartnerUser
    {
        if ($this->staffUser === null) {
            $authUser = Auth::guard('partner')->user();
            if ($authUser instanceof PartnerUser) {
                $this->staffUser = $authUser;
            }
        }

        return $this->staffUser;
    }

    /**
     * Check whether an active partner context is currently established.
     */
    public function hasPartner(): bool
    {
        return $this->getPartner() !== null;
    }

    /**
     * Reset the active context (e.g. between tests or queue jobs).
     */
    public function clear(): void
    {
        $this->partner = null;
        $this->staffUser = null;
    }
}
