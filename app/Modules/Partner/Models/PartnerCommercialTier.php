<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Dynamic Commercial Tier entity for B2B Partners / Resellers.
 *
 * Stored on the central database (connection = 'central').
 */
class PartnerCommercialTier extends Model
{
    use SoftDeletes;

    protected $connection = 'central';

    protected $table = 'partner_commercial_tiers';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'default_max_tenants_quota',
        'min_wholesale_discount_percent',
        'badge_color',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'default_max_tenants_quota' => 'integer',
        'min_wholesale_discount_percent' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    /* ── Relationships ──────────────────────────────────── */

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class, 'tier', 'slug');
    }

    /* ── Scopes ─────────────────────────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /* ── Helpers & Accessors ────────────────────────────── */

    public function getBadgeClassesAttribute(): string
    {
        return match (strtolower($this->badge_color ?? 'slate')) {
            'blue' => 'bg-blue-50 text-blue-700 border-blue-200',
            'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
            'purple' => 'bg-purple-50 text-purple-700 border-purple-200',
            'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rose' => 'bg-rose-50 text-rose-700 border-rose-200',
            'indigo' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'cyan' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            default => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    }
}
