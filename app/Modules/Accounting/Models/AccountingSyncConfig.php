<?php

namespace App\Modules\Accounting\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class AccountingSyncConfig extends Model
{
    protected $table = 'accounting_sync_config';

    protected $fillable = [
        'tenant_id',
        'provider',
        'realm_id',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'account_mappings',
        'is_active',
        'last_sync_at',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'last_sync_at' => 'datetime',
        'account_mappings' => 'array',
        'is_active' => 'boolean',
    ];

    public const PROVIDER_QUICKBOOKS = 'quickbooks';

    public const PROVIDER_XERO = 'xero';

    public static function providers(): array
    {
        return [
            self::PROVIDER_QUICKBOOKS => 'QuickBooks Online',
            self::PROVIDER_XERO => 'Xero',
        ];
    }

    public function isQuickBooks(): bool
    {
        return $this->provider === self::PROVIDER_QUICKBOOKS;
    }

    public function isXero(): bool
    {
        return $this->provider === self::PROVIDER_XERO;
    }

    public function isConnected(): bool
    {
        return ! empty($this->access_token) && $this->realm_id;
    }

    public function isTokenExpired(): bool
    {
        if (! $this->token_expires_at) {
            return false;
        }

        return now()->gte($this->token_expires_at);
    }

    public function setAccessTokenAttribute(?string $value): void
    {
        $this->attributes['access_token'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getAccessTokenAttribute(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function setRefreshTokenAttribute(?string $value): void
    {
        $this->attributes['refresh_token'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getRefreshTokenAttribute(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
