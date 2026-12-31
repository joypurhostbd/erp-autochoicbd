<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SystemBackup extends Model
{
    protected $connection = 'central';

    protected $table = 'system_backups';

    protected $fillable = [
        'uuid',
        'tenant_id',
        'name',
        'scope',
        'type',
        'mode',
        'parent_id',
        'chain_id',
        'chain_sequence',
        'disk',
        'file_path',
        'file_size',
        'compressed_size',
        'checksum',
        'databases_count',
        'files_count',
        'files_added_count',
        'files_modified_count',
        'files_deleted_count',
        'destinations',
        'manifest',
        'status',
        'progress_percentage',
        'current_step',
        'error_message',
        'duration_seconds',
        'created_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'compressed_size' => 'integer',
        'databases_count' => 'integer',
        'files_count' => 'integer',
        'files_added_count' => 'integer',
        'files_modified_count' => 'integer',
        'files_deleted_count' => 'integer',
        'progress_percentage' => 'integer',
        'chain_sequence' => 'integer',
        'duration_seconds' => 'decimal:2',
        'destinations' => 'array',
        'manifest' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('chain_sequence', 'asc');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopeFull(Builder $query): Builder
    {
        return $query->where('mode', 'full');
    }

    public function scopeIncremental(Builder $query): Builder
    {
        return $query->where('mode', 'incremental');
    }

    public function scopeForTenant(Builder $query, ?string $tenantId): Builder
    {
        if ($tenantId) {
            return $query->where('tenant_id', $tenantId);
        }

        return $query;
    }

    public function scopeSystemWide(Builder $query): Builder
    {
        return $query->whereNull('tenant_id');
    }

    // Helpers
    public function isTenantBackup(): bool
    {
        return ! empty($this->tenant_id);
    }

    public function getScopeLabelAttribute(): string
    {
        if ($this->isTenantBackup()) {
            return "Tenant: {$this->tenant_id}";
        }

        return match ($this->scope) {
            'central_only' => 'Central Database Only',
            default => 'Full System-Wide',
        };
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->compressed_size > 0 ? $this->compressed_size : $this->file_size;

        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = (int) floor(log($bytes, 1024));

        return round($bytes / pow(1024, $i), 2).' '.($units[$i] ?? 'B');
    }

    public function getCompressionRatioAttribute(): string
    {
        if ($this->file_size <= 0 || $this->compressed_size <= 0) {
            return 'N/A';
        }

        $saved = (1 - ($this->compressed_size / $this->file_size)) * 100;

        return round(max(0, $saved), 1).'% saved';
    }

    public function getFormattedDurationAttribute(): string
    {
        if ($this->duration_seconds === null) {
            return 'N/A';
        }

        $secs = (float) $this->duration_seconds;
        if ($secs < 60) {
            return round($secs, 1).'s';
        }

        $mins = floor($secs / 60);
        $remSecs = round(fmod($secs, 60));

        return "{$mins}m {$remSecs}s";
    }
}
