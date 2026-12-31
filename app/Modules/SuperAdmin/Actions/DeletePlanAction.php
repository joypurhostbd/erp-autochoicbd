<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Validation\ValidationException;

class DeletePlanAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    public function run(Plan $plan): bool
    {
        return $this->transaction(function () use ($plan) {
            // Check if plan is being used by tenants
            $tenantCount = Tenant::on('central')->where('plan', $plan->slug)->count();

            if ($tenantCount > 0) {
                throw ValidationException::withMessages([
                    'error' => "Cannot delete plan '{$plan->name}' because it is assigned to {$tenantCount} tenant(s).",
                ]);
            }

            // Detach associated modules
            $plan->modules()->detach();

            return $this->superAdminRepository->deletePlan($plan);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('super-admin.plans.index')
            ->with('success', 'Plan deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Plan deleted successfully.']);
    }
}
