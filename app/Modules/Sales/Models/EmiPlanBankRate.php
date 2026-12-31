<?php

namespace App\Modules\Sales\Models;

use App\Modules\Banking\Models\Bank;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmiPlanBankRate extends Model
{
    protected $fillable = [
        'tenant_id',
        'emi_plan_id',
        'bank_id',
        'interest_rate',
    ];

    protected $casts = [
        'interest_rate' => 'decimal:2',
    ];

    public function emiPlan(): BelongsTo
    {
        return $this->belongsTo(EmiPlan::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }
}
