@extends('layouts.app')

@section('title', 'Stock Adjustments — Inventory Management')

@php
    $hideLayoutAlerts = true; // Hide layout alerts since we have custom ones
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <nav class="flex items-center space-x-1.5 text-xs text-gray-500 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:text-orange-600 transition">Inventory</a>
                <i class="fas fa-chevron-right text-3xs text-gray-400"></i>
                <span class="text-gray-800 font-medium">Stock Adjustments</span>
            </nav>
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center border border-orange-100 shadow-2xs">
                    <i class="fas fa-boxes-packing text-base"></i>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Stock Adjustments</h1>
            </div>
            <p class="text-xs text-gray-500 mt-1">Audit inventory quantities, record physical damages/discrepancies, and track stock adjustments.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('adjustments.opening-stock.create') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-800 hover:bg-slate-900 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors border border-slate-700">
                <i class="fas fa-boxes-stacked mr-2 text-amber-300"></i>
                Opening Stock
            </a>
            <a href="{{ route('adjustments.create') }}" class="inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 px-4 sm:px-5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-xs transition-colors">
                <i class="fas fa-plus mr-2"></i>
                New Adjustment
            </a>
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-900 px-5 py-3.5 rounded-2xl shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center flex-shrink-0 shadow-2xs">
                    <i class="fas fa-check text-sm"></i>
                </div>
                <p class="text-xs sm:text-sm font-semibold">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').classList.add('hidden')" class="text-emerald-600 hover:text-emerald-800 p-1.5 rounded-lg hover:bg-emerald-100 transition">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    @if(session('error') || (isset($errors) && $errors->any()))
        <div id="alert-error" class="mb-6 bg-rose-50 border border-rose-200 text-rose-900 px-5 py-3.5 rounded-2xl shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center flex-shrink-0 shadow-2xs">
                    <i class="fas fa-exclamation-triangle text-sm"></i>
                </div>
                <p class="text-xs sm:text-sm font-semibold">{{ session('error') ?? ($errors?->first() ?? '') }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="text-rose-600 hover:text-rose-800 p-1.5 rounded-lg hover:bg-rose-100 transition">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    {{-- Opening Stock Setup Banner Card (Solid Dark Color, No Gradients, 100% English) --}}
    <div class="bg-slate-900 rounded-2xl shadow-md p-6 mb-6 text-white border border-slate-800">
        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-orange-600 text-white flex items-center justify-center shadow-xs flex-shrink-0">
                    <i class="fas fa-boxes-stacked text-xl"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2.5 mb-1.5 flex-wrap">
                        <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">Opening Stock &amp; Capital Setup</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-2xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            Single Entry Lock
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl leading-relaxed">
                        Configure initial opening stock quantities for your catalog products. This is a one-time setup that automatically synchronizes with your <strong>Initial Capital</strong> balance and financial accounts.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 mt-3 text-xs">
                        <span class="inline-flex items-center text-slate-300 bg-slate-800 px-3 py-1 rounded-lg border border-slate-700">
                            <i class="fas fa-cubes text-amber-400 mr-1.5"></i>
                            Configured: <strong class="text-white ml-1">{{ $openingStockConfiguredCount ?? 0 }} / {{ $totalProductsCount ?? 0 }}</strong> Products
                        </span>
                        <span class="inline-flex items-center text-slate-300 bg-slate-800 px-3 py-1 rounded-lg border border-slate-700">
                            <i class="fas fa-coins text-emerald-400 mr-1.5"></i>
                            Capital Valuation: <strong class="text-emerald-400 ml-1">{{ $storeCurrency ?? 'BDT' }} {{ number_format($totalOpeningStockValuation ?? 0, 2) }}</strong>
                        </span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-3 w-full lg:w-auto">
                <a href="{{ route('adjustments.opening-stock.create') }}" class="w-full lg:w-auto inline-flex items-center justify-center px-6 py-3 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold shadow-xs transition-colors text-xs sm:text-sm">
                    <i class="fas fa-plus-circle mr-2"></i>
                    Setup Opening Stock
                </a>
            </div>
        </div>
    </div>

    {{-- Summary Statistics (AJAX reloads this section seamlessly) --}}
    <div id="adjustments-stats">
        @include('adjustments.partials.stats')
    </div>

    {{-- Low Stock Quick Adjustment Section (if any products low in stock) --}}
    @php
        $lowStockProducts = $lowStockProducts ?? collect();
    @endphp

    @if($lowStockProducts->isNotEmpty())
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden mb-6">
        <div class="px-6 py-4 bg-rose-50/40 border-b border-rose-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center shadow-2xs">
                    <i class="fas fa-triangle-exclamation text-sm"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900">Low Stock Alert &amp; Quick Adjust</h2>
                    <p class="text-xs text-gray-500">Products currently below the configured minimum safety threshold.</p>
                </div>
            </div>
            <a href="{{ route('products.index') }}?low_stock=1" class="text-xs font-bold text-rose-600 hover:text-rose-800 transition">
                View all low-stock items &rarr;
            </a>
        </div>
        <div class="p-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3.5">
                @foreach($lowStockProducts as $product)
                @php
                    $stock = (float) $product->stock_quantity;
                    $min = (float) $product->min_stock_level ?: 1;
                    $pct = $min > 0 ? min(100, ($stock / $min) * 100) : 0;
                    $unit = $product->unit ?? 'pcs';
                @endphp
                <a href="{{ route('adjustments.create', ['product_id' => $product->id]) }}" class="group block rounded-xl border border-rose-100/80 bg-white p-4 hover:border-orange-300 hover:shadow-md hover:bg-orange-50/30 transition-all">
                    <p class="text-xs font-bold text-gray-900 truncate group-hover:text-orange-600">{{ $product->name }}</p>
                    @if($product->sku)
                    <p class="text-2xs font-mono text-gray-400 mt-0.5">{{ $product->sku }}</p>
                    @endif
                    <div class="flex items-center gap-2 mt-3">
                        <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full bg-rose-500" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="text-2xs font-black text-rose-700 whitespace-nowrap">{{ number_format($stock, 0) }}/{{ number_format($min, 0) }} {{ $unit }}</span>
                    </div>
                    <div class="mt-3 flex items-center justify-between pt-2 border-t border-gray-100 text-2xs">
                        <span class="font-semibold text-rose-700 group-hover:text-orange-600 flex items-center gap-1">
                            <i class="fas fa-edit"></i> Quick Adjust
                        </span>
                        <i class="fas fa-arrow-right text-gray-400 group-hover:text-orange-600 group-hover:translate-x-1 transition-all"></i>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- Filter Control Card --}}
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center border border-orange-100">
                    <i class="fas fa-filter text-xs"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-900">Filter Adjustments</h2>
                    <p class="text-2xs text-gray-500">Real-time search and filter by product, warehouse, date range, or status</p>
                </div>
            </div>
            <button type="button" id="filter-clear-btn" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition">
                <i class="fas fa-rotate-left text-2xs"></i> Reset Filters
            </button>
        </div>

        <form id="adjustments-filter-form" method="GET" action="{{ route('adjustments.index') }}" class="space-y-4">
            {{-- Search Bar --}}
            <div>
                <div class="relative">
                    <input type="text"
                           name="search"
                           id="search"
                           value="{{ request('search') }}"
                           placeholder="Search by product name, SKU, warehouse name, reference #, or notes..."
                           class="block w-full pl-10 pr-10 py-2.5 border border-gray-300 rounded-xl shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs sm:text-sm bg-white">
                    <i class="fas fa-search absolute left-3.5 top-3 text-gray-400 text-xs"></i>
                    @if(request('search'))
                        <a href="{{ route('adjustments.index', array_filter(request()->except('search'), fn ($v) => $v !== null && $v !== '')) }}"
                           class="absolute right-3.5 top-3 text-gray-400 hover:text-gray-600 transition"
                           title="Clear search">
                            <i class="fas fa-times text-xs"></i>
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3.5">
                {{-- Product Filter --}}
                <div>
                    <label for="product_id" class="block text-2xs font-bold text-gray-500 uppercase tracking-wider mb-1">
                        Product
                    </label>
                    <select name="product_id" id="product_id" class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs">
                        <option value="">All Products</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                {{ $product->name }} ({{ $product->sku }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Warehouse Filter --}}
                <div>
                    <label for="warehouse_id" class="block text-2xs font-bold text-gray-500 uppercase tracking-wider mb-1">
                        Warehouse
                    </label>
                    <select name="warehouse_id" id="warehouse_id" class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Date From --}}
                <div>
                    <label for="date_from" class="block text-2xs font-bold text-gray-500 uppercase tracking-wider mb-1">
                        Date From
                    </label>
                    <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}"
                           class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs">
                </div>

                {{-- Date To --}}
                <div>
                    <label for="date_to" class="block text-2xs font-bold text-gray-500 uppercase tracking-wider mb-1">
                        Date To
                    </label>
                    <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}"
                           class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs">
                </div>

                {{-- Status --}}
                <div>
                    <label for="show_deleted" class="block text-2xs font-bold text-gray-500 uppercase tracking-wider mb-1">
                        Status / Reversals
                    </label>
                    <select name="show_deleted" id="show_deleted" class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs">
                        <option value="">All Statuses</option>
                        <option value="0" {{ request('show_deleted') == '0' ? 'selected' : '' }}>Active Only</option>
                        <option value="1" {{ request('show_deleted') == '1' ? 'selected' : '' }}>Deleted (Reversals)</option>
                    </select>
                </div>
            </div>
        </form>
    </div>

    <div id="adjustments-filter-error" role="alert" aria-live="polite" class="hidden mb-4"></div>

    {{-- Adjustments Table Section (AJAX reloads seamlessly) --}}
    <div id="adjustments-table-section" class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
        @include('adjustments.partials.table')
    </div>

    {{-- Pagination Bar --}}
    <div id="adjustments-pagination" class="mt-6">
        {{ $adjustments->appends(request()->query())->links() }}
    </div>
