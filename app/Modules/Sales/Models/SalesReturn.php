<?php

namespace App\Modules\Sales\Models;

use App\Modules\Accounting\Models\Voucher;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Reports\Models\AuditLog;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesReturn extends Model
{
    use Auditable, HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'return_number',
        'sales_order_id',
        'replacement_sales_order_id',
        'customer_id',
        'warehouse_id',
        'status',
        'return_mode',
        'reason_summary',
        'customer_note',
        'staff_note',
        'qc_note',
        'subtotal',
        'discount_deduction',
        'tax_adjustment',
        'restocking_fee',
        'net_return_amount',
        'is_stock_posted',
        'stock_posted_at',
        'stock_posted_by',
        'idempotency_token',
        'created_by',
        'approved_by',
        'received_by',
        'inspected_by',
        'refunded_by',
        'cancelled_by',
        'rejected_by',
        'approved_at',
        'received_at',
        'inspected_at',
        'refunded_at',
        'cancelled_at',
        'rejected_at',
        'restock_voucher_id',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_deduction' => 'decimal:2',
        'tax_adjustment' => 'decimal:2',
        'restocking_fee' => 'decimal:2',
        'net_return_amount' => 'decimal:2',
        'is_stock_posted' => 'boolean',
        'stock_posted_at' => 'datetime',
        'approved_at' => 'datetime',
        'received_at' => 'datetime',
        'inspected_at' => 'datetime',
        'refunded_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    const STATUS_DRAFT = 'draft';

    const STATUS_PENDING = 'pending_approval';

    const STATUS_PENDING_APPROVAL = 'pending_approval';

    const STATUS_APPROVED = 'approved';

    const STATUS_RECEIVED = 'received';

    const STATUS_PARTIALLY_RECEIVED = 'partially_received';

    const STATUS_INSPECTED = 'inspected';

    const STATUS_PARTIALLY_INSPECTED = 'partially_inspected';

    const STATUS_REFUNDED = 'refunded';

    const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    const STATUS_COMPLETED = 'completed';

    const STATUS_REJECTED = 'rejected';

    const STATUS_CANCELLED = 'cancelled';

    const MODE_REFUND = 'refund';

    const MODE_EXCHANGE = 'exchange';

    const MODE_STORE_CREDIT = 'store_credit';

    const MODE_ADJUST_DUE = 'adjust_due';

    const MODE_MIXED = 'mixed';

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function replacementSalesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'replacement_sales_order_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class, 'sales_return_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(SalesReturnRefund::class, 'sales_return_id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function receivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function inspectedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function refundedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function rejectedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function stockPostedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'stock_posted_by');
    }

    public function restockVoucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'restock_voucher_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockLedger::class, 'reference_id')
            ->where('reference_type', self::class);
    }

    public function dueTransactions(): HasMany
    {
        return $this->hasMany(CustomerDueTransaction::class, 'reference_id')
            ->where('reference_type', self::class);
    }

    public function storeCreditTransactions(): HasMany
    {
        return $this->hasMany(StoreCreditTransaction::class, 'reference_id')
            ->where('reference_type', self::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'model_id')
            ->where('model_type', self::class);
    }
}
