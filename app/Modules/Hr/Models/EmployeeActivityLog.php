<?php

namespace App\Modules\Hr\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeActivityLog extends Model
{
    protected $fillable = [
        'tenant_id',
        'employee_id',
        'user_id',
        'action',
        'model_type',
        'model_id',
        'description',
        'metadata',
        'ip_address',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function log(int $employeeId, string $action, ?string $description = null, ?array $metadata = null): self
    {
        return self::create([
            'tenant_id' => tenant('id'),
            'employee_id' => $employeeId,
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata,
            'ip_address' => request()?->ip(),
        ]);
    }
}
