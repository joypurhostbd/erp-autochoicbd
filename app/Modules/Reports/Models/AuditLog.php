<?php

namespace App\Modules\Reports\Models;

use App\Modules\Identity\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'user_type',
        'action',
        'model_type',
        'model_id',
        'model_name',
        'old_values',
        'new_values',
        'changes',
        'description',
        'ip_address',
        'user_agent',
        'route',
        'method',
        'request_data',
        'status',
        'error_message',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'changes' => 'array',
        'request_data' => 'array',
    ];

    /**
     * Action constants.
     */
    const ACTION_CREATE = 'create';

    const ACTION_UPDATE = 'update';

    const ACTION_DELETE = 'delete';

    const ACTION_VIEW = 'view';

    const ACTION_LOGIN = 'login';

    const ACTION_LOGOUT = 'logout';

    const ACTION_LOGIN_FAILED = 'login_failed';

    const ACTION_EXPORT = 'export';

    const ACTION_IMPORT = 'import';

    const ACTION_DOWNLOAD = 'download';

    const ACTION_UPLOAD = 'upload';

    const ACTION_APPROVE = 'approve';

    const ACTION_REJECT = 'reject';

    const ACTION_CANCEL = 'cancel';

    const ACTION_REFUND = 'refund';

    const ACTION_PIN_OVERRIDE = 'pin_override';

    const ACTION_PASSWORD_RESET = 'password_reset';

    const ACTION_SECURITY_UPDATE = 'security_update';

    const ACTION_OTHER = 'other';

    /**
     * Status constants.
     */
    const STATUS_SUCCESS = 'success';

    const STATUS_ERROR = 'error';

    const STATUS_WARNING = 'warning';

    /**
     * Sanitize request payload to prevent storing credentials.
     */
    public static function sanitizeRequestData(?array $data): ?array
    {
        if (empty($data)) {
            return null;
        }

        $sensitiveKeys = [
            'password',
            'password_confirmation',
            'current_password',
            'new_password',
            'pin',
            'manager_pin',
            'secret',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'token',
            'access_token',
            'card_number',
            'cvv',
            'credit_card',
            '_token',
        ];

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $sensitiveKeys, true)) {
                $data[$key] = '********';
            } elseif (is_array($value)) {
                $data[$key] = self::sanitizeRequestData($value);
            }
        }

        return $data;
    }

    /**
     * Log an action.
     */
    public static function log(
        string $action,
        ?string $modelType = null,
        ?int $modelId = null,
        ?string $modelName = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null,
        ?string $status = self::STATUS_SUCCESS,
        ?string $errorMessage = null
    ): self {
        $user = Auth::user();
        $request = request();

        $changes = null;
        if ($oldValues && $newValues) {
            $changes = [];
            foreach ($newValues as $key => $value) {
                if (! isset($oldValues[$key]) || $oldValues[$key] != $value) {
                    $changes[$key] = [
                        'old' => $oldValues[$key] ?? null,
                        'new' => $value,
                    ];
                }
            }
        }

        $rawRequestData = $request ? $request->except(['_token', 'password', 'password_confirmation']) : null;
        $sanitizedRequestData = self::sanitizeRequestData($rawRequestData);

        return self::create([
            'tenant_id' => tenant('id'),
            'user_id' => $user?->id ?? 'system',
            'user_type' => $user ? class_basename($user) : 'system',
            'action' => $action,
            'model_type' => $modelType,
            'model_id' => $modelId,
            'model_name' => $modelName,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'changes' => $changes,
            'description' => $description ?? self::generateDescription($action, $modelType, $modelName),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'route' => $request?->route()?->getName(),
            'method' => $request?->method(),
            'request_data' => $sanitizedRequestData,
            'status' => $status,
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Log a login or login_failed attempt (works without authenticated user).
     */
    public static function logLoginAttempt(
        string $action,
        ?string $email = null,
        ?string $userId = null,
        string $status = self::STATUS_SUCCESS,
        ?string $errorMessage = null
    ): self {
        $request = request();
        $rawRequestData = $request ? $request->except(['_token', 'password', 'password_confirmation']) : null;
        $sanitizedRequestData = self::sanitizeRequestData($rawRequestData);

        return self::create([
            'tenant_id' => tenant('id'),
            'user_id' => $userId ?? 'system',
            'user_type' => $userId ? 'User' : 'system',
            'action' => $action,
            'model_type' => User::class,
            'model_id' => is_numeric($userId) ? (int) $userId : null,
            'model_name' => $email,
            'old_values' => null,
            'new_values' => $email ? ['email' => $email] : null,
            'changes' => null,
            'description' => $action === self::ACTION_LOGIN
                ? "Successful login: {$email}"
                : "Failed login attempt: {$email}",
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'route' => $request?->route()?->getName(),
            'method' => $request?->method(),
            'request_data' => $sanitizedRequestData,
            'status' => $status,
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Generate default description for action.
     */
    protected static function generateDescription(string $action, ?string $modelType, ?string $modelName): string
    {
        $model = $modelName ?? ($modelType ? class_basename($modelType) : 'Item');

        return ucfirst(str_replace('_', ' ', $action)).' '.$model;
    }

    /**
     * User who performed the action (null when user_id is non-numeric, e.g. "system").
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the model that was audited (morphTo).
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo('model', 'model_type', 'model_id');
    }

    /**
     * Scope for filtering by action.
     */
    public function scopeForAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope for filtering by model.
     */
    public function scopeForModel($query, string $modelType, ?int $modelId = null)
    {
        $query->where('model_type', $modelType);
        if ($modelId) {
            $query->where('model_id', $modelId);
        }

        return $query;
    }

    /**
     * Scope for filtering by user.
     */
    public function scopeForUser($query, string $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for filtering by date range.
     */
    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }
}
