<?php

namespace App\Modules\Purchase\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use App\Traits\OptimisticLock;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class PurchaseOrder extends Model
{
    use Auditable, HasFactory, HasTenantScope, OptimisticLock, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'supplier_id',
        'warehouse_id',
        'po_number',
        'order_date',
        'expected_delivery_date',
        'payment_due_date',
        'is_recurring',
        'next_renewal_date',
        'received_date',
        'status',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'discount_type',
        'discount_rate',
        'discount_amount',
        'shipping_cost',
        'total_amount',
        'paid_amount',
        'due_amount',
        'notes',
        'terms',
        'created_by',
        'approved_by',
        'approved_at',
        'version',
    ];

    protected $casts = [
        'order_date' => 'date',
        'expected_delivery_date' => 'date',
        'payment_due_date' => 'date',
        'is_recurring' => 'boolean',
        'next_renewal_date' => 'date',
        'received_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    /**
     * Status constants.
     */
    const STATUS_DRAFT = 'draft';

    const STATUS_PENDING = 'pending';

    const STATUS_APPROVED = 'approved';

    const STATUS_PARTIALLY_RECEIVED = 'partially_received';

    const STATUS_RECEIVED = 'received';

    const STATUS_CANCELLED = 'cancelled';

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($po) {
            if (empty($po->po_number)) {
                $po->po_number = static::generatePONumber();
            }
            if (empty($po->order_date)) {
                $po->order_date = now();
            }
        });
    }

    /**
     * Generate unique PO number.
     */
    public static function generatePONumber(): string
    {
        $year = date('Y');
        $month = date('m');
        $prefix = "PO-{$year}{$month}-";

        $lastPO = static::withTrashed()
            ->where('po_number', 'like', "{$prefix}%")
            ->orderBy('po_number', 'desc')
            ->first();

        if ($lastPO) {
            $lastNumber = (int) substr($lastPO->po_number, -4);
            $newNumber = str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        while (static::withTrashed()->where('po_number', $prefix.$newNumber)->exists()) {
            $newNumber = str_pad((string) (((int) $newNumber) + 1), 4, '0', STR_PAD_LEFT);
        }

        return $prefix.$newNumber;
    }

    /**
     * Calculate totals based on items.
     */
    public function calculateTotals(): void
    {
        // Calculate subtotal from items
        $this->subtotal = (float) $this->items->sum('subtotal');

        // Calculate item-level tax and discount
        $itemTaxAmount = (float) $this->items->sum('tax_amount');
        $itemDiscountAmount = (float) $this->items->sum('discount_amount');

        // Net before order-level discount
        $netBeforeOrderDiscount = max(0, $this->subtotal - $itemDiscountAmount);

        // Calculate order-level discount based on discount_type
        $orderDiscountAmount = 0.0;
        if ($this->discount_type === 'percentage') {
            $rate = (float) (($this->discount_rate ?? 0) > 0 ? $this->discount_rate : $this->discount_amount);
            $orderDiscountAmount = round(($netBeforeOrderDiscount * min(100, max(0, $rate))) / 100, 2);
        } elseif ($this->discount_type === 'flat' && (float) ($this->discount_amount ?? 0) > 0) {
            $orderDiscountAmount = min($netBeforeOrderDiscount, (float) $this->discount_amount);
        }

        // Calculate order-level tax
        $orderTaxAmount = 0.0;
        $orderTaxRate = (float) ($this->tax_rate ?? 0);
        if ($orderTaxRate > 0) {
            $taxableAfterOrderDiscount = max(0, $netBeforeOrderDiscount - $orderDiscountAmount);
            $orderTaxAmount = round(($taxableAfterOrderDiscount * $orderTaxRate) / 100, 2);
        }
        $totalTaxAmount = $itemTaxAmount + $orderTaxAmount;
        $shippingCost = max(0, (float) ($this->shipping_cost ?? 0));

        $this->tax_amount = $totalTaxAmount;
        $this->total_amount = max(0, round($this->subtotal - $itemDiscountAmount - $orderDiscountAmount + $totalTaxAmount + $shippingCost, 2));

        $totalReturned = 0.0;
        if ($this->exists && Schema::hasTable('purchase_order_returns')) {
            $totalReturned = (float) ($this->relationLoaded('returns')
                ? $this->returns->sum('total_amount')
                : $this->returns()->sum('total_amount'));
        }

        $netPayable = max(0, round($this->total_amount - $totalReturned, 2));
        $this->due_amount = max(0, round($netPayable - (float) $this->paid_amount, 2));

        $this->save();
    }

    /**
     * Get the supplier that owns the purchase order.
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the warehouse that owns the purchase order.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the items for the purchase order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /**
     * Get the reminders for the purchase order.
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(POReminder::class);
    }

    /**
     * Get the payments for the purchase order.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(PurchaseOrderPayment::class);
    }

    /**
     * Get the returns for the purchase order.
     */
    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseOrderReturn::class, 'purchase_order_id');
    }

    /**
     * Get the refunds received from the supplier for this purchase order.
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(PurchaseOrderRefund::class);
    }

    /**
     * Get the user who created this purchase order.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who approved this purchase order.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
