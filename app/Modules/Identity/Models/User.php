<?php

namespace App\Modules\Identity\Models;

use App\Modules\Hr\Models\Employee;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Modules\Identity\Services\UserEmployeeSyncService;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasFactory, HasTenantScope, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'is_super_admin',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_recovery_codes' => 'array',
        ];
    }

    /**
     * Determine if two-factor authentication has been enabled.
     */
    public function hasEnabledTwoFactorAuthentication(): bool
    {
        return ! is_null($this->two_factor_confirmed_at);
    }

    /**
     * Check if user is super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin === true;
    }

    /**
     * Get the roles that belong to the user.
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    /**
     * Get the employee (staff) profile linked to this user.
     */
    public function employee()
    {
        if (Schema::hasColumn('employees', 'user_id')) {
            return $this->hasOne(Employee::class, 'user_id');
        }

        return $this->hasOne(Employee::class, 'email', 'email');
    }

    /**
     * Get the resolved employee linked either by user_id or email.
     */
    public function getLinkedEmployeeAttribute(): ?Employee
    {
        return $this->employee ?: Employee::where('email', $this->email)->first();
    }

    /**
     * Get the primary role name for display and sync.
     */
    public function getPrimaryRoleNameAttribute(): string
    {
        return $this->roles->first()?->name ?? 'Staff';
    }

    /**
     * In-memory cache of user role slugs for the current request.
     *
     * @var array<string>|null
     */
    protected ?array $cachedRoleSlugs = null;

    /**
     * In-memory cache of user permission slugs for the current request.
     *
     * @var array<string>|null
     */
    protected ?array $cachedPermissionSlugs = null;

    /**
     * Check if the roles table exists in the database schema.
     */
    public static function rolesTableExists(): bool
    {
        try {
            return Schema::hasTable('roles');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Clear roles table existence cache (kept for backward compatibility).
     */
    public static function clearRolesTableCache(): void
    {
        // No-op
    }

    /**
     * Get all role slugs assigned to the user (memoized per-request).
     *
     * @return array<string>
     */
    public function getCachedRoleSlugs(): array
    {
        if ($this->cachedRoleSlugs !== null) {
            return $this->cachedRoleSlugs;
        }

        try {
            return $this->cachedRoleSlugs = $this->roles()->pluck('slug')->all();
        } catch (\Throwable) {
            return $this->cachedRoleSlugs = [];
        }
    }

    /**
     * Get all permission slugs granted to the user (memoized per-request).
     *
     * @return array<string>
     */
    public function getCachedPermissionSlugs(): array
    {
        if ($this->cachedPermissionSlugs !== null) {
            return $this->cachedPermissionSlugs;
        }

        try {
            return $this->cachedPermissionSlugs = $this->roles()
                ->with('permissions')
                ->get()
                ->flatMap(fn ($role) => $role->permissions->pluck('slug'))
                ->unique()
                ->values()
                ->all();
        } catch (\Throwable) {
            return $this->cachedPermissionSlugs = [];
        }
    }

    /**
     * Clear user permission and role slug cache.
     */
    public function clearPermissionCache(): void
    {
        $this->cachedRoleSlugs = null;
        $this->cachedPermissionSlugs = null;
    }

    /**
     * Check if user has a specific role.
     */
    public function hasRole(string $roleSlug): bool
    {
        return in_array($roleSlug, $this->getCachedRoleSlugs(), true);
    }

    /**
     * Check if user has any of the given roles.
     */
    public function hasAnyRole(array $roleSlugs): bool
    {
        return ! empty(array_intersect($roleSlugs, $this->getCachedRoleSlugs()));
    }

    /**
     * Permission aliases mapping between module short keys and granular resource keys.
     *
     * @var array<string, string>
     */
    protected static array $permissionAliases = [
        'purchase.view' => 'purchase-orders.view',
        'purchase.create' => 'purchase-orders.create',
        'purchase.edit' => 'purchase-orders.edit',
        'purchase.delete' => 'purchase-orders.delete',
        'purchase.approve' => 'purchase-orders.approve',
        'purchase.receive' => 'purchase-orders.receive',
        'purchase.cancel' => 'purchase-orders.cancel',

        'purchase-orders.view' => 'purchase.view',
        'purchase-orders.create' => 'purchase.create',
        'purchase-orders.edit' => 'purchase.edit',
        'purchase-orders.delete' => 'purchase.delete',
        'purchase-orders.approve' => 'purchase.approve',
        'purchase-orders.receive' => 'purchase.receive',
        'purchase-orders.cancel' => 'purchase.cancel',

        'sales.view' => 'sales-orders.view',
        'sales.create' => 'sales-orders.create',
        'sales.edit' => 'sales-orders.edit',
        'sales.delete' => 'sales-orders.delete',

        'sales-orders.view' => 'sales.view',
        'sales-orders.create' => 'sales.create',
        'sales-orders.edit' => 'sales.edit',
        'sales-orders.delete' => 'sales.delete',

        'coupons.validate' => 'pos.discounts',
    ];

    /**
     * Permission hierarchies mapping base keys to granular and approval variants.
     *
     * @var array<string, array<string>>
     */
    protected static array $permissionHierarchies = [
        'customers.view' => ['customers.view.all', 'customers.view.own'],
        'customers.edit' => ['customers.edit.all', 'customers.edit.own'],
        'customers.delete' => ['customers.delete.all', 'customers.delete.own'],
        'sales-orders.view' => ['sales.view', 'sales-orders.view.all', 'sales-orders.view.own'],
        'sales-orders.edit' => ['sales.edit', 'sales-orders.edit.all', 'sales-orders.edit.own', 'sales-orders.edit.require-manager'],
        'sales-orders.delete' => ['sales.delete', 'sales-orders.delete.all', 'sales-orders.delete.own', 'sales-orders.delete.require-manager'],
        'sales.view' => ['sales-orders.view', 'sales-orders.view.all', 'sales-orders.view.own'],
        'sales.create' => ['sales-orders.create'],
        'sales.edit' => ['sales-orders.edit', 'sales-orders.edit.all', 'sales-orders.edit.own', 'sales-orders.edit.require-manager'],
        'sales.delete' => ['sales-orders.delete', 'sales-orders.delete.all', 'sales-orders.delete.own', 'sales-orders.delete.require-manager'],
        'purchase.view' => ['purchase-orders.view'],
        'purchase.create' => ['purchase-orders.create'],
        'purchase.edit' => ['purchase-orders.edit'],
        'purchase.delete' => ['purchase-orders.delete'],
        'purchase.approve' => ['purchase-orders.approve'],
        'purchase.receive' => ['purchase-orders.receive'],
        'purchase.cancel' => ['purchase-orders.cancel'],
        'purchase-orders.view' => ['purchase.view'],
        'purchase-orders.create' => ['purchase.create'],
        'purchase-orders.edit' => ['purchase.edit'],
        'purchase-orders.delete' => ['purchase.delete'],
        'purchase-orders.approve' => ['purchase.approve'],
        'purchase-orders.receive' => ['purchase.receive'],
        'purchase-orders.cancel' => ['purchase.cancel'],
        'coupons.validate' => ['pos.discounts'],
    ];

    /**
     * Resolve all corresponding slugs including aliases and granular variants.
     *
     * @return array<string>
     */
    public static function resolvePermissionSlugs(string $slug): array
    {
        $slugs = [$slug];

        if (isset(static::$permissionAliases[$slug])) {
            $slugs[] = static::$permissionAliases[$slug];
        }

        if (isset(static::$permissionHierarchies[$slug])) {
            $slugs = array_merge($slugs, static::$permissionHierarchies[$slug]);
        }

        return array_values(array_unique($slugs));
    }

    /**
     * Check if user has a specific permission.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        // Super admin has all permissions
        if ($this->isSuperAdmin()) {
            return true;
        }

        $slugsToCheck = static::resolvePermissionSlugs($permissionSlug);

        return ! empty(array_intersect($slugsToCheck, $this->getCachedPermissionSlugs()));
    }

    /**
     * Check if user has any of the given permissions.
     */
    public function hasAnyPermission(array $permissionSlugs): bool
    {
        // Super admin has all permissions
        if ($this->isSuperAdmin()) {
            return true;
        }

        $allSlugs = [];
        foreach ($permissionSlugs as $slug) {
            $allSlugs = array_merge($allSlugs, static::resolvePermissionSlugs($slug));
        }

        return ! empty(array_intersect(array_unique($allSlugs), $this->getCachedPermissionSlugs()));
    }

    /**
     * Check if user is authorized to view sensitive sales profit margins.
     */
    public function canViewSalesProfitMargin(): bool
    {
        return $this->isSuperAdmin() || $this->hasAnyRole(Role::MANAGEMENT_SLUGS);
    }

    /**
     * Scope & Manager Approval Helper Methods
     */
    public function canViewAllCustomers(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('customers.view.all')) {
            return true;
        }

        return $this->hasPermission('customers.view') && ! $this->hasPermission('customers.view.own');
    }

    public function canViewOwnCustomersOnly(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('customers.view.all')) {
            return false;
        }

        return $this->hasPermission('customers.view.own');
    }

    public function canEditAllCustomers(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('customers.edit.all')) {
            return true;
        }

        return $this->hasPermission('customers.edit') && ! $this->hasPermission('customers.edit.own');
    }

    public function canEditOwnCustomersOnly(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('customers.edit.all')) {
            return false;
        }

        return $this->hasPermission('customers.edit.own');
    }

    public function canDeleteAllCustomers(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('customers.delete.all')) {
            return true;
        }

        return $this->hasPermission('customers.delete') && ! $this->hasPermission('customers.delete.own');
    }

    public function canDeleteOwnCustomersOnly(): bool
    {
        if ($this->canDeleteAllCustomers()) {
            return false;
        }

        return $this->hasPermission('customers.delete.own');
    }

    public function canViewAllSalesOrders(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('sales-orders.view.all')) {
            return true;
        }

        return $this->hasPermission('sales-orders.view') && ! $this->hasPermission('sales-orders.view.own');
    }

    public function canViewOwnSalesOrdersOnly(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('sales-orders.view.all')) {
            return false;
        }

        return $this->hasPermission('sales-orders.view.own');
    }

    public function canEditAllSalesOrders(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('sales-orders.edit.all')) {
            return true;
        }

        return $this->hasPermission('sales-orders.edit') && ! $this->hasPermission('sales-orders.edit.own');
    }

    public function canEditOwnSalesOrdersOnly(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('sales-orders.edit.all')) {
            return false;
        }

        return $this->hasPermission('sales-orders.edit.own');
    }

    public function canDeleteAllSalesOrders(): bool
    {
        if ($this->isSuperAdmin() || $this->hasPermission('sales-orders.delete.all')) {
            return true;
        }

        return $this->hasPermission('sales-orders.delete') && ! $this->hasPermission('sales-orders.delete.own');
    }

    public function canDeleteOwnSalesOrdersOnly(): bool
    {
        if ($this->canDeleteAllSalesOrders()) {
            return false;
        }

        return $this->hasPermission('sales-orders.delete.own');
    }

    public function requiresManagerApprovalFor(string $action): bool
    {
        if ($this->isSuperAdmin() || $this->canAuthorizeOverrides()) {
            return false;
        }

        return match ($action) {
            'sales-orders.edit' => $this->hasPermission('sales-orders.edit.require-manager'),
            'sales-orders.delete' => $this->hasPermission('sales-orders.delete.require-manager'),
            'pos.discount' => $this->hasPermission('pos.discount.require-manager'),
            'pos.void' => $this->hasPermission('pos.void.require-manager'),
            default => false,
        };
    }

    public function canAuthorizeOverrides(): bool
    {
        return $this->isSuperAdmin() || $this->hasPermission('sales-orders.approve-overrides');
    }

    /**
     * Assign role to user.
     */
    public function assignRole(int $roleId): void
    {
        if (! $this->roles()->where('roles.id', $roleId)->exists()) {
            $this->roles()->attach($roleId);
        }

        if (! UserEmployeeSyncService::isSyncing()) {
            try {
                app(UserEmployeeSyncService::class)->syncUserToEmployee($this);
            } catch (\Throwable) {
                // Defensive
            }
        }
    }

    /**
     * Remove role from user.
     */
    public function removeRole(int $roleId): void
    {
        $this->roles()->detach($roleId);

        if (! UserEmployeeSyncService::isSyncing()) {
            try {
                app(UserEmployeeSyncService::class)->syncUserToEmployee($this);
            } catch (\Throwable) {
                // Defensive
            }
        }
    }

    /**
     * Sync user roles.
     */
    public function syncRoles(array $roleIds): void
    {
        $this->roles()->sync($roleIds);

        if (! UserEmployeeSyncService::isSyncing()) {
            try {
                app(UserEmployeeSyncService::class)->syncUserToEmployee($this);
            } catch (\Throwable) {
                // Defensive
            }
        }
    }

    /**
     * Get all tenants owned by this central user account.
     */
    public function tenants()
    {
        return $this->hasMany(Tenant::class, 'user_id');
    }

    /**
     * Get all user permissions.
     */
    public function getPermissions()
    {
        return Permission::whereHas('roles', function ($query) {
            $query->whereHas('users', function ($q) {
                $q->where('users.id', $this->id);
            });
        })->get();
    }
}
