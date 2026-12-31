<?php

namespace App\Modules\Product\Models;

use App\Modules\Inventory\Models\Warehouse;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductVariant extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'product_id',
        'sku',
        'barcode',
        'name',
        'price',
        'profit_margin',
        'wholesale_price',
        'cost',
        'stock_quantity',
        'warehouse_id',
        'image',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'profit_margin' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'cost' => 'decimal:2',
        'stock_quantity' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get the product that owns the variant.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the warehouse for this variant.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get attribute values for this variant.
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductAttributeValue::class,
            'product_variant_attribute_value',
            'variant_id',
            'attribute_value_id'
        )
            ->withPivot('attribute_id')
            ->withTimestamps();
    }

    /**
     * Sync pivot rows on product_variant_attribute_value (includes attribute_id on pivot).
     *
     * @param  array<int|string>  $valueIds
     */
    public function syncAttributeValuesFromIds(array $valueIds): void
    {
        $sync = [];
        foreach ($valueIds as $vid) {
            $vid = (int) $vid;
            if ($vid <= 0) {
                continue;
            }
            $val = ProductAttributeValue::find($vid);
            if ($val) {
                $sync[$vid] = ['attribute_id' => $val->attribute_id];
            }
        }
        $this->attributeValues()->sync($sync);
    }

    /**
     * Get display name for variant.
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->name) {
            return $this->name;
        }

        $attributes = $this->attributeValues()
            ->with('attribute')
            ->get()
            ->map(function ($value) {
                return $value->attribute->name.': '.$value->value;
            })
            ->implode(', ');

        return $this->product->name.($attributes ? ' ('.$attributes.')' : '');
    }

    /**
     * Get variant SKU or generate from product SKU.
     */
    public function getSkuOrGeneratedAttribute(): string
    {
        return $this->sku ?: ($this->product->sku.'-V'.$this->id);
    }

    /**
     * Quantity multiplier from selected attribute values (1 by default).
     * Example: value "Box" with unit_quantity=12 means 1 ordered box = 12 base units.
     */
    public function unitMultiplier(): float
    {
        $values = $this->relationLoaded('attributeValues')
            ? $this->attributeValues
            : $this->attributeValues()->get();

        $multiplier = 1.0;
        foreach ($values as $value) {
            $q = (float) ($value->unit_quantity ?? 1);
            if ($q > 0) {
                $multiplier *= $q;
            }
        }

        return max(1.0, $multiplier);
    }

    /**
     * Get effective wholesale price for variant, falling back to product wholesale price or variant price.
     */
    public function getEffectiveWholesalePrice(?Product $product = null): float
    {
        $wp = (float) ($this->wholesale_price ?? 0);
        if ($wp > 0) {
            return $wp;
        }

        $parent = $product ?? $this->product;
        if ($parent && (float) ($parent->wholesale_selling_price ?? 0) > 0) {
            return (float) $parent->wholesale_selling_price;
        }

        return (float) ($this->price ?? 0);
    }
}
