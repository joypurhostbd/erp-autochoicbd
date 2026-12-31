<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Actions\CreatePlanAction;
use App\Modules\SuperAdmin\Actions\DeletePlanAction;
use App\Modules\SuperAdmin\Actions\ListPlansAction;
use App\Modules\SuperAdmin\Actions\UpdatePlanAction;
use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Dtos\CreatePlanDto;
use App\Modules\SuperAdmin\Dtos\UpdatePlanDto;
use App\Modules\SuperAdmin\Enums\BillingPeriod;
use App\Modules\SuperAdmin\Models\Module;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\SmsPackage;
use App\Modules\SuperAdmin\Requests\StorePlanRequest;
use App\Modules\SuperAdmin\Requests\UpdatePlanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
        protected ModuleRepositoryInterface $moduleRepository,
    ) {}

    /**
     * Display a listing of all plans.
     */
    public function index(ListPlansAction $action): View
    {
        $this->authorize('viewAny', Plan::class);

        $plans = $action->run(false);

        return view('super-admin.plans.index', compact('plans'));
    }

    /**
     * Show the form for creating a new plan.
     */
    public function create(): View
    {
        $this->authorize('create', Plan::class);

        $parentModules = $this->moduleRepository->getActiveHierarchyTree();
        $allModules = Module::on('central')->where('is_active', true)->orderBy('sort_order')->get();
        $billingPeriods = BillingPeriod::options();
        $currency = (string) config('app.currency', env('DEFAULT_CURRENCY', 'BDT'));
        $currencySymbol = (string) env('CURRENCY_SYMBOL', '৳');
        $smsPackages = SmsPackage::on('central')->where('is_active', true)->orderBy('sort_order')->get();

        return view('super-admin.plans.create', compact(
            'parentModules',
            'allModules',
            'billingPeriods',
            'currency',
            'currencySymbol',
            'smsPackages'
        ));
    }

    /**
     * Store a newly created plan in storage.
     */
    public function store(StorePlanRequest $request, CreatePlanAction $action): RedirectResponse
    {
        $this->authorize('create', Plan::class);

        $dto = CreatePlanDto::fromValidated($request->validated());

        try {
            $plan = $action->run($dto);

            return redirect()
                ->route('super-admin.plans.index')
                ->with('success', "Plan '{$plan->name}' created successfully!");
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }
    }

    /**
     * Display the specified plan details.
     */
    public function show(Plan $plan): View
    {
        $this->authorize('view', $plan);

        $plan->load(['modules', 'smsPackage']);

        $currency = (string) config('app.currency', env('DEFAULT_CURRENCY', 'BDT'));
        $currencySymbol = (string) env('CURRENCY_SYMBOL', '৳');

        return view('super-admin.plans.show', compact('plan', 'currency', 'currencySymbol'));
    }

    /**
     * Show the form for editing the specified plan.
     */
    public function edit(Plan $plan): View
    {
        $this->authorize('update', $plan);

        $plan->load(['modules', 'smsPackage']);

        $parentModules = $this->moduleRepository->getActiveHierarchyTree();
        $allModules = Module::on('central')->where('is_active', true)->orderBy('sort_order')->get();
        $selectedModules = $plan->modules->pluck('id')->toArray();
        $billingPeriods = BillingPeriod::options();
        $currency = (string) config('app.currency', env('DEFAULT_CURRENCY', 'BDT'));
        $currencySymbol = (string) env('CURRENCY_SYMBOL', '৳');
        $smsPackages = SmsPackage::on('central')->where('is_active', true)->orderBy('sort_order')->get();

        return view('super-admin.plans.edit', compact(
            'plan',
            'parentModules',
            'allModules',
            'selectedModules',
            'billingPeriods',
            'currency',
            'currencySymbol',
            'smsPackages'
        ));
    }

    /**
     * Update the specified plan in storage.
     */
    public function update(UpdatePlanRequest $request, Plan $plan, UpdatePlanAction $action): RedirectResponse
    {
        $this->authorize('update', $plan);

        $dto = UpdatePlanDto::fromValidated($request->validated());

        try {
            $updatedPlan = $action->run($plan, $dto);

            return redirect()
                ->route('super-admin.plans.index')
                ->with('success', "Plan '{$updatedPlan->name}' updated successfully!");
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }
    }

    /**
     * Remove the specified plan from storage.
     */
    public function destroy(Plan $plan, DeletePlanAction $action): RedirectResponse
    {
        $this->authorize('delete', $plan);

        try {
            $planName = $plan->name;
            $action->run($plan);

            return redirect()
                ->route('super-admin.plans.index')
                ->with('success', "Plan '{$planName}' deleted successfully!");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }
}
