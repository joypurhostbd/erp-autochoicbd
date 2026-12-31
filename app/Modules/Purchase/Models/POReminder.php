<?php

namespace App\Modules\Purchase\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class POReminder extends Model
{
    use HasFactory, HasTenantScope;

    protected $table = 'po_reminders';

    public const REASON_DELIVERY = 'delivery';

    public const REASON_DUE = 'due';

    public const REASON_RENEWAL = 'renewal';

    protected $fillable = [
        'tenant_id',
        'purchase_order_id',
        'reminder_type',
        'reminder_reason',
        'message',
        'sent_at',
        'sent_to',
        'is_sent',
        'days_pending',
        'notes',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'is_sent' => 'boolean',
        'days_pending' => 'integer',
    ];

    /**
     * Get the purchase order that owns the reminder.
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
