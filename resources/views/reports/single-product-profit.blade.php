@extends('layouts.app')

@section('title', 'Single Product Profit Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumbs & Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-emerald-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Single Product Profit</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-coins text-emerald-600 mr-3"></i>
                Single Product Profit Analysis
            </h1>
            <p class="text-sm text-gray-600 mt-1">Item-by-item profit breakdown, gross margins, and cost analysis across sales orders.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.single-product-profit.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.single-product-profit.export-pdf', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            @unless($pinVerified ?? false)
                <button type="button" onclick="showPinModal()" class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                    <i class="fas fa-lock mr-2"></i>Unlock Profit
                </button>
            @endunless
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.single-product-profit') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Time Period -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Time Period</label>
                    <select name="period" id="period" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Today</option>
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>This Week</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>This Month</option>
                        <option value="yearly" {{ $period === 'yearly' ? 'selected' : '' }}>This Year</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <!-- Warehouse / Branch -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Warehouse / Branch</label>
                    <select name="warehouse_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string)$warehouseId === (string)$wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Category</label>
                    <select name="category_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string)$categoryId === (string)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sort By -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Sort By</label>
                    <select name="sort_by" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="profit" {{ $sortBy === 'profit' ? 'selected' : '' }}>Total Profit</option>
                        <option value="revenue" {{ $sortBy === 'revenue' ? 'selected' : '' }}>Total Revenue</option>
                        <option value="quantity" {{ $sortBy === 'quantity' ? 'selected' : '' }}>Quantity Sold</option>
                        <option value="margin" {{ $sortBy === 'margin' ? 'selected' : '' }}>Profit Margin %</option>
                        <option value="name" {{ $sortBy === 'name' ? 'selected' : '' }}>Product Name</option>
                    </select>
                </div>

                <!-- Direction -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Direction</label>
                    <select name="direction" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="desc" {{ $direction === 'desc' ? 'selected' : '' }}>Highest to Lowest</option>
                        <option value="asc" {{ $direction === 'asc' ? 'selected' : '' }}>Lowest to Highest</option>
                    </select>
                </div>

                <!-- Per Page -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Items Per Page</label>
                    <select name="per_page" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="25" {{ request('per_page', 25) == 25 ? 'selected' : '' }}>25 Items</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 Items</option>
                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100 Items</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Dates, Search & Submit -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 pt-2 border-t border-gray-100">
                <div id="dateFromContainer" class="lg:col-span-1" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                </div>
                <div id="dateToContainer" class="lg:col-span-1" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                </div>
                <div class="lg:col-span-3">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search Product / SKU</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Filter by product name or SKU..."
                            class="w-full pl-9 rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                    </div>
                </div>
                <div class="flex items-end space-x-2 lg:col-span-1">
                    <a href="{{ route('reports.single-product-profit') }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Total Profit -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Total Realized Profit</p>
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
                    <p class="text-xs text-emerald-100 mt-1.5 font-semibold">
                        @if($pinVerified ?? false)
                            <i class="fas fa-percentage mr-1"></i>{{ number_format($profitMargin, 2) }}% overall margin
                        @else
                            <i class="fas fa-percentage mr-1"></i>****% margin
                        @endif
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-coins text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Total Gross Revenue</p>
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
                    <p class="text-xs text-blue-100 mt-1.5 opacity-90"><i class="fas fa-receipt mr-1"></i>{{ number_format($totalSaleLines) }} item sale lines</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-wallet text-2xl text-blue-100"></i>
                </div>
            </div>
        </div>

        <!-- Total COGS -->
        <div class="bg-gradient-to-br from-rose-600 to-red-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-100 mb-1">Total COGS (Product Cost)</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalCogs, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-rose-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-rose-100 mt-1.5 opacity-90"><i class="fas fa-boxes mr-1"></i>{{ number_format($totalQuantity, 2) }} units sold</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-box-open text-2xl text-rose-100"></i>
                </div>
            </div>
        </div>

        <!-- Unique Products Count -->
        <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Products Sold</p>
                    <p class="text-2xl font-extrabold">{{ number_format($totalProducts) }} <span class="text-xs font-normal">SKUs</span></p>
                    <p class="text-xs text-amber-100 mt-1.5 opacity-90"><i class="fas fa-cubes mr-1"></i>Active revenue contributors</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-layer-group text-2xl text-amber-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Filter Info Banner -->
    <div class="bg-emerald-50/70 border border-emerald-200 p-4 mb-6 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-sm">
        <div class="flex items-center text-emerald-900 font-medium">
            <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center mr-3 flex-shrink-0">
                <i class="fas fa-calendar-check text-sm"></i>
            </div>
            <div>
                <span>Selected Period:</span>
                <span class="font-bold ml-1 text-emerald-950">{{ ucfirst($period) }}</span>
                <span class="text-emerald-700 ml-1">({{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }})</span>
            </div>
        </div>
        <div class="flex items-center space-x-2 text-xs font-semibold text-gray-600">
            <span class="px-2.5 py-1 bg-white border border-gray-200 rounded-lg">Sorted: {{ ucfirst($sortBy) }} ({{ strtoupper($direction) }})</span>
            <span class="px-2.5 py-1 bg-white border border-gray-200 rounded-lg">Showing: {{ $productProfits->total() }} Products</span>
        </div>
    </div>

    <!-- Profit Table Container -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Profit Breakdown by Product</h2>
                <p class="text-xs text-gray-500">Click 'View Sales' to inspect individual invoices and sale margins for any product</p>
            </div>
            <div class="text-xs font-semibold text-gray-500">
                Showing {{ $productProfits->firstItem() ?? 0 }} - {{ $productProfits->lastItem() ?? 0 }} of {{ $productProfits->total() }} items
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Category</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Qty Sold</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Sale Lines</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Revenue</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">COGS</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total Profit</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Avg / Sale</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Margin</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($productProfits as $row)
                        @php
                            $margin = (float)($row->profit_margin ?? 0);
                            $detailParams = request()->only(['period', 'date_from', 'date_to', 'warehouse_id']);
                            $detailQuery = http_build_query($detailParams);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-sm hover:text-emerald-600">
                                    <a href="{{ route('reports.single-product-profit.show', $row->product_id) }}{{ $detailQuery ? '?' . $detailQuery : '' }}">{{ $row->product_name }}</a>
                                </div>
                                <div class="text-xs text-gray-500 font-mono">{{ $row->sku ?? 'No SKU' }}</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                                <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-xs rounded-md">{{ $row->category_name ?? 'Uncategorized' }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-900">
                                {{ number_format($row->total_quantity_sold, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700 font-medium">
                                {{ number_format($row->sale_count) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-blue-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($row->total_revenue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-rose-600 font-medium">
                                @if($pinVerified ?? false)
                                    {{ number_format($row->total_cogs, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-emerald-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($row->total_profit, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs text-gray-700 font-medium">
                                @if($pinVerified ?? false)
                                    {{ number_format((float)($row->avg_profit_per_sale ?? 0), 2) }}
                                @else
                                    <span class="blur-sm select-none">****</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold">
                                @if($pinVerified ?? false)
                                    <span class="{{ $margin >= 30 ? 'text-emerald-600' : ($margin >= 15 ? 'text-blue-600' : 'text-amber-600') }}">
                                        {{ number_format($margin, 1) }}%
                                    </span>
                                @else
                                    <span class="blur-sm select-none">****</span>%
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                <a href="{{ route('reports.single-product-profit.show', $row->product_id) }}{{ $detailQuery ? '?' . $detailQuery : '' }}"
                                   class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-emerald-700 bg-emerald-100 hover:bg-emerald-200 rounded-xl transition-all">
                                    <i class="fas fa-search-dollar mr-1.5"></i>View Sales
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                <div class="w-16 h-16 mx-auto mb-3 bg-emerald-50 rounded-full flex items-center justify-center text-emerald-400">
                                    <i class="fas fa-coins text-2xl"></i>
                                </div>
                                <p class="text-base font-semibold text-gray-700">No Product Profit Data Found</p>
                                <p class="text-xs text-gray-500 mt-1">Try adjusting your filter criteria or date range.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($productProfits->count() > 0)
                <tfoot class="bg-slate-50 font-bold border-t-2 border-slate-200">
                    <tr>
                        <td colspan="2" class="px-5 py-4 text-sm text-gray-900 uppercase">Filtered Grand Total</td>
                        <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalQuantity, 2) }}</td>
                        <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalSaleLines) }}</td>
                        <td class="px-5 py-4 text-right text-sm text-blue-600">
                            @if($pinVerified ?? false)
                                {{ number_format($totalRevenue, 2) }} {{ $currency }}
                            @else
                                <span class="blur-sm">******</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right text-sm text-rose-600">
                            @if($pinVerified ?? false)
                                {{ number_format($totalCogs, 2) }} {{ $currency }}
                            @else
                                <span class="blur-sm">******</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right text-sm text-emerald-600">
                            @if($pinVerified ?? false)
                                {{ number_format($totalProfit, 2) }} {{ $currency }}
                            @else
                                <span class="blur-sm">******</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right text-xs text-gray-500">-</td>
                        <td class="px-5 py-4 text-right text-sm text-emerald-600">
                            @if($pinVerified ?? false)
                                {{ number_format($profitMargin, 1) }}%
                            @else
                                <span class="blur-sm">****</span>%
                            @endif
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <!-- Pagination -->
        @if($productProfits->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $productProfits->links() }}
        </div>
        @endif
    </div>
</div>

@include('reports.partials.manager-pin')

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
