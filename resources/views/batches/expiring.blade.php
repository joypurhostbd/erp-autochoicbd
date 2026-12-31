@extends('layouts.app')

@section('title', 'Expiring Batches & Early Loss Mitigation')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('batches.index') }}" class="hover:text-amber-600 font-medium">Batches</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Expiring Batches</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-hourglass-start text-amber-500 mr-3"></i>
                Expiring Batches & Risk Mitigation
            </h1>
            <p class="text-sm text-gray-600 mt-1">Inventory batches reaching shelf-life expiration within the next {{ $days }} days.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('batches.expiring.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('batches.expiring.export-pdf', $currentParams) }}"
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
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm bg-gradient-to-r from-amber-500 to-amber-600 text-white shadow-md transition-all">
            <i class="fas fa-clock mr-2"></i> Expiring Soon ({{ $summary['total_batches_count'] ?? 0 }})
        </a>
        <a href="{{ route('batches.expired') }}"
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm text-rose-700 bg-rose-50 hover:bg-rose-100 transition-all">
            <i class="fas fa-skull-crossbones mr-2"></i> Expired Batches
        </a>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('batches.expiring') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Days Ahead -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Time Horizon (Days)</label>
                    <select name="days" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="7" {{ (int)$days === 7 ? 'selected' : '' }}>Next 7 Days (Critical)</option>
                        <option value="15" {{ (int)$days === 15 ? 'selected' : '' }}>Next 15 Days</option>
                        <option value="30" {{ (int)$days === 30 ? 'selected' : '' }}>Next 30 Days (1 Month)</option>
                        <option value="60" {{ (int)$days === 60 ? 'selected' : '' }}>Next 60 Days (2 Months)</option>
                        <option value="90" {{ (int)$days === 90 ? 'selected' : '' }}>Next 90 Days (Quarter)</option>
                        <option value="180" {{ (int)$days === 180 ? 'selected' : '' }}>Next 180 Days (Half Year)</option>
                    </select>
                </div>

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
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Product</label>
                    <select name="product_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="">All Products</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" {{ (string)$productId === (string)$p->id ? 'selected' : '' }}>{{ $p->name }} {{ $p->sku ? "({$p->sku})" : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sort By -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Sort By</label>
                    <select name="sort_by" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                        <option value="days_left" {{ ($sortBy ?? 'days_left') === 'days_left' ? 'selected' : '' }}>Days Left (Most Urgent First)</option>
                        <option value="value" {{ ($sortBy ?? '') === 'value' ? 'selected' : '' }}>Total Cost Value</option>
                        <option value="quantity" {{ ($sortBy ?? '') === 'quantity' ? 'selected' : '' }}>Stock Quantity</option>
                        <option value="product" {{ ($sortBy ?? '') === 'product' ? 'selected' : '' }}>Product Name</option>
                        <option value="batch_number" {{ ($sortBy ?? '') === 'batch_number' ? 'selected' : '' }}>Batch Number</option>
                    </select>
                </div>

                <!-- Per Page -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Per Page</label>
                    <select name="per_page" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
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
                            class="w-full pl-9 rounded-xl border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm">
                    </div>
                </div>
                <div class="flex items-end space-x-2 sm:col-span-1">
                    <a href="{{ route('batches.expiring') }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-amber-600 text-white rounded-xl hover:bg-amber-700 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Expiring Batches Count -->
        <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Expiring Batches</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_batches_count'] ?? 0) }}</p>
                    <p class="text-xs text-amber-100 mt-1.5 opacity-90">
                        <i class="fas fa-calendar-alt mr-1"></i>Within next {{ $days }} days
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-boxes text-2xl text-amber-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Expiring Units -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Total Expiring Units</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_quantity'] ?? 0, 2) }}</p>
                    <p class="text-xs text-blue-100 mt-1.5 opacity-90">
                        <i class="fas fa-cubes mr-1"></i>At risk of becoming obsolete
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-hourglass-half text-2xl text-blue-100"></i>
                </div>
            </div>
        </div>

        <!-- Value at Expiry Risk -->
        <div class="bg-gradient-to-br from-purple-600 to-violet-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Cost Value at Risk</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($summary['total_cost_value'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-purple-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-purple-100 mt-1.5 opacity-90">
                        <i class="fas fa-wallet mr-1"></i>Direct inventory cost
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-coins text-2xl text-purple-100"></i>
                </div>
            </div>
        </div>

        <!-- Critical (< 7 Days) Alert -->
        <div class="bg-gradient-to-br from-rose-600 to-red-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-100 mb-1">Critical (<= 7 Days)</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['critical_7d_count'] ?? 0) }} <span class="text-xs font-normal">Batches</span></p>
                    <p class="text-xs text-rose-100 mt-1.5 opacity-90">
                        @if($pinVerified ?? false)
                            Value: {{ number_format($summary['critical_7d_value'] ?? 0, 2) }} {{ $currency }}
                        @else
                            <span class="blur-sm select-none">******</span>
                        @endif
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-exclamation-triangle text-2xl text-rose-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Expiring Batches Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-bold text-gray-900">Expiring Batches Ledger</h2>
            <div class="text-xs font-semibold text-gray-500">
                Showing {{ $expiringBatches->firstItem() ?? 0 }} - {{ $expiringBatches->lastItem() ?? 0 }} of {{ $expiringBatches->total() }} batches
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Batch Number</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Warehouse</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Quantity</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Unit Cost</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total Value</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Expiry Date</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Days Remaining</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($expiringBatches as $batch)
                        @php
                            $daysLeft = (int) max(0, \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($batch->expiry_date)->startOfDay(), false));
                            $unitCost = ($batch->unit_cost && $batch->unit_cost > 0) ? $batch->unit_cost : ($batch->product_cost_price ?? 0);
                            $totalVal = $batch->total_cost ?: ($batch->quantity * $unitCost);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <a href="{{ route('batches.show', $batch->id) }}" class="font-mono font-bold text-amber-600 hover:text-amber-800 text-sm">
                                    {{ $batch->batch_number }}
                                </a>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-sm">
                                    <a href="{{ route('reports.product.show', $batch->product_id) }}" class="hover:text-amber-600">{{ $batch->product_name }}</a>
                                </div>
                                <div class="text-xs text-gray-500 font-mono">{{ $batch->product_sku ?? 'No SKU' }}</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-gray-700">
                                <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $batch->warehouse_name }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-gray-900">
                                {{ number_format($batch->quantity, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                @if($pinVerified ?? false)
                                    {{ number_format($unitCost, 2) }}
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-purple-700">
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
                                @if($daysLeft <= 7)
                                    <span class="px-2.5 py-1 text-xs font-extrabold rounded-full bg-rose-100 text-rose-800 border border-rose-200 animate-pulse">
                                        <i class="fas fa-fire mr-1"></i>{{ $daysLeft }} days
                                    </span>
                                @elseif($daysLeft <= 15)
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-orange-100 text-orange-800 border border-orange-200">
                                        {{ $daysLeft }} days
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800 border border-amber-200">
                                        {{ $daysLeft }} days
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-center text-sm font-medium space-x-2">
                                <a href="{{ route('batches.show', $batch->id) }}" class="inline-flex items-center px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg">
                                    <i class="fas fa-eye mr-1"></i>View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                <div class="w-16 h-16 mx-auto mb-3 bg-emerald-50 rounded-full flex items-center justify-center text-emerald-500">
                                    <i class="fas fa-check-circle text-2xl"></i>
                                </div>
                                <p class="text-base font-semibold text-gray-700">No Batches Expiring in Next {{ $days }} Days</p>
                                <p class="text-xs text-gray-500 mt-1">All batches in stock have a healthy shelf-life horizon.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($expiringBatches->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $expiringBatches->links() }}
        </div>
        @endif
    </div>
</div>

@include('reports.partials.manager-pin')
@endsection
