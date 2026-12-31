<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantImageTransaction extends Model
{
    protected $connection = 'central';

    protected $table = 'tenant_image_transactions';

    protected $fillable = [
        'tenant_id',
        'type',
        'credits',
        'balance_after',
        'amount',
        'payment_method',
        'reference_id',
        'description',
        'created_by',
    ];

    protected $casts = [
        'credits' => 'integer',
        'balance_after' => 'integer',
        'amount' => 'decimal:2',
        'created_by' => 'integer',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(TenantImageWallet::class, 'tenant_id', 'tenant_id');
    }
}
