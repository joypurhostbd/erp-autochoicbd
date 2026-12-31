<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    /**
     * The connection name for the model.
     * Invoices are stored in the central database.
     */
    protected $connection = 'central';

    protected $fillable = [
        'invoice_number',
        'tenant_id',
        'tenant_name',
        'tenant_domain',
        'plan_slug',
        'plan_name',
        'billing_period',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'discount_rate',
        'discount_amount',
        'total_amount',
        'paid_amount',
        'due_amount',
        'status',
        'payment_method',
        'payment_reference',
        'payment_notes',
        'invoice_date',
        'due_date',
        'paid_at',
        'billing_email',
        'billing_phone',
        'billing_address',
        'notes',
        'terms',
        'created_by',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'invoice_date' => 'date',
        'due_date' => 'date',
        'paid_at' => 'datetime',
    ];

    /**
     * Status constants.
     */
    const STATUS_DRAFT = 'draft';

    const STATUS_PENDING = 'pending';

    const STATUS_PAID = 'paid';

    const STATUS_PARTIAL = 'partial';

    const STATUS_CANCELLED = 'cancelled';

    const STATUS_REFUNDED = 'refunded';

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {
            if (empty($invoice->invoice_number)) {
                $invoice->invoice_number = static::generateInvoiceNumber();
            }
            if (empty($invoice->invoice_date)) {
                $invoice->invoice_date = now();
            }
            if (empty($invoice->due_date)) {
                $invoice->due_date = now()->addDays(30);
            }
            if (empty($invoice->created_by)) {
                $invoice->created_by = auth()->id();
            }
        });

        static::saving(function ($invoice) {
            // Calculate due amount
            $invoice->due_amount = $invoice->total_amount - $invoice->paid_amount;

            // Update status based on payment
            if ($invoice->paid_amount >= $invoice->total_amount) {
                $invoice->status = static::STATUS_PAID;
                if (! $invoice->paid_at) {
                    $invoice->paid_at = now();
                }
            } elseif ($invoice->paid_amount > 0) {
                $invoice->status = static::STATUS_PARTIAL;
            } elseif ($invoice->status === static::STATUS_DRAFT) {
                // Keep draft status
            } else {
                $invoice->status = static::STATUS_PENDING;
            }
        });
    }

    /**
     * Generate unique invoice number.
     */
    public static function generateInvoiceNumber(): string
    {
        $year = date('Y');
        $month = date('m');
        $prefix = "INV-{$year}{$month}-";

        $lastInvoice = static::where('invoice_number', 'like', "{$prefix}%")
            ->orderBy('invoice_number', 'desc')
            ->first();

        if ($lastInvoice) {
            $lastNumber = (int) substr($lastInvoice->invoice_number, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return $prefix.$newNumber;
    }

    /**
     * Get the creator of the invoice.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the tenant (if exists).
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    /**
     * Check if invoice is paid.
     */
    public function isPaid(): bool
    {
        return $this->status === static::STATUS_PAID;
    }

    /**
     * Check if invoice is pending.
     */
    public function isPending(): bool
    {
        return $this->status === static::STATUS_PENDING;
    }
}
