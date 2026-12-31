<?php

namespace App\Modules\Accounting\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingSyncRecord extends Model
{
    protected $table = 'accounting_sync_records';

    protected $fillable = [
        'tenant_id',
        'provider',
        'entity_type',
        'entity_id',
        'external_id',
        'synced_at',
    ];

    protected $casts = [
        'synced_at' => 'datetime',
    ];

    public const ENTITY_SALES_ORDER = 'sales_order';

    public const ENTITY_VOUCHER = 'voucher';

    public const ENTITY_EXPENSE = 'expense';
}
