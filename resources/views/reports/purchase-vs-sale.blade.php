@extends('layouts.app')

@section('title', 'Purchase vs Sale Comparison')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-teal-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Purchase vs Sale</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-balance-scale text-teal-600 mr-3"></i>
                Purchase vs Sale Comparison
            </h1>
            <p class="text-sm text-gray-600 mt-1">Cross-sectional analysis of inventory procurement vs sales volume and trade margin.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.purchase-vs-sale.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.purchase-vs-sale.export-pdf', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-print mr-2"></i>Print
            </button>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <!-- Total Purchases -->
        <div class="bg-gradient-to-br from-indigo-600 to-blue-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-100 mb-1">Purchased (Qty / Spend)</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_qty_purchased'] ?? 0, 2) }} <span class="text-xs font-normal">Units</span></p>
                    <p class="text-xs text-indigo-100 mt-1 opacity-90">{{ number_format($summary['total_amount_purchased'] ?? 0, 2) }} {{ $currency }}</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-shopping-cart text-2xl text-indigo-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Sales -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Sold (Qty / Revenue)</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_qty_sold'] ?? 0, 2) }} <span class="text-xs font-normal">Units</span></p>
                    <p class="text-xs text-emerald-100 mt-1 opacity-90">{{ number_format($summary['total_amount_sold'] ?? 0, 2) }} {{ $currency }}</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-cash-register text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Trade Margin -->
        <div class="bg-gradient-to-br from-purple-600 to-violet-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Gross Trade Margin</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_trade_margin'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency }}</span></p>
                    <p class="text-xs text-purple-100 mt-1 opacity-90">Sale minus Purchase Value</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-chart-line text-2xl text-purple-100"></i>
                </div>
            </div>
        </div>

        <!-- Margin Percentage -->
        <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Trade Margin %</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_margin_pct'] ?? 0, 2) }}%</p>
                    <p class="text-xs text-amber-100 mt-1 opacity-90">Across {{ $summary['total_products'] ?? 0 }} products</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-percentage text-2xl text-amber-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.purchase-vs-sale') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <!-- Period -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Time Period</label>
                    <select name="period" id="period" onchange="toggleCustomDates(this.value)" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 text-sm">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Daily (Today)</option>
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>This Week</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>This Month</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <!-- Date From -->
                <div id="dateFromContainer" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 text-sm">
                </div>

                <!-- Date To -->
                <div id="dateToContainer" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 text-sm">
                </div>

                <!-- Search -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search Product</label>
                    <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search product name or SKU..."
                        class="w-full rounded-xl border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 text-sm">
                </div>
            </div>

            <!-- Submit -->
            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                <div class="text-xs text-gray-500">
                    Period: <strong>{{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }}</strong> to <strong>{{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</strong>
                </div>
                <div class="flex items-center space-x-2">
                    <a href="{{ route('reports.purchase-vs-sale') }}" class="px-4 py-2 border border-gray-300 rounded-xl text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">Reset</a>
                    <button type="submit" class="px-6 py-2 bg-teal-600 text-white rounded-xl hover:bg-teal-700 text-sm font-semibold shadow-sm">
                        <i class="fas fa-filter mr-1.5"></i>Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Comparison Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-bold text-gray-900">Product Procurement & Sales Matrix</h2>
            <div class="text-xs font-semibold text-gray-500">
                Total Products: {{ count($comparisonData) }}
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-indigo-700 uppercase tracking-wider">Purchased Qty</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-emerald-700 uppercase tracking-wider">Sold Qty</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Qty Variance</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-indigo-700 uppercase tracking-wider">Purchase Value</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-emerald-700 uppercase tracking-wider">Sale Revenue</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-purple-700 uppercase tracking-wider">Trade Margin</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-amber-700 uppercase tracking-wider">Margin %</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($comparisonData as $row)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-5 py-4 whitespace-nowrap">
                            <div class="font-bold text-gray-900 text-sm">
                                <a href="{{ route('reports.product.show', $row->product_id) }}" class="hover:text-teal-600">{{ $row->product_name }}</a>
                            </div>
                            <div class="text-xs text-gray-500 font-mono">{{ $row->sku ?? 'No SKU' }}</div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-semibold text-indigo-700">
                            {{ number_format($row->qty_purchased, 2) }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-semibold text-emerald-700">
                            {{ number_format($row->qty_sold, 2) }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold {{ $row->qty_variance >= 0 ? 'text-blue-600' : 'text-rose-600' }}">
                            {{ number_format($row->qty_variance, 2) }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                            {{ number_format($row->amount_purchased, 2) }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-emerald-700">
                            {{ number_format($row->amount_sold, 2) }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-purple-700">
                            {{ number_format($row->trade_margin, 2) }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold {{ $row->margin_pct >= 0 ? 'text-amber-700' : 'text-rose-700' }}">
                            {{ number_format($row->margin_pct, 2) }}%
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                            No procurement or sales transactions recorded during this period.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleCustomDates(val) {
    document.getElementById('dateFromContainer').style.display = val === 'custom' ? 'block' : 'none';
    document.getElementById('dateToContainer').style.display = val === 'custom' ? 'block' : 'none';
}
</script>
@endsection
