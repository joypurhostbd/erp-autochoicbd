<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Crm\Models\Customer;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentDifference extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'payment_id',
        'customer_id',
        'amount',
        'type',
        'invoice_id',
        'ledger_account_id',
        'status',
        'consumed_amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'consumed_amount' => 'decimal:2',
    ];

    const TYPE_UNDER_PAID = 'under_paid';

    const TYPE_OVER_PAID = 'over_paid';

    const STATUS_PENDING = 'pending';

    const STATUS_CONSUMED = 'consumed';

    const STATUS_REFUNDED = 'refunded';

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'invoice_id');
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }
}
