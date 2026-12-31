<?php

namespace App\Modules\Banking\Models;

use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Sales\Models\EmiPlanBankRate;
use App\Modules\Sales\Models\Payment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bank extends Model
{
    protected $fillable = [
        'tenant_id',
        'ledger_account_id',
        'name',
        'code',
        'branch_name',
        'account_number',
        'account_holder_name',
        'opening_balance',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Transfers out from this bank. */
    public function transfersOut(): HasMany
    {
        return $this->hasMany(BankTransfer::class, 'from_bank_id')->orderByDesc('transferred_at');
    }

    /** Transfers in to this bank. */
    public function transfersIn(): HasMany
    {
        return $this->hasMany(BankTransfer::class, 'to_bank_id')->orderByDesc('transferred_at');
    }

    /**
     * EMI plan interest rates for this bank (bank-wise interest).
     */
    public function emiPlanBankRates(): HasMany
    {
        return $this->hasMany(EmiPlanBankRate::class);
    }
}
