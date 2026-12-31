<?php

namespace App\Modules\Accounting\Models;

use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LedgerAccount extends Model
{
    use Auditable, HasFactory, HasTenantScope, SoftDeletes;

    public const CODE_PRIMARY_CASH = 'CASH001';

    public const CODE_PETTY_CASH = 'CASH002';

    public const CODE_PRIMARY_BANK = 'BANK001';

    public const CODE_RECEIVABLE = 'REC001';

    public const CODE_PAYABLE = 'PAY001';

    public const CODE_SALES = 'SALES001';

    public const CODE_COGS = 'COGS001';

    public const CODE_INVENTORY = 'INV001';

    protected $fillable = [
        'tenant_id',
        'account_group_id',
        'code',
        'name',
        'description',
        'type',
        'balance_type',
        'opening_balance',
        'current_balance',
        'is_tax_related',
        'is_system',
        'is_active',
        'is_control_account',
        'sort_order',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_tax_related' => 'boolean',
        'is_system' => 'boolean',
        'is_active' => 'boolean',
        'is_control_account' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get the account group.
     */
    public function accountGroup(): BelongsTo
    {
        return $this->belongsTo(AccountGroup::class, 'account_group_id');
    }

    /**
     * Get sub-ledgers for this control account.
     */
    public function subLedgers(): HasMany
    {
        return $this->hasMany(SubLedger::class, 'ledger_account_id');
    }

    /**
     * Get voucher entries.
     */
    public function voucherEntries(): HasMany
    {
        return $this->hasMany(VoucherEntry::class, 'ledger_account_id');
    }

    /**
     * Get ledger transactions.
     */
    public function ledgerTransactions(): HasMany
    {
        return $this->hasMany(LedgerTransaction::class, 'ledger_account_id');
    }

    /**
     * Scope for active accounts.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for system accounts.
     */
    public function scopeSystem($query)
    {
        return $query->where('is_system', true);
    }

    /**
     * Scope for control accounts.
     */
    public function scopeControlAccounts($query)
    {
        return $query->where('is_control_account', true);
    }

    /**
     * Scope by type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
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

    /**
     * Scope for primary cash account (strictly prioritizes CASH001, never Petty Cash).
     */
    public function scopePrimaryCash($query)
    {
        return $query->where('type', 'asset')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('code', self::CODE_PRIMARY_CASH)
                    ->orWhere('code', '1010')
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%main cash%']);
            });
    }

    /**
     * Scope for petty cash account (CASH002).
     */
    public function scopePettyCash($query)
    {
        return $query->where('type', 'asset')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('code', self::CODE_PETTY_CASH)
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%petty cash%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%petty%']);
            });
    }

    /**
     * Resolve the primary operating cash account (strict priority on CASH001 / Main Cash, never Petty Cash).
     */
    public static function getPrimaryCashAccount(?string $tenantId = null): ?self
    {
        $query = static::query()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('type', 'asset')
            ->where('is_active', true);

        // 1. Strict priority: Code CASH001
        $account = (clone $query)->where('code', self::CODE_PRIMARY_CASH)->first();
        if ($account) {
            return $account;
        }

        // 2. Explicit name 'Main Cash'
        $account = (clone $query)
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%main cash%'])
                    ->orWhere('code', '1010');
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->first();

        if ($account) {
            return $account;
        }

        // 3. Fallback: Any cash account, strictly excluding Petty Cash (CASH002)
        return (clone $query)
            ->where('code', '!=', self::CODE_PETTY_CASH)
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%petty%'])
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%cash%'])
                    ->orWhere('code', 'like', '10%');
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->first();
    }

    /**
     * Resolve the petty cash account (CASH002 / Petty Cash).
     */
    public static function getPettyCashAccount(?string $tenantId = null): ?self
    {
        return static::query()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->pettyCash()
            ->orderByRaw("CASE WHEN code = '".self::CODE_PETTY_CASH."' THEN 1 ELSE 2 END")
            ->orderBy('sort_order', 'asc')
            ->first();
    }

    /**
     * Resolve the primary accounts payable account (strictly prioritizes PAY001 / Accounts Payable, never Tax/VAT Payable).
     */
    public static function getPrimaryPayableAccount(?string $tenantId = null): ?self
    {
        $query = static::query()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('type', 'liability')
            ->where('is_active', true);

        // 1. Strict priority: Code PAY001
        $account = (clone $query)->where('code', self::CODE_PAYABLE)->first();
        if ($account) {
            return $account;
        }

        // 2. Explicit name 'Accounts Payable'
        $account = (clone $query)
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%accounts payable%'])
                    ->orWhere('code', '2000');
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->first();

        if ($account) {
            return $account;
        }

        // 3. Fallback: Any payable, strictly excluding Tax / VAT (TAX001)
        return (clone $query)
            ->where('code', '!=', 'TAX001')
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%tax%'])
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%vat%'])
            ->whereRaw('LOWER(name) LIKE ?', ['%payable%'])
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->first();
    }

    /**
     * Resolve the primary inventory asset account (strictly prioritizes INV001 / Finished Goods, excluding Raw/WIP).
     */
    public static function getPrimaryInventoryAccount(?string $tenantId = null): ?self
    {
        $query = static::query()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('type', 'asset')
            ->where('is_active', true);

        // 1. Strict priority: Code INV001
        $account = (clone $query)->where('code', self::CODE_INVENTORY)->first();
        if ($account) {
            return $account;
        }

        // 2. Explicit name 'Finished Goods' or 'Inventory'
        return (clone $query)
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%finished goods%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%inventory%']);
            })
            ->where('code', '!=', 'INV002')
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%raw%'])
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%wip%'])
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->first();
    }

    /**
     * Get balance for display.
     */
    public function getDisplayBalanceAttribute(): float
    {
        return abs($this->current_balance);
    }
}
