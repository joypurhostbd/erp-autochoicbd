@extends('layouts.app')

@section('title', 'Product 360° Audit: ' . $product->name)

@section('content')
<div class="px-4 sm:px-6 lg:px-8 max-w-8xl mx-auto py-6">
    <!-- Header -->
    <div class="sm:flex sm:items-center justify-between mb-6">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-orange-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <a href="{{ route('reports.product') }}" class="hover:text-orange-600 font-medium">Product Valuation</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">{{ $product->name }}</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-box-open text-orange-500 mr-3"></i>
                {{ $product->name }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">SKU: <span class="font-mono font-semibold">{{ $product->sku }}</span> · Category: <span class="font-semibold">{{ $product->category->name ?? 'Uncategorized' }}</span></p>
        </div>
        <div class="flex items-center space-x-3 mt-4 sm:mt-0">
            <a href="{{ route('reports.product.show.export-csv', array_merge(['product' => $product->id], request()->all())) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.product.show.export-pdf', array_merge(['product' => $product->id], request()->all())) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <a href="{{ route('reports.product') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-xl text-sm font-medium text-gray-700 hover:bg-gray-50 transition-all shadow-sm">
                <i class="fas fa-arrow-left mr-2"></i>
                <span>Back to Products</span>
            </a>
        </div>
    </div>

    <!-- Search & Date Filter -->
    <div class="mb-6 bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
        <form id="product-report-filter-form" method="GET" action="{{ route('reports.product.show', $product) }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <label for="search" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Search Transactions
                    </label>
                    <div class="relative">
                        <input type="text" name="search" id="search" value="{{ old('search', $search ?? '') }}"
                            placeholder="Customer, invoice #, supplier, PO #, notes..."
                            class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm"
                            autocomplete="off">
                    </div>
                </div>
                <div>
                    <label for="date_from" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Date From
                    </label>
                    <input type="date" name="date_from" id="date_from" value="{{ old('date_from', $dateFrom ?? '') }}"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                </div>
                <div>
                    <label for="date_to" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Date To
                    </label>
                    <input type="date" name="date_to" id="date_to" value="{{ old('date_to', $dateTo ?? '') }}"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                </div>
                <div>
                    <label for="movement_type" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Movement Type
                    </label>
                    <select name="movement_type" id="movement_type" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                        <option value="">All Types</option>
                        <option value="in" {{ ($movementType ?? '') === 'in' ? 'selected' : '' }}>Inflow (Purchase/In)</option>
                        <option value="out" {{ ($movementType ?? '') === 'out' ? 'selected' : '' }}>Outflow (Sales/Out)</option>
                        <option value="adjustment" {{ ($movementType ?? '') === 'adjustment' ? 'selected' : '' }}>Adjustment</option>
                        <option value="transfer" {{ ($movementType ?? '') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end space-x-3 pt-2 border-t border-gray-100">
                <a href="{{ route('reports.product.show', $product) }}" class="inline-flex items-center px-4 py-2 rounded-xl text-sm font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition-all">
                    Reset Filters
                </a>
                <button type="submit" class="inline-flex items-center px-4 py-2 rounded-xl text-sm font-semibold text-white bg-orange-500 hover:bg-orange-600 transition-all shadow-sm">
                    Apply Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Report content -->
    <div id="product-report-content">
        @include('reports.partials.product-show-content')
    </div>
</div>

@include('reports.partials.manager-pin')
@endsection
