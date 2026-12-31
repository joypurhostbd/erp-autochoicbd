<?php

namespace App\Modules\Integrations\Models;

use Illuminate\Database\Eloquent\Model;

class WooCommerceWebhookEvent extends Model
{
    protected $table = 'woocommerce_webhook_events';

    protected $fillable = [
        'tenant_id',
        'event_type',
        'event_id',
        'resource_id',
        'status',
        'attempts',
        'error_message',
        'payload',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
        'attempts' => 'integer',
    ];
}
