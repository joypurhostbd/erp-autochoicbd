<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Identity\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AccountingAuditLog extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'action_type',
        'model_type',
        'model_id',
        'field_name',
        'old_value',
        'new_value',
        'description',
        'user_id',
        'ip_address',
        'user_agent',
    ];

    /**
     * Get the user who performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the model that was changed.
     */
    public function model(): MorphTo
    {
        return $this->morphTo('model', 'model_type', 'model_id');
    }

    /**
     * Log an accounting action.
     */
    public static function log(string $actionType, $model, ?string $fieldName = null, $oldValue = null, $newValue = null, ?string $description = null): void
    {
        static::create([
            'tenant_id' => tenant('id'),
            'action_type' => $actionType,
            'model_type' => get_class($model),
            'model_id' => $model->id,
            'field_name' => $fieldName,
            'old_value' => $oldValue ? json_encode($oldValue) : null,
            'new_value' => $newValue ? json_encode($newValue) : null,
            'description' => $description,
            'user_id' => auth()->id() ?? ($model->created_by ?? ($model->user_id ?? User::first()?->id ?? 1)),
            'ip_address' => request()?->ip() ?? '127.0.0.1',
            'user_agent' => request()?->userAgent() ?? 'System Console',
        ]);
    }
}
