<?php

namespace App\Modules\Hr\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shift extends Model
{
    protected $fillable = [
        'tenant_id',
        'employee_id',
        'user_id',
        'cash_float_open',
        'cash_float_close',
        'started_at',
        'ended_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'cash_float_open' => 'decimal:2',
        'cash_float_close' => 'decimal:2',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    const STATUS_OPEN = 'open';

    const STATUS_CLOSED = 'closed';

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getDurationMinutesAttribute(): ?int
    {
        if (! $this->started_at || ! $this->ended_at) {
            return null;
        }

        return (int) $this->started_at->diffInMinutes($this->ended_at);
    }

    public function getCashVarianceAttribute(): ?float
    {
        if ($this->cash_float_close === null) {
            return null;
        }

        return (float) ($this->cash_float_close - $this->cash_float_open);
    }
}
