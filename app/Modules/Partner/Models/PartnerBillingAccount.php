<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use App\Modules\Partner\Enums\WalletTransactionDirection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Prepaid wholesale wallet and credit line account for a Partner.
 */
class PartnerBillingAccount extends Model
{
    protected $connection = 'central';

    protected $table = 'partner_billing_accounts';

    protected $fillable = [
        'partner_id',
        'account_number',
        'currency',
        'cached_balance',
        'credit_limit',
        'status',
    ];

    protected $casts = [
        'cached_balance' => 'decimal:2',
        'credit_limit' => 'decimal:2',
    ];

    /* ── Relationships ──────────────────────────────────── */

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PartnerWalletTransaction::class, 'billing_account_id');
    }

    /* ── Financial & State Helpers ──────────────────────── */

    public function isOperable(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Total spending capacity = cash balance + allowable credit limit.
     */
    public function getEffectiveBalance(): float
    {
        return (float) $this->cached_balance + (float) $this->credit_limit;
    }

    /**
     * Alias for getEffectiveBalance.
     */
    public function getAvailableBalance(): float
    {
        return $this->getEffectiveBalance();
    }

    /**
     * Check if account can absorb an immediate debit or reservation of $amount.
     */
    public function hasAvailableBalance(float $amount): bool
    {
        if (! $this->isOperable()) {
            return false;
        }

        return $this->getEffectiveBalance() >= $amount;
    }

    /**
     * Generate a cryptographically strong, formatted transaction number.
     */
    public function generateTransactionNumber(string $prefix = 'TXN'): string
    {
        return sprintf('%s-%s-%s', strtoupper($prefix), date('YmdHis'), strtoupper(Str::random(6)));
    }

    /**
     * Compute actual ledger balance by summing credits and subtracting debits from immutable transactions.
     */
    public function calculateLedgerBalance(): float
    {
        $credits = (float) $this->transactions()
            ->where('direction', WalletTransactionDirection::CREDIT->value)
            ->sum('amount');

        $debits = (float) $this->transactions()
            ->where('direction', WalletTransactionDirection::DEBIT->value)
            ->sum('amount');

        return round($credits - $debits, 2);
    }

    /* ── Scopes ─────────────────────────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
