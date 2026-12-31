@extends('layouts.app')

@section('title', 'Warehouse Stock & Inventory Valuation Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumbs & Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-amber-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Warehouse Stock Report</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-warehouse text-amber-500 mr-3"></i>
                Warehouse Stock & Inventory Valuation
            </h1>
            <p class="text-sm text-gray-600 mt-1">Multi-branch stock levels, inventory valuation at cost & retail, and safety thresholds.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.warehouse-stock.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.warehouse-stock.export', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            @unless($pinVerified ?? false)
                <button type="button" onclick="showPinModal()" class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                    <i class="fas fa-lock mr-2"></i>Unlock Valuation
                </button>
            @endunless
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.warehouse-stock') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Warehouse / Branch -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Warehouse / Branch</label>
                    <select name="warehouse_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string)$warehouseId === (string)$wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Category</label>
                    <select name="category_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string)$categoryId === (string)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Stock Status -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Stock Status</label>
                    <select name="stock_status" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="all" {{ $stockStatus === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="in_stock" {{ $stockStatus === 'in_stock' ? 'selected' : '' }}>In Stock (> 0)</option>
                        <option value="low_stock" {{ $stockStatus === 'low_stock' ? 'selected' : '' }}>Low Stock (<= Min Level)</option>
                        <option value="out_of_stock" {{ $stockStatus === 'out_of_stock' ? 'selected' : '' }}>Out of Stock (0)</option>
                    </select>
                </div>

                <!-- Sort By -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Sort By</label>
                    <select name="sort_by" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="warehouse" {{ $sortBy === 'warehouse' ? 'selected' : '' }}>Warehouse Name</option>
                        <option value="product" {{ $sortBy === 'product' ? 'selected' : '' }}>Product Name</option>
                        <option value="stock" {{ $sortBy === 'stock' ? 'selected' : '' }}>Current Stock</option>
                        <option value="cost_value" {{ $sortBy === 'cost_value' ? 'selected' : '' }}>Cost Valuation</option>
                        <option value="retail_value" {{ $sortBy === 'retail_value' ? 'selected' : '' }}>Retail Value</option>
                    </select>
                </div>

                <!-- Direction -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Direction</label>
                    <select name="direction" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="asc" {{ $direction === 'asc' ? 'selected' : '' }}>Ascending (A-Z / Low to High)</option>
                        <option value="desc" {{ $direction === 'desc' ? 'selected' : '' }}>Descending (Z-A / High to Low)</option>
                    </select>
                </div>

                <!-- Per Page -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Per Page</label>
                    <select name="per_page" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="25" {{ request('per_page', 25) == 25 ? 'selected' : '' }}>25 Items</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 Items</option>
                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100 Items</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Search & Apply -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 pt-2 border-t border-gray-100">
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search Product / SKU / Barcode</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Filter by product name, SKU, or barcode..."
                            class="w-full pl-9 rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                    </div>
                </div>
                <div class="flex items-end space-x-2 sm:col-span-1">
                    <a href="{{ route('reports.warehouse-stock') }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-amber-500 text-white rounded-xl hover:bg-amber-600 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Inventory Value at Cost -->
        <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Total Valuation (At Cost)</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalCostValue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-amber-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-amber-100 mt-1.5 opacity-90">
                        <i class="fas fa-calculator mr-1"></i>Avg unit cost: {{ number_format($avgUnitCost, 2) }} {{ $currency }}
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-coins text-2xl text-amber-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Retail Value -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Total Retail Value</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalRetailValue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-blue-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-blue-100 mt-1.5 opacity-90">
                        <i class="fas fa-chart-line mr-1"></i>Potential Profit: 
                        @if($pinVerified ?? false)
                            {{ number_format($potentialProfit, 2) }} {{ $currency }}
                        @else
                            <span class="blur-sm select-none">******</span>
                        @endif
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-tags text-2xl text-blue-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Stock Volume -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Total Units on Hand</p>
                    <p class="text-2xl font-extrabold">{{ number_format($totalStock, 2) }} <span class="text-xs font-normal">units</span></p>
                    <p class="text-xs text-emerald-100 mt-1.5 opacity-90">
                        <i class="fas fa-arrow-down mr-1"></i>In: {{ number_format($totalInflow, 2) }} | <i class="fas fa-arrow-up mr-1"></i>Out: {{ number_format($totalOutflow, 2) }}
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-cubes text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Stock Health -->
        <div class="bg-gradient-to-br from-purple-600 to-violet-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Stock Health Status</p>
                    <p class="text-2xl font-extrabold">{{ number_format($inStockCount) }} <span class="text-xs font-normal">In-Stock</span></p>
                    <p class="text-xs text-purple-100 mt-1.5 opacity-90">
                        <span class="font-bold text-amber-200">{{ $lowStockCount }} Low</span> · 
                        <span class="font-bold text-rose-200">{{ $outOfStockCount }} Out</span>
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-heartbeat text-2xl text-purple-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Details Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Branch Stock Inventory & Valuation Details</h2>
                <p class="text-xs text-gray-500">Real-time inventory levels, valuation at cost and selling prices by warehouse</p>
            </div>
            <div class="text-xs font-semibold text-gray-500">
                Showing {{ $stockReport->firstItem() ?? 0 }} - {{ $stockReport->lastItem() ?? 0 }} of {{ $stockReport->total() }} records
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Warehouse</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Category</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total In</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total Out</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Stock Qty</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Unit Cost</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Cost Valuation</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Selling Price</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Retail Value</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($stockReport as $item)
                        @php
                            $qty = (float)($item->current_stock ?? 0);
                            $minStock = (float)($item->min_stock_level ?? 10);
                            $status = $qty <= 0 ? 'out_of_stock' : ($qty <= $minStock ? 'low_stock' : 'healthy');
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                <div class="flex items-center">
                                    <div class="w-7 h-7 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center mr-2.5">
                                        <i class="fas fa-warehouse text-xs"></i>
                                    </div>
                                    <span>{{ $item->warehouse_name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-sm hover:text-amber-600">
                                    <a href="{{ route('reports.product.show', $item->product_id) }}">{{ $item->product_name }}</a>
                                </div>
                                <div class="text-xs text-gray-500 font-mono">{{ $item->sku ?? 'No SKU' }}</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                                <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-xs rounded-md">{{ $item->category_name ?? 'Uncategorized' }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-emerald-600 font-medium">
                                {{ number_format($item->total_in, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-rose-600 font-medium">
                                {{ number_format($item->total_out, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-gray-900">
                                {{ number_format($qty, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                @if($pinVerified ?? false)
                                    {{ number_format((float)($item->avg_unit_cost ?? 0), 2) }}
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-amber-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($item->total_cost_value, 2) }}
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                {{ number_format($item->selling_price, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-blue-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($item->total_retail_value, 2) }}
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                @if($status === 'healthy')
                                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold rounded-full">
                                        In Stock
                                    </span>
                                @elseif($status === 'low_stock')
                                    <span class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold rounded-full">
                                        Low Stock
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold rounded-full">
                                        Out of Stock
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-12 text-center text-gray-500">
                                <div class="w-16 h-16 mx-auto mb-3 bg-amber-50 rounded-full flex items-center justify-center text-amber-500">
                                    <i class="fas fa-warehouse text-2xl"></i>
                                </div>
                                <p class="text-base font-semibold text-gray-700">No Warehouse Stock Records Found</p>
                                <p class="text-xs text-gray-500 mt-1">Try adjusting your filter options or search keyword.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($stockReport->count() > 0)
                <tfoot class="bg-slate-50 font-bold border-t-2 border-slate-200">
                    <tr>
                        <td colspan="3" class="px-5 py-4 text-sm text-gray-900 uppercase">Filtered Grand Total</td>
                        <td class="px-5 py-4 text-right text-sm text-emerald-600">{{ number_format($totalInflow, 2) }}</td>
                        <td class="px-5 py-4 text-right text-sm text-rose-600">{{ number_format($totalOutflow, 2) }}</td>
                        <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalStock, 2) }}</td>
                        <td class="px-5 py-4 text-right text-xs text-gray-500">-</td>
                        <td class="px-5 py-4 text-right text-sm text-amber-600">
                            @if($pinVerified ?? false)
                                {{ number_format($totalCostValue, 2) }} {{ $currency }}
                            @else
                                <span class="blur-sm">******</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right text-xs text-gray-500">-</td>
                        <td class="px-5 py-4 text-right text-sm text-blue-600">
                            @if($pinVerified ?? false)
                                {{ number_format($totalRetailValue, 2) }} {{ $currency }}
                            @else
                                <span class="blur-sm">******</span>
                            @endif
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <!-- Pagination -->
        @if($stockReport->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $stockReport->links() }}
        </div>
        @endif
    </div>
</div>

@include('reports.partials.manager-pin')
@endsection
