<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Identity\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingYear extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'year_name',
        'start_date',
        'end_date',
        'is_current',
        'is_locked',
        'closed_by',
        'closed_at',
        'closing_notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_current' => 'boolean',
        'is_locked' => 'boolean',
        'closed_at' => 'datetime',
    ];

    /**
     * Get the user who closed the year.
     */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * Scope for current year.
     */
    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    /**
     * Scope for locked years.
     */
    public function scopeLocked($query)
    {
        return $query->where('is_locked', true);
    }

    /**
     * Lock the year.
     */
    public function lock(int $userId, ?string $notes = null): void
    {
        $this->is_locked = true;
        $this->closed_by = $userId;
        $this->closed_at = now();
        $this->closing_notes = $notes;
        $this->save();
    }
}
