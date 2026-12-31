<?php

declare(strict_types=1);

namespace App\Modules\Partner\Scopes;

use App\Modules\Partner\Services\PartnerContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global Eloquent scope that automatically constrains queries to the
 * currently active Partner organization context, preventing any cross-partner data leakage.
 */
class PartnerScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(PartnerContext::class);
        $partnerId = $context->partnerId();

        if ($partnerId !== null) {
            $builder->where($model->qualifyColumn('partner_id'), $partnerId);
        }
    }
}
