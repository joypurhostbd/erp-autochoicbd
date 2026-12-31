@php
    $hideLayoutAlerts = true;
@endphp
@extends('layouts.app')

@section('title', 'Supplier Details')

@section('content')
<!-- Toast Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-50 space-y-2"></div>

<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-truck text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">{{ $supplier->name }}</h1>
                    <p class="text-sm text-gray-600 mt-1">Supplier ID: #{{ $supplier->id }}</p>
                    @if($supplier->company_name)
                    <p class="text-sm text-gray-500 mt-1">{{ $supplier->company_name }}</p>
                    @endif
                </div>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('suppliers.edit', $supplier->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                    <i class="fas fa-edit mr-2"></i> Edit
                </a>
                <a href="{{ route('suppliers.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                    <i class="fas fa-arrow-left mr-2"></i> Back
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-green-600 hover:text-green-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Tabs -->
    <div class="mb-6 border-b border-gray-200">
        <nav class="flex space-x-8 -mb-px" id="supplierTabs">
            <button onclick="switchSupplierTab('overview')" data-tab="overview"
                class="tab-btn whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm border-orange-500 text-orange-600">
                <i class="fas fa-info-circle mr-2"></i>Overview
            </button>
            <button onclick="switchSupplierTab('ledger')" data-tab="ledger"
                class="tab-btn whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">
                <i class="fas fa-book mr-2"></i>Ledger
            </button>
            <button onclick="switchSupplierTab('orders')" data-tab="orders"
                class="tab-btn whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">
                <i class="fas fa-shopping-cart mr-2"></i>Orders
            </button>
            <button onclick="switchSupplierTab('payments')" data-tab="payments"
                class="tab-btn whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">
                <i class="fas fa-money-bill-wave mr-2"></i>Payments
            </button>
            <button onclick="switchSupplierTab('communication')" data-tab="communication"
                class="tab-btn whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">
                <i class="fas fa-comments mr-2"></i>Communication
            </button>
        </nav>
    </div>

    <!-- Tab Content -->
    <div id="tab-overview" class="tab-content">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Supplier Information Card -->
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-user text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Supplier Information</h2>
                        <p class="text-sm text-gray-600">Contact and company details</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-user mr-1 text-gray-400"></i>Contact Name
                        </label>
                        <p class="text-sm font-semibold text-gray-900">{{ $supplier->name }}</p>
                    </div>

                    @if($supplier->company_name)
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-building mr-1 text-gray-400"></i>Company Name
                        </label>
                        <p class="text-sm font-semibold text-gray-900">{{ $supplier->company_name }}</p>
                    </div>
                    @endif

                    @if($supplier->email)
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-envelope mr-1 text-gray-400"></i>Email
                        </label>
                        <a href="mailto:{{ $supplier->email }}" class="text-sm text-orange-600 hover:text-orange-800">{{ $supplier->email }}</a>
                    </div>
                    @endif

                    @if($supplier->phone)
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-phone mr-1 text-gray-400"></i>Phone
                        </label>
                        <a href="tel:{{ $supplier->phone }}" class="text-sm text-orange-600 hover:text-orange-800">{{ $supplier->phone }}</a>
                    </div>
                    @endif

                    @if($supplier->tax_id)
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-id-card mr-1 text-gray-400"></i>Tax ID
                        </label>
                        <p class="text-sm font-semibold text-gray-900">{{ $supplier->tax_id }}</p>
                    </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-toggle-on mr-1 text-gray-400"></i>Status
                        </label>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                            {{ $supplier->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            <i class="fas {{ $supplier->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                            {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Address Information Card -->
            @if($supplier->address || $supplier->city || $supplier->state || $supplier->zip_code || $supplier->country)
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-map-marker-alt text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Address Information</h2>
                        <p class="text-sm text-gray-600">Physical location details</p>
                    </div>
                </div>

                <div class="space-y-3">
                    @if($supplier->address)
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-home mr-1 text-gray-400"></i>Street Address
                        </label>
                        <p class="text-sm text-gray-900">{{ $supplier->address }}</p>
                    </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @if($supplier->city)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">
                                <i class="fas fa-city mr-1 text-gray-400"></i>City
                            </label>
                            <p class="text-sm text-gray-900">{{ $supplier->city }}</p>
                        </div>
                        @endif

                        @if($supplier->state)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">
                                <i class="fas fa-map mr-1 text-gray-400"></i>State/Province
                            </label>
                            <p class="text-sm text-gray-900">{{ $supplier->state }}</p>
                        </div>
                        @endif

                        @if($supplier->zip_code)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">
                                <i class="fas fa-mail-bulk mr-1 text-gray-400"></i>Zip/Postal Code
                            </label>
                            <p class="text-sm text-gray-900">{{ $supplier->zip_code }}</p>
                        </div>
                        @endif

                        @if($supplier->country)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">
                                <i class="fas fa-globe mr-1 text-gray-400"></i>Country
                            </label>
                            <p class="text-sm text-gray-900">{{ $supplier->country }}</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            <!-- Due Purchase Orders Card -->
            @if(isset($duePurchaseOrders) && $duePurchaseOrders->count() > 0)
            <div class="bg-white rounded-xl shadow-lg border-l-4 border-red-500 p-6">
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 bg-gradient-to-r from-red-500 to-red-600 rounded-xl flex items-center justify-center shadow-md">
                            <i class="fas fa-exclamation-triangle text-white text-lg"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Due Purchase Orders</h2>
                            <p class="text-sm text-gray-600">Orders with outstanding payments</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-red-100 text-red-800">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        {{ $duePurchaseOrders->count() }} {{ $duePurchaseOrders->count() === 1 ? 'Order' : 'Orders' }}
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">PO #</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Date</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Total</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Paid</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Due</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach($duePurchaseOrders as $order)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">
                                    <a href="{{ route('purchase-orders.show', $order->id) }}" class="text-orange-600 hover:text-orange-900">
                                        {{ $order->po_number }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                    {{ $order->order_date->format('M d, Y') }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-right">
                                    {{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-green-600 text-right font-medium">
                                    {{ number_format($order->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-red-600 text-right font-bold">
                                    {{ number_format($order->due_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm">
                                    <a href="{{ route('purchase-orders.show', $order->id) }}" 
                                        class="text-orange-600 hover:text-orange-700 font-medium">
                                        Pay
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="px-6 py-3 text-sm font-semibold text-gray-900 text-right">Total Due:</td>
                                <td colspan="3" class="px-6 py-3 text-sm font-bold text-red-600 text-right">
                                    {{ number_format($duePurchaseOrders->sum('due_amount'), 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endif

            <!-- Supplier Product Purchase Record -->
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-md">
                            <i class="fas fa-boxes text-white text-lg"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Supplier Purchase Record</h2>
                            <p class="text-sm text-gray-600">Product-wise purchase history from this supplier</p>
                        </div>
                    </div>
                    <a href="{{ route('suppliers.product-records.export', $supplier->id) }}?from_date={{ urlencode((string)($fromDate ?? '')) }}&to_date={{ urlencode((string)($toDate ?? '')) }}"
                       class="inline-flex items-center px-3 py-2 rounded-lg text-xs font-medium text-white bg-indigo-600 hover:bg-indigo-700">
                        <i class="fas fa-file-csv mr-1"></i> Export CSV
                    </a>
                </div>

                <form method="GET" action="{{ route('suppliers.show', $supplier->id) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-5">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ $toDate ?? '' }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full inline-flex items-center justify-center px-3 py-2 rounded-lg text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700">
                            <i class="fas fa-filter mr-2"></i>Apply Filter
                        </button>
                    </div>
                    <div class="flex items-end">
                        <a href="{{ route('suppliers.show', $supplier->id) }}" class="w-full inline-flex items-center justify-center px-3 py-2 rounded-lg text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200">
                            <i class="fas fa-undo mr-2"></i>Reset
                        </a>
                    </div>
                </form>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-5">
                    <div class="rounded-lg border border-gray-200 p-3 bg-gray-50">
                        <p class="text-xs text-gray-500">Distinct Products</p>
                        <p class="text-lg font-bold text-gray-900">{{ number_format($supplierProductSummary['distinct_products'] ?? 0) }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3 bg-gray-50">
                        <p class="text-xs text-gray-500">Total Ordered Qty</p>
                        <p class="text-lg font-bold text-gray-900">{{ number_format((float)($supplierProductSummary['total_ordered_qty'] ?? 0), 2) }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3 bg-gray-50">
                        <p class="text-xs text-gray-500">Total Received Qty</p>
                        <p class="text-lg font-bold text-gray-900">{{ number_format((float)($supplierProductSummary['total_received_qty'] ?? 0), 2) }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3 bg-gray-50">
                        <p class="text-xs text-gray-500">Total Purchase Amount</p>
                        <p class="text-lg font-bold text-gray-900">{{ number_format((float)($supplierProductSummary['total_purchase_amount'] ?? 0), 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                    </div>
                </div>

                @if(isset($productPurchaseRecords) && $productPurchaseRecords->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-300">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Product</th>
                                    <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">SKU</th>
                                    <th class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Ordered Qty</th>
                                    <th class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Received Qty</th>
                                    <th class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Total Amount</th>
                                    <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Last Purchase</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach($productPurchaseRecords as $record)
                                    <tr class="hover:bg-gray-50">
                                        <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm text-gray-900 sm:pl-6">
                                            <div class="font-medium">{{ $record->product_name ?? 'N/A' }}</div>
                                            @if(!empty($record->variant_label))
                                                <div class="mt-0.5 text-xs font-normal text-gray-500">{{ $record->variant_label }}</div>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $record->product_sku ?: '-' }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-700 text-right">{{ number_format((float)($record->total_ordered_qty ?? 0), 2) }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-700 text-right">{{ number_format((float)($record->total_received_qty ?? 0), 2) }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm font-semibold text-gray-900 text-right">{{ number_format((float)($record->total_purchase_amount ?? 0), 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                            {{ $record->last_purchase_date ? \Carbon\Carbon::parse($record->last_purchase_date)->format('M d, Y') : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-500">
                        No product purchase records found for this supplier yet.
                    </div>
                @endif
            </div>

            <!-- Notes Card -->
            @if($supplier->notes)
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-sticky-note text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Notes</h2>
                    </div>
                </div>
                <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ $supplier->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="lg:col-span-1 space-y-6">
            <!-- Financial Summary Card -->
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-dollar-sign text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Financial Summary</h2>
                        <p class="text-sm text-gray-600">Credit and balance information</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-credit-card mr-1 text-gray-400"></i>Credit Limit
                        </label>
                        <p class="text-2xl font-bold text-gray-900">{{ number_format($supplier->credit_limit, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i>Balance Due
                        </label>
                        <p class="text-2xl font-bold {{ $actualBalanceDue > 0 ? 'text-red-600' : 'text-gray-900' }}">
                            {{ number_format($actualBalanceDue, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </p>
                        <p class="text-xs text-gray-500 mt-1">From unpaid purchase orders</p>
                        @if($actualBalanceDue > 0)
                        <p class="text-xs text-red-600 mt-1">
                            <i class="fas fa-exclamation-triangle mr-1"></i>Outstanding balance
                        </p>
                        @endif
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-calculator mr-1 text-gray-400"></i>Available Credit
                        </label>
                        @php
                            $availableCredit = max(0, $supplier->credit_limit - $actualBalanceDue);
                        @endphp
                        <p class="text-2xl font-bold {{ $availableCredit > 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format($availableCredit, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </p>
                        <p class="text-xs text-gray-500 mt-1">Credit Limit - Balance Due</p>
                        @if($availableCredit <= 0 && $supplier->credit_limit > 0)
                        <p class="text-xs text-red-600 mt-1">
                            <i class="fas fa-exclamation-triangle mr-1"></i>Credit limit exceeded
                        </p>
                        @endif
                    </div>
                    
                    @if(isset($totalPurchases) && $totalPurchases > 0)
                    <div class="pt-4 border-t border-gray-200">
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-shopping-cart mr-1 text-gray-400"></i>Total Purchases
                        </label>
                        <p class="text-xl font-semibold text-gray-900">{{ number_format($totalPurchases, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500 mt-1">From received orders</p>
                    </div>
                    @endif
                    
                    @if(isset($totalPaid) && $totalPaid > 0)
                    <div class="pt-4 border-t border-gray-200">
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-check-circle mr-1 text-gray-400"></i>Total Paid
                        </label>
                        <p class="text-xl font-semibold text-green-600">{{ number_format($totalPaid, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                        <p class="text-xs text-gray-500 mt-1">Total payments made</p>
                    </div>
                    @endif
                    
                    @if($actualBalanceDue > 0)
                    <div class="pt-4 border-t border-gray-200">
                        <button type="button" onclick="openSupplierPaymentModal({{ $supplier->id }}, '{{ $supplier->name }}', {{ $actualBalanceDue }}, {{ $totalPurchases }}, {{ $totalPaid }})" 
                            class="w-full mt-3 inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 smooth-transition">
                            <i class="fas fa-money-bill-wave mr-2"></i> Make Payment
                        </button>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Quick Actions Card -->
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-bolt text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Quick Actions</h2>
                    </div>
                </div>

                <div class="space-y-3">
                    <a href="{{ route('purchase-orders.create', ['supplier_id' => $supplier->id]) }}" class="block w-full text-center px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 transition-colors">
                        <i class="fas fa-shopping-cart mr-2"></i>Create Purchase Order
                    </a>
                    <a href="{{ route('suppliers.ledger', $supplier->id) }}" class="block w-full text-center px-4 py-2 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white rounded-lg hover:from-emerald-600 hover:to-emerald-700 transition-colors">
                        <i class="fas fa-book mr-2"></i>View Ledger
                    </a>
                    <a href="{{ route('suppliers.edit', $supplier->id) }}" class="block w-full text-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fas fa-edit mr-2"></i>Edit Supplier
                    </a>
                </div>
            </div>
        </div>
    </div>
    </div>

    <div id="tab-ledger" class="tab-content hidden" data-url="{{ route('suppliers.ledger', $supplier->id) }}">
        <div class="flex items-center justify-center py-12"><i class="fas fa-spinner fa-spin text-2xl text-gray-400"></i></div>
    </div>

    <div id="tab-orders" class="tab-content hidden">
        @include('suppliers.partials.orders')
    </div>

    <div id="tab-payments" class="tab-content hidden">
        @include('suppliers.partials.payments')
    </div>

    <div id="tab-communication" class="tab-content hidden">
        @include('suppliers.partials.communication')
    </div>
</div>

<style>
.smooth-transition {
    transition: all 0.3s ease-in-out;
}

@keyframes slideIn {
    from {
        transform: translateX(-100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.animate-slide-in {
    animation: slideIn 0.3s ease-out;
}
</style>

<!-- Supplier Payment Modal -->
<div id="supplierPaymentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Make Payment</h3>
                <button onclick="closeSupplierPaymentModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <div class="mb-4 space-y-2">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Supplier:</span>
                    <span class="font-semibold" id="supplierPaymentName"></span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Total Purchases:</span>
                    <span class="font-semibold" id="supplierPaymentTotalPurchases"></span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Total Paid:</span>
                    <span class="font-semibold text-green-600" id="supplierPaymentTotalPaid"></span>
                </div>
                <div class="flex justify-between text-sm border-t pt-2">
                    <span class="text-gray-600 font-semibold">Balance Due:</span>
                    <span class="font-bold text-red-600" id="supplierPaymentDueAmount"></span>
                </div>
            </div>

            <form id="supplierPaymentForm" onsubmit="submitSupplierPayment(event)">
                <input type="hidden" id="supplierPaymentId" name="supplier_id">
                
                <div class="mb-4">
                    <label for="supplierPaymentAmount" class="block text-sm font-medium text-gray-700 mb-2">Payment Amount</label>
                    <input type="number" id="supplierPaymentAmount" name="amount" step="0.01" min="0.01" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    <p class="mt-1 text-xs text-gray-500">Enter amount to pay (max: <span id="supplierPaymentMaxAmount"></span> {{ $storeCurrency ?? 'BDT' }})</p>
                </div>

                <div class="mb-4">
                    <label for="supplierPaymentMethod" class="block text-sm font-medium text-gray-700 mb-2">Payment Method</label>
                    <select id="supplierPaymentMethod" name="payment_method" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">Select Payment Method</option>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="bkash">bKash</option>
                        <option value="nagad">Nagad</option>
                        <option value="rocket">Rocket</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>

                <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-3">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-600 font-medium">Available balance</span>
                        <span id="supplierPaymentAvailableAmount" data-available="" class="font-semibold text-gray-800">—</span>
                    </div>
                    <p id="supplierPaymentAvailableHint" class="mt-1 text-[11px] text-gray-500">Select payment method to check available balance.</p>
                </div>

                <div id="supplierPaymentBankWrap" class="mb-4 hidden">
                    <label for="supplierPaymentBankId" class="block text-sm font-medium text-gray-700 mb-2">Bank Account</label>
                    <select id="supplierPaymentBankId" name="payment_bank_id"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">Select bank</option>
                        @foreach(($banks ?? []) as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->name }}{{ $bank->code ? ' (' . $bank->code . ')' : '' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Required for non-cash payments.</p>
                </div>

                <div class="mb-4">
                    <label for="supplierPaymentReference" class="block text-sm font-medium text-gray-700 mb-2">Reference Number (Optional)</label>
                    <input type="text" id="supplierPaymentReference" name="reference_number"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>

                <div class="mb-4">
                    <label for="supplierPaymentNotes" class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                    <textarea id="supplierPaymentNotes" name="notes" rows="2"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"></textarea>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t">
                    <button type="button" onclick="closeSupplierPaymentModal()" 
                        class="px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                        Make Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const STORE_CURRENCY = @json($storeCurrency ?? 'BDT');

function switchSupplierTab(tabName) {
    document.querySelectorAll('.tab-content').forEach(function(el) { el.classList.add('hidden'); });
    document.querySelectorAll('.tab-btn').forEach(function(btn) {
        btn.classList.remove('border-orange-500', 'text-orange-600');
        btn.classList.add('border-transparent', 'text-gray-500');
    });

    var tabContent = document.getElementById('tab-' + tabName);
    if (tabContent) {
        tabContent.classList.remove('hidden');
        if (tabContent.dataset.url && !tabContent.dataset.loaded) {
            tabContent.dataset.loaded = 'true';
            fetch(tabContent.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.text(); })
                .then(function(html) { tabContent.innerHTML = html; })
                .catch(function() { tabContent.innerHTML = '<div class="text-center py-12 text-red-500">Failed to load content.</div>'; });
        }
    }

    var tabBtn = document.querySelector('[data-tab="' + tabName + '"]');
    if (tabBtn) {
        tabBtn.classList.remove('border-transparent', 'text-gray-500');
        tabBtn.classList.add('border-orange-500', 'text-orange-600');
    }

    history.replaceState(null, null, '#' + tabName);
}

document.addEventListener('DOMContentLoaded', function() {
    var hash = window.location.hash.replace('#', '');
    if (hash && document.getElementById('tab-' + hash)) {
        switchSupplierTab(hash);
    }
});

// Supplier Payment Modal Functions
function openSupplierPaymentModal(supplierId, supplierName, dueAmount, totalPurchases, totalPaid) {
    document.getElementById('supplierPaymentId').value = supplierId;
    document.getElementById('supplierPaymentName').textContent = supplierName;
    document.getElementById('supplierPaymentTotalPurchases').textContent = parseFloat(totalPurchases).toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('supplierPaymentTotalPaid').textContent = parseFloat(totalPaid).toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('supplierPaymentDueAmount').textContent = parseFloat(dueAmount).toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('supplierPaymentMaxAmount').textContent = parseFloat(dueAmount).toFixed(2);
    document.getElementById('supplierPaymentAmount').value = parseFloat(dueAmount).toFixed(2);
    document.getElementById('supplierPaymentAmount').max = parseFloat(dueAmount).toFixed(2);
    document.getElementById('supplierPaymentModal').classList.remove('hidden');
    updateSupplierPaymentBankVisibility();
    refreshSupplierPaymentAvailableBalance();
}

function closeSupplierPaymentModal() {
    document.getElementById('supplierPaymentModal').classList.add('hidden');
    document.getElementById('supplierPaymentForm').reset();
}

// Toast Notification Functions
function showToast(message, type = 'info', duration = 3000) {
    const toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) return;
    
    const toastId = 'toast-' + Date.now();
    
    const typeConfig = {
        success: {
            bg: 'bg-gradient-to-r from-green-500 to-green-600',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>`
        },
        error: {
            bg: 'bg-gradient-to-r from-red-500 to-red-600',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>`
        },
        warning: {
            bg: 'bg-gradient-to-r from-yellow-500 to-yellow-600',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>`
        },
        info: {
            bg: 'bg-gradient-to-r from-blue-500 to-blue-600',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>`
        }
    };
    
    const config = typeConfig[type] || typeConfig.info;
    
    const toast = document.createElement('div');
    toast.id = toastId;
    toast.className = `${config.bg} text-white px-6 py-4 rounded-xl shadow-2xl flex items-center space-x-4 transform transition-all duration-300 ease-in-out opacity-0 translate-x-full min-w-[320px] max-w-md`;
    
    toast.innerHTML = `
        <div class="flex-shrink-0">
            ${config.icon}
        </div>
        <div class="flex-1 text-sm font-semibold">
            ${message}
        </div>
        <button onclick="closeToast('${toastId}')" class="flex-shrink-0 text-white hover:text-gray-200 transition-colors rounded-full p-1 hover:bg-white hover:bg-opacity-20">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    `;
    
    toastContainer.appendChild(toast);
    
    // Trigger animation
    setTimeout(() => {
        toast.classList.remove('opacity-0', 'translate-x-full');
        toast.classList.add('opacity-100', 'translate-x-0');
    }, 10);
    
    // Auto dismiss
    if (duration > 0) {
        setTimeout(() => {
            closeToast(toastId);
        }, duration);
    }
    
    return toastId;
}

function closeToast(toastId) {
    const toast = document.getElementById(toastId);
    if (toast) {
        toast.classList.remove('opacity-100', 'translate-x-0');
        toast.classList.add('opacity-0', 'translate-x-full');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }
}

function submitSupplierPayment(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const supplierId = formData.get('supplier_id');
    const amount = parseFloat(formData.get('amount'));
    const dueAmount = parseFloat(document.getElementById('supplierPaymentDueAmount').textContent.replace(/[^0-9.]/g, ''));
    
    if (amount > dueAmount) {
        showToast('Payment amount cannot exceed due amount!', 'error', 4000);
        return;
    }
    
    if (amount <= 0) {
        showToast('Payment amount must be greater than 0!', 'error', 4000);
        return;
    }

    const paymentMethod = formData.get('payment_method');
    const paymentBankId = formData.get('payment_bank_id');
    if (paymentMethod && paymentMethod !== 'cash' && !paymentBankId) {
        showToast('Please select a bank account for this payment method.', 'error', 4000);
        return;
    }

    const availableEl = document.getElementById('supplierPaymentAvailableAmount');
    const available = availableEl ? parseFloat(availableEl.dataset.available || '') : NaN;
    if (Number.isFinite(available) && amount > available) {
        showToast(`Payment amount exceeds available balance (${available.toFixed(2)} ${STORE_CURRENCY}).`, 'error', 5000);
        return;
    }
    
    const data = {
        amount: amount,
        payment_method: paymentMethod,
        payment_bank_id: paymentBankId || null,
        reference_number: formData.get('reference_number') || null,
        notes: formData.get('notes') || null,
        _token: '{{ csrf_token() }}'
    };
    
    fetch(`/suppliers/${supplierId}/make-payment`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': data._token
        },
        body: JSON.stringify(data)
    })
    .then(async (response) => {
        const raw = await response.text();
        let payload = {};
        try {
            payload = raw ? JSON.parse(raw) : {};
        } catch (e) {
            payload = { message: raw || 'Unexpected server response.' };
        }

        if (!response.ok) {
            return Promise.reject({
                status: response.status,
                message: payload.message || payload.error || `Request failed (${response.status})`,
                payload: payload
            });
        }
        return payload;
    })
    .then(result => {
        if (result.success !== false && !result.error) {
            showToast(`Payment of ${amount.toFixed(2)} ${STORE_CURRENCY} recorded successfully!`, 'success', 3000);
            closeSupplierPaymentModal();
            // Reload page after a short delay to show the toast
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            const errorMsg = result.message || result.error || 'Payment failed';
            showToast('Payment Error: ' + errorMsg, 'error', 5000);
        }
    })
    .catch(error => {
        const validationMessage = (error && error.payload && error.payload.errors)
            ? Object.values(error.payload.errors).flat().find(Boolean)
            : null;
        const errorMsg = validationMessage || error.message || error.error || 'An error occurred. Please try again.';
        showToast('Payment Error: ' + errorMsg, 'error', 5000);
    });
}

function updateSupplierPaymentBankVisibility() {
    const methodEl = document.getElementById('supplierPaymentMethod');
    const wrap = document.getElementById('supplierPaymentBankWrap');
    const bankSelect = document.getElementById('supplierPaymentBankId');
    if (!methodEl || !wrap || !bankSelect) return;
    const nonCash = (methodEl.value || '') !== '' && methodEl.value !== 'cash';
    wrap.classList.toggle('hidden', !nonCash);
    bankSelect.required = nonCash;
    if (!nonCash) bankSelect.value = '';
    refreshSupplierPaymentAvailableBalance();
}

async function refreshSupplierPaymentAvailableBalance() {
    const methodEl = document.getElementById('supplierPaymentMethod');
    const bankSelect = document.getElementById('supplierPaymentBankId');
    const amountEl = document.getElementById('supplierPaymentAvailableAmount');
    const hintEl = document.getElementById('supplierPaymentAvailableHint');
    if (!methodEl || !amountEl || !hintEl) return;

    amountEl.textContent = '—';
    amountEl.dataset.available = '';

    const method = methodEl.value || '';
    if (!method) {
        hintEl.textContent = 'Select payment method to check available balance.';
        return;
    }

    let url = '';
    if (method === 'cash') {
        const params = new URLSearchParams({ source: 'cash' });
        url = `{{ route('banks.available-balance') }}?${params.toString()}`;
        hintEl.textContent = 'Checking store cash availability...';
    } else {
        const bankId = bankSelect ? (bankSelect.value || '') : '';
        if (!bankId) {
            hintEl.textContent = 'Select bank account to check available balance.';
            return;
        }
        const params = new URLSearchParams({ source: 'bank', bank_id: bankId });
        url = `{{ route('banks.available-balance') }}?${params.toString()}`;
        hintEl.textContent = 'Checking selected bank balance...';
    }

    try {
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin'
        });
        const payload = await response.json();
        const available = (payload && payload.available != null) ? parseFloat(payload.available) : NaN;
        if (!response.ok || !Number.isFinite(available)) {
            hintEl.textContent = 'Unable to load available balance right now.';
            return;
        }

        amountEl.dataset.available = String(available);
        amountEl.textContent = `${available.toFixed(2)} ${STORE_CURRENCY}`;
        hintEl.textContent = method === 'cash'
            ? 'From available cash balance.'
            : 'From selected bank balance.';
    } catch (e) {
        hintEl.textContent = 'Unable to load available balance right now.';
    }
}

// Close modal when clicking outside
document.getElementById('supplierPaymentModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeSupplierPaymentModal();
    }
});
document.getElementById('supplierPaymentMethod')?.addEventListener('change', updateSupplierPaymentBankVisibility);
document.getElementById('supplierPaymentBankId')?.addEventListener('change', refreshSupplierPaymentAvailableBalance);
</script>
@endsection

