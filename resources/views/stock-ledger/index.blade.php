@extends('layouts.app')

@section('title', 'Stock Ledger')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Stock Ledger</h1>
            <p class="text-sm text-gray-500 mt-1">Track all stock transactions and movements</p>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-green-900">{{ session('success') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-success').classList.add('hidden')" class="ml-4 text-green-600 hover:text-green-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Filters Card -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 card-hover smooth-transition">
        <div class="flex items-center space-x-3 mb-6">
            <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-orange-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-filter text-white"></i>
            </div>
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Filter Transactions</h2>
                <p class="text-sm text-gray-500">Search and filter stock ledger entries</p>
            </div>
        </div>
        <form method="GET" action="{{ route('stock-ledger.index') }}" class="space-y-4">
            <!-- Search Bar -->
            <div class="mb-6">
                <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-search mr-1 text-gray-400"></i>Search
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <!-- <i class="fas fa-search text-gray-400"></i> -->
                    </div>
                    <input type="text" 
                           name="search" 
                           id="search" 
                           value="{{ request('search') }}" 
                           placeholder="Search by product name, SKU, batch number, order number, customer, supplier..."
                           class="block w-full pl-12 pr-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition bg-white">
                    @if(request('search'))
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                            <a href="{{ route('stock-ledger.index', array_filter(request()->except('search'))) }}" 
                               class="text-gray-400 hover:text-gray-600 transition-colors"
                               title="Clear search">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                    @endif
                </div>
                <p class="mt-2 text-xs text-gray-500">
                    <i class="fas fa-info-circle mr-1"></i>Search across product names, SKUs, batch numbers, order numbers, customer names, supplier names, and notes
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3 lg:grid-cols-6">
                <div>
                    <label for="product_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-box mr-1 text-gray-400"></i>Product
                    </label>
                    <select name="product_id" id="product_id" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Products</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-warehouse mr-1 text-gray-400"></i>Warehouse
                    </label>
                    <select name="warehouse_id" id="warehouse_id" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="transaction_type" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-exchange-alt mr-1 text-gray-400"></i>Transaction Type
                    </label>
                    <select name="transaction_type" id="transaction_type" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All Types</option>
                        <option value="in" {{ request('transaction_type') == 'in' ? 'selected' : '' }}>Stock In</option>
                        <option value="out" {{ request('transaction_type') == 'out' ? 'selected' : '' }}>Stock Out</option>
                        <option value="adjustment" {{ request('transaction_type') == 'adjustment' ? 'selected' : '' }}>Adjustment</option>
                        <option value="transfer" {{ request('transaction_type') == 'transfer' ? 'selected' : '' }}>Transfer</option>
                    </select>
                </div>

                <div>
                    <label for="reference_type" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-file-invoice mr-1 text-gray-400"></i>Reference Type
                    </label>
                    <select name="reference_type" id="reference_type" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="">All References</option>
                        <option value="App\Models\SalesOrder" {{ request('reference_type') == 'App\Models\SalesOrder' ? 'selected' : '' }}>Sales Order</option>
                        <option value="App\Models\PurchaseOrder" {{ request('reference_type') == 'App\Models\PurchaseOrder' ? 'selected' : '' }}>Purchase Order</option>
                    </select>
                </div>

                <div>
                    <label for="date_from" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>Date From
                    </label>
                    <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>

                <div>
                    <label for="date_to" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>Date To
                    </label>
                    <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('stock-ledger.index') }}" class="inline-flex items-center px-5 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                    <i class="fas fa-times mr-2"></i> Clear
                </a>
                <button type="submit" class="inline-flex items-center px-5 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Summary Statistics -->
    @php
        // Get all transactions for statistics (not just current page)
        $allTransactions = \App\Modules\Inventory\Models\StockLedger::when(request('product_id'), fn($q, $id) => $q->where('product_id', $id))
            ->when(request('warehouse_id'), fn($q, $id) => $q->where('warehouse_id', $id))
            ->when(request('transaction_type'), fn($q, $type) => $q->where('transaction_type', $type))
            ->when(request('date_from'), fn($q, $date) => $q->where('transaction_date', '>=', $date))
            ->when(request('date_to'), fn($q, $date) => $q->where('transaction_date', '<=', $date))
            ->when(request('reference_type'), fn($q, $type) => $q->where('reference_type', $type))
            ->get();
        
        $totalIn = $allTransactions->where('transaction_type', 'in')->sum('quantity');
        $totalOut = abs($allTransactions->where('transaction_type', 'out')->sum('quantity'));
        $totalAdjustments = $allTransactions->where('transaction_type', 'adjustment')->count();
        $totalTransfers = $allTransactions->where('transaction_type', 'transfer')->count();
        
        // Count by reference type
        $salesCount = $allTransactions->filter(function($entry) {
            return $entry->reference_type && str_contains($entry->reference_type, 'SalesOrder');
        })->count();
        $purchaseCount = $allTransactions->filter(function($entry) {
            return $entry->reference_type && str_contains($entry->reference_type, 'PurchaseOrder');
        })->count();
        
        // Count POS vs other sales orders
        $posCount = 0;
        $otherSalesCount = 0;
        $salesOrderRefs = $allTransactions->filter(function($entry) {
            return $entry->reference_type && str_contains($entry->reference_type, 'SalesOrder');
        })->pluck('reference_id')->unique();
        
        if ($salesOrderRefs->isNotEmpty()) {
            $salesOrders = \App\Modules\Sales\Models\SalesOrder::whereIn('id', $salesOrderRefs)->get();
            $posCount = $salesOrders->where('order_type', 'pos')->count();
            $otherSalesCount = $salesOrders->where('order_type', '!=', 'pos')->count();
        }
    @endphp
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-green-100 mb-1">Stock In</p>
                    <p class="text-2xl font-bold">{{ number_format($totalIn, 2) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-arrow-down text-2xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-red-100 mb-1">Stock Out</p>
                    <p class="text-2xl font-bold">{{ number_format($totalOut, 2) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-arrow-up text-2xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-blue-100 mb-1">Sales Orders</p>
                    <p class="text-2xl font-bold">{{ $salesCount }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-shopping-cart text-2xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-purple-100 mb-1">Purchase Orders</p>
                    <p class="text-2xl font-bold">{{ $purchaseCount }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-shopping-bag text-2xl"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Transaction Type Breakdown -->
    @if($posCount > 0 || $otherSalesCount > 0 || $purchaseCount > 0)
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
            <i class="fas fa-chart-pie mr-2 text-orange-600"></i>
            Transaction Type Breakdown
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-orange-50 rounded-lg p-4 border border-orange-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-orange-700">POS Transactions</p>
                        <p class="text-2xl font-bold text-orange-900 mt-1">{{ $posCount }}</p>
                    </div>
                    <i class="fas fa-cash-register text-3xl text-orange-400"></i>
                </div>
            </div>
            <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-blue-700">Other Sales Orders</p>
                        <p class="text-2xl font-bold text-blue-900 mt-1">{{ $otherSalesCount }}</p>
                    </div>
                    <i class="fas fa-shopping-cart text-3xl text-blue-400"></i>
                </div>
            </div>
            <div class="bg-green-50 rounded-lg p-4 border border-green-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-green-700">Purchase Orders</p>
                        <p class="text-2xl font-bold text-green-900 mt-1">{{ $purchaseCount }}</p>
                    </div>
                    <i class="fas fa-shopping-bag text-3xl text-green-400"></i>
                </div>
            </div>
        </div>
        @if($posCount > 0 && $otherSalesCount == 0 && $purchaseCount == 0)
        <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
            <p class="text-sm text-yellow-800">
                <i class="fas fa-info-circle mr-1"></i>
                <strong>Note:</strong> Only POS transactions found. To see other transactions:
                <ul class="list-disc list-inside mt-2 ml-4 space-y-1">
                    <li>Complete sales orders (non-POS) to create stock ledger entries</li>
                    <li>Receive purchase orders to create stock ledger entries</li>
                </ul>
            </p>
        </div>
        @endif
    </div>
    @endif

    <!-- Stock Ledger Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-gray-100">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-history text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Transaction History</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            <span class="font-semibold">{{ $stockLedger->total() }}</span> total entries
                            @if($stockLedger->currentPage() > 1)
                                | Page {{ $stockLedger->currentPage() }} of {{ $stockLedger->lastPage() }}
                            @endif
                            @if(request('search'))
                                | <span class="text-orange-600 font-semibold">Search: "{{ request('search') }}"</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    @if(request()->hasAny(['search', 'product_id', 'warehouse_id', 'transaction_type', 'reference_type', 'date_from', 'date_to']))
                        <span class="px-3 py-1 bg-orange-100 text-orange-800 text-xs font-semibold rounded-full">
                            <i class="fas fa-filter mr-1"></i>Filtered
                        </span>
                    @endif
                    @if(request('search'))
                        <a href="{{ route('stock-ledger.index', array_filter(request()->except('search'))) }}" 
                           class="px-3 py-1 bg-red-100 text-red-800 text-xs font-semibold rounded-full hover:bg-red-200 transition-colors">
                            <i class="fas fa-times mr-1"></i>Clear Search
                        </a>
                    @endif
                </div>
            </div>
        </div>
        <!-- Top horizontal scroll (mirrors bottom when table overflows) -->
        <div id="stock-ledger-table-scroll-top" class="overflow-x-auto overflow-y-hidden border-b border-gray-100 bg-gray-50/50" style="height: 14px; max-height: 14px; display: none;">
            <div id="stock-ledger-table-scroll-spacer" style="height: 1px; min-width: 1px;"></div>
        </div>
        <div id="stock-ledger-table-scroll-main" class="overflow-x-auto">
            <table id="stock-ledger-table" class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gradient-to-r from-gray-50 to-slate-50">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-calendar-alt mr-2 text-gray-500"></i>Date
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-box mr-2 text-gray-500"></i>Product
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-warehouse mr-2 text-gray-500"></i>Warehouse
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-exchange-alt mr-2 text-gray-500"></i>Type
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-file-invoice mr-2 text-gray-500"></i>Reference
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-cubes mr-2 text-gray-500"></i>Quantity
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-dollar-sign mr-2 text-gray-500"></i>Unit Cost
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-money-bill-wave mr-2 text-gray-500"></i>Total Cost
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-balance-scale mr-2 text-gray-500"></i>Balance Qty
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($stockLedger as $entry)
                    @php
                        $rowBgClass = '';
                        $borderColor = '';
                        if ($entry->transaction_type === 'in') {
                            $rowBgClass = 'hover:bg-green-50';
                            $borderColor = 'border-green-400';
                        } elseif ($entry->transaction_type === 'out') {
                            $rowBgClass = 'hover:bg-red-50';
                            $borderColor = 'border-red-400';
                        } elseif ($entry->transaction_type === 'adjustment') {
                            $rowBgClass = 'hover:bg-yellow-50';
                            $borderColor = 'border-yellow-400';
                        } else {
                            $rowBgClass = 'hover:bg-blue-50';
                            $borderColor = 'border-blue-400';
                        }
                    @endphp
                    <tr class="{{ $rowBgClass }} smooth-transition border-l-4 {{ $borderColor }}">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-2">
                                <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-calendar-alt text-gray-600 text-xs"></i>
                                </div>
                                <div>
                                    <div class="text-sm text-gray-900 font-semibold">{{ $entry->transaction_date->format('Y-m-d') }}</div>
                                    <div class="text-xs text-gray-500">{{ $entry->created_at->format('h:i A') }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-start space-x-2">
                                <div class="flex-shrink-0 w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-box text-orange-600 text-xs"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-semibold text-gray-900 truncate">{{ $entry->product->name ?? 'N/A' }}</div>
                                    @if($entry->product && $entry->product->sku)
                                        <div class="text-xs text-gray-500 font-mono mt-0.5">SKU: {{ $entry->product->sku }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-warehouse text-gray-400 text-xs"></i>
                                <div class="text-sm text-gray-700 font-medium">{{ $entry->warehouse->name ?? 'N/A' }}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @php
                                $typeColors = [
                                    'in' => 'bg-green-100 text-green-800',
                                    'out' => 'bg-red-100 text-red-800',
                                    'adjustment' => 'bg-yellow-100 text-yellow-800',
                                    'transfer' => 'bg-blue-100 text-blue-800',
                                ];
                                $colorClass = $typeColors[$entry->transaction_type] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $colorClass }}">
                                <i class="fas {{ $entry->transaction_type === 'in' ? 'fa-arrow-down' : ($entry->transaction_type === 'out' ? 'fa-arrow-up' : ($entry->transaction_type === 'adjustment' ? 'fa-adjust' : 'fa-exchange-alt')) }} mr-1"></i>
                                {{ ucfirst($entry->transaction_type) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($entry->reference_type && $entry->reference_id)
                                @php
                                    $referenceType = $entry->reference_type;
                                    $normalizedType = str_replace(['App\\Models\\', 'App\\Modules\\Sales\\Models\\', 'App\\Modules\\Purchase\\Models\\', 'App\\Modules\\Product\\Models\\'], '', $referenceType);
                                    $isSalesOrder = str_contains($normalizedType, 'SalesOrder') || $normalizedType === 'SalesOrder';
                                    $isPurchaseOrder = str_contains($normalizedType, 'PurchaseOrder') || $normalizedType === 'PurchaseOrder';
                                    $isOpeningStock = $referenceType === 'opening_stock' || str_contains($normalizedType, 'OpeningStock') || $entry->transaction_type === 'opening_stock';
                                    
                                    // Try to get reference from relationship first if loaded
                                    $reference = $entry->relationLoaded('reference') ? $entry->reference : null;
                                    
                                    // If reference is not loaded, try to load it safely
                                    if (!$reference && $entry->reference_id) {
                                        try {
                                            if ($isSalesOrder) {
                                                $reference = \App\Modules\Sales\Models\SalesOrder::with('customer')->find($entry->reference_id);
                                            } elseif ($isPurchaseOrder) {
                                                $reference = \App\Modules\Purchase\Models\PurchaseOrder::with('supplier')->find($entry->reference_id);
                                            } elseif ($isOpeningStock) {
                                                $reference = $entry->product ?? \App\Modules\Product\Models\Product::find($entry->reference_id);
                                            }
                                        } catch (\Throwable $e) {
                                            $reference = null;
                                        }
                                    }
                                    
                                    // Determine sales order type
                                    $salesOrderType = null;
                                    if ($isSalesOrder && $reference) {
                                        $salesOrderType = $reference->order_type ?? 'retail';
                                    }
                                    $isPOS = $salesOrderType === 'pos';
                                    $isOnline = $salesOrderType === 'online';
                                    $isWholesale = $salesOrderType === 'wholesale';
                                @endphp
                                @if($isOpeningStock)
                                    <div class="flex items-center space-x-2">
                                        <span class="px-2 py-1 bg-emerald-100 text-emerald-800 text-xs font-semibold rounded-full">
                                            <i class="fas fa-box-open mr-1"></i>Opening Stock
                                        </span>
                                        @if($reference && isset($reference->name))
                                            <span class="text-xs text-gray-600 font-medium">{{ $reference->name }}</span>
                                        @endif
                                    </div>
                                @elseif($reference)
                                    @if($isSalesOrder)
                                        <div class="flex items-center space-x-2 flex-wrap">
                                            @if($isPOS)
                                                <span class="px-2 py-1 bg-orange-100 text-orange-800 text-xs font-semibold rounded-full">
                                                    <i class="fas fa-cash-register mr-1"></i>POS
                                                </span>
                                            @elseif($isOnline)
                                                <span class="px-2 py-1 bg-purple-100 text-purple-800 text-xs font-semibold rounded-full">
                                                    <i class="fas fa-globe mr-1"></i>Online
                                                </span>
                                            @elseif($isWholesale)
                                                <span class="px-2 py-1 bg-indigo-100 text-indigo-800 text-xs font-semibold rounded-full">
                                                    <i class="fas fa-boxes mr-1"></i>Wholesale
                                                </span>
                                            @else
                                                <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded-full">
                                                    <i class="fas fa-shopping-cart mr-1"></i>Retail
                                                </span>
                                            @endif
                                            <a href="{{ route('sales-orders.show', $entry->reference_id) }}" class="text-blue-600 hover:text-blue-900 font-medium text-sm" title="View Sales Order">
                                                #{{ $reference->order_number ?? $entry->reference_id }}
                                                <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                                            </a>
                                        </div>
                                        @if($reference->customer)
                                            <div class="text-xs text-gray-500 mt-1">
                                                <i class="fas fa-user mr-1"></i>{{ $reference->customer->name }}
                                            </div>
                                        @endif
                                        @if($isPOS && $reference->payment_method)
                                            <div class="text-xs text-gray-500 mt-1">
                                                <i class="fas fa-credit-card mr-1"></i>{{ ucfirst(str_replace('_', ' ', $reference->payment_method)) }}
                                            </div>
                                        @endif
                                    @elseif($isPurchaseOrder)
                                        <div class="flex items-center space-x-2">
                                            <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full">
                                                <i class="fas fa-shopping-bag mr-1"></i>Purchase
                                            </span>
                                            <a href="{{ route('purchase-orders.show', $entry->reference_id) }}" class="text-green-600 hover:text-green-900 font-medium text-sm" title="View Purchase Order">
                                                #{{ $reference->po_number ?? $entry->reference_id }}
                                                <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                                            </a>
                                        </div>
                                        @if($reference->supplier)
                                            <div class="text-xs text-gray-500 mt-1">
                                                <i class="fas fa-truck mr-1"></i>{{ $reference->supplier->name }}
                                            </div>
                                        @endif
                                        @if($reference->status)
                                            <div class="text-xs text-gray-500 mt-1">
                                                <i class="fas fa-info-circle mr-1"></i>Status: {{ ucfirst(str_replace('_', ' ', $reference->status)) }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-xs text-gray-500">{{ class_basename($entry->reference_type) }} #{{ $entry->reference_id }}</span>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400 italic">
                                        @if($isPurchaseOrder)
                                            Purchase Order #{{ $entry->reference_id }} (not found)
                                        @elseif($isSalesOrder)
                                            Sales Order #{{ $entry->reference_id }} (not found)
                                        @else
                                            {{ class_basename($entry->reference_type) }} #{{ $entry->reference_id }} (not found)
                                        @endif
                                    </span>
                                @endif
                            @else
                                <span class="text-xs text-gray-400 italic">No reference</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-semibold {{ $entry->quantity >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $entry->quantity >= 0 ? '+' : '' }}{{ number_format(abs($entry->quantity), 2) }}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-500">{{ number_format($entry->unit_cost ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm text-gray-900">{{ number_format($entry->total_cost ?? (abs($entry->quantity) * ($entry->unit_cost ?? 0)), 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-semibold {{ $entry->balance_quantity >= 0 ? 'text-gray-900' : 'text-red-600' }}">
                                {{ number_format($entry->balance_quantity, 2) }}
                            </div>
                            @if($entry->batch)
                                <div class="text-xs text-orange-600 mt-1">Batch: {{ $entry->batch->batch_number }}</div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-6 py-8 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <p class="text-lg text-gray-600 font-semibold mb-2">No Stock Transactions Found</p>
                                <p class="text-sm text-gray-500">No stock ledger entries match your filters.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $stockLedger->appends(request()->query())->links() }}
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-dismiss alerts
        var successAlert = document.getElementById('alert-success');
        if (successAlert) {
            setTimeout(function() { successAlert.classList.add('hidden'); }, 5000);
        }
        // Dual horizontal scroll (top + bottom) for stock ledger table
        (function initStockLedgerTableScrollSync() {
            var scrollTop = document.getElementById('stock-ledger-table-scroll-top');
            var scrollMain = document.getElementById('stock-ledger-table-scroll-main');
            var table = document.getElementById('stock-ledger-table');
            var spacer = document.getElementById('stock-ledger-table-scroll-spacer');
            if (!scrollTop || !scrollMain || !table || !spacer) return;
            function updateTopScroll() {
                var tw = table.scrollWidth;
                var mw = scrollMain.clientWidth;
                spacer.style.minWidth = tw + 'px';
                scrollTop.style.display = tw > mw ? 'block' : 'none';
                scrollTop.scrollLeft = scrollMain.scrollLeft;
            }
            function syncScroll(from, to) { to.scrollLeft = from.scrollLeft; }
            scrollTop.addEventListener('scroll', function() { syncScroll(scrollTop, scrollMain); });
            scrollMain.addEventListener('scroll', function() { syncScroll(scrollMain, scrollTop); });
            requestAnimationFrame(function() { requestAnimationFrame(updateTopScroll); });
            if (typeof ResizeObserver !== 'undefined') {
                var ro = new ResizeObserver(updateTopScroll);
                ro.observe(table);
            }
        })();
    });
</script>
@endsection
