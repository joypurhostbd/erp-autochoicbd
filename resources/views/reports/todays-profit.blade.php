@extends('layouts.app')

@section('title', "Today's Profit Dashboard")

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency', 'BDT');
    $summary = $report->summary ?? null;
    $s = $summary ? $summary->toArray() : [];
    $isMasked = !($pinVerified ?? false);
    $formatAmt = function($val) use ($isMasked, $currency) {
        if ($isMasked) return '****';
        return number_format((float)($val ?? 0), 2) . ' ' . $currency;
    };
    $periodText = $dateFrom === $dateTo ? $dateFrom : $dateFrom . ' to ' . $dateTo;
@endphp

<script>
window.todaysProfitData = {
    loading: false,
    ajaxLoaded: false,
    pinVerified: {{ json_encode($pinVerified ?? false) }},
    summary: @json(isset($report) ? $report->summary->toArray() : []),
    items: @json(isset($report) ? array_map(fn($item) => $item->toArray(), $report->items) : []),
    returnItems: @json(isset($report) ? array_map(fn($rItem) => $rItem->toArray(), $report->returnItems) : []),
    pagination: @json(isset($report) ? $report->pagination : []),
    returnPagination: @json(isset($report) ? $report->returnPagination : []),
    currentPage: {{ isset($report) && !empty($report->pagination['current_page']) ? $report->pagination['current_page'] : 1 }},
    returnCurrentPage: {{ isset($report) && !empty($report->returnPagination['current_page']) ? $report->returnPagination['current_page'] : 1 }},
    filters: {
        period: '{{ $period }}',
        date_from: '{{ $dateFrom }}',
        date_to: '{{ $dateTo }}',
        warehouse_id: '{{ request('warehouse_id', '') }}',
        salesperson_id: '{{ request('salesperson_id', '') }}',
        payment_method: '{{ request('payment_method', '') }}',
        include_salaries: {{ request('include_salaries', ($summary && $summary->salariesIncluded ? 'true' : 'false')) }}
    }
};

function todaysProfitApp() {
    return {
        ...window.todaysProfitData,

        get periodSubtitle() {
            if (this.filters.date_from === this.filters.date_to) {
                return this.filters.date_from;
            }
            return this.filters.date_from + ' to ' + this.filters.date_to;
        },

        get exportPdfUrl() {
            const params = new URLSearchParams(this.filters);
            return '{{ route('reports.todays-profit.export-pdf') }}?' + params.toString();
        },

        get exportCsvUrl() {
            const params = new URLSearchParams(this.filters);
            return '{{ route('reports.todays-profit.export-csv') }}?' + params.toString();
        },

        init() {
            window.onManagerPinVerified = () => {
                this.pinVerified = true;
                this.fetchData();
            };
        },

        onPeriodChange() {
            this.currentPage = 1;
            this.returnCurrentPage = 1;
            this.fetchData();
        },

        applyFilters() {
            this.currentPage = 1;
            this.returnCurrentPage = 1;
            this.fetchData();
        },

        changeItemPage(page) {
            if (page < 1 || (this.pagination.last_page && page > this.pagination.last_page)) return;
            this.currentPage = page;
            this.fetchData();
        },

        changeReturnPage(page) {
            if (page < 1 || (this.returnPagination.last_page && page > this.returnPagination.last_page)) return;
            this.returnCurrentPage = page;
            this.fetchData();
        },

        resetFilters() {
            this.currentPage = 1;
            this.returnCurrentPage = 1;
            this.filters = {
                period: 'daily',
                date_from: '{{ now()->format('Y-m-d') }}',
                date_to: '{{ now()->format('Y-m-d') }}',
                warehouse_id: '',
                salesperson_id: '',
                payment_method: '',
                include_salaries: false
            };
            this.fetchData();
        },

        fetchData() {
            this.loading = true;
            const params = new URLSearchParams({
                ...this.filters,
                page: this.currentPage,
                return_page: this.returnCurrentPage,
                per_page: 10,
                return_per_page: 10
            });

            fetch('{{ route('reports.todays-profit.data') }}?' + params.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    this.summary = res.data.summary || {};
                    this.items = res.data.items || [];
                    this.returnItems = res.data.return_items || [];
                    this.pagination = res.data.pagination || {};
                    this.returnPagination = res.data.return_pagination || {};
                    this.ajaxLoaded = true;
                    if (res.pin_verified !== undefined) {
                        this.pinVerified = res.pin_verified;
                    }
                }
            })
            .catch(err => {
                console.error('Error loading profit report data:', err);
            })
            .finally(() => {
                this.loading = false;
            });
        },

        formatAmount(val) {
            if (!this.pinVerified) return '****';
            const num = parseFloat(val) || 0;
            return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' {{ $currency }}';
        }
    };
}

if (typeof document !== 'undefined') {
    document.addEventListener('alpine:init', () => {
        Alpine.data('todaysProfitApp', todaysProfitApp);
    });
}
</script>

