<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use Auditable, HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'address',
        'city',
        'state',
        'zip_code',
        'country',
        'phone',
        'email',
        'description',
        'is_default',
        'is_active',
        'timezone',
        'currency',
        'tax_rate',
        'tax_name',
        'receipt_header',
        'receipt_footer',
        'receipt_show_logo',
        'receipt_show_qr',
        'receipt_template',
        'logo',
        'website',
        'fax',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'tax_rate' => 'decimal:2',
        'receipt_show_logo' => 'boolean',
        'receipt_show_qr' => 'boolean',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($warehouse) {
            // If this is set as default, unset other defaults
            if ($warehouse->is_default) {
                static::where('tenant_id', tenant('id'))
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });

        static::updating(function ($warehouse) {
            // If this is set as default, unset other defaults
            if ($warehouse->is_default) {
                static::where('tenant_id', tenant('id'))
                    ->where('id', '!=', $warehouse->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });
    }

    /**
     * Get the stock ledgers for the warehouse.
     */
    public function stockLedgers(): HasMany
    {
        return $this->hasMany(StockLedger::class);
    }

    /**
     * Get cash register sessions for the warehouse.
     */
    public function cashRegisterSessions(): HasMany
    {
        return $this->hasMany(CashRegisterSession::class);
    }

    /**
     * Get active cash register session for the warehouse.
     */
    public function activeCashRegisterSession()
    {
        return $this->hasOne(CashRegisterSession::class)
            ->where('status', CashRegisterSession::STATUS_OPEN)
            ->latest();
    }

    /**
     * Resolve the default warehouse ID for a user or staff member.
     * Hierarchy:
     * 1. User's currently active open cash register session
     * 2. User's most recent cash register session
     * 3. Session stored warehouse_id
     * 4. Tenant's default active warehouse
     * 5. First active warehouse
     */
    public static function resolveDefaultWarehouseId(?int $userId = null): ?int
    {
        $targetUserId = $userId ?? auth()->id();

        if ($targetUserId && class_exists(CashRegisterSession::class)) {
            $activeWhId = CashRegisterSession::where('user_id', $targetUserId)
                ->where('status', CashRegisterSession::STATUS_OPEN)
                ->value('warehouse_id');

            if ($activeWhId) {
                return (int) $activeWhId;
            }

            $recentWhId = CashRegisterSession::where('user_id', $targetUserId)
                ->latest('opened_at')
                ->value('warehouse_id');

            if ($recentWhId) {
                return (int) $recentWhId;
            }
        }

        if (session()->has('warehouse_id') && session('warehouse_id')) {
            return (int) session('warehouse_id');
        }

        $defaultWh = static::where('is_active', true)->where('is_default', true)->value('id');
        if ($defaultWh) {
            return (int) $defaultWh;
        }

        $firstActive = static::where('is_active', true)->value('id');
        if ($firstActive) {
            return (int) $firstActive;
        }

        return static::value('id');
    }
}
