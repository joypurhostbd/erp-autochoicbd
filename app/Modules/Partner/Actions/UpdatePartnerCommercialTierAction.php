<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\PartnerCommercialTier;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Str;

/**
 * Updates an existing dynamic partner commercial tier.
 */
class UpdatePartnerCommercialTierAction extends Action
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function run(PartnerCommercialTier $tier, array $data): PartnerCommercialTier
    {
        return $this->transaction(function () use ($tier, $data) {
            $updateData = [];

            if (isset($data['name'])) {
                $updateData['name'] = trim((string) $data['name']);
            }

            if (! empty($data['slug'])) {
                $updateData['slug'] = Str::slug((string) $data['slug']);
            }

            if (array_key_exists('description', $data)) {
                $updateData['description'] = $data['description'] !== null ? trim((string) $data['description']) : null;
            }

            if (isset($data['default_max_tenants_quota'])) {
                $updateData['default_max_tenants_quota'] = (int) $data['default_max_tenants_quota'];
            }

            if (isset($data['min_wholesale_discount_percent'])) {
                $updateData['min_wholesale_discount_percent'] = (int) $data['min_wholesale_discount_percent'];
            }

            if (isset($data['badge_color'])) {
                $updateData['badge_color'] = strtolower((string) $data['badge_color']);
            }

            if (isset($data['sort_order'])) {
                $updateData['sort_order'] = (int) $data['sort_order'];
            }

            if (isset($data['is_active'])) {
                $updateData['is_active'] = (bool) $data['is_active'];
            }

            $tier->update($updateData);

            return $tier->fresh();
        });
    }
}
