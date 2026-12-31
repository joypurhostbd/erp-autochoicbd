<?php

namespace App\Modules\Integrations\Models;

use Illuminate\Database\Eloquent\Model;

class WooCommerceSyncLog extends Model
{
    protected $table = 'woocommerce_sync_logs';

    protected $fillable = [
        'tenant_id',
        'status',
        'entity_type',
        'records_synced',
        'records_failed',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'records_synced' => 'integer',
        'records_failed' => 'integer',
    ];

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_PARTIAL = 'partial';
}
