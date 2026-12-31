<?php

namespace App\Modules\Accounting\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubLedger extends Model
{
    use HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'ledger_account_id',
        'sub_ledger_type',
        'reference_id',
        'reference_type',
        'name',
        'code',
        'description',
        'opening_balance',
        'current_balance',
        'balance_type',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get the ledger account.
     */
    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }

    /**
     * Get the reference model (customer, supplier, etc.).
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get voucher entries.
     */
    public function voucherEntries(): HasMany
    {
        return $this->hasMany(VoucherEntry::class, 'sub_ledger_id');
    }

    /**
     * Get ledger transactions.
     */
    public function ledgerTransactions(): HasMany
    {
        return $this->hasMany(LedgerTransaction::class, 'sub_ledger_id');
    }

    /**
     * Scope for active sub-ledgers.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope by type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('sub_ledger_type', $type);
    }

    /**
     * Update balance after transaction.
     */
    public function updateBalance(float $amount, string $entryType): void
    {
        if ($this->balance_type === 'debit') {
            if ($entryType === 'debit') {
                $this->current_balance += $amount;
            } else {
                $this->current_balance -= $amount;
            }
        } else {
            if ($entryType === 'credit') {
                $this->current_balance += $amount;
            } else {
                $this->current_balance -= $amount;
            }
        }
        $this->save();
    }
}
