<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class BackupDestination extends Model
{
    protected $connection = 'central';

    protected $table = 'backup_destinations';

    protected $fillable = [
        'name',
        'driver',
        'is_active',
        'is_default',
        'host',
        'port',
        'username',
        'password',
        'private_key',
        'passphrase',
        'root_path',
        'passive',
        'ssl',
        'timeout',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
        'last_latency_ms',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'passive' => 'boolean',
        'ssl' => 'boolean',
        'port' => 'integer',
        'timeout' => 'integer',
        'last_latency_ms' => 'integer',
        'last_tested_at' => 'datetime',
    ];

    // Password Encryption Accessor & Mutator
    public function setPasswordAttribute(?string $value): void
    {
        $this->attributes['password'] = ! empty($value) ? Crypt::encryptString($value) : null;
    }

    public function getDecryptedPasswordAttribute(): ?string
    {
        if (empty($this->attributes['password'])) {
            return null;
        }

        try {
            return Crypt::decryptString($this->attributes['password']);
        } catch (Throwable) {
            return $this->attributes['password']; // Fallback in case stored plain
        }
    }

    // Private Key Encryption Accessor & Mutator
    public function setPrivateKeyAttribute(?string $value): void
    {
        $this->attributes['private_key'] = ! empty($value) ? Crypt::encryptString($value) : null;
    }

    public function getDecryptedPrivateKeyAttribute(): ?string
    {
        if (empty($this->attributes['private_key'])) {
            return null;
        }

        try {
            return Crypt::decryptString($this->attributes['private_key']);
        } catch (Throwable) {
            return $this->attributes['private_key'];
        }
    }

    // Passphrase Encryption Accessor & Mutator
    public function setPassphraseAttribute(?string $value): void
    {
        $this->attributes['passphrase'] = ! empty($value) ? Crypt::encryptString($value) : null;
    }

    public function getDecryptedPassphraseAttribute(): ?string
    {
        if (empty($this->attributes['passphrase'])) {
            return null;
        }

        try {
            return Crypt::decryptString($this->attributes['passphrase']);
        } catch (Throwable) {
            return $this->attributes['passphrase'];
        }
    }

    public function getDriverBadgeAttribute(): string
    {
        return match ($this->driver) {
            'local' => 'bg-slate-100 text-slate-800 border-slate-300',
            'ftp' => 'bg-blue-50 text-blue-700 border-blue-200',
            'sftp' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            's3' => 'bg-amber-50 text-amber-700 border-amber-200',
            'r2' => 'bg-orange-50 text-orange-700 border-orange-200',
            default => 'bg-gray-100 text-gray-700 border-gray-300',
        };
    }

    public function getDriverIconAttribute(): string
    {
        return match ($this->driver) {
            'local' => 'fas fa-hard-drive',
            'ftp' => 'fas fa-network-wired',
            'sftp' => 'fas fa-terminal',
            's3' => 'fab fa-aws',
            'r2' => 'fas fa-cloud',
            default => 'fas fa-server',
        };
    }

    /**
     * Tenants actively bound to this storage destination.
     */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'storage_destination_id');
    }
}