</div>

{{-- Delete / Reversal Confirmation Modal --}}
<div id="deleteConfirmModal" class="hidden fixed inset-0 bg-gray-950/60 backdrop-blur-xs z-50 items-center justify-center" style="display: none;">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 border border-gray-200 overflow-hidden transform transition-all">
        <div class="p-6">
            <div class="flex items-center gap-3.5 mb-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center border border-rose-100 flex-shrink-0">
                    <i class="fas fa-trash-can text-lg"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900">Delete Adjustment</h3>
                    <p class="text-xs text-gray-500">Reverse stock movement and record audit entry</p>
                </div>
            </div>

            <p class="text-xs text-gray-600 mb-4 leading-relaxed">
                Are you sure you want to reverse this adjustment? This action will generate an offsetting reversal ledger entry to restore the previous on-hand stock.
            </p>

            <div class="bg-gray-50 rounded-xl p-3.5 mb-5 border border-gray-200 text-xs space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-gray-500">Target Items:</span>
                    <strong id="deleteProductName" class="text-gray-900 font-medium">-</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Warehouse:</span>
                    <strong id="deleteWarehouseName" class="text-gray-900 font-medium">-</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Quantity Reversal:</span>
                    <strong id="deleteQuantity" class="text-rose-600 font-bold">-</strong>
                </div>
            </div>

            <form id="deleteAdjustmentForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-2.5">
                    <button type="button" onclick="closeDeleteConfirm()" class="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-200 rounded-xl hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs transition">
                        <i class="fas fa-trash-can mr-1.5"></i> Confirm Reversal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.live-table-filter')
