<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Dtos\UpdatePlanDto;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;

/**
 * Update an existing plan.
 */
class UpdatePlanAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    public function run(Plan $plan, UpdatePlanDto|array $data): Plan
    {
        $dto = $data instanceof UpdatePlanDto ? $data : UpdatePlanDto::fromArray($data);
        $oldSlug = (string) $plan->slug;

        return $this->transaction(function () use ($plan, $dto, $oldSlug) {
            $updateData = [
                'name' => $dto->name,
                'slug' => $dto->slug,
                'description' => $dto->description,
                'price' => $dto->price,
                'yearly_price' => $dto->yearly_price,
                'billing_period' => $dto->billing_period,
                'trial_days' => $dto->trial_days,
                'max_users' => $dto->max_users,
                'max_products' => $dto->max_products,
                'max_warehouses' => $dto->max_warehouses,
                'max_orders_per_month' => $dto->max_orders_per_month,
                'storage_limit_mb' => $dto->storage_limit_mb,
                'default_sms_credits' => $dto->default_sms_credits,
                'sms_package_id' => $dto->sms_package_id,
                'features' => $dto->features,
                'is_active' => $dto->is_active,
                'sort_order' => $dto->sort_order,
            ];

            $updatedPlan = $this->superAdminRepository->updatePlan($plan, $updateData);

            if ($dto->modules !== null) {
                if (! empty($dto->modules)) {
                    $updatedPlan->modules()->sync($dto->modules);
                } else {
                    $updatedPlan->modules()->detach();
                }
            }

            // Keep existing tenants on this plan linked when slug changes
            if ($oldSlug !== (string) $updatedPlan->slug) {
                Tenant::on('central')->where('plan', $oldSlug)->update(['plan' => $updatedPlan->slug]);
            }

            return $updatedPlan->fresh('modules');
        });
    }

    public function htmlResponse($plan = null)
    {
        return redirect()
            ->route('super-admin.plans.index')
            ->with('success', "Plan '{$plan->name}' updated successfully!");
    }

    public function jsonResponse($plan = null, $status = 200)
    {
        return response()->json([
            'message' => 'Plan updated successfully.',
            'data' => $plan,
        ], $status);
    }
}
