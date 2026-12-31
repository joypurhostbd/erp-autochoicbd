<?php

namespace App\Modules\SuperAdmin\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Settings\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    /**
     * Real columns that exist on the central tenants table.
     * Anything not listed here is stored in the virtual data column.
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'user_id',
            'partner_id',
            'partner_package_id',
            'admin_name',
            'admin_email',
            'plan',
            'is_active',
            'is_suspended',
            'suspension_reason',
            'trial_ends_at',
            'subscription_ends_at',
            'resource_limits',
            'usage_stats',
            'contact_email',
            'contact_phone',
            'notes',
            'storage_driver',
            'storage_destination_id',
            'storage_config',
            'storage_migrated_at',
            'storage_bytes_used',
            'use_dedicated_server',
            'server_deployment_mode',
            'ssh_host',
            'ssh_port',
            'ssh_username',
            'ssh_auth_type',
            'ssh_credential',
            'remote_app_path',
            'central_api_token',
            'git_repository_url',
            'git_deploy_key_public',
            'git_deploy_key_private',
            'git_last_sync_at',
            'git_last_deployed_commit',
            'git_branch',
            'git_base_ref',
            'auto_configure_vhost',
            'server_status',
            'server_provisioned_at',
            'server_last_heartbeat_at',
            'server_error_log',
            'created_at',
            'updated_at',
            'data',
        ];
    }

    protected $guarded = [];

    protected $fillable = [
        'id',
        'user_id',
        'partner_id',
        'partner_package_id',
        'plan',
        'is_active',
        'is_suspended',
        'suspension_reason',
        'trial_ends_at',
        'subscription_ends_at',
        'resource_limits',
        'usage_stats',
        'contact_email',
        'contact_phone',
        'notes',
        'storage_driver',
        'storage_destination_id',
        'storage_config',
        'storage_migrated_at',
        'storage_bytes_used',
        'data',
        'admin_name',
        'admin_email',
        'admin_password',
        'use_custom_db',
        'tenancy_db_name',
        'tenancy_db_host',
        'tenancy_db_port',
        'tenancy_db_username',
        'tenancy_db_password',
        'tenancy_db_connection',
        'use_dedicated_server',
        'server_deployment_mode',
        'ssh_host',
        'ssh_port',
        'ssh_username',
        'ssh_auth_type',
        'ssh_credential',
        'remote_app_path',
        'central_api_token',
        'git_repository_url',
        'git_deploy_key_public',
        'git_deploy_key_private',
        'git_last_sync_at',
        'git_last_deployed_commit',
        'git_branch',
        'git_base_ref',
        'auto_configure_vhost',
        'server_status',
        'server_provisioned_at',
        'server_last_heartbeat_at',
        'server_error_log',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_suspended' => 'boolean',
        'use_dedicated_server' => 'boolean',
        'auto_configure_vhost' => 'boolean',
        'ssh_port' => 'integer',
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'storage_migrated_at' => 'datetime',
        'server_provisioned_at' => 'datetime',
        'server_last_heartbeat_at' => 'datetime',
        'git_last_sync_at' => 'datetime',
        'storage_bytes_used' => 'integer',
        'storage_destination_id' => 'integer',
        'storage_config' => 'array',
        'resource_limits' => 'array',
        'usage_stats' => 'array',
        'data' => 'array',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'admin_password',
        'tenancy_db_password',
        'ssh_credential',
        'git_deploy_key_private',
    ];

    /**
     * Bootstrap the model and its traits.
     */
    protected static function booted(): void
    {
        static::creating(function (self $tenant): void {
            if (empty($tenant->central_api_token)) {
                $tenant->central_api_token = 'cpt_'.Str::random(64);
            }
        });
    }

    /**
     * Check if tenant uses a dedicated Git repository.
     */
    public function isDedicatedGitRepo(): bool
    {
        return ! empty($this->git_repository_url);
    }

    /**
     * Get dedicated Git repository remote URL.
     */
    public function getGitRepoUrl(): ?string
    {
        return $this->git_repository_url ? (string) $this->git_repository_url : null;
    }

    /**
     * Get tenant dedicated SSH Deploy Key (public).
     */
    public function getGitDeployKeyPublic(): ?string
    {
        return $this->git_deploy_key_public ? (string) $this->git_deploy_key_public : null;
    }

    /**
     * Get associated dedicated Git repository record.
     */
    public function gitRepository(): HasOne
    {
        return $this->hasOne(TenantGitRepository::class, 'tenant_id');
    }

    /**
     * Storage driver constants.
     */
    const STORAGE_LOCAL = 'local';

    const STORAGE_PLATFORM_REMOTE = 'platform_remote';

    const STORAGE_CUSTOM_REMOTE = 'custom_remote';

    /**
     * Plan constants.
     */
    const PLAN_BASIC = 'basic';

    const PLAN_PRO = 'pro';

    const PLAN_ENTERPRISE = 'enterprise';

    /**
     * Get tenant database name.
     */
    public function getDatabaseName(): string
    {
        $customDbName = $this->getAttribute('tenancy_db_name');

        if (! empty($customDbName)) {
            return (string) $customDbName;
        }

        return (string) (config('tenancy.database.prefix', 'tenant').$this->id.config('tenancy.database.suffix', ''));
    }

    /**
     * Check if tenant is on trial.
     */
    public function isOnTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    /**
     * Check if tenant subscription is expired.
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->subscription_ends_at && $this->subscription_ends_at->isPast();
    }

    /**
     * Check if tenant subscription is expired (method version).
     */
    public function isExpired(): bool
    {
        return $this->subscription_ends_at && $this->subscription_ends_at->isPast();
    }

    /**
     * Check if tenant is currently in read-only grace period after expiration.
     */
    public function isInGracePeriod(): bool
    {
        if (! $this->is_active || $this->is_suspended) {
            return false;
        }

        if ($this->subscription_ends_at) {
            if ($this->subscription_ends_at->isFuture()) {
                return false;
            }
            $graceDays = (int) config('superadmin.subscription_grace_period_days', 7);
            $graceEnd = $this->subscription_ends_at->copy()->addDays($graceDays);

            return now()->lessThanOrEqualTo($graceEnd);
        }

        if ($this->trial_ends_at && ! $this->subscription_ends_at) {
            if ($this->trial_ends_at->isFuture()) {
                return false;
            }
            $trialGraceDays = (int) config('superadmin.trial_grace_period_days', 3);
            $graceEnd = $this->trial_ends_at->copy()->addDays($trialGraceDays);

            return now()->lessThanOrEqualTo($graceEnd);
        }

        return false;
    }

    /**
     * Check if tenant has passed the grace period and is hard expired.
     */
    public function isHardExpired(): bool
    {
        if ($this->subscription_ends_at) {
            $graceDays = (int) config('superadmin.subscription_grace_period_days', 7);
            $graceEnd = $this->subscription_ends_at->copy()->addDays($graceDays);

            return now()->greaterThan($graceEnd);
        }

        if ($this->trial_ends_at && ! $this->subscription_ends_at) {
            $trialGraceDays = (int) config('superadmin.trial_grace_period_days', 3);
            $graceEnd = $this->trial_ends_at->copy()->addDays($trialGraceDays);

            return now()->greaterThan($graceEnd);
        }

        return false;
    }

    /**
     * Calculate remaining whole days in grace period.
     */
    public function getGraceDaysRemaining(): int
    {
        if (! $this->isInGracePeriod()) {
            return 0;
        }

        if ($this->subscription_ends_at) {
            $graceDays = (int) config('superadmin.subscription_grace_period_days', 7);
            $graceEnd = $this->subscription_ends_at->copy()->addDays($graceDays);

            return max(0, (int) ceil(now()->floatDiffInDays($graceEnd, false)));
        }

        if ($this->trial_ends_at && ! $this->subscription_ends_at) {
            $trialGraceDays = (int) config('superadmin.trial_grace_period_days', 3);
            $graceEnd = $this->trial_ends_at->copy()->addDays($trialGraceDays);

            return max(0, (int) ceil(now()->floatDiffInDays($graceEnd, false)));
        }

        return 0;
    }

    /**
     * Check if tenant is in captive renewal mode (hard expired, access confined strictly to subscription renewal).
     */
    public function isCaptiveRenewal(): bool
    {
        return $this->is_active && ! $this->is_suspended && $this->isHardExpired();
    }

    /**
     * Check if tenant is in read-only mode (grace period, captive renewal, or compliance).
     */
    public function isReadOnly(): bool
    {
        if ($this->isInGracePeriod() || $this->isCaptiveRenewal()) {
            return true;
        }

        if (config('app.demo_mode')) {
            return true;
        }

        if (class_exists(Setting::class)) {
            return (bool) Setting::getValue('read_only_compliance_mode', false);
        }

        return false;
    }

    /**
     * Centralized tenant access validation (DRY principle).
     * Returns true if access is granted (including Read-Only Grace Period & Captive Renewal),
     * or string error message explaining why access is denied.
     */
    public function checkAccessStatus(): true|string
    {
        if (! $this->is_active) {
            return 'This tenant account has been deactivated. Please contact the system administrator.';
        }

        if ($this->is_suspended) {
            $reason = $this->suspension_reason ? " Reason: {$this->suspension_reason}" : '';

            return 'This tenant account has been suspended. Please contact the system administrator.'.$reason;
        }

        return true;
    }

    /**
     * Check if tenant can be accessed.
     */
    public function canBeAccessed(): bool
    {
        return $this->is_active && ! $this->is_suspended;
    }

    /**
     * Strict plan presence check.
     * Note: string "0" is a valid slug and must not be treated as empty.
     */
    public function hasAssignedPlan(): bool
    {
        return $this->plan !== null && $this->plan !== '';
    }

    /**
     * Get the plan model associated with this tenant.
     */
    public function getPlanModel(): ?Plan
    {
        if (config('tenancy.standalone_mode')) {
            return null;
        }

        if (! $this->hasAssignedPlan()) {
            return null;
        }

        try {
            $planValue = (string) $this->plan;
            $plan = Plan::where('slug', $planValue)->where('is_active', true)->first();
            if ($plan) {
                return $plan;
            }

            // Legacy fallback: some old tenants may store plan name instead of slug.
            return Plan::where('name', $planValue)->where('is_active', true)->first();
        } catch (\Throwable $e) {
            \Log::error('Error getting plan model: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Check if tenant has access to a specific module.
     */
    public function hasModule(string $moduleSlug): bool
    {
        if (! $this->hasAssignedPlan()) {
            return false;
        }

        // Enterprise plan has access to all modules
        if ($this->plan === 'enterprise') {
            return true;
        }

        if (config('tenancy.standalone_mode')) {
            $standaloneModules = (array) config('tenancy.standalone_modules', ['*']);
            if (empty($standaloneModules) || in_array('*', $standaloneModules, true) || in_array('all', $standaloneModules, true)) {
                return true;
            }

            return in_array($moduleSlug, $standaloneModules, true);
        }

        $plan = $this->getPlanModel();

        if (! $plan) {
            return false;
        }

        try {
            return $plan->hasModule($moduleSlug);
        } catch (\Exception $e) {
            \Log::error('Error checking module: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Get all modules available to this tenant.
     */
    public function getAvailableModules()
    {
        if (config('tenancy.standalone_mode')) {
            return collect([]);
        }

        $plan = $this->getPlanModel();

        if (! $plan) {
            return collect([]);
        }

        return $plan->modules()->where('is_active', true)->get();
    }

    /**
     * Whether the tenant's plan has at least one module (add-on).
     * If there are no modules in the plan, the tenant should not see any module sections.
     */
    public function hasAnyModules(): bool
    {
        if (! $this->hasAssignedPlan()) {
            return false;
        }
        if ($this->plan === 'enterprise' || config('tenancy.standalone_mode')) {
            return true;
        }
        $plan = $this->getPlanModel();
        if (! $plan) {
            return false;
        }
        try {
            return $plan->modules()->where('is_active', true)->exists();
        } catch (\Exception $e) {
            \Log::error('Error checking if tenant has any modules: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Whether the tenant's plan has at least one of the given module slugs.
     * Used to show/hide sidebar sections: only show a section if the plan has a module in that section.
     */
    public function hasAnyModuleIn(array $slugs): bool
    {
        if (empty($slugs)) {
            return false;
        }
        if (! $this->hasAssignedPlan()) {
            return false;
        }
        if ($this->plan === 'enterprise' || config('tenancy.standalone_mode')) {
            return true;
        }
        foreach ($slugs as $slug) {
            if ($this->hasModule($slug)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the tenant's plan has at least one active module in a category.
     */
    public function hasAnyModuleInCategory(string $category): bool
    {
        if ($category === '') {
            return false;
        }
        if (! $this->hasAssignedPlan()) {
            return false;
        }
        if ($this->plan === 'enterprise') {
            return true;
        }

        if (config('tenancy.standalone_mode')) {
            $standaloneModules = (array) config('tenancy.standalone_modules', ['*']);
            if (empty($standaloneModules) || in_array('*', $standaloneModules, true) || in_array('all', $standaloneModules, true)) {
                return true;
            }

            return true;
        }

        $plan = $this->getPlanModel();
        if (! $plan) {
            return false;
        }

        try {
            return $plan->modules()
                ->where('is_active', true)
                ->where('category', $category)
                ->exists();
        } catch (\Throwable $e) {
            \Log::error('Error checking module category access: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Get default resource limits for plan.
     */
    public static function getDefaultLimitsForPlan(string $plan): array
    {
        if (! config('tenancy.standalone_mode')) {
            try {
                // Try to get from Plan model first
                $planModel = Plan::where('slug', $plan)->where('is_active', true)->first();

                if ($planModel) {
                    return [
                        'user_limit' => $planModel->max_users > 0 ? (int) $planModel->max_users : null,
                        'product_limit' => $planModel->max_products > 0 ? (int) $planModel->max_products : null,
                        'outlet_limit' => $planModel->max_warehouses > 0 ? (int) $planModel->max_warehouses : null,
                        'warehouse_limit' => $planModel->max_warehouses > 0 ? (int) $planModel->max_warehouses : null,
                        'order_limit' => $planModel->max_orders_per_month > 0 ? (int) $planModel->max_orders_per_month : null,
                        'storage_limit' => $planModel->storage_limit_mb > 0 ? (int) $planModel->storage_limit_mb : null,
                    ];
                }
            } catch (\Throwable $e) {
                \Log::warning('Unable to load plan from database in getDefaultLimitsForPlan: '.$e->getMessage());
            }
        }

        return static::fallbackLimitsForPlan($plan);
    }

    /**
     * Fallback resource limits when Plan database table is unavailable.
     */
    public static function fallbackLimitsForPlan(string $plan): array
    {
        return match ($plan) {
            self::PLAN_BASIC => [
                'user_limit' => 5,
                'product_limit' => 100,
                'outlet_limit' => 1,
                'warehouse_limit' => 1,
                'order_limit' => 1000, // per month
                'storage_limit' => 1024, // MB
            ],
            self::PLAN_PRO => [
                'user_limit' => 20,
                'product_limit' => 1000,
                'outlet_limit' => 5,
                'warehouse_limit' => 5,
                'order_limit' => 10000,
                'storage_limit' => 5120,
            ],
            self::PLAN_ENTERPRISE => [
                'user_limit' => null, // Unlimited
                'product_limit' => null,
                'outlet_limit' => null,
                'warehouse_limit' => null,
                'order_limit' => null,
                'storage_limit' => null,
            ],
            default => [
                'user_limit' => 20,
                'product_limit' => 1000,
                'outlet_limit' => 5,
                'warehouse_limit' => 5,
                'order_limit' => 10000,
                'storage_limit' => 5120,
            ],
        };
    }

    /**
     * Get the central user account (owner) associated with this tenant.
     */
    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope query to tenants owned by a given central User (by user_id, admin_email, or contact_email).
     */
    public function scopeOwnedBy($query, User $user)
    {
        return $query->where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhere('admin_email', $user->email)
                ->orWhere('contact_email', $user->email);
        });
    }

    /**
     * Determine whether this tenant is owned by a given central User.
     */
    public function isOwnedBy(User $user): bool
    {
        return ((string) $this->user_id === (string) $user->id)
            || (strcasecmp((string) $this->admin_email, (string) $user->email) === 0)
            || (strcasecmp((string) $this->contact_email, (string) $user->email) === 0);
    }

    /**
     * Get all subscriptions for this tenant.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'tenant_id');
    }

    /**
     * Get the active subscription for this tenant.
     */
    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class, 'tenant_id')->where('status', Subscription::STATUS_ACTIVE)->latestOfMany();
    }

    /**
     * Get all attributes, merging virtual tenancy_db_* attributes if present in data.
     */
    public function getAttributes()
    {
        $attributes = parent::getAttributes();

        $data = [];
        if (isset($attributes['data'])) {
            if (is_array($attributes['data'])) {
                $data = $attributes['data'];
            } elseif (is_string($attributes['data'])) {
                $decoded = json_decode($attributes['data'], true);
                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }
        } elseif (is_array($this->data ?? null)) {
            $data = $this->data;
        }

        $useCustom = ! empty($attributes['use_custom_db']) || ! empty($data['use_custom_db']);

        if ($useCustom) {
            foreach ($data as $key => $val) {
                if (Str::startsWith((string) $key, 'tenancy_db_') && ! isset($attributes[$key]) && $val !== '' && $val !== null) {
                    $attributes[$key] = $val;
                }
            }
        } else {
            foreach ($attributes as $key => $val) {
                if (Str::startsWith((string) $key, 'tenancy_db_') && ($val === '' || $val === null)) {
                    unset($attributes[$key]);
                }
            }
        }

        return $attributes;
    }

    /**
     * Return model attribute or fallback to virtual property stored in data JSON column.
     */
    public function getAttribute($key)
    {
        $val = parent::getAttribute($key);
        if ($val !== null) {
            return $val;
        }

        // Virtual column fallback from data JSON
        $data = [];
        if (isset($this->attributes['data'])) {
            if (is_array($this->attributes['data'])) {
                $data = $this->attributes['data'];
            } elseif (is_string($this->attributes['data'])) {
                $decoded = json_decode($this->attributes['data'], true);
                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }
        } elseif (is_array($this->data ?? null)) {
            $data = $this->data;
        }

        if (is_string($key) && Str::startsWith($key, 'tenancy_db_')) {
            $useCustom = ! empty($this->attributes['use_custom_db']) || ! empty($data['use_custom_db']);
            if (! $useCustom) {
                return null;
            }
        }

        if ($key === 'use_custom_db') {
            return ! empty($data['use_custom_db']);
        }

        return $data[$key] ?? null;
    }

    /**
     * Cache of real physical column names for the tenants table per connection.
     *
     * @var array<string, array<string>>
     */
    protected static array $physicalColumnsCache = [];

    /**
     * Clear physical column cache.
     */
    public static function clearPhysicalColumnsCache(): void
    {
        static::$physicalColumnsCache = [];
    }

    /**
     * Get real physical columns that exist on the table, falling back to getCustomColumns().
     *
     * @return array<string>
     */
    public function getExistingCustomColumns(): array
    {
        $connectionName = $this->getConnectionName() ?: (config('tenancy.database.central_connection') ?? 'central');
        $tableName = $this->getTable();
        $cacheKey = "{$connectionName}.{$tableName}";

        if (app()->environment('testing')) {
            try {
                $columns = Schema::connection($connectionName)->getColumnListing($tableName);
                if (! empty($columns)) {
                    return $columns;
                }
            } catch (\Throwable) {
                // Ignore and fall back to getCustomColumns()
            }

            return static::getCustomColumns();
        }

        if (! isset(static::$physicalColumnsCache[$cacheKey])) {
            try {
                $columns = Schema::connection($connectionName)->getColumnListing($tableName);
                static::$physicalColumnsCache[$cacheKey] = ! empty($columns) ? $columns : static::getCustomColumns();
            } catch (\Throwable) {
                static::$physicalColumnsCache[$cacheKey] = static::getCustomColumns();
            }
        }

        return static::$physicalColumnsCache[$cacheKey];
    }

    /**
     * Ensure only real physical columns from getCustomColumns are included in SQL INSERT.
     */
    protected function performInsert(Builder $query)
    {
        if ($this->fireModelEvent('creating') === false) {
            return false;
        }

        if ($this->usesTimestamps()) {
            $this->updateTimestamps();
        }

        $attributes = $this->getAttributes();
        $customColumns = static::getCustomColumns();
        $existingColumns = $this->getExistingCustomColumns();

        $attributes = array_filter(
            $attributes,
            fn ($key) => in_array($key, $customColumns, true) && in_array($key, $existingColumns, true),
            ARRAY_FILTER_USE_KEY
        );

        $query->insert($attributes);

        $this->exists = true;
        $this->wasRecentlyCreated = true;

        $this->fireModelEvent('created', false);

        return true;
    }

    /**
     * Ensure only real physical columns from getCustomColumns are included in SQL UPDATE.
     */
    protected function performUpdate(Builder $query)
    {
        if ($this->fireModelEvent('updating') === false) {
            return false;
        }

        if ($this->usesTimestamps()) {
            $this->updateTimestamps();
        }

        $dirty = $this->getDirty();
        $customColumns = static::getCustomColumns();
        $existingColumns = $this->getExistingCustomColumns();

        $dirty = array_filter(
            $dirty,
            fn ($key) => in_array($key, $customColumns, true) && in_array($key, $existingColumns, true),
            ARRAY_FILTER_USE_KEY
        );

        if (count($dirty) > 0) {
            $this->setKeysForSaveQuery($query)->update($dirty);

            $this->syncChanges();

            $this->fireModelEvent('updated', false);
        }

        return true;
    }

    /**
     * Get the assigned centralized backup/cloud storage destination.
     */
    public function storageDestination(): BelongsTo
    {
        return $this->belongsTo(BackupDestination::class, 'storage_destination_id');
    }

    /**
     * Resolve the active centralized storage destination with fallback to platform defaults.
     */
    public function getActiveStorageDestination(): ?BackupDestination
    {
        try {
            if ($this->storage_destination_id) {
                $dest = $this->storageDestination;
                if ($dest) {
                    return $dest;
                }
            }

            if (! Schema::connection('central')->hasTable('backup_destinations')) {
                if (config('tenancy.standalone_mode') || env('TENANCY_STANDALONE_MODE', false)) {
                    return $this->resolveStandaloneStorageDestination();
                }

                return null;
            }

            if ($this->storage_driver === self::STORAGE_PLATFORM_REMOTE || in_array($this->storage_driver, ['r2', 's3'], true)) {
                return BackupDestination::query()
                    ->whereIn('driver', ['r2', 's3'])
                    ->where('is_active', true)
                    ->orderByDesc('is_default')
                    ->orderBy('id')
                    ->first();
            }

            return BackupDestination::query()
                ->where('driver', 'local')
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Reconstruct a virtual BackupDestination for dedicated standalone VPS runtime.
     */
    protected function resolveStandaloneStorageDestination(): ?BackupDestination
    {
        $destDriver = (string) (env('TENANCY_STANDALONE_STORAGE_DESTINATION_DRIVER') ?: env('FILESYSTEM_DISK', 'local'));

        if ($destDriver === 'r2' || ! empty(env('CLOUDFLARE_R2_ACCESS_KEY_ID'))) {
            $dest = new BackupDestination;
            $dest->id = (int) (env('TENANCY_STANDALONE_STORAGE_DESTINATION_ID') ?: 5);
            $dest->name = 'Cloudflare R2 (Dedicated)';
            $dest->driver = 'r2';
            $dest->is_active = true;
            $dest->host = (string) (env('CLOUDFLARE_R2_ENDPOINT') ?: env('TENANCY_STANDALONE_STORAGE_HOST'));
            $dest->username = (string) env('CLOUDFLARE_R2_ACCESS_KEY_ID');
            $dest->password = (string) env('CLOUDFLARE_R2_SECRET_ACCESS_KEY');
            $dest->root_path = (string) (env('CLOUDFLARE_R2_BUCKET') ?: env('TENANCY_STANDALONE_STORAGE_BUCKET', 'maccpro-backups'));
            $dest->exists = true;

            return $dest;
        }

        if ($destDriver === 's3' || ! empty(env('AWS_ACCESS_KEY_ID'))) {
            $dest = new BackupDestination;
            $dest->id = (int) (env('TENANCY_STANDALONE_STORAGE_DESTINATION_ID') ?: 1);
            $dest->name = 'AWS S3 (Dedicated)';
            $dest->driver = 's3';
            $dest->is_active = true;
            $dest->host = (string) (env('AWS_ENDPOINT') ?: env('TENANCY_STANDALONE_STORAGE_HOST'));
            $dest->username = (string) env('AWS_ACCESS_KEY_ID');
            $dest->password = (string) env('AWS_SECRET_ACCESS_KEY');
            $dest->root_path = (string) (env('AWS_BUCKET') ?: env('TENANCY_STANDALONE_STORAGE_BUCKET', 'maccpro-backups'));
            $dest->port = (int) (env('AWS_DEFAULT_REGION') ?: 0);
            $dest->exists = true;

            return $dest;
        }

        return null;
    }

    /**
     * Get the partner / reseller owning this tenant (null for direct platform customers).
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /**
     * Get the partner package assigned to this tenant (null for direct platform customers).
     */
    public function partnerPackage(): BelongsTo
    {
        return $this->belongsTo(PartnerPackage::class, 'partner_package_id');
    }

    /**
     * Check if this tenant is managed by a reseller/partner.
     */
    public function isPartnerTenant(): bool
    {
        return $this->partner_id !== null;
    }

    /**
     * Scope query to tenants belonging to a specific partner.
     */
    public function scopeForPartner(Builder $query, int $partnerId): Builder
    {
        return $query->where('partner_id', $partnerId);
    }

    /**
     * Get or generate a secure central API token for this tenant.
     */
    public function getOrCreateCentralApiToken(): string
    {
        if (! empty($this->central_api_token)) {
            return (string) $this->central_api_token;
        }

        $token = 'cpt_'.Str::random(64);
        $this->central_api_token = $token;

        if ($this->exists) {
            try {
                $this->saveQuietly();
            } catch (\Throwable) {
                // Ignore DB error if table does not exist or fails in isolated test contexts
            }
        }

        return $token;
    }
}
