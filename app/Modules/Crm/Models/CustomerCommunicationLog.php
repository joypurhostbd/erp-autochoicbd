<?php

namespace App\Modules\Crm\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCommunicationLog extends Model
{
    protected $table = 'customer_communication_logs';

    protected $fillable = [
        'tenant_id',
        'customer_id',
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

    const CHANNEL_WHATSAPP = 'whatsapp';

    const STATUS_SENT = 'sent';

    const STATUS_FAILED = 'failed';

    const STATUS_DRAFT = 'draft';

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
