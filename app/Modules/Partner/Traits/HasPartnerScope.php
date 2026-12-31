<?php

declare(strict_types=1);

namespace App\Modules\Partner\Traits;

use App\Modules\Partner\Scopes\PartnerScope;
use App\Modules\Partner\Services\PartnerContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Trait providing automatic partner isolation and attribute assignment
 * to partner-owned entities on the Central database.
 */
trait HasPartnerScope
{
    /**
     * Boot the partner scope trait.
     */
    protected static function bootHasPartnerScope(): void
    {
        static::addGlobalScope(new PartnerScope);

        static::creating(function ($model) {
            $context = app(PartnerContext::class);
            $partnerId = $context->partnerId();

            if ($partnerId !== null && empty($model->partner_id)) {
                $model->partner_id = $partnerId;
            }
        });
    }

    /**
     * Scope a query to ignore the active partner constraint (e.g. for SuperAdmin operations).
     */
    public function scopeWithoutPartnerScope(Builder $builder): Builder
    {
        return $builder->withoutGlobalScope(PartnerScope::class);
    }
}
