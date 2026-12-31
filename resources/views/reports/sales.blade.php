@extends('layouts.app')

@section('title', 'Sales Analysis & Financial Report')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumbs & Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-blue-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Sales Analysis</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-chart-line text-blue-600 mr-3"></i>
                Sales Analysis & Financial Ledger
            </h1>
            <p class="text-sm text-gray-600 mt-1">Multi-dimensional operational sales, profit margins, cash collections, and receivable dues.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.sales.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.sales.export', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
        </div>
    </div>

    <!-- Report Mode Navigation Tabs -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-2 mb-6 flex flex-wrap gap-2">
        <a href="{{ route('reports.sales', array_merge($currentParams, ['report_type' => 'all_products'])) }}"
           class="px-5 py-2.5 rounded-xl text-sm font-bold flex items-center transition-all {{ $reportType === 'all_products' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' }}">
            <i class="fas fa-chart-pie mr-2"></i>Executive & Financial Summary
        </a>
        <a href="{{ route('reports.sales', array_merge($currentParams, ['report_type' => 'per_product'])) }}"
           class="px-5 py-2.5 rounded-xl text-sm font-bold flex items-center transition-all {{ $reportType === 'per_product' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' }}">
            <i class="fas fa-box-open mr-2"></i>Product Sales & Velocity
        </a>
        <a href="{{ route('reports.sales', array_merge($currentParams, ['report_type' => 'per_invoice'])) }}"
           class="px-5 py-2.5 rounded-xl text-sm font-bold flex items-center transition-all {{ $reportType === 'per_invoice' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' }}">
            <i class="fas fa-receipt mr-2"></i>Invoices & Orders Ledger
        </a>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.sales') }}" class="space-y-4">
            <input type="hidden" name="report_type" value="{{ $reportType }}">

            <!-- Row 1: Primary Filters -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Time Period -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Time Period</label>
                    <select name="period" id="period" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Today</option>
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>This Week</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>This Month</option>
                        <option value="yearly" {{ $period === 'yearly' ? 'selected' : '' }}>This Year</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <!-- Warehouse / Branch -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Warehouse / Branch</label>
                    <select name="warehouse_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string)$warehouseId === (string)$wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Category</label>
                    <select name="category_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string)$categoryId === (string)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Salesperson / Cashier -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Staff / Cashier</label>
                    <select name="salesperson_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Staff</option>
                        @foreach($salespersons as $sp)
                            <option value="{{ $sp->id }}" {{ (string)$salespersonId === (string)$sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Customer -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Customer</label>
                    <select name="customer_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ (string)$customerId === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Payment Status -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Statuses</option>
                        <option value="paid" {{ $paymentStatus === 'paid' ? 'selected' : '' }}>Fully Paid</option>
                        <option value="partial" {{ $paymentStatus === 'partial' ? 'selected' : '' }}>Partially Paid</option>
                        <option value="pending" {{ $paymentStatus === 'pending' ? 'selected' : '' }}>Due / Pending</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Secondary & Channel Filters -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 pt-2 border-t border-gray-100">
                <!-- Order Channel / Type -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Order Channel</label>
                    <select name="order_type" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Channels</option>
                        <option value="pos" {{ $orderType === 'pos' ? 'selected' : '' }}>POS Counter</option>
                        <option value="online" {{ $orderType === 'online' ? 'selected' : '' }}>Online / Web</option>
                        <option value="wholesale" {{ $orderType === 'wholesale' ? 'selected' : '' }}>Wholesale</option>
                        <option value="retail" {{ $orderType === 'retail' ? 'selected' : '' }}>Retail</option>
                    </select>
                </div>

                <!-- Payment Method -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Payment Method</label>
                    <select name="payment_method" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <option value="">All Methods</option>
                        <option value="cash" {{ $paymentMethod === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="card" {{ $paymentMethod === 'card' ? 'selected' : '' }}>Card</option>
                        <option value="bkash" {{ $paymentMethod === 'bkash' ? 'selected' : '' }}>bKash</option>
                        <option value="nagad" {{ $paymentMethod === 'nagad' ? 'selected' : '' }}>Nagad</option>
                        <option value="rocket" {{ $paymentMethod === 'rocket' ? 'selected' : '' }}>Rocket</option>
                        <option value="credit" {{ $paymentMethod === 'credit' ? 'selected' : '' }}>Store Credit</option>
                    </select>
                </div>

                <!-- Date Range Custom -->
                <div id="dateFromContainer" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                </div>
                <div id="dateToContainer" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                </div>

                <!-- Search -->
                <div class="{{ $period === 'custom' ? 'lg:col-span-1' : 'lg:col-span-3' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search Keyword</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Invoice #, Product, Customer..."
                        class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                </div>

                <!-- Buttons -->
                <div class="flex items-end space-x-2">
                    <a href="{{ route('reports.sales', ['report_type' => $reportType]) }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-blue-600 text-white rounded-xl hover:bg-blue-700 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Total Invoiced Revenue -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Net Sales Revenue</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalRevenue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-blue-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-blue-100 mt-1.5 opacity-90"><i class="fas fa-receipt mr-1"></i>{{ number_format($totalOrders) }} invoices created</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-wallet text-2xl text-blue-100"></i>
                </div>
            </div>
        </div>

        <!-- Realized Gross Profit & Margin -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Realized Gross Profit</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalProfit, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-emerald-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-emerald-100 mt-1.5 font-semibold">
                        @if($pinVerified ?? false)
                            <i class="fas fa-percentage mr-1"></i>{{ number_format($profitMargin, 2) }}% overall margin
                        @else
                            <i class="fas fa-percentage mr-1"></i>****% margin
                        @endif
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-coins text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Collected Cash vs Receivable Dues -->
        <div class="bg-gradient-to-br from-purple-600 to-indigo-800 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Collected Cash / Bank</p>
                    <p class="text-2xl font-extrabold">{{ number_format($totalPaid, 2) }} <span class="text-xs font-normal">{{ $currency }}</span></p>
                    <p class="text-xs text-purple-200 mt-1.5">
                        <span class="font-bold text-amber-300"><i class="fas fa-exclamation-circle mr-1"></i>{{ number_format($totalDue, 2) }} {{ $currency }}</span> due
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-hand-holding-usd text-2xl text-purple-100"></i>
                </div>
            </div>
        </div>

        <!-- Volume Sold & COGS -->
        <div class="bg-gradient-to-br from-slate-700 to-slate-800 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-300 mb-1">Total COGS (Product Cost)</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalCOGS, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-slate-300 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-slate-300 mt-1.5"><i class="fas fa-cubes mr-1"></i>{{ number_format($totalQuantity, 2) }} units sold</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-boxes text-2xl text-slate-300"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Filter Info Banner -->
    <div class="bg-blue-50/70 border border-blue-200 p-4 mb-6 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-sm">
        <div class="flex items-center text-blue-900 font-medium">
            <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center mr-3 flex-shrink-0">
                <i class="fas fa-calendar-alt text-sm"></i>
            </div>
            <div>
                <span>Selected Period:</span>
                <span class="font-bold ml-1 text-blue-950">{{ ucfirst($period) }}</span>
                <span class="text-blue-700 ml-1">({{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }})</span>
            </div>
        </div>
        <div class="flex items-center space-x-2 text-xs font-semibold text-gray-600">
            <span class="px-2.5 py-1 bg-white border border-gray-200 rounded-lg">Mode: {{ $reportType === 'per_product' ? 'Product Velocity' : ($reportType === 'per_invoice' ? 'Invoices Ledger' : 'Financial Summary') }}</span>
            <span class="px-2.5 py-1 bg-white border border-gray-200 rounded-lg">Avg Order: {{ number_format($averageOrderValue, 2) }} {{ $currency }}</span>
        </div>
    </div>

    <!-- Mode 1: All Products Summary & Payment Channel Breakdown -->
    @if($reportType === 'all_products')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Financial Audit Statement Table -->
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-slate-50 flex items-center justify-between">
                    <h2 class="text-base font-bold text-gray-900 flex items-center">
                        <i class="fas fa-file-invoice-dollar text-blue-600 mr-2"></i>
                        Comprehensive Sales & Financial Breakdown
                    </h2>
                </div>
                <div class="p-6">
                    <table class="min-w-full divide-y divide-gray-100">
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 text-gray-600 font-medium">Gross Subtotal (Before Order Discounts)</td>
                                <td class="py-3 text-right font-bold text-gray-900">{{ number_format($totalSubtotal, 2) }} {{ $currency }}</td>
                            </tr>
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 text-gray-600 font-medium">Discounts & Coupon Reductions Given</td>
                                <td class="py-3 text-right font-bold text-rose-600">- {{ number_format($totalDiscount, 2) }} {{ $currency }}</td>
                            </tr>
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 text-gray-600 font-medium">VAT / Taxes Collected</td>
                                <td class="py-3 text-right font-bold text-blue-600">+ {{ number_format($totalTax, 2) }} {{ $currency }}</td>
                            </tr>
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 text-gray-600 font-medium">Shipping & Delivery Charges</td>
                                <td class="py-3 text-right font-bold text-gray-700">+ {{ number_format($totalShipping, 2) }} {{ $currency }}</td>
                            </tr>
                            <tr class="bg-blue-50/60 font-bold border-t-2 border-blue-200">
                                <td class="py-3.5 text-blue-950 font-extrabold text-base">Net Invoiced Sales Revenue</td>
                                <td class="py-3.5 text-right text-blue-700 font-extrabold text-base">{{ number_format($totalRevenue, 2) }} {{ $currency }}</td>
                            </tr>
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 text-gray-600 font-medium">Cost of Goods Sold (COGS)</td>
                                <td class="py-3 text-right font-bold text-rose-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($totalCOGS, 2) }} {{ $currency }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                            </tr>
                            <tr class="bg-emerald-50/60 font-bold border-t-2 border-emerald-200">
                                <td class="py-3.5 text-emerald-950 font-extrabold text-base">Gross Realized Profit</td>
                                <td class="py-3.5 text-right text-emerald-700 font-extrabold text-base">
                                    @if($pinVerified ?? false)
                                        {{ number_format($totalProfit, 2) }} {{ $currency }}
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                        <button type="button" onclick="showPinModal()" class="ml-1 text-emerald-700 hover:underline text-xs">Unlock</button>
                                    @endif
                                </td>
                            </tr>
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 text-gray-600 font-medium">Profit Margin Percentage</td>
                                <td class="py-3 text-right font-bold text-emerald-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($profitMargin, 2) }}%
                                    @else
                                        <span class="blur-sm select-none">****</span>%
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment Methods Breakdown Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="px-6 py-4 border-b border-gray-100 bg-slate-50">
                        <h2 class="text-base font-bold text-gray-900 flex items-center">
                            <i class="fas fa-credit-card text-purple-600 mr-2"></i>
                            Collections by Payment Channel
                        </h2>
                    </div>
                    <div class="p-6">
                        <div class="space-y-3">
                            @forelse($paymentMethodsBreakdown as $pm)
                                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-gray-100">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs">
                                            <i class="fas fa-money-check"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 uppercase text-xs">{{ $pm->payment_method ?? 'Cash / Default' }}</p>
                                            <p class="text-xs text-gray-500">{{ $pm->count }} transactions</p>
                                        </div>
                                    </div>
                                    <span class="font-extrabold text-sm text-gray-900">{{ number_format($pm->total_collected, 2) }} {{ $currency }}</span>
                                </div>
                            @empty
                                <div class="text-center py-6 text-gray-500 text-xs">
                                    No payment method records for this period.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="p-6 bg-slate-50/80 border-t border-gray-100">
                    <div class="flex justify-between items-center text-xs font-bold text-gray-600 mb-1">
                        <span>Total Paid Collected:</span>
                        <span class="text-sm font-extrabold text-emerald-600">{{ number_format($totalPaid, 2) }} {{ $currency }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs font-bold text-gray-600">
                        <span>Total Dues Outstanding:</span>
                        <span class="text-sm font-extrabold text-rose-600">{{ number_format($totalDue, 2) }} {{ $currency }}</span>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Mode 2: Per-Product Sales Table -->
    @if($reportType === 'per_product')
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Product Sales & Velocity Breakdown</h2>
                    <p class="text-xs text-gray-500">Ranked by highest grossing revenue</p>
                </div>
                <div class="text-xs font-semibold text-gray-500">
                    Showing {{ $salesData->firstItem() ?? 0 }} - {{ $salesData->lastItem() ?? 0 }} of {{ $salesData->total() }} products
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product Name & SKU</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Category</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Qty Sold</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Revenue</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">COGS</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Profit</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Margin</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Invoices</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($salesData as $row)
                            @php
                                $margin = $row->total_revenue > 0 ? (($row->total_profit / $row->total_revenue) * 100) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 text-sm hover:text-blue-600">
                                        <a href="{{ route('reports.product.show', $row->product_id) }}">{{ $row->product_name }}</a>
                                    </div>
                                    <div class="text-xs text-gray-500 font-mono">{{ $row->sku ?? 'No SKU' }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-xs rounded-md">{{ $row->category_name ?? 'Uncategorized' }}</span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-900">
                                    {{ number_format($row->total_quantity_sold, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-blue-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($row->total_revenue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-rose-600 font-medium">
                                    @if($pinVerified ?? false)
                                        {{ number_format($row->total_cogs, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-emerald-600">
                                    @if($pinVerified ?? false)
                                        {{ number_format($row->total_profit, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                                    @else
                                        <span class="blur-sm select-none">******</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold">
                                    @if($pinVerified ?? false)
                                        <span class="{{ $margin >= 30 ? 'text-emerald-600' : ($margin >= 15 ? 'text-blue-600' : 'text-amber-600') }}">
                                            {{ number_format($margin, 1) }}%
                                        </span>
                                    @else
                                        <span class="blur-sm select-none">****</span>%
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700 font-semibold">
                                    {{ number_format($row->total_orders) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    <div class="w-16 h-16 mx-auto mb-3 bg-blue-50 rounded-full flex items-center justify-center text-blue-400">
                                        <i class="fas fa-boxes text-2xl"></i>
                                    </div>
                                    <p class="text-base font-semibold text-gray-700">No Product Sales Found</p>
                                    <p class="text-xs text-gray-500 mt-1">Try adjusting your date range or filter criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($salesData->count() > 0)
                    <tfoot class="bg-slate-50 font-bold border-t-2 border-slate-200">
                        <tr>
                            <td colspan="2" class="px-5 py-4 text-sm text-gray-900 uppercase">Filtered Grand Total</td>
                            <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalQuantity, 2) }}</td>
                            <td class="px-5 py-4 text-right text-sm text-blue-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($totalRevenue, 2) }} {{ $currency }}
                                @else
                                    <span class="blur-sm">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right text-sm text-rose-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($totalCOGS, 2) }} {{ $currency }}
                                @else
                                    <span class="blur-sm">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right text-sm text-emerald-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($totalProfit, 2) }} {{ $currency }}
                                @else
                                    <span class="blur-sm">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right text-sm text-emerald-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($profitMargin, 1) }}%
                                @else
                                    <span class="blur-sm">****</span>%
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalOrders) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>

            <!-- Pagination -->
            @if($salesData->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $salesData->links() }}
            </div>
            @endif
        </div>
    @endif

    <!-- Mode 3: Per-Invoice Sales Ledger Table -->
    @if($reportType === 'per_invoice')
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Invoices & Orders Sales Ledger</h2>
                    <p class="text-xs text-gray-500">Complete itemized sales ledger sorted by date</p>
                </div>
                <div class="text-xs font-semibold text-gray-500">
                    Showing {{ $salesData->firstItem() ?? 0 }} - {{ $salesData->lastItem() ?? 0 }} of {{ $salesData->total() }} invoices
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Invoice # & Date</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Customer & Phone</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Warehouse / Staff</th>
                            <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Channel / Method</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Subtotal</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Discount</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Net Total</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Paid</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Due</th>
                            <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($salesData as $inv)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-bold text-blue-600 text-sm">
                                        <a href="{{ route('sales.show', $inv->id) }}">{{ $inv->order_number }}</a>
                                    </div>
                                    <div class="text-xs text-gray-500 font-mono">{{ \Carbon\Carbon::parse($inv->order_date)->format('M d, Y') }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-medium text-gray-900 text-sm">{{ $inv->customer_name ?? 'Walk-in Customer' }}</div>
                                    <div class="text-xs text-gray-400 font-mono">{{ $inv->customer_phone ?? 'N/A' }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-700">
                                    <div><i class="fas fa-warehouse text-gray-400 mr-1"></i>{{ $inv->warehouse_name ?? 'Default' }}</div>
                                    <div class="text-gray-400 mt-0.5"><i class="fas fa-user text-gray-400 mr-1"></i>{{ $inv->salesperson_name ?? 'POS Terminal' }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center text-xs">
                                    <span class="px-2 py-0.5 rounded-md font-bold uppercase {{ $inv->order_type === 'pos' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                        {{ $inv->order_type }}
                                    </span>
                                    <div class="text-[11px] text-gray-500 uppercase mt-1">{{ $inv->payment_method ?? 'Cash' }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-medium text-gray-900">
                                    {{ number_format($inv->subtotal, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-medium text-rose-600">
                                    -{{ number_format($inv->discount_amount + ($inv->coupon_discount ?? 0), 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-extrabold text-blue-600">
                                    {{ number_format($inv->total_amount, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-emerald-600">
                                    {{ number_format($inv->paid_amount, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold {{ $inv->due_amount > 0 ? 'text-rose-600' : 'text-gray-400' }}">
                                    {{ number_format($inv->due_amount, 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center text-xs font-semibold">
                                    @if($inv->payment_status === 'paid')
                                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-md">Paid</span>
                                    @elseif($inv->payment_status === 'partial')
                                        <span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded-md">Partial</span>
                                    @else
                                        <span class="px-2 py-0.5 bg-rose-100 text-rose-800 rounded-md">Due</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                    <div class="w-16 h-16 mx-auto mb-3 bg-blue-50 rounded-full flex items-center justify-center text-blue-400">
                                        <i class="fas fa-file-invoice text-2xl"></i>
                                    </div>
                                    <p class="text-base font-semibold text-gray-700">No Invoices Found</p>
                                    <p class="text-xs text-gray-500 mt-1">Try adjusting your filter criteria or date range.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($salesData->count() > 0)
                    <tfoot class="bg-slate-50 font-bold border-t-2 border-slate-200">
                        <tr>
                            <td colspan="4" class="px-5 py-4 text-sm text-gray-900 uppercase">Filtered Grand Total</td>
                            <td class="px-5 py-4 text-right text-sm text-gray-900">{{ number_format($totalSubtotal, 2) }}</td>
                            <td class="px-5 py-4 text-right text-sm text-rose-600">-{{ number_format($totalDiscount, 2) }}</td>
                            <td class="px-5 py-4 text-right text-sm text-blue-600">{{ number_format($totalRevenue, 2) }} {{ $currency }}</td>
                            <td class="px-5 py-4 text-right text-sm text-emerald-600">{{ number_format($totalPaid, 2) }}</td>
                            <td class="px-5 py-4 text-right text-sm text-rose-600">{{ number_format($totalDue, 2) }}</td>
                            <td class="px-5 py-4 text-center text-xs text-gray-500">{{ $totalOrders }} orders</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>

            <!-- Pagination -->
            @if($salesData->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $salesData->links() }}
            </div>
            @endif
        </div>
    @endif
</div>

<!-- Manager PIN Verification Modal -->
<div id="pinModal" style="display: none;" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 items-center justify-center">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full mx-4 border border-gray-100 overflow-hidden transform transition-all">
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 text-white px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-bold flex items-center">
                <i class="fas fa-shield-alt mr-2"></i>Manager PIN Authorization
            </h3>
            <button onclick="closePinModal()" class="text-blue-100 hover:text-white transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="p-6">
            <p class="text-sm text-gray-600 mb-4">Enter authorized manager PIN to reveal confidential revenue, cost, and profit figures.</p>
            <form id="pinForm" onsubmit="verifyPin(event)">
                <div class="mb-4">
                    <label for="pinInput" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Manager PIN</label>
                    <input type="password" id="pinInput" name="pin" maxlength="8" minlength="4" required
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-center tracking-widest text-lg font-mono"
                        placeholder="••••"
                        autofocus>
                </div>
                <div id="pinError" class="mb-4 text-xs font-semibold text-rose-600 hidden"></div>
                <div class="flex space-x-3 justify-end">
                    <button type="button" onclick="closePinModal()" 
                        class="px-4 py-2 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-all">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="px-5 py-2 text-sm font-semibold text-white bg-blue-600 rounded-xl hover:bg-blue-700 shadow-md transition-all">
                        Authorize
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showPinModal() {
    const pinModal = document.getElementById('pinModal');
    const pinInput = document.getElementById('pinInput');
    if (pinModal) {
        pinModal.style.display = 'flex';
        if (pinInput) pinInput.focus();
    }
}

function closePinModal() {
    const pinModal = document.getElementById('pinModal');
    const pinForm = document.getElementById('pinForm');
    const pinError = document.getElementById('pinError');
    if (pinModal) pinModal.style.display = 'none';
    if (pinForm) pinForm.reset();
    if (pinError) {
        pinError.classList.add('hidden');
        pinError.textContent = '';
    }
}

async function verifyPin(event) {
    event.preventDefault();
    const pin = document.getElementById('pinInput').value;
    const errorDiv = document.getElementById('pinError');
    if (!pin || pin.length < 4) {
        errorDiv.textContent = 'PIN must be at least 4 digits';
        errorDiv.classList.remove('hidden');
        return;
    }
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch('{{ route("dashboard.verify-pin") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || ''
            },
            body: JSON.stringify({ pin: pin })
        });
        const result = await response.json();
        if (response.ok && result.success) {
            window.location.reload();
        } else {
            errorDiv.textContent = result.message || 'Invalid PIN';
            errorDiv.classList.remove('hidden');
            document.getElementById('pinInput').value = '';
            document.getElementById('pinInput').focus();
        }
    } catch (error) {
        console.error('PIN verification error:', error);
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
    }
}

document.getElementById('period')?.addEventListener('change', function() {
    const custom = this.value === 'custom';
    const df = document.getElementById('dateFromContainer');
    const dt = document.getElementById('dateToContainer');
    if (df) df.style.display = custom ? 'block' : 'none';
    if (dt) dt.style.display = custom ? 'block' : 'none';
});
</script>
@endsection
