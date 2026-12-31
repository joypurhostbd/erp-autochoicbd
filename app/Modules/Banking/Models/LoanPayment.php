<?php

declare(strict_types=1);

namespace App\Modules\Banking\Models;

use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanPayment extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'loan_id',
        'loan_installment_id',
        'payment_number',
        'payment_date',
        'principal_paid',
        'interest_paid',
        'total_paid',
        'payment_method',
        'bank_id',
        'warehouse_id',
        'voucher_id',
        'cashbank_movement_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'principal_paid' => 'decimal:2',
        'interest_paid' => 'decimal:2',
        'total_paid' => 'decimal:2',
    ];

    public static function generatePaymentNumber(): string
    {
        $yearMonth = now()->format('Ym');
        $prefix = "LNP-{$yearMonth}-";
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        $existingNumbers = static::where('tenant_id', $tenantId)
            ->where('payment_number', 'like', "{$prefix}%")
            ->pluck('payment_number')
            ->toArray();

        $maxNumber = 0;
        foreach ($existingNumbers as $number) {
            $numberPart = substr($number, strlen($prefix));
            $numberPart = preg_replace('/-[0-9]+$/', '', $numberPart);
            $num = (int) $numberPart;
            if ($num > $maxNumber) {
                $maxNumber = $num;
            }
        }

        return $prefix.str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(LoanInstallment::class, 'loan_installment_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    public function cashbankMovement(): BelongsTo
    {
        return $this->belongsTo(CashBankMovement::class, 'cashbank_movement_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
