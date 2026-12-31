@extends('layouts.app')

@section('title', 'Due Transactions Hub — Enterprise Receivables & Payables')

@section('content')
@php
    $filterParams = [
        'period' => $period,
        'search' => $search,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
    ];
    if ($period !== 'custom') {
        unset($filterParams['date_from'], $filterParams['date_to']);
    }

    $salesDueCount = ($salesDue instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) ? $salesDue->total() : $salesDue->count();
    $customerDirectDueCount = ($customerDirectDue instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) ? $customerDirectDue->total() : $customerDirectDue->count();
    $purchasesDueCount = ($purchasesDue instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) ? $purchasesDue->total() : $purchasesDue->count();
    $salesCollectionsCount = ($salesCollections instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) ? $salesCollections->total() : $salesCollections->count();
    $directDueCollectionsCount = ($directDueCollections instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) ? $directDueCollections->total() : $directDueCollections->count();
    $purchasePaymentsCount = ($purchasePayments instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) ? $purchasePayments->total() : $purchasePayments->count();

    $showSalesSection = ($type === 'all' || $type === 'sales');
    $showCustomerDirectSection = ($type === 'all' || $type === 'sales' || $type === 'customer_direct');
    $showPurchaseSection = ($type === 'all' || $type === 'purchase');
@endphp

