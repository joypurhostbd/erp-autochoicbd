<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Settings\Models\Setting;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegisterSession extends Model
{
    use Auditable, HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'warehouse_id',
        'user_id',
        'session_number',
        'opening_cash',
        'expected_cash',
        'actual_cash',
        'cash_difference',
        'opened_at',
        'closed_at',
        'closed_by',
        'status',
        'notes',
    ];

    protected $casts = [
        'opening_cash' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'actual_cash' => 'decimal:2',
        'cash_difference' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    /**
     * Status constants.
     */
    const STATUS_OPEN = 'open';

    const STATUS_CLOSED = 'closed';

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($session) {
            if (empty($session->session_number)) {
                $session->session_number = static::generateSessionNumber();
            }
            if (empty($session->opened_at)) {
                $session->opened_at = now();
            }
            if (empty($session->user_id)) {
                $session->user_id = auth()->id();
            }
        });
    }

    /**
     * Generate unique session number.
     */
    public static function generateSessionNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "REG-{$date}-";

        $lastSession = static::where('session_number', 'like', "{$prefix}%")
            ->orderBy('session_number', 'desc')
            ->first();

        if ($lastSession) {
            $lastNumber = (int) substr($lastSession->session_number, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return $prefix.$newNumber;
    }

    /**
     * Get the warehouse that owns the session.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the user who opened the session.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user who closed the session.
     */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function customerDueTransactions(): HasMany
    {
        return $this->hasMany(CustomerDueTransaction::class);
    }

    public function purchaseOrderPayments(): HasMany
    {
        return $this->hasMany(PurchaseOrderPayment::class);
    }

    public function cashBankMovements(): HasMany
    {
        return $this->hasMany(CashBankMovement::class);
    }

    public function salesReturnRefunds(): HasMany
    {
        return $this->hasMany(SalesReturnRefund::class);
    }

    /**
     * Get sales orders for this session.
     */
    public function getSalesOrdersAttribute()
    {
        return SalesOrder::where(function ($q) {
            $q->where('cash_register_session_id', $this->id)
                ->orWhere(function ($fallbackQ) {
                    $fallbackQ->whereNull('cash_register_session_id')
                        ->where('warehouse_id', $this->warehouse_id)
                        ->whereBetween('created_at', [$this->opened_at, $this->closed_at ?? now()]);
                });
        })
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->get();
    }

    /**
     * Calculate expected cash for this session.
     */
    public function calculateExpectedCash(): float
    {
        $breakdown = app(CashRegisterSessionService::class)->calculateSessionCashBreakdown($this);

        return (float) $breakdown['expected_cash'];
    }

    /**
     * Close the session.
     *
     * @param  float  $actualCash  Counted cash in drawer
     * @param  string|null  $notes  Optional closing notes
     * @param  float|null  $expectedCash  If provided, use this instead of calculateExpectedCash() (matches show/close form logic)
     */
    public function close(float $actualCash, ?string $notes = null, ?float $expectedCash = null): void
    {
        $this->expected_cash = $expectedCash !== null ? $expectedCash : $this->calculateExpectedCash();
        $this->actual_cash = $actualCash;
        $this->cash_difference = $actualCash - $this->expected_cash;
        $this->closed_at = now();
        $this->closed_by = auth()->id();
        $this->status = self::STATUS_CLOSED;
        $this->notes = $notes;
        $this->save();
    }

    /**
     * Check if session is open.
     */
    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    /**
     * Session is valid until the configured cutoff time of the day it was opened, in app timezone.
     * If opened after that cutoff time, valid until the same cutoff time on the next day.
     *
     * Previously this was hard-coded to 12:00 (noon). We now allow changing the cutoff
     * via tenant setting "cash_session_default_closing_time" (HH:MM, 24h). If the
     * setting is empty or invalid, we fall back to 12:00 to preserve legacy behavior.
     * Returns true if the session is open and that cutoff has passed (must be closed).
     */
    public function isStale(): bool
    {
        if ($this->status !== self::STATUS_OPEN || ! $this->opened_at) {
            return false;
        }
        $tz = config('app.timezone', 'UTC');
        $now = Carbon::now($tz);
        $openedAt = $this->opened_at->copy()->setTimezone($tz);

        // Determine cutoff time (HH:MM) from settings or default to 12:00
        $closingTime = Setting::getValue('cash_session_default_closing_time', null);
        $hour = 12;
        $minute = 0;
        if (is_string($closingTime) && preg_match('/^(\\d{2}):(\\d{2})$/', $closingTime, $matches)) {
            $h = (int) $matches[1];
            $m = (int) $matches[2];
            if ($h >= 0 && $h <= 23 && $m >= 0 && $m <= 59) {
                $hour = $h;
                $minute = $m;
            }
        }

        $cutoffBase = $openedAt->copy()->startOfDay()->setTime($hour, $minute, 0);
        if ($openedAt->gte($cutoffBase)) {
            $cutoff = $cutoffBase->copy()->addDay();
        } else {
            $cutoff = $cutoffBase;
        }

        return $now->gte($cutoff);
    }
}
