@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<style>
    /* Scoped styling to ensure brand consistency regardless of CSP/CSS build state */
    .btn-brand-primary {
        background-color: #F97316 !important;
        color: #ffffff !important;
    }
    .btn-brand-primary:hover {
        background-color: #EA580C !important;
    }
    .text-brand-primary {
        color: #EA580C !important;
    }
    .text-brand-primary:hover {
        color: #C2410C !important;
    }
    .border-brand-primary {
        border-color: #F97316 !important;
    }
    .dashboard-header-flex {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    @media (min-width: 768px) {
        .dashboard-header-flex {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
    }
</style>

<div class="space-y-6 pb-8">

    <!-- Executive Greeting & Operational Header -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-xs">
        <div class="dashboard-header-flex">
            <!-- Left: Greeting & Status -->
            <div class="space-y-1.5 text-left">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                        Welcome back, {{ auth()->user()->name ?? 'Manager' }}
                    </h1>
                    @if(isset($cashRegisterStatus) && ($cashRegisterStatus['total_open_sessions'] ?? 0) > 0)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60 shadow-2xs">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>POS Terminal Active</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200/70">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            <span>Registers Closed</span>
                        </span>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 font-medium">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="far fa-calendar-alt text-slate-400"></i>
                        <span>{{ $dashboardDate ?? now()->format('l, F j, Y') }}</span>
                    </span>
                    <span class="text-slate-300 hidden sm:inline">•</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="far fa-clock text-slate-400"></i>
                        <span>{{ $dashboardTime ?? now()->format('h:i A') }}</span>
                    </span>
                    <span class="text-slate-300 hidden sm:inline">•</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-coins text-slate-400"></i>
                        <span>Currency: <strong class="text-slate-700 font-mono">{{ $storeCurrency ?? 'BDT' }}</strong></span>
                    </span>
                </div>
            </div>

            <!-- Right: Quick Action Controls & PIN State -->
            <div class="flex flex-wrap items-center gap-2">
                @if(Route::has('pos.index'))
                <a href="{{ route('pos.index') }}" 
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl btn-brand-primary text-xs font-bold shadow-xs hover:shadow transition-all">
                    <i class="fas fa-cash-register text-sm"></i>
                    <span>Open POS</span>
                </a>
                @endif

                @if(Route::has('sales-orders.create'))
                <a href="{{ route('sales-orders.create') }}" 
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs hover:shadow transition-all">
                    <i class="fas fa-plus text-2xs"></i>
                    <span>New Sale</span>
                </a>
                @endif

                @if(Route::has('purchase-orders.create'))
                <a href="{{ route('purchase-orders.create') }}" 
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200/80 transition-all">
                    <i class="fas fa-file-invoice text-xs text-slate-500"></i>
                    <span>New PO</span>
                </a>
                @endif

                <!-- Manager PIN Status Controls -->
                @if($pinVerified ?? false)
                    <form action="{{ route('dashboard.clear-pin') }}" method="POST" class="inline-block m-0">
                        @csrf
                        <button type="submit" 
                                title="Click to lock confidential data immediately"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold border border-emerald-200/80 transition-all cursor-pointer">
                            <i class="fas fa-lock-open text-xs"></i>
                            <span>Manager Unlocked</span>
                            <i class="fas fa-lock text-3xs ml-0.5 opacity-60"></i>
                        </button>
                    </form>
                @else
                    <button type="button" 
                            onclick="showPinModal()" 
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold border border-amber-200/80 transition-all cursor-pointer"
                            title="Enter Manager Security PIN to view financial amounts">
                        <i class="fas fa-lock text-xs text-amber-600"></i>
                        <span>Unlock Manager View</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Primary Financial & Sales Pulse (4 Core Cards) -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- 1. Today's Revenue -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-sm transition-all flex flex-col justify-between relative overflow-hidden group">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-2xs font-bold uppercase tracking-wider text-slate-400">Sales Pulse</span>
                    <h2 class="text-xs font-bold text-slate-700 mt-0.5">Today's Revenue</h2>
                </div>
                <span class="w-11 h-11 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center ring-1 ring-orange-200/70 shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fas fa-coins text-base"></i>
                </span>
            </div>
            
            <div class="mt-4">
                <div class="flex items-baseline gap-1.5">
                    @if($pinVerified ?? false)
                        <span id="todayRevenueVal" data-financial-revenue class="text-2xl sm:text-3xl font-bold font-mono tracking-tight text-slate-900">
                            {{ number_format($stats['today_revenue'] ?? 0, 2) }}
                        </span>
                        <span class="text-xs font-medium text-slate-500 font-sans">{{ $storeCurrency ?? 'BDT' }}</span>
                    @else
                        <span id="todayRevenueVal" data-financial-revenue class="text-2xl sm:text-3xl font-bold font-mono tracking-tight text-slate-900 flex items-center">
                            <span class="blur-sm select-none">******</span>
                            <span class="text-xs font-medium text-slate-500 font-sans ml-1">{{ $storeCurrency ?? 'BDT' }}</span>
                            <button type="button" onclick="showPinModal()" class="ml-2 text-slate-400 hover:text-orange-600 transition-colors cursor-pointer" title="Enter PIN to view revenue">
                                <i class="fas fa-eye text-xs"></i>
                            </button>
                        </span>
                    @endif
                </div>

                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5 font-medium">
                        <i class="fas fa-receipt text-slate-400 text-2xs"></i>
                        <span>{{ $stats['today_sales'] ?? 0 }} orders completed</span>
                    </span>
                    <span class="text-2xs text-slate-400">Live today</span>
                </div>
            </div>
        </div>

        <!-- 2. Today's Profit -->
        <a href="{{ route('reports.todays-profit') }}"
           class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-sm hover:border-emerald-300 transition-all flex flex-col justify-between relative overflow-hidden group cursor-pointer"
           title="Click to view full today's profit breakdown">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-2xs font-bold uppercase tracking-wider text-emerald-600">Earnings</span>
                    <h2 class="text-xs font-bold text-slate-700 mt-0.5">Today's Profit</h2>
                </div>
                <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center ring-1 ring-emerald-200/70 shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fas fa-chart-line text-base"></i>
                </span>
            </div>

            <div class="mt-4">
                <div class="flex items-baseline gap-1.5">
                    @if($pinVerified ?? false)
                        <span id="todayProfitVal" data-financial-profit class="text-2xl sm:text-3xl font-bold font-mono tracking-tight text-emerald-600">
                            {{ number_format($stats['today_profit'] ?? 0, 2) }}
                        </span>
                        <span class="text-xs font-medium text-slate-500 font-sans">{{ $storeCurrency ?? 'BDT' }}</span>
                    @else
                        <span id="todayProfitVal" data-financial-profit class="text-2xl sm:text-3xl font-bold font-mono tracking-tight text-slate-900 flex items-center">
                            <span class="blur-sm select-none">******</span>
                            <span class="text-xs font-medium text-slate-500 font-sans ml-1">{{ $storeCurrency ?? 'BDT' }}</span>
                            <button type="button" onclick="event.preventDefault(); event.stopPropagation(); showPinModal();" class="ml-2 text-slate-400 hover:text-emerald-600 transition-colors cursor-pointer" title="Enter PIN to view profit">
                                <i class="fas fa-eye text-xs"></i>
                            </button>
                        </span>
                    @endif
                </div>

                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="inline-flex items-center gap-1 text-emerald-600 font-semibold group-hover:underline">
                        <span>Profit breakdown</span>
                        <i class="fas fa-arrow-right text-[10px] transition-transform group-hover:translate-x-0.5"></i>
                    </span>
                    <span class="text-2xs text-slate-400">Net realization</span>
                </div>
            </div>
        </a>

        <!-- 3. Monthly Revenue -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-sm transition-all flex flex-col justify-between relative overflow-hidden group">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-2xs font-bold uppercase tracking-wider text-blue-600">Performance</span>
                    <h2 class="text-xs font-bold text-slate-700 mt-0.5">Monthly Revenue</h2>
                </div>
                <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center ring-1 ring-blue-200/70 shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fas fa-calendar-alt text-base"></i>
                </span>
            </div>

            <div class="mt-4">
                <div class="flex items-baseline gap-1.5">
                    @if($pinVerified ?? false)
                        <span class="text-2xl sm:text-3xl font-bold font-mono tracking-tight text-slate-900">
                            {{ number_format($stats['month_revenue'] ?? 0, 2) }}
                        </span>
                        <span class="text-xs font-medium text-slate-500 font-sans">{{ $storeCurrency ?? 'BDT' }}</span>
                    @else
                        <span class="text-2xl sm:text-3xl font-bold font-mono tracking-tight text-slate-900 flex items-center">
                            <span class="blur-sm select-none">******</span>
                            <span class="text-xs font-medium text-slate-500 font-sans ml-1">{{ $storeCurrency ?? 'BDT' }}</span>
                            <button type="button" onclick="showPinModal()" class="ml-2 text-slate-400 hover:text-blue-600 transition-colors cursor-pointer" title="Enter PIN to view monthly revenue">
                                <i class="fas fa-eye text-xs"></i>
                            </button>
                        </span>
                    @endif
                </div>

                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    @if(($stats['month_profit'] ?? 0) > 0 && ($pinVerified ?? false))
                        <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                            <i class="fas fa-arrow-trend-up text-2xs"></i>
                            <span>Profit: {{ number_format($stats['month_profit'], 2) }}</span>
                        </span>
                    @else
                        <span class="text-slate-500">Monthly velocity</span>
                    @endif
                    <span class="text-2xs text-slate-400">MTD</span>
                </div>
            </div>
        </div>

        <!-- 4. Today's Transactions & Refunds -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-sm transition-all flex flex-col justify-between relative overflow-hidden group">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-2xs font-bold uppercase tracking-wider text-indigo-600">Operations</span>
                    <h2 class="text-xs font-bold text-slate-700 mt-0.5">Today's Transactions</h2>
                </div>
                <span class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center ring-1 ring-indigo-200/70 shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fas fa-exchange-alt text-base"></i>
                </span>
            </div>

            <div class="mt-4">
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl sm:text-3xl font-bold font-mono tracking-tight text-slate-900">
                        {{ number_format($stats['today_transactions'] ?? 0) }}
                    </span>
                    <span class="text-xs font-medium text-slate-500 font-sans">events</span>
                </div>

                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    @if(($stats['today_refunds_count'] ?? 0) > 0)
                        <span class="inline-flex items-center gap-1 font-semibold text-rose-600">
                            <i class="fas fa-undo text-2xs"></i>
                            <span>{{ $stats['today_refunds_count'] }} refunds</span>
                            @if($pinVerified ?? false)
                                <span class="font-mono">({{ number_format($stats['today_refunds_amount'] ?? 0, 2) }})</span>
                            @endif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 font-medium text-emerald-600">
                            <i class="fas fa-check-circle text-2xs"></i>
                            <span>0 refunds today</span>
                        </span>
                    @endif
                    <span class="text-2xs text-slate-400">Cash desk</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Operations & Catalog Grid (4 Cards) -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- 1. Total Products -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-sm transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Total Products</p>
                    <p class="text-2xl font-bold font-mono tracking-tight text-slate-900 mt-1">
                        {{ number_format($stats['products'] ?? 0) }}
                    </p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center ring-1 ring-sky-200/70">
                    <i class="fas fa-box text-base"></i>
                </span>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                @if(($stats['low_stock_products'] ?? 0) > 0)
                    <a href="#low-stock-alerts" class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md font-bold text-rose-700 bg-rose-50 border border-rose-200/70 hover:bg-rose-100 transition-colors">
                        <i class="fas fa-triangle-exclamation text-2xs"></i>
                        <span>{{ $stats['low_stock_products'] }} low stock</span>
                    </a>
                @else
                    <span class="inline-flex items-center gap-1 font-medium text-emerald-600">
                        <i class="fas fa-circle-check text-2xs"></i>
                        <span>Stock Healthy</span>
                    </span>
                @endif
                <a href="{{ route('products.index') }}" class="text-2xs font-semibold text-slate-500 hover:text-slate-900">View Catalog &rarr;</a>
            </div>
        </div>

        <!-- 2. Total Customers -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-sm transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Total Customers</p>
                    <p class="text-2xl font-bold font-mono tracking-tight text-slate-900 mt-1">
                        {{ number_format($stats['customers'] ?? 0) }}
                    </p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center ring-1 ring-teal-200/70">
                    <i class="fas fa-users text-base"></i>
                </span>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <i class="fas fa-user-check text-2xs text-teal-600"></i>
                    <span>Registered clients</span>
                </span>
                <span class="text-2xs text-slate-400">Active base</span>
            </div>
        </div>

        <!-- 3. Sales Orders Pipeline -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-sm transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Sales Orders</p>
                    <p class="text-2xl font-bold font-mono tracking-tight text-slate-900 mt-1">
                        {{ number_format($stats['sales_orders'] ?? 0) }}
                    </p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center ring-1 ring-purple-200/70">
                    <i class="fas fa-shopping-bag text-base"></i>
                </span>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                @if(($stats['pending_orders'] ?? 0) > 0)
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md font-bold text-amber-800 bg-amber-50 border border-amber-200/70">
                        <i class="far fa-clock text-2xs"></i>
                        <span>{{ $stats['pending_orders'] }} pending</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 font-medium text-emerald-600">
                        <i class="fas fa-circle-check text-2xs"></i>
                        <span>All orders completed</span>
                    </span>
                @endif
                <a href="{{ route('sales-orders.index') }}" class="text-2xs font-semibold text-slate-500 hover:text-slate-900">Orders &rarr;</a>
            </div>
        </div>

        <!-- 4. Due Transactions Hub -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-sm transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Due Transactions</p>
                    <p class="text-2xs text-slate-400 mt-0.5">Receivables & payables balance</p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center ring-1 ring-amber-200/70">
                    <i class="fas fa-receipt text-base"></i>
                </span>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center gap-1.5">
                <a href="{{ route('due-transactions.index') }}" 
                   class="flex-1 text-center py-1.5 px-2 rounded-lg text-xs font-bold btn-brand-primary shadow-2xs transition-colors">
                    All Due
                </a>
                <a href="{{ route('due-transactions.index', ['type' => 'sales']) }}" 
                   class="flex-1 text-center py-1.5 px-2 rounded-lg text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200/70 transition-colors">
                    Receivables
                </a>
                <a href="{{ route('due-transactions.index', ['type' => 'purchase']) }}" 
                   class="flex-1 text-center py-1.5 px-2 rounded-lg text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200/70 transition-colors">
                    Payables
                </a>
            </div>
        </div>
    </div>

    <!-- Master Data Quick Navigation Bar -->
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
        <!-- Suppliers -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-truck text-sm"></i>
                </span>
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-400">Vendors</p>
                    <p class="text-base font-bold text-slate-900 font-mono">{{ number_format($stats['suppliers'] ?? 0) }} <span class="text-xs font-sans font-normal text-slate-500">Suppliers</span></p>
                </div>
            </div>
            <a href="{{ route('suppliers.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-700" title="View all suppliers">
                <i class="fas fa-chevron-right text-2xs"></i>
            </a>
        </div>

        <!-- Warehouses -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-warehouse text-sm"></i>
                </span>
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-400">Inventory Nodes</p>
                    <p class="text-base font-bold text-slate-900 font-mono">{{ number_format($stats['warehouses'] ?? 0) }} <span class="text-xs font-sans font-normal text-slate-500">Warehouses</span></p>
                </div>
            </div>
            <a href="{{ route('warehouses.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-700" title="View all warehouses">
                <i class="fas fa-chevron-right text-2xs"></i>
            </a>
        </div>

        <!-- Purchase Orders -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex items-center justify-between col-span-2 sm:col-span-1">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-file-invoice text-sm"></i>
                </span>
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-400">Procurement</p>
                    <p class="text-base font-bold text-slate-900 font-mono">{{ number_format($stats['purchase_orders'] ?? 0) }} <span class="text-xs font-sans font-normal text-slate-500">POs</span></p>
                </div>
            </div>
            <a href="{{ route('purchase-orders.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-700" title="View all purchase orders">
                <i class="fas fa-chevron-right text-2xs"></i>
            </a>
        </div>
    </div>

    <!-- Multi-Store Performance Comparison (When multiple branches exist) -->
    @if(isset($storePerformance) && $storePerformance->count() > 1)
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-store text-orange-500"></i>
                    <span>Branch Performance Comparison (This Month)</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Realized sales volume and profit margin by warehouse branch</p>
            </div>
            <span class="text-xs font-medium text-slate-500">{{ $storePerformance->count() }} active locations</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-4 sm:p-5">
            @foreach($storePerformance as $store)
            <div class="rounded-xl border border-slate-200/70 p-4 bg-slate-50/50 hover:bg-slate-50 transition-colors">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <p class="font-bold text-slate-900 text-sm">{{ $store->name }}</p>
                        <p class="text-2xs font-mono text-slate-500">{{ $store->code }}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-slate-200 text-slate-700">
                        {{ $store->orders }} orders
                    </span>
                </div>
                <div class="space-y-1.5 pt-2 border-t border-slate-200/60 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Month Sales:</span>
                        <span class="font-mono font-bold text-slate-900">{{ number_format($store->sales, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Today Sales:</span>
                        <span class="font-mono font-semibold text-slate-700">{{ number_format($store->today_sales, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Profit Margin:</span>
                        <span class="font-mono font-bold text-emerald-600">{{ number_format($store->profit_margin, 1) }}%</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Live Cash Register Status Strip -->
    @if(isset($cashRegisterStatus) && ($cashRegisterStatus['total_open_sessions'] ?? 0) > 0)
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center ring-1 ring-emerald-100 shrink-0">
                    <i class="fas fa-cash-register text-sm"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <span>Live Cash Register Terminals</span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-800">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                            {{ $cashRegisterStatus['total_open_sessions'] }} Open
                        </span>
                    </h2>
                    <p class="text-xs text-slate-500">Active terminal registers and expected physical cash balance</p>
                </div>
            </div>
            <a href="{{ route('cash-register.index') }}" class="text-xs font-semibold text-brand-primary inline-flex items-center gap-1">
                <span>Manage Registers</span>
                <i class="fas fa-arrow-right text-2xs"></i>
            </a>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach($cashRegisterStatus['open_sessions'] as $session)
            <div class="p-4 sm:px-5 hover:bg-slate-50/70 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 border border-emerald-100">
                        <i class="fas fa-check text-xs"></i>
                    </div>
                    <div>
                        <p class="font-bold text-slate-900 text-sm">{{ $session->warehouse_name }}</p>
                        <p class="text-slate-500 font-mono text-2xs mt-0.5">
                            <span class="font-semibold text-slate-700">{{ $session->session_number }}</span> &bull; Cashier: {{ $session->user_name }}
                        </p>
                    </div>
                </div>
                <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center border-t sm:border-t-0 pt-2 sm:pt-0 border-slate-100">
                    <p class="font-bold text-slate-900 font-mono text-sm sm:text-right">
                        <span class="text-slate-400 font-sans font-normal text-2xs sm:hidden">Expected: </span>
                        {{ number_format($session->expected_cash, 2) }} <span class="text-xs font-sans font-normal text-slate-500">{{ $storeCurrency ?? 'BDT' }}</span>
                    </p>
                    <p class="text-2xs text-slate-500 sm:mt-0.5">
                        <i class="far fa-clock text-slate-400 text-3xs mr-1"></i>Opened {{ $session->duration }} ago
                    </p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Top Selling Items (This Month) -->
    @if(isset($topSellingItems) && $topSellingItems->count() > 0)
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-fire text-amber-500"></i>
                    <span>Top Selling Items (This Month)</span>
                </h2>
                <p class="text-xs text-slate-500">Highest volume sales and profit contributors</p>
            </div>
            <span class="text-2xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-600">
                Top {{ $topSellingItems->count() }} Products
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50/80 text-slate-500 uppercase font-semibold text-2xs border-b border-slate-200/80 tracking-wider">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4">Product Details</th>
                        <th class="py-3 px-4 text-right">Volume</th>
                        <th class="py-3 px-4 text-right">Gross Revenue</th>
                        <th class="py-3 px-4 text-right">Realized Profit</th>
                        <th class="py-3 px-4 text-right">Margin %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($topSellingItems as $index => $item)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <!-- Rank Badge -->
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            @if($index === 0)
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-amber-100 text-amber-800 font-bold text-2xs ring-1 ring-amber-300">1</span>
                            @elseif($index === 1)
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-200 text-slate-700 font-bold text-2xs ring-1 ring-slate-300">2</span>
                            @elseif($index === 2)
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-orange-100 text-orange-800 font-bold text-2xs ring-1 ring-orange-200">3</span>
                            @else
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-500 font-medium text-2xs">{{ $index + 1 }}</span>
                            @endif
                        </td>

                        <!-- Product -->
                        <td class="py-3 px-4 whitespace-nowrap">
                            <div class="flex items-center gap-3">
                                @php
                                    $dashboardImageExists = !empty($item->image) && (app(\App\Ship\Storage\Contracts\TenantStorageInterface::class)->exists($item->image) || \Illuminate\Support\Facades\Storage::disk('public')->exists($item->image));
                                @endphp
                                @if($dashboardImageExists)
                                    <img src="{{ tenant_storage_url($item->image) }}" alt="{{ $item->name }}" class="w-8 h-8 rounded-lg object-cover border border-slate-200 shrink-0">
                                @else
                                    <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center shrink-0 border border-slate-200/60">
                                        <i class="fas fa-box text-xs"></i>
                                    </span>
                                @endif
                                <div>
                                    <div class="font-bold text-slate-900 text-xs hover:text-orange-600 transition-colors">{{ $item->name }}</div>
                                    <div class="text-2xs text-slate-500 font-mono">{{ $item->sku }}</div>
                                </div>
                            </div>
                        </td>

                        <!-- Quantity -->
                        <td class="py-3 px-4 whitespace-nowrap text-right font-mono font-medium text-slate-900">
                            {{ number_format($item->total_quantity, 2) }}
                        </td>

                        <!-- Revenue -->
                        <td class="py-3 px-4 whitespace-nowrap text-right font-mono font-bold text-slate-900">
                            @if($pinVerified ?? false)
                                {{ number_format($item->total_revenue, 2) }} <span class="text-2xs font-sans font-normal text-slate-500">{{ $storeCurrency ?? 'BDT' }}</span>
                            @else
                                <span class="blur-sm select-none">******</span>
                                <button type="button" onclick="showPinModal()" class="ml-1 text-slate-400 hover:text-slate-700 transition-colors cursor-pointer" title="Enter PIN to view revenue">
                                    <i class="fas fa-eye text-3xs"></i>
                                </button>
                            @endif
                        </td>

                        <!-- Profit -->
                        <td class="py-3 px-4 whitespace-nowrap text-right font-mono font-bold text-emerald-600">
                            @if($pinVerified ?? false)
                                {{ number_format($item->total_profit, 2) }} <span class="text-2xs font-sans font-normal text-slate-500">{{ $storeCurrency ?? 'BDT' }}</span>
                            @else
                                <span class="blur-sm select-none">******</span>
                                <button type="button" onclick="showPinModal()" class="ml-1 text-emerald-600 hover:text-emerald-800 transition-colors cursor-pointer" title="Enter PIN to view profit">
                                    <i class="fas fa-eye text-3xs"></i>
                                </button>
                            @endif
                        </td>

                        <!-- Margin -->
                        <td class="py-3 px-4 whitespace-nowrap text-right font-mono">
                            @if($pinVerified ?? false)
                                <div class="inline-flex items-center gap-1.5">
                                    <span class="font-bold {{ $item->profit_margin >= 30 ? 'text-emerald-700' : ($item->profit_margin >= 15 ? 'text-slate-800' : 'text-amber-700') }}">
                                        {{ number_format($item->profit_margin, 1) }}%
                                    </span>
                                    <span class="w-12 h-1.5 rounded-full bg-slate-100 overflow-hidden hidden sm:inline-block">
                                        <span class="block h-full {{ $item->profit_margin >= 30 ? 'bg-emerald-500' : ($item->profit_margin >= 15 ? 'bg-orange-500' : 'bg-amber-500') }}" style="width: {{ min(100, max(0, $item->profit_margin)) }}%"></span>
                                    </span>
                                </div>
                            @else
                                <span class="blur-sm select-none">****</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Low Stock Inventory Alerts -->
    @if(isset($lowStockProducts) && $lowStockProducts->total() > 0)
    <div id="low-stock-alerts" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden scroll-mt-6 flex flex-col justify-between">
        <div>
            <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center ring-1 ring-rose-100 shrink-0">
                        <i class="fas fa-exclamation-triangle text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Low Stock Inventory Alerts</h2>
                        <p class="text-xs text-slate-500">Products running critically low or below safety reorder threshold</p>
                    </div>
                </div>
                <a href="{{ route('products.index') }}?low_stock=1" class="text-xs font-semibold text-brand-primary inline-flex items-center gap-1">
                    <span>All Low Stock Items</span>
                    <i class="fas fa-arrow-right text-2xs"></i>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50/80 text-slate-500 uppercase font-semibold text-2xs border-b border-slate-200/80 tracking-wider">
                        <tr>
                            <th class="py-3 px-4">Product</th>
                            <th class="py-3 px-4 text-right">Available</th>
                            <th class="py-3 px-4 text-right">Safety Threshold</th>
                            <th class="py-3 px-4 text-center">Urgency</th>
                            <th class="py-3 px-4 text-right">Quick Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($lowStockProducts as $product)
                        @php
                            $isOutOfStock = ($product->stock_quantity ?? 0) <= 0;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors {{ $isOutOfStock ? 'bg-rose-50/30' : '' }}">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $product->name }}</div>
                                <div class="text-2xs text-slate-500 font-mono">{{ $product->sku }}</div>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-right font-mono font-bold {{ $isOutOfStock ? 'text-rose-600' : 'text-amber-700' }}">
                                {{ number_format($product->stock_quantity ?? 0, 2) }} <span class="text-2xs font-sans font-normal text-slate-500">{{ $product->unit ?? '' }}</span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-right font-mono text-slate-500">
                                {{ number_format($product->min_stock_level ?? 0, 2) }} <span class="text-2xs font-sans font-normal text-slate-400">{{ $product->unit ?? '' }}</span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-center">
                                @if($isOutOfStock)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-2xs font-bold rounded-full bg-rose-100 text-rose-800 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                        Out of Stock
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-2xs font-bold rounded-full bg-amber-100 text-amber-800 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                        Low Stock
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-right space-x-1">
                                <a href="{{ route('products.edit', $product->id) }}" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-2xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                                    <i class="fas fa-edit text-3xs"></i>
                                    <span>Edit</span>
                                </a>
                                <a href="{{ route('purchase-orders.create') }}?product_id={{ $product->id }}" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-2xs font-bold text-orange-700 bg-orange-50 hover:bg-orange-100 border border-orange-200 transition-colors">
                                    <i class="fas fa-cart-plus text-3xs"></i>
                                    <span>Reorder</span>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @include('partials.card-pagination', ['paginator' => $lowStockProducts, 'itemName' => 'products'])
    </div>
    @endif

    <!-- Dual Activity Ledger: Recent Sales vs Recent Purchases -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Sales Orders -->
        <div id="recent-sales-orders" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col justify-between scroll-mt-6">
            <div>
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 ring-1 ring-emerald-100">
                            <i class="fas fa-shopping-cart text-xs"></i>
                        </span>
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">Recent Sales Orders</h2>
                            <p class="text-2xs text-slate-500">Latest retail and wholesale orders</p>
                        </div>
                    </div>
                    <a href="{{ route('sales-orders.index') }}" class="text-xs font-semibold text-brand-primary inline-flex items-center gap-1">
                        <span>View All</span>
                        <i class="fas fa-chevron-right text-3xs"></i>
                    </a>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($recentSales as $order)
                    <div class="p-4 hover:bg-slate-50/70 transition-colors flex items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <p class="font-bold text-slate-900 font-mono text-xs flex items-center gap-1.5">
                                <span>{{ $order->order_number }}</span>
                            </p>
                            <p class="text-2xs text-slate-500 flex items-center gap-1.5">
                                <span>{{ $order->customer->name ?? 'Walk-in Client' }}</span>
                                <span class="text-slate-300">•</span>
                                <span>{{ $order->warehouse->name ?? 'Main' }}</span>
                            </p>
                        </div>
                        <div class="text-right space-y-1">
                            <p class="font-bold text-slate-900 font-mono">
                                {{ number_format($order->total_amount, 2) }} <span class="text-2xs font-sans font-normal text-slate-500">{{ $storeCurrency ?? 'BDT' }}</span>
                            </p>
                            <div>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold 
                                    @if($order->status === 'completed') bg-emerald-50 text-emerald-700 border border-emerald-200/60
                                    @elseif($order->status === 'pending') bg-amber-50 text-amber-800 border border-amber-200/60
                                    @else bg-slate-100 text-slate-700 border border-slate-200/60
                                    @endif">
                                    <span class="w-1.5 h-1.5 rounded-full 
                                        @if($order->status === 'completed') bg-emerald-500
                                        @elseif($order->status === 'pending') bg-amber-500
                                        @else bg-slate-400
                                        @endif"></span>
                                    {{ ucfirst($order->status) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="p-8 text-center text-slate-400 text-xs">
                        <i class="fas fa-inbox text-2xl text-slate-300 mb-2 block"></i>
                        No sales orders recorded yet
                    </div>
                    @endforelse
                </div>
            </div>

            @include('partials.card-pagination', ['paginator' => $recentSales, 'itemName' => 'sales orders'])
        </div>

        <!-- Recent Purchase Orders -->
        <div id="recent-purchase-orders" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col justify-between scroll-mt-6">
            <div>
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 ring-1 ring-blue-100">
                            <i class="fas fa-truck-loading text-xs"></i>
                        </span>
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">Recent Purchase Orders</h2>
                            <p class="text-2xs text-slate-500">Supplier inventory procurement logs</p>
                        </div>
                    </div>
                    <a href="{{ route('purchase-orders.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1">
                        <span>View All</span>
                        <i class="fas fa-chevron-right text-3xs"></i>
                    </a>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($recentPurchases as $order)
                    <div class="p-4 hover:bg-slate-50/70 transition-colors flex items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <p class="font-bold text-slate-900 font-mono text-xs flex items-center gap-1.5">
                                <span>{{ $order->po_number }}</span>
                            </p>
                            <p class="text-2xs text-slate-500 flex items-center gap-1.5">
                                <span>{{ $order->supplier->name ?? 'Supplier' }}</span>
                                <span class="text-slate-300">•</span>
                                <span>{{ $order->warehouse->name ?? 'Warehouse' }}</span>
                            </p>
                        </div>
                        <div class="text-right space-y-1">
                            <p class="font-bold text-slate-900 font-mono">
                                {{ number_format($order->total_amount, 2) }} <span class="text-2xs font-sans font-normal text-slate-500">{{ $storeCurrency ?? 'BDT' }}</span>
                            </p>
                            <div>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold 
                                    @if($order->status === 'received') bg-emerald-50 text-emerald-700 border border-emerald-200/60
                                    @elseif($order->status === 'approved') bg-blue-50 text-blue-700 border border-blue-200/60
                                    @elseif($order->status === 'pending') bg-amber-50 text-amber-800 border border-amber-200/60
                                    @else bg-slate-100 text-slate-700 border border-slate-200/60
                                    @endif">
                                    <span class="w-1.5 h-1.5 rounded-full 
                                        @if($order->status === 'received') bg-emerald-500
                                        @elseif($order->status === 'approved') bg-blue-500
                                        @elseif($order->status === 'pending') bg-amber-500
                                        @else bg-slate-400
                                        @endif"></span>
                                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="p-8 text-center text-slate-400 text-xs">
                        <i class="fas fa-boxes-packing text-2xl text-slate-300 mb-2 block"></i>
                        No purchase orders recorded yet
                    </div>
                    @endforelse
                </div>
            </div>

            @include('partials.card-pagination', ['paginator' => $recentPurchases, 'itemName' => 'purchase orders'])
        </div>
    </div>
</div>

<!-- Security PIN Verification Modal -->
<div id="pinModal" style="display: none;" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-50 items-center justify-center p-4 transition-all">
    <div class="bg-white rounded-2xl shadow-xl max-w-sm w-full border border-slate-200 overflow-hidden transform transition-all">
        <!-- Modal Header -->
        <div class="bg-slate-900 text-white px-5 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-white/10 text-orange-400 flex items-center justify-center">
                    <i class="fas fa-shield-halved text-sm"></i>
                </span>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">Manager Security PIN</h3>
                    <p class="text-3xs text-slate-400">Restricted financial data authorization</p>
                </div>
            </div>
            <button type="button" onclick="closePinModal()" class="text-slate-400 hover:text-white transition-colors p-1 cursor-pointer" aria-label="Close PIN modal">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-5">
            <p class="text-xs text-slate-600 mb-4 leading-relaxed">
                Enter your 4-8 digit manager security PIN to reveal confidential store revenue and profit figures.
            </p>
            <form id="pinForm" onsubmit="verifyPin(event)">
                <div class="mb-4">
                    <label for="pinInput" class="block text-xs font-semibold text-slate-700 mb-1.5">Security PIN</label>
                    <div class="relative">
                        <input type="password" id="pinInput" name="pin" maxlength="8" minlength="4" required
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-base font-mono tracking-widest text-slate-900 placeholder-slate-400"
                            placeholder="••••"
                            autocomplete="off"
                            autofocus>
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fas fa-key text-xs"></i>
                        </div>
                    </div>
                </div>

                <div id="pinError" class="mb-4 p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-700 font-semibold hidden"></div>

                <div class="flex items-center justify-end gap-2 pt-1 border-t border-slate-100">
                    <button type="button" onclick="closePinModal()" 
                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" id="pinSubmitBtn"
                        class="px-5 py-2 text-xs font-bold btn-brand-primary rounded-xl transition-all shadow-xs disabled:opacity-50 inline-flex items-center gap-1.5 cursor-pointer">
                        <span id="pinSubmitText">Unlock Numbers</span>
                        <span id="pinSubmitSpinner" class="hidden"><i class="fas fa-spinner fa-spin text-xs mr-1"></i> Verifying...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const storeCurrency = @json($storeCurrency ?? 'BDT');
const amountWithCurrencyRe = /\d+[.,]\d+\s*\w+/i;
let autoLockTimer = null;

function showPinModal() {
    const pinModal = document.getElementById('pinModal');
    const pinInput = document.getElementById('pinInput');
    
    if (!pinModal) return;
    pinModal.style.display = 'flex';
    if (pinInput) {
        setTimeout(() => pinInput.focus(), 50);
    }
}

function closePinModal() {
    const pinModal = document.getElementById('pinModal');
    const pinForm = document.getElementById('pinForm');
    const pinError = document.getElementById('pinError');
    
    if (!pinModal) return;
    pinModal.style.display = 'none';
    if (pinForm) pinForm.reset();
    if (pinError) {
        pinError.classList.add('hidden');
        pinError.textContent = '';
    }
}

function lockAllFinancialNumbers() {
    console.log('Auto-locking financial numbers...');
    
    // 1. Revenue Element
    const todayRevenueP = document.getElementById('todayRevenueVal') || document.querySelector('[data-financial-revenue]') || document.querySelector('.bg-gradient-to-br.from-\\[\\#F97316\\] p.text-white.text-3xl');
    if (todayRevenueP && !todayRevenueP.querySelector('.blur-sm')) {
        const text = todayRevenueP.textContent.trim();
        if (text.match(/\d+[.,]\d+/)) {
            todayRevenueP.innerHTML = '<span class="blur-sm select-none">******</span>' +
                '<span class="text-xs font-medium text-slate-500 font-sans ml-1">' + storeCurrency + '</span>' +
                '<button type="button" onclick="showPinModal()" class="ml-2 text-slate-400 hover:text-orange-600 transition-colors cursor-pointer" title="Enter PIN to view revenue"><i class="fas fa-eye text-xs"></i></button>';
        }
    }
    
    // 2. Profit Element
    const todayProfitP = document.getElementById('todayProfitVal') || document.querySelector('[data-financial-profit]') || document.querySelector('.bg-gradient-to-br.from-\\[\\#059669\\] p.text-white.text-2xl');
    if (todayProfitP && !todayProfitP.querySelector('.blur-sm')) {
        const text = todayProfitP.textContent.trim();
        if (text.match(/\d+[.,]\d+/)) {
            todayProfitP.innerHTML = '<span class="blur-sm select-none">******</span>' +
                '<span class="text-xs font-medium text-slate-500 font-sans ml-1">' + storeCurrency + '</span>' +
                '<button type="button" onclick="event.preventDefault(); event.stopPropagation(); showPinModal();" class="ml-2 text-slate-400 hover:text-emerald-600 transition-colors cursor-pointer" title="Enter PIN to view profit"><i class="fas fa-eye text-xs"></i></button>';
        }
    }
}

function startAutoLockTimer() {
    var lockTimeoutMs = {{ ($managerPinLockTimeoutSeconds ?? 15) > 0 ? ($managerPinLockTimeoutSeconds ?? 15) * 1000 : 0 }};
    if (lockTimeoutMs <= 0) return;
    if (autoLockTimer) clearTimeout(autoLockTimer);
    autoLockTimer = setTimeout(() => {
        lockAllFinancialNumbers();
        autoLockTimer = null;
    }, lockTimeoutMs);
}

async function verifyPin(event) {
    event.preventDefault();
    const pin = document.getElementById('pinInput').value;
    const errorDiv = document.getElementById('pinError');
    const submitBtn = document.getElementById('pinSubmitBtn');
    const submitText = document.getElementById('pinSubmitText');
    const submitSpinner = document.getElementById('pinSubmitSpinner');
    
    if (!pin || pin.length < 4) {
        errorDiv.textContent = 'PIN must be at least 4 digits';
        errorDiv.classList.remove('hidden');
        return;
    }

    if (submitBtn) submitBtn.disabled = true;
    if (submitText) submitText.classList.add('hidden');
    if (submitSpinner) submitSpinner.classList.remove('hidden');
    
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch('{{ route("dashboard.verify-pin") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || ''
            },
            body: JSON.stringify({ pin: pin })
        });
        
        const result = await response.json();
        if (response.ok && result.success) {
            closePinModal();
            window.location.reload();
        } else {
            errorDiv.textContent = result.message || 'Invalid PIN';
            errorDiv.classList.remove('hidden');
            document.getElementById('pinInput').value = '';
            document.getElementById('pinInput').focus();
            if (submitBtn) submitBtn.disabled = false;
            if (submitText) submitText.classList.remove('hidden');
            if (submitSpinner) submitSpinner.classList.add('hidden');
        }
    } catch (error) {
        console.error('PIN verification error:', error);
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
        if (submitBtn) submitBtn.disabled = false;
        if (submitText) submitText.classList.remove('hidden');
        if (submitSpinner) submitSpinner.classList.add('hidden');
    }
}

@if($pinVerified ?? false)
    document.addEventListener('DOMContentLoaded', startAutoLockTimer);
    if (document.readyState !== 'loading') startAutoLockTimer();
@endif

document.addEventListener('keydown', function(e) {
    const pinModal = document.getElementById('pinModal');
    if (e.key === 'Escape' && pinModal && pinModal.style.display !== 'none') {
        closePinModal();
    }
});

const pinModal = document.getElementById('pinModal');
if (pinModal) {
    pinModal.addEventListener('click', function(e) {
        if (e.target === this) closePinModal();
    });
}
</script>
@endsection
