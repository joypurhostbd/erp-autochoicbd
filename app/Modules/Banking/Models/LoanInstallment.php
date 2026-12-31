<?php

declare(strict_types=1);

namespace App\Modules\Banking\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanInstallment extends Model
{
    use HasFactory, HasTenantScope;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PARTIALLY_PAID = 'partially_paid';

    public const STATUS_PAID = 'paid';

    public const STATUS_OVERDUE = 'overdue';

    protected $fillable = [
        'tenant_id',
        'loan_id',
        'installment_number',
        'due_date',
        'principal_portion',
        'interest_portion',
        'total_installment',
        'paid_amount',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'installment_number' => 'integer',
        'due_date' => 'date',
        'principal_portion' => 'decimal:2',
        'interest_portion' => 'decimal:2',
        'total_installment' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LoanPayment::class);
    }

    public function getDueAmountAttribute(): float
    {
        return max(0, round((float) $this->total_installment - (float) $this->paid_amount, 2));
    }
}
