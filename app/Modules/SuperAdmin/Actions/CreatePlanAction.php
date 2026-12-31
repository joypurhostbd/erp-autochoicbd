<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Dtos\CreatePlanDto;
use App\Modules\SuperAdmin\Models\Plan;
use App\Ship\Abstracts\Actions\Action;

class CreatePlanAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    public function run(CreatePlanDto|array $data): Plan
    {
        $dto = $data instanceof CreatePlanDto ? $data : CreatePlanDto::fromArray($data);

        return $this->transaction(function () use ($dto) {
            $plan = $this->superAdminRepository->createPlan([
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
            ]);

            if (! empty($dto->modules)) {
                $plan->modules()->sync($dto->modules);
            }

            return $plan->fresh('modules');
        });
    }

    public function htmlResponse($plan = null)
    {
        return redirect()
            ->route('super-admin.plans.index')
            ->with('success', "Plan '{$plan->name}' created successfully!");
    }

    public function jsonResponse($plan = null, $status = 201)
    {
        return response()->json([
            'message' => 'Plan created successfully.',
            'data' => $plan,
        ], $status);
    }
}
