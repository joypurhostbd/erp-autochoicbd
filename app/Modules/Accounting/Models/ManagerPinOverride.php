<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Settings\Models\Setting;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

class ManagerPinOverride extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'action_type',
        'reference_type',
        'reference_id',
        'user_id',
        'manager_id',
        'pin_used',
        'reason',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Action type constants.
     */
    const ACTION_DISCOUNT = 'discount';

    const ACTION_REFUND = 'refund';

    const ACTION_DELETE_ITEM = 'delete_item';

    const ACTION_PRICE_CHANGE = 'price_change';

    const ACTION_FORCE_CHECKOUT = 'force_checkout';

    const ACTION_OVERRIDE_LIMIT = 'override_limit';

    const ACTION_OTHER = 'other';

    const ACTION_VIEW_DASHBOARD = 'view_dashboard';

    const ACTION_VIEW_INCOME = 'view_income';

    const ACTION_VIEW_SALES_ORDERS = 'view_sales_orders';

    const ACTION_VIEW_PDF = 'view_pdf';

    /**
     * User who performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Manager who authorized the override.
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Log a manager PIN override.
     */
    public static function log(
        string $actionType,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $userId = null,
        ?string $managerId = null,
        ?string $pinUsed = null,
        ?string $reason = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): self {
        return self::create([
            'tenant_id' => tenant('id'),
            'action_type' => $actionType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'user_id' => $userId ?? auth()->id(),
            'manager_id' => $managerId ?? auth()->id(),
            'pin_used' => $pinUsed ? substr($pinUsed, -4) : null, // Store only last 4 digits
            'reason' => $reason,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Verify manager PIN.
     */
    public static function verifyPin(string $pin): bool
    {
        $storedPin = Setting::getValue('manager_pin');

        if (! $storedPin) {
            return false; // PIN not configured
        }

        return Hash::check($pin, $storedPin);
    }
}
