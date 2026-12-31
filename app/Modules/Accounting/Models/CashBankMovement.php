<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashBankMovement extends Model
{
    const TYPE_DEPOSIT = 'deposit';       // Cash → Bank

    const TYPE_WITHDRAWAL = 'withdrawal'; // Bank → Cash

    const TYPE_ADD_CASH = 'add_cash';     // Add cash to store (no bank)

    const TYPE_REMOVE_CASH = 'remove_cash'; // Remove cash from store (no bank)

    protected $fillable = [
        'tenant_id',
        'cash_register_session_id',
        'type',
        'bank_id',
        'warehouse_id',
        'amount',
        'transferred_at',
        'reference_number',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transferred_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($movement) {
            if (empty($movement->cash_register_session_id) && $movement->warehouse_id) {
                $sessionId = CashRegisterSessionService::resolveActiveSessionId($movement->warehouse_id, auth()->id());
                if ($sessionId) {
                    $movement->cash_register_session_id = $sessionId;
                }
            }
        });
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class);
    }
}
