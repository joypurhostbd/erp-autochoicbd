<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * DocumentOutbox model for outbox pattern event tracking.
 */
class DocumentOutbox extends Model
{
    protected $table = 'outbox_events';

    protected $fillable = [
        'tenant_id',
        'event_id',
        'event_type',
        'aggregate_type',
        'aggregate_id',
        'payload',
        'status',
        'published_at',
        'error_message',
    ];

    protected $casts = [
        'payload' => 'array',
        'published_at' => 'datetime',
    ];
}
