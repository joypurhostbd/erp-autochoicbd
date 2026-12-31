@extends('layouts.app')

@section('title', $product->name . ' — Product Details')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8" x-data="{
    copiedText: null,
    copy(text, label) {
        if (!text) return;
        navigator.clipboard.writeText(text);
        this.copiedText = label;
        setTimeout(() => { this.copiedText = null; }, 2000);
    },
    activeTab: 'overview',
    showBarcodeModal: false,
    barcodeQty: 1,

    // AJAX Serials Data State
    serialsLoading: false,
    serialsSearch: '',
    serialsStatus: 'all',
    serialsWarehouse: 'all',
    serialsPage: 1,
    serialsPerPage: 25,
    serialsData: [],
    serialsPagination: {
        total: {{ $totalSerialsCount }},
        current_page: 1,
        last_page: 1,
        from: 0,
        to: 0
    },

    initSerials() {
        this.fetchSerials();
    },

    fetchSerials(page = 1) {
        this.serialsPage = page;
        this.serialsLoading = true;
        const params = new URLSearchParams({
            page: this.serialsPage,
            per_page: this.serialsPerPage,
            search: this.serialsSearch,
            status: this.serialsStatus,
            warehouse_id: this.serialsWarehouse
        });

        fetch('{{ route('products.serials-data', $product->id) }}?' + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                this.serialsData = data.data;
                this.serialsPagination = {
                    total: data.total,
                    current_page: data.current_page,
                    last_page: data.last_page,
                    from: data.from,
                    to: data.to
                };
            }
        })
        .catch(err => console.error('Failed to load serials:', err))
        .finally(() => {
            this.serialsLoading = false;
        });
    },

    // AJAX Stock Movements Ledger State
    movementsLoading: false,
    movementsSearch: '',
    movementsType: 'all',
    movementsWarehouse: 'all',
    movementsPage: 1,
    movementsPerPage: 25,
    movementsData: [],
    movementsPagination: {
        total: {{ $totalStockMovementsCount ?? 0 }},
        current_page: 1,
        last_page: 1,
        from: 0,
        to: 0
    },

    initMovements() {
        this.fetchMovements();
    },

    fetchMovements(page = 1) {
        this.movementsPage = page;
        this.movementsLoading = true;
        const params = new URLSearchParams({
            page: this.movementsPage,
            per_page: this.movementsPerPage,
            search: this.movementsSearch,
            transaction_type: this.movementsType,
            warehouse_id: this.movementsWarehouse
        });

        fetch('{{ route('products.stock-movements-data', $product->id) }}?' + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                this.movementsData = data.data;
                this.movementsPagination = {
                    total: data.total,
                    current_page: data.current_page,
                    last_page: data.last_page,
                    from: data.from,
                    to: data.to
                };
            }
        })
        .catch(err => console.error('Failed to load stock movements:', err))
        .finally(() => {
            this.movementsLoading = false;
        });
    },

    formatLedgerQty(qty) {
        const num = parseFloat(qty);
        if (isNaN(num)) return '0';
        return num % 1 !== 0 ? num.toFixed(2) : num.toFixed(0);
    }
}" x-init="initSerials(); initMovements();">

    {{-- Alert Notification for Copy Actions --}}
    <div x-show="copiedText"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed bottom-6 right-6 z-50 bg-gray-900 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-xl flex items-center gap-2 border border-gray-800"
         style="display: none;">
        <i class="fas fa-check-circle text-emerald-400"></i>
        <span>Copied <strong x-text="copiedText"></strong> to clipboard!</span>
    </div>

    {{-- Breadcrumb & Top Action Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('products.index') }}" class="p-2.5 rounded-xl border border-gray-200 bg-white text-gray-600 hover:text-orange-600 hover:border-orange-300 hover:bg-orange-50/50 transition-all shadow-xs" title="Back to Products List">
                <i class="fas fa-arrow-left text-sm"></i>
            </a>
            <div>
                <nav class="flex items-center space-x-1.5 text-xs text-gray-500 mb-0.5">
                    <a href="{{ route('products.index') }}" class="hover:text-orange-600 transition">Products</a>
                    <i class="fas fa-chevron-right text-3xs text-gray-400"></i>
                    <span class="text-gray-800 font-medium truncate max-w-[200px] sm:max-w-xs">{{ $product->name }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">{{ $product->name }}</h1>
                    @if($product->is_active)
                        <span class="px-2.5 py-0.5 inline-flex items-center gap-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Active
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 inline-flex items-center gap-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600 border border-gray-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Inactive
                        </span>
                    @endif

                    @if($product->is_service)
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-purple-50 text-purple-700 border border-purple-200">Service</span>
                    @elseif($product->isVariable())
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">Variable Product</span>
                    @elseif($product->is_composite)
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-teal-50 text-teal-700 border border-teal-200">Composite Bundle</span>
                    @else
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-700 border border-slate-200">Simple Product</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Top Action Shortcuts --}}
        <div class="flex flex-wrap items-center gap-2">
            {{-- Sell on POS Shortcut --}}
            @if(Route::has('pos.index'))
            <a href="{{ route('pos.index') }}" class="inline-flex items-center px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-semibold text-xs transition shadow-xs">
                <i class="fas fa-cash-register mr-1.5"></i>Sell on POS
            </a>
            @endif

            {{-- Create PO Shortcut --}}
            @if(Route::has('purchase-orders.create'))
            <a href="{{ route('purchase-orders.create') }}" class="inline-flex items-center px-3 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-xl font-medium text-xs transition shadow-xs">
                <i class="fas fa-truck mr-1.5 text-indigo-500"></i>Create PO
            </a>
            @endif

            {{-- Barcode / Label Print Button --}}
            <button type="button" @click="showBarcodeModal = true" class="inline-flex items-center px-3 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-xl font-medium text-xs transition shadow-xs">
                <i class="fas fa-barcode mr-1.5 text-gray-500"></i>Print Barcode
            </button>

            {{-- Edit Product Button --}}
            @hasPermission('products.edit')
            <a href="{{ route('products.edit', $product) }}" class="inline-flex items-center px-3.5 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl font-semibold text-xs transition shadow-xs">
                <i class="fas fa-edit mr-1.5"></i>Edit Product
            </a>
            @endhasPermission
        </div>
    </div>

    {{-- Executive Financial & Stock KPI Metrics --}}
    @php
        $showTrackInventory = (bool) ($product->track_inventory ?? false);
        $costPrice = (float) ($product->cost_price ?? 0);
        $sellingPrice = (float) ($product->selling_price ?? 0);
        $profitPerUnit = $sellingPrice - $costPrice;
        $marginPercent = $costPrice > 0 ? (($profitPerUnit / $costPrice) * 100) : 0;
        $totalStockDisplay = $totalStockOnHand ?? (float) ($product->stock_quantity ?? 0);
        $isLowStock = $showTrackInventory && ($totalStockDisplay <= (float)($product->min_stock_level ?? 0));
        $totalBatches = $batchesList->count();
        $totalBatchStock = (float) $batchesList->sum('quantity');
        $expiredBatchesCount = $batchesList->filter(fn($b) => $b->isExpired())->count();
        $expiringBatchesCount = $batchesList->filter(fn($b) => $b->isExpiringSoon(30))->count();
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        {{-- Card 1: On-Hand Stock --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total On-Hand Stock</span>
                <span class="p-2.5 rounded-xl bg-orange-50 text-orange-600 border border-orange-100">
                    <i class="fas fa-cubes text-sm"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                @if(!$showTrackInventory)
                    <span class="text-xl font-bold text-gray-400">Not Tracked</span>
                @else
                    <span class="text-3xl font-black text-gray-900 tracking-tight">{{ number_format($totalStockDisplay, 0) }}</span>
                    <span class="text-xs font-bold text-gray-500 uppercase">{{ $product->unit ?? 'pcs' }}</span>
                @endif
            </div>
            <div class="mt-2.5 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-gray-500">Min Alert: <strong class="text-gray-700">{{ number_format((float)($product->min_stock_level ?? 0), 0) }} {{ $product->unit ?? 'pcs' }}</strong></span>
                @if(!$showTrackInventory)
                    <span class="text-2xs text-gray-400">Unlimited</span>
                @elseif($isLowStock)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        <i class="fas fa-exclamation-triangle"></i> Low Stock
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-2xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <i class="fas fa-check"></i> Healthy
                    </span>
                @endif
            </div>
        </div>

        {{-- Card 2: Inventory Asset Valuation --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Inventory Asset Value</span>
                <span class="p-2.5 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100">
                    <i class="fas fa-vault text-sm"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                @if($pinVerified ?? false)
                    <span class="text-3xl font-black text-indigo-700 tracking-tight">{{ number_format($totalInventoryCostValue ?? 0, 2) }}</span>
                    <span class="text-xs font-bold text-gray-500">{{ $storeCurrency ?? 'BDT' }}</span>
                @else
                    <span class="text-3xl font-black text-gray-400 tracking-widest blur-2xs select-none">******</span>
                    <button type="button" onclick="showPinModal()" class="text-indigo-600 hover:text-indigo-800 transition-colors text-xs font-bold flex items-center gap-1">
                        <i class="fas fa-lock text-xs"></i> Unlock
                    </button>
                @endif
            </div>
            <div class="mt-2.5 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-gray-500">Retail Value:</span>
                <span class="font-bold text-gray-900">{{ number_format($totalInventoryRetailValue ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
            </div>
        </div>

        {{-- Card 3: Unit Pricing & Margin --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Unit Pricing &amp; Margin</span>
                <span class="p-2.5 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100">
                    <i class="fas fa-tag text-sm"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-emerald-700 tracking-tight">{{ number_format($sellingPrice, 2) }}</span>
                <span class="text-xs font-bold text-gray-500">{{ $storeCurrency ?? 'BDT' }}</span>
            </div>
            <div class="mt-2.5 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-gray-500">Cost: 
                    @if($pinVerified ?? false)
                        <strong class="text-gray-700">{{ number_format($costPrice, 2) }} {{ $storeCurrency ?? 'BDT' }}</strong>
                    @else
                        <span class="blur-2xs select-none text-gray-400 font-mono">******</span>
                        <button type="button" onclick="showPinModal()" class="text-gray-400 hover:text-orange-500 text-3xs ml-1" title="Enter Manager PIN">
                            <i class="fas fa-lock"></i>
                        </button>
                    @endif
                </span>
                @if($costPrice > 0)
                    @if($pinVerified ?? false)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold {{ $profitPerUnit >= 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                            {{ $profitPerUnit >= 0 ? '+' : '' }}{{ number_format($marginPercent, 1) }}% Margin
                        </span>
                    @else
                        <span class="text-3xs text-gray-400 blur-2xs select-none font-mono">***% Margin</span>
                    @endif
                @endif
            </div>
        </div>

        {{-- Card 4: Sales Volume & Stats --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Sales &amp; Orders</span>
                <span class="p-2.5 rounded-xl bg-teal-50 text-teal-600 border border-teal-100">
                    <i class="fas fa-shopping-cart text-sm"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-gray-900 tracking-tight">{{ number_format($salesStats['total_qty_sold'] ?? 0, 0) }}</span>
                <span class="text-xs font-bold text-gray-500">Sold ({{ $salesStats['total_sales_count'] ?? 0 }} Invoices)</span>
            </div>
            <div class="mt-2.5 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-gray-500">Total Revenue:</span>
                <span class="font-bold text-teal-700">{{ number_format($salesStats['total_revenue'] ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
            </div>
        </div>
    </div>

    {{-- Tab Navigation Bar --}}
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs mb-6 overflow-hidden">
        <div class="border-b border-gray-200 bg-gray-50/60 px-4 flex items-center gap-2 overflow-x-auto">
            {{-- Tab 1: Overview --}}
            <button type="button" @click="activeTab = 'overview'" :class="activeTab === 'overview' ? 'border-orange-500 text-orange-600 bg-white shadow-xs' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-3.5 px-4 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition rounded-t-xl">
                <i class="fas fa-info-circle text-sm"></i>
                <span>Overview &amp; Specs</span>
            </button>

            {{-- Tab 2: Warehouse Stock --}}
            <button type="button" @click="activeTab = 'warehouses'" :class="activeTab === 'warehouses' ? 'border-orange-500 text-orange-600 bg-white shadow-xs' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-3.5 px-4 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition rounded-t-xl">
                <i class="fas fa-warehouse text-sm"></i>
                <span>Warehouse Stock</span>
                <span class="px-2 py-0.5 text-2xs font-semibold rounded-full bg-gray-100 text-gray-600">{{ $warehouses->count() }}</span>
            </button>

            {{-- Tab 3: Serials / IMEIs --}}
            <button type="button" @click="activeTab = 'serials'" :class="activeTab === 'serials' ? 'border-orange-500 text-orange-600 bg-white shadow-xs' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-3.5 px-4 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition rounded-t-xl">
                <i class="fas fa-fingerprint text-sm"></i>
                <span>Serials &amp; IMEIs</span>
                <span class="px-2 py-0.5 text-2xs font-bold rounded-full bg-teal-50 text-teal-700 border border-teal-200">{{ number_format($totalSerialsCount, 0) }}</span>
            </button>

            {{-- Tab 4: Batches --}}
            <button type="button" @click="activeTab = 'batches'" :class="activeTab === 'batches' ? 'border-orange-500 text-orange-600 bg-white shadow-xs' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-3.5 px-4 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition rounded-t-xl">
                <i class="fas fa-layer-group text-sm"></i>
                <span>Batches &amp; Expiry</span>
                <span class="px-2 py-0.5 text-2xs font-semibold rounded-full bg-indigo-50 text-indigo-700">{{ $batchesList->count() }}</span>
            </button>

            {{-- Tab 5: Stock Movement Ledger --}}
            <button type="button" @click="activeTab = 'movements'" :class="activeTab === 'movements' ? 'border-orange-500 text-orange-600 bg-white shadow-xs' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="whitespace-nowrap py-3.5 px-4 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition rounded-t-xl">
                <i class="fas fa-history text-sm"></i>
                <span>Stock Movement Ledger</span>
                <span class="px-2 py-0.5 text-2xs font-bold rounded-full bg-orange-50 text-orange-700 border border-orange-200" x-text="Number(movementsPagination.total).toLocaleString()">{{ number_format($totalStockMovementsCount ?? 0, 0) }}</span>
            </button>
        </div>
    </div>

    {{-- TAB 1: OVERVIEW & SPECIFICATIONS --}}
    <div x-show="activeTab === 'overview'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Left 2-Cols: Product Identity & Specifications --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
                    <div class="p-6">
                        <div class="flex flex-col sm:flex-row gap-6">
                            {{-- Product Image --}}
                            <div class="flex-shrink-0">
                                @if($product->image)
                                    <img src="{{ tenant_storage_url($product->image) }}" alt="{{ $product->name }}"
                                         class="w-40 h-40 sm:w-48 sm:h-48 object-cover rounded-2xl border border-gray-200 shadow-xs"
                                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNNCA0aDE2djE2SDRWNHoiIHN0cm9rZT0iI0U1RTdFQiIgc3Ryb2tlLXdpZHRoPSIyIi8+PC9zdmc+';">
                                @else
                                    <div class="w-40 h-40 sm:w-48 sm:h-48 rounded-2xl bg-gray-50 border border-dashed border-gray-300 flex flex-col items-center justify-center text-gray-400">
                                        <i class="fas fa-image text-4xl mb-2 text-gray-300"></i>
                                        <span class="text-xs font-medium">No Image</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Details Grid --}}
                            <div class="flex-1 min-w-0">
                                {{-- SKU / Barcode Pills --}}
                                <div class="flex flex-wrap items-center gap-2 mb-4">
                                    <button type="button" @click="copy('{{ $product->sku }}', 'SKU')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-mono font-bold text-gray-800 transition" title="Click to copy SKU">
                                        <span class="text-gray-400 font-sans font-normal">SKU:</span>
                                        <span>{{ $product->sku }}</span>
                                        <i class="fas fa-copy text-gray-400 hover:text-orange-600 text-2xs ml-0.5"></i>
                                    </button>

                                    @if($product->barcode)
                                    <button type="button" @click="copy('{{ $product->barcode }}', 'Barcode')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-mono font-bold text-gray-800 transition" title="Click to copy Barcode">
                                        <i class="fas fa-barcode text-gray-400"></i>
                                        <span>{{ $product->barcode }}</span>
                                        <i class="fas fa-copy text-gray-400 hover:text-orange-600 text-2xs ml-0.5"></i>
                                    </button>
                                    @endif

                                    @if(!empty($product->serial_number))
                                    <button type="button" @click="copy('{{ $product->serial_number }}', 'Serial #')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-mono font-bold text-gray-800 transition" title="Click to copy Serial #">
                                        <span class="text-gray-400 font-sans font-normal">SN:</span>
                                        <span>{{ $product->serial_number }}</span>
                                        <i class="fas fa-copy text-gray-400 hover:text-orange-600 text-2xs ml-0.5"></i>
                                    </button>
                                    @endif
                                </div>

                                <dl class="grid grid-cols-2 sm:grid-cols-3 gap-3.5 text-xs">
                                    <div class="p-3 bg-gray-50/70 rounded-xl border border-gray-100">
                                        <dt class="text-gray-500 font-medium">Category</dt>
                                        <dd class="mt-0.5 font-bold text-gray-900 text-sm truncate">{{ $product->category->name ?? 'Uncategorized' }}</dd>
                                    </div>
                                    <div class="p-3 bg-gray-50/70 rounded-xl border border-gray-100">
                                        <dt class="text-gray-500 font-medium">Brand</dt>
                                        <dd class="mt-0.5 font-bold text-gray-900 text-sm truncate">{{ $product->brand->name ?? '—' }}</dd>
                                    </div>
                                    <div class="p-3 bg-gray-50/70 rounded-xl border border-gray-100">
                                        <dt class="text-gray-500 font-medium">Unit of Measure</dt>
                                        <dd class="mt-0.5 font-bold text-gray-900 text-sm">{{ $product->unit ?? 'pcs' }}</dd>
                                    </div>
                                    <div class="p-3 bg-gray-50/70 rounded-xl border border-gray-100">
                                        <dt class="text-gray-500 font-medium">Warranty</dt>
                                        <dd class="mt-0.5 font-semibold text-gray-900 text-sm">{{ $product->warranty ?: 'None / Standard' }}</dd>
                                    </div>
                                    <div class="p-3 bg-gray-50/70 rounded-xl border border-gray-100">
                                        <dt class="text-gray-500 font-medium">Custom Field</dt>
                                        <dd class="mt-0.5 font-semibold text-gray-900 text-sm truncate">{{ $product->custom_field ?: '—' }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>

                        {{-- Description --}}
                        @if($product->description)
                        <div class="mt-5 pt-4 border-t border-gray-100">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5 flex items-center gap-1.5">
                                <i class="fas fa-align-left text-gray-400"></i> Product Description
                            </h4>
                            <div class="p-3.5 rounded-xl bg-gray-50/60 border border-gray-100 text-xs sm:text-sm text-gray-800 leading-relaxed whitespace-pre-wrap font-sans">
                                {{ $product->description }}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Technical Specifications & Attributes --}}
                @if(($productSpecificationValues ?? collect())->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
                    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-sliders-h text-orange-500"></i>
                            <span>Technical Specifications &amp; Attributes</span>
                        </h3>
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200">
                            {{ $productSpecificationValues->count() }} Specifications
                        </span>
                    </div>
                    <div class="p-5">
                        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                            @foreach($productSpecificationValues as $productAttribute)
                                <div class="p-3.5 rounded-xl border border-gray-100 bg-gray-50/40">
                                    <dt class="text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $productAttribute['name'] }}</dt>
                                    <dd class="mt-1 text-sm font-bold text-gray-900">
                                        @if($productAttribute['type'] === \App\Modules\Product\Models\ProductAttribute::TYPE_IMAGE)
                                            <img src="{{ url('/storage/' . $productAttribute['value']) }}" alt="{{ $productAttribute['name'] }}" class="h-16 w-16 rounded-xl border border-gray-200 object-cover mt-1">
                                        @elseif($productAttribute['type'] === \App\Modules\Product\Models\ProductAttribute::TYPE_COLOR)
                                            <span class="inline-flex items-center gap-2 mt-1">
                                                <span class="h-4 w-4 rounded-full border border-gray-300 shadow-xs" style="background-color: {{ $productAttribute['value'] }}"></span>
                                                <span class="font-mono">{{ $productAttribute['value'] }}</span>
                                            </span>
                                        @else
                                            {{ $productAttribute['value'] }}
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </div>
                @endif

                {{-- Variants Table (if variable) --}}
                @if($product->isVariable())
                <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
                    <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-tags text-indigo-500"></i>
                            <span>Product Variants Matrix</span>
                        </h3>
                        @hasPermission('products.edit')
                        <a href="{{ route('products.variants.index', $product) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-xs transition border border-indigo-200">
                            <i class="fas fa-edit text-xs"></i> Manage Variants
                        </a>
                        @endhasPermission
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                <tr>
                                    <th class="py-3 pl-5 pr-3 text-left">Variant</th>
                                    <th class="px-3 py-3 text-left">SKU / Barcode</th>
                                    <th class="px-3 py-3 text-right">Selling Price</th>
                                    <th class="px-3 py-3 text-right">Cost</th>
                                    <th class="px-3 py-3 text-right">Stock</th>
                                    <th class="py-3 pr-5 pl-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white text-xs sm:text-sm">
                                @foreach($variants as $variant)
                                <tr class="hover:bg-gray-50/80 transition">
                                    <td class="py-3.5 pl-5 pr-3 font-semibold text-gray-900">
                                        {{ $variant->display_name }}
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <div class="font-mono text-xs font-bold text-gray-800">{{ $variant->sku_or_generated }}</div>
                                    </td>
                                    <td class="px-3 py-3.5 text-right font-bold text-emerald-700">{{ number_format((float) $variant->price, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                    <td class="px-3 py-3.5 text-right text-gray-600">{{ number_format((float) ($variant->cost ?? 0), 2) }}</td>
                                    <td class="px-3 py-3.5 text-right font-extrabold text-gray-900">
                                        {{ number_format((int) $variant->stock_quantity, 0) }} {{ $product->unit ?? 'pcs' }}
                                    </td>
                                    <td class="py-3.5 pr-5 pl-3 text-right">
                                        @if($variant->is_active)
                                            <span class="px-2 py-0.5 text-2xs font-bold rounded-full bg-emerald-100 text-emerald-800">Active</span>
                                        @else
                                            <span class="px-2 py-0.5 text-2xs font-semibold rounded-full bg-gray-100 text-gray-600">Inactive</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>

            {{-- Right 1-Col: Inventory Policy, Tier Pricing & System Info --}}
            <div class="space-y-6">
                {{-- Inventory & Costing Policy --}}
                <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
                    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                        <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-warehouse text-orange-500"></i>
                            <span>Inventory &amp; Valuation Policy</span>
                        </h3>
                    </div>
                    <div class="p-5 space-y-4 text-xs">
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <span class="text-gray-500 font-medium">Cost Flow Method</span>
                            <span class="px-2.5 py-1 rounded-lg font-bold bg-teal-50 text-teal-700 border border-teal-200 uppercase">{{ $product->inventory_method ?? 'FIFO' }} Policy</span>
                        </div>
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <span class="text-gray-500 font-medium">Track Stock Levels</span>
                            <span class="{{ $showTrackInventory ? 'text-emerald-700 font-bold' : 'text-gray-400 font-medium' }}">
                                <i class="fas {{ $showTrackInventory ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i> {{ $showTrackInventory ? 'Enabled' : 'Disabled' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <span class="text-gray-500 font-medium">Manage Stock</span>
                            <span class="font-semibold {{ $product->manage_stock ? 'text-emerald-700' : 'text-gray-500' }}">
                                {{ $product->manage_stock ? 'Yes' : 'No' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Price Tiers --}}
                @if($product->priceTiers && $product->priceTiers->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
                    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                        <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-coins text-emerald-600"></i>
                            <span>Volume &amp; Group Price Tiers</span>
                        </h3>
                    </div>
                    <div class="p-5 space-y-2 text-xs">
                        @foreach($product->priceTiers as $tier)
                        <div class="flex items-center justify-between p-2 rounded-xl bg-gray-50 border border-gray-100">
                            <span class="text-gray-700 font-medium">
                                @if($tier->customer_group)
                                    <span class="capitalize">{{ $tier->customer_group }}</span>
                                @else
                                    Min {{ $tier->min_quantity }}+ {{ $product->unit ?? 'pcs' }}
                                @endif
                            </span>
                            <span class="font-bold text-emerald-700">{{ number_format((float)$tier->price, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- System Metadata --}}
                <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
                    <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                        <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-info-circle text-gray-400"></i>
                            <span>System Information</span>
                        </h3>
                    </div>
                    <div class="p-5 space-y-2.5 text-2xs text-gray-500">
                        <div class="flex items-center justify-between">
                            <span>Product ID</span>
                            <span class="font-mono font-bold text-gray-700">#{{ $product->id }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Created At</span>
                            <span class="text-gray-700">{{ $product->created_at ? $product->created_at->format('M d, Y H:i') : '—' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Last Updated</span>
                            <span class="text-gray-700">{{ $product->updated_at ? $product->updated_at->format('M d, Y H:i') : '—' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 2: WAREHOUSE-WISE STOCK & VALUATION --}}
    <div x-show="activeTab === 'warehouses'" class="space-y-6" style="display: none;">
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-warehouse text-orange-500"></i>
                        <span>Warehouse-wise Stock Distribution</span>
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Real-time inventory levels, cost asset valuation, and retail potential per location.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 bg-white border border-gray-200 rounded-xl text-xs font-bold text-gray-800 shadow-2xs">
                        Total: {{ number_format($totalStockDisplay, 0) }} {{ $product->unit ?? 'pcs' }}
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        <tr>
                            <th class="py-3 pl-5 pr-3 text-left">Warehouse / Branch</th>
                            <th class="px-3 py-3 text-right">In-Stock Qty</th>
                            <th class="px-3 py-3 text-right">Available Serials</th>
                            <th class="px-3 py-3 text-right">Stock Value (Cost)</th>
                            <th class="px-3 py-3 text-right">Stock Value (Retail)</th>
                            <th class="py-3 pr-5 pl-3 text-right">Stock Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white text-xs sm:text-sm">
                        @forelse($warehouseStockList as $whItem)
                        @php
                            $wh = $whItem['warehouse'];
                            $whStock = $whItem['stock'];
                            $whCostVal = $whItem['cost_value'];
                            $whRetailVal = $whItem['retail_value'];
                            $whSerials = $whItem['available_serials'];
                        @endphp
                        <tr class="hover:bg-gray-50/80 transition">
                            <td class="py-3.5 pl-5 pr-3">
                                <div class="font-bold text-gray-900">{{ $wh->name }}</div>
                                @if($wh->code || $wh->address)
                                <div class="text-2xs text-gray-400">{{ $wh->code ? '['.$wh->code.'] ' : '' }}{{ $wh->address }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-right font-extrabold text-gray-900 text-sm">
                                {{ number_format($whStock, 0) }} {{ $product->unit ?? 'pcs' }}
                            </td>
                            <td class="px-3 py-3.5 text-right font-bold text-teal-700">
                                {{ number_format($whSerials, 0) }}
                            </td>
                            <td class="px-3 py-3.5 text-right font-bold text-indigo-700">
                                @if($pinVerified ?? false)
                                    {{ number_format($whCostVal, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                @else
                                    <span class="blur-2xs select-none text-gray-400 font-mono">******</span>
                                    <button type="button" onclick="showPinModal()" class="text-gray-400 hover:text-orange-500 text-3xs ml-1" title="Enter Manager PIN">
                                        <i class="fas fa-lock"></i>
                                    </button>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-right font-bold text-emerald-700">
                                {{ number_format($whRetailVal, 2) }} {{ $storeCurrency ?? 'BDT' }}
                            </td>
                            <td class="py-3.5 pr-5 pl-3 text-right">
                                @if($whStock <= 0)
                                    <span class="px-2.5 py-1 text-2xs font-bold rounded-full bg-rose-50 text-rose-700 border border-rose-200">Out of Stock</span>
                                @elseif($whStock <= (float)($product->min_stock_level ?? 0))
                                    <span class="px-2.5 py-1 text-2xs font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200">Low Stock</span>
                                @else
                                    <span class="px-2.5 py-1 text-2xs font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Optimal</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500 text-xs">
                                No warehouse locations found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50/80 font-bold text-xs sm:text-sm border-t border-gray-200">
                        <tr>
                            <td class="py-3 pl-5 pr-3 text-gray-900">Total Across All Warehouses</td>
                            <td class="px-3 py-3 text-right text-gray-900 font-extrabold">{{ number_format($totalStockDisplay, 0) }} {{ $product->unit ?? 'pcs' }}</td>
                            <td class="px-3 py-3 text-right text-teal-700">{{ number_format($availableSerialsCount, 0) }}</td>
                            <td class="px-3 py-3 text-right text-indigo-700">{{ number_format($totalInventoryCostValue ?? 0, 2) }}</td>
                            <td class="px-3 py-3 text-right text-emerald-700">{{ number_format($totalInventoryRetailValue ?? 0, 2) }}</td>
                            <td class="py-3 pr-5 pl-3 text-right text-emerald-700">Healthy</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- TAB 3: SERIAL / IMEI TRACKING & MANAGEMENT (AJAX POWERED) --}}
    <div x-show="activeTab === 'serials'" class="space-y-6" style="display: none;">
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
            {{-- Header & Fast Filter Bar --}}
            <div class="p-5 border-b border-gray-100 bg-gray-50/60 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-fingerprint text-teal-600"></i>
                        <span>Serial &amp; IMEI Unit Tracking</span>
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Instant search and lifecycle management across all registered physical units.</p>
                </div>

                {{-- Status Pills Bar --}}
                <div class="flex items-center gap-2 flex-wrap text-xs font-bold">
                    <button type="button" @click="serialsStatus = 'all'; fetchSerials(1);" :class="serialsStatus === 'all' ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'" class="px-3 py-1.5 rounded-xl transition shadow-2xs">
                        All: {{ number_format($totalSerialsCount, 0) }}
                    </button>
                    <button type="button" @click="serialsStatus = 'available'; fetchSerials(1);" :class="serialsStatus === 'available' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100'" class="px-3 py-1.5 rounded-xl transition shadow-2xs">
                        Available: {{ number_format($availableSerialsCount, 0) }}
                    </button>
                    <button type="button" @click="serialsStatus = 'sold'; fetchSerials(1);" :class="serialsStatus === 'sold' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100'" class="px-3 py-1.5 rounded-xl transition shadow-2xs">
                        Sold: {{ number_format($soldSerialsCount, 0) }}
                    </button>
                    @if($returnedSerialsCount > 0)
                    <button type="button" @click="serialsStatus = 'returned'; fetchSerials(1);" :class="serialsStatus === 'returned' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100'" class="px-3 py-1.5 rounded-xl transition shadow-2xs">
                        Returned: {{ number_format($returnedSerialsCount, 0) }}
                    </button>
                    @endif
                </div>
            </div>

            {{-- Live Search & Warehouse Filter Toolbar --}}
            <div class="p-4 bg-white border-b border-gray-100 flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text"
                           x-model="serialsSearch"
                           @input.debounce.300ms="fetchSerials(1)"
                           placeholder="Search Serial / IMEI number instantly..."
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-orange-500 focus:bg-white transition">
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <select x-model="serialsWarehouse" @change="fetchSerials(1)" class="w-full sm:w-auto py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-orange-500">
                        <option value="all">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                        @endforeach
                    </select>

                    <select x-model="serialsPerPage" @change="fetchSerials(1)" class="py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-orange-500">
                        <option value="25">25 / page</option>
                        <option value="50">50 / page</option>
                        <option value="100">100 / page</option>
                    </select>
                </div>
            </div>

            {{-- AJAX Serials Table --}}
            <div class="relative overflow-x-auto min-h-[300px]">
                {{-- Loading Spinner Overlay --}}
                <div x-show="serialsLoading" class="absolute inset-0 bg-white/70 backdrop-blur-2xs flex items-center justify-center z-10" style="display: none;">
                    <div class="flex items-center gap-2 px-4 py-2 rounded-xl bg-gray-900 text-white text-xs font-semibold shadow-lg">
                        <i class="fas fa-circle-notch fa-spin text-orange-400"></i>
                        <span>Loading serials...</span>
                    </div>
                </div>

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        <tr>
                            <th class="py-3 pl-5 pr-2 text-left w-12">#</th>
                            <th class="px-3 py-3 text-left">Serial / IMEI</th>
                            <th class="px-3 py-3 text-left">Batch Number</th>
                            <th class="px-3 py-3 text-left">Warehouse</th>
                            <th class="px-3 py-3 text-left">Sales / PO Ref</th>
                            <th class="py-3 pr-5 pl-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white text-xs sm:text-sm">
                        <template x-for="(serial, index) in serialsData" :key="serial.id">
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="py-3 pl-5 pr-2 text-gray-400 font-mono text-xs" x-text="serialsPagination.from + index"></td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-gray-900" x-text="serial.serial_number"></span>
                                        <button type="button" @click="copy(serial.serial_number, 'Serial #')" class="text-gray-300 hover:text-orange-600 text-xs transition" title="Copy serial">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="font-mono text-xs font-semibold text-gray-700" x-text="serial.batch ? serial.batch.batch_number : '—'"></span>
                                </td>
                                <td class="px-3 py-3 text-gray-600" x-text="serial.warehouse ? serial.warehouse.name : '—'"></td>
                                <td class="px-3 py-3">
                                    <template x-if="serial.sales_order_item && serial.sales_order_item.sales_order">
                                        <a :href="'/sales-orders/' + serial.sales_order_item.sales_order_id" target="_blank" class="font-mono text-xs font-bold text-orange-600 hover:underline">
                                            <span x-text="'Order #' + serial.sales_order_item.sales_order.order_number"></span>
                                        </a>
                                    </template>
                                    <template x-if="!serial.sales_order_item || !serial.sales_order_item.sales_order">
                                        <span class="text-gray-400 text-xs">Unsold / In-Stock</span>
                                    </template>
                                </td>
                                <td class="py-3 pr-5 pl-3 text-right">
                                    <template x-if="serial.status === 'available'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-2xs font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fas fa-check-circle"></i> Available
                                        </span>
                                    </template>
                                    <template x-if="serial.status === 'sold'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-2xs font-bold rounded-full bg-rose-50 text-rose-700 border border-rose-200">
                                            <i class="fas fa-shopping-bag"></i> Sold
                                        </span>
                                    </template>
                                    <template x-if="serial.status !== 'available' && serial.status !== 'sold'">
                                        <span class="inline-flex items-center px-2.5 py-0.5 text-2xs font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200" x-text="serial.status"></span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="serialsData.length === 0 && !serialsLoading">
                            <td colspan="6" class="p-8 text-center text-gray-500 text-xs">
                                <i class="fas fa-fingerprint text-gray-300 text-3xl mb-2"></i>
                                <p class="font-semibold text-gray-700">No serial numbers found matching criteria.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- AJAX Pagination Bar --}}
            <div class="px-5 py-3.5 bg-gray-50/80 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <div class="text-gray-500">
                    Showing <span class="font-bold text-gray-800" x-text="serialsPagination.from"></span> to <span class="font-bold text-gray-800" x-text="serialsPagination.to"></span> of <span class="font-bold text-gray-800" x-text="Number(serialsPagination.total).toLocaleString()"></span> units
                </div>

                <div class="flex items-center gap-2">
                    <button type="button"
                            @click="fetchSerials(serialsPage - 1)"
                            :disabled="serialsPage <= 1"
                            class="px-3 py-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-semibold disabled:opacity-50 disabled:cursor-not-allowed transition shadow-2xs">
                        <i class="fas fa-chevron-left mr-1"></i> Previous
                    </button>
                    <span class="px-3 py-1.5 font-bold text-gray-700 bg-white border border-gray-200 rounded-xl shadow-2xs">
                        Page <span x-text="serialsPage"></span> of <span x-text="serialsPagination.last_page"></span>
                    </span>
                    <button type="button"
                            @click="fetchSerials(serialsPage + 1)"
                            :disabled="serialsPage >= serialsPagination.last_page"
                            class="px-3 py-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-semibold disabled:opacity-50 disabled:cursor-not-allowed transition shadow-2xs">
                        Next <i class="fas fa-chevron-right ml-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 4: BATCHES & EXPIRY MANAGEMENT --}}
    <div x-show="activeTab === 'batches'" class="space-y-6" style="display: none;">
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/60 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-layer-group text-teal-600"></i>
                        <span>Product Batches &amp; Expiry Control</span>
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Inventory lots, manufacturing dates, expiry warnings, and lot quantities.</p>
                </div>
                <span class="px-3 py-1 bg-teal-50 text-teal-800 border border-teal-200 rounded-full text-xs font-bold">
                    {{ $batchesList->count() }} Batches ({{ number_format($totalBatchStock, 0) }} {{ $product->unit ?? 'pcs' }})
                </span>
            </div>

            @if($batchesList->isEmpty())
                <div class="p-12 text-center text-gray-500">
                    <i class="fas fa-box-open text-gray-300 text-4xl mb-2"></i>
                    <p class="text-sm font-semibold text-gray-700">No batches created for this product yet.</p>
                    <p class="text-xs text-gray-400 mt-1">Batches are registered when receiving purchase orders or initializing stock.</p>
                </div>
            @else
                <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($batchesList as $batch)
                    <div class="rounded-2xl border border-gray-200 bg-white shadow-xs p-4 hover:border-teal-300 transition-all space-y-3">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('batches.show', $batch->id) }}" target="_blank" class="font-mono font-bold text-sm text-orange-600 hover:underline flex items-center gap-1.5">
                                <i class="fas fa-barcode text-gray-400"></i>
                                <span>{{ $batch->batch_number }}</span>
                                <i class="fas fa-external-link-alt text-2xs opacity-70"></i>
                            </a>
                            <span class="px-3 py-1 bg-gray-50 border border-gray-200 rounded-xl text-xs font-extrabold text-gray-900">
                                {{ number_format((float)$batch->quantity, 0) }} {{ $product->unit ?? 'pcs' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div class="p-2.5 bg-gray-50/70 rounded-xl border border-gray-100">
                                <span class="text-2xs text-gray-400 uppercase block">Warehouse</span>
                                <span class="font-bold text-gray-800">{{ $batch->warehouse->name ?? '—' }}</span>
                            </div>
                            <div class="p-2.5 bg-gray-50/70 rounded-xl border border-gray-100">
                                <span class="text-2xs text-gray-400 uppercase block">Unit Cost</span>
                                @if($pinVerified ?? false)
                                    <span class="font-bold text-gray-800">{{ number_format((float)$batch->unit_cost, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                                @else
                                    <span class="font-bold text-gray-400 blur-2xs select-none font-mono">******</span>
                                    <button type="button" onclick="showPinModal()" class="text-gray-400 hover:text-orange-500 text-3xs ml-1" title="Enter Manager PIN">
                                        <i class="fas fa-lock"></i>
                                    </button>
                                @endif
                            </div>
                            <div class="p-2.5 bg-gray-50/70 rounded-xl border border-gray-100">
                                <span class="text-2xs text-gray-400 uppercase block">Mfg Date</span>
                                <span class="font-medium text-gray-700">{{ $batch->manufacturing_date ? $batch->manufacturing_date->format('Y-m-d') : '—' }}</span>
                            </div>
                            <div class="p-2.5 bg-gray-50/70 rounded-xl border border-gray-100">
                                <span class="text-2xs text-gray-400 uppercase block">Expiry Date</span>
                                @if($batch->expiry_date)
                                    @php $daysRem = $batch->daysUntilExpiry(); @endphp
                                    @if($daysRem !== null && $daysRem < 0)
                                        <span class="font-bold text-rose-700">{{ $batch->expiry_date->format('Y-m-d') }} (Expired)</span>
                                    @elseif($daysRem !== null && $daysRem <= 30)
                                        <span class="font-bold text-amber-700">{{ $batch->expiry_date->format('Y-m-d') }} (Expiring Soon)</span>
                                    @else
                                        <span class="font-bold text-emerald-700">{{ $batch->expiry_date->format('Y-m-d') }}</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">No Expiry</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- TAB 5: STOCK MOVEMENT LEDGER AUDIT --}}
    <div x-show="activeTab === 'movements'" class="space-y-6" style="display: none;">
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
            {{-- Header & Top Controls --}}
            <div class="p-5 border-b border-gray-100 bg-gray-50/60 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-history text-orange-500"></i>
                        <span>Stock Movement &amp; Inventory Audit Ledger</span>
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Chronological record of stock entries, sales deductions, returns, and adjustments with running balance.</p>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    @if(Route::has('stock-ledger.index'))
                    <a href="{{ route('stock-ledger.index', ['product_id' => $product->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold transition shadow-2xs">
                        <i class="fas fa-external-link-alt text-gray-400 text-3xs"></i>
                        <span>Full Ledger Report</span>
                    </a>
                    @endif

                    <button type="button" @click="fetchMovements(movementsPage)" class="p-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 hover:text-orange-600 transition shadow-2xs" title="Refresh Movements">
                        <i class="fas fa-sync-alt text-xs" :class="{'fa-spin': movementsLoading}"></i>
                    </button>
                </div>
            </div>

            {{-- Live Search & Type / Warehouse Filter Toolbar --}}
            <div class="p-4 bg-white border-b border-gray-100 flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text"
                           x-model="movementsSearch"
                           @input.debounce.300ms="fetchMovements(1)"
                           placeholder="Search notes, order reference, or transaction..."
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-orange-500 focus:bg-white transition">
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto flex-wrap">
                    <select x-model="movementsType" @change="fetchMovements(1)" class="py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-orange-500">
                        <option value="all">All Types</option>
                        <option value="in">Stock In</option>
                        <option value="out">Stock Out</option>
                        <option value="adjustment">Adjustment</option>
                        <option value="transfer">Transfer</option>
                        <option value="return_in">Sales Return (In)</option>
                        <option value="return_out">Purchase Return (Out)</option>
                    </select>

                    <select x-model="movementsWarehouse" @change="fetchMovements(1)" class="py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-orange-500">
                        <option value="all">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                        @endforeach
                    </select>

                    <select x-model="movementsPerPage" @change="fetchMovements(1)" class="py-2 px-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-orange-500">
                        <option value="25">25 / page</option>
                        <option value="50">50 / page</option>
                        <option value="100">100 / page</option>
                    </select>
                </div>
            </div>

            {{-- AJAX Movements Table --}}
            <div class="relative overflow-x-auto min-h-[350px]">
                {{-- Loading Spinner Overlay --}}
                <div x-show="movementsLoading" class="absolute inset-0 bg-white/70 backdrop-blur-2xs flex items-center justify-center z-10" style="display: none;">
                    <div class="flex items-center gap-2 px-4 py-2 rounded-xl bg-gray-900 text-white text-xs font-semibold shadow-lg">
                        <i class="fas fa-circle-notch fa-spin text-orange-400"></i>
                        <span>Loading stock movements...</span>
                    </div>
                </div>

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        <tr>
                            <th class="py-3 pl-5 pr-3 text-left">Date &amp; Time</th>
                            <th class="px-3 py-3 text-left">Movement Type</th>
                            <th class="px-3 py-3 text-right">Quantity</th>
                            <th class="px-3 py-3 text-right">Balance Qty</th>
                            <th class="px-3 py-3 text-right">Unit Cost</th>
                            <th class="px-3 py-3 text-left">Warehouse &amp; Batch</th>
                            <th class="px-3 py-3 text-left">Reference &amp; Notes</th>
                            <th class="py-3 pr-5 pl-3 text-left">Initiated By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white text-xs sm:text-sm">
                        <template x-for="move in movementsData" :key="move.id">
                            <tr class="hover:bg-gray-50/80 transition">
                                {{-- Date & Time --}}
                                <td class="py-3 pl-5 pr-3 text-gray-700 font-mono text-xs whitespace-nowrap">
                                    <div class="font-bold text-gray-900" x-text="move.transaction_date"></div>
                                    <div class="text-3xs text-gray-500 font-mono" x-show="move.created_at_time" x-text="move.created_at_time"></div>
                                </td>

                                {{-- Movement Type Badge --}}
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="px-2.5 py-1 text-2xs font-extrabold rounded-full uppercase border"
                                          :class="{
                                              'bg-emerald-50 text-emerald-700 border-emerald-200': move.transaction_type === 'in' || move.transaction_type === 'return_in',
                                              'bg-rose-50 text-rose-700 border-rose-200': move.transaction_type === 'out' || move.transaction_type === 'return_out',
                                              'bg-amber-50 text-amber-700 border-amber-200': move.transaction_type === 'adjustment',
                                              'bg-indigo-50 text-indigo-700 border-indigo-200': move.transaction_type === 'transfer'
                                          }"
                                          x-text="move.transaction_type.replace('_', ' ')">
                                    </span>
                                </td>

                                {{-- Quantity (+ / -) --}}
                                <td class="px-3 py-3 text-right font-extrabold text-sm whitespace-nowrap"
                                    :class="(move.quantity < 0 || move.transaction_type === 'out' || move.transaction_type === 'return_out') ? 'text-rose-700' : 'text-emerald-700'">
                                    <span x-text="(move.quantity < 0 || move.transaction_type === 'out' || move.transaction_type === 'return_out' ? '-' : '+') + formatLedgerQty(Math.abs(move.quantity)) + ' {{ $product->unit ?? 'pcs' }}'"></span>
                                </td>

                                {{-- Balance Quantity --}}
                                <td class="px-3 py-3 text-right font-extrabold text-gray-900 font-mono text-sm whitespace-nowrap">
                                    <span x-text="formatLedgerQty(move.balance_quantity) + ' {{ $product->unit ?? 'pcs' }}'"></span>
                                </td>

                                {{-- Unit Cost --}}
                                <td class="px-3 py-3 text-right font-medium text-gray-700 whitespace-nowrap">
                                    @if($pinVerified ?? false)
                                        <span x-text="Number(move.unit_cost).toFixed(2) + ' {{ $storeCurrency ?? 'BDT' }}'"></span>
                                    @else
                                        <span class="blur-2xs select-none text-gray-400 font-mono">******</span>
                                    @endif
                                </td>

                                {{-- Warehouse & Batch --}}
                                <td class="px-3 py-3 text-gray-700 text-xs">
                                    <div class="font-semibold text-gray-900" x-text="move.warehouse_name"></div>
                                    <template x-if="move.batch_number">
                                        <span class="inline-flex items-center text-3xs font-semibold px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 mt-0.5" x-text="'Batch: ' + move.batch_number"></span>
                                    </template>
                                </td>

                                {{-- Reference & Notes --}}
                                <td class="px-3 py-3 text-xs max-w-xs">
                                    <template x-if="move.reference_url">
                                        <a :href="move.reference_url" target="_blank" class="inline-flex items-center gap-1 font-mono font-bold text-orange-600 hover:text-orange-700 hover:underline">
                                            <span x-text="move.reference_name"></span>
                                            <i class="fas fa-external-link-alt text-3xs"></i>
                                        </a>
                                    </template>
                                    <template x-if="!move.reference_url && move.reference_name">
                                        <span class="font-mono font-bold text-gray-800" x-text="move.reference_name"></span>
                                    </template>
                                    <template x-if="!move.reference_name">
                                        <span class="text-gray-400 font-mono">—</span>
                                    </template>
                                    <template x-if="move.notes">
                                        <div class="text-3xs text-gray-500 line-clamp-1 mt-0.5 truncate" x-text="move.notes" :title="move.notes"></div>
                                    </template>
                                </td>

                                {{-- Initiated By --}}
                                <td class="py-3 pr-5 pl-3 text-gray-600 text-xs whitespace-nowrap" x-text="move.creator_name"></td>
                            </tr>
                        </template>

                        <tr x-show="movementsData.length === 0 && !movementsLoading">
                            <td colspan="8" class="p-8 text-center text-gray-500 text-xs">
                                <i class="fas fa-history text-gray-300 text-3xl mb-2"></i>
                                <p class="font-semibold text-gray-700">No stock movement records found matching criteria.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- AJAX Pagination Bar --}}
            <div class="px-5 py-3.5 bg-gray-50/80 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <div class="text-gray-500">
                    Showing <span class="font-bold text-gray-800" x-text="movementsPagination.from"></span> to <span class="font-bold text-gray-800" x-text="movementsPagination.to"></span> of <span class="font-bold text-gray-800" x-text="Number(movementsPagination.total).toLocaleString()"></span> movements
                </div>

                <div class="flex items-center gap-2">
                    <button type="button"
                            @click="fetchMovements(movementsPage - 1)"
                            :disabled="movementsPage <= 1"
                            class="px-3 py-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-semibold disabled:opacity-50 disabled:cursor-not-allowed transition shadow-2xs">
                        <i class="fas fa-chevron-left mr-1"></i> Previous
                    </button>
                    <span class="px-3 py-1.5 font-bold text-gray-700 bg-white border border-gray-200 rounded-xl shadow-2xs">
                        Page <span x-text="movementsPage"></span> of <span x-text="movementsPagination.last_page || 1"></span>
                    </span>
                    <button type="button"
                            @click="fetchMovements(movementsPage + 1)"
                            :disabled="movementsPage >= movementsPagination.last_page"
                            class="px-3 py-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-semibold disabled:opacity-50 disabled:cursor-not-allowed transition shadow-2xs">
                        Next <i class="fas fa-chevron-right ml-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- INTERACTIVE BARCODE & LABEL PRINT MODAL --}}
    <div x-show="showBarcodeModal"
         class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         style="display: none;"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden border border-gray-200">
            <div class="p-5 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between">
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-barcode text-orange-600"></i>
                    <span>Print Product Barcode Labels</span>
                </h3>
                <button type="button" @click="showBarcodeModal = false" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="p-6 space-y-5">
                {{-- Label Preview Card --}}
                <div class="p-4 rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 text-center flex flex-col items-center justify-center" id="printableBarcodeArea">
                    <div class="font-extrabold text-sm text-gray-900 mb-1 max-w-xs truncate">{{ $product->name }}</div>
                    <div class="font-mono text-xs text-gray-600 mb-2">SKU: {{ $product->sku }}</div>
                    <div class="my-2 bg-white px-4 py-2 rounded-lg border border-gray-200 inline-block shadow-xs">
                        <i class="fas fa-barcode text-4xl tracking-widest text-gray-900"></i>
                        <div class="font-mono text-2xs tracking-widest text-gray-700 mt-1">{{ $product->barcode ?: $product->sku }}</div>
                    </div>
                    <div class="font-black text-base text-gray-900 mt-1">Price: {{ number_format((float)$product->selling_price, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <label class="text-xs font-bold text-gray-700">Number of Labels to Print:</label>
                    <input type="number" x-model="barcodeQty" min="1" max="100" class="w-24 px-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-center focus:ring-2 focus:ring-orange-500">
                </div>
            </div>

            <div class="p-4 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2.5">
                <button type="button" @click="showBarcodeModal = false" class="px-4 py-2 bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 rounded-xl text-xs font-semibold transition">
                    Cancel
                </button>
                <button type="button" @click="window.print()" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                    <i class="fas fa-print"></i> Print Now
                </button>
            </div>
        </div>
    </div>

</div>

@include('reports.partials.manager-pin', ['pinVerified' => $pinVerified ?? false])
@endsection
