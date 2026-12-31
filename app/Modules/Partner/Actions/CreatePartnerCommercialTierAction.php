<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\PartnerCommercialTier;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Str;

/**
 * Creates a new dynamic partner commercial tier.
 */
class CreatePartnerCommercialTierAction extends Action
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function run(array $data): PartnerCommercialTier
    {
        return $this->transaction(function () use ($data) {
            $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);

            return PartnerCommercialTier::create([
                'name' => trim((string) $data['name']),
                'slug' => $slug,
                'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                'default_max_tenants_quota' => isset($data['default_max_tenants_quota']) ? (int) $data['default_max_tenants_quota'] : 10,
                'min_wholesale_discount_percent' => isset($data['min_wholesale_discount_percent']) ? (int) $data['min_wholesale_discount_percent'] : 0,
                'badge_color' => ! empty($data['badge_color']) ? strtolower((string) $data['badge_color']) : 'slate',
                'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
                'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : true,
            ]);
        });
    }
}
