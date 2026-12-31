<?php

namespace App\Modules\Product\Models;

use App\Modules\Crm\Models\Customer;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductWarranty extends Model
{
    const STATUS_ACTIVE = 'active';

    const STATUS_EXPIRED = 'expired';

    const STATUS_RETURNED = 'returned';

    const STATUS_VOID = 'void';

    /** Claim workflow: product with customer → we receive it → send to supplier → receive from supplier → notify customer → collected */
    const STAGE_WITH_CUSTOMER = 'with_customer';

    const STAGE_RECEIVED_FROM_CUSTOMER = 'received_from_customer';

    const STAGE_SENT_TO_SUPPLIER = 'sent_to_supplier';

    const STAGE_AT_SUPPLIER = 'at_supplier';

    const STAGE_RETURNED_FROM_SUPPLIER = 'returned_from_supplier';

    const STAGE_READY_FOR_PICKUP = 'ready_for_pickup';

    const STAGE_COLLECTED = 'collected';

    protected $fillable = [
        'tenant_id',
        'product_id',
        'sales_order_id',
        'sales_order_item_id',
        'customer_id',
        'supplier_id',
        'product_name',
        'warranty_type',
        'start_date',
        'end_date',
        'serial_imei',
        'status',
        'claim_stage',
        'returned_at',
        'return_notes',
        'returned_by',
        'notes',
        'received_from_customer_at',
        'received_from_customer_notes',
        'sent_to_supplier_at',
        'sent_to_supplier_notes',
        'returned_from_supplier_at',
        'returned_from_supplier_notes',
        'notified_customer_at',
        'notified_customer_notes',
        'collected_at',
        'collected_notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'returned_at' => 'datetime',
        'received_from_customer_at' => 'datetime',
        'sent_to_supplier_at' => 'datetime',
        'returned_from_supplier_at' => 'datetime',
        'notified_customer_at' => 'datetime',
        'collected_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->end_date->isFuture();
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)->whereDate('end_date', '>=', now());
    }

    public function scopeExpired($query)
    {
        return $query->where(function ($q) {
            $q->where('status', self::STATUS_EXPIRED)
                ->orWhere(function ($q2) {
                    $q2->where('status', self::STATUS_ACTIVE)->whereDate('end_date', '<', now());
                });
        });
    }

    public function scopeReturned($query)
    {
        return $query->where('status', self::STATUS_RETURNED);
    }
}
