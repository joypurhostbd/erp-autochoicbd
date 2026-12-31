<?php

namespace App\Modules\Sales\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Banking\Models\Bank;
use App\Modules\Sales\Models\EmiPlan;
use App\Modules\Sales\Models\EmiPlanBankRate;
use Illuminate\Http\Request;

class EmiPlanController extends Controller
{
    /**
     * List all EMI plans.
     */
    public function index()
    {
        $plans = EmiPlan::query()->withCount('salesOrders')->orderBy('months')->paginate(20);

        return view('emi.plans.index', compact('plans'));
    }

    /**
     * Show create form.
     */
    public function create()
    {
        return view('emi.plans.create', ['plan' => new EmiPlan]);
    }

    /**
     * Store a new EMI plan.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'months' => 'required|integer|min:1|max:120',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'boolean',
        ]);
        $validated['is_active'] = $request->boolean('is_active');

        EmiPlan::query()->create($validated);

        return redirect()
            ->route('emi.plans.index')
            ->with('success', 'EMI plan created successfully.');
    }

    /**
     * Show edit form.
     */
    public function edit(EmiPlan $plan)
    {
        $plan->load('bankRates');
        $banks = Bank::query()->where('is_active', true)->orderBy('name')->get();

        return view('emi.plans.edit', compact('plan', 'banks'));
    }

    /**
     * Update EMI plan and bank-wise interest rates.
     */
    public function update(Request $request, EmiPlan $plan)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'months' => 'required|integer|min:1|max:120',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'boolean',
            'bank_rates' => 'nullable|array',
            'bank_rates.*' => 'nullable|numeric|min:0|max:100',
        ]);
        $validated['is_active'] = $request->boolean('is_active');

        $plan->update([
            'name' => $validated['name'],
            'months' => $validated['months'],
            'interest_rate' => $validated['interest_rate'] ?? 0,
            'is_active' => $validated['is_active'],
        ]);

        // Sync bank-wise interest rates (only store when value is provided)
        $bankRates = $request->input('bank_rates', []);
        foreach ($bankRates as $bankId => $value) {
            $bankId = (int) $bankId;
            if ($bankId <= 0) {
                continue;
            }
            $rate = $value === '' || $value === null ? null : (float) $value;
            if ($rate !== null) {
                EmiPlanBankRate::query()->updateOrCreate(
                    [
                        'emi_plan_id' => $plan->id,
                        'bank_id' => $bankId,
                    ],
                    [
                        'tenant_id' => tenant('id'),
                        'interest_rate' => $rate,
                    ]
                );
            } else {
                EmiPlanBankRate::query()->where('emi_plan_id', $plan->id)->where('bank_id', $bankId)->delete();
            }
        }

        return redirect()
            ->route('emi.plans.index')
            ->with('success', 'EMI plan updated successfully.');
    }

    /**
     * Delete EMI plan (only if not used by any order).
     */
    public function destroy(EmiPlan $plan)
    {
        if ($plan->salesOrders()->exists()) {
            return redirect()
                ->route('emi.plans.index')
                ->with('error', 'Cannot delete this plan because it is used by one or more orders. You can deactivate it instead.');
        }

        $plan->delete();

        return redirect()
            ->route('emi.plans.index')
            ->with('success', 'EMI plan deleted.');
    }
}
