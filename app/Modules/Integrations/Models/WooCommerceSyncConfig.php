<?php

namespace App\Modules\Integrations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class WooCommerceSyncConfig extends Model
{
    protected $table = 'woocommerce_sync_configs';

    protected $fillable = [
        'tenant_id',
        'store_url',
        'consumer_key',
        'consumer_secret',
        'is_active',
        'sync_mode',
        'webhook_secret',
        'last_sync_at',
        'last_connection_test_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_sync_at' => 'datetime',
        'last_connection_test_at' => 'datetime',
    ];

    public const SYNC_MODE_REALTIME = 'realtime';

    public const SYNC_MODE_MANUAL = 'manual';

    public const SYNC_MODE_SCHEDULED = 'scheduled';

    public function setConsumerKeyAttribute(?string $value): void
    {
        $this->attributes['consumer_key'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getConsumerKeyAttribute(?string $value): ?string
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

    public function setConsumerSecretAttribute(?string $value): void
    {
        $this->attributes['consumer_secret'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getConsumerSecretAttribute(?string $value): ?string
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

    public function setWebhookSecretAttribute(?string $value): void
    {
        $this->attributes['webhook_secret'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getWebhookSecretAttribute(?string $value): ?string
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

    public function isConnected(): bool
    {
        return ! empty($this->store_url) && ! empty($this->consumer_key) && ! empty($this->consumer_secret) && $this->is_active;
    }

    public static function syncModes(): array
    {
        return [
            self::SYNC_MODE_REALTIME => 'Real-time (Webhook)',
            self::SYNC_MODE_MANUAL => 'Manual',
            self::SYNC_MODE_SCHEDULED => 'Scheduled',
        ];
    }
}
