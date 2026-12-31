<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use App\Modules\Partner\Enums\PartnerUserRole;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Staff member identity for a Partner organization.
 *
 * Stored in central DB to isolate Partner Portal authentication
 * from both SuperAdmin staff and end-customer ERP tenant users.
 */
class PartnerUser extends Model implements AuthenticatableContract
{
    use Authenticatable, SoftDeletes;

    protected $connection = 'central';

    protected $table = 'partner_users';

    protected $fillable = [
        'partner_id',
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'two_factor_secret',
        'two_factor_confirmed_at',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected $casts = [
        'role' => PartnerUserRole::class,
        'is_active' => 'boolean',
        'two_factor_confirmed_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /* ── Relationships ──────────────────────────────────── */

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /* ── Role & Permission Helpers ──────────────────────── */

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isOwner(): bool
    {
        return $this->role === PartnerUserRole::PARTNER_OWNER;
    }

    public function canSupport(): bool
    {
        return $this->role instanceof PartnerUserRole ? $this->role->canSupport() : false;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [
            PartnerUserRole::PARTNER_OWNER,
            PartnerUserRole::PARTNER_ADMIN,
        ], true);
    }

    public function canManageBilling(): bool
    {
        return $this->role->canManageBilling();
    }

    public function canManagePackages(): bool
    {
        return $this->role->canManagePackages();
    }

    public function canProvisionTenants(): bool
    {
        return $this->role->canProvisionTenants();
    }

    public function canManageUsers(): bool
    {
        return $this->role->canManageUsers();
    }

    /* ── Scopes ─────────────────────────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
