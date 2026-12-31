<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Income extends Model
{
    use Auditable, HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'income_number',
        'income_title',
        'income_date',
        'warehouse_id',
        'category',
        'user_id',
        'amount',
        'details',
        'created_by',
    ];

    protected $casts = [
        'income_date' => 'datetime',
        'amount' => 'decimal:2',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($income) {
            // Don't auto-generate income_number here - let controller handle it with proper transaction
            // This prevents race conditions
            if (empty($income->income_date)) {
                $income->income_date = now();
            }
            if (empty($income->created_by)) {
                $income->created_by = auth()->id();
            }
            if (empty($income->user_id) && auth()->check()) {
                $income->user_id = auth()->id();
            }
        });
    }

    /**
     * Generate a unique income number.
     * Must be called within a database transaction for proper locking.
     */
    public static function generateIncomeNumber(): string
    {
        $year = now()->year;
        $month = now()->format('m');
        $prefix = "INC-{$year}{$month}-";
        $tenantId = tenant('id');

        // Get all income numbers with this prefix for this tenant
        $existingNumbers = \DB::table('incomes')
            ->where('income_number', 'like', "{$prefix}%")
            ->where('tenant_id', $tenantId)
            ->lockForUpdate()
            ->pluck('income_number')
            ->toArray();

        // Find the highest number
        $maxNumber = 0;
        foreach ($existingNumbers as $number) {
            // Extract numeric part after prefix
            $numberPart = substr($number, strlen($prefix));
            // Handle formats: "0001" or "0001-123456"
            $numberPart = explode('-', $numberPart)[0];
            $num = (int) $numberPart;
            if ($num > $maxNumber) {
                $maxNumber = $num;
            }
        }

        $newNumber = $maxNumber + 1;
        $newIncomeNumber = $prefix.str_pad($newNumber, 4, '0', STR_PAD_LEFT);

        // Double-check uniqueness (in case of race condition)
        $maxAttempts = 100;
        $attempt = 0;
        while (\DB::table('incomes')->where('income_number', $newIncomeNumber)->where('tenant_id', $tenantId)->exists() && $attempt < $maxAttempts) {
            $newNumber++;
            $newIncomeNumber = $prefix.str_pad($newNumber, 4, '0', STR_PAD_LEFT);
            $attempt++;
        }

        // If still not unique, add microtime suffix as fallback
        if ($attempt >= $maxAttempts || \DB::table('incomes')->where('income_number', $newIncomeNumber)->where('tenant_id', $tenantId)->exists()) {
            $microtime = substr(str_replace('.', '', microtime(true)), -8);
            $newIncomeNumber = $prefix.str_pad($newNumber, 4, '0', STR_PAD_LEFT).'-'.$microtime;
        }

        return $newIncomeNumber;
    }

    /**
     * Get the warehouse that owns the income.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the user associated with the income.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user who created the income.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
