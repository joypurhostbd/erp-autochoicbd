@extends('layouts.app')

@section('title', 'Subscription & Plan Management — Settings')

@section('content')
<div class="py-6 space-y-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumb & Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-2xs sm:text-xs text-slate-500 mb-1.5 flex-wrap">
                <a href="{{ route('settings.index') }}" class="hover:text-slate-800 transition-colors">
                    <i class="fas fa-sliders mr-1 text-slate-400"></i> Settings
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-800 font-semibold">Subscription &amp; Quotas</span>
            </nav>
            <div class="flex items-center gap-2.5 flex-wrap">
                <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 flex items-center justify-center shrink-0 shadow-2xs">
                    <i class="fas fa-crown text-lg sm:text-xl"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Subscription &amp; Plan</h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-semibold bg-orange-50 text-orange-800 border border-orange-200">
                            {{ $current_plan->name ?? ucfirst($tenant->plan ?? 'Standard') }}
                        </span>
                        @if(isset($tenant) && $tenant->domains && $tenant->domains->first())
                            <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md text-3xs font-mono font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                <i class="fas fa-globe mr-1 text-slate-400"></i> {{ $tenant->domains->first()->domain }}
                            </span>
                        @endif
                    </div>
                    <p class="text-2xs sm:text-xs text-slate-500 mt-0.5">Manage your active SaaS subscription, live resource limits, and billing receipts.</p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap sm:flex-nowrap w-full md:w-auto">
            <a href="{{ route('settings.index') }}" 
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 transition-colors w-full sm:w-auto min-h-[42px]">
                <i class="fas fa-arrow-left mr-1.5 text-slate-400"></i> Settings
            </a>
            <a href="{{ route('settings.subscription.upgrade') }}" 
               class="inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 text-white px-4 py-2.5 text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer w-full sm:w-auto min-h-[42px]">
                <i class="fas fa-arrow-up-right-dots mr-1.5"></i> Upgrade / Change Plan
            </a>
        </div>
    </div>

    @php
        $daysRemaining = $tenant?->subscription_ends_at ? (int) ceil(now()->diffInDays($tenant->subscription_ends_at, false)) : null;
    @endphp

    <!-- Expiry Alert Notification -->
    @if($tenant?->isExpired() || ($daysRemaining !== null && $daysRemaining < 0))
        <div class="p-4 sm:p-5 bg-rose-50 border-l-4 border-rose-600 rounded-r-xl text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-rose-900 shadow-2xs">
            <div class="flex items-start sm:items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-rose-100 text-rose-700 border border-rose-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-triangle-exclamation text-base"></i>
                </div>
                <div>
                    <div class="font-bold text-sm text-rose-950">Subscription Expired</div>
                    <p class="text-xs text-rose-800 mt-0.5">
                        Your store subscription ended on 
                        <span class="font-mono font-semibold">{{ $tenant->subscription_ends_at?->format('M d, Y') }}</span>. 
                        Please renew or upgrade your plan to maintain uninterrupted POS, catalog, and store operations.
                    </p>
                </div>
            </div>
            <a href="{{ route('settings.subscription.upgrade') }}" class="inline-flex items-center justify-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold shrink-0 shadow-xs transition-colors min-h-[40px] w-full sm:w-auto text-center">
                <i class="fas fa-arrows-rotate mr-1.5"></i> Renew / Switch Plan
            </a>
        </div>
    @elseif($tenant?->subscription_ends_at && $tenant->subscription_ends_at->isFuture() && $daysRemaining !== null && $daysRemaining >= 0 && $daysRemaining <= 7)
        <div class="p-4 sm:p-5 bg-amber-50 border-l-4 border-amber-500 rounded-r-xl text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-amber-900 shadow-2xs">
            <div class="flex items-start sm:items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-amber-100 text-amber-800 border border-amber-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-clock text-base"></i>
                </div>
                <div>
                    <div class="font-bold text-sm text-amber-950">Renewal Notice (Expiring Soon)</div>
                    <p class="text-xs text-amber-800 mt-0.5">
                        Your subscription renews/expires in 
                        <strong class="font-mono">{{ $daysRemaining }} {{ $daysRemaining === 1 ? 'day' : 'days' }}</strong> 
                        ({{ $tenant->subscription_ends_at->format('M d, Y') }}). Renew early to avoid any service disruption.
                    </p>
                </div>
            </div>
            <a href="{{ route('settings.subscription.upgrade') }}" class="inline-flex items-center justify-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-bold shrink-0 shadow-xs transition-colors min-h-[40px] w-full sm:w-auto text-center">
                <i class="fas fa-credit-card mr-1.5"></i> Renew Early
            </a>
        </div>
    @endif

    <!-- Active Plan Hero Card (Standard ERP Flex Split Layout - Rock-Solid Responsive) -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="p-5 sm:p-6 lg:p-7">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <!-- Left Details (Full remaining width) -->
                <div class="flex-1 min-w-0 space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-orange-50 text-orange-700 border border-orange-200 flex items-center justify-center text-2xl sm:text-3xl font-bold shrink-0 shadow-2xs">
                            <i class="fas fa-gem"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h2 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">
                                    {{ $current_plan->name ?? ucfirst($tenant->plan ?? 'Standard') }} Plan
                                </h2>
                                @if($tenant?->is_suspended)
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-2xs font-bold bg-rose-50 text-rose-700 border border-rose-200 rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600 mr-1.5"></span> Suspended
                                    </span>
                                @elseif($tenant?->isExpired())
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-2xs font-bold bg-rose-50 text-rose-700 border border-rose-200 rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600 mr-1.5"></span> Expired
                                    </span>
                                @elseif($tenant?->isOnTrial())
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-2xs font-bold bg-amber-50 text-amber-800 border border-amber-200 rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5 animate-pulse"></span> Free Trial
                                    </span>
                                @elseif($tenant?->is_active)
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-2xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span> Active
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 mt-1 max-w-2xl leading-relaxed">
                                {{ $current_plan->description ?? 'Enterprise ERP, multi-warehouse inventory, double-entry accounting, and POS access.' }}
                            </p>
                        </div>
                    </div>

                    <!-- Meta specs row -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                        <div class="p-3 bg-slate-50/90 rounded-lg border border-slate-100">
                            <span class="text-3xs uppercase font-bold tracking-wider text-slate-400 block">Billing Period</span>
                            <span class="text-xs font-bold text-slate-800 flex items-center mt-0.5 whitespace-nowrap">
                                <i class="fas fa-calendar-days mr-1.5 text-slate-400"></i>
                                {{ ucfirst($current_plan->billing_period ?? 'Monthly') }}
                            </span>
                        </div>
                        <div class="p-3 bg-slate-50/90 rounded-lg border border-slate-100">
                            <span class="text-3xs uppercase font-bold tracking-wider text-slate-400 block">Expiry / Next Renewal</span>
                            <span class="text-xs font-bold text-slate-800 font-mono flex items-center mt-0.5 whitespace-nowrap">
                                <i class="fas fa-clock-rotate-left mr-1.5 text-slate-400"></i>
                                {{ $tenant?->subscription_ends_at?->format('M d, Y') ?? 'Auto-renew' }}
                            </span>
                        </div>
                        <div class="p-3 bg-slate-50/90 rounded-lg border border-slate-100">
                            <span class="text-3xs uppercase font-bold tracking-wider text-slate-400 block">Store Status</span>
                            <span class="text-xs font-bold text-slate-800 flex items-center mt-0.5 whitespace-nowrap">
                                <i class="fas fa-shield-halved mr-1.5 text-slate-400"></i>
                                {{ $tenant?->is_active ? 'Production Ready' : 'Restricted' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Right Price & Quick Actions (Fixed width on desktop, full width on mobile) -->
                <div class="w-full lg:w-72 shrink-0 border-t lg:border-t-0 lg:border-l border-slate-100 pt-5 lg:pt-0 lg:pl-6 flex flex-col justify-center">
                    <div class="bg-slate-50/80 p-4 sm:p-5 rounded-xl border border-slate-200/80">
                        <span class="text-3xs font-bold uppercase tracking-wider text-slate-400 block">Package Pricing</span>
                        <div class="mt-1 flex items-baseline">
                            <span class="text-2xl sm:text-3xl font-bold font-mono text-slate-900 tracking-tight">
                                ৳ {{ number_format((float) ($current_plan->price ?? 0), 2) }}
                            </span>
                            <span class="text-xs font-medium text-slate-500 ml-1.5">/ {{ $current_plan->billing_period ?? 'mo' }}</span>
                        </div>
                        <p class="text-3xs text-slate-400 mt-1">Inclusive of cloud backup, multi-currency &amp; updates</p>

                        <div class="mt-4 pt-3 border-t border-slate-200/60 flex flex-col gap-2">
                            <a href="{{ route('settings.subscription.upgrade') }}" 
                               class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white shadow-2xs transition-colors w-full min-h-[40px]">
                                <i class="fas fa-arrows-up-down mr-1.5"></i> Switch / Compare Package
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Resource Utilization Gauges (Standard ERP 5 Grid Cards - 100% Fully Responsive) -->
    <div>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-3">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900">Live Resource Utilization &amp; Quotas</h2>
                <p class="text-2xs sm:text-xs text-slate-500">Live resource usage synchronized in real-time from your store database</p>
            </div>
            <span class="text-3xs font-mono font-medium text-slate-400 hidden sm:inline-block">Auto-calculated quotas</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
            <!-- 1. Staff Accounts -->
            @php
                $userPct = (float) ($metrics['users']['percent'] ?? 0);
                $userColor = $userPct >= 90 ? 'bg-rose-600' : ($userPct >= 75 ? 'bg-amber-500' : 'bg-blue-600');
            @endphp
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between hover:border-slate-300 transition-colors">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center text-xs shrink-0">
                                <i class="fas fa-users"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-800 block leading-tight">Staff Users</span>
                                <span class="text-3xs text-slate-400 block">Operator accounts</span>
                            </div>
                        </div>
                        <span class="text-2xs font-bold text-slate-700 font-mono bg-slate-50 px-2 py-0.5 rounded border border-slate-100">
                            {{ $metrics['users']['count'] ?? 1 }} / {{ ! empty($metrics['users']['limit']) ? $metrics['users']['limit'] : '∞' }}
                        </span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden mb-2">
                        <div class="{{ $userColor }} h-2 rounded-full transition-all duration-300" style="width: {{ $metrics['users']['percent'] ?? 0 }}%"></div>
                    </div>
                </div>
                <div class="flex items-center justify-between text-2xs text-slate-500 pt-2 border-t border-slate-100">
                    <span>Capacity Status</span>
                    <span class="font-bold {{ $userPct >= 90 ? 'text-rose-700' : 'text-slate-700' }}">
                        {{ ! empty($metrics['users']['limit']) ? ($metrics['users']['percent'] ?? 0) . '%' : 'Unlimited' }}
                    </span>
                </div>
            </div>

            <!-- 2. Inventory Products -->
            @php
                $prodPct = (float) ($metrics['products']['percent'] ?? 0);
                $prodColor = $prodPct >= 90 ? 'bg-rose-600' : ($prodPct >= 75 ? 'bg-amber-500' : 'bg-emerald-600');
            @endphp
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between hover:border-slate-300 transition-colors">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center text-xs shrink-0">
                                <i class="fas fa-box-archive"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-800 block leading-tight">Products &amp; Items</span>
                                <span class="text-3xs text-slate-400 block">Catalog slot</span>
                            </div>
                        </div>
                        <span class="text-2xs font-bold text-slate-700 font-mono bg-slate-50 px-2 py-0.5 rounded border border-slate-100">
                            {{ number_format((float) ($metrics['products']['count'] ?? 0)) }} / {{ ! empty($metrics['products']['limit']) ? number_format((float) $metrics['products']['limit']) : '∞' }}
                        </span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden mb-2">
                        <div class="{{ $prodColor }} h-2 rounded-full transition-all duration-300" style="width: {{ $metrics['products']['percent'] ?? 0 }}%"></div>
                    </div>
                </div>
                <div class="flex items-center justify-between text-2xs text-slate-500 pt-2 border-t border-slate-100">
                    <span>Catalog Slot</span>
                    <span class="font-bold {{ $prodPct >= 90 ? 'text-rose-700' : 'text-slate-700' }}">
                        {{ ! empty($metrics['products']['limit']) ? ($metrics['products']['percent'] ?? 0) . '%' : 'Unlimited' }}
                    </span>
                </div>
            </div>

            <!-- 3. Warehouses & Outlets -->
            @php
                $whPct = (float) ($metrics['warehouses']['percent'] ?? 0);
                $whColor = $whPct >= 90 ? 'bg-rose-600' : ($whPct >= 75 ? 'bg-amber-500' : 'bg-purple-600');
            @endphp
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between hover:border-slate-300 transition-colors">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 flex items-center justify-center text-xs shrink-0">
                                <i class="fas fa-warehouse"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-800 block leading-tight">Warehouses / Outlets</span>
                                <span class="text-3xs text-slate-400 block">Inventory branches</span>
                            </div>
                        </div>
                        <span class="text-2xs font-bold text-slate-700 font-mono bg-slate-50 px-2 py-0.5 rounded border border-slate-100">
                            {{ $metrics['warehouses']['count'] ?? 1 }} / {{ ! empty($metrics['warehouses']['limit']) ? $metrics['warehouses']['limit'] : '∞' }}
                        </span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden mb-2">
                        <div class="{{ $whColor }} h-2 rounded-full transition-all duration-300" style="width: {{ $metrics['warehouses']['percent'] ?? 0 }}%"></div>
                    </div>
                </div>
                <div class="flex items-center justify-between text-2xs text-slate-500 pt-2 border-t border-slate-100">
                    <span>Locations</span>
                    <span class="font-bold {{ $whPct >= 90 ? 'text-rose-700' : 'text-slate-700' }}">
                        {{ ! empty($metrics['warehouses']['limit']) ? ($metrics['warehouses']['percent'] ?? 0) . '%' : 'Unlimited' }}
                    </span>
                </div>
            </div>

            <!-- 4. Monthly Orders -->
            @php
                $ordPct = (float) ($metrics['orders']['percent'] ?? 0);
                $ordColor = $ordPct >= 90 ? 'bg-rose-600' : ($ordPct >= 75 ? 'bg-amber-500' : 'bg-amber-600');
            @endphp
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between hover:border-slate-300 transition-colors">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center text-xs shrink-0">
                                <i class="fas fa-cart-shopping"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-800 block leading-tight">Monthly Orders</span>
                                <span class="text-3xs text-slate-400 block">Sales transaction quota</span>
                            </div>
                        </div>
                        <span class="text-2xs font-bold text-slate-700 font-mono bg-slate-50 px-2 py-0.5 rounded border border-slate-100">
                            {{ number_format((float) ($metrics['orders']['count'] ?? 0)) }} / {{ ! empty($metrics['orders']['limit']) ? number_format((float) $metrics['orders']['limit']) : '∞' }}
                        </span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden mb-2">
                        <div class="{{ $ordColor }} h-2 rounded-full transition-all duration-300" style="width: {{ $metrics['orders']['percent'] ?? 0 }}%"></div>
                    </div>
                </div>
                <div class="flex items-center justify-between text-2xs text-slate-500 pt-2 border-t border-slate-100">
                    <span>Monthly Quota</span>
                    <span class="font-bold {{ $ordPct >= 90 ? 'text-rose-700' : 'text-slate-700' }}">
                        {{ ! empty($metrics['orders']['limit']) ? ($metrics['orders']['percent'] ?? 0) . '%' : 'Unlimited' }}
                    </span>
                </div>
            </div>

            <!-- 5. SMS Wallet Quota -->
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between hover:border-slate-300 transition-colors">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-700 border border-orange-200 flex items-center justify-center text-xs shrink-0">
                                <i class="fas fa-comment-sms"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-800 block leading-tight">SMS Wallet</span>
                                <span class="text-3xs text-slate-400 block">Customer alerts</span>
                            </div>
                        </div>
                        <a href="{{ route('settings.sms-wallet.index') }}" 
                           class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold text-orange-700 bg-orange-50 hover:bg-orange-100 border border-orange-200 transition-colors">
                            Top-up &rarr;
                        </a>
                    </div>
                    <div class="flex items-baseline justify-between mb-1 mt-2">
                        <span class="text-2xl font-bold font-mono {{ ($sms_wallet ? $sms_wallet->balance_credits : 0) > 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ number_format($sms_wallet ? $sms_wallet->balance_credits : 0) }}
                        </span>
                        <span class="text-3xs font-sans font-semibold text-slate-400">Available SMS</span>
                    </div>
                </div>
                <div class="flex items-center justify-between text-2xs text-slate-500 border-t border-slate-100 pt-2">
                    <span>Plan Free Bonus</span>
                    <span class="font-bold font-mono text-slate-700">+{{ number_format($plan_sms_credits) }} SMS</span>
                </div>
            </div>

            <!-- 6. Image & AI Studio Wallet Quota -->
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between hover:border-violet-300 transition-colors">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 rounded-lg bg-violet-50 text-violet-700 border border-violet-200 flex items-center justify-center text-xs shrink-0">
                                <i class="fas fa-wand-magic-sparkles"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-800 block leading-tight">Image Wallet</span>
                                <span class="text-3xs text-slate-400 block">AI Studio &amp; WebP</span>
                            </div>
                        </div>
                        <a href="{{ route('settings.image-wallet.index') }}" 
                           class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold text-violet-700 bg-violet-50 hover:bg-violet-100 border border-violet-200 transition-colors">
                            Top-up &rarr;
                        </a>
                    </div>
                    <div class="flex items-baseline justify-between mb-1 mt-2">
                        <span class="text-2xl font-bold font-mono {{ ($image_wallet ? $image_wallet->balance_credits : 0) > 0 ? 'text-violet-700' : 'text-rose-700' }}">
                            {{ number_format($image_wallet ? $image_wallet->balance_credits : 0) }}
                        </span>
                        <span class="text-3xs font-sans font-semibold text-slate-400">Available Credits</span>
                    </div>
                </div>
                <div class="flex items-center justify-between text-2xs text-slate-500 border-t border-slate-100 pt-2">
                    <span>AI Engine</span>
                    <span class="font-bold text-emerald-600 flex items-center gap-1">
                        <i class="fas fa-circle-check text-3xs"></i> U2-Net Ready
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Included Core ERP Modules & Entitlements Strip -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900">Included Enterprise Modules &amp; Entitlements</h3>
            <span class="text-3xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                <i class="fas fa-circle-check mr-1"></i> Active Store Capabilities
            </span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="p-3 rounded-lg border border-slate-100 bg-slate-50/70 flex items-center gap-2.5">
                <i class="fas fa-cash-register text-orange-600 text-sm shrink-0"></i>
                <div class="min-w-0">
                    <span class="text-2xs font-bold text-slate-800 block truncate">POS Terminal</span>
                    <span class="text-3xs text-slate-400 block truncate">Fast barcode billing</span>
                </div>
            </div>
            <div class="p-3 rounded-lg border border-slate-100 bg-slate-50/70 flex items-center gap-2.5">
                <i class="fas fa-boxes-stacked text-emerald-600 text-sm shrink-0"></i>
                <div class="min-w-0">
                    <span class="text-2xs font-bold text-slate-800 block truncate">Inventory &amp; Stock</span>
                    <span class="text-3xs text-slate-400 block truncate">Multi-warehouse &amp; transfer</span>
                </div>
            </div>
            <div class="p-3 rounded-lg border border-slate-100 bg-slate-50/70 flex items-center gap-2.5">
                <i class="fas fa-calculator text-blue-600 text-sm shrink-0"></i>
                <div class="min-w-0">
                    <span class="text-2xs font-bold text-slate-800 block truncate">Accounting Ledger</span>
                    <span class="text-3xs text-slate-400 block truncate">Double-entry finance</span>
                </div>
            </div>
            <div class="p-3 rounded-lg border border-slate-100 bg-slate-50/70 flex items-center gap-2.5">
                <i class="fas fa-print text-purple-600 text-sm shrink-0"></i>
                <div class="min-w-0">
                    <span class="text-2xs font-bold text-slate-800 block truncate">Thermal Receipts</span>
                    <span class="text-3xs text-slate-400 block truncate">58mm/80mm printing</span>
                </div>
            </div>
            <div class="p-3 rounded-lg border border-slate-100 bg-slate-50/70 flex items-center gap-2.5">
                <i class="fas fa-paper-plane text-amber-600 text-sm shrink-0"></i>
                <div class="min-w-0">
                    <span class="text-2xs font-bold text-slate-800 block truncate">SMS Automations</span>
                    <span class="text-3xs text-slate-400 block truncate">Order &amp; OTP alerts</span>
                </div>
            </div>
            <div class="p-3 rounded-lg border border-slate-100 bg-slate-50/70 flex items-center gap-2.5">
                <i class="fas fa-cloud-arrow-up text-cyan-600 text-sm shrink-0"></i>
                <div class="min-w-0">
                    <span class="text-2xs font-bold text-slate-800 block truncate">Cloud Backups</span>
                    <span class="text-3xs text-slate-400 block truncate">Automated security</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Enterprise Billing Help & Support (Custom Plan / Inquiries) -->
    <div class="p-4 sm:p-5 rounded-xl border border-slate-200/90 bg-gradient-to-r from-slate-50 via-white to-orange-50/40 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-800 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-headset"></i>
                </div>
                <div>
                    <h4 class="text-xs sm:text-sm font-bold text-slate-900">Need Assistance with Subscription or Custom Plan?</h4>
                    <p class="text-2xs sm:text-xs text-slate-500 mt-0.5">Contact JoypurHost billing support for high-volume orders, dedicated server hosting, or customized ERP quota packages.</p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap shrink-0">
                <a href="https://wa.me/8801972101994" target="_blank" 
                   class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-2xs transition-colors w-full sm:w-auto">
                    <i class="fab fa-whatsapp mr-1.5 text-sm"></i> WhatsApp Support
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Subscription Invoices Table (Dual-mode Responsive ERP Ledger) -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center font-bold text-sm shrink-0">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm font-bold text-slate-900">Subscription Invoices &amp; Receipts</h3>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-semibold bg-slate-200/80 text-slate-700">
                            {{ $invoices->count() }} records
                        </span>
                    </div>
                    <p class="text-2xs text-slate-500">Official tax invoices and payment settlement records</p>
                </div>
            </div>

            @if(!$invoices->isEmpty())
                <div class="flex items-center gap-2 text-2xs text-slate-600">
                    <span class="flex items-center">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>
                        Paid: <strong>{{ $invoices->where('status', 'paid')->count() }}</strong>
                    </span>
                    <span class="text-slate-300">|</span>
                    <span class="flex items-center">
                        <span class="w-2 h-2 rounded-full bg-rose-500 mr-1.5"></span>
                        Unpaid: <strong>{{ $invoices->where('status', '!=', 'paid')->count() }}</strong>
                    </span>
                </div>
            @endif
        </div>

        @if($invoices->isEmpty())
            <div class="px-6 py-12 text-center">
                <div class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center mx-auto mb-3 text-lg">
                    <i class="fas fa-file-lines"></i>
                </div>
                <h4 class="text-xs font-bold text-slate-700">No Billing Invoices Found</h4>
                <p class="text-2xs text-slate-400 mt-1 max-w-sm mx-auto">
                    There are no recorded subscription billing invoices or renewals for this store yet. When you change or renew your package, invoices will appear here automatically.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Invoice #</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Package / Description</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Billing Date</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Amount</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-center">Status</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($invoices as $inv)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="px-5 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ $inv->invoice_number ?: ('#INV-' . str_pad((string) $inv->id, 5, '0', STR_PAD_LEFT)) }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="font-bold text-slate-900 block">{{ $inv->plan_name ?: ($inv->plan_slug ?: 'SaaS Subscription') }}</span>
                                <span class="text-2xs text-slate-400 block">{{ $inv->notes ?: 'Monthly ERP & POS Service' }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600 whitespace-nowrap">
                                {{ $inv->invoice_date ? \Carbon\Carbon::parse($inv->invoice_date)->format('M d, Y') : $inv->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                ৳ {{ number_format((float) $inv->total_amount, 2) }}
                            </td>
                            <td class="px-5 py-3 text-center whitespace-nowrap">
                                @if($inv->status === 'paid')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fas fa-check-circle mr-1 text-emerald-500"></i> Paid
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fas fa-clock mr-1 text-rose-500"></i> Unpaid
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('settings.subscription.print-invoice', $inv->id) }}" target="_blank"
                                       title="Print official tax invoice / receipt"
                                       class="inline-flex items-center px-2.5 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-xs font-semibold shadow-2xs transition-colors cursor-pointer min-h-[32px]">
                                        <i class="fas fa-print mr-1 text-slate-400"></i> Receipt
                                    </a>
                                    @if($inv->status !== 'paid')
                                        <a href="{{ route('settings.subscription.pay-invoice', $inv->id) }}" target="_blank"
                                           class="inline-flex items-center px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-2xs transition-colors cursor-pointer min-h-[32px]">
                                            <i class="fas fa-credit-card mr-1"></i> Pay Now
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
