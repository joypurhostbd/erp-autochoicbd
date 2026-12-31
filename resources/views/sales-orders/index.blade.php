@extends('layouts.app')

@section('title', 'Sales Orders — Enterprise Order Management')

@section('content')
<div class="py-6 space-y-6">
    <!-- Executive Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-orange-50 text-orange-600 border border-orange-100 flex items-center justify-center shrink-0 shadow-2xs">
                <i class="fas fa-shopping-cart text-lg"></i>
            </div>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Sales Orders</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        {{ number_format($salesOrders->total()) }} total records
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Manage omnichannel orders, fulfillment pipeline, and receivables collection.</p>
            </div>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
            @if(!($pinVerified ?? false))
            <button type="button" onclick="showPinModal()" class="inline-flex items-center justify-center rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 px-3.5 py-2 text-xs sm:text-sm font-semibold shadow-2xs transition-colors cursor-pointer" title="Unlock financial amounts with manager PIN">
                <i class="fas fa-lock text-amber-600 mr-1.5"></i>
                <span>Unlock Amounts</span>
            </button>
            @endif
            <a href="{{ route('pos.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:text-slate-900 transition-colors cursor-pointer">
                <i class="fas fa-cash-register mr-1.5 text-slate-500"></i>
                <span>POS Terminal</span>
            </a>
            <a href="{{ route('sales-orders.create') }}" class="inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 px-4 py-2 text-xs sm:text-sm font-bold text-white shadow-xs transition-colors cursor-pointer">
                <i class="fas fa-plus mr-1.5"></i>
                <span>New Sales Order</span>
            </a>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div id="alert-success" class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-2xl shadow-2xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <i class="fas fa-check-circle text-emerald-600 text-lg flex-shrink-0"></i>
                <p class="text-xs sm:text-sm font-medium">{{ session('success') }}</p>
            </div>
            <button type="button" onclick="document.getElementById('alert-success').remove()" class="text-emerald-600 hover:text-emerald-800 p-1.5 rounded-lg hover:bg-emerald-100 transition-colors cursor-pointer">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-2xl shadow-2xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-rose-600 text-lg flex-shrink-0"></i>
                <p class="text-xs sm:text-sm font-medium">{{ session('error') }}</p>
            </div>
            <button type="button" onclick="document.getElementById('alert-error').remove()" class="text-rose-600 hover:text-rose-800 p-1.5 rounded-lg hover:bg-rose-100 transition-colors cursor-pointer">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    @php
        $totalOrdersCount = (int) ($stats->total_orders ?? $salesOrders->total());
        $totalRevenueAmount = (float) ($stats->total_revenue ?? 0);
        $totalPaidAmount = (float) ($stats->total_paid ?? 0);
        $totalDueAmount = (float) ($stats->total_due ?? 0);
        $completedCount = (int) ($stats->completed_orders ?? 0);
        $pendingCount = (int) ($stats->pending_orders ?? 0);
        $draftCount = (int) ($stats->draft_orders ?? 0);
        $confirmedCount = (int) ($stats->confirmed_orders ?? 0);
        $processingCount = (int) ($stats->processing_orders ?? 0);
        $cancelledCount = (int) ($stats->cancelled_orders ?? 0);
        $voidedCount = (int) ($stats->voided_orders ?? 0);
        $refundedCount = (int) ($stats->refunded_orders ?? 0);
        $posCount = (int) ($stats->pos_orders ?? 0);
        $onlineCount = (int) ($stats->online_orders ?? 0);
        $wholesaleCount = (int) ($stats->wholesale_orders ?? 0);
        $retailCount = (int) ($stats->retail_orders ?? 0);
    @endphp

    <!-- Executive 4-Pulse KPI Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Total Orders -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Total Orders</p>
                    <p class="text-2xl font-bold text-slate-900 font-mono">{{ number_format($totalOrdersCount) }}</p>
                </div>
                <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl border border-blue-100 flex items-center justify-center shrink-0">
                    <i class="fas fa-shopping-bag text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center gap-2 text-2xs text-slate-500 flex-wrap">
                <span class="inline-flex items-center text-emerald-600 font-semibold">
                    <i class="fas fa-check-circle mr-1 text-3xs"></i>{{ number_format($completedCount) }} completed
                </span>
                <span>•</span>
                <span class="inline-flex items-center text-amber-600 font-semibold">
                    <i class="fas fa-clock mr-1 text-3xs"></i>{{ number_format($pendingCount) }} pending
                </span>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Gross Revenue</p>
                    @if($pinVerified ?? false)
                        <p class="text-2xl font-bold text-slate-900 font-mono">
                            {{ number_format($totalRevenueAmount, 2) }}
                            <span class="text-xs font-sans text-slate-500 font-semibold">{{ $storeCurrency ?? 'BDT' }}</span>
                        </p>
                    @else
                        <div class="flex items-center gap-2">
                            <span class="text-2xl font-bold text-slate-900 tracking-widest select-none">••••••</span>
                            <button type="button" onclick="showPinModal()" class="text-xs text-amber-600 hover:text-amber-800 font-semibold underline flex items-center gap-1 cursor-pointer" title="Enter PIN to unlock">
                                <i class="fas fa-lock text-3xs"></i> PIN
                            </button>
                        </div>
                    @endif
                </div>
                <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl border border-emerald-100 flex items-center justify-center shrink-0">
                    <i class="fas fa-coins text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 text-2xs text-slate-500 flex items-center justify-between">
                <span>Gross sales value</span>
                <span class="font-semibold text-slate-700 font-mono">{{ $totalOrdersCount > 0 ? number_format($totalRevenueAmount / $totalOrdersCount, 2) . ' avg' : '0.00 avg' }}</span>
            </div>
        </div>

        <!-- Total Paid -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Paid / Collected</p>
                    @if($pinVerified ?? false)
                        <p class="text-2xl font-bold text-emerald-700 font-mono">
                            {{ number_format($totalPaidAmount, 2) }}
                            <span class="text-xs font-sans text-emerald-600 font-semibold">{{ $storeCurrency ?? 'BDT' }}</span>
                        </p>
                    @else
                        <div class="flex items-center gap-2">
                            <span class="text-2xl font-bold text-emerald-700 tracking-widest select-none">••••••</span>
                            <button type="button" onclick="showPinModal()" class="text-xs text-amber-600 hover:text-amber-800 font-semibold underline flex items-center gap-1 cursor-pointer" title="Enter PIN to unlock">
                                <i class="fas fa-lock text-3xs"></i> PIN
                            </button>
                        </div>
                    @endif
                </div>
                <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl border border-emerald-100 flex items-center justify-center shrink-0">
                    <i class="fas fa-wallet text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 text-2xs text-slate-500 flex items-center justify-between">
                <span>Collection rate</span>
                <span class="font-semibold text-emerald-700 font-mono">
                    {{ $totalRevenueAmount > 0 ? number_format(($totalPaidAmount / $totalRevenueAmount) * 100, 1) : 0 }}%
                </span>
            </div>
        </div>

        <!-- Total Due -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Outstanding Due</p>
                    @if($pinVerified ?? false)
                        <p class="text-2xl font-bold {{ $totalDueAmount > 0 ? 'text-rose-600' : 'text-slate-900' }} font-mono">
                            {{ number_format($totalDueAmount, 2) }}
                            <span class="text-xs font-sans text-slate-500 font-semibold">{{ $storeCurrency ?? 'BDT' }}</span>
                        </p>
                    @else
                        <div class="flex items-center gap-2">
                            <span class="text-2xl font-bold text-rose-600 tracking-widest select-none">••••••</span>
                            <button type="button" onclick="showPinModal()" class="text-xs text-amber-600 hover:text-amber-800 font-semibold underline flex items-center gap-1 cursor-pointer" title="Enter PIN to unlock">
                                <i class="fas fa-lock text-3xs"></i> PIN
                            </button>
                        </div>
                    @endif
                </div>
                <div class="w-11 h-11 {{ $totalDueAmount > 0 ? 'bg-rose-50 text-rose-600 border-rose-100' : 'bg-slate-50 text-slate-500 border-slate-100' }} rounded-xl border flex items-center justify-center shrink-0">
                    <i class="fas fa-hand-holding-dollar text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 text-2xs text-slate-500 flex items-center justify-between">
                <span>Active collectible</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold {{ $totalDueAmount > 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                    {{ $totalDueAmount > 0 ? 'Action Required' : 'Fully Settled' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Distribution Badges: Omnichannel & Fulfillment Pipeline -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <!-- Channel Breakdown -->
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-2xs font-bold text-slate-500 uppercase tracking-wider mr-1 flex items-center gap-1">
                    <i class="fas fa-layer-group text-slate-400"></i> Channels:
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-orange-50 text-orange-800 border border-orange-200">
                    <i class="fas fa-cash-register text-3xs text-orange-600"></i> POS: <strong class="font-mono">{{ $posCount }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200">
                    <i class="fas fa-globe text-3xs text-indigo-600"></i> Online: <strong class="font-mono">{{ $onlineCount }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200">
                    <i class="fas fa-boxes-stacked text-3xs text-blue-600"></i> Wholesale: <strong class="font-mono">{{ $wholesaleCount }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200">
                    <i class="fas fa-store text-3xs text-slate-600"></i> Retail: <strong class="font-mono">{{ $retailCount }}</strong>
                </span>
            </div>

            <!-- Status Breakdown -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="text-2xs font-bold text-slate-500 uppercase tracking-wider mr-1 flex items-center gap-1">
                    <i class="fas fa-tasks text-slate-400"></i> Status:
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Draft: {{ $draftCount }}
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pending: {{ $pendingCount }}
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold bg-blue-50 text-blue-800 border border-blue-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Confirmed: {{ $confirmedCount }}
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold bg-purple-50 text-purple-800 border border-purple-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span> Processing: {{ $processingCount }}
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Completed: {{ $completedCount }}
                </span>
                @if($cancelledCount > 0)
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Cancelled: {{ $cancelledCount }}
                </span>
                @endif
                @if($voidedCount > 0)
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Voided: {{ $voidedCount }}
                </span>
                @endif
                @if($refundedCount > 0)
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold bg-orange-50 text-orange-800 border border-orange-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span> Refunded: {{ $refundedCount }}
                </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Quick Filter Segmented Pills -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-3 shadow-2xs overflow-x-auto">
        <div class="flex items-center gap-2 min-w-max">
            <span class="text-2xs font-bold uppercase tracking-wider text-slate-500 mr-1.5 flex items-center gap-1.5 shrink-0">
                <i class="fas fa-bolt text-orange-500"></i> Quick Filters:
            </span>
            @php
                $currentParams = request()->except(['status', 'order_type', 'date_from', 'date_to', 'page']);
                $activeStatus = request('status');
                $activeType = request('order_type');
                $activeDateFrom = request('date_from');
                $activeDateTo = request('date_to');
                $isAll = empty($activeStatus) && empty($activeType) && empty($activeDateFrom) && empty($activeDateTo);
            @endphp
            
            <a href="{{ route('sales-orders.index', $currentParams) }}" 
               class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $isAll ? 'bg-slate-900 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                All Orders
            </a>
            <a href="{{ route('sales-orders.index', array_merge($currentParams, ['date_from' => date('Y-m-d'), 'date_to' => date('Y-m-d')])) }}" 
               class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ ($activeDateFrom === date('Y-m-d') && $activeDateTo === date('Y-m-d')) ? 'bg-orange-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fas fa-calendar-day mr-1.5 text-3xs"></i> Today
            </a>
            <a href="{{ route('sales-orders.index', array_merge($currentParams, ['date_from' => date('Y-m-01'), 'date_to' => date('Y-m-t')])) }}" 
               class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ ($activeDateFrom === date('Y-m-01') && $activeDateTo === date('Y-m-t')) ? 'bg-orange-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fas fa-calendar-alt mr-1.5 text-3xs"></i> This Month
            </a>
            <a href="{{ route('sales-orders.index', array_merge($currentParams, ['status' => 'completed'])) }}" 
               class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $activeStatus === 'completed' ? 'bg-emerald-700 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fas fa-check-circle mr-1.5 text-3xs"></i> Completed
            </a>
            <a href="{{ route('sales-orders.index', array_merge($currentParams, ['status' => 'pending'])) }}" 
               class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $activeStatus === 'pending' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fas fa-clock mr-1.5 text-3xs"></i> Pending
            </a>
            <a href="{{ route('sales-orders.index', array_merge($currentParams, ['status' => 'draft'])) }}" 
               class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $activeStatus === 'draft' ? 'bg-slate-700 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fas fa-file-lines mr-1.5 text-3xs"></i> Draft
            </a>
            <a href="{{ route('sales-orders.index', array_merge($currentParams, ['order_type' => 'pos'])) }}" 
               class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $activeType === 'pos' ? 'bg-orange-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fas fa-cash-register mr-1.5 text-3xs"></i> POS
            </a>
            <a href="{{ route('sales-orders.index', array_merge($currentParams, ['order_type' => 'online'])) }}" 
               class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $activeType === 'online' ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fas fa-globe mr-1.5 text-3xs"></i> Online
            </a>
            <a href="{{ route('sales-orders.index', array_merge($currentParams, ['order_type' => 'wholesale'])) }}" 
               class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $activeType === 'wholesale' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fas fa-boxes-stacked mr-1.5 text-3xs"></i> Wholesale
            </a>
        </div>
    </div>

    <!-- Advanced Filter & Search Accordion -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-5 sm:p-6">
        <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center border border-slate-200 shadow-2xs shrink-0">
                    <i class="fas fa-sliders text-xs"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 tracking-tight">Advanced Filter &amp; Search</h2>
                    <p class="text-2xs text-slate-500">Filter sales orders across customers, branches, dates, or sales channels</p>
                </div>
            </div>
            <button type="button" onclick="toggleFilters()" class="text-slate-500 hover:text-slate-800 p-2 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer" title="Toggle filters view">
                <i class="fas fa-chevron-down text-xs transition-transform" id="filterToggleIcon"></i>
            </button>
        </div>

        <div id="filterContent">
            <form method="GET" action="{{ route('sales-orders.index') }}" id="salesOrdersFilterForm" class="space-y-4">
                <!-- Search Bar -->
                <div>
                    <label for="search" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-search mr-1 text-slate-400"></i> Search Term
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fas fa-search text-xs"></i>
                        </div>
                        <input type="text" 
                               name="search" 
                               id="search" 
                               value="{{ request('search') }}" 
                               placeholder="Search by order number (#SO-...), customer name, phone number..."
                               class="block w-full pl-9 pr-10 py-2.5 border border-slate-300 rounded-xl shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs sm:text-sm transition-colors bg-white">
                        @if(request('search'))
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <a href="{{ route('sales-orders.index', array_filter(request()->except('search'))) }}" 
                                   class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer"
                                   title="Clear search">
                                    <i class="fas fa-times text-xs"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Dropdowns & Range Grid -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6 text-xs">
                    <div>
                        <label for="status" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Status</label>
                        <select name="status" id="status" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 transition-colors bg-white">
                            <option value="">All Statuses</option>
                            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                            <option value="processing" {{ request('status') === 'processing' ? 'selected' : '' }}>Processing</option>
                            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            <option value="voided" {{ request('status') === 'voided' ? 'selected' : '' }}>Voided</option>
                            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>

                    <div>
                        <label for="customer_id" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Customer</label>
                        <select name="customer_id" id="customer_id" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 transition-colors bg-white">
                            <option value="">All Customers</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ (string)request('customer_id') === (string)$customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }}{{ $customer->phone ? ' (' . $customer->phone . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="warehouse_id" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Warehouse / Store</label>
                        <select name="warehouse_id" id="warehouse_id" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 transition-colors bg-white">
                            <option value="">All Stores</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ (string)request('warehouse_id') === (string)$warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="order_type" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Channel</label>
                        <select name="order_type" id="order_type" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 transition-colors bg-white">
                            <option value="">All Channels</option>
                            <option value="pos" {{ request('order_type') === 'pos' ? 'selected' : '' }}>POS</option>
                            <option value="online" {{ request('order_type') === 'online' ? 'selected' : '' }}>Online</option>
                            <option value="wholesale" {{ request('order_type') === 'wholesale' ? 'selected' : '' }}>Wholesale</option>
                            <option value="retail" {{ request('order_type') === 'retail' ? 'selected' : '' }}>Retail</option>
                        </select>
                    </div>

                    <div>
                        <label for="date_from" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Date From</label>
                        <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}"
                               class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 transition-colors bg-white">
                    </div>

                    <div>
                        <label for="date_to" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Date To</label>
                        <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}"
                               class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 transition-colors bg-white">
                    </div>
                </div>

                <!-- Form Action Buttons -->
                <div class="flex items-center justify-between pt-3 border-t border-slate-100 flex-wrap gap-2.5">
                    <div class="flex items-center gap-2">
                        @if(request()->hasAny(['search', 'status', 'customer_id', 'warehouse_id', 'salesperson_id', 'order_type', 'date_from', 'date_to']))
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-2xs font-bold bg-orange-50 text-orange-700 border border-orange-200">
                                <i class="fas fa-filter mr-1"></i> Active Filters Applied
                            </span>
                            <a href="{{ route('sales-orders.index') }}" class="text-xs text-rose-600 hover:text-rose-800 font-semibold transition-colors cursor-pointer">
                                Reset All
                            </a>
                        @endif
                    </div>
                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('sales-orders.index') }}" class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold shadow-2xs transition-colors cursor-pointer">
                            Clear
                        </a>
                        <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold shadow-xs transition-colors cursor-pointer">
                            <i class="fas fa-filter mr-1.5 text-xs"></i> Apply Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Table Container (Loaded dynamically or rendered statically) -->
    <div id="sales-orders-table-container">
        @include('sales-orders.partials.table')
    </div>
</div>

<!-- Standard Enterprise ERP Payment Modal -->
<div id="paymentModal" style="display: none;" class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-50 flex items-center justify-center p-4 overflow-y-auto hidden">
    <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden my-6 animate-in fade-in zoom-in-95 duration-150">
        <!-- Header -->
        <div class="bg-gradient-to-r from-slate-900 to-slate-800 text-white px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-orange-500/20 text-orange-400 border border-orange-500/30 flex items-center justify-center text-lg font-bold">
                    <i class="fas fa-hand-holding-dollar text-base"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold leading-tight">Collect Due Payment</h3>
                    <p class="text-xs text-slate-300 mt-0.5">
                        Order <span class="font-mono font-semibold text-orange-400" id="paymentOrderNumber">—</span>
                    </p>
                </div>
            </div>
            <button type="button" onclick="closePaymentModal()" class="text-slate-400 hover:text-white p-2 rounded-xl hover:bg-slate-800 transition-colors cursor-pointer" title="Close Modal">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <div class="p-6 space-y-4">
            <!-- 3-Column Financial KPI Summary Cards -->
            <div class="grid grid-cols-3 gap-2.5">
                <div class="p-3 bg-slate-50 border border-slate-200 rounded-2xl text-center shadow-2xs">
                    <span class="block text-3xs font-bold text-slate-500 uppercase tracking-wider">Total Amount</span>
                    <span class="block text-xs sm:text-sm font-mono font-bold text-slate-900 mt-0.5" id="paymentTotalAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                </div>
                <div class="p-3 bg-emerald-50/60 border border-emerald-200 rounded-2xl text-center shadow-2xs">
                    <span class="block text-3xs font-bold text-emerald-700 uppercase tracking-wider">Paid Amount</span>
                    <span class="block text-xs sm:text-sm font-mono font-bold text-emerald-700 mt-0.5" id="paymentPaidAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                </div>
                <div class="p-3 bg-rose-50/60 border border-rose-200 rounded-2xl text-center shadow-2xs">
                    <span class="block text-3xs font-bold text-rose-700 uppercase tracking-wider">Net Due (Max)</span>
                    <span class="block text-xs sm:text-sm font-mono font-bold text-rose-700 mt-0.5" id="paymentDueAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                </div>
            </div>

            <form id="paymentForm" onsubmit="submitPayment(event)" class="space-y-3.5">
                <input type="hidden" id="paymentOrderId" name="order_id">

                <!-- Amount Input + Quick Fill Presets -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="paymentAmount" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Payment Amount <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-2xs text-slate-500">Max Due: <strong id="paymentMaxAmount" class="font-mono text-slate-800"></strong> {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <div class="relative">
                        <input type="number" id="paymentAmount" name="amount" step="0.01" min="0.01" required
                            oninput="handleIndexPaymentAmountChange()"
                            class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-sm font-mono font-bold py-2.5 pl-3.5 pr-14 bg-white">
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-xs font-bold text-slate-400 font-mono">
                            {{ $storeCurrency ?? 'BDT' }}
                        </div>
                    </div>
                    <!-- Quick Amount Preset Pills -->
                    <div class="flex items-center gap-1.5 mt-2">
                        <span class="text-3xs font-semibold text-slate-400 uppercase tracking-wider mr-0.5">Quick Fill:</span>
                        <button type="button" onclick="setIndexQuickPaymentAmount('full')"
                            class="px-2.5 py-1 rounded-lg text-2xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                            Full Due
                        </button>
                        <button type="button" onclick="setIndexQuickPaymentAmount('half')"
                            class="px-2.5 py-1 rounded-lg text-2xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                            50% Due
                        </button>
                        <button type="button" onclick="setIndexQuickPaymentAmount('clear')"
                            class="px-2.5 py-1 rounded-lg text-2xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-500 transition cursor-pointer">
                            Clear
                        </button>
                    </div>
                </div>

                <!-- Payment Method Selection -->
                <div>
                    <label for="paymentMethod" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Payment Method <span class="text-rose-500">*</span>
                    </label>
                    <select id="paymentMethod" name="payment_method" required onchange="handleIndexPaymentMethodChange()"
                        class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 font-medium bg-white">
                        <option value="cash" selected>Cash (Drawer: {{ number_format($currentDrawerCash ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }})</option>
                        @foreach($banks ?? [] as $bank)
                            <option value="bank_{{ $bank->id }}" data-balance="{{ (float)$bank->opening_balance }}" data-name="{{ $bank->name }}" data-account="{{ $bank->account_number }}">
                                {{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }} — Bal: {{ number_format((float)$bank->opening_balance, 2) }} {{ $storeCurrency ?? 'BDT' }}
                            </option>
                        @endforeach
                        <option value="store_credit">
                            Store Credit / Customer Wallet
                        </option>
                    </select>
                </div>

                <!-- Dynamic Live Channel Context & Balance Box -->
                <div id="paymentMethodContextCard" class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200 text-xs transition-all shadow-2xs">
                    <!-- Dynamic info populated by handleIndexPaymentMethodChange() -->
                </div>

                <!-- Reference & Notes Fields (2-Columns) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label for="paymentReference" class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Reference / Trx ID
                        </label>
                        <input type="text" id="paymentReference" name="reference_number" placeholder="e.g. Bank slip, Trx ID, Check #"
                            class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 bg-white">
                    </div>
                    <div>
                        <label for="paymentNotes" class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Remarks / Internal Notes
                        </label>
                        <input type="text" id="paymentNotes" name="notes" placeholder="Notes regarding settlement..."
                            class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 bg-white">
                    </div>
                </div>

                <!-- Real-Time Settlement Outcome Preview -->
                <div class="p-3 bg-gradient-to-r from-slate-100 to-orange-50/50 rounded-2xl border border-slate-200 text-2xs space-y-1 font-mono shadow-2xs">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>New Total Paid:</span>
                        <span class="font-bold text-slate-900" id="previewProjectedPaid">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-700 border-t border-slate-200/70 pt-1">
                        <span class="font-sans font-semibold">Remaining Due After Settlement:</span>
                        <span class="font-bold text-rose-600" id="previewProjectedDue">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-2.5 pt-2.5 border-t border-slate-100">
                    <button type="button" onclick="closePaymentModal()"
                        class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors cursor-pointer shadow-2xs">
                        Cancel
                    </button>
                    <button type="submit" id="paymentSubmitBtn"
                        class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-check text-xs"></i>
                        <span>Record &amp; Apply Payment</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Manager PIN Verification Modal (Clean Enterprise Style) -->
<div id="pinModal" style="display: none;" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-[60] flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full border border-slate-200 overflow-hidden">
        <div class="p-6">
            <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-200 shadow-2xs">
                        <i class="fas fa-shield-alt text-xs"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 tracking-tight">Manager PIN Required</h3>
                        <p class="text-2xs text-slate-500">Authenticate to reveal financial values</p>
                    </div>
                </div>
                <button type="button" onclick="closePinModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer" title="Close PIN Modal">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            
            <form id="pinForm" onsubmit="verifyPin(event)">
                <div class="mb-4">
                    <label for="pinInput" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Enter PIN (4-8 digits)</label>
                    <input type="password" id="pinInput" name="pin" maxlength="8" minlength="4" required
                        class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-sm tracking-widest text-center py-2.5 bg-white"
                        placeholder="••••"
                        autocomplete="off"
                        autofocus>
                    <div id="pinError" class="mt-2 text-xs text-rose-600 hidden font-medium"></div>
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closePinModal()" 
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors cursor-pointer shadow-2xs">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="px-4 py-2 text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 rounded-xl shadow-xs transition-colors cursor-pointer">
                        <i class="fas fa-unlock mr-1"></i> Verify &amp; Unlock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toast Notification Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-[10000] flex flex-col space-y-2 max-w-md pointer-events-none"></div>

<script>
// Filter Toggle Function
function toggleFilters() {
    const filterContent = document.getElementById('filterContent');
    const filterIcon = document.getElementById('filterToggleIcon');
    if (!filterContent) return;
    
    if (filterContent.classList.contains('hidden')) {
        filterContent.classList.remove('hidden');
        if (filterIcon) {
            filterIcon.classList.remove('fa-chevron-up');
            filterIcon.classList.add('fa-chevron-down');
        }
    } else {
        filterContent.classList.add('hidden');
        if (filterIcon) {
            filterIcon.classList.remove('fa-chevron-down');
            filterIcon.classList.add('fa-chevron-up');
        }
    }
}

// PIN Modal Functions
function showPinModal() {
    const pinModal = document.getElementById('pinModal');
    const pinInput = document.getElementById('pinInput');
    const pinError = document.getElementById('pinError');
    if (pinError) pinError.classList.add('hidden');
    if (!pinModal) return;
    pinModal.style.display = 'flex';
    if (pinInput) {
        pinInput.value = '';
        setTimeout(() => pinInput.focus(), 50);
    }
}

function closePinModal() {
    const pinModal = document.getElementById('pinModal');
    if (pinModal) pinModal.style.display = 'none';
}

function verifyPin(e) {
    e.preventDefault();
    const pinInput = document.getElementById('pinInput');
    const pinError = document.getElementById('pinError');
    const pin = pinInput?.value || '';

    fetch('{{ route("sales-orders.verify-pin") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ pin: pin })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closePinModal();
            window.location.reload();
        } else {
            if (pinError) {
                pinError.textContent = data.message || 'Invalid PIN. Please try again.';
                pinError.classList.remove('hidden');
            }
        }
    })
    .catch(err => {
        if (pinError) {
            pinError.textContent = 'Verification error. Please try again.';
            pinError.classList.remove('hidden');
        }
    });
}

// Payment Modal Variables & Functions
window.salesOrderDrawerCash = {{ (float) ($currentDrawerCash ?? 0) }};
window.salesOrderOpenSessionNumber = @json($openCashSession?->session_number ?? 'N/A');
@php
    $banksArray = ($banks ?? collect())->mapWithKeys(function($b) {
        return ['bank_' . $b->id => [
            'id' => $b->id,
            'name' => $b->name,
            'account_number' => $b->account_number ?? '',
            'branch_name' => $b->branch_name ?? '',
            'balance' => (float) $b->opening_balance,
        ]];
    })->toArray();
@endphp
window.salesOrderBanks = @json($banksArray);

let currentIndexCustomerId = null;
let currentIndexWalletBalance = 0;
let currentIndexDueAmount = 0;
let currentIndexTotalAmount = 0;
let currentIndexPaidAmount = 0;

function openPaymentModal(orderId, orderNumber, dueAmount, totalAmount, paidAmount, customerId) {
    currentIndexDueAmount = parseFloat(dueAmount) || 0;
    currentIndexTotalAmount = parseFloat(totalAmount) || 0;
    currentIndexPaidAmount = parseFloat(paidAmount) || 0;
    currentIndexCustomerId = customerId;

    document.getElementById('paymentOrderId').value = orderId;
    document.getElementById('paymentOrderNumber').textContent = '#' + orderNumber;
    document.getElementById('paymentTotalAmount').textContent = currentIndexTotalAmount.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    document.getElementById('paymentPaidAmount').textContent = currentIndexPaidAmount.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    document.getElementById('paymentDueAmount').textContent = currentIndexDueAmount.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    document.getElementById('paymentMaxAmount').textContent = currentIndexDueAmount.toFixed(2);
    
    const amountInput = document.getElementById('paymentAmount');
    amountInput.value = currentIndexDueAmount.toFixed(2);
    amountInput.max = currentIndexDueAmount.toFixed(2);

    handleIndexPaymentAmountChange();
    handleIndexPaymentMethodChange();

    if (customerId && customerId !== 'null') {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
        const fetchWallet = (url) => fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        });

        fetchWallet(`/api/pos/customers/${customerId}/wallet`)
            .then(response => {
                if (!response.ok) {
                    return fetchWallet(`/pos/customers/${customerId}/wallet`).then(r => r.json());
                }
                return response.json();
            })
            .then(result => {
                if (result.success && result.data) {
                    currentIndexWalletBalance = parseFloat(result.data.store_credit_balance !== undefined ? result.data.store_credit_balance : (result.data.wallet_balance || 0));
                } else {
                    currentIndexWalletBalance = 0;
                }
                handleIndexPaymentMethodChange();
            })
            .catch(() => {
                currentIndexWalletBalance = 0;
                handleIndexPaymentMethodChange();
            });
    }

    const modal = document.getElementById('paymentModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
    }
}

