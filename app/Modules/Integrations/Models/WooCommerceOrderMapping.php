<?php

namespace App\Modules\Integrations\Models;

use Illuminate\Database\Eloquent\Model;

class WooCommerceOrderMapping extends Model
{
    protected $table = 'woocommerce_order_mappings';

    protected $fillable = [
        'tenant_id',
        'sales_order_id',
        'woo_order_id',
        'woo_order_number',
        'woo_status',
        'pos_status',
        'woo_total',
        'last_synced_at',
    ];

    protected $casts = [
        'woo_total' => 'decimal:4',
        'last_synced_at' => 'datetime',
    ];
}
