<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;

class ImagePackage extends Model
{
    protected $connection = 'central';

    protected $table = 'image_packages';

    protected $fillable = [
        'name',
        'credits',
        'price',
        'cost_per_image',
        'badge',
        'features',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'credits' => 'integer',
        'price' => 'decimal:2',
        'cost_per_image' => 'decimal:4',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'features' => 'array',
    ];

    protected $appends = [
        'effective_rate',
    ];

    /**
     * Get the effective rate per image for this package.
     */
    public function getEffectiveRateAttribute(): float
    {
        if ($this->cost_per_image && (float) $this->cost_per_image > 0) {
            return (float) $this->cost_per_image;
        }

        if ($this->credits > 0) {
            return round((float) $this->price / $this->credits, 4);
        }

        return 5.0000;
    }
}
