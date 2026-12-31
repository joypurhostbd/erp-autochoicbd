@extends('layouts.app')

@section('title', 'Expired Batches Loss & Disposal Audit')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('batches.index') }}" class="hover:text-rose-600 font-medium">Batches</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Expired Batches</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-skull-crossbones text-rose-500 mr-3"></i>
                Expired Batches & Loss Mitigation
            </h1>
            <p class="text-sm text-gray-600 mt-1">Past shelf-life inventory batches requiring write-off, disposal, or vendor returns.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('batches.expired.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('batches.expired.export-pdf', $currentParams) }}"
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

    <!-- Navigation Tabs -->
    <div class="mb-6 bg-white rounded-2xl shadow-sm border border-gray-100 p-2 flex flex-wrap gap-2">
        <a href="{{ route('batches.index') }}"
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm text-gray-600 hover:bg-gray-50 transition-all">
            <i class="fas fa-boxes mr-2"></i> All Active Batches
        </a>
        <a href="{{ route('batches.expiring') }}"
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm text-amber-700 bg-amber-50 hover:bg-amber-100 transition-all">
            <i class="fas fa-clock mr-2"></i> Expiring Soon
        </a>
        <a href="{{ route('batches.expired') }}"
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm bg-gradient-to-r from-rose-500 to-rose-600 text-white shadow-md transition-all">
            <i class="fas fa-skull-crossbones mr-2"></i> Expired Batches ({{ $summary['total_expired_batches'] ?? 0 }})
        </a>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('batches.expired') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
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

                <!-- Product -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Product</label>
                    <select name="product_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                        <option value="">All Products</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" {{ (string)$productId === (string)$p->id ? 'selected' : '' }}>{{ $p->name }} {{ $p->sku ? "({$p->sku})" : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sort By -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Sort By</label>
                    <select name="sort_by" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                        <option value="days_expired" {{ ($sortBy ?? 'days_expired') === 'days_expired' ? 'selected' : '' }}>Days Expired (Oldest First)</option>
                        <option value="value" {{ ($sortBy ?? '') === 'value' ? 'selected' : '' }}>Total Loss Value</option>
                        <option value="quantity" {{ ($sortBy ?? '') === 'quantity' ? 'selected' : '' }}>Expired Quantity</option>
                        <option value="product" {{ ($sortBy ?? '') === 'product' ? 'selected' : '' }}>Product Name</option>
                        <option value="batch_number" {{ ($sortBy ?? '') === 'batch_number' ? 'selected' : '' }}>Batch Number</option>
                    </select>
                </div>

                <!-- Per Page -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Per Page</label>
                    <select name="per_page" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                        <option value="25" {{ request('per_page', 25) == 25 ? 'selected' : '' }}>25 Batches</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 Batches</option>
                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100 Batches</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Search & Apply -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 pt-2 border-t border-gray-100">
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search Keywords</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Search by batch number, product name, or SKU..."
                            class="w-full pl-9 rounded-xl border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 text-sm">
                    </div>
                </div>
                <div class="flex items-end space-x-2 sm:col-span-1">
                    <a href="{{ route('batches.expired') }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-rose-600 text-white rounded-xl hover:bg-rose-700 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3 mb-6">
        <!-- Expired Batches Count -->
        <div class="bg-gradient-to-br from-rose-500 to-rose-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-100 mb-1">Expired Batches Count</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_expired_batches'] ?? 0) }}</p>
                    <p class="text-xs text-rose-100 mt-1.5 opacity-90">
                        <i class="fas fa-ban mr-1"></i>Batches beyond valid shelf-life
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-skull text-2xl text-rose-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Expired Units -->
        <div class="bg-gradient-to-br from-orange-600 to-amber-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-orange-100 mb-1">Total Expired Quantity</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_expired_quantity'] ?? 0, 2) }}</p>
                    <p class="text-xs text-orange-100 mt-1.5 opacity-90">
                        <i class="fas fa-boxes mr-1"></i>Total units requiring disposal
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-cubes text-2xl text-orange-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Financial Loss Value -->
        <div class="bg-gradient-to-br from-red-600 to-rose-800 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-red-100 mb-1">Total Cost Loss Valuation</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($summary['total_expired_value'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-red-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-red-100 mt-1.5 opacity-90">
                        <i class="fas fa-hand-holding-usd mr-1"></i>Direct financial write-off impact
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-trash-alt text-2xl text-red-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Expired Batches Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-bold text-gray-900">Expired Batches Ledger</h2>
            <div class="text-xs font-semibold text-gray-500">
                Showing {{ $expiredBatches->firstItem() ?? 0 }} - {{ $expiredBatches->lastItem() ?? 0 }} of {{ $expiredBatches->total() }} batches
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Batch Number</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Warehouse</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-rose-700 uppercase tracking-wider">Expired Qty</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Unit Cost</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-red-700 uppercase tracking-wider">Loss Value</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Expiry Date</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Days Overdue</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($expiredBatches as $batch)
                        @php
                            $daysExpired = (int) max(1, \Carbon\Carbon::parse($batch->expiry_date)->startOfDay()->diffInDays(\Carbon\Carbon::now()->startOfDay(), false));
                            $unitCost = ($batch->unit_cost && $batch->unit_cost > 0) ? $batch->unit_cost : ($batch->product_cost_price ?? 0);
                            $totalVal = $batch->total_cost ?: ($batch->quantity * $unitCost);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <a href="{{ route('batches.show', $batch->id) }}" class="font-mono font-bold text-rose-600 hover:text-rose-800 text-sm">
                                    {{ $batch->batch_number }}
                                </a>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-sm">
                                    <a href="{{ route('reports.product.show', $batch->product_id) }}" class="hover:text-rose-600">{{ $batch->product_name }}</a>
                                </div>
                                <div class="text-xs text-gray-500 font-mono">{{ $batch->product_sku ?? 'No SKU' }}</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-gray-700">
                                <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $batch->warehouse_name }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-rose-600">
                                {{ number_format($batch->quantity, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                @if($pinVerified ?? false)
                                    {{ number_format($unitCost, 2) }}
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-red-700">
                                @if($pinVerified ?? false)
                                    {{ number_format($totalVal, 2) }}
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs font-semibold text-gray-800">
                                {{ \Carbon\Carbon::parse($batch->expiry_date)->format('M d, Y') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                <span class="px-2.5 py-1 text-xs font-extrabold rounded-full bg-rose-100 text-rose-800 border border-rose-200">
                                    {{ $daysExpired }} days ago
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-center text-sm font-medium space-x-2">
                                <a href="{{ route('batches.show', $batch->id) }}" class="inline-flex items-center px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg">
                                    <i class="fas fa-eye mr-1"></i>View
                                </a>
                                <a href="{{ route('adjustments.index', ['warehouse_id' => $batch->warehouse_id, 'search' => $batch->batch_number]) }}" class="inline-flex items-center px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-lg border border-rose-200">
                                    <i class="fas fa-trash-alt mr-1"></i>Write-Off
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                <div class="w-16 h-16 mx-auto mb-3 bg-emerald-50 rounded-full flex items-center justify-center text-emerald-500">
                                    <i class="fas fa-check-circle text-2xl"></i>
                                </div>
                                <p class="text-base font-semibold text-gray-700">Zero Expired Batches in Stock</p>
                                <p class="text-xs text-gray-500 mt-1">Excellent! No inventory batches are past their shelf-life.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($expiredBatches->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $expiredBatches->links() }}
        </div>
        @endif
    </div>
</div>

@include('reports.partials.manager-pin')
@endsection
