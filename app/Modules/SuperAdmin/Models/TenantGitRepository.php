<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class TenantGitRepository extends Model
{
    protected $connection = 'central';

    protected $table = 'tenant_git_repositories';

    protected $fillable = [
        'tenant_id',
        'name',
        'repository_url',
        'branch',
        'deploy_key_public',
        'deploy_key_private',
        'status',
        'last_sync_at',
        'last_deployed_commit',
        'notes',
    ];

    protected $casts = [
        'last_sync_at' => 'datetime',
    ];

    /**
     * Relationship to tenant.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    /**
     * Scope for unassigned repositories in the pool.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereNull('tenant_id')->where('status', 'available');
    }

    /**
     * Scope for assigned repositories.
     */
    public function scopeAssigned(Builder $query): Builder
    {
        return $query->whereNotNull('tenant_id');
    }

    /**
     * Get decrypted private key.
     */
    public function getDecryptedPrivateKeyAttribute(): ?string
    {
        if (empty($this->deploy_key_private)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->deploy_key_private);
        } catch (Throwable) {
            return $this->deploy_key_private;
        }
    }

    /**
     * Set encrypted private key.
     */
    public function setDeployKeyPrivateAttribute(?string $value): void
    {
        if (empty($value)) {
            $this->attributes['deploy_key_private'] = null;

            return;
        }

        try {
            Crypt::decryptString($value);
            $this->attributes['deploy_key_private'] = $value;
        } catch (Throwable) {
            $this->attributes['deploy_key_private'] = Crypt::encryptString($value);
        }
    }
}
