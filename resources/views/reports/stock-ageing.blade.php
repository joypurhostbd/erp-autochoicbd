@extends('layouts.app')

@section('title', 'Stock Ageing & Stale Inventory Audit Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-amber-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Stock Ageing & Velocity</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-hourglass-half text-amber-500 mr-3"></i>
                Stock Ageing & Dead Inventory Audit
            </h1>
            <p class="text-sm text-gray-600 mt-1">Inventory holding brackets (0-30d, 31-60d, 61-90d, 91-180d, 180+d), holding cost velocity, and dead stock mitigation.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.stock-ageing.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.stock-ageing.export', $currentParams) }}"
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
        <a href="{{ route('reports.stock-ageing', array_merge(request()->except('page'), ['report_type' => 'summary'])) }}"
           class="flex-1 min-w-[200px] py-3 px-4 rounded-xl text-center font-bold text-sm transition-all {{ ($reportType ?? 'summary') === 'summary' ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-white shadow-md' : 'text-gray-600 hover:bg-gray-50' }}">
            <i class="fas fa-layer-group mr-2"></i> Product Ageing Matrix (Summary)
        </a>
        <a href="{{ route('reports.stock-ageing', array_merge(request()->except('page'), ['report_type' => 'detailed'])) }}"
           class="flex-1 min-w-[200px] py-3 px-4 rounded-xl text-center font-bold text-sm transition-all {{ ($reportType ?? '') === 'detailed' ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-white shadow-md' : 'text-gray-600 hover:bg-gray-50' }}">
            <i class="fas fa-boxes mr-2"></i> Batch / Inbound Lot Ledger (Detailed)
        </a>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.stock-ageing') }}" class="space-y-4">
            <input type="hidden" name="report_type" value="{{ $reportType ?? 'summary' }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Warehouse -->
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

                <!-- Product -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Specific Product</label>
                    <select name="product_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="">All Products</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" {{ (string)$productId === (string)$p->id ? 'selected' : '' }}>{{ $p->name }} {{ $p->sku ? "({$p->sku})" : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Age Bracket -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Age Bracket</label>
                    <select name="age_bucket" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="all" {{ ($ageBucket ?? 'all') === 'all' ? 'selected' : '' }}>All Age Brackets</option>
                        <option value="0_30" {{ ($ageBucket ?? '') === '0_30' ? 'selected' : '' }}>0 - 30 Days (Fresh)</option>
                        <option value="31_60" {{ ($ageBucket ?? '') === '31_60' ? 'selected' : '' }}>31 - 60 Days (Normal)</option>
                        <option value="61_90" {{ ($ageBucket ?? '') === '61_90' ? 'selected' : '' }}>61 - 90 Days (Slow)</option>
                        <option value="91_180" {{ ($ageBucket ?? '') === '91_180' ? 'selected' : '' }}>91 - 180 Days (At Risk)</option>
                        <option value="180_plus" {{ ($ageBucket ?? '') === '180_plus' ? 'selected' : '' }}>180+ Days (Dead Stock)</option>
                        <option value="slow_moving" {{ ($ageBucket ?? '') === 'slow_moving' ? 'selected' : '' }}>All Slow Moving (61-180d)</option>
                        <option value="dead_stock" {{ ($ageBucket ?? '') === 'dead_stock' ? 'selected' : '' }}>All Dead Stock (180+d)</option>
                    </select>
                </div>

                <!-- Sort By -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Sort By</label>
                    <select name="sort_by" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="days_old" {{ ($sortBy ?? 'days_old') === 'days_old' ? 'selected' : '' }}>Holding Days (Oldest First)</option>
                        <option value="value" {{ ($sortBy ?? '') === 'value' ? 'selected' : '' }}>Inventory Valuation</option>
                        <option value="stock" {{ ($sortBy ?? '') === 'stock' ? 'selected' : '' }}>Stock Quantity</option>
                        <option value="name" {{ ($sortBy ?? '') === 'name' ? 'selected' : '' }}>Product Name</option>
                        <option value="warehouse" {{ ($sortBy ?? '') === 'warehouse' ? 'selected' : '' }}>Warehouse</option>
                    </select>
                </div>

                <!-- Per Page -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Per Page</label>
                    <select name="per_page" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="25" {{ request('per_page', 25) == 25 ? 'selected' : '' }}>25 Records</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 Records</option>
                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100 Records</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Search & Actions -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 pt-2 border-t border-gray-100">
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search Keywords</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Search by product name, SKU, or batch number..."
                            class="w-full pl-9 rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                    </div>
                </div>
                <div class="flex items-end space-x-2 sm:col-span-1">
                    <a href="{{ route('reports.stock-ageing') }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-amber-600 text-white rounded-xl hover:bg-amber-700 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Total Aged Inventory Value -->
        <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Total Aged Inventory Value</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($summary['total_value'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-amber-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-amber-100 mt-1.5 opacity-90">
                        <i class="fas fa-cubes mr-1"></i>Total Units: {{ number_format($summary['total_quantity'] ?? 0, 2) }}
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-warehouse text-2xl text-amber-100"></i>
                </div>
            </div>
        </div>

        <!-- Fresh Inventory (0-30 Days) -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Fresh Stock (0-30 Days)</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($summary['bucket_0_30_val'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-emerald-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-emerald-100 mt-1.5 opacity-90">
                        <i class="fas fa-check-circle mr-1"></i>Qty: {{ number_format($summary['bucket_0_30'] ?? 0, 2) }} (High Velocity)
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-shield-alt text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Slow Moving Stock (61-180 Days) -->
        <div class="bg-gradient-to-br from-orange-500 to-amber-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-orange-100 mb-1">Slow Moving (61-180 Days)</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format(($summary['bucket_61_90_val'] ?? 0) + ($summary['bucket_91_180_val'] ?? 0), 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-orange-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-orange-100 mt-1.5 opacity-90">
                        <i class="fas fa-clock mr-1"></i>Qty: {{ number_format(($summary['bucket_61_90'] ?? 0) + ($summary['bucket_91_180'] ?? 0), 2) }}
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-exclamation-triangle text-2xl text-orange-100"></i>
                </div>
            </div>
        </div>

        <!-- Dead Stock Risk (180+ Days) -->
        <div class="bg-gradient-to-br from-rose-600 to-red-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-100 mb-1">Dead Stock (180+ Days)</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($summary['bucket_180_plus_val'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-rose-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-rose-100 mt-1.5 opacity-90">
                        <i class="fas fa-radiation mr-1"></i>Dead Stock Risk: <span class="font-bold">{{ number_format($summary['dead_stock_percent'] ?? 0, 1) }}%</span>
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-skull-crossbones text-2xl text-rose-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">
                    @if(($reportType ?? '') === 'detailed')
                        Inbound Batch & Lot Stock Ageing Ledger
                    @else
                        Product-wise Stock Ageing Matrix by Brackets
                    @endif
                </h2>
                <p class="text-xs text-gray-500">
                    Weighted Average Holding Age: <span class="font-bold text-gray-700">{{ $summary['avg_days_holding'] ?? 0 }} Days</span>
                </p>
            </div>
            <div class="text-xs font-semibold text-gray-500">
                Showing {{ $ageingData->firstItem() ?? 0 }} - {{ $ageingData->lastItem() ?? 0 }} of {{ $ageingData->total() }} records
            </div>
        </div>

        <div class="overflow-x-auto">
            @if(($reportType ?? '') === 'detailed')
                {{-- Detailed Batch / Lot Ledger --}}
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Warehouse</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Batch / Lot #</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Sourcing Date</th>
                            <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Age Bracket</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Days in Stock</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Quantity</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Unit Cost</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total Value</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($ageingData as $row)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 text-sm hover:text-amber-600">
                                        <a href="{{ route('reports.product.show', $row->product_id) }}">{{ $row->product_name }}</a>
                                    </div>
                                    <div class="text-xs text-gray-500 font-mono">{{ $row->sku ?? 'No SKU' }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-gray-700">
                                    <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $row->warehouse_name }}</span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs font-mono font-bold text-gray-800">
                                    {{ $row->batch_number }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                                    {{ $row->sourcing_date }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center">
                                    @php
                                        $badgeClass = match($row->age_bucket) {
                                            '0-30 days' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                            '31-60 days' => 'bg-blue-50 text-blue-700 border border-blue-200',
                                            '61-90 days' => 'bg-amber-50 text-amber-700 border border-amber-200',
                                            '91-180 days' => 'bg-orange-50 text-orange-700 border border-orange-200',
                                            default => 'bg-rose-50 text-rose-700 border border-rose-200 font-extrabold',
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 text-xs rounded-full {{ $badgeClass }}">{{ $row->age_bucket }}</span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-gray-900">
                                    {{ $row->days_old }} d
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-gray-900">
                                    {{ number_format($row->quantity, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                    @if($pinVerified ?? false)
                                        {{ number_format($row->unit_cost, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-amber-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($row->total_value, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-gray-500">No batch records found matching your filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                {{-- Summary Product Matrix --}}
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Warehouse</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total Stock</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Valuation</th>
                            <th class="px-4 py-3.5 text-right text-xs font-bold text-emerald-700 uppercase tracking-wider bg-emerald-50/50">0-30d</th>
                            <th class="px-4 py-3.5 text-right text-xs font-bold text-blue-700 uppercase tracking-wider bg-blue-50/50">31-60d</th>
                            <th class="px-4 py-3.5 text-right text-xs font-bold text-amber-700 uppercase tracking-wider bg-amber-50/50">61-90d</th>
                            <th class="px-4 py-3.5 text-right text-xs font-bold text-orange-700 uppercase tracking-wider bg-orange-50/50">91-180d</th>
                            <th class="px-4 py-3.5 text-right text-xs font-bold text-rose-700 uppercase tracking-wider bg-rose-50/50">180+d</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Avg Age</th>
                            <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($ageingData as $row)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 text-sm hover:text-amber-600">
                                        <a href="{{ route('reports.product.show', $row->product_id) }}">{{ $row->product_name }}</a>
                                    </div>
                                    <div class="text-xs text-gray-500 font-mono">{{ $row->sku ?? 'No SKU' }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-gray-700">
                                    <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $row->warehouse_name }}</span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-gray-900">
                                    {{ number_format($row->total_quantity, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-amber-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($row->total_value, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-semibold text-emerald-700 bg-emerald-50/30">
                                    {{ number_format($row->qty_0_30, 2) }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-semibold text-blue-700 bg-blue-50/30">
                                    {{ number_format($row->qty_31_60, 2) }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-semibold text-amber-700 bg-amber-50/30">
                                    {{ number_format($row->qty_61_90, 2) }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-semibold text-orange-700 bg-orange-50/30">
                                    {{ number_format($row->qty_91_180, 2) }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-bold text-rose-700 bg-rose-50/30">
                                    {{ number_format($row->qty_180_plus, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-gray-900">
                                    {{ $row->avg_days_old }} d
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center">
                                    @if($row->risk_status === 'Dead Stock')
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-rose-100 text-rose-800 border border-rose-200">Dead Stock</span>
                                    @elseif($row->risk_status === 'At Risk')
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-orange-100 text-orange-800 border border-orange-200">At Risk</span>
                                    @elseif($row->risk_status === 'Slow Moving')
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800 border border-amber-200">Slow Moving</span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">Healthy</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-6 py-12 text-center text-gray-500">No inventory ageing records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        <!-- Pagination -->
        @if($ageingData->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $ageingData->links() }}
        </div>
        @endif
    </div>
</div>

@include('reports.partials.manager-pin')
@endsection
