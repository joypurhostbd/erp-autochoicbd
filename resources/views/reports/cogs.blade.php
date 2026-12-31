@extends('layouts.app')

@section('title', 'Cost of Goods Sold (COGS) & Margin Audit Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-rose-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Cost of Goods Sold (COGS)</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-hand-holding-usd text-rose-500 mr-3"></i>
                Cost of Goods Sold (COGS) & Gross Margin Audit
            </h1>
            <p class="text-sm text-gray-600 mt-1">Direct product costs, revenue realization, gross profits, and margin velocity.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.cogs.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.cogs.export', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            @unless($pinVerified ?? false)
                <button type="button" onclick="showPinModal()" class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                    <i class="fas fa-lock mr-2"></i>Unlock Financials
                </button>
            @endunless
        </div>
    </div>

    <!-- Mode Selector Tabs -->
    <div class="mb-6 bg-white rounded-2xl shadow-sm border border-gray-100 p-2 flex flex-wrap gap-2">
        <a href="{{ route('reports.cogs', array_merge(request()->except('page'), ['report_type' => 'per_product'])) }}"
           class="flex-1 min-w-[180px] py-3 px-4 rounded-xl text-center font-bold text-sm transition-all {{ ($reportType ?? 'per_product') === 'per_product' ? 'bg-gradient-to-r from-rose-500 to-rose-600 text-white shadow-md' : 'text-gray-600 hover:bg-gray-50' }}">
            <i class="fas fa-box mr-2"></i> Product-wise COGS Breakdown
        </a>
        <a href="{{ route('reports.cogs', array_merge(request()->except('page'), ['report_type' => 'per_category'])) }}"
           class="flex-1 min-w-[180px] py-3 px-4 rounded-xl text-center font-bold text-sm transition-all {{ ($reportType ?? '') === 'per_category' ? 'bg-gradient-to-r from-rose-500 to-rose-600 text-white shadow-md' : 'text-gray-600 hover:bg-gray-50' }}">
            <i class="fas fa-tags mr-2"></i> Category Summary & Margins
        </a>
        <a href="{{ route('reports.cogs', array_merge(request()->except('page'), ['report_type' => 'timeline'])) }}"
           class="flex-1 min-w-[180px] py-3 px-4 rounded-xl text-center font-bold text-sm transition-all {{ ($reportType ?? '') === 'timeline' ? 'bg-gradient-to-r from-rose-500 to-rose-600 text-white shadow-md' : 'text-gray-600 hover:bg-gray-50' }}">
            <i class="fas fa-calendar-alt mr-2"></i> Chronological / Daily COGS Ledger
        </a>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.cogs') }}" class="space-y-4">
            <input type="hidden" name="report_type" value="{{ $reportType ?? 'per_product' }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Period Preset -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Period Preset</label>
                    <select name="period" id="period-select" onchange="toggleCustomDates(this.value)" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                        <option value="today" {{ $period === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="yesterday" {{ $period === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                        <option value="this_week" {{ $period === 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ $period === 'this_month' ? 'selected' : '' }}>This Month</option>
                        <option value="last_month" {{ $period === 'last_month' ? 'selected' : '' }}>Last Month</option>
                        <option value="this_year" {{ $period === 'this_year' ? 'selected' : '' }}>This Year</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <!-- Date From -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                </div>

                <!-- Date To -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                </div>

                <!-- Warehouse -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Warehouse / Branch</label>
                    <select name="warehouse_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string)$warehouseId === (string)$wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Category</label>
                    <select name="category_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string)$categoryId === (string)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sort By -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Sort By</label>
                    <select name="sort_by" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                        <option value="cogs" {{ $sortBy === 'cogs' ? 'selected' : '' }}>Total COGS (High to Low)</option>
                        <option value="revenue" {{ $sortBy === 'revenue' ? 'selected' : '' }}>Sales Revenue</option>
                        <option value="profit" {{ $sortBy === 'profit' ? 'selected' : '' }}>Gross Profit</option>
                        <option value="margin" {{ $sortBy === 'margin' ? 'selected' : '' }}>Profit Margin %</option>
                        <option value="qty" {{ $sortBy === 'qty' ? 'selected' : '' }}>Quantity Sold</option>
                        <option value="name" {{ $sortBy === 'name' ? 'selected' : '' }}>Name</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Search & Apply -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 pt-2 border-t border-gray-100">
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search Product / SKU</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Search by product name, SKU, or category..."
                            class="w-full pl-9 rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                    </div>
                </div>
                <div class="flex items-end space-x-2 sm:col-span-1">
                    <a href="{{ route('reports.cogs') }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-rose-500 text-white rounded-xl hover:bg-rose-600 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Executive Summary KPI Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Total COGS Incurred -->
        <div class="bg-gradient-to-br from-rose-500 to-rose-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-100 mb-1">Total COGS Incurred</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalCOGS, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-rose-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-rose-100 mt-1.5 opacity-90">
                        <i class="fas fa-cubes mr-1"></i>Units sold: {{ number_format($totalQuantitySold, 2) }}
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-hand-holding-usd text-2xl text-rose-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Realized Revenue -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Realized Sales Revenue</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalRevenue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-blue-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-blue-100 mt-1.5 opacity-90">
                        <i class="fas fa-receipt mr-1"></i>From {{ number_format($totalOrdersCount) }} orders
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-cash-register text-2xl text-blue-100"></i>
                </div>
            </div>
        </div>

        <!-- Gross Profit Realized -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Gross Profit Realized</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalProfit, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-emerald-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-emerald-100 mt-1.5 opacity-90">
                        <i class="fas fa-chart-line mr-1"></i>Net realization after direct costs
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-wallet text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Overall Gross Profit Margin -->
        <div class="bg-gradient-to-br from-purple-600 to-violet-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Overall Gross Margin</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($profitMargin, 1) }}%
                        @else
                            <span class="blur-sm select-none">******</span>
                        @endif
                    </p>
                    <p class="text-xs text-purple-100 mt-1.5 opacity-90">
                        <i class="fas fa-percentage mr-1"></i>Profit / Revenue realization
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-chart-pie text-2xl text-purple-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- COGS Data Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">
                    @if(($reportType ?? '') === 'per_category')
                        Category-wise Cost of Goods Sold & Margins
                    @elseif(($reportType ?? '') === 'timeline')
                        Daily Cost of Goods Sold & Sales Realization Timeline
                    @else
                        Product-wise Cost of Goods Sold (COGS) Breakdown
                    @endif
                </h2>
                <p class="text-xs text-gray-500">Period: {{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</p>
            </div>
            <div class="text-xs font-semibold text-gray-500">
                Showing {{ $cogsReport->firstItem() ?? 0 }} - {{ $cogsReport->lastItem() ?? 0 }} of {{ $cogsReport->total() }} records
            </div>
        </div>

        <div class="overflow-x-auto">
            @if(($reportType ?? '') === 'per_category')
                {{-- Category View Table --}}
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Category</th>
                            <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Products Count</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Units Sold</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total COGS</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total Revenue</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Gross Profit</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Gross Margin %</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($cogsReport as $item)
                            @php
                                $cogs = (float)$item->total_cogs;
                                $rev = (float)$item->total_revenue;
                                $profit = (float)$item->total_profit;
                                $margin = $rev > 0 ? ($profit / $rev) * 100 : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                    <div class="flex items-center">
                                        <div class="w-7 h-7 bg-rose-50 text-rose-600 rounded-lg flex items-center justify-center mr-2.5">
                                            <i class="fas fa-tag text-xs"></i>
                                        </div>
                                        <span>{{ $item->category_name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center text-sm font-semibold text-gray-700">
                                    {{ number_format($item->product_count) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-gray-900">
                                    {{ number_format($item->total_quantity_sold, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-rose-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($cogs, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-blue-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($rev, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-emerald-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($profit, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm">
                                    @if($margin >= 25)
                                        <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold rounded-full">{{ number_format($margin, 1) }}%</span>
                                    @elseif($margin >= 10)
                                        <span class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold rounded-full">{{ number_format($margin, 1) }}%</span>
                                    @else
                                        <span class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold rounded-full">{{ number_format($margin, 1) }}%</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500">No category sales records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif(($reportType ?? '') === 'timeline')
                {{-- Daily Timeline Table --}}
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Date</th>
                            <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Orders Count</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Units Sold</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Daily COGS</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Daily Revenue</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Daily Gross Profit</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Margin %</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($cogsReport as $item)
                            @php
                                $cogs = (float)$item->total_cogs;
                                $rev = (float)$item->total_revenue;
                                $profit = (float)$item->total_profit;
                                $margin = $rev > 0 ? ($profit / $rev) * 100 : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                    <div class="flex items-center">
                                        <div class="w-7 h-7 bg-purple-50 text-purple-600 rounded-lg flex items-center justify-center mr-2.5">
                                            <i class="fas fa-calendar-day text-xs"></i>
                                        </div>
                                        <span>{{ \Carbon\Carbon::parse($item->sale_date)->format('M d, Y (l)') }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center text-sm font-semibold text-gray-700">
                                    {{ number_format($item->order_count) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-gray-900">
                                    {{ number_format($item->total_quantity_sold, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-rose-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($cogs, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-blue-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($rev, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-emerald-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($profit, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm">
                                    @if($margin >= 25)
                                        <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold rounded-full">{{ number_format($margin, 1) }}%</span>
                                    @elseif($margin >= 10)
                                        <span class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold rounded-full">{{ number_format($margin, 1) }}%</span>
                                    @else
                                        <span class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold rounded-full">{{ number_format($margin, 1) }}%</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500">No daily sales timeline records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                {{-- Product-wise Table --}}
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Warehouse</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Units Sold</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Avg Unit Cost</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total COGS</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total Revenue</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Gross Profit</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Margin %</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($cogsReport as $item)
                            @php
                                $cogs = (float)$item->total_cogs;
                                $rev = (float)$item->total_revenue;
                                $profit = (float)$item->total_profit;
                                $margin = $rev > 0 ? ($profit / $rev) * 100 : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 text-sm hover:text-rose-600">
                                        <a href="{{ route('reports.product.show', $item->product_id) }}">{{ $item->product_name }}</a>
                                    </div>
                                    <div class="text-xs text-gray-500 font-mono">{{ $item->sku ?? 'No SKU' }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-gray-700">
                                    <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $item->warehouse_name ?? 'Default Branch' }}</span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-gray-900">
                                    {{ number_format($item->total_quantity_sold, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                    @if($pinVerified ?? false)
                                        {{ number_format((float)($item->avg_unit_cost ?? 0), 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-rose-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($cogs, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-blue-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($rev, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-emerald-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($profit, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm">
                                    @if($margin >= 25)
                                        <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold rounded-full">{{ number_format($margin, 1) }}%</span>
                                    @elseif($margin >= 10)
                                        <span class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold rounded-full">{{ number_format($margin, 1) }}%</span>
                                    @else
                                        <span class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold rounded-full">{{ number_format($margin, 1) }}%</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    <div class="w-16 h-16 mx-auto mb-3 bg-rose-50 rounded-full flex items-center justify-center text-rose-500">
                                        <i class="fas fa-hand-holding-usd text-2xl"></i>
                                    </div>
                                    <p class="text-base font-semibold text-gray-700">No COGS Records Found</p>
                                    <p class="text-xs text-gray-500 mt-1">Try adjusting your date range or filter criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        <!-- Pagination -->
        @if($cogsReport->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $cogsReport->links() }}
        </div>
        @endif
    </div>
</div>

@include('reports.partials.manager-pin')
@endsection
