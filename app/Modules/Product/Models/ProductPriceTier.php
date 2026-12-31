<?php

namespace App\Modules\Product\Models;

use App\Modules\Crm\Models\Customer;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPriceTier extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'product_id',
        'tier_type',
        'tier_name',
        'tier_key',
        'price',
        'min_quantity',
        'max_quantity',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'min_quantity' => 'decimal:2',
        'max_quantity' => 'decimal:2',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Tier type constants.
     */
    const TYPE_CUSTOMER_GROUP = 'customer_group';

    const TYPE_QUANTITY = 'quantity';

    /**
     * Customer group tier keys.
     */
    const GROUP_RETAIL = 'retail';

    const GROUP_WHOLESALE = 'wholesale';

    const GROUP_VIP = 'vip';

    /**
     * Get the product that owns this price tier.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Scope for customer group tiers.
     */
    public function scopeCustomerGroup($query)
    {
        return $query->where('tier_type', self::TYPE_CUSTOMER_GROUP);
    }

    /**
     * Scope for quantity tiers.
     */
    public function scopeQuantity($query)
    {
        return $query->where('tier_type', self::TYPE_QUANTITY);
    }

    /**
     * Scope for active tiers.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get price tier for a customer group.
     */
    public static function getPriceForCustomerGroup($productId, $customerGroup)
    {
        return static::where('product_id', $productId)
            ->where('tier_type', self::TYPE_CUSTOMER_GROUP)
            ->where('tier_key', $customerGroup)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Get price tier for a quantity.
     */
    public static function getPriceForQuantity($productId, $quantity)
    {
        return static::where('product_id', $productId)
            ->where('tier_type', self::TYPE_QUANTITY)
            ->where('is_active', true)
            ->where(function ($query) use ($quantity) {
                $query->where(function ($q) use ($quantity) {
                    $q->whereNull('min_quantity')
                        ->orWhere('min_quantity', '<=', $quantity);
                })
                    ->where(function ($q) use ($quantity) {
                        $q->whereNull('max_quantity')
                            ->orWhere('max_quantity', '>=', $quantity);
                    });
            })
            ->orderBy('min_quantity', 'desc') // Get the highest applicable tier
            ->first();
    }
}
