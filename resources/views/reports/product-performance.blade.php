@extends('layouts.app')

@section('title', 'Product Performance & Sales Velocity Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumbs & Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-violet-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Product Performance</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-trophy text-violet-600 mr-3"></i>
                Product Performance & Sales Velocity
            </h1>
            <p class="text-sm text-gray-600 mt-1">Identify top-grossing items, margin leaders, sales velocity, and stock replenishment risks.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.product-performance.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.product-performance.export-pdf', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.product-performance') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Time Period -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Time Period</label>
                    <select name="period" id="period" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Today</option>
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>This Week</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>This Month</option>
                        <option value="yearly" {{ $period === 'yearly' ? 'selected' : '' }}>This Year</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <!-- Warehouse Filter -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Warehouse / Branch</label>
                    <select name="warehouse_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string)$warehouseId === (string)$wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Category Filter -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Category</label>
                    <select name="category_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string)$categoryId === (string)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Focus Filter -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Performance Focus</label>
                    <select name="performance_type" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                        <option value="all" {{ $performanceType === 'all' ? 'selected' : '' }}>All Sold Products</option>
                        <option value="high_margin" {{ $performanceType === 'high_margin' ? 'selected' : '' }}>High Margin (>= 30%)</option>
                        <option value="low_stock" {{ $performanceType === 'low_stock' ? 'selected' : '' }}>Low Stock Risk</option>
                    </select>
                </div>

                <!-- Sort By -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Rank By</label>
                    <select name="sort_by" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                        <option value="revenue" {{ $sortBy === 'revenue' ? 'selected' : '' }}>Total Revenue</option>
                        <option value="quantity" {{ $sortBy === 'quantity' ? 'selected' : '' }}>Quantity Sold</option>
                        <option value="profit" {{ $sortBy === 'profit' ? 'selected' : '' }}>Gross Profit</option>
                        <option value="margin" {{ $sortBy === 'margin' ? 'selected' : '' }}>Profit Margin %</option>
                        <option value="orders" {{ $sortBy === 'orders' ? 'selected' : '' }}>Times Sold / Invoices</option>
                    </select>
                </div>

                <!-- Order Direction -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Direction</label>
                    <select name="direction" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                        <option value="desc" {{ $direction === 'desc' ? 'selected' : '' }}>Top Performers (Desc)</option>
                        <option value="asc" {{ $direction === 'asc' ? 'selected' : '' }}>Low Performers (Asc)</option>
                    </select>
                </div>
            </div>

            <!-- Second Row: Custom Dates, Search & Buttons -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 pt-2 border-t border-gray-100">
                <div id="dateFromContainer" class="lg:col-span-1" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                </div>
                <div id="dateToContainer" class="lg:col-span-1" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                </div>
                <div class="lg:col-span-3">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search Product / SKU</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Filter by product name or SKU..."
                            class="w-full pl-9 rounded-xl border-gray-300 shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                    </div>
                </div>
                <div class="flex items-end space-x-2 lg:col-span-1">
                    <a href="{{ route('reports.product-performance') }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-violet-600 text-white rounded-xl hover:bg-violet-700 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Executive Summary KPI Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Top Performer Champion -->
        <div class="bg-gradient-to-br from-violet-600 to-purple-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-violet-100 mb-1">#1 Top Grossing Product</p>
                    <p class="text-xl font-extrabold truncate max-w-[200px]" title="{{ $topProduct->name ?? 'None' }}">
                        {{ $topProduct->name ?? 'N/A' }}
                    </p>
                    @if($topProduct)
                        <p class="text-xs text-violet-200 mt-1"><i class="fas fa-crown text-amber-300 mr-1"></i>Grossed {{ number_format($topProduct->rev, 2) }} {{ $currency }}</p>
                    @else
                        <p class="text-xs text-violet-200 mt-1">No sales recorded</p>
                    @endif
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-trophy text-2xl text-amber-300"></i>
                </div>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Total Sales Revenue</p>
                    <p class="text-2xl font-extrabold">{{ number_format($totalRevenue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span></p>
                    <p class="text-xs text-blue-100 mt-1.5 opacity-90"><i class="fas fa-layer-group mr-1"></i>{{ $totalProducts }} unique SKUs grossed</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-wallet text-2xl text-blue-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Profit & Margin -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Total Realized Profit</p>
                    <p class="text-2xl font-extrabold">{{ number_format($totalProfit, 2) }} <span class="text-xs font-normal">{{ $currency }}</span></p>
                    <p class="text-xs text-emerald-100 mt-1.5 font-semibold"><i class="fas fa-percentage mr-1"></i>{{ number_format($profitMargin, 2) }}% avg margin</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-coins text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Units Sold & Invoices -->
        <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Total Volume Sold</p>
                    <p class="text-2xl font-extrabold">{{ number_format($totalQuantity, 2) }} <span class="text-xs font-normal">units</span></p>
                    <p class="text-xs text-amber-100 mt-1.5 opacity-90"><i class="fas fa-receipt mr-1"></i>Across {{ number_format($totalOrders) }} invoices</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-boxes text-2xl text-amber-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Filter Info Banner -->
    <div class="bg-violet-50/70 border border-violet-200 p-4 mb-6 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-sm">
        <div class="flex items-center text-violet-900 font-medium">
            <div class="w-8 h-8 rounded-lg bg-violet-600 text-white flex items-center justify-center mr-3 flex-shrink-0">
                <i class="fas fa-chart-bar text-sm"></i>
            </div>
            <div>
                <span>Active Period:</span>
                <span class="font-bold ml-1 text-violet-950">{{ ucfirst($period) }}</span>
                <span class="text-violet-700 ml-1">({{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }})</span>
            </div>
        </div>
        <div class="flex items-center space-x-2 text-xs font-semibold text-gray-600">
            <span class="px-2.5 py-1 bg-white border border-gray-200 rounded-lg">Sorted: {{ ucfirst($sortBy) }} ({{ strtoupper($direction) }})</span>
            <span class="px-2.5 py-1 bg-white border border-gray-200 rounded-lg">Showing: {{ $performanceData->total() }} Products</span>
        </div>
    </div>

    <!-- Ranking Table Container -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Product Performance Rankings</h2>
                <p class="text-xs text-gray-500">Ranked by {{ ucfirst($sortBy) }} in {{ $direction === 'desc' ? 'descending' : 'ascending' }} order</p>
            </div>
            <div class="text-xs font-semibold text-gray-500">
                Showing {{ $performanceData->firstItem() ?? 0 }} - {{ $performanceData->lastItem() ?? 0 }} of {{ $performanceData->total() }} items
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider w-16">Rank</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Category</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Current Stock</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Qty Sold</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Revenue</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">COGS</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Gross Profit</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Margin</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Avg Price</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Orders</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($performanceData as $index => $row)
                        @php
                            $globalRank = ($performanceData->currentPage() - 1) * $performanceData->perPage() + $index + 1;
                            $margin = (float)($row->profit_margin ?? 0);
                            $stock = (float)($row->current_stock ?? 0);
                            $minStock = (float)($row->min_stock_level ?? 5);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                @if($direction === 'desc' && $globalRank === 1)
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-black bg-amber-400 text-amber-950 shadow-sm" title="Gold Champion">
                                        <i class="fas fa-crown"></i>
                                    </span>
                                @elseif($direction === 'desc' && $globalRank === 2)
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-bold bg-slate-300 text-slate-800" title="Silver Performer">
                                        2
                                    </span>
                                @elseif($direction === 'desc' && $globalRank === 3)
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-bold bg-amber-700/20 text-amber-900" title="Bronze Performer">
                                        3
                                    </span>
                                @else
                                    <span class="text-xs font-semibold text-gray-500">#{{ $globalRank }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-sm hover:text-violet-600">
                                    <a href="{{ route('reports.product.show', $row->product_id) }}">{{ $row->product_name }}</a>
                                </div>
                                <div class="text-xs text-gray-500 font-mono">{{ $row->sku ?? 'No SKU' }}</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                                <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-xs rounded-md">{{ $row->category_name ?? 'Uncategorized' }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs font-medium">
                                @if($stock <= 0)
                                    <span class="px-2 py-0.5 bg-rose-100 text-rose-700 font-bold rounded-md">Out of Stock</span>
                                @elseif($stock <= $minStock)
                                    <span class="px-2 py-0.5 bg-amber-100 text-amber-800 font-bold rounded-md" title="Low stock alert!">{{ number_format($stock) }} (Low)</span>
                                @else
                                    <span class="text-gray-900 font-semibold">{{ number_format($stock) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-900">
                                {{ number_format($row->total_quantity_sold, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-blue-600">
                                {{ number_format($row->total_revenue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-rose-600 font-medium">
                                {{ number_format($row->total_cogs, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-emerald-600">
                                {{ number_format($row->total_profit, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold">
                                <span class="{{ $margin >= 30 ? 'text-emerald-600' : ($margin >= 15 ? 'text-blue-600' : 'text-amber-600') }}">
                                    {{ number_format($margin, 1) }}%
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs text-gray-700 font-medium">
                                {{ number_format((float)($row->avg_selling_price ?? 0), 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700 font-semibold">
                                {{ number_format($row->times_sold) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-12 text-center text-gray-500">
                                <div class="w-16 h-16 mx-auto mb-3 bg-violet-50 rounded-full flex items-center justify-center text-violet-400">
                                    <i class="fas fa-trophy text-2xl"></i>
                                </div>
                                <p class="text-base font-semibold text-gray-700">No Product Performance Data</p>
                                <p class="text-xs text-gray-500 mt-1">Try adjusting the filter criteria or date range.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($performanceData->count() > 0)
                <tfoot class="bg-slate-50 font-bold border-t-2 border-slate-200">
                    <tr>
                        <td colspan="4" class="px-5 py-4 text-sm text-gray-900 uppercase">Filtered Grand Total</td>
                        <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalQuantity, 2) }}</td>
                        <td class="px-5 py-4 text-right text-sm text-blue-600">{{ number_format($totalRevenue, 2) }} {{ $currency }}</td>
                        <td class="px-5 py-4 text-right text-sm text-rose-600">{{ number_format($totalCOGS, 2) }} {{ $currency }}</td>
                        <td class="px-5 py-4 text-right text-sm text-emerald-600">{{ number_format($totalProfit, 2) }} {{ $currency }}</td>
                        <td class="px-5 py-4 text-right text-sm text-emerald-600">{{ number_format($profitMargin, 1) }}%</td>
                        <td class="px-5 py-4 text-right text-xs text-gray-500">-</td>
                        <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalOrders) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <!-- Pagination -->
        @if($performanceData->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $performanceData->links() }}
        </div>
        @endif
    </div>
</div>

<script>
document.getElementById('period')?.addEventListener('change', function() {
    const custom = this.value === 'custom';
    const df = document.getElementById('dateFromContainer');
    const dt = document.getElementById('dateToContainer');
    if (df) df.style.display = custom ? 'block' : 'none';
    if (dt) dt.style.display = custom ? 'block' : 'none';
});
</script>
@endsection
