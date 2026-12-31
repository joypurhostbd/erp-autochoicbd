<?php

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    /**
     * The connection name for the model.
     * Modules are stored in the central database, not tenant databases.
     */
    protected $connection = 'central';

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'icon',
        'description',
        'actions',
        'category',
        'is_core',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_core' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'parent_id' => 'integer',
        'actions' => 'array',
    ];

    /**
     * Plans that have this module.
     */
    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class, 'plan_module')
            ->withTimestamps();
    }

    /**
     * Get the parent module.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'parent_id');
    }

    /**
     * Get the child modules (sub-modules).
     */
    public function children(): HasMany
    {
        return $this->hasMany(Module::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * Get child modules (sub-sub-modules) through children.
     */
    public function grandchildren(): HasMany
    {
        return $this->hasManyThrough(
            Module::class,
            Module::class,
            'parent_id',
            'parent_id',
            'id',
            'id'
        )->orderBy('sort_order');
    }

    /**
     * Check if this module is a parent module.
     */
    public function isParent(): bool
    {
        return $this->children()->exists();
    }

    /**
     * Check if this module is a sub-module.
     */
    public function isSubModule(): bool
    {
        return ! is_null($this->parent_id);
    }

    public function getDepth(): int
    {
        if ($this->parent_id === null) {
            return 0;
        }

        if ($this->relationLoaded('parent') && $this->parent) {
            return 1 + $this->parent->getDepth();
        }

        $depth = 0;
        $cursor = $this;
        while ($cursor && $cursor->parent_id !== null && $depth < 10) {
            $depth++;
            $cursor = $cursor->parent;
        }

        return $depth;
    }

    /**
     * Get active modules.
     */
    public static function active()
    {
        return static::where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Get modules by category.
     */
    public static function byCategory(string $category)
    {
        return static::where('category', $category)->where('is_active', true)->orderBy('sort_order');
    }
}
