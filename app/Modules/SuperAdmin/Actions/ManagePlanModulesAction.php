<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Models\Plan;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

/**
 * Assign modules to a plan (replaces the entire pivot set).
 */
class ManagePlanModulesAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    /**
     * @param  Plan  $plan  Route-bound plan model.
     * @param  array  $validated  Validated request data (module_ids).
     */
    public function run(Plan $plan, array $validated): Plan
    {
        return $this->transaction(function () use ($plan, $validated) {
            $plan->modules()->sync($validated['module_ids']);

            return $plan->fresh('modules');
        });
    }

    public function rules(): array
    {
        return [
            'module_ids' => ['required', 'array', 'min:1'],
            'module_ids.*' => ['integer', 'exists:modules,id'],
        ];
    }

    public function htmlResponse($plan = null)
    {
        return redirect()
            ->route('superadmin.plans.index')
            ->with('success', 'Modules updated for plan.');
    }

    public function jsonResponse($plan = null, $status = 200)
    {
        return response()->json(['message' => 'Modules updated.', 'data' => $plan], $status);
    }
}
