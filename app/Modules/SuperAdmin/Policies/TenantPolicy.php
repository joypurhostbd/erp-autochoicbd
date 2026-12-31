<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Policy governing tenant management operations.
 *
 * Supports both Platform SuperAdmins (central users) and Reseller Staff (partner users).
 * Enforces cross-reseller isolation and defense-in-depth authorization.
 */
class TenantPolicy
{
    /**
     * View any tenant listing.
     */
    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof PartnerUser) {
            return $user->isActive() && $user->partner->isActive();
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * View a specific tenant.
     */
    public function view(Authenticatable $user, Tenant $tenant): bool
    {
        if ($user instanceof PartnerUser) {
            return $user->isActive()
                && $user->partner->isActive()
                && (int) $tenant->partner_id === (int) $user->partner_id;
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * Create a new tenant.
     */
    public function create(Authenticatable $user): bool
    {
        if ($user instanceof PartnerUser) {
            return $user->isActive()
                && $user->canProvisionTenants()
                && $user->partner->canProvision();
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * Update a tenant (plan, limits, contact info, etc.).
     */
    public function update(Authenticatable $user, ?Tenant $tenant = null): bool
    {
        if ($user instanceof PartnerUser) {
            return $user->isActive()
                && $user->isAdmin()
                && ($tenant === null || (int) $tenant->partner_id === (int) $user->partner_id);
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * Delete / archive a tenant.
     * Note: Partner staff can never permanently delete a tenant database.
     */
    public function delete(Authenticatable $user, Tenant $tenant): bool
    {
        if ($user instanceof PartnerUser) {
            return false;
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * Suspend a tenant.
     */
    public function suspend(Authenticatable $user, Tenant $tenant): bool
    {
        if ($user instanceof PartnerUser) {
            return $user->isActive()
                && $user->isAdmin()
                && (int) $tenant->partner_id === (int) $user->partner_id;
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * Activate / reactivate a suspended tenant.
     */
    public function activate(Authenticatable $user, Tenant $tenant): bool
    {
        if ($user instanceof PartnerUser) {
            return $user->isActive()
                && $user->isAdmin()
                && (int) $tenant->partner_id === (int) $user->partner_id;
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * Impersonate a tenant (access tenant context).
     */
    public function impersonate(Authenticatable $user, Tenant $tenant): bool
    {
        if ($user instanceof PartnerUser) {
            return $user->isActive()
                && $user->canSupport()
                && (int) $tenant->partner_id === (int) $user->partner_id;
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * Download tenant backup.
     */
    public function downloadBackup(Authenticatable $user, Tenant $tenant): bool
    {
        if ($user instanceof PartnerUser) {
            return $user->isActive()
                && $user->isAdmin()
                && (int) $tenant->partner_id === (int) $user->partner_id;
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * Restore tenant backup.
     * Note: Database restoration is strictly reserved for Platform SuperAdmins.
     */
    public function restoreBackup(Authenticatable $user, Tenant $tenant): bool
    {
        if ($user instanceof PartnerUser) {
            return false;
        }

        return $user instanceof User && $this->isSuperAdmin($user);
    }

    /**
     * Check if the user is a super-admin on the central connection.
     */
    private function isSuperAdmin(User $user): bool
    {
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        if (isset($user->is_super_admin) && (bool) $user->is_super_admin) {
            return true;
        }

        // Fallback: check central database directly
        return (bool) DB::connection('central')
            ->table('users')
            ->where('id', $user->id)
            ->where('is_super_admin', true)
            ->exists();
    }
}
