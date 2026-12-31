<?php

namespace App\Modules\Integrations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Webhook extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'url',
        'events',
        'secret',
        'is_active',
        'last_triggered_at',
        'last_status_code',
    ];

    protected $casts = [
        'events' => 'array',
        'is_active' => 'boolean',
        'last_triggered_at' => 'datetime',
    ];

    public const EVENT_SALE_CREATED = 'sale.created';

    public const EVENT_SALE_COMPLETED = 'sale.completed';

    public const EVENT_PAYMENT_RECEIVED = 'payment.received';

    public const EVENT_CUSTOMER_CREATED = 'customer.created';

    public const EVENT_PRODUCT_LOW_STOCK = 'product.low_stock';

    public static function availableEvents(): array
    {
        return [
            self::EVENT_SALE_CREATED => 'Sale created',
            self::EVENT_SALE_COMPLETED => 'Sale completed',
            self::EVENT_PAYMENT_RECEIVED => 'Payment received',
            self::EVENT_CUSTOMER_CREATED => 'Customer created',
            self::EVENT_PRODUCT_LOW_STOCK => 'Product low stock',
        ];
    }

    public function ensureSecret(): void
    {
        if (empty($this->secret)) {
            $this->secret = Str::random(32);
            $this->save();
        }
    }
}
