<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\ImmutableLedgerException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable financial transaction ledger record for Partner Wholesale Billing.
 *
 * Append-only by design. Model lifecycle events prevent any modification or deletion.
 */
class PartnerWalletTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $connection = 'central';

    protected $table = 'partner_wallet_transactions';

    protected $fillable = [
        'partner_id',
        'billing_account_id',
        'transaction_number',
        'idempotency_key',
        'type',
        'direction',
        'amount',
        'balance_before',
        'balance_after',
        'reference_type',
        'reference_id',
        'description',
        'created_by',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'type' => WalletTransactionType::class,
        'direction' => WalletTransactionDirection::class,
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Enforce append-only immutability.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw ImmutableLedgerException::cannotModify();
        });

        static::deleting(function () {
            throw ImmutableLedgerException::cannotDelete();
        });
    }

    /* ── Relationships ──────────────────────────────────── */

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function billingAccount(): BelongsTo
    {
        return $this->belongsTo(PartnerBillingAccount::class, 'billing_account_id');
    }
}
