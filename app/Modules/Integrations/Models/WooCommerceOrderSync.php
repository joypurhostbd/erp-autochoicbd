<?php

namespace App\Modules\Integrations\Models;

use Illuminate\Database\Eloquent\Model;

class WooCommerceOrderSync extends Model
{
    protected $table = 'woocommerce_order_syncs';

    protected $fillable = [
        'tenant_id',
        'woo_order_id',
        'sales_order_id',
        'woo_status',
        'sync_status',
        'last_error',
        'last_synced_at',
        'payload',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
        'payload' => 'array',
    ];
}
