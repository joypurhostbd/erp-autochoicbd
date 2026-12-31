<?php

namespace App\Modules\Integrations\Models;

use Illuminate\Database\Eloquent\Model;

class WooCommerceProductMapping extends Model
{
    protected $table = 'woocommerce_product_mappings';

    protected $fillable = [
        'tenant_id',
        'product_id',
        'woo_product_id',
        'woo_sku',
        'sync_direction',
        'last_synced_at',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];
}
