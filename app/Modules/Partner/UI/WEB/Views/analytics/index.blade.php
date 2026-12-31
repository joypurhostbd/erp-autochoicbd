@extends('partner::layouts.partner')

@section('title', 'Fleet Analytics & Economics')

@section('content')
<div class="space-y-6">
    <!-- Header with Cache Info & Refresh Action -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Fleet Analytics &amp; Forecasting</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 uppercase tracking-wider">
                    {{ $partner->tier->value }} Tier
                </span>
            </div>
            <p class="text-xs text-slate-500">
                High-performance aggregated telemetry for <span class="font-bold text-slate-700">{{ $partner->name }}</span> &bull;
                Telemetry Cached: <span class="font-mono text-slate-700 font-semibold">{{ \Carbon\Carbon::parse($telemetry->cachedAt)->diffForHumans() }}</span>
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('partner.analytics', ['refresh' => 1]) }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors" title="Force compute fresh metrics without cache">
                <i class="fas fa-rotate text-blue-600"></i>
                <span>Refresh Metrics</span>
            </a>
            <a href="{{ route('partner.wallet.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold text-white shadow-xs hover:brightness-110 active:brightness-95 transition-all" style="background-color: var(--partner-primary)">
                <i class="fas fa-wallet"></i>
                <span>Top-up Wallet</span>
            </a>
        </div>
    </div>

    <!-- Executive Financial Runway Cockpit -->
    <div class="bg-slate-900 text-white rounded-2xl p-6 shadow-xs relative overflow-hidden border border-slate-800">
        <div class="relative z-10 grid grid-cols-1 md:grid-cols-4 gap-6">
            <!-- Purchasing Power -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Total Purchasing Power</span>
                <div class="text-3xl font-black text-white tracking-tight">
                    ৳{{ number_format($telemetry->purchasingPower, 2) }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1">
                    Cash: <span class="font-mono text-emerald-400 font-bold">৳{{ number_format($telemetry->currentWalletBalance, 2) }}</span> &bull; 
                    Credit: <span class="font-mono text-blue-400 font-bold">৳{{ number_format($telemetry->creditLimit, 2) }}</span>
                </div>
            </div>

            <!-- Monthly Wholesale Commitment -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Monthly Wholesale Burn</span>
                <div class="text-3xl font-black text-amber-400 tracking-tight">
                    ৳{{ number_format($telemetry->monthlyWholesaleCommitment, 2) }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1">
                    Across <span class="font-bold text-slate-200">{{ $telemetry->activeStores }}</span> active billed store(s)
                </div>
            </div>

            <!-- Daily Burn Rate -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Daily Wholesale Burn</span>
                <div class="text-3xl font-black text-purple-400 tracking-tight">
                    ৳{{ number_format($telemetry->dailyWholesaleBurnRate, 2) }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1">
                    Average cost per 24 hours
                </div>
            </div>

            <!-- Estimated Wallet Runway -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Estimated Wallet Runway</span>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight {{ $telemetry->projectedRunwayDays <= 7 ? 'text-rose-400' : ($telemetry->projectedRunwayDays <= 30 ? 'text-amber-400' : 'text-emerald-400') }}">
                        {{ $telemetry->projectedRunwayDays >= 999 ? '∞' : $telemetry->projectedRunwayDays }}
                    </span>
                    <span class="text-sm font-bold text-slate-300">Days</span>
                </div>
                <div class="text-[11px] mt-1 {{ $telemetry->projectedRunwayDays <= 7 ? 'text-rose-300 font-bold' : 'text-slate-400' }}">
                    @if($telemetry->projectedRunwayDays <= 7)
                        <i class="fas fa-triangle-exclamation mr-1 text-rose-400"></i> Low runway! Recharge wallet soon.
                    @elseif($telemetry->projectedRunwayDays <= 30)
                        <i class="fas fa-circle-info mr-1 text-amber-400"></i> Healthy runway (&lt;30 days).
                    @else
                        <i class="fas fa-circle-check mr-1 text-emerald-400"></i> Sufficient balance float.
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Commercial Economics & Margin Breakdown -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- Monthly Retail Revenue -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Retail Revenue (MRR)</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold">
                    <i class="fas fa-coins"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-slate-900">
                ৳{{ number_format($telemetry->monthlyRetailRevenue, 2) }}
            </div>
            <p class="text-xs text-slate-500 mt-1">Total retail pricing configured across customer packages</p>
        </div>

        <!-- Projected Gross Profit -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Gross Margin &amp; Profit</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold">
                    <i class="fas fa-chart-line-up"></i>
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-black text-blue-600">৳{{ number_format($telemetry->projectedGrossProfit, 2) }}</span>
                <span class="text-xs font-extrabold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800">{{ $telemetry->grossMarginPercent }}%</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">Retail Revenue minus Wholesale Platform Costs</p>
        </div>

        <!-- Fleet Aggregated Capacity -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Fleet Resource Commitments</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm font-bold">
                    <i class="fas fa-server"></i>
                </div>
            </div>
            <div class="space-y-1.5 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-600">Total Users:</span>
                    <span class="font-bold text-slate-900">{{ number_format($telemetry->totalSubscribedUsers) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Total Products:</span>
                    <span class="font-bold text-slate-900">{{ number_format($telemetry->totalSubscribedProducts) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Total Storage:</span>
                    <span class="font-bold text-slate-900">{{ number_format($telemetry->totalStorageMb) }} MB</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Fleet Health Distribution Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs text-center">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block mb-1">Total Stores</span>
            <span class="text-2xl font-black text-slate-900">{{ $telemetry->totalStores }}</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs text-center">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 block mb-1">Active Fleet</span>
            <span class="text-2xl font-black text-emerald-600">{{ $telemetry->activeStores }}</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs text-center">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600 block mb-1">Expiring &le; 7d</span>
            <span class="text-2xl font-black text-amber-600">{{ $telemetry->storesExpiringWithin7Days }}</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs text-center">
            <span class="text-[11px] font-bold uppercase tracking-wider text-blue-600 block mb-1">Expiring &le; 30d</span>
            <span class="text-2xl font-black text-blue-600">{{ $telemetry->storesExpiringWithin30Days }}</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs text-center">
            <span class="text-[11px] font-bold uppercase tracking-wider text-purple-600 block mb-1">In Grace</span>
            <span class="text-2xl font-black text-purple-600">{{ $telemetry->gracePeriodStores }}</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs text-center">
            <span class="text-[11px] font-bold uppercase tracking-wider text-rose-600 block mb-1">Suspended</span>
            <span class="text-2xl font-black text-rose-600">{{ $telemetry->suspendedStores }}</span>
        </div>
    </div>

    <!-- Expiring Customer Stores (Tactical Watchlist) -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-clock text-amber-500"></i>
                    <span>Upcoming Store Expirations (Next 30 Days)</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Stores requiring wholesale renewal or customer billing attention</p>
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                {{ $expiringStores->count() }} store(s)
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-3">Store Domain / ID</th>
                        <th class="px-6 py-3">Assigned Package</th>
                        <th class="px-6 py-3">Admin Email</th>
                        <th class="px-6 py-3">Expiration Date</th>
                        <th class="px-6 py-3">Days Remaining</th>
                        <th class="px-6 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expiringStores as $store)
                        @php
                            $subEnd = \Carbon\Carbon::parse($store->subscription_ends_at);
                            $daysLeft = (int) now()->diffInDays($subEnd, false);
                        @endphp
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="px-6 py-3 font-semibold text-slate-900">
                                <a href="{{ route('partner.tenants.show', $store->id) }}" class="hover:underline text-blue-600 font-bold">
                                    {{ $store->id }}
                                </a>
                            </td>
                            <td class="px-6 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                    {{ $store->partnerPackage?->name ?? 'Standard' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 font-mono text-slate-600">{{ $store->admin_email ?? 'N/A' }}</td>
                            <td class="px-6 py-3 font-medium text-slate-800">
                                {{ $subEnd->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-3 font-bold">
                                @if($daysLeft <= 3)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-black bg-rose-100 text-rose-800">
                                        {{ $daysLeft }} day(s) left
                                    </span>
                                @elseif($daysLeft <= 7)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                        {{ $daysLeft }} day(s) left
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-800">
                                        {{ $daysLeft }} days left
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right">
                                <a href="{{ route('partner.tenants.show', $store->id) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 transition-colors">
                                    <span>Manage</span>
                                    <i class="fas fa-arrow-right text-[10px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                                <i class="fas fa-circle-check text-2xl text-emerald-500 mb-2 block"></i>
                                <p class="text-xs font-medium">No stores are expiring within the next 30 days.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- High Resource Utilization Stores (>80% quota) -->
    @if(!empty($telemetry->highUtilizationStores))
        <div class="bg-white border border-amber-200 rounded-2xl shadow-2xs overflow-hidden">
            <div class="px-6 py-4 bg-amber-50/60 border-b border-amber-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-amber-900 uppercase tracking-wider flex items-center gap-2">
                        <i class="fas fa-triangle-exclamation text-amber-600"></i>
                        <span>High Quota Utilization Watchlist (&gt;80% Limit)</span>
                    </h2>
                    <p class="text-xs text-amber-700 mt-0.5">These stores are approaching plan ceilings and may require an upsell package upgrade</p>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-200 text-amber-900">
                    {{ count($telemetry->highUtilizationStores) }} store(s)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-3">Store ID</th>
                            <th class="px-6 py-3">User Utilization</th>
                            <th class="px-6 py-3">Product Utilization</th>
                            <th class="px-6 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($telemetry->highUtilizationStores as $util)
                            <tr class="hover:bg-slate-50/75 transition-colors">
                                <td class="px-6 py-3 font-bold text-slate-900">
                                    <a href="{{ route('partner.tenants.show', $util['tenant_id']) }}" class="text-blue-600 hover:underline">
                                        {{ $util['tenant_id'] }}
                                    </a>
                                </td>
                                <td class="px-6 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-24 bg-slate-200 rounded-full h-2 overflow-hidden">
                                            <div class="bg-amber-500 h-2 rounded-full" style="width: {{ min(100, $util['user_ratio']) }}%"></div>
                                        </div>
                                        <span class="font-bold text-slate-800">{{ $util['used_users'] }}/{{ $util['limit_users'] }} ({{ $util['user_ratio'] }}%)</span>
                                    </div>
                                </td>
                                <td class="px-6 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-24 bg-slate-200 rounded-full h-2 overflow-hidden">
                                            <div class="bg-purple-500 h-2 rounded-full" style="width: {{ min(100, $util['product_ratio']) }}%"></div>
                                        </div>
                                        <span class="font-bold text-slate-800">{{ $util['used_products'] }}/{{ $util['limit_products'] }} ({{ $util['product_ratio'] }}%)</span>
                                    </div>
                                </td>
                                <td class="px-6 py-3 text-right">
                                    <a href="{{ route('partner.tenants.show', $util['tenant_id']) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-100 text-amber-800 hover:bg-amber-200 transition-colors">
                                        <span>Upgrade Package</span>
                                        <i class="fas fa-arrow-up text-[10px]"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