<script>
function showDeleteConfirm(adjustmentId, productName, warehouseName, quantity) {
    const modal = document.getElementById('deleteConfirmModal');
    const form = document.getElementById('deleteAdjustmentForm');
    const productElement = document.getElementById('deleteProductName');
    const warehouseElement = document.getElementById('deleteWarehouseName');
    const quantityElement = document.getElementById('deleteQuantity');

    form.action = '{{ url("/adjustments") }}/' + adjustmentId;
    productElement.textContent = productName;
    warehouseElement.textContent = warehouseName;
    quantityElement.textContent = quantity > 0 ? '+' + parseFloat(quantity).toFixed(2) : parseFloat(quantity).toFixed(2);

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

document.getElementById('deleteConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDeleteConfirm();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDeleteConfirm();
});

// AJAX Filter Implementation
(function() {
    const form = document.getElementById('adjustments-filter-form');
    const tableEl = document.getElementById('adjustments-table-section');
    const clearBtn = document.getElementById('filter-clear-btn');
    const baseUrl = '{{ route('adjustments.index', [], false) }}';

    function setLoading(loading) {
        if (tableEl) {
            tableEl.style.opacity = loading ? '0.6' : '1';
            tableEl.style.pointerEvents = loading ? 'none' : '';
        }
    }

    const filter = typeof window.createLiveTableFilter === 'function'
        ? window.createLiveTableFilter({
            form: '#adjustments-filter-form',
            baseUrl: baseUrl,
            errorContainer: '#adjustments-filter-error',
            debounceMs: 350,
            changeSelector: 'select, input[type="date"]',
            resetPageOnFilter: 'delete',
            syncHistory: true,
            targets: [
                { key: 'stats_html', selector: '#adjustments-stats', mode: 'innerHTML' },
                { key: 'table_html', selector: '#adjustments-table-section', mode: 'innerHTML' },
                { key: 'pagination_html', selector: '#adjustments-pagination', mode: 'innerHTML' },
            ],
            paginationSelector: '#adjustments-pagination',
            onLoadingChange: setLoading,
            onSuccess: function() {
                syncAdjustmentsTableScroller();
            },
        })
        : null;

    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            if (filter) {
                filter.clearFilters();
            } else if (form) {
                form.reset();
            }
        });
    }

    function syncAdjustmentsTableScroller() {
        const topScroll = document.getElementById('adjustments-table-top-scroll');
        const bodyScroll = document.getElementById('adjustments-table-body-scroll');
        const spacer = document.getElementById('adjustments-table-top-spacer');
        if (!topScroll || !bodyScroll || !spacer) return;
        const table = bodyScroll.querySelector('table');
        if (table) spacer.style.minWidth = table.scrollWidth + 'px';
        function syncFromBody() { topScroll.scrollLeft = bodyScroll.scrollLeft; }
        function syncFromTop() { bodyScroll.scrollLeft = topScroll.scrollLeft; }
        bodyScroll.removeEventListener('scroll', syncFromBody);
        topScroll.removeEventListener('scroll', syncFromTop);
        bodyScroll.addEventListener('scroll', syncFromBody);
        topScroll.addEventListener('scroll', syncFromTop);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncAdjustmentsTableScroller);
    } else {
        syncAdjustmentsTableScroller();
    }
})();
</script>
@endsection
