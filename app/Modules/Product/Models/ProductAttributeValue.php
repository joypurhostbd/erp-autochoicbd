<?php

namespace App\Modules\Product\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductAttributeValue extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'attribute_id',
        'value',
        'display_value',
        'unit_quantity',
        'color_code',
        'image',
        'sort_order',
    ];

    protected $casts = [
        'unit_quantity' => 'decimal:4',
        'sort_order' => 'integer',
    ];

    /**
     * Get the attribute that owns this value.
     */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class, 'attribute_id');
    }

    /**
     * Get variants that use this attribute value.
     */
    public function variants(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductVariant::class,
            'product_variant_attribute_value',
            'attribute_value_id',
            'variant_id'
        )
            ->withTimestamps();
    }

    /**
     * Get display value or fallback to value.
     */
    public function getDisplayValueAttribute($value): string
    {
        return $value ?: $this->value;
    }
}