function setIndexQuickPaymentAmount(type) {
    const amountInput = document.getElementById('paymentAmount');
    if (!amountInput) return;
    if (type === 'full') {
        amountInput.value = currentIndexDueAmount.toFixed(2);
    } else if (type === 'half') {
        amountInput.value = (currentIndexDueAmount / 2).toFixed(2);
    } else if (type === 'clear') {
        amountInput.value = '';
    }
    handleIndexPaymentAmountChange();
}

function handleIndexPaymentAmountChange() {
    const amountInput = document.getElementById('paymentAmount');
    const entered = parseFloat(amountInput?.value || 0) || 0;
    const projectedPaid = currentIndexPaidAmount + entered;
    const projectedDue = Math.max(0, currentIndexDueAmount - entered);

    const projPaidEl = document.getElementById('previewProjectedPaid');
    const projDueEl = document.getElementById('previewProjectedDue');
    if (projPaidEl) projPaidEl.textContent = projectedPaid.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    if (projDueEl) {
        if (projectedDue <= 0 && entered > 0) {
            projDueEl.innerHTML = `<span class="text-emerald-700 font-bold">0.00 ${window.storeCurrency || 'BDT'} (Fully Settled)</span>`;
        } else {
            projDueEl.innerHTML = `<span class="text-rose-600 font-bold">${projectedDue.toFixed(2)} ${window.storeCurrency || 'BDT'}</span>`;
        }
    }

    handleIndexPaymentMethodChange(false);
}

