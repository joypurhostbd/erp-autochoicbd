@extends('layouts.app')

@section('title', 'Batch & Expiry Management')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('batches.index') }}" class="hover:text-amber-600 font-medium">Inventory</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Batches</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-boxes text-amber-500 mr-3"></i>
                Batch & Expiry Management
            </h1>
            <p class="text-sm text-gray-600 mt-1">Track manufacturing batches, stock lots, valuations, and shelf-life horizons.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('batches.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('batches.export-pdf', $currentParams) }}"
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
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm bg-gradient-to-r from-blue-600 to-indigo-700 text-white shadow-md transition-all">
            <i class="fas fa-boxes mr-2"></i> All Batches ({{ $summary['total_batches'] ?? 0 }})
        </a>
        <a href="{{ route('batches.expiring') }}"
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm text-amber-700 bg-amber-50 hover:bg-amber-100 transition-all">
            <i class="fas fa-clock mr-2"></i> Expiring Soon ({{ $summary['expiring_soon_count'] ?? 0 }})
        </a>
        <a href="{{ route('batches.expired') }}"
           class="flex-1 min-w-[150px] py-2.5 px-4 rounded-xl text-center font-bold text-sm text-rose-700 bg-rose-50 hover:bg-rose-100 transition-all">
            <i class="fas fa-skull-crossbones mr-2"></i> Expired ({{ $summary['expired_count'] ?? 0 }})
        </a>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <!-- Total Batches -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Active Batches</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_batches'] ?? 0) }}</p>
                    <p class="text-xs text-blue-100 mt-1 opacity-90">In current query</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-layer-group text-2xl text-blue-100"></i>
                </div>
            </div>
        </div>

        <!-- Total In-Stock Units -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Total Batch Units</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary['total_units'] ?? 0, 2) }}</p>
                    <p class="text-xs text-emerald-100 mt-1 opacity-90">Quantity across lots</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-cubes text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Valuation -->
        <div class="bg-gradient-to-br from-purple-600 to-violet-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Total Valuation</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($summary['total_valuation'] ?? 0, 2) }} <span class="text-xs font-normal">{{ $currency ?? 'BDT' }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-purple-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-purple-100 mt-1 opacity-90">Cost valuation</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-coins text-2xl text-purple-100"></i>
                </div>
            </div>
        </div>

        <!-- Risk Monitor -->
        <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Shelf-Life Risk</p>
                    <p class="text-2xl font-extrabold">
                        {{ $summary['expiring_soon_count'] ?? 0 }} <span class="text-xs font-normal">Soon</span> / {{ $summary['expired_count'] ?? 0 }} <span class="text-xs font-normal text-rose-200">Exp</span>
                    </p>
                    <p class="text-xs text-amber-100 mt-1 opacity-90">Requires proactive disposal/sales</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-hourglass-half text-2xl text-amber-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('batches.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <!-- Product -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Product</label>
                    <select name="product_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Products</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                {{ $product->name }} {{ $product->sku ? "({$product->sku})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Warehouse -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Warehouse</label>
                    <select name="warehouse_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Expiry Status -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Expiry Status</label>
                    <select name="expiry_status" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Statuses</option>
                        <option value="valid" {{ request('expiry_status') === 'valid' ? 'selected' : '' }}>Valid (> 30 Days)</option>
                        <option value="expiring_soon" {{ request('expiry_status') === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon (<= 30 Days)</option>
                        <option value="expired" {{ request('expiry_status') === 'expired' ? 'selected' : '' }}>Expired</option>
                    </select>
                </div>

                <!-- Batch Number -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Batch Number</label>
                    <input type="text" name="batch_number" value="{{ request('batch_number') }}" placeholder="Search batch #..."
                        class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                </div>
            </div>

            <!-- Submit -->
            <div class="flex items-center justify-end space-x-2 pt-2 border-t border-gray-100">
                <a href="{{ route('batches.index') }}" class="px-4 py-2 border border-gray-300 rounded-xl text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">Reset</a>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-xl hover:bg-blue-700 text-sm font-semibold shadow-sm">
                    <i class="fas fa-filter mr-1.5"></i>Apply Filters
                </button>
            </div>
        </form>
    </div>

    <!-- Batches Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-bold text-gray-900">Active Batches</h2>
            <div class="text-xs font-semibold text-gray-500">
                Showing {{ $batches->firstItem() ?? 0 }} - {{ $batches->lastItem() ?? 0 }} of {{ $batches->total() }} batches
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Batch Number</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product & SKU</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Warehouse</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-900 uppercase tracking-wider">Quantity</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Mfg Date</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Expiry Date</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Unit Cost</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-purple-700 uppercase tracking-wider">Total Value</th>
                        <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($batches as $batch)
                    @php
                        $daysUntilExpiry = $batch->daysUntilExpiry();
                        $status = $batch->expiry_status;
                        $unitCost = ($batch->unit_cost && $batch->unit_cost > 0) ? (float) $batch->unit_cost : (float) ($batch->product?->cost_price ?? 0);
                        $totalVal = $batch->total_cost ?: ($batch->quantity * $unitCost);
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-5 py-4 whitespace-nowrap font-mono font-bold text-blue-600 text-sm">
                            <a href="{{ route('batches.show', $batch->id) }}" class="hover:underline">
                                {{ $batch->batch_number }}
                            </a>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <div class="text-sm font-bold text-gray-900">{{ $batch->product->name ?? 'N/A' }}</div>
                            <div class="text-xs text-gray-500 font-mono">{{ $batch->product->sku ?? 'No SKU' }}</div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-gray-700">
                            <span class="px-2 py-0.5 bg-gray-100 rounded">{{ $batch->warehouse->name ?? 'N/A' }}</span>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-gray-900">
                            {{ number_format($batch->quantity, 2) }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                            {{ $batch->manufacturing_date?->format('M d, Y') ?? '-' }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-xs font-semibold text-gray-800">
                            {{ $batch->expiry_date?->format('M d, Y') ?? 'No Expiry' }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-center">
                            @if($status === 'expired')
                                <span class="px-2.5 py-1 text-xs font-extrabold rounded-full bg-rose-100 text-rose-800 border border-rose-200">
                                    <i class="fas fa-times-circle mr-1"></i>Expired
                                </span>
                            @elseif($status === 'expiring_soon' || $status === 'expiring_soon_30')
                                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-800 border border-amber-200">
                                    <i class="fas fa-clock mr-1"></i>Expiring Soon
                                </span>
                            @else
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    <i class="fas fa-check-circle mr-1"></i>Valid
                                </span>
                            @endif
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
                        <td class="px-5 py-4 whitespace-nowrap text-center text-sm font-medium">
                            <a href="{{ route('batches.show', $batch->id) }}" class="inline-flex items-center px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg">
                                <i class="fas fa-eye mr-1"></i>View
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                            No batches found matching your criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($batches->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $batches->links() }}
        </div>
        @endif
    </div>
</div>

@include('reports.partials.manager-pin')
@endsection
