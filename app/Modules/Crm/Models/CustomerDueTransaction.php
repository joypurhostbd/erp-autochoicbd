<?php

namespace App\Modules\Crm\Models;

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CustomerDueTransaction extends Model
{
    protected $table = 'customer_due_transactions';

    const TYPE_DEBIT = 'debit';

    const TYPE_PAYMENT = 'payment';

    const TYPE_CREDIT = 'credit';

    const TYPE_ADJUSTMENT = 'adjustment';

    protected $fillable = [
        'tenant_id',
        'cash_register_session_id',
        'customer_id',
        'amount',
        'type',
        'note',
        'payment_method',
        'payment_bank_id',
        'reference_type',
        'reference_id',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            if (empty($transaction->cash_register_session_id) && $transaction->payment_method === 'cash') {
                $sessionId = CashRegisterSessionService::resolveActiveSessionId(null, auth()->id());
                if ($sessionId) {
                    $transaction->cash_register_session_id = $sessionId;
                }
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class);
    }
}
