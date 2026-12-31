<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Identity\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Voucher extends Model
{
    use HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'voucher_number',
        'voucher_type',
        'voucher_date',
        'reference_number',
        'narration',
        'total_amount',
        'payment_mode',
        'bank_account_id',
        'cash_account_id',
        'status',
        'approved_by',
        'approved_at',
        'posted_by',
        'posted_at',
        'created_by',
        'attachment',
        'notes',
        'idempotency_token',
        'reversal_of',
        'reversed_by',
        'reversed_at',
    ];

    protected $casts = [
        'voucher_date' => 'date',
        'total_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'posted_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];

    /**
     * Get voucher entries.
     */
    public function entries(): HasMany
    {
        return $this->hasMany(VoucherEntry::class, 'voucher_id')->orderBy('sort_order');
    }

    /**
     * Get ledger transactions.
     */
    public function ledgerTransactions(): HasMany
    {
        return $this->hasMany(LedgerTransaction::class, 'voucher_id');
    }

    /**
     * Get bank account.
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'bank_account_id');
    }

    /**
     * Get cash account.
     */
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'cash_account_id');
    }

    /**
     * Get approver.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get posted by user.
     */
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /**
     * Get created by user.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the original voucher that this voucher reverses.
     */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'reversal_of');
    }

    /**
     * Get the user who reversed this voucher.
     */
    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    /**
     * Get the reversal voucher for this voucher (if any).
     */
    public function reversalVoucher()
    {
        return $this->hasOne(Voucher::class, 'reversal_of');
    }

    /**
     * Check if this voucher has been reversed.
     */
    public function isReversed(): bool
    {
        return $this->status === 'reversed';
    }

    /**
     * Generate voucher number.
     */
    public static function generateVoucherNumber(string $type, ?string $tenantId = null): string
    {
        $tenantId = $tenantId ?: (function_exists('tenant') ? tenant('id') : null);
        $prefix = strtoupper(substr($type, 0, 1));
        $year = date('Y');
        $month = date('m');
        $basePrefix = sprintf('%s%s%s', $prefix, $year, $month);

        $existingNumbers = static::withTrashed()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('voucher_number', 'like', "{$basePrefix}%")
            ->pluck('voucher_number')
            ->toArray();

        $maxNumber = 0;
        foreach ($existingNumbers as $numStr) {
            $suffix = substr($numStr, strlen($basePrefix));
            $suffix = preg_replace('/[^0-9].*$/', '', $suffix);
            $val = (int) $suffix;
            if ($val > $maxNumber) {
                $maxNumber = $val;
            }
        }

        $nextNumber = $maxNumber + 1;

        do {
            $candidate = sprintf('%s%04d', $basePrefix, $nextNumber);
            $exists = static::withTrashed()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('voucher_number', $candidate)
                ->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Validate debit-credit balance.
     */
    public function validateBalance(): bool
    {
        $debitTotal = $this->entries()->where('entry_type', 'debit')->sum('amount');
        $creditTotal = $this->entries()->where('entry_type', 'credit')->sum('amount');

        return abs($debitTotal - $creditTotal) < 0.01; // Allow for floating point precision
    }

    /**
     * Post voucher to ledger.
     */
    public function post(): void
    {
        if ($this->status !== 'draft') {
            throw new \Exception('Only draft vouchers can be posted.');
        }

        if (! $this->validateBalance()) {
            throw new \Exception('Debit and Credit totals must match.');
        }

        DB::transaction(function () {
            foreach ($this->entries as $entry) {
                // Update ledger account balance
                $entry->ledgerAccount->updateBalance($entry->amount, $entry->entry_type);

                // Update sub-ledger balance if exists
                if ($entry->subLedger) {
                    $entry->subLedger->updateBalance($entry->amount, $entry->entry_type);
                }

                // Create ledger transaction
                LedgerTransaction::create([
                    'tenant_id' => tenant('id'),
                    'voucher_id' => $this->id,
                    'voucher_entry_id' => $entry->id,
                    'ledger_account_id' => $entry->ledger_account_id,
                    'sub_ledger_id' => $entry->sub_ledger_id,
                    'transaction_date' => $this->voucher_date,
                    'entry_type' => $entry->entry_type,
                    'amount' => $entry->amount,
                    'balance_after' => $entry->ledgerAccount->current_balance,
                    'narration' => $entry->narration ?? $this->narration,
                    'reference' => $this->reference_number,
                    'created_by' => auth()->id(),
                ]);
            }

            $this->status = 'posted';
            $this->posted_by = auth()->id();
            $this->posted_at = now();
            $this->save();
        });
    }

    /**
     * Cancel posted voucher.
     */
    public function cancel(): void
    {
        if ($this->status !== 'posted') {
            throw new \Exception('Only posted vouchers can be cancelled.');
        }

        DB::transaction(function () {
            // Reverse all transactions
            foreach ($this->entries as $entry) {
                $reverseType = $entry->entry_type === 'debit' ? 'credit' : 'debit';

                // Reverse ledger account balance
                $entry->ledgerAccount->updateBalance($entry->amount, $reverseType);

                // Reverse sub-ledger balance if exists
                if ($entry->subLedger) {
                    $entry->subLedger->updateBalance($entry->amount, $reverseType);
                }
            }

            $this->status = 'cancelled';
            $this->save();
        });
    }
}