function handleIndexPaymentMethodChange(updateOptions = true) {
    const methodSelect = document.getElementById('paymentMethod');
    const contextCard = document.getElementById('paymentMethodContextCard');
    const amountInput = document.getElementById('paymentAmount');
    const maxEl = document.getElementById('paymentMaxAmount');
    if (!methodSelect || !contextCard) return;

    const method = methodSelect.value || 'cash';
    const amount = parseFloat(amountInput?.value || 0) || 0;
    const currency = window.storeCurrency || 'BDT';

    if (method === 'store_credit') {
        if (currentIndexWalletBalance <= 0) {
            alert('No wallet balance available for this customer!');
            methodSelect.value = 'cash';
            handleIndexPaymentMethodChange();
            return;
        }

        const maxCredit = Math.min(currentIndexDueAmount, currentIndexWalletBalance);
        if (maxEl) maxEl.textContent = maxCredit.toFixed(2);
        if (amountInput) {
            amountInput.max = maxCredit.toFixed(2);
            const currentAmt = parseFloat(amountInput.value || 0);
            if (currentAmt > maxCredit || currentAmt <= 0) {
                amountInput.value = maxCredit.toFixed(2);
            }
        }
    } else {
        if (maxEl) maxEl.textContent = currentIndexDueAmount.toFixed(2);
        if (amountInput) {
            amountInput.max = currentIndexDueAmount.toFixed(2);
            const currVal = parseFloat(amountInput.value || 0);
            if (currVal <= 0 || (currentIndexWalletBalance > 0 && currVal <= currentIndexWalletBalance && currVal < currentIndexDueAmount)) {
                amountInput.value = currentIndexDueAmount.toFixed(2);
            }
        }
    }

    let html = '';

    if (method === 'cash') {
        const drawerCash = parseFloat(window.salesOrderDrawerCash || 0);
        const projectedDrawer = drawerCash + amount;
        html = `
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                        <i class="fas fa-money-bill-wave"></i>
                    </span>
                    <div>
                        <span class="font-bold text-slate-800">Cash Payment (Drawer Inflow)</span>
                        <p class="text-3xs text-slate-500">Active Register Session: <strong class="font-mono text-slate-700">${window.salesOrderOpenSessionNumber || 'N/A'}</strong></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-3xs text-slate-500 block uppercase">Current Cash in Drawer</span>
                    <span class="font-mono font-bold text-emerald-700 text-sm">${drawerCash.toFixed(2)} ${currency}</span>
                </div>
            </div>
            ${amount > 0 ? `<p class="mt-2 text-3xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-md px-2 py-1">Payment of ${amount.toFixed(2)} ${currency} will increase drawer cash to <strong>${projectedDrawer.toFixed(2)} ${currency}</strong>.</p>` : ''}
        `;
    } else if (method.startsWith('bank_')) {
        const bankData = window.salesOrderBanks ? window.salesOrderBanks[method] : null;
        const bankName = bankData?.name || 'Selected Bank';
        const bankAcc = bankData?.account_number || '—';
        const bankBal = parseFloat(bankData?.balance || 0);
        html = `
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs">
                        <i class="fas fa-university"></i>
                    </span>
                    <div>
                        <span class="font-bold text-slate-800">${bankName}</span>
                        <p class="text-3xs text-slate-500">Account: <strong class="font-mono text-slate-700">${bankAcc}</strong></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-3xs text-slate-500 block uppercase">Bank Balance</span>
                    <span class="font-mono font-bold text-purple-700 text-sm">${bankBal.toFixed(2)} ${currency}</span>
                </div>
            </div>
        `;
    } else if (method === 'store_credit') {
        const appliedAmt = parseFloat(amountInput?.value || 0);
        const remainingCredit = Math.max(0, Math.round((currentIndexWalletBalance - appliedAmt + Number.EPSILON) * 100) / 100);
        html = `
            <div class="space-y-1.5">
                <div class="flex items-center justify-between font-medium">
                    <span class="flex items-center gap-1.5 text-slate-800"><i class="fas fa-wallet text-purple-600"></i> Customer Wallet / Store Credit</span>
                    <span class="font-bold font-mono text-purple-700">Available: ${currentIndexWalletBalance.toFixed(2)} ${currency}</span>
                </div>
                <div class="flex items-center justify-between text-3xs text-slate-600 border-t border-slate-200/70 pt-1">
                    <span>Applied to Due: <strong class="font-mono text-slate-800">${appliedAmt.toFixed(2)} ${currency}</strong></span>
                    <span>Remaining Credit: <strong class="font-mono text-slate-800">${remainingCredit.toFixed(2)} ${currency}</strong></span>
                </div>
                <p class="text-3xs text-purple-700 bg-purple-50 border border-purple-200 rounded px-2 py-0.5">
                    <i class="fas fa-info-circle mr-1"></i> Payment is capped to available customer credit. No physical cash required.
                </p>
            </div>
        `;
    }

    contextCard.innerHTML = html;
}

