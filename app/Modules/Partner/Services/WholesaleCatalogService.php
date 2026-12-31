<?php

declare(strict_types=1);

namespace App\Modules\Partner\Services;

use App\Modules\Partner\Dtos\WholesaleCatalogDto;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\SuperAdmin\Models\Module;
use RuntimeException;

/**
 * Resolves wholesale capabilities, module permissions, and resource limits
 * for a Partner based on their governing contract.
 */
class WholesaleCatalogService
{
    /**
     * Retrieve the wholesale catalog envelope for a given partner.
     */
    public function getCatalogForPartner(Partner $partner): WholesaleCatalogDto
    {
        $contract = $partner->activeContract;
        if (! $contract) {
            throw new RuntimeException("No active wholesale contract found for Partner [ID: {$partner->id}].");
        }

        return $this->getCatalogForContract($contract);
    }

    /**
     * Formulate the wholesale catalog DTO for a specific contract.
     */
    public function getCatalogForContract(PartnerContract $contract): WholesaleCatalogDto
    {
        $allowedSlugs = $contract->allowed_modules;

        $modulesQuery = Module::query()->where('is_active', true);

        if ($allowedSlugs !== null) {
            $modulesQuery->whereIn('slug', $allowedSlugs);
        } elseif ($contract->platform_plan_id) {
            // Inherit modules from platform plan if available
            $planModuleIds = $contract->platformPlan?->modules()->pluck('modules.id')->all();
            if (! empty($planModuleIds)) {
                $modulesQuery->whereIn('id', $planModuleIds);
            }
        }

        $modules = $modulesQuery->orderBy('sort_order')->get()->map(function (Module $module) {
            return [
                'id' => $module->id,
                'name' => $module->name,
                'slug' => $module->slug,
                'category' => $module->category,
                'icon' => $module->icon,
                'description' => $module->description,
            ];
        })->all();

        return new WholesaleCatalogDto(
            contract_id: $contract->id,
            partner_id: $contract->partner_id,
            platform_plan_id: $contract->platform_plan_id,
            platform_plan_name: $contract->platformPlan?->name,
            wholesale_price: (float) $contract->wholesale_price,
            minimum_retail_price: (float) $contract->minimum_retail_price,
            maximum_retail_discount_percent: $contract->maximum_retail_discount_percent,
            max_tenants: $contract->max_tenants,
            allowed_modules: $modules,
            resource_ceilings: $contract->resource_ceilings ?? [],
            billing_frequency: $contract->billing_frequency ?? 'monthly',
            is_operable: $contract->isOperable(),
            starts_at: $contract->starts_at?->toIso8601String(),
            ends_at: $contract->ends_at?->toIso8601String(),
        );
    }
}
