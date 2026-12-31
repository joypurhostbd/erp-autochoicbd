<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Traits\HasTenantScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'product_id',
        'variant_id',
        'warehouse_id',
        'batch_number',
        'manufacturing_date',
        'expiry_date',
        'quantity',
        'unit_cost',
        'selling_price',
        'profit_margin',
        'wholesale_selling_price',
        'total_cost',
        'reference_type',
        'reference_id',
        'received_date',
        'notes',
        'batch_number_prefix',
        'batch_number_format',
        'default_expiry_days',
        'expiry_warning_days',
        'default_expiry_date',
        'require_batch_on_purchase',
        'require_batch_on_sale',
    ];

    protected $casts = [
        'manufacturing_date' => 'date',
        'expiry_date' => 'date',
        'default_expiry_date' => 'date',
        'received_date' => 'date',
        'quantity' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'profit_margin' => 'decimal:2',
        'wholesale_selling_price' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'require_batch_on_purchase' => 'boolean',
        'require_batch_on_sale' => 'boolean',
    ];

    /**
     * Get the product that owns the batch.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The variant this batch holds, when the product is variable.
     *
     * Null for simple products. Without it two variants received under one lot number
     * would share a single batch row, blending their costs and prices together.
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Get the warehouse that owns the batch.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the reference model (morphTo).
     */
    public function reference()
    {
        return $this->morphTo();
    }

    /**
     * Get stock ledger entries for this batch.
     */
    public function stockLedgers(): HasMany
    {
        return $this->hasMany(StockLedger::class);
    }

    /**
     * Get serial/IMEI numbers under this batch (from PO receive or product create).
     */
    public function productSerials(): HasMany
    {
        return $this->hasMany(ProductSerial::class, 'batch_id');
    }

    /**
     * Check if batch is expired.
     */
    public function isExpired(): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        return $this->expiry_date->isPast();
    }

    /**
     * Check if batch is expiring soon.
     */
    public function isExpiringSoon(int $days = 30): bool
    {
        if (! $this->expiry_date) {
            return false;
        }
        if ($this->isExpired()) {
            return false;
        }

        return $this->expiry_date->lte(Carbon::now()->addDays($days));
    }

    /**
     * Get days until expiry.
     */
    public function daysUntilExpiry(): ?int
    {
        if (! $this->expiry_date) {
            return null;
        }

        return Carbon::now()->diffInDays($this->expiry_date, false);
    }

    /**
     * Get expiry status.
     */
    public function getExpiryStatusAttribute(): string
    {
        if (! $this->expiry_date) {
            return 'no_expiry';
        }
        if ($this->isExpired()) {
            return 'expired';
        }
        if ($this->isExpiringSoon(7)) {
            return 'expiring_soon';
        }
        if ($this->isExpiringSoon(30)) {
            return 'expiring_soon_30';
        }

        return 'valid';
    }
}