<div class="py-6 space-y-6">
    <!-- Session Alerts -->
    @if(session('success'))
        <div id="alert-success" class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl shadow-2xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <i class="fas fa-check-circle text-emerald-600 text-lg shrink-0"></i>
                <p class="text-xs sm:text-sm font-medium">{{ session('success') }}</p>
            </div>
            <button type="button" onclick="document.getElementById('alert-success').remove()" class="text-emerald-600 hover:text-emerald-800 p-1 rounded-lg hover:bg-emerald-100 transition-colors">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif
    @if(session('error'))
        <div id="alert-error" class="bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-xl shadow-2xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-rose-600 text-lg shrink-0"></i>
                <p class="text-xs sm:text-sm font-medium">{{ session('error') }}</p>
            </div>
            <button type="button" onclick="document.getElementById('alert-error').remove()" class="text-rose-600 hover:text-rose-800 p-1 rounded-lg hover:bg-rose-100 transition-colors">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    <!-- Header Section (Flat Enterprise ERP Theme) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center shrink-0 shadow-2xs">
                <i class="fas fa-file-invoice-dollar text-xl"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Due Transactions Hub</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                        Receivables & Payables
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Centralized tracking of customer invoices, opening dues, supplier payables, and notice dispatches.</p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            @hasPermission('customers.edit')
            <button type="button" onclick="openBulkDueNoticeModal()" 
                    class="inline-flex items-center justify-center rounded-xl bg-purple-600 hover:bg-purple-700 text-white px-3.5 py-2 text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer">
                <i class="fas fa-bullhorn mr-1.5"></i>
                Bulk Due Notice (1-Click)
                <span class="ml-2 px-1.5 py-0.5 text-2xs bg-purple-800/80 rounded-full font-bold">
                    {{ $summary['unique_due_customers_count'] ?? $summary['total_receivables_count'] }}
                </span>
            </button>
            @endhasPermission

            <a href="{{ route('customers.index') }}" 
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:text-slate-900 transition-colors">
                <i class="fas fa-hand-holding-dollar mr-1.5 text-emerald-600"></i> Customer Dues
            </a>
            <a href="{{ route('suppliers.index') }}" 
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:text-slate-900 transition-colors">
                <i class="fas fa-truck-ramp-box mr-1.5 text-blue-600"></i> Supplier Dues
            </a>
            <a href="{{ route('due-transactions.index') }}" 
               class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-slate-900 hover:bg-slate-800 text-white px-3.5 py-2 text-xs sm:text-sm font-bold shadow-xs transition-colors">
                <i class="fas fa-sync-alt mr-1.5"></i> Refresh
            </a>
        </div>
    </div>

    <!-- Financial KPI Summary Cards (Flat Enterprise Theme) -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- 1. Customer Receivables (Total Due) -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1 flex items-center">
                        <i class="fas fa-arrow-down-left mr-1.5 text-amber-600"></i> Customer Receivables
                    </p>
                    <p class="text-2xl font-bold text-slate-900 font-mono">
                        ৳ {{ number_format($summary['total_customer_receivables'] ?? ($summary['total_sales_due'] + ($summary['total_customer_direct_due'] ?? 0)), 2) }}
                    </p>
                </div>
                <div class="w-11 h-11 bg-amber-50 text-amber-700 rounded-xl border border-amber-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-users-viewfinder text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between flex-wrap gap-1 text-2xs text-slate-500">
                <span class="inline-flex items-center text-amber-700 font-semibold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
                    Orders: ৳ {{ number_format($summary['total_sales_due'], 2) }}
                </span>
                <span class="inline-flex items-center text-orange-700 font-semibold bg-orange-50 px-2 py-0.5 rounded-md border border-orange-200">
                    Direct: ৳ {{ number_format($summary['total_customer_direct_due'] ?? 0, 2) }}
                </span>
            </div>
        </div>

        <!-- 2. Supplier Payables (Total Purchase Due) -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1 flex items-center">
                        <i class="fas fa-arrow-up-right mr-1.5 text-blue-600"></i> Supplier Payables
                    </p>
                    <p class="text-2xl font-bold text-slate-900 font-mono">
                        ৳ {{ number_format($summary['total_purchase_due'], 2) }}
                    </p>
                </div>
                <div class="w-11 h-11 bg-blue-50 text-blue-700 rounded-xl border border-blue-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-building-circle-arrow-right text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span class="inline-flex items-center text-blue-700 font-semibold">
                    <i class="fas fa-file-invoice mr-1"></i>{{ $summary['purchase_due_count'] }} POs pending payment
                </span>
                <span class="text-slate-400">Accounts Payable</span>
            </div>
        </div>

        <!-- 3. Net Due Position -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1 flex items-center">
                        <i class="fas fa-scale-balanced mr-1.5 text-emerald-600"></i> Net Due Position
                    </p>
                    <p class="text-2xl font-bold font-mono {{ $summary['net_due_position'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                        ৳ {{ number_format($summary['net_due_position'], 2) }}
                    </p>
                </div>
                <div class="w-11 h-11 {{ $summary['net_due_position'] >= 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }} rounded-xl border flex items-center justify-center shrink-0">
                    <i class="fas fa-vault text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs">
                <span class="font-semibold {{ $summary['net_due_position'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                    <i class="fas {{ $summary['net_due_position'] >= 0 ? 'fa-circle-check' : 'fa-circle-exclamation' }} mr-1"></i>
                    {{ $summary['net_due_position'] >= 0 ? 'Surplus Receivables' : 'Deficit / Higher Payables' }}
                </span>
                <span class="text-slate-400 font-mono">AR - AP</span>
            </div>
        </div>

        <!-- 4. Period Activity (Collections & Payments) -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1 flex items-center">
                        <i class="fas fa-calendar-check mr-1.5 text-purple-600"></i> {{ $periodLabel }} Activity
                    </p>
                    <div class="flex items-baseline space-x-2">
                        <span class="text-xs text-slate-500">Inflow:</span>
                        <span class="text-sm font-bold text-emerald-700 font-mono">+৳ {{ number_format($summary['sales_due_collection'], 2) }}</span>
                    </div>
                    <div class="flex items-baseline space-x-2 mt-0.5">
                        <span class="text-xs text-slate-500">Outflow:</span>
                        <span class="text-sm font-bold text-rose-700 font-mono">-৳ {{ number_format($summary['purchase_due_payment'], 2) }}</span>
                    </div>
                </div>
                <div class="w-11 h-11 bg-purple-50 text-purple-700 rounded-xl border border-purple-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-clock-rotate-left text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>{{ $summary['sales_collection_count'] }} collections</span>
                <span>•</span>
                <span>{{ $summary['purchase_payment_count'] }} payments</span>
            </div>
        </div>
    </div>

    <!-- Filter Card & Tab Navigation -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs">
        <!-- Tab Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100 mb-5">
            <div class="inline-flex p-1 bg-slate-100 rounded-xl flex-wrap">
                <a href="{{ route('due-transactions.index', array_merge($filterParams, ['type' => 'all'])) }}"
                   class="px-3.5 py-1.5 text-xs sm:text-sm font-bold rounded-lg transition {{ ($type === 'all') ? 'bg-white text-slate-900 shadow-2xs border border-slate-200/80' : 'text-slate-600 hover:text-slate-900' }}">
                    <i class="fas fa-layer-group mr-1.5 text-amber-600"></i> All Dues
                    <span class="ml-1.5 px-2 py-0.5 text-2xs rounded-full {{ ($type === 'all') ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $summary['sales_due_count'] + ($summary['customer_direct_due_count'] ?? 0) + $summary['purchase_due_count'] }}
                    </span>
                </a>
                <a href="{{ route('due-transactions.index', array_merge($filterParams, ['type' => 'sales'])) }}"
                   class="px-3.5 py-1.5 text-xs sm:text-sm font-bold rounded-lg transition {{ ($type === 'sales') ? 'bg-white text-amber-800 shadow-2xs border border-slate-200/80' : 'text-slate-600 hover:text-slate-900' }}">
                    <i class="fas fa-shopping-cart mr-1.5 text-amber-600"></i> Customer Orders Due
                    <span class="ml-1.5 px-2 py-0.5 text-2xs rounded-full {{ ($type === 'sales') ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $summary['sales_due_count'] }}
                    </span>
                </a>
                <a href="{{ route('due-transactions.index', array_merge($filterParams, ['type' => 'customer_direct'])) }}"
                   class="px-3.5 py-1.5 text-xs sm:text-sm font-bold rounded-lg transition {{ ($type === 'customer_direct') ? 'bg-white text-orange-800 shadow-2xs border border-slate-200/80' : 'text-slate-600 hover:text-slate-900' }}">
                    <i class="fas fa-hand-holding-dollar mr-1.5 text-orange-600"></i> Customer Opening / Direct Due
                    <span class="ml-1.5 px-2 py-0.5 text-2xs rounded-full {{ ($type === 'customer_direct') ? 'bg-orange-100 text-orange-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $summary['customer_direct_due_count'] ?? 0 }}
                    </span>
                </a>
                <a href="{{ route('due-transactions.index', array_merge($filterParams, ['type' => 'purchase'])) }}"
                   class="px-3.5 py-1.5 text-xs sm:text-sm font-bold rounded-lg transition {{ ($type === 'purchase') ? 'bg-white text-blue-800 shadow-2xs border border-slate-200/80' : 'text-slate-600 hover:text-slate-900' }}">
                    <i class="fas fa-truck-loading mr-1.5 text-blue-600"></i> Supplier Purchase Due
                    <span class="ml-1.5 px-2 py-0.5 text-2xs rounded-full {{ ($type === 'purchase') ? 'bg-blue-100 text-blue-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $summary['purchase_due_count'] }}
                    </span>
                </a>
            </div>

            <div class="text-xs text-slate-500 font-medium">
                Showing data for: <strong class="text-slate-800 font-semibold">{{ $periodLabel }}</strong>
            </div>
        </div>

        <!-- Filter Form Controls -->
        <form method="GET" action="{{ route('due-transactions.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5 items-end">
            <input type="hidden" name="type" value="{{ $type }}">

            <!-- Search Field -->
            <div class="lg:col-span-2">
                <label for="search" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                    Search Customer / Supplier / Invoice / Phone
                </label>
                <div class="relative rounded-xl">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <i class="fas fa-search text-slate-400 text-xs"></i>
                    </div>
                    <input type="text" name="search" id="search" value="{{ $search }}"
                           class="block w-full rounded-xl border border-slate-200 bg-white py-2 pl-9 pr-3 text-xs text-slate-900 placeholder-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900"
                           placeholder="Type customer name, invoice #, phone, company...">
                </div>
            </div>

            <!-- Period Preset Selector -->
            <div>
                <label for="period" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                    Time Period
                </label>
                <select name="period" id="period" onchange="toggleCustomDates(this.value)"
                        class="block w-full rounded-xl border border-slate-200 bg-white py-2 px-3 text-xs font-medium text-slate-900 focus:border-slate-900 focus:ring-1 focus:ring-slate-900">
                    <option value="all" {{ ($period === 'all') ? 'selected' : '' }}>All Time</option>
                    <option value="today" {{ ($period === 'today') ? 'selected' : '' }}>Today</option>
                    <option value="this_week" {{ ($period === 'this_week') ? 'selected' : '' }}>This Week</option>
                    <option value="this_month" {{ ($period === 'this_month') ? 'selected' : '' }}>This Month</option>
                    <option value="custom" {{ ($period === 'custom') ? 'selected' : '' }}>Custom Date Range</option>
                </select>
            </div>

            <!-- Custom Date Range -->
            <div id="custom-date-container" class="lg:col-span-2 grid grid-cols-2 gap-2 {{ ($period === 'custom') ? '' : 'hidden' }}">
                <div>
                    <label for="date_from" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">Date From</label>
                    <input type="date" name="date_from" id="date_from" value="{{ $dateFrom }}"
                           class="block w-full rounded-xl border border-slate-200 bg-white py-2 px-2.5 text-xs text-slate-900 focus:border-slate-900 focus:ring-1 focus:ring-slate-900">
                </div>
                <div>
                    <label for="date_to" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">Date To</label>
                    <input type="date" name="date_to" id="date_to" value="{{ $dateTo }}"
                           class="block w-full rounded-xl border border-slate-200 bg-white py-2 px-2.5 text-xs text-slate-900 focus:border-slate-900 focus:ring-1 focus:ring-slate-900">
                </div>
            </div>

            <!-- Filter Buttons -->
            <div class="flex items-center gap-2">
                <button type="submit" class="w-full inline-flex items-center justify-center rounded-xl bg-slate-900 hover:bg-slate-800 text-white py-2 px-4 text-xs font-bold shadow-2xs transition-colors">
                    <i class="fas fa-filter mr-1.5"></i> Apply
                </button>
                <a href="{{ route('due-transactions.index', ['type' => $type]) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 py-2 px-3 text-xs font-semibold shadow-2xs transition-colors" title="Reset Filters">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- 1. CUSTOMER ORDERS DUE TABLE (OUTSTANDING INVOICED RECEIVABLES) -->
    @if($showSalesSection)
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 flex items-center">
                        Customer Orders Due (Outstanding Invoiced Receivables)
                        <span class="ml-2.5 px-2.5 py-0.5 text-2xs font-bold bg-amber-50 text-amber-800 rounded-full border border-amber-200">
                            {{ $salesDueCount }} Invoices
                        </span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Completed and partially paid customer orders with pending due amount</p>
                </div>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-500 mr-1.5">Total Invoiced Due:</span>
                <span class="text-base font-bold text-amber-800 font-mono">৳ {{ number_format($totalSalesDue, 2) }}</span>
            </div>
        </div>

        @if($salesDue->isEmpty())
            <div class="px-6 py-12 text-center text-slate-500">
                <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-circle-check text-xl"></i>
                </div>
                <p class="text-sm font-bold text-slate-700">No Outstanding Customer Sales Dues</p>
                <p class="text-xs text-slate-400 mt-1">All sales orders are fully paid or no dues match the selected filter criteria.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Invoice / Order #</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Customer</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Order Date</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Invoice Total</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Paid</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Outstanding Due</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-center">Settlement Status</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100">
                        @foreach($salesDue as $order)
                        @php
                            $paidPercent = $order->total_amount > 0 ? min(100, round(($order->paid_amount / $order->total_amount) * 100)) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/75 transition-colors border-l-4 border-amber-500">
                            <!-- Order Number -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <a href="{{ route('sales-orders.show', $order->id) }}" class="font-mono font-bold text-xs sm:text-sm text-amber-800 hover:underline flex items-center">
                                    <i class="fas fa-file-invoice text-slate-400 mr-1.5 text-xs"></i>
                                    {{ $order->order_number ?: 'ORD-' . $order->id }}
                                </a>
                                <span class="text-2xs text-slate-400 font-medium block">Warehouse: {{ $order->warehouse->name ?? 'Default' }}</span>
                            </td>

                            <!-- Customer -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center space-x-2.5">
                                    <div class="w-7 h-7 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-xs">
                                        <i class="fas fa-user text-2xs"></i>
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-900">
                                            @if($order->customer)
                                                <a href="{{ route('customers.show', $order->customer->id) }}" class="hover:underline hover:text-amber-800">
                                                    {{ $order->customer->name }}
                                                </a>
                                            @else
                                                Walk-in Customer
                                            @endif
                                        </div>
                                        @if($order->customer?->phone)
                                            <div class="text-2xs text-slate-500 font-mono">
                                                <i class="fas fa-phone text-3xs mr-1 text-slate-400"></i>{{ $order->customer->phone }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Order Date -->
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-700 font-medium">
                                {{ \Carbon\Carbon::parse($order->order_date)->format('M d, Y') }}
                                <span class="text-2xs text-slate-400 block">{{ \Carbon\Carbon::parse($order->order_date)->diffForHumans() }}</span>
                            </td>

                            <!-- Total Amount -->
                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs font-bold text-slate-900 font-mono">
                                ৳ {{ number_format((float) $order->total_amount, 2) }}
                            </td>

                            <!-- Paid Amount -->
                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs font-semibold text-emerald-700 font-mono">
                                ৳ {{ number_format((float) $order->paid_amount, 2) }}
                            </td>

                            <!-- Due Amount -->
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <div class="text-sm font-bold text-rose-700 font-mono">
                                    ৳ {{ number_format((float) $order->due_amount, 2) }}
                                </div>
                            </td>

                            <!-- Settlement Status -->
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                <div class="w-24 mx-auto">
                                    <div class="flex justify-between text-2xs font-bold text-slate-500 mb-1">
                                        <span>Paid</span>
                                        <span>{{ $paidPercent }}%</span>
                                    </div>
                                    <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                        <div class="bg-emerald-600 h-1.5 rounded-full" style="width: {{ $paidPercent }}%"></div>
                                    </div>
                                </div>
                            </td>

                            <!-- Action -->
                            <td class="px-5 py-4 whitespace-nowrap text-right space-x-1">
                                @if($order->customer)
                                    @hasPermission('customers.edit')
                                    <button type="button" 
                                            onclick="openIndividualDueNoticeModal({
                                                id: {{ $order->customer->id }},
                                                name: '{{ addslashes($order->customer->name) }}',
                                                phone: '{{ addslashes($order->customer->phone ?? '') }}',
                                                email: '{{ addslashes($order->customer->email ?? '') }}',
                                                orderNumber: '{{ addslashes($order->order_number ?? '') }}',
                                                orderDue: {{ (float) $order->due_amount }},
                                                totalDue: {{ (float) ($order->customer->due_balance ?? 0) + (float) $order->due_amount }}
                                            })"
                                            class="inline-flex items-center px-2.5 py-1.5 bg-purple-50 hover:bg-purple-100 text-purple-700 rounded-lg text-xs font-bold border border-purple-200 transition-colors" 
                                            title="Send SMS / Email Due Notice">
                                        <i class="fas fa-bell mr-1"></i> Notice
                                    </button>
                                    @endhasPermission
                                    <a href="{{ route('customers.show', ['customer' => $order->customer->id, 'tab' => 'due_orders']) }}" 
                                       class="inline-flex items-center px-2.5 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-xs font-bold border border-emerald-200 transition-colors">
                                        <i class="fas fa-hand-holding-dollar mr-1"></i> Collect
                                    </a>
                                @endif
                                <a href="{{ route('sales-orders.show', $order->id) }}" 
                                   class="inline-flex items-center px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold border border-slate-200 transition-colors">
                                    <i class="fas fa-eye mr-1"></i> View
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($salesDue instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $salesDue->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between">
                    <div class="text-xs text-slate-500">
                        Page {{ $salesDue->currentPage() }} of {{ $salesDue->lastPage() }}
                    </div>
                    <div>
                        {{ $salesDue->appends(request()->query())->links() }}
                    </div>
                </div>
            @endif
        @endif
    </div>
    @endif

    <!-- 2. CUSTOMER OPENING & DIRECT DUE (MANUAL RECEIVABLES) -->
    @if($showCustomerDirectSection)
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-hand-holding-dollar"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 flex items-center">
                        Customer Opening & Direct Due (Manual Receivables)
                        <span class="ml-2.5 px-2.5 py-0.5 text-2xs font-bold bg-orange-50 text-orange-800 rounded-full border border-orange-200">
                            {{ $customerDirectDueCount }} Customers
                        </span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Initial opening balances and direct manual customer dues pending collection</p>
                </div>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-500 mr-1.5">Total Direct Due:</span>
                <span class="text-base font-bold text-orange-800 font-mono">৳ {{ number_format($totalCustomerDirectDue ?? 0, 2) }}</span>
            </div>
        </div>

        @if($customerDirectDue->isEmpty())
            <div class="px-6 py-12 text-center text-slate-500">
                <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-circle-check text-xl"></i>
                </div>
                <p class="text-sm font-bold text-slate-700">No Outstanding Opening / Direct Dues</p>
                <p class="text-xs text-slate-400 mt-1">No customers have active manual opening due balances matching current filter.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Customer</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Phone &amp; Details</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Assigned Staff</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Opening / Direct Due</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Orders Invoiced Due</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Total Combined Receivable</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100">
                        @foreach($customerDirectDue as $cust)
                        @php
                            $ordersDueSum = (float) $cust->salesOrders->sum('due_amount');
                            $totalCustReceivable = round(((float)$cust->due_balance) + $ordersDueSum, 2);
                        @endphp
                        <tr class="hover:bg-slate-50/75 transition-colors border-l-4 border-orange-500">
                            <!-- Customer -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center space-x-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-orange-50 text-orange-800 border border-orange-200 flex items-center justify-center font-bold text-xs">
                                        <i class="fas fa-user text-xs"></i>
                                    </div>
                                    <div>
                                        <a href="{{ route('customers.show', $cust->id) }}" class="text-xs font-bold text-slate-900 hover:text-orange-700 hover:underline flex items-center">
                                            {{ $cust->name }}
                                        </a>
                                        @if($cust->business_name)
                                            <span class="text-2xs text-slate-500 font-medium block">
                                                <i class="fas fa-briefcase text-3xs mr-1 text-slate-400"></i>{{ $cust->business_name }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Phone & Details -->
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-700">
                                @if($cust->phone)
                                    <div class="font-mono text-slate-900 font-medium">
                                        <i class="fas fa-phone text-3xs mr-1 text-slate-400"></i>{{ $cust->phone }}
                                    </div>
                                @endif
                                @if($cust->city || $cust->address)
                                    <div class="text-2xs text-slate-500 truncate max-w-[180px]">
                                        <i class="fas fa-location-dot text-3xs mr-1 text-slate-400"></i>{{ $cust->city ?: $cust->address }}
                                    </div>
                                @endif
                            </td>

                            <!-- Assigned Staff -->
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-600">
                                @if($cust->assignedEmployee)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-2xs font-medium bg-slate-100 text-slate-800 border border-slate-200">
                                        <i class="fas fa-id-badge mr-1 text-slate-500"></i>{{ $cust->assignedEmployee->first_name }} {{ $cust->assignedEmployee->last_name }}
                                    </span>
                                @elseif($cust->assignedUser)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-2xs font-medium bg-slate-100 text-slate-800 border border-slate-200">
                                        <i class="fas fa-user-tie mr-1 text-slate-500"></i>{{ $cust->assignedUser->name }}
                                    </span>
                                @else
                                    <span class="text-slate-400 text-xs">—</span>
                                @endif
                            </td>

                            <!-- Opening / Direct Due -->
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <div class="text-sm font-bold text-orange-800 font-mono">
                                    ৳ {{ number_format((float) $cust->due_balance, 2) }}
                                </div>
                                <span class="text-2xs text-orange-700 font-medium block">Opening / Manual</span>
                            </td>

                            <!-- Orders Invoiced Due -->
                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs font-semibold text-slate-700">
                                @if($ordersDueSum > 0)
                                    <div class="font-bold text-rose-700 font-mono">৳ {{ number_format($ordersDueSum, 2) }}</div>
                                    <span class="text-2xs text-slate-400 block">{{ $cust->salesOrders->count() }} invoice(s)</span>
                                @else
                                    <span class="text-slate-400 font-mono">৳ 0.00</span>
                                @endif
                            </td>

                            <!-- Total Combined Receivable -->
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <div class="text-sm font-bold text-rose-700 font-mono">
                                    ৳ {{ number_format($totalCustReceivable, 2) }}
                                </div>
                            </td>

                            <!-- Action -->
                            <td class="px-5 py-4 whitespace-nowrap text-right space-x-1">
                                @hasPermission('customers.edit')
                                <button type="button" 
                                        onclick="openIndividualDueNoticeModal({
                                            id: {{ $cust->id }},
                                            name: '{{ addslashes($cust->name) }}',
                                            phone: '{{ addslashes($cust->phone ?? '') }}',
                                            email: '{{ addslashes($cust->email ?? '') }}',
                                            orderNumber: 'Direct / Opening Due',
                                            orderDue: 0,
                                            directDue: {{ (float) $cust->due_balance }},
                                            totalDue: {{ $totalCustReceivable }}
                                        })"
                                        class="inline-flex items-center px-2.5 py-1.5 bg-purple-50 hover:bg-purple-100 text-purple-700 rounded-lg text-xs font-bold border border-purple-200 transition-colors" 
                                        title="Send SMS / Email Due Notice">
                                    <i class="fas fa-bell mr-1"></i> Notice
                                </button>
                                @endhasPermission
                                <a href="{{ route('customers.show', ['customer' => $cust->id, 'tab' => 'due_orders', 'target' => 'opening_due']) }}" 
                                   class="inline-flex items-center px-2.5 py-1.5 bg-orange-50 hover:bg-orange-100 text-orange-800 rounded-lg text-xs font-bold border border-orange-200 transition-colors">
                                    <i class="fas fa-hand-holding-dollar mr-1"></i> Collect Due
                                </a>
                                <a href="{{ route('customers.ledger', $cust->id) }}" 
                                   class="inline-flex items-center px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold border border-slate-200 transition-colors" title="View Customer Ledger">
                                    <i class="fas fa-book mr-1"></i> Ledger
                                </a>
                                <a href="{{ route('customers.show', $cust->id) }}" 
                                   class="inline-flex items-center px-2 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-bold border border-slate-200 transition-colors" title="View Profile">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($customerDirectDue instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $customerDirectDue->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between">
                    <div class="text-xs text-slate-500">
                        Page {{ $customerDirectDue->currentPage() }} of {{ $customerDirectDue->lastPage() }}
                    </div>
                    <div>
                        {{ $customerDirectDue->appends(request()->query())->links() }}
                    </div>
                </div>
            @endif
        @endif
    </div>
    @endif

    <!-- 3. SUPPLIER PURCHASE DUE (OUTSTANDING SUPPLIER PAYABLES) -->
    @if($showPurchaseSection)
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-truck-loading"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 flex items-center">
                        Supplier Purchase Due (Outstanding Payables)
                        <span class="ml-2.5 px-2.5 py-0.5 text-2xs font-bold bg-blue-50 text-blue-800 rounded-full border border-blue-200">
                            {{ $purchasesDueCount }} Due POs
                        </span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Purchases and restock orders with balance payable to suppliers</p>
                </div>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-500 mr-1.5">Total Payable:</span>
                <span class="text-base font-bold text-blue-800 font-mono">৳ {{ number_format($totalPurchaseDue, 2) }}</span>
            </div>
        </div>

        @if($purchasesDue->isEmpty())
            <div class="px-6 py-12 text-center text-slate-500">
                <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-circle-check text-xl"></i>
                </div>
                <p class="text-sm font-bold text-slate-700">No Outstanding Supplier Payables</p>
                <p class="text-xs text-slate-400 mt-1">All purchase orders are fully settled or no payables match current filter.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">PO Reference</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Supplier</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">PO Date</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">PO Total</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Paid</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Outstanding Due</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-center">Settlement Status</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100">
                        @foreach($purchasesDue as $po)
                        @php
                            $paidPercent = $po->total_amount > 0 ? min(100, round(($po->paid_amount / $po->total_amount) * 100)) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/75 transition-colors border-l-4 border-blue-500">
                            <!-- PO Reference -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <a href="{{ route('purchase-orders.show', $po->id) }}" class="font-mono font-bold text-xs sm:text-sm text-blue-800 hover:underline flex items-center">
                                    <i class="fas fa-truck text-slate-400 mr-1.5 text-xs"></i>
                                    {{ $po->po_number ?: 'PO-' . $po->id }}
                                </a>
                                <span class="text-2xs text-slate-400 font-medium block">Warehouse: {{ $po->warehouse->name ?? 'Default' }}</span>
                            </td>

                            <!-- Supplier -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center space-x-2.5">
                                    <div class="w-7 h-7 rounded-full bg-blue-50 text-blue-800 border border-blue-200 flex items-center justify-center font-bold text-xs">
                                        <i class="fas fa-building text-3xs"></i>
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-900">
                                            @if($po->supplier)
                                                <a href="{{ route('suppliers.show', $po->supplier->id) }}" class="hover:underline hover:text-blue-800">
                                                    {{ $po->supplier->name ?? $po->supplier->company_name }}
                                                </a>
                                            @else
                                                Direct Supplier
                                            @endif
                                        </div>
                                        @if($po->supplier?->phone)
                                            <div class="text-2xs text-slate-500 font-mono">
                                                <i class="fas fa-phone text-3xs mr-1 text-slate-400"></i>{{ $po->supplier->phone }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- PO Date -->
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-700 font-medium">
                                {{ \Carbon\Carbon::parse($po->order_date)->format('M d, Y') }}
                                <span class="text-2xs text-slate-400 block">{{ \Carbon\Carbon::parse($po->order_date)->diffForHumans() }}</span>
                            </td>

                            <!-- Total -->
                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs font-bold text-slate-900 font-mono">
                                ৳ {{ number_format((float) $po->total_amount, 2) }}
                            </td>

                            <!-- Paid -->
                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs font-semibold text-emerald-700 font-mono">
                                ৳ {{ number_format((float) $po->paid_amount, 2) }}
                            </td>

                            <!-- Due -->
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <div class="text-sm font-bold text-rose-700 font-mono">
                                    ৳ {{ number_format((float) $po->due_amount, 2) }}
                                </div>
                            </td>

                            <!-- Settlement -->
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                <div class="w-24 mx-auto">
                                    <div class="flex justify-between text-2xs font-bold text-slate-500 mb-1">
                                        <span>Settled</span>
                                        <span>{{ $paidPercent }}%</span>
                                    </div>
                                    <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                        <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $paidPercent }}%"></div>
                                    </div>
                                </div>
                            </td>

                            <!-- Action -->
                            <td class="px-5 py-4 whitespace-nowrap text-right space-x-1">
                                @if($po->supplier)
                                    <a href="{{ route('suppliers.show', ['supplier' => $po->supplier->id, 'tab' => 'due_orders']) }}" 
                                       class="inline-flex items-center px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-xs font-bold border border-blue-200 transition-colors">
                                        <i class="fas fa-money-check-dollar mr-1"></i> Pay
                                    </a>
                                @endif
                                <a href="{{ route('purchase-orders.show', $po->id) }}" 
                                   class="inline-flex items-center px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold border border-slate-200 transition-colors">
                                    <i class="fas fa-eye mr-1"></i> View
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($purchasesDue instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $purchasesDue->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between">
                    <div class="text-xs text-slate-500">
                        Page {{ $purchasesDue->currentPage() }} of {{ $purchasesDue->lastPage() }}
                    </div>
                    <div>
                        {{ $purchasesDue->appends(request()->query())->links() }}
                    </div>
                </div>
            @endif
        @endif
    </div>
    @endif

    <!-- 4. PERIOD COLLECTION & PAYMENT ACTIVITY LOGS -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Sales Due Collections in Period -->
        @if($showSalesSection || $showCustomerDirectSection)
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900 flex items-center">
                    <i class="fas fa-hand-holding-usd text-emerald-600 mr-2"></i> {{ $periodLabel }} Customer Collections
                </h3>
                <span class="text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full font-mono">
                    ৳ {{ number_format($summary['sales_due_collection'], 2) }}
                </span>
            </div>

            @if($salesCollections->isEmpty() && $directDueCollections->isEmpty())
                <div class="px-6 py-8 text-center text-slate-400 text-xs">
                    No customer dues collected in this period.
                </div>
            @else
                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                    {{-- Order Collections --}}
                    @foreach($salesCollections as $col)
                    <div class="px-5 py-3 hover:bg-slate-50/75 transition-colors flex items-center justify-between text-xs">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-bold text-slate-900">{{ $col->payment_number }}</span>
                                <span class="px-1.5 py-0.2 text-3xs font-bold bg-amber-50 text-amber-800 border border-amber-200 rounded">Order</span>
                            </div>
                            <span class="text-slate-500 block text-2xs mt-0.5">{{ $col->salesOrder->customer->name ?? 'Customer' }} &bull; {{ $col->salesOrder->order_number ?? '' }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-bold text-emerald-700 font-mono">+ ৳ {{ number_format((float) $col->amount, 2) }}</span>
                            <span class="text-3xs text-slate-400 block">{{ $col->paid_at ? \Carbon\Carbon::parse($col->paid_at)->format('M d, h:i A') : '' }}</span>
                        </div>
                    </div>
                    @endforeach

                    {{-- Customer Direct Due Collections --}}
                    @foreach($directDueCollections as $dcol)
                    <div class="px-5 py-3 hover:bg-slate-50/75 transition-colors flex items-center justify-between text-xs">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-bold text-slate-900">MR-DUE-{{ $dcol->id }}</span>
                                <span class="px-1.5 py-0.2 text-3xs font-bold bg-orange-50 text-orange-800 border border-orange-200 rounded">Direct Due</span>
                            </div>
                            <span class="text-slate-500 block text-2xs mt-0.5">{{ $dcol->customer->name ?? 'Customer' }} &bull; {{ $dcol->note ?: 'Opening Due Payment' }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-bold text-emerald-700 font-mono">+ ৳ {{ number_format((float) $dcol->amount, 2) }}</span>
                            <span class="text-3xs text-slate-400 block">{{ $dcol->created_at ? \Carbon\Carbon::parse($dcol->created_at)->format('M d, h:i A') : '' }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @if($salesCollections instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $salesCollections->hasPages())
                    <div class="px-4 py-2 border-t border-slate-100 text-xs">
                        {{ $salesCollections->appends(request()->query())->links() }}
                    </div>
                @endif
            @endif
        </div>
        @endif

        <!-- Purchase Due Payments in Period -->
        @if($showPurchaseSection)
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900 flex items-center">
                    <i class="fas fa-money-check-alt text-blue-600 mr-2"></i> {{ $periodLabel }} Supplier Payments
                </h3>
                <span class="text-xs font-bold text-blue-800 bg-blue-50 border border-blue-200 px-2.5 py-0.5 rounded-full font-mono">
                    ৳ {{ number_format($summary['purchase_due_payment'], 2) }}
                </span>
            </div>

            @if($purchasePayments->isEmpty())
                <div class="px-6 py-8 text-center text-slate-400 text-xs">
                    No supplier payments recorded in this period.
                </div>
            @else
                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                    @foreach($purchasePayments as $pop)
                    <div class="px-5 py-3 hover:bg-slate-50/75 transition-colors flex items-center justify-between text-xs">
                        <div>
                            <span class="font-mono font-bold text-slate-900">{{ $pop->payment_number }}</span>
                            <span class="text-slate-500 block text-2xs mt-0.5">{{ $pop->purchaseOrder->supplier->name ?? 'Supplier' }} &bull; {{ $pop->purchaseOrder->po_number ?? '' }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-bold text-rose-700 font-mono">- ৳ {{ number_format((float) $pop->amount, 2) }}</span>
                            <span class="text-3xs text-slate-400 block">{{ $pop->paid_at ? \Carbon\Carbon::parse($pop->paid_at)->format('M d, h:i A') : '' }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @if($purchasePayments instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $purchasePayments->hasPages())
                    <div class="px-4 py-2 border-t border-slate-100 text-xs">
                        {{ $purchasePayments->appends(request()->query())->links() }}
                    </div>
                @endif
            @endif
        </div>
        @endif
    </div>
</div>

<!-- INDIVIDUAL DUE NOTICE MODAL (Flat Enterprise Theme) -->
<div id="individualDueNoticeModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-2xs overflow-y-auto h-full w-full z-50 hidden items-center justify-center p-4">
    <div class="relative w-full max-w-lg shadow-2xl rounded-2xl bg-white border border-slate-200 overflow-hidden my-8">
        <!-- Header -->
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-300 border border-purple-400/30 flex items-center justify-center">
                    <i class="fas fa-paper-plane text-base"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Send Due Payment Notice</h3>
                    <p class="text-xs text-slate-300" id="ind_modal_subtitle">Dispatch reminder to customer</p>
                </div>
            </div>
            <button type="button" onclick="closeIndividualDueNoticeModal()" class="text-slate-400 hover:text-white transition-colors p-1">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form id="individualDueNoticeForm" method="POST" action="" class="p-6 space-y-4" onsubmit="return handleNoticeFormSubmit(this)">
            @csrf
            <!-- Customer & Due Summary Card -->
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 flex flex-col gap-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-600">Customer:</span>
                    <span class="text-xs font-bold text-slate-900" id="ind_customer_name">—</span>
                </div>
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <span>Contact Details:</span>
                    <span class="font-mono text-slate-700" id="ind_customer_contacts">—</span>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-200">
                    <span class="text-xs font-bold text-slate-900">Total Outstanding Due:</span>
                    <span class="text-base font-bold text-rose-700 font-mono" id="ind_total_due">৳ 0.00</span>
                </div>
            </div>

            <!-- Channels Selector -->
            <div>
                <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-2">Select Channels</label>
                <div class="grid grid-cols-3 gap-2.5">
                    <!-- SMS -->
                    <label class="relative flex flex-col p-3 rounded-xl border {{ ($notificationConfig['sms_enabled'] ?? false) ? 'bg-white border-slate-200 hover:border-slate-400' : 'bg-slate-50 border-slate-200 opacity-75' }} cursor-pointer transition-colors shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-bold text-slate-800 flex items-center">
                                <i class="fas fa-sms text-emerald-600 mr-1.5"></i> SMS
                            </span>
                            <input type="checkbox" name="channels[]" value="sms" {{ ($notificationConfig['sms_enabled'] ?? false) ? 'checked' : '' }} class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                        </div>
                        <span class="text-3xs {{ ($notificationConfig['sms_enabled'] ?? false) ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">
                            {{ ($notificationConfig['sms_enabled'] ?? false) ? '● Active' : '○ Off in settings' }}
                        </span>
                    </label>

                    <!-- WhatsApp -->
                    <label class="relative flex flex-col p-3 rounded-xl border {{ ($notificationConfig['whatsapp_enabled'] ?? false) ? 'bg-white border-slate-200 hover:border-slate-400' : 'bg-slate-50 border-slate-200 opacity-75' }} cursor-pointer transition-colors shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-bold text-slate-800 flex items-center">
                                <i class="fab fa-whatsapp text-emerald-600 mr-1.5"></i> WhatsApp
                            </span>
                            <input type="checkbox" name="channels[]" value="whatsapp" {{ ($notificationConfig['whatsapp_enabled'] ?? false) ? 'checked' : '' }} class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                        </div>
                        <span class="text-3xs {{ ($notificationConfig['whatsapp_enabled'] ?? false) ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">
                            {{ ($notificationConfig['whatsapp_enabled'] ?? false) ? '● Active' : '○ Off in settings' }}
                        </span>
                    </label>

                    <!-- Email -->
                    <label class="relative flex flex-col p-3 rounded-xl border {{ ($notificationConfig['email_enabled'] ?? false) ? 'bg-white border-slate-200 hover:border-slate-400' : 'bg-slate-50 border-slate-200 opacity-75' }} cursor-pointer transition-colors shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-bold text-slate-800 flex items-center">
                                <i class="fas fa-envelope text-blue-600 mr-1.5"></i> Email
                            </span>
                            <input type="checkbox" name="channels[]" value="email" {{ ($notificationConfig['email_enabled'] ?? false) ? 'checked' : '' }} class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                        </div>
                        <span class="text-3xs {{ ($notificationConfig['email_enabled'] ?? false) ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">
                            {{ ($notificationConfig['email_enabled'] ?? false) ? '● Active' : '○ Off in settings' }}
                        </span>
                    </label>
                </div>
            </div>

            <!-- Custom Message Box -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="ind_custom_message" class="text-2xs font-bold text-slate-700 uppercase tracking-wider">
                        Notice Message
                    </label>
                    <span class="text-2xs text-slate-400">Optional custom override</span>
                </div>
                <textarea name="custom_message" id="ind_custom_message" rows="3"
                    class="block w-full rounded-xl border border-slate-200 shadow-2xs focus:border-slate-900 focus:ring-1 focus:ring-slate-900 text-xs font-mono text-slate-900"
                    placeholder="Leave blank to use default template from settings. Variables: {customer_name}, {due_amount}, {company_name}"></textarea>
                <div class="flex items-center gap-1.5 mt-2 text-2xs text-slate-400">
                    <span class="font-semibold text-slate-600">Tags:</span>
                    <span class="bg-slate-100 px-1.5 py-0.5 rounded font-mono text-3xs border border-slate-200 text-slate-700">{customer_name}</span>
                    <span class="bg-slate-100 px-1.5 py-0.5 rounded font-mono text-3xs border border-slate-200 text-slate-700">{due_amount}</span>
                    <span class="bg-slate-100 px-1.5 py-0.5 rounded font-mono text-3xs border border-slate-200 text-slate-700">{company_name}</span>
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeIndividualDueNoticeModal()" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs">
                    Cancel
                </button>
                <button type="submit" class="notice-submit-btn inline-flex items-center px-4 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl shadow-xs transition-colors">
                    <i class="fas fa-paper-plane mr-1.5"></i> Send Notice Now
                </button>
            </div>
        </form>
    </div>
</div>

<!-- BULK DUE NOTICE (1-CLICK) MODAL (Flat Enterprise Theme) -->
<div id="bulkDueNoticeModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-2xs overflow-y-auto h-full w-full z-50 hidden items-center justify-center p-4">
    <div class="relative w-full max-w-lg shadow-2xl rounded-2xl bg-white border border-slate-200 overflow-hidden my-8">
        <!-- Header -->
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-300 border border-purple-400/30 flex items-center justify-center">
                    <i class="fas fa-bullhorn text-base"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">1-Click Bulk Due Payment Notice</h3>
                    <p class="text-xs text-slate-300">Send simultaneous due reminders to all due customers</p>
                </div>
            </div>
            <button type="button" onclick="closeBulkDueNoticeModal()" class="text-slate-400 hover:text-white transition-colors p-1">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('customers.send-bulk-due-notification') }}" class="p-6 space-y-4" onsubmit="return confirmBulkNoticeDispatch(this)">
            @csrf
            <!-- Target Summary Stats -->
            <div class="grid grid-cols-2 gap-3 p-4 bg-slate-50 rounded-xl border border-slate-200">
                <div>
                    <span class="text-2xs font-bold text-slate-600 uppercase tracking-wider block">Target Due Customers:</span>
                    <span class="text-xl font-bold text-slate-900 font-mono">{{ $summary['unique_due_customers_count'] ?? $summary['total_receivables_count'] }} Customers</span>
                </div>
                <div>
                    <span class="text-2xs font-bold text-slate-600 uppercase tracking-wider block">Total Receivables Due:</span>
                    <span class="text-xl font-bold text-rose-700 font-mono">৳ {{ number_format($summary['total_customer_receivables'] ?? 0, 2) }}</span>
                </div>
            </div>

            <!-- Target Selection -->
            <div>
                <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-2">Target Customer Group</label>
                <select name="target" class="block w-full rounded-xl border border-slate-200 bg-white py-2 px-3 text-xs font-bold text-slate-800 shadow-2xs focus:border-slate-900 focus:ring-1 focus:ring-slate-900">
                    <option value="all">All Due Customers (Orders Due + Opening / Direct Due)</option>
                    <option value="sales_due">Orders Due Only (Customers with unpaid sales orders)</option>
                    <option value="direct_due">Opening / Direct Due Only (Customers with direct balance)</option>
                </select>
            </div>

            <!-- Channels Selector -->
            <div>
                <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-2">Select Dispatch Channels</label>
                <div class="grid grid-cols-3 gap-2.5">
                    <!-- SMS -->
                    <label class="relative flex flex-col p-3 rounded-xl border {{ ($notificationConfig['sms_enabled'] ?? false) ? 'bg-white border-slate-200 hover:border-slate-400' : 'bg-slate-50 border-slate-200 opacity-75' }} cursor-pointer transition-colors shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-bold text-slate-800 flex items-center">
                                <i class="fas fa-sms text-emerald-600 mr-1.5"></i> SMS
                            </span>
                            <input type="checkbox" name="channels[]" value="sms" {{ ($notificationConfig['sms_enabled'] ?? false) ? 'checked' : '' }} class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                        </div>
                        <span class="text-3xs {{ ($notificationConfig['sms_enabled'] ?? false) ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">
                            {{ ($notificationConfig['sms_enabled'] ?? false) ? '● Active' : '○ Off in settings' }}
                        </span>
                    </label>

                    <!-- WhatsApp -->
                    <label class="relative flex flex-col p-3 rounded-xl border {{ ($notificationConfig['whatsapp_enabled'] ?? false) ? 'bg-white border-slate-200 hover:border-slate-400' : 'bg-slate-50 border-slate-200 opacity-75' }} cursor-pointer transition-colors shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-bold text-slate-800 flex items-center">
                                <i class="fab fa-whatsapp text-emerald-600 mr-1.5"></i> WhatsApp
                            </span>
                            <input type="checkbox" name="channels[]" value="whatsapp" {{ ($notificationConfig['whatsapp_enabled'] ?? false) ? 'checked' : '' }} class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                        </div>
                        <span class="text-3xs {{ ($notificationConfig['whatsapp_enabled'] ?? false) ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">
                            {{ ($notificationConfig['whatsapp_enabled'] ?? false) ? '● Active' : '○ Off in settings' }}
                        </span>
                    </label>

                    <!-- Email -->
                    <label class="relative flex flex-col p-3 rounded-xl border {{ ($notificationConfig['email_enabled'] ?? false) ? 'bg-white border-slate-200 hover:border-slate-400' : 'bg-slate-50 border-slate-200 opacity-75' }} cursor-pointer transition-colors shadow-2xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-bold text-slate-800 flex items-center">
                                <i class="fas fa-envelope text-blue-600 mr-1.5"></i> Email
                            </span>
                            <input type="checkbox" name="channels[]" value="email" {{ ($notificationConfig['email_enabled'] ?? false) ? 'checked' : '' }} class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                        </div>
                        <span class="text-3xs {{ ($notificationConfig['email_enabled'] ?? false) ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">
                            {{ ($notificationConfig['email_enabled'] ?? false) ? '● Active' : '○ Off in settings' }}
                        </span>
                    </label>
                </div>
            </div>

            <!-- Custom Message Box -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="bulk_custom_message" class="text-2xs font-bold text-slate-700 uppercase tracking-wider">
                        Notice Message Template
                    </label>
                    <span class="text-2xs text-slate-400">Optional custom override</span>
                </div>
                <textarea name="custom_message" id="bulk_custom_message" rows="3"
                    class="block w-full rounded-xl border border-slate-200 shadow-2xs focus:border-slate-900 focus:ring-1 focus:ring-slate-900 text-xs font-mono text-slate-900"
                    placeholder="Leave blank to use default template from settings. Variables: {customer_name}, {due_amount}, {company_name}"></textarea>
            </div>

            <!-- Caution alert -->
            <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 flex items-start space-x-2 text-2xs text-amber-900">
                <i class="fas fa-circle-info text-amber-600 mt-0.5"></i>
                <span>Every customer will automatically receive their personalized message with their exact individual due amount.</span>
            </div>

            <!-- Footer Buttons -->
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeBulkDueNoticeModal()" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors shadow-2xs">
                    Cancel
                </button>
                <button type="submit" id="bulkDispatchBtn" class="notice-submit-btn inline-flex items-center px-4 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl shadow-xs transition-colors">
                    <i class="fas fa-paper-plane mr-1.5"></i> Send Bulk Notices Now
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleCustomDates(val) {
    const el = document.getElementById('custom-date-container');
    if (el) {
        if (val === 'custom') {
            el.classList.remove('hidden');
        } else {
            el.classList.add('hidden');
        }
    }
}

function openIndividualDueNoticeModal(data) {
    const modal = document.getElementById('individualDueNoticeModal');
    const form = document.getElementById('individualDueNoticeForm');
    if (!modal || !form) return;

    form.action = `/customers/${data.id}/send-due-notification`;
    
    document.getElementById('ind_customer_name').textContent = data.name || 'Customer';
    
    let contacts = [];
    if (data.phone) contacts.push(`📞 ${data.phone}`);
    if (data.email) contacts.push(`✉️ ${data.email}`);
    document.getElementById('ind_customer_contacts').textContent = contacts.length ? contacts.join(' | ') : 'No phone/email on file';
    
    const formattedDue = '৳ ' + Number(data.totalDue || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('ind_total_due').textContent = formattedDue;
    
    if (data.orderNumber) {
        document.getElementById('ind_modal_subtitle').textContent = `Dispatch notice for ${data.orderNumber}`;
    } else {
        document.getElementById('ind_modal_subtitle').textContent = `Dispatch notice to ${data.name}`;
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeIndividualDueNoticeModal() {
    const modal = document.getElementById('individualDueNoticeModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function openBulkDueNoticeModal() {
    const modal = document.getElementById('bulkDueNoticeModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
}

function closeBulkDueNoticeModal() {
    const modal = document.getElementById('bulkDueNoticeModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function handleNoticeFormSubmit(form) {
    const checkboxes = form.querySelectorAll('input[name="channels[]"]:checked');
    if (checkboxes.length === 0) {
        alert('Please select at least one channel (SMS, WhatsApp, or Email).');
        return false;
    }
    const btn = form.querySelector('.notice-submit-btn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i> Sending...';
    }
    return true;
}

function confirmBulkNoticeDispatch(form) {
    const checkboxes = form.querySelectorAll('input[name="channels[]"]:checked');
    if (checkboxes.length === 0) {
        alert('Please select at least one dispatch channel (SMS, WhatsApp, or Email).');
        return false;
    }
    
    const confirmed = confirm('Are you sure you want to dispatch bulk due payment reminders to all targeted customers now?');
    if (!confirmed) {
        return false;
    }

    const btn = document.getElementById('bulkDispatchBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i> Dispatching Bulk Notices...';
    }
    return true;
}

// Close modals when clicking backdrop
window.addEventListener('click', function(e) {
    const indModal = document.getElementById('individualDueNoticeModal');
    const bulkModal = document.getElementById('bulkDueNoticeModal');
    if (e.target === indModal) closeIndividualDueNoticeModal();
    if (e.target === bulkModal) closeBulkDueNoticeModal();
});
</script>
@endsection
