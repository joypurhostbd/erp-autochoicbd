<?php

namespace App\Modules\Purchase\Models;

use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use Auditable, HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'company_name',
        'email',
        'phone',
        'address',
        'city',
        'state',
        'zip_code',
        'country',
        'tax_id',
        'credit_limit',
        'opening_balance',
        'balance_due',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Calculate live total balance due (Opening Balance + unpaid received/partially received PO dues).
     */
    public function calculateTotalDue(): float
    {
        $poDue = (float) $this->purchaseOrders()
            ->whereIn('status', [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])
            ->where('due_amount', '>', 0)
            ->sum('due_amount');

        return round((float) ($this->opening_balance ?? 0) + $poDue, 2);
    }

    /**
     * Idempotently synchronize the cached balance_due column.
     */
    public function syncBalanceDue(): void
    {
        $this->update(['balance_due' => $this->calculateTotalDue()]);
    }

    /**
     * Get the purchase orders for the supplier.
     */
    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /**
     * Get the communication logs for the supplier.
     */
    public function communicationLogs()
    {
        return $this->hasMany(SupplierCommunicationLog::class);
    }
}
