<?php

declare(strict_types=1);

namespace App\Modules\Partner\Casts;

use App\Modules\Partner\Enums\PartnerTier;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Custom attribute cast supporting both baseline PartnerTier enum cases
 * and dynamic database-driven commercial tier slugs.
 */
class PartnerTierCast implements CastsAttributes
{
    /**
     * Cast the given value from the database.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return null;
        }

        $enumValue = PartnerTier::tryFrom((string) $value);

        return $enumValue ?? (string) $value;
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value instanceof PartnerTier) {
            return $value->value;
        }

        return $value !== null ? (string) $value : null;
    }
}
