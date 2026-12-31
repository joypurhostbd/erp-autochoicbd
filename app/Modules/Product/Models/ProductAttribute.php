<?php

namespace App\Modules\Product\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductAttribute extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'type',
        'is_required',
        'sort_order',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Attribute type constants.
     */
    const TYPE_SELECT = 'select';

    const TYPE_TEXT = 'text';

    const TYPE_NUMBER = 'number';

    const TYPE_COLOR = 'color';

    const TYPE_IMAGE = 'image';

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($attribute) {
            if (empty($attribute->slug)) {
                $attribute->slug = \Str::slug($attribute->name);
            }
        });
    }

    /**
     * Get the values for this attribute.
     */
    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class, 'attribute_id');
    }

    /**
     * Get all available attribute types.
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_SELECT => 'Select (sizes, colors, options)',
            self::TYPE_TEXT => 'Text',
            self::TYPE_NUMBER => 'Number',
            self::TYPE_COLOR => 'Color',
            self::TYPE_IMAGE => 'Image',
        ];
    }
}