function useIndexWalletBalance() {
    if (currentIndexWalletBalance <= 0) {
        alert('No wallet balance available for this customer!');
        return;
    }
    const walletToUse = Math.min(currentIndexWalletBalance, currentIndexDueAmount);
    document.getElementById('paymentAmount').value = walletToUse.toFixed(2);
    document.getElementById('paymentMethod').value = 'store_credit';
    handleIndexPaymentAmountChange();
    handleIndexPaymentMethodChange();
}

function closePaymentModal() {
    const modal = document.getElementById('paymentModal');
    const form = document.getElementById('paymentForm');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
    if (form) form.reset();
}

function submitPayment(e) {
    e.preventDefault();
    const form = document.getElementById('paymentForm');
    const orderId = document.getElementById('paymentOrderId').value;
    const amount = parseFloat(document.getElementById('paymentAmount').value) || 0;
    const method = document.getElementById('paymentMethod').value;
    const reference = document.getElementById('paymentReference').value;
    const notes = document.getElementById('paymentNotes').value;

    if (!orderId || amount <= 0) {
        alert('Please enter a valid payment amount greater than 0.');
        return;
    }

    if (amount > currentIndexDueAmount) {
        alert('Payment amount cannot exceed due amount (' + currentIndexDueAmount.toFixed(2) + ').');
        return;
    }

    if (method === 'store_credit' && currentIndexWalletBalance < amount) {
        alert('Customer wallet balance is insufficient (' + currentIndexWalletBalance.toFixed(2) + ' available)!');
        return;
    }

    const submitBtn = document.getElementById('paymentSubmitBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<i class="fas fa-spinner fa-spin mr-1"></i> Processing...`;
    }

    fetch(`/sales-orders/${orderId}/make-payment`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            amount: amount,
            payment_method: method,
            reference_number: reference,
            notes: notes
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success !== false && !data.error) {
            closePaymentModal();
            window.location.reload();
        } else {
            alert(data.message || data.error || 'Payment failed. Please check input.');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<i class="fas fa-check mr-1"></i> Record &amp; Apply Payment`;
            }
        }
    })
    .catch(err => {
        alert('An error occurred while processing payment.');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = `<i class="fas fa-check mr-1"></i> Record &amp; Apply Payment`;
        }
    });
}

// Close modals on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePinModal();
        closePaymentModal();
    }
});
</script>
@endsection
