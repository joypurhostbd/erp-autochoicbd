<?php

namespace App\Modules\Settings\Models;

use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use Auditable, HasFactory, HasTenantScope;

    public const string KEY_SALES_ORDER_SHOW_PROFIT_MARGIN = 'sales_order_show_profit_margin';

    protected $fillable = [
        'tenant_id',
        'key',
        'value',
        'type',
        'description',
        'group',
    ];

    protected $casts = [
        'value' => 'string',
    ];

    /**
     * Runtime cache for settings per tenant.
     *
     * @var array<string, array<string, mixed>>
     */
    protected static array $runtimeCache = [];

    /**
     * Whether all settings have been preloaded for the current tenant.
     *
     * @var array<string, bool>
     */
    protected static array $isPreloaded = [];

    /**
     * Get setting value by key.
     */
    public static function getValue(string $key, $default = null)
    {
        try {
            $tenantKey = (string) (tenant('id') ?? 'global');

            if (! isset(static::$isPreloaded[$tenantKey])) {
                static::$isPreloaded[$tenantKey] = true;
                static::$runtimeCache[$tenantKey] = [];

                $settings = static::all();
                foreach ($settings as $s) {
                    static::$runtimeCache[$tenantKey][$s->key] = match ($s->type ?? 'string') {
                        'boolean' => filter_var($s->value, FILTER_VALIDATE_BOOLEAN),
                        'integer' => (int) $s->value,
                        'float', 'decimal' => (float) $s->value,
                        'json' => json_decode((string) $s->value, true),
                        default => $s->value,
                    };
                }
            }

            return static::$runtimeCache[$tenantKey][$key] ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Set setting value by key.
     */
    public static function setValue(string $key, $value, string $type = 'string', string $group = 'general', ?string $description = null): void
    {
        $tenantId = tenant('id');

        if (! $tenantId) {
            throw new \Exception('Tenant context is required to set settings');
        }

        static::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'key' => $key,
            ],
            [
                'value' => is_array($value) ? json_encode($value) : (string) $value,
                'type' => $type,
                'group' => $group,
                'description' => $description,
            ]
        );

        $tenantKey = (string) $tenantId;
        $parsedValue = match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            'float', 'decimal' => (float) $value,
            'json' => is_array($value) ? $value : json_decode((string) $value, true),
            default => is_array($value) ? json_encode($value) : (string) $value,
        };

        static::$runtimeCache[$tenantKey][$key] = $parsedValue;
    }

    /**
     * Clear runtime cache (useful for tenant switching, tests, or queues).
     */
    public static function clearRuntimeCache(): void
    {
        static::$runtimeCache = [];
        static::$isPreloaded = [];
    }
}
