<?php

namespace App\Modules\Integrations\Models;

use Illuminate\Database\Eloquent\Model;

class WooCommerceCustomerMapping extends Model
{
    protected $table = 'woocommerce_customer_mappings';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'woo_customer_id',
        'woo_email',
        'woo_phone',
        'last_synced_at',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];
}
