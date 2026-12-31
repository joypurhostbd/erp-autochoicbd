<?php

namespace App\Modules\Sales\Models;

use App\Modules\Identity\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderRefund extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'sales_order_id',
        'refund_type',
        'amount',
        'reason',
        'return_disposition',
        'details',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'details' => 'array',
        'processed_at' => 'datetime',
    ];

    const TYPE_FULL = 'full';

    const TYPE_PARTIAL = 'partial';

    const TYPE_PRODUCT_RETURN = 'product_return';

    const DISPOSITION_RESTORE = 'restore';

    const DISPOSITION_DAMAGED = 'damaged';

    const DISPOSITION_OTHER = 'other';

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function processedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
