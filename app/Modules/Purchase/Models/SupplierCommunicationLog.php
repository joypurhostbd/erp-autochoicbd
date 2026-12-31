<?php

namespace App\Modules\Purchase\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierCommunicationLog extends Model
{
    protected $table = 'supplier_communication_logs';

    protected $fillable = [
        'tenant_id',
        'supplier_id',
        'channel',
        'subject',
        'body',
        'sent_at',
        'status',
        'recipient',
        'created_by',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    const CHANNEL_SMS = 'sms';

    const CHANNEL_EMAIL = 'email';

    const STATUS_SENT = 'sent';

    const STATUS_FAILED = 'failed';

    const STATUS_DRAFT = 'draft';

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