<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8" 
     x-data="todaysProfitApp()" 
     x-init="init()">

    <!-- Header section -->
    <div class="mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-emerald-600 mb-2 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                </a>
                <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                    <i class="fas fa-chart-line text-emerald-500 mr-3"></i>
                    Today's Profit Dashboard
                </h1>
                <p class="text-sm text-gray-600 mt-1" id="todays-profit-period-subtitle">
                    Period: <span class="font-semibold text-gray-800" x-text="periodSubtitle">{{ $periodText }}</span>
                </p>
            </div>
            
            <div class="flex flex-wrap items-center gap-3">
                <!-- Export buttons -->
                <a :href="exportPdfUrl" target="_blank" class="inline-flex items-center px-3.5 py-2 bg-rose-600 text-white text-xs font-semibold rounded-lg hover:bg-rose-700 shadow-sm transition">
                    <i class="fas fa-file-pdf mr-1.5"></i> Export PDF
                </a>
                <a :href="exportCsvUrl" target="_blank" class="inline-flex items-center px-3.5 py-2 bg-emerald-600 text-white text-xs font-semibold rounded-lg hover:bg-emerald-700 shadow-sm transition">
                    <i class="fas fa-file-excel mr-1.5"></i> Export CSV
                </a>

                <template x-if="!pinVerified">
                    <button type="button" id="todays-profit-unlock-btn" onclick="showPinModal()" class="inline-flex items-center px-4 py-2 bg-amber-600 text-white text-sm font-semibold rounded-lg hover:bg-amber-700 shadow-sm transition">
                        <i class="fas fa-lock mr-2"></i> Unlock Financial Amounts
                    </button>
                </template>
            </div>
        </div>
    </div>

    <!-- Filter Control Bar -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Period</label>
                <select x-model="filters.period" @change="onPeriodChange()" class="w-full rounded-lg border-gray-300 py-1.5 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="daily">Today</option>
                    <option value="yesterday">Yesterday</option>
                    <option value="weekly">This Week</option>
                    <option value="monthly">This Month</option>
                    <option value="custom">Custom Date</option>
                </select>
            </div>

            <div x-show="filters.period === 'custom'" x-cloak>
                <label class="block text-xs font-medium text-gray-700 mb-1">From Date</label>
                <input type="date" x-model="filters.date_from" @change="applyFilters()" class="w-full rounded-lg border-gray-300 py-1.5 text-xs focus:ring-emerald-500">
            </div>

            <div x-show="filters.period === 'custom'" x-cloak>
                <label class="block text-xs font-medium text-gray-700 mb-1">To Date</label>
                <input type="date" x-model="filters.date_to" @change="applyFilters()" class="w-full rounded-lg border-gray-300 py-1.5 text-xs focus:ring-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Warehouse</label>
                <select x-model="filters.warehouse_id" @change="applyFilters()" class="w-full rounded-lg border-gray-300 py-1.5 text-xs focus:ring-emerald-500">
                    <option value="">All Warehouses</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Salesperson</label>
                <select x-model="filters.salesperson_id" @change="applyFilters()" class="w-full rounded-lg border-gray-300 py-1.5 text-xs focus:ring-emerald-500">
                    <option value="">All Salespersons</option>
                    @foreach($salespersons as $sp)
                        <option value="{{ $sp->id }}">{{ $sp->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Payment Method</label>
                <select x-model="filters.payment_method" @change="applyFilters()" class="w-full rounded-lg border-gray-300 py-1.5 text-xs focus:ring-emerald-500">
                    <option value="">All Methods</option>
                    <option value="cash">Cash</option>
                    <option value="bank">Bank</option>
                    <option value="card">Card</option>
                    <option value="mobile_banking">Mobile Banking</option>
                    <option value="credit">Credit / Due</option>
                </select>
            </div>

            <div x-show="filters.period === 'custom' || filters.period === 'weekly'" x-cloak class="flex items-center pb-2">
                <label class="inline-flex items-center cursor-pointer select-none" title="Deduct staff salaries from displayed net profit for this custom range">
                    <input type="checkbox" x-model="filters.include_salaries" @change="applyFilters()" class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
                    <span class="ml-2 text-xs font-medium text-gray-700">Include Salaries</span>
                </label>
            </div>

            <div class="flex items-end gap-2">
                <button type="button" @click="applyFilters()" class="w-full px-3 py-1.5 bg-emerald-600 text-white text-xs font-semibold rounded-lg hover:bg-emerald-700 transition">
                    <i class="fas fa-filter mr-1"></i> Apply
                </button>
                <button type="button" @click="resetFilters()" class="px-3 py-1.5 bg-gray-100 text-gray-600 text-xs font-semibold rounded-lg hover:bg-gray-200 transition">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Section 1: Top KPI Cards Overview (Accounting Breakdown) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-4 gap-4 mb-6">
        <!-- Card 1: Gross Sales -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-4 shadow-sm relative overflow-hidden group hover:border-blue-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Gross Sales</span>
                <span class="p-2 rounded-lg bg-blue-50 text-blue-600"><i class="fas fa-coins text-sm"></i></span>
            </div>
            <div class="mt-2 text-2xl font-bold text-gray-900 tabular-nums">
                <span x-text="formatAmount(summary.gross_sales)">{{ $formatAmt($s['gross_sales'] ?? 0) }}</span>
            </div>
            <p class="text-xs text-gray-500 mt-1">Total List Value Sold</p>
        </div>

        <!-- Card 2: Sales Returns -->
        <div class="bg-white rounded-xl border border-rose-200/80 p-4 shadow-sm relative overflow-hidden group hover:border-rose-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-600">Sales Returns</span>
                <span class="p-2 rounded-lg bg-rose-50 text-rose-600"><i class="fas fa-undo text-sm"></i></span>
            </div>
            <div class="mt-2 text-2xl font-bold text-rose-700 tabular-nums">
                <span x-text="formatAmount(summary.sales_returns)">{{ $formatAmt($s['sales_returns'] ?? 0) }}</span>
            </div>
            <p class="text-xs text-gray-500 mt-1">Returned Sales Value</p>
        </div>

        <!-- Card 3: Net Sales -->
        <div class="bg-white rounded-xl border border-emerald-200/80 p-4 shadow-sm relative overflow-hidden group hover:border-emerald-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Net Sales</span>
                <span class="p-2 rounded-lg bg-emerald-50 text-emerald-600"><i class="fas fa-chart-line text-sm"></i></span>
            </div>
            <div class="mt-2 text-2xl font-bold text-emerald-800 tabular-nums">
                <span x-text="formatAmount(summary.net_sales)">{{ $formatAmt($s['net_sales'] ?? 0) }}</span>
            </div>
            <p class="text-xs text-gray-500 mt-1">Invoiced Sales - Returns</p>
        </div>

        <!-- Card 4: Net COGS -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-4 shadow-sm relative overflow-hidden group hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Net COGS</span>
                <span class="p-2 rounded-lg bg-slate-100 text-slate-600"><i class="fas fa-boxes text-sm"></i></span>
            </div>
            <div class="mt-2 text-2xl font-bold text-gray-900 tabular-nums">
                <span x-text="formatAmount(summary.net_cost)">{{ $formatAmt($s['net_cost'] ?? 0) }}</span>
            </div>
            <p class="text-xs text-gray-500 mt-1">Gross COGS - COGS Reversed</p>
        </div>

        <!-- Card 5: Gross Profit -->
        <div class="bg-white rounded-xl border border-purple-200/80 p-4 shadow-sm relative overflow-hidden group hover:border-purple-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-purple-700">Gross Profit</span>
                <span class="p-2 rounded-lg bg-purple-50 text-purple-600"><i class="fas fa-chart-bar text-sm"></i></span>
            </div>
            <div class="mt-2 text-2xl font-bold text-purple-700 tabular-nums">
                <span x-text="formatAmount(summary.gross_profit)">{{ $formatAmt($s['gross_profit'] ?? 0) }}</span>
            </div>
            <p class="text-xs text-gray-500 mt-1">Net Sales - Net COGS</p>
        </div>

        <!-- Card 6: Payment Differences -->
        <div class="bg-white rounded-xl border border-amber-200/80 p-4 shadow-sm relative overflow-hidden group hover:border-amber-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-700">Payment Differences</span>
                <span class="p-2 rounded-lg bg-amber-50 text-amber-600"><i class="fas fa-hand-holding-usd text-sm"></i></span>
            </div>
            <div class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">
                <span x-text="formatAmount(summary.payment_differences)">{{ $formatAmt($s['payment_differences'] ?? 0) }}</span>
            </div>
            <p class="text-xs text-gray-500 mt-1">Settlement Shortfalls / Deductions</p>
        </div>

        <!-- Card 7: Operating Expenses & Deductions -->
        <div class="bg-white rounded-xl border border-rose-200/80 p-4 shadow-sm relative overflow-hidden group hover:border-rose-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-700">Operating Expenses</span>
                <span class="p-2 rounded-lg bg-rose-50 text-rose-600"><i class="fas fa-receipt text-sm"></i></span>
            </div>
            <div class="mt-2 text-2xl font-bold text-rose-700 tabular-nums">
                <span x-text="formatAmount(summary.operating_expenses)">{{ $formatAmt($s['operating_expenses'] ?? 0) }}</span>
            </div>
            <div class="mt-2 pt-2 border-t border-rose-100 flex flex-wrap gap-1 text-[11px]">
                <template x-if="parseFloat(summary.commissions_expenses || 0) > 0">
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200" title="Sales Commissions deducted directly from trading profit">
                        <i class="fas fa-percentage mr-1 text-[9px]"></i> Comm: <span class="font-semibold ml-1" x-text="formatAmount(summary.commissions_expenses)">{{ $formatAmt($s['commissions_expenses'] ?? 0) }}</span>
                    </span>
                </template>
                <template x-if="parseFloat(summary.overhead_expenses || 0) > 0">
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-50 text-slate-700 border border-slate-200" title="General Store Overhead (Rent, Utilities, Supplies)">
                        <i class="fas fa-store mr-1 text-[9px]"></i> Overhead: <span class="font-semibold ml-1" x-text="formatAmount(summary.overhead_expenses)">{{ $formatAmt($s['overhead_expenses'] ?? 0) }}</span>
                    </span>
                </template>
                <template x-if="parseFloat(summary.salaries_expenses || 0) > 0">
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200" :title="summary.salaries_included ? 'Staff Salaries included in operating net profit' : 'Fixed Salaries excluded from daily margin to prevent payroll spike'">
                        <i class="fas fa-users mr-1 text-[9px]"></i> Salaries: <span class="font-semibold ml-1" x-text="formatAmount(summary.salaries_expenses)">{{ $formatAmt($s['salaries_expenses'] ?? 0) }}</span>
                        <span x-show="!summary.salaries_included" class="text-[9px] text-blue-500 ml-1">(Excluded)</span>
                    </span>
                </template>
                <template x-if="!parseFloat(summary.commissions_expenses || 0) && !parseFloat(summary.overhead_expenses || 0) && !parseFloat(summary.salaries_expenses || 0)">
                    <span class="text-xs text-gray-500">Store Overhead & Direct Expenses</span>
                </template>
            </div>
        </div>

        <!-- Card 8: Net Profit (Highlight) -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 text-white rounded-xl p-4 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-100" x-text="summary.salaries_included ? 'Operating Net Profit' : 'Net Profit'">Net Profit</span>
                    <template x-if="!summary.salaries_included && (filters.period === 'daily' || filters.period === 'yesterday')">
                        <span class="block text-[10px] text-emerald-200 font-normal">Sales Contribution Margin</span>
                    </template>
                </div>
                <span class="p-2 rounded-lg bg-white/20 text-white"><i class="fas fa-chart-line text-sm"></i></span>
            </div>
            <div class="mt-2 text-2xl font-bold text-white tabular-nums">
                <span x-text="formatAmount(summary.net_profit)">{{ $formatAmt($s['net_profit'] ?? 0) }}</span>
            </div>
            <div class="mt-1 flex items-center justify-between text-xs text-emerald-100 font-medium">
                <template x-if="summary.salaries_included">
                    <span class="text-[11px]" title="Gross Profit - Payment Differences - Commissions">Sales Margin: <span class="font-bold underline" x-text="formatAmount(summary.sales_margin)">{{ $formatAmt($s['sales_margin'] ?? 0) }}</span></span>
                </template>
                <template x-if="!summary.salaries_included">
                    <span title="Trading Gross Profit minus direct selling deductions">Net Margin:</span>
                </template>
                <span class="bg-white/20 px-1.5 py-0.5 rounded font-bold" x-text="(summary.profit_margin || 0) + '%'">{{ number_format((float)($s['profit_margin'] ?? 0), 1) }}%</span>
            </div>
        </div>
    </div>

    <!-- Secondary Metrics Row (COGS, Discounts, Rounding, Orders, Quantity) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 lg:grid-cols-6 gap-3 mb-6">
        <!-- Card: Gross COGS -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-slate-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Gross COGS</span>
                <span class="p-1.5 rounded-lg bg-slate-100 text-slate-600"><i class="fas fa-shopping-cart text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-gray-900 tabular-nums">
                <span x-text="formatAmount(summary.gross_cost)">{{ $formatAmt($s['gross_cost'] ?? 0) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Total Sold Goods Cost</p>
        </div>
        <!-- Card: Total Discount -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-amber-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Discount</span>
                <span class="p-1.5 rounded-lg bg-amber-50 text-amber-600"><i class="fas fa-percent text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-amber-700 tabular-nums">
                <span x-text="formatAmount(summary.total_discount)">{{ $formatAmt($s['total_discount'] ?? 0) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Item & Order Discounts</p>
        </div>

        <!-- Card: Coupon Discount -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-rose-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Coupon Discount</span>
                <span class="p-1.5 rounded-lg bg-rose-50 text-rose-600"><i class="fas fa-ticket-alt text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-rose-700 tabular-nums">
                <span x-text="formatAmount(summary.coupon_discount)">{{ $formatAmt($s['coupon_discount'] ?? 0) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Order Coupons Applied</p>
        </div>

        <!-- Card: Round Off -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-indigo-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Round Off</span>
                <span class="p-1.5 rounded-lg bg-indigo-50 text-indigo-600"><i class="fas fa-calculator text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-indigo-700 tabular-nums">
                <span x-text="formatAmount(summary.round_off)">{{ $formatAmt($s['round_off'] ?? 0) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Rounding Adjustment</p>
        </div>

        <!-- Card: Total Orders -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-sky-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Orders</span>
                <span class="p-1.5 rounded-lg bg-sky-50 text-sky-600"><i class="fas fa-receipt text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-gray-900 tabular-nums">
                <span x-text="summary.total_orders || 0">{{ number_format($s['total_orders'] ?? 0) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Completed Sales Count</p>
        </div>

        <!-- Card: Sold Quantity -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-cyan-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Sold Quantity</span>
                <span class="p-1.5 rounded-lg bg-cyan-50 text-cyan-600"><i class="fas fa-boxes text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-gray-900 tabular-nums">
                <span x-text="summary.sold_quantity || 0">{{ number_format((float)($s['sold_quantity'] ?? 0), 2) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Net Sold Quantity</p>
        </div>
    </div>

    <!-- Section 2: Returns & Refunds Summary (6 Metric Cards - Always Full Range Totals) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
        <!-- Return Card 1: Sales Returns -->
        <div class="bg-white rounded-xl border border-rose-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-rose-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Sales Returns</span>
                <span class="p-1.5 rounded-lg bg-rose-50 text-rose-600"><i class="fas fa-undo text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-lg font-bold text-rose-700 tabular-nums">
                <span x-text="formatAmount(summary.sales_returns)">{{ $formatAmt($s['sales_returns'] ?? 0) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Gross Return Value</p>
        </div>

        <!-- Return Card 2: Returned Qty -->
        <div class="bg-white rounded-xl border border-rose-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-rose-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Returned Qty</span>
                <span class="p-1.5 rounded-lg bg-rose-50 text-rose-600"><i class="fas fa-box-open text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-lg font-bold text-gray-900 tabular-nums">
                <span x-text="summary.return_quantity || 0">{{ number_format((float)($s['returned_quantity'] ?? 0), 2) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Total Units Returned</p>
        </div>

        <!-- Return Card 3: COGS Reversed -->
        <div class="bg-white rounded-xl border border-emerald-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-emerald-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">COGS Reversed</span>
                <span class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600"><i class="fas fa-sync-alt text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-lg font-bold text-emerald-700 tabular-nums">
                <span x-text="formatAmount(summary.cogs_reversed)">{{ $formatAmt($s['cogs_reversed'] ?? 0) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Inventory Cost Restored</p>
        </div>

        <!-- Return Card 4: Refund Paid -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-amber-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-700">Refund Paid</span>
                <span class="p-1.5 rounded-lg bg-amber-50 text-amber-600"><i class="fas fa-hand-holding-usd text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-lg font-bold text-amber-700 tabular-nums">
                <span x-text="formatAmount(summary.refunded_paid)">{{ $formatAmt($s['refunded_paid'] ?? 0) }}</span>
            </div>
            <template x-if="parseFloat(summary.adjust_due || 0) > 0">
                <p class="text-[10px] text-indigo-600 font-medium mt-0.5" title="Due invoices adjusted without cash outflow">Due Adj: <span x-text="formatAmount(summary.adjust_due)">{{ $formatAmt($s['adjust_due'] ?? 0) }}</span></p>
            </template>
            <template x-if="!parseFloat(summary.adjust_due || 0)">
                <p class="text-[10px] text-gray-500 mt-0.5">Cash/Bank Refund Outflow</p>
            </template>
        </div>

        <!-- Return Card 5: Store Credit Issued -->
        <div class="bg-white rounded-xl border border-gray-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-purple-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-700">Store Credit</span>
                <span class="p-1.5 rounded-lg bg-purple-50 text-purple-600"><i class="fas fa-wallet text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-lg font-bold text-purple-700 tabular-nums">
                <span x-text="formatAmount(summary.store_credit)">{{ $formatAmt($s['store_credit'] ?? 0) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Customer Balance Issued</p>
        </div>

        <!-- Return Card 6: Return Profit Impact -->
        <div class="bg-white rounded-xl border border-rose-200/80 p-3.5 shadow-sm relative overflow-hidden group hover:border-rose-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Return Profit Impact</span>
                <span class="p-1.5 rounded-lg bg-rose-50 text-rose-600"><i class="fas fa-chart-line text-xs"></i></span>
            </div>
            <div class="mt-1.5 text-lg font-bold text-rose-700 tabular-nums">
                <span x-text="formatAmount(summary.return_profit_impact)">{{ $formatAmt($s['return_profit_impact'] ?? 0) }}</span>
            </div>
            <p class="text-[10px] text-gray-500 mt-0.5">Net Profit Adjustment</p>
        </div>
    </div>

    <!-- Section 3: Profit Line Item Breakdown (Paginated: 10 per page) -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-200/80 mb-6">
        <div class="p-4 border-b border-gray-200 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-base font-bold text-gray-900 flex items-center">
                <i class="fas fa-list-alt text-emerald-500 mr-2"></i> Profit Line Item Breakdown
            </h2>
            <div class="text-xs text-gray-500" 
                 x-show="(ajaxLoaded ? (pagination.total > 0) : {{ (isset($report->pagination['total']) && $report->pagination['total'] > 0) ? 'true' : 'false' }})">
                <span>Showing <span class="font-semibold text-gray-700" x-text="pagination.from || 0">{{ $report->pagination['from'] ?? 0 }}</span> to <span class="font-semibold text-gray-700" x-text="pagination.to || 0">{{ $report->pagination['to'] ?? 0 }}</span> of <span class="font-semibold text-gray-700" x-text="pagination.total">{{ $report->pagination['total'] ?? 0 }}</span> items (10 per page)</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order No</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Qty</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Unit Cost</th>
                        <th class="px-4 py-3 text-right text-purple-600 font-semibold uppercase">P.Item Disc</th>
                        <th class="px-4 py-3 text-right text-indigo-600 font-semibold uppercase">P.Ord Disc</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                        <th class="px-4 py-3 text-right text-amber-600 font-semibold uppercase">Item Disc</th>
                        <th class="px-4 py-3 text-right text-rose-600 font-semibold uppercase">Order Disc</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Net Sales ({{ $currency }})</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Cost ({{ $currency }})</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Profit ({{ $currency }})</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Margin %</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-xs">
                    <!-- SSR Rows -->
                    @forelse($report->items as $item)
                        <tr class="hover:bg-gray-50/80 transition" x-show="!ajaxLoaded">
                            <td class="px-4 py-3 font-semibold">
                                <a href="{{ url('/sales-orders/' . $item->orderId) }}" class="text-emerald-600 hover:text-emerald-800 hover:underline inline-flex items-center">
                                    {{ $item->orderNumber }}
                                </a>
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $item->productName }}</td>
                            <td class="px-4 py-3 text-right font-medium">{{ number_format($item->quantity, 2) }}</td>
                            <td class="px-4 py-3 text-right text-gray-600">{{ $formatAmt($item->unitCost) }}</td>
                            <td class="px-4 py-3 text-right text-purple-600 font-medium">{{ $formatAmt($item->purItemDiscount) }}</td>
                            <td class="px-4 py-3 text-right text-indigo-600 font-medium">{{ $formatAmt($item->purOrderDiscount) }}</td>
                            <td class="px-4 py-3 text-right text-gray-600">{{ $formatAmt($item->unitPrice) }}</td>
                            <td class="px-4 py-3 text-right text-amber-600">{{ $formatAmt($item->itemDiscount) }}</td>
                            <td class="px-4 py-3 text-right text-rose-600">{{ $formatAmt($item->orderDiscount) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ $formatAmt($item->netSales) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-700">{{ $formatAmt($item->totalCost) }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $item->profit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $formatAmt($item->profit) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-700">{{ number_format($item->profitMargin, 2) }}%</td>
                        </tr>
                    @empty
                        <tr x-show="!ajaxLoaded">
                            <td colspan="13" class="px-4 py-12 text-center text-gray-400">
                                <i class="fas fa-inbox text-3xl mb-2 block"></i>
                                No completed sales found for the selected period or filters.
                            </td>
                        </tr>
                    @endforelse

                    <!-- AJAX Rendered Rows -->
                    <template x-for="(item, index) in items" :key="'item_' + (item.order_id || index)">
                        <tr class="hover:bg-gray-50/80 transition" x-show="ajaxLoaded" style="display: none;">
                            <td class="px-4 py-3 font-semibold">
                                <a :href="'/sales-orders/' + item.order_id" class="text-emerald-600 hover:text-emerald-800 hover:underline inline-flex items-center" x-text="item.order_number"></a>
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900" x-text="item.product_name"></td>
                            <td class="px-4 py-3 text-right font-medium" x-text="item.quantity"></td>
                            <td class="px-4 py-3 text-right text-gray-600" x-text="formatAmount(item.unit_cost)"></td>
                            <td class="px-4 py-3 text-right text-purple-600 font-medium" x-text="formatAmount(item.pur_item_discount)"></td>
                            <td class="px-4 py-3 text-right text-indigo-600 font-medium" x-text="formatAmount(item.pur_order_discount)"></td>
                            <td class="px-4 py-3 text-right text-gray-600" x-text="formatAmount(item.unit_price)"></td>
                            <td class="px-4 py-3 text-right text-amber-600" x-text="formatAmount(item.item_discount)"></td>
                            <td class="px-4 py-3 text-right text-rose-600" x-text="formatAmount(item.order_discount)"></td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900" x-text="formatAmount(item.net_sales)"></td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-700" x-text="formatAmount(item.total_cost)"></td>
                            <td class="px-4 py-3 text-right font-bold" :class="item.profit >= 0 ? 'text-emerald-600' : 'text-rose-600'" x-text="formatAmount(item.profit)"></td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-700" x-text="item.profit_margin + '%'"></td>
                        </tr>
                    </template>

                    <!-- AJAX Empty State -->
                    <tr x-show="ajaxLoaded && items.length === 0" style="display: none;">
                        <td colspan="13" class="px-4 py-12 text-center text-gray-400">
                            <i class="fas fa-inbox text-3xl mb-2 block"></i>
                            No completed sales found for the selected period or filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Profit Items Pagination Controls -->
        <div class="p-4 border-t border-gray-200 flex items-center justify-between" 
             x-show="(ajaxLoaded ? (pagination && pagination.last_page > 1) : {{ (isset($report->pagination['last_page']) && $report->pagination['last_page'] > 1) ? 'true' : 'false' }})"
             style="{{ (!isset($report->pagination['last_page']) || $report->pagination['last_page'] <= 1) ? 'display: none;' : '' }}">
            <div class="text-xs text-gray-500">
                Showing <span x-text="pagination.from">{{ $report->pagination['from'] ?? 1 }}</span> to <span x-text="pagination.to">{{ $report->pagination['to'] ?? 1 }}</span> of <span x-text="pagination.total">{{ $report->pagination['total'] ?? 0 }}</span> items
            </div>
            <div class="flex items-center gap-2">
                <button type="button" 
                        @click="changeItemPage(currentPage - 1)" 
                        :disabled="currentPage <= 1"
                        class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs font-semibold rounded-lg hover:bg-gray-200 disabled:opacity-50 transition">
                    <i class="fas fa-chevron-left mr-1"></i> Previous
                </button>
                <span class="text-xs text-gray-600 font-semibold px-2">
                    Page <span x-text="currentPage">{{ $report->pagination['current_page'] ?? 1 }}</span> of <span x-text="pagination.last_page">{{ $report->pagination['last_page'] ?? 1 }}</span>
                </span>
                <button type="button" 
                        @click="changeItemPage(currentPage + 1)" 
                        :disabled="currentPage >= pagination.last_page"
                        class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs font-semibold rounded-lg hover:bg-gray-200 disabled:opacity-50 transition">
                    Next <i class="fas fa-chevron-right ml-1"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Section 4: Return & Refund Breakdown Table Card (Paginated: 10 per page) -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-200/80 mb-6">
        <div class="p-4 border-b border-gray-200 bg-rose-50/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-base font-bold text-gray-900 flex items-center">
                <i class="fas fa-undo text-rose-500 mr-2"></i> Return & Refund Breakdown
            </h2>
            <div class="text-xs text-gray-500 font-medium" 
                 x-show="(ajaxLoaded ? (returnPagination.total > 0) : {{ (isset($report->returnPagination['total']) && $report->returnPagination['total'] > 0) ? 'true' : 'false' }})">
                <span>Showing <span class="font-semibold text-gray-700" x-text="returnPagination.from || 0">{{ $report->returnPagination['from'] ?? 0 }}</span> to <span class="font-semibold text-gray-700" x-text="returnPagination.to || 0">{{ $report->returnPagination['to'] ?? 0 }}</span> of <span class="font-semibold text-gray-700" x-text="returnPagination.total">{{ $report->returnPagination['total'] ?? 0 }}</span> returned item(s) (10 per page)</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Return No</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invoice No</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Return Qty</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Original Price</th>
                        <th class="px-4 py-3 text-right text-amber-600 font-semibold uppercase">Return Disc</th>
                        <th class="px-4 py-3 text-right text-rose-600 font-semibold uppercase">Net Return ({{ $currency }})</th>
                        <th class="px-4 py-3 text-right text-emerald-600 font-semibold uppercase">COGS Reversed ({{ $currency }})</th>
                        <th class="px-4 py-3 text-right text-gray-700 font-semibold uppercase">Profit Impact ({{ $currency }})</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Settlement Method</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-xs">
                    <!-- SSR Return Rows -->
                    @forelse($report->returnItems as $rItem)
                        <tr class="hover:bg-rose-50/30 transition" x-show="!ajaxLoaded">
                            <td class="px-4 py-3 font-semibold">
                                <a href="{{ url('/returns/' . $rItem->returnId) }}" class="text-rose-600 hover:text-rose-800 hover:underline inline-flex items-center">
                                    {{ $rItem->returnNumber }}
                                </a>
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-700">
                                <a href="{{ url('/sales-orders/' . $rItem->orderId) }}" class="text-emerald-600 hover:text-emerald-800 hover:underline">
                                    {{ $rItem->orderNumber }}
                                </a>
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $rItem->customerName }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $rItem->productName }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-600">{{ number_format($rItem->returnQuantity, 2) }}</td>
                            <td class="px-4 py-3 text-right text-gray-600">{{ $formatAmt($rItem->unitPrice) }}</td>
                            <td class="px-4 py-3 text-right text-amber-600">{{ $formatAmt($rItem->itemDiscount) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-700">{{ $formatAmt($rItem->netReturn) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-emerald-700">{{ $formatAmt($rItem->cogsReversed) }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $rItem->profitImpact < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $formatAmt($rItem->profitImpact) }}
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-700">
                                <span class="px-2 py-0.5 rounded-md bg-gray-100 border border-gray-200 text-gray-800 font-semibold text-[11px]">{{ $rItem->settlementMethod }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr x-show="!ajaxLoaded">
                            <td colspan="11" class="px-4 py-8 text-center text-gray-400">
                                <i class="fas fa-check-circle text-2xl mb-1.5 block text-gray-300"></i>
                                No product returns recorded for the selected period or filters.
                            </td>
                        </tr>
                    @endforelse

                    <!-- AJAX Rendered Return Rows -->
                    <template x-for="(rItem, index) in returnItems" :key="'return_' + (rItem.return_id || index)">
                        <tr class="hover:bg-rose-50/30 transition" x-show="ajaxLoaded" style="display: none;">
                            <td class="px-4 py-3 font-semibold">
                                <a :href="'/returns/' + rItem.return_id" class="text-rose-600 hover:text-rose-800 hover:underline inline-flex items-center" x-text="rItem.return_number"></a>
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-700">
                                <a :href="'/sales-orders/' + rItem.order_id" class="text-emerald-600 hover:text-emerald-800 hover:underline" x-text="rItem.order_number"></a>
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900" x-text="rItem.customer_name"></td>
                            <td class="px-4 py-3 font-medium text-gray-900" x-text="rItem.product_name"></td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-600" x-text="rItem.return_quantity"></td>
                            <td class="px-4 py-3 text-right text-gray-600" x-text="formatAmount(rItem.unit_price)"></td>
                            <td class="px-4 py-3 text-right text-amber-600" x-text="formatAmount(rItem.item_discount)"></td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-700" x-text="formatAmount(rItem.net_return)"></td>
                            <td class="px-4 py-3 text-right font-semibold text-emerald-700" x-text="formatAmount(rItem.cogs_reversed)"></td>
                            <td class="px-4 py-3 text-right font-bold" :class="rItem.profit_impact < 0 ? 'text-rose-600' : 'text-emerald-600'" x-text="formatAmount(rItem.profit_impact)"></td>
                            <td class="px-4 py-3 font-medium text-gray-700">
                                <span class="px-2 py-0.5 rounded-md bg-gray-100 border border-gray-200 text-gray-800 font-semibold text-[11px]" x-text="rItem.settlement_method"></span>
                            </td>
                        </tr>
                    </template>

                    <!-- AJAX Return Empty State -->
                    <tr x-show="ajaxLoaded && returnItems.length === 0" style="display: none;">
                        <td colspan="11" class="px-4 py-8 text-center text-gray-400">
                            <i class="fas fa-check-circle text-2xl mb-1.5 block text-gray-300"></i>
                            No product returns recorded for the selected period or filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Return Items Pagination Controls -->
        <div class="p-4 border-t border-gray-200 flex items-center justify-between bg-rose-50/10" 
             x-show="(ajaxLoaded ? (returnPagination && returnPagination.last_page > 1) : {{ (isset($report->returnPagination['last_page']) && $report->returnPagination['last_page'] > 1) ? 'true' : 'false' }})"
             style="{{ (!isset($report->returnPagination['last_page']) || $report->returnPagination['last_page'] <= 1) ? 'display: none;' : '' }}">
            <div class="text-xs text-gray-500">
                Showing <span x-text="returnPagination.from">{{ $report->returnPagination['from'] ?? 1 }}</span> to <span x-text="returnPagination.to">{{ $report->returnPagination['to'] ?? 1 }}</span> of <span x-text="returnPagination.total">{{ $report->returnPagination['total'] ?? 0 }}</span> returned items
            </div>
            <div class="flex items-center gap-2">
                <button type="button" 
                        @click="changeReturnPage(returnCurrentPage - 1)" 
                        :disabled="returnCurrentPage <= 1"
                        class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs font-semibold rounded-lg hover:bg-gray-200 disabled:opacity-50 transition">
                    <i class="fas fa-chevron-left mr-1"></i> Previous
                </button>
                <span class="text-xs text-gray-600 font-semibold px-2">
                    Page <span x-text="returnCurrentPage">{{ $report->returnPagination['current_page'] ?? 1 }}</span> of <span x-text="returnPagination.last_page">{{ $report->returnPagination['last_page'] ?? 1 }}</span>
                </span>
                <button type="button" 
                        @click="changeReturnPage(returnCurrentPage + 1)" 
                        :disabled="returnCurrentPage >= returnPagination.last_page"
                        class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs font-semibold rounded-lg hover:bg-gray-200 disabled:opacity-50 transition">
                    Next <i class="fas fa-chevron-right ml-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>

@include('reports.partials.manager-pin')
@endsection
