@extends('layouts.app')

@section('title', 'Purchase Report & Procurement Analysis')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumbs & Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-indigo-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Purchase Report</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-shopping-bag text-indigo-600 mr-3"></i>
                Purchase & Procurement Report
            </h1>
            <p class="text-sm text-gray-600 mt-1">Sourcing ledger, vendor payables, and product purchase velocity analysis.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.purchase.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.purchase.export', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            @unless($pinVerified ?? false)
                <button type="button" onclick="showPinModal()" class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                    <i class="fas fa-lock mr-2"></i>Unlock Amounts
                </button>
            @endunless
        </div>
    </div>

    <!-- Mode Tabs -->
    <div class="mb-6 border-b border-gray-200">
        <nav class="-mb-px flex space-x-6">
            <a href="{{ route('reports.purchase', array_merge(request()->except('report_type', 'page'), ['report_type' => 'all_products'])) }}"
               class="pb-4 px-1 border-b-2 font-bold text-sm flex items-center {{ $reportType === 'all_products' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-chart-pie mr-2"></i>Financial & Sourcing Summary
            </a>
            <a href="{{ route('reports.purchase', array_merge(request()->except('report_type', 'page'), ['report_type' => 'per_product'])) }}"
               class="pb-4 px-1 border-b-2 font-bold text-sm flex items-center {{ $reportType === 'per_product' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-boxes mr-2"></i>Product Sourcing Velocity
            </a>
            <a href="{{ route('reports.purchase', array_merge(request()->except('report_type', 'page'), ['report_type' => 'per_order'])) }}"
               class="pb-4 px-1 border-b-2 font-bold text-sm flex items-center {{ $reportType === 'per_order' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-file-invoice mr-2"></i>Purchase Orders Ledger
            </a>
        </nav>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.purchase') }}" class="space-y-4">
            <input type="hidden" name="report_type" value="{{ $reportType }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Time Period -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Time Period</label>
                    <select name="period" id="period" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Today</option>
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>This Week</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>This Month</option>
                        <option value="yearly" {{ $period === 'yearly' ? 'selected' : '' }}>This Year</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <!-- Supplier Filter -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Supplier / Vendor</label>
                    <select name="supplier_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ (string)$supplierId === (string)$sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Warehouse / Branch -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Warehouse / Branch</label>
                    <select name="warehouse_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string)$warehouseId === (string)$wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Category</label>
                    <select name="category_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string)$categoryId === (string)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Purchase Status -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">PO Status</label>
                    <select name="purchase_status" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="active" {{ $purchaseStatus === 'active' ? 'selected' : '' }}>All Active (Received/Approved)</option>
                        <option value="received" {{ $purchaseStatus === 'received' ? 'selected' : '' }}>Received</option>
                        <option value="partially_received" {{ $purchaseStatus === 'partially_received' ? 'selected' : '' }}>Partially Received</option>
                        <option value="approved" {{ $purchaseStatus === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="draft" {{ $purchaseStatus === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="all" {{ $purchaseStatus === 'all' ? 'selected' : '' }}>All (Including Cancelled)</option>
                    </select>
                </div>

                <!-- Payment Status -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="">All Payments</option>
                        <option value="paid" {{ $paymentStatus === 'paid' ? 'selected' : '' }}>Fully Paid</option>
                        <option value="partial" {{ $paymentStatus === 'partial' ? 'selected' : '' }}>Partially Paid</option>
                        <option value="due" {{ $paymentStatus === 'due' ? 'selected' : '' }}>Due / Unpaid</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Search, Dates, Apply -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 pt-2 border-t border-gray-100">
                <div id="dateFromContainer" class="lg:col-span-1" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                </div>
                <div id="dateToContainer" class="lg:col-span-1" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                </div>
                <div class="lg:col-span-3">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search PO / Supplier / Product</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Filter by PO#, Supplier, Product name or SKU..."
                            class="w-full pl-9 rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                </div>
                <div class="flex items-end space-x-2 lg:col-span-1">
                    <a href="{{ route('reports.purchase', ['report_type' => $reportType]) }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Total Invoiced Spend -->
        <div class="bg-gradient-to-br from-indigo-600 to-blue-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-100 mb-1">Total Purchases Invoiced</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalCost, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-indigo-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-indigo-100 mt-1.5 opacity-90"><i class="fas fa-file-invoice mr-1"></i>{{ number_format($totalOrders) }} POs (Avg: {{ number_format($averageOrderValue, 2) }} {{ $currency }})</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-shopping-bag text-2xl text-indigo-100"></i>
                </div>
            </div>
        </div>

        <!-- Paid to Suppliers -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Paid to Suppliers</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalPaid, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-emerald-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-emerald-100 mt-1.5 opacity-90"><i class="fas fa-check-circle mr-1"></i>Settled cash/bank outflow</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-money-bill-wave text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Outstanding Dues / Payables -->
        <div class="bg-gradient-to-br from-rose-600 to-red-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-100 mb-1">Payable Dues to Vendors</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalDue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-rose-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-rose-100 mt-1.5 opacity-90"><i class="fas fa-exclamation-triangle mr-1"></i>Outstanding accounts payable</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-hand-holding-usd text-2xl text-rose-100"></i>
                </div>
            </div>
        </div>

        <!-- Volume Sourced & Discounts -->
        <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Total Sourced Volume</p>
                    <p class="text-2xl font-extrabold">{{ number_format($totalQuantity, 2) }} <span class="text-xs font-normal">units</span></p>
                    <p class="text-xs text-amber-100 mt-1.5 opacity-90">
                        <i class="fas fa-tags mr-1"></i>Discounts: {{ number_format($totalDiscount, 2) }} {{ $currency }}
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-boxes text-2xl text-amber-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Filter Info Banner -->
    <div class="bg-indigo-50/70 border border-indigo-200 p-4 mb-6 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-sm">
        <div class="flex items-center text-indigo-900 font-medium">
            <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center mr-3 flex-shrink-0">
                <i class="fas fa-calendar-check text-sm"></i>
            </div>
            <div>
                <span>Period:</span>
                <span class="font-bold ml-1 text-indigo-950">{{ ucfirst($period) }}</span>
                <span class="text-indigo-700 ml-1">({{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }})</span>
            </div>
        </div>
        <div class="flex items-center space-x-2 text-xs font-semibold text-gray-600">
            <span class="px-2.5 py-1 bg-white border border-gray-200 rounded-lg">Status: {{ ucfirst($purchaseStatus) }}</span>
            <span class="px-2.5 py-1 bg-white border border-gray-200 rounded-lg">Mode: {{ $reportType === 'per_product' ? 'Product Velocity' : ($reportType === 'per_order' ? 'Orders Ledger' : 'Financial Summary') }}</span>
        </div>
    </div>

    <!-- Report Body Content -->
    @if($reportType === 'per_product')
        <!-- Mode 2: Per-Product Sourcing Velocity -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Product Sourcing & Unit Cost Breakdown</h2>
                    <p class="text-xs text-gray-500">Purchased quantities, inventory levels, and average unit procurement costs</p>
                </div>
                <div class="text-xs font-semibold text-gray-500">
                    Showing {{ $purchaseData->firstItem() ?? 0 }} - {{ $purchaseData->lastItem() ?? 0 }} of {{ $purchaseData->total() }} products
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product & SKU</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Category</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Current Stock</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Qty Sourced</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Avg Cost / Unit</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total Purchase Cost</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Orders</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($purchaseData as $item)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 text-sm">{{ $item->product_name }}</div>
                                    <div class="text-xs text-gray-500 font-mono">{{ $item->sku ?? 'No SKU' }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-xs rounded-md">{{ $item->category_name ?? 'Uncategorized' }}</span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-700">
                                    {{ number_format($item->current_stock ?? 0, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-gray-900">
                                    {{ number_format($item->total_quantity_purchased, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700 font-medium">
                                    @if($pinVerified ?? false)
                                        {{ number_format((float)($item->avg_unit_cost ?? 0), 2) }} {{ $currency }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-indigo-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($item->total_cost, 2) }} {{ $currency }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700 font-medium">
                                    {{ number_format($item->total_orders) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                    <div class="w-16 h-16 mx-auto mb-3 bg-indigo-50 rounded-full flex items-center justify-center text-indigo-400">
                                        <i class="fas fa-boxes text-2xl"></i>
                                    </div>
                                    <p class="text-base font-semibold text-gray-700">No Product Purchase Records Found</p>
                                    <p class="text-xs text-gray-500 mt-1">Try adjusting your filter dates or categories.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($purchaseData->count() > 0)
                    <tfoot class="bg-slate-50 font-bold border-t-2 border-slate-200">
                        <tr>
                            <td colspan="3" class="px-5 py-4 text-sm text-gray-900 uppercase">Grand Total Sourced</td>
                            <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalQuantity, 2) }}</td>
                            <td class="px-5 py-4 text-right text-xs text-gray-500">-</td>
                            <td class="px-5 py-4 text-right text-sm text-indigo-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($totalCost, 2) }} {{ $currency }}
                                @else
                                    <span class="blur-sm">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalOrders) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>

            @if($purchaseData->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $purchaseData->links() }}
            </div>
            @endif
        </div>

    @elseif($reportType === 'per_order')
        <!-- Mode 3: Purchase Orders Ledger -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Purchase Orders Transaction Ledger</h2>
                    <p class="text-xs text-gray-500">Chronological supplier bills, discounts, tax, shipping, and payments</p>
                </div>
                <div class="text-xs font-semibold text-gray-500">
                    Showing {{ $purchaseData->firstItem() ?? 0 }} - {{ $purchaseData->lastItem() ?? 0 }} of {{ $purchaseData->total() }} orders
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">PO #</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Date</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Supplier</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Branch</th>
                            <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Subtotal</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Discount</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Net Total</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Paid</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Due</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($purchaseData as $po)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap text-sm font-bold text-indigo-600 font-mono">
                                    {{ $po->po_number }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-600 font-mono">
                                    {{ \Carbon\Carbon::parse($po->order_date)->format('M d, Y') }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                    {{ $po->supplier_name ?? 'Walk-in Vendor' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                                    {{ $po->warehouse_name ?? 'Default' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center">
                                    @php
                                        $statusClass = match($po->status) {
                                            'received' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                            'partially_received' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'approved' => 'bg-blue-100 text-blue-800 border-blue-200',
                                            'cancelled' => 'bg-rose-100 text-rose-800 border-rose-200',
                                            default => 'bg-gray-100 text-gray-800 border-gray-200',
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full border {{ $statusClass }}">
                                        {{ ucfirst(str_replace('_', ' ', $po->status)) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                    {{ number_format($po->subtotal, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-rose-600">
                                    -{{ number_format($po->discount_amount, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-gray-900">
                                    @if($pinVerified ?? false)
                                        {{ number_format($po->total_amount, 2) }} {{ $currency }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-emerald-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($po->paid_amount, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold {{ $po->due_amount > 0 ? 'text-rose-600' : 'text-gray-400' }}">
                                    @if($pinVerified ?? false)
                                        {{ number_format($po->due_amount, 2) }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                    <div class="w-16 h-16 mx-auto mb-3 bg-indigo-50 rounded-full flex items-center justify-center text-indigo-400">
                                        <i class="fas fa-file-invoice text-2xl"></i>
                                    </div>
                                    <p class="text-base font-semibold text-gray-700">No Purchase Orders Found</p>
                                    <p class="text-xs text-gray-500 mt-1">Try adjusting your filter dates or supplier selections.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($purchaseData->count() > 0)
                    <tfoot class="bg-slate-50 font-bold border-t-2 border-slate-200">
                        <tr>
                            <td colspan="5" class="px-5 py-4 text-sm text-gray-900 uppercase">Filtered Grand Total</td>
                            <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalSubtotal, 2) }}</td>
                            <td class="px-5 py-4 text-right text-sm text-rose-600">-{{ number_format($totalDiscount, 2) }}</td>
                            <td class="px-5 py-4 text-right text-sm text-gray-900">
                                @if($pinVerified ?? false)
                                    {{ number_format($totalCost, 2) }} {{ $currency }}
                                @else
                                    <span class="blur-sm">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right text-sm text-emerald-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($totalPaid, 2) }}
                                @else
                                    <span class="blur-sm">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right text-sm text-rose-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($totalDue, 2) }}
                                @else
                                    <span class="blur-sm">******</span>
                                @endif
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>

            @if($purchaseData->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $purchaseData->links() }}
            </div>
            @endif
        </div>

    @else
        <!-- Mode 1: Financial & Sourcing Summary -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Financial Statement Breakdown -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-file-invoice-dollar text-indigo-600 mr-2.5"></i>
                    Procurement Financial Statement
                </h2>
                <div class="space-y-3">
                    <div class="flex items-center justify-between py-2 border-b border-gray-100 text-sm">
                        <span class="text-gray-600">Gross Sourcing Subtotal</span>
                        <span class="font-bold text-gray-900">{{ number_format($totalSubtotal, 2) }} {{ $currency }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-gray-100 text-sm">
                        <span class="text-rose-600 font-medium">Supplier Discounts Received</span>
                        <span class="font-bold text-rose-600">- {{ number_format($totalDiscount, 2) }} {{ $currency }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-gray-100 text-sm">
                        <span class="text-blue-600 font-medium">Tax / VAT Incurred</span>
                        <span class="font-bold text-blue-600">+ {{ number_format($totalTax, 2) }} {{ $currency }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-gray-100 text-sm">
                        <span class="text-indigo-600 font-medium">Shipping / Freight Charges</span>
                        <span class="font-bold text-indigo-600">+ {{ number_format($totalShipping, 2) }} {{ $currency }}</span>
                    </div>
                    <div class="flex items-center justify-between py-3 bg-indigo-50/70 px-4 rounded-xl text-base font-bold text-indigo-950">
                        <span>Net Invoiced Purchase Cost</span>
                        <span>
                            @if($pinVerified ?? false)
                                {{ number_format($totalCost, 2) }} {{ $currency }}
                            @else
                                <span class="blur-sm select-none">******</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-gray-100 text-sm">
                        <span class="text-emerald-700 font-semibold">Total Paid to Suppliers</span>
                        <span class="font-bold text-emerald-700">
                            @if($pinVerified ?? false)
                                {{ number_format($totalPaid, 2) }} {{ $currency }}
                            @else
                                <span class="blur-sm select-none">******</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex items-center justify-between py-2 text-sm">
                        <span class="text-rose-700 font-semibold">Outstanding Due / Payables</span>
                        <span class="font-bold text-rose-700">
                            @if($pinVerified ?? false)
                                {{ number_format($totalDue, 2) }} {{ $currency }}
                            @else
                                <span class="blur-sm select-none">******</span>
                            @endif
                        </span>
                    </div>
                </div>
            </div>

            <!-- Top 5 Sourcing Suppliers -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-truck-loading text-emerald-600 mr-2.5"></i>
                    Top Suppliers by Spend
                </h2>
                <div class="space-y-3">
                    @forelse($purchaseData['top_suppliers'] as $sup)
                        <div class="p-3 bg-slate-50 rounded-xl flex items-center justify-between">
                            <div>
                                <p class="font-bold text-gray-900 text-sm">{{ $sup->name ?? 'Unknown Supplier' }}</p>
                                <p class="text-xs text-gray-500">{{ $sup->order_count }} purchase orders</p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-indigo-600 text-sm">
                                    @if($pinVerified ?? false)
                                        {{ number_format((float)$sup->total_spend, 2) }} {{ $currency }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </p>
                                <p class="text-xs {{ $sup->total_due > 0 ? 'text-rose-600 font-semibold' : 'text-emerald-600' }}">
                                    @if($pinVerified ?? false)
                                        Due: {{ number_format((float)$sup->total_due, 2) }} {{ $currency }}
                                    @else
                                        Due: <span class="blur-sm select-none">****</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 py-4 text-center">No supplier spend data available for this period.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Top 5 Purchased Products -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                <i class="fas fa-box text-blue-600 mr-2.5"></i>
                Top Procured Products by Volume & Spend
            </h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">Product Name</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">SKU</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">Category</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-600 uppercase">Qty Procured</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-600 uppercase">Total Spend</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($purchaseData['top_products'] as $prod)
                            <tr>
                                <td class="px-4 py-3 text-sm font-bold text-gray-900">{{ $prod->name }}</td>
                                <td class="px-4 py-3 text-xs font-mono text-gray-500">{{ $prod->sku }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600">{{ $prod->category_name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-right text-sm font-bold text-gray-900">{{ number_format((float)$prod->total_qty, 2) }}</td>
                                <td class="px-4 py-3 text-right text-sm font-bold text-indigo-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format((float)$prod->total_cost, 2) }} {{ $currency }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500">No products procured in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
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
