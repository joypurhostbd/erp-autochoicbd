@extends('layouts.app')

@section('title', 'Upgrade Subscription Plan — Settings')

@section('content')
<div class="py-6 space-y-6 max-w-6xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('settings.subscription.index') }}" class="text-slate-400 hover:text-slate-600 text-xs font-semibold">
                    <i class="fas fa-arrow-left mr-1"></i> Subscription
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-600 text-xs font-semibold">Upgrade</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-1">Upgrade or Switch Plan</h1>
            <p class="text-xs text-slate-500 mt-0.5">Scale your store limits, staff accounts, outlets, and catalog capacity.</p>
        </div>
        <div>
            <a href="{{ route('settings.subscription.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 px-3.5 py-2 text-xs font-semibold shadow-2xs transition-colors">
                Back to Overview
            </a>
        </div>
    </div>

    @php
        $maxSavings = 0;
        foreach($available_plans as $p) {
            $savings = method_exists($p, 'getYearlySavingsPercent') ? $p->getYearlySavingsPercent() : 0;
            if ($savings > $maxSavings) {
                $maxSavings = $savings;
            }
        }
    @endphp

    <!-- Billing Cycle Switcher Toggle -->
    <div class="flex items-center justify-center pt-2 pb-4">
        <div class="inline-flex p-1.5 bg-slate-100/90 rounded-2xl border border-slate-200 shadow-inner">
            <button type="button" id="toggle-monthly" onclick="switchBillingCycle('monthly')"
                class="px-5 py-2 text-xs font-bold rounded-xl transition-all bg-white text-slate-900 shadow-sm">
                মাসিক (Monthly)
            </button>
            <button type="button" id="toggle-yearly" onclick="switchBillingCycle('yearly')"
                class="px-5 py-2 text-xs font-bold rounded-xl transition-all text-slate-600 hover:text-slate-900 flex items-center">
                বাৎসরিক (Yearly)
                @if($maxSavings > 0)
                <span class="ml-2 px-2 py-0.5 text-[10px] font-extrabold bg-emerald-100 text-emerald-700 rounded-full">
                    Save up to {{ $maxSavings }}% 🎉
                </span>
                @endif
            </button>
        </div>
    </div>

    <!-- Available Plans Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($available_plans as $plan)
        @php
            $isCurrent = ($tenant?->plan === $plan->slug);
            $monthlyPrice = method_exists($plan, 'getMonthlyPrice') ? $plan->getMonthlyPrice() : (float) $plan->price;
            $yearlyPrice = method_exists($plan, 'getYearlyPrice') ? $plan->getYearlyPrice() : (float) ($plan->price * 12);
            $planSavings = method_exists($plan, 'getYearlySavingsPercent') ? $plan->getYearlySavingsPercent() : 0;
            $hasYearly = method_exists($plan, 'hasYearlyOption') ? $plan->hasYearlyOption() : true;
        @endphp
        <div class="bg-white rounded-xl border {{ $isCurrent ? 'border-orange-500 ring-2 ring-orange-500/20' : 'border-slate-200/90' }} shadow-2xs p-6 flex flex-col justify-between hover:border-slate-300 transition-all relative">
            @if($isCurrent)
                <div class="absolute -top-3 right-4">
                    <span class="bg-orange-600 text-white text-3xs font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full shadow-xs">
                        Active Plan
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

                    <!-- Yearly Price Block (Default hidden) -->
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
                        <span>Staff Users: <strong class="text-slate-800">{{ $plan->max_users > 0 ? $plan->max_users : 'Unlimited' }}</strong></span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                        <span>Catalog Products: <strong class="text-slate-800">{{ $plan->max_products > 0 ? number_format($plan->max_products) : 'Unlimited' }}</strong></span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                        <span>Warehouses &amp; Outlets: <strong class="text-slate-800">{{ $plan->max_warehouses > 0 ? $plan->max_warehouses : 'Unlimited' }}</strong></span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                        <span>Monthly Sales Orders: <strong class="text-slate-800">{{ $plan->max_orders_per_month > 0 ? number_format($plan->max_orders_per_month) : 'Unlimited' }}</strong></span>
                    </li>
                    @if(($plan->default_sms_credits ?? 0) > 0)
                    <li class="flex items-center">
                        <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                        <span>Free SMS Credits: <strong class="text-slate-800 font-mono">+{{ number_format($plan->default_sms_credits) }} SMS / mo</strong></span>
                    </li>
                    @endif
                    @if(is_array($plan->features))
                        @foreach($plan->features as $feature)
                            @php
                                $featureName = is_array($feature) ? ($feature['name'] ?? null) : $feature;
                            @endphp
                            @if(!empty($featureName))
                            <li class="flex items-center">
                                <i class="fas fa-check text-emerald-600 mr-2 text-2xs"></i>
                                <span>{{ $featureName }}</span>
                            </li>
                            @endif
                        @endforeach
                    @endif
                </ul>
            </div>

            <!-- Action Button -->
            <div>
                @if($isCurrent)
                    <button type="button" disabled class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-slate-400 bg-slate-100 cursor-not-allowed">
                        Current Active Plan
                    </button>
                @else
                    <form method="POST" action="{{ route('settings.subscription.change-plan') }}" onsubmit="return confirm('Are you sure you want to switch to {{ $plan->name }} plan?')">
                        @csrf
                        <input type="hidden" name="plan" value="{{ $plan->slug }}">
                        <input type="hidden" name="billing_period" class="billing-period-input" value="monthly">
                        <button type="submit" class="w-full inline-flex items-center justify-center py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 shadow-xs transition-colors cursor-pointer">
                            Switch to {{ $plan->name }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>

<script>
function switchBillingCycle(cycle) {
    const isYearly = (cycle === 'yearly');
    const btnMonthly = document.getElementById('toggle-monthly');
    const btnYearly = document.getElementById('toggle-yearly');

    if (isYearly) {
        btnYearly.className = 'px-5 py-2 text-xs font-bold rounded-xl transition-all bg-white text-slate-900 shadow-sm flex items-center';
        btnMonthly.className = 'px-5 py-2 text-xs font-bold rounded-xl transition-all text-slate-600 hover:text-slate-900';
    } else {
        btnMonthly.className = 'px-5 py-2 text-xs font-bold rounded-xl transition-all bg-white text-slate-900 shadow-sm';
        btnYearly.className = 'px-5 py-2 text-xs font-bold rounded-xl transition-all text-slate-600 hover:text-slate-900 flex items-center';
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
