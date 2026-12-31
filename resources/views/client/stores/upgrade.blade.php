@extends('layouts.client')

@section('title', 'Manage Plan — ' . ($tenant->admin_name ?: $tenant->id))

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('client.stores.index') }}" class="text-slate-400 hover:text-slate-600 text-xs font-semibold">
                    <i class="fas fa-arrow-left mr-1"></i> Stores
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-600 text-xs font-semibold">{{ $tenant->admin_name ?: $tenant->id }}</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-1">Manage Store Subscription</h1>
            <p class="text-xs text-slate-500 mt-0.5">Upgrade or change subscription plan for store <strong>{{ $tenant->id }}</strong></p>
        </div>
        <div>
            <a href="{{ route('client.stores.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 px-3.5 py-2 text-xs font-semibold shadow-2xs transition-colors">
                Back to Stores
            </a>
        </div>
    </div>

    <!-- Current Plan Banner -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center space-x-3.5">
            <div class="w-12 h-12 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 flex items-center justify-center font-bold text-lg shrink-0">
                <i class="fas fa-crown"></i>
            </div>
            <div>
                <span class="text-2xs font-bold uppercase tracking-wider text-slate-400">Current Plan</span>
                <h3 class="text-base font-bold text-slate-900">
                    {{ $currentPlan->name ?? ucfirst($tenant->plan ?? 'Standard') }}
                    <span class="ml-2 text-xs font-normal text-slate-500 font-mono">
                        (৳ {{ number_format((float) ($currentPlan->price ?? 0), 2) }}/month)
                    </span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Status: <strong class="text-slate-700">{{ $tenant->is_active ? 'Active' : 'Inactive' }}</strong> &bull; 
                    Renews: <span class="font-mono text-slate-700">{{ $tenant->subscription_ends_at?->format('M d, Y') ?? 'Auto-renew' }}</span>
                </p>
            </div>
        </div>
    </div>

    @php
        $maxSavings = 0;
        foreach($plans as $p) {
            $savings = method_exists($p, 'getYearlySavingsPercent') ? $p->getYearlySavingsPercent() : 0;
            if ($savings > $maxSavings) {
                $maxSavings = $savings;
            }
        }
    @endphp

    <!-- Plan Selection Grid -->
    <div>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
            <h2 class="text-sm font-bold text-slate-900">Available Subscription Packages</h2>

            <!-- Billing Cycle Switcher Toggle -->
            <div class="inline-flex p-1 bg-slate-100 rounded-xl border border-slate-200">
                <button type="button" id="toggle-monthly" onclick="switchBillingCycle('monthly')"
                    class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all bg-white text-slate-900 shadow-xs">
                    মাসিক (Monthly)
                </button>
                <button type="button" id="toggle-yearly" onclick="switchBillingCycle('yearly')"
                    class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all text-slate-600 hover:text-slate-900 flex items-center">
                    বাৎসরিক (Yearly)
                    @if($maxSavings > 0)
                    <span class="ml-1.5 px-2 py-0.5 text-[10px] font-extrabold bg-emerald-100 text-emerald-700 rounded-full">
                        Save up to {{ $maxSavings }}% 🎉
                    </span>
                    @endif
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @foreach($plans as $plan)
            @php
                $isCurrent = ($tenant->plan === $plan->slug);
                $monthlyPrice = method_exists($plan, 'getMonthlyPrice') ? $plan->getMonthlyPrice() : (float) $plan->price;
                $yearlyPrice = method_exists($plan, 'getYearlyPrice') ? $plan->getYearlyPrice() : (float) ($plan->price * 12);
                $planSavings = method_exists($plan, 'getYearlySavingsPercent') ? $plan->getYearlySavingsPercent() : 0;
            @endphp
            <div class="bg-white rounded-xl border {{ $isCurrent ? 'border-orange-500 ring-2 ring-orange-500/20' : 'border-slate-200/90' }} shadow-2xs p-6 flex flex-col justify-between hover:border-slate-300 transition-all relative">
                @if($isCurrent)
                    <div class="absolute -top-3 right-4">
                        <span class="bg-orange-600 text-white text-3xs font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full shadow-xs">
                            Current Active
                        </span>
                    </div>
                @endif

                <div>
                    <!-- Plan Name & Price -->
                    <div class="border-b border-slate-100 pb-4 mb-4">
                        <h3 class="text-base font-bold text-slate-900">{{ $plan->name }}</h3>
                        <p class="text-2xs text-slate-500 mt-0.5">{{ $plan->description ?: 'Full ERP & POS access for growing businesses.' }}</p>
                        
                        <!-- Monthly Price Block -->
                        <div class="price-monthly-block mt-4 flex items-baseline">
                            <span class="text-2xl font-bold font-mono text-slate-900">৳ {{ number_format((float) $monthlyPrice, 2) }}</span>
                            <span class="text-xs text-slate-500 ml-1.5 font-medium">/ month</span>
                        </div>

                        <!-- Yearly Price Block -->
                        <div class="price-yearly-block hidden mt-4 flex items-baseline justify-between">
                            <div>
                                <span class="text-2xl font-bold font-mono text-slate-900">৳ {{ number_format((float) $yearlyPrice, 2) }}</span>
                                <span class="text-xs text-slate-500 ml-1.5 font-medium">/ year</span>
                            </div>
                            @if($planSavings > 0)
                            <span class="px-2 py-0.5 text-3xs font-bold bg-emerald-100 text-emerald-800 rounded-full">
                                Save {{ $planSavings }}%
                            </span>
                            @endif
                        </div>
                    </div>

                    <!-- Limits & Features -->
                    <ul class="space-y-2.5 text-xs text-slate-600 mb-6">
                        <li class="flex items-center">
                            <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                            <span>Users: <strong class="text-slate-800">{{ $plan->max_users ?: 'Unlimited' }}</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                            <span>Products: <strong class="text-slate-800">{{ $plan->max_products ? number_format($plan->max_products) : 'Unlimited' }}</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                            <span>Warehouses: <strong class="text-slate-800">{{ $plan->max_warehouses ?: '1' }}</strong></span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                            <span>Monthly Orders: <strong class="text-slate-800">{{ $plan->max_orders_per_month ? number_format($plan->max_orders_per_month) : 'Unlimited' }}</strong></span>
                        </li>
                    </ul>
                </div>

                <!-- Select Button -->
                <div>
                    @if($isCurrent)
                        <button type="button" disabled class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-slate-400 bg-slate-100 cursor-not-allowed">
                            Current Plan
                        </button>
                    @else
                        <form method="POST" action="{{ route('client.stores.change-plan', $tenant->id) }}" onsubmit="return confirm('Confirm switching to {{ $plan->name }} plan?')">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $plan->slug }}">
                            <input type="hidden" name="billing_period" class="billing-period-input" value="monthly">
                            <button type="submit" class="w-full inline-flex items-center justify-center py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 shadow-xs transition-colors">
                                Switch to {{ $plan->name }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<script>
function switchBillingCycle(cycle) {
    const isYearly = (cycle === 'yearly');
    const btnMonthly = document.getElementById('toggle-monthly');
    const btnYearly = document.getElementById('toggle-yearly');

    if (isYearly) {
        btnYearly.className = 'px-4 py-1.5 text-xs font-bold rounded-lg transition-all bg-white text-slate-900 shadow-xs flex items-center';
        btnMonthly.className = 'px-4 py-1.5 text-xs font-bold rounded-lg transition-all text-slate-600 hover:text-slate-900';
    } else {
        btnMonthly.className = 'px-4 py-1.5 text-xs font-bold rounded-lg transition-all bg-white text-slate-900 shadow-xs';
        btnYearly.className = 'px-4 py-1.5 text-xs font-bold rounded-lg transition-all text-slate-600 hover:text-slate-900 flex items-center';
    }

    document.querySelectorAll('.price-monthly-block').forEach(el => {
        el.classList.toggle('hidden', isYearly);
    });
    document.querySelectorAll('.price-yearly-block').forEach(el => {
        el.classList.toggle('hidden', !isYearly);
    });

    document.querySelectorAll('.billing-period-input').forEach(input => {
        input.value = cycle;
    });
}
</script>
@endsection
