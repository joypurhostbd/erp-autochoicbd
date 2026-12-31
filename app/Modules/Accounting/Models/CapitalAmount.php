<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CapitalAmount extends Model
{
    use HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'capital_number',
        'capital_title',
        'capital_date',
        'warehouse_id',
        'user_id',
        'amount',
        'deposit_type',
        'deposit_bank_id',
        'cashbank_movement_id',
        'voucher_id',
        'details',
        'created_by',
    ];

    protected $casts = [
        'capital_date' => 'datetime',
        'amount' => 'decimal:2',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($capitalAmount) {
            if (empty($capitalAmount->capital_date)) {
                $capitalAmount->capital_date = now();
            }
            if (empty($capitalAmount->created_by)) {
                $capitalAmount->created_by = auth()->id();
            }
            if (empty($capitalAmount->user_id) && auth()->check()) {
                $capitalAmount->user_id = auth()->id();
            }
        });
    }

    /**
     * Generate a unique capital number.
     * Must be called within a database transaction for proper locking.
     */
    public static function generateCapitalNumber(): string
    {
        $year = now()->year;
        $month = now()->format('m');
        $prefix = "CAP-{$year}{$month}-";
        $tenantId = tenant('id');

        // Get all capital numbers with this prefix for this tenant
        $existingNumbers = \DB::table('capital_amounts')
            ->where('capital_number', 'like', "{$prefix}%")
            ->where('tenant_id', $tenantId)
            ->lockForUpdate()
            ->pluck('capital_number')
            ->toArray();

        // Find the highest number
        $maxNumber = 0;
        foreach ($existingNumbers as $number) {
            // Extract numeric part after prefix
            $numberPart = substr($number, strlen($prefix));
            // Remove any suffix (from microtime fallback)
            $numberPart = preg_replace('/-[0-9]+$/', '', $numberPart);
            $num = (int) $numberPart;
            if ($num > $maxNumber) {
                $maxNumber = $num;
            }
        }

        // Generate next number
        $nextNumber = str_pad($maxNumber + 1, 4, '0', STR_PAD_LEFT);

        return $prefix.$nextNumber;
    }

    /**
     * Get the warehouse.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    /**
     * Get the user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the user who created the capital amount record.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function depositBank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'deposit_bank_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashBankMovement::class, 'cashbank_movement_id', 'id');
    }

    public function cashMovement(): BelongsTo
    {
        return $this->belongsTo(CashBankMovement::class, 'cashbank_movement_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }
}
