@extends('layouts.app')

@section('title', 'Create Purchase Order')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Create Purchase Order</h1>
            <p class="text-sm text-gray-500 mt-1">Issue a new commercial purchase order and track inventory replenishment</p>
        </div>
        <a href="{{ route('purchase-orders.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Purchase Orders
        </a>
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

    @if($errors->any())
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg animate-slide-in">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-4 flex-1">
                    <div class="flex items-center justify-between">
                        <p class="font-semibold text-red-900 mb-2">Please fix the following errors:</p>
                        <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="text-red-600 hover:text-red-800 transition-colors">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-sm text-red-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form action="{{ route('purchase-orders.store') }}" method="POST" id="po-form" class="space-y-6">
        @csrf

        <!-- Purchase Order Information Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-orange-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-file-invoice text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Purchase Order Information</h2>
                    <p class="text-sm text-gray-500">Supplier, destination warehouse, and critical dates</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                <!-- Supplier Search -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="supplier_search" class="block text-sm font-semibold text-gray-700 flex items-center">
                            <i class="fas fa-truck mr-2 text-gray-400"></i>
                            Supplier <span class="text-red-500 ml-1">*</span>
                        </label>
                        <button type="button" onclick="showQuickCreateSupplier()" class="text-xs text-orange-600 hover:text-orange-800 font-medium flex items-center">
                            <i class="fas fa-plus-circle mr-1"></i> Quick Create
                        </button>
                    </div>
                    <div class="relative mb-2">
                        <input type="text" 
                            id="supplier_search" 
                            placeholder="Search by name, company, phone, email..."
                            autocomplete="off"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm transition-colors bg-white pl-10 pr-10 @error('supplier_id') border-red-500 @enderror">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                            <button type="button" onclick="clearSupplierSearch()" class="text-gray-400 hover:text-gray-600 hidden" id="clearSupplierSearchBtn">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div id="supplierSearchResults" class="mt-2 border border-gray-200 rounded-lg shadow-lg bg-white max-h-60 overflow-y-auto hidden absolute w-full z-50 divide-y divide-gray-100"></div>
                    </div>
                    <select name="supplier_id" id="supplier_id" class="hidden" required>
                        <option value="">Select Supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ (string)old('supplier_id', $preselectedSupplier?->id ?? request('supplier_id')) === (string)$supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }} {{ $supplier->company_name ? '(' . $supplier->company_name . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div id="selectedSupplier" class="mt-2 {{ $preselectedSupplier ? '' : 'hidden' }}">
                        <div class="flex items-center justify-between bg-orange-50 border border-orange-200 rounded-lg p-3">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-truck text-base"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-bold text-gray-900" id="selectedSupplierName">
                                        {{ $preselectedSupplier ? ($preselectedSupplier->name . ($preselectedSupplier->company_name ? ' — ' . $preselectedSupplier->company_name : '')) : '' }}
                                    </div>
                                    <div class="text-xs text-gray-500" id="selectedSupplierMeta">
                                        {{ $preselectedSupplier ? ($preselectedSupplier->phone ? 'Phone: ' . $preselectedSupplier->phone : '') : '' }}
                                    </div>
                                    <div class="flex items-center gap-2 mt-1" id="selectedSupplierBadges">
                                        <span class="inline-flex items-center text-[11px] font-semibold px-2 py-0.5 rounded bg-red-100 text-red-800 {{ ($preselectedSupplier && (float)($preselectedSupplier->balance_due ?? 0) > 0) ? '' : 'hidden' }}" id="supplierDueBadge">
                                            Due: <span id="supplierDueText" class="ml-1 font-mono font-bold">{{ $preselectedSupplier ? number_format((float)($preselectedSupplier->balance_due ?? 0), 2) : '0.00' }}</span> {{ $storeCurrency ?? 'BDT' }}
                                        </span>
                                        <span class="inline-flex items-center text-[11px] font-semibold px-2 py-0.5 rounded bg-blue-100 text-blue-800 {{ ($preselectedSupplier && (float)($preselectedSupplier->credit_limit ?? 0) > 0) ? '' : 'hidden' }}" id="supplierCreditBadge">
                                            Limit: <span id="supplierCreditText" class="ml-1 font-mono font-bold">{{ $preselectedSupplier ? number_format((float)($preselectedSupplier->credit_limit ?? 0), 2) : '0.00' }}</span> {{ $storeCurrency ?? 'BDT' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="clearSelectedSupplier()" class="text-orange-600 hover:text-orange-800 p-1 rounded-lg hover:bg-orange-100 transition-colors">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    @error('supplier_id')
                        <p class="mt-1 text-sm text-red-600 flex items-center">
                            <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Destination Warehouse -->
                <div>
                    <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-warehouse mr-1 text-gray-400"></i>Receiving Warehouse <span class="text-red-500">*</span>
                    </label>
                    <select name="warehouse_id" id="warehouse_id" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('warehouse_id') border-red-500 @enderror">
                        <option value="">Select Warehouse</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ (string) (old('warehouse_id', $defaultWarehouseId ?? '') ?? '') === (string) $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }} @if($warehouse->code) ({{ $warehouse->code }}) @endif
                            </option>
                        @endforeach
                    </select>
                    @error('warehouse_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Order Date -->
                <div>
                    <label for="order_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>Order Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="order_date" id="order_date" value="{{ old('order_date', date('Y-m-d')) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('order_date') border-red-500 @enderror">
                    @error('order_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Expected Delivery Date -->
                <div>
                    <label for="expected_delivery_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-shipping-fast mr-1 text-gray-400"></i>Expected Delivery Date
                    </label>
                    <input type="date" name="expected_delivery_date" id="expected_delivery_date" value="{{ old('expected_delivery_date') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('expected_delivery_date') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">For delivery reminders and tracking</p>
                </div>

                <!-- Payment Due Date -->
                <div>
                    <label for="payment_due_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-check mr-1 text-gray-400"></i>Payment Due Date
                    </label>
                    <input type="date" name="payment_due_date" id="payment_due_date" value="{{ old('payment_due_date') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('payment_due_date') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">For accounts payable reminder</p>
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-info-circle mr-1 text-gray-400"></i>Initial Status
                    </label>
                    <select name="status" id="status"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="pending" {{ old('status', 'pending') == 'pending' ? 'selected' : '' }}>Pending (Waiting Approval)</option>
                        <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                    </select>
                </div>

                <!-- Recurring Order -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-redo mr-1 text-gray-400"></i>Recurring Order
                    </label>
                    <label class="inline-flex items-center cursor-pointer mt-1">
                        <input type="checkbox" name="is_recurring" id="is_recurring" value="1" {{ old('is_recurring') ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 smooth-transition">
                        <span class="ml-2 text-sm text-gray-700">Mark as recurring order</span>
                    </label>
                </div>

                <!-- Next Renewal Date -->
                <div id="next_renewal_wrap" class="{{ old('is_recurring') ? '' : 'hidden' }}">
                    <label for="next_renewal_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-sync mr-1 text-gray-400"></i>Next Renewal Date
                    </label>
                    <input type="date" name="next_renewal_date" id="next_renewal_date" value="{{ old('next_renewal_date') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                    <p class="mt-1 text-xs text-gray-500">When to remind for next reorder</p>
                </div>
            </div>
        </div>

        <!-- Pricing, Discounts & Shipping Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-green-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-dollar-sign text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Pricing, Taxes & Logistics</h2>
                    <p class="text-sm text-gray-500">Order-level discounts, taxes, shipping, and advance payments</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="discount_type" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Discount Type
                    </label>
                    <select name="discount_type" id="discount_type" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="flat" {{ old('discount_type', 'flat') == 'flat' ? 'selected' : '' }}>Flat Amount ({{ $storeCurrency ?? 'BDT' }})</option>
                        <option value="percentage" {{ old('discount_type', 'flat') == 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                    </select>
                </div>

                <div>
                    <label for="discount_amount" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-percent mr-1 text-gray-400"></i>Order Discount
                    </label>
                    <input type="number" step="0.01" name="discount_amount" id="discount_amount" value="{{ old('discount_amount', 0) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition"
                        placeholder="0.00">
                    <p class="mt-1 text-xs text-gray-500" id="discount_hint">Flat discount amount in {{ $storeCurrency ?? 'BDT' }}</p>
                </div>

                <div>
                    <label for="tax_rate" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-receipt mr-1 text-gray-400"></i>Order Tax Rate (%)
                    </label>
                    <input type="number" step="0.01" min="0" max="100" name="tax_rate" id="tax_rate" value="{{ old('tax_rate', 0) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition"
                        placeholder="0.00">
                    <p class="mt-1 text-xs text-gray-500">Applied on net order subtotal</p>
                </div>

                <div>
                    <label for="shipping_cost" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-shipping-fast mr-1 text-gray-400"></i>Shipping / Freight
                    </label>
                    <input type="number" step="0.01" name="shipping_cost" id="shipping_cost" value="{{ old('shipping_cost', 0) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition"
                        placeholder="0.00">
                    <p class="mt-1 text-xs text-gray-500">Freight & transport charges</p>
                </div>

                <div>
                    <label for="paid_amount" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i>Advance / Paid Amount
                    </label>
                    <input type="number" step="0.01" name="paid_amount" id="paid_amount" value="{{ old('paid_amount', 0) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm font-bold text-green-700 smooth-transition"
                        placeholder="0.00">
                    <p class="mt-1 text-xs text-gray-500">Initial advance payment to supplier</p>
                </div>
            </div>

            <!-- Advance Payment Details (conditionally shown when paid_amount > 0) -->
            <div id="advance_payment_details_wrap" class="{{ (float)old('paid_amount', 0) > 0 ? '' : 'hidden' }} mt-6 pt-6 border-t border-gray-100 bg-orange-50/50 -mx-6 -mb-6 p-6 rounded-b-xl">
                <div class="flex items-center space-x-2 text-sm font-bold text-orange-950 mb-4">
                    <i class="fas fa-wallet text-orange-600"></i>
                    <span>Advance Payment Processing</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label for="payment_method" class="block text-xs font-semibold text-gray-700 mb-2">
                            Payment Method <span class="text-red-500">*</span>
                        </label>
                        <select name="payment_method" id="payment_method"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="cash" {{ old('payment_method', 'cash') === 'cash' ? 'selected' : '' }}>Cash on Hand</option>
                            <option value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="card" {{ old('payment_method') === 'card' ? 'selected' : '' }}>Debit / Credit Card</option>
                            <option value="bkash" {{ old('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                            <option value="nagad" {{ old('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                            <option value="rocket" {{ old('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                            <option value="cheque" {{ old('payment_method') === 'cheque' ? 'selected' : '' }}>Cheque</option>
                        </select>
                    </div>

                    <div id="bank_account_wrap" class="{{ in_array(old('payment_method'), ['bank_transfer', 'card']) ? '' : 'hidden' }}">
                        <label for="payment_bank_id" class="block text-xs font-semibold text-gray-700 mb-2">
                            Bank Account <span class="text-red-500">*</span>
                        </label>
                        <select name="payment_bank_id" id="payment_bank_id"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="">-- Select Bank Account --</option>
                            @foreach($banks as $bank)
                                <option value="{{ $bank->id }}" {{ (string)old('payment_bank_id') === (string)$bank->id ? 'selected' : '' }}>
                                    {{ $bank->name }} ({{ $bank->account_number ?? 'Main' }}) - Bal: {{ number_format((float)($bank->opening_balance ?? 0), 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="payment_reference" class="block text-xs font-semibold text-gray-700 mb-2">
                            Payment Reference / Transaction ID
                        </label>
                        <input type="text" name="payment_reference" id="payment_reference" value="{{ old('payment_reference') }}"
                            placeholder="e.g. TrxID, Cheque No, Bank slip #"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                </div>
            </div>
        </div>

        <!-- PO Items / Search & Add Products Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-gray-100">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-r from-amber-500 to-orange-500 rounded-lg flex items-center justify-center text-white">
                        <i class="fas fa-boxes-stacked"></i>
                    </div>
                    <div>
                        <div class="flex items-center space-x-2">
                            <h2 class="text-lg font-semibold text-gray-900">Search & Add Products</h2>
                            <span id="po-items-count-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-orange-500 mr-1.5 animate-pulse"></span>
                                <span id="po-items-count-text">0 items</span>
                            </span>
                        </div>
                        <p class="text-sm text-gray-500">Add items manually or use a barcode scanner. Real-time cost & price calculation.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="showQuickCreateProduct()" class="inline-flex items-center text-xs font-semibold text-orange-600 bg-orange-50 border border-orange-200 hover:bg-orange-100 px-3 py-1.5 rounded-lg shadow-sm transition-colors">
                        <i class="fas fa-plus-circle mr-1.5 text-orange-600 text-sm"></i>
                        Quick Create Product
                    </button>
                    <span class="inline-flex items-center text-xs font-medium text-green-700 bg-green-50 border border-green-200 px-3 py-1.5 rounded-lg shadow-sm">
                        <i class="fas fa-barcode mr-1.5 text-green-600 text-sm"></i>
                        Barcode Ready (Auto-Increment on Scan)
                    </span>
                </div>
            </div>

            <!-- Search & Scan Bar -->
            <div class="mb-6 relative">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-base"></i>
                    </div>
                    <input type="text" id="productSearch" 
                        class="block w-full pl-11 pr-24 py-3 rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm font-medium bg-white"
                        placeholder="Scan barcode or search by product name, SKU, custom code..."
                        autocomplete="off">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                        <span class="text-xs font-mono text-gray-400 bg-gray-100 px-2 py-0.5 rounded border border-gray-200">
                            ↵ Enter
                        </span>
                    </div>
                </div>
                <div class="flex items-center justify-between mt-2 px-1 text-xs text-gray-500">
                    <span><i class="fas fa-info-circle text-orange-500 mr-1"></i> Press <strong class="text-gray-700">Enter</strong> to auto-add scanned product. Scanning again increases quantity.</span>
                    <span id="searchStatusHint" class="hidden text-orange-600 font-semibold"><i class="fas fa-spinner fa-spin mr-1"></i>Searching...</span>
                </div>
                <!-- Autocomplete Dropdown -->
                <div id="productSearchResults" class="mt-2 border border-gray-200 rounded-lg shadow-xl bg-white max-h-72 overflow-y-auto hidden absolute w-full z-50 divide-y divide-gray-100"></div>
            </div>

            <!-- Products Table -->
            <div class="rounded-lg border border-gray-200 overflow-hidden shadow-sm bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Product / Variant Details</th>
                                <th class="px-3 py-3 text-center text-xs font-bold text-gray-600 uppercase tracking-wider w-28">Quantity</th>
                                <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase tracking-wider w-32">Unit Cost</th>
                                <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase tracking-wider w-28">Profit (%)</th>
                                <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase tracking-wider w-32">Selling Price</th>
                                @if(!empty($enableWholesalePricing))
                                <th class="px-3 py-3 text-right text-xs font-bold text-orange-600 uppercase tracking-wider w-32">Wholesale Price</th>
                                @endif
                                <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase tracking-wider w-24">Disc (%)</th>
                                <th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase tracking-wider w-24">Tax (%)</th>
                                <th class="px-4 py-3 text-right text-xs font-bold text-gray-600 uppercase tracking-wider w-36">Total</th>
                                <th class="px-3 py-3 text-center text-xs font-bold text-gray-600 uppercase tracking-wider w-16">Action</th>
                            </tr>
                        </thead>
                        <tbody id="productsTableBody" class="bg-white divide-y divide-gray-100">
                            <tr id="noProductsRow">
                                <td colspan="{{ !empty($enableWholesalePricing) ? 10 : 9 }}" class="px-6 py-12 text-center bg-gray-50/50">
                                    <div class="w-16 h-16 rounded-2xl bg-orange-50 text-orange-500 flex items-center justify-center mx-auto mb-3 border border-orange-100">
                                        <i class="fas fa-dolly text-2xl"></i>
                                    </div>
                                    <h4 class="text-sm font-bold text-gray-800 mb-1">No products added yet</h4>
                                    <p class="text-xs text-gray-500 max-w-sm mx-auto">Scan barcode above or search by product name/SKU to populate items into this purchase order.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Totals & Financial Summary Breakdown -->
            <div class="mt-6 pt-6 border-t border-gray-200">
                <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
                    <div class="text-xs text-gray-500 space-y-1">
                        <div class="flex items-center space-x-2 text-green-700 font-medium">
                            <i class="fas fa-shield-alt text-green-500"></i>
                            <span>Authoritative backend financial calculations & stock validation enabled.</span>
                        </div>
                        <p class="text-gray-400">All subtotals, taxes, and balance dues calculate in real-time with double-entry integrity.</p>
                    </div>

                    <div class="w-full lg:w-96 bg-gray-50 border border-gray-200 rounded-xl p-5 shadow-sm space-y-3">
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500 font-medium">Items Gross Subtotal:</span>
                            <span class="font-semibold text-gray-800 font-mono" id="subtotal-display">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500 font-medium">Line Item Discounts:</span>
                            <span class="font-semibold text-green-600 font-mono" id="line-discount-display">- 0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500 font-medium">Order Level Discount:</span>
                            <span class="font-semibold text-green-600 font-mono" id="order-discount-display">- 0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500 font-medium">Total Tax Amount:</span>
                            <span class="font-semibold text-gray-800 font-mono" id="tax-display">+ 0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500 font-medium">Shipping & Handling:</span>
                            <span class="font-semibold text-gray-800 font-mono" id="shipping-display">+ 0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-base font-bold pt-3 border-t border-gray-200">
                            <span class="text-gray-900">Grand Total:</span>
                            <span class="text-lg font-extrabold text-orange-600 font-mono" id="grand-total-display">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm font-medium pt-1">
                            <span class="text-gray-700">Advance Paid:</span>
                            <span class="font-semibold text-green-600 font-mono" id="paid-display">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm font-bold pt-2 border-t border-gray-200">
                            <span class="text-gray-900">Balance Due:</span>
                            <span class="text-base font-extrabold text-red-600 font-mono" id="due-display">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notes & Terms Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-comment-alt text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Notes & Terms</h2>
                    <p class="text-sm text-gray-500">Additional instructions and commercial terms</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-comment-alt mr-1 text-gray-400"></i>Purchase Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition"
                        placeholder="Add handling requirements, packaging instructions, or contact details...">{{ old('notes') }}</textarea>
                </div>

                <div>
                    <label for="terms" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-file-contract mr-1 text-gray-400"></i>Terms & Conditions
                    </label>
                    <textarea name="terms" id="terms" rows="3"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition"
                        placeholder="Payment terms (e.g. Net 30), replacement warranty, return agreement...">{{ old('terms') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Submit & Actions Bar -->
        <div class="flex justify-end space-x-3">
            <a href="{{ route('purchase-orders.index') }}" class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-base font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
            <button type="submit" id="btn-submit-po" class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-base font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.01]">
                <i class="fas fa-save mr-2"></i> Create Purchase Order
            </button>
        </div>
    </form>
</div>

<!-- JavaScript Logic Engine -->
@include('purchase-orders.partials._pricing_margin_script')
<script>
const STORE_CURRENCY = @json($storeCurrency ?? 'BDT');
window.enableWholesalePricing = {{ !empty($enableWholesalePricing) ? 'true' : 'false' }};
let supplierSearchTimeout = null;
let productSearchTimeout = null;
let selectedProducts = [];

function newPoLineId() {
    return 'poline_' + Date.now() + '_' + Math.random().toString(36).slice(2, 9);
}

function escapeHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function ensurePoLineProductShape(p) {
    if (!p.lineId) p.lineId = newPoLineId();
    if (typeof p.is_variable === 'undefined') p.is_variable = !!(p.variants && p.variants.length);
    if (!Array.isArray(p.variants)) p.variants = [];
    if (typeof p.variant_id === 'undefined' || p.variant_id === '') p.variant_id = null;
    if (typeof p.selling_price === 'undefined') p.selling_price = null;
    if (typeof p.profit_margin === 'undefined') p.profit_margin = null;
    if (typeof p.wholesale_selling_price === 'undefined') p.wholesale_selling_price = null;
    if (typeof p.notes === 'undefined') p.notes = '';
    if (typeof p.serial_imei === 'undefined') p.serial_imei = '';
    if (typeof p.tax_rate === 'undefined') p.tax_rate = 0;
    if (typeof p.discount_rate === 'undefined') p.discount_rate = 0;
    if (typeof p.show_details === 'undefined') p.show_details = false;
    if (window.PurchasePricingEngine) {
        window.PurchasePricingEngine.hydrateLine(p);
    }
    return p;
}

// Hydrate initial lines if restored from old input or deep linked product
const rawInitialLines = @json($initialLines ?? []);
if (Array.isArray(rawInitialLines) && rawInitialLines.length > 0) {
    selectedProducts = rawInitialLines.map(ensurePoLineProductShape);
}

// ---------------- SUPPLIER SEARCH & QUICK CREATE ---------------- //
function initializeSupplierSearch() {
    const searchInput = document.getElementById('supplier_search');
    if (!searchInput) return;

    searchInput.addEventListener('focus', function() {
        searchSuppliers(this.value.trim());
    });

    searchInput.addEventListener('input', function() {
        const term = this.value.trim();
        clearTimeout(supplierSearchTimeout);
        supplierSearchTimeout = setTimeout(() => {
            searchSuppliers(term);
        }, 250);
    });

    document.addEventListener('click', function(e) {
        const searchDiv = document.getElementById('supplierSearchResults');
        const container = searchInput?.closest('.relative');
        if (searchDiv && container && !container.contains(e.target)) {
            searchDiv.classList.add('hidden');
        }
    });

    const initialSupplierId = document.getElementById('supplier_id')?.value;
    if (initialSupplierId) {
        const opt = document.querySelector(`#supplier_id option[value="${initialSupplierId}"]`);
        if (opt && opt.textContent) {
            document.getElementById('selectedSupplierName').textContent = opt.textContent.trim();
            document.getElementById('selectedSupplier').classList.remove('hidden');
        }
    }
}

async function searchSuppliers(searchTerm) {
    const resultsDiv = document.getElementById('supplierSearchResults');
    const clearBtn = document.getElementById('clearSupplierSearchBtn');
    if (clearBtn) clearBtn.classList.toggle('hidden', !searchTerm);

    try {
        const url = `{{ route('purchase-orders.search-suppliers') }}?search=${encodeURIComponent(searchTerm)}&limit=15`;
        const response = await fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (!response.ok) throw new Error('Supplier search failed');
        const result = await response.json();
        const suppliers = result.success ? result.data : [];

        if (suppliers.length === 0) {
            resultsDiv.innerHTML = '<div class="p-3 text-center text-xs text-gray-500">No matching suppliers found.</div>';
            resultsDiv.classList.remove('hidden');
            return;
        }

        let html = '<div class="py-1">';
        suppliers.forEach(supplier => {
            const dueBadge = (supplier.balance_due && supplier.balance_due > 0)
                ? `<span class="text-[11px] font-bold text-red-600 bg-red-50 border border-red-200 px-1.5 py-0.5 rounded">Due: ${parseFloat(supplier.balance_due).toFixed(2)} ${STORE_CURRENCY}</span>`
                : '';
            const creditBadge = (supplier.credit_limit && supplier.credit_limit > 0)
                ? `<span class="text-[11px] font-medium text-blue-600 bg-blue-50 border border-blue-200 px-1.5 py-0.5 rounded">Limit: ${parseFloat(supplier.credit_limit).toFixed(2)} ${STORE_CURRENCY}</span>`
                : '';

            html += `
                <div class="px-4 py-2 hover:bg-orange-50 cursor-pointer transition-colors" onclick="selectSupplier(${supplier.id}, '${escapeHtml(supplier.name).replace(/'/g, "\\'")}', '${escapeHtml(supplier.company_name || '').replace(/'/g, "\\'")}', '${escapeHtml(supplier.phone || '').replace(/'/g, "\\'")}', ${supplier.balance_due || 0}, ${supplier.credit_limit || 0})">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-medium text-sm text-gray-900">${escapeHtml(supplier.name)} ${supplier.company_name ? '<span class="text-gray-500 font-normal">(' + escapeHtml(supplier.company_name) + ')</span>' : ''}</div>
                        <div class="flex items-center gap-1">${dueBadge}${creditBadge}</div>
                    </div>
                    <div class="text-xs text-gray-500 flex items-center gap-2 mt-0.5">
                        ${supplier.phone ? '<span><i class="fas fa-phone mr-1 text-gray-400"></i>' + escapeHtml(supplier.phone) + '</span>' : ''}
                        ${supplier.email ? '<span><i class="fas fa-envelope mr-1 text-gray-400"></i>' + escapeHtml(supplier.email) + '</span>' : ''}
                    </div>
                </div>
            `;
        });
        html += '</div>';
        resultsDiv.innerHTML = html;
        resultsDiv.classList.remove('hidden');
    } catch (err) {
        console.error(err);
    }
}

function selectSupplier(id, name, companyName, phone, balanceDue, creditLimit) {
    const select = document.getElementById('supplier_id');
    let option = select.querySelector(`option[value="${id}"]`);
    if (!option) {
        option = document.createElement('option');
        option.value = id;
        option.textContent = name + (companyName ? ' (' + companyName + ')' : '');
        select.appendChild(option);
    }
    select.value = id;

    document.getElementById('selectedSupplierName').textContent = name + (companyName ? ' — ' + companyName : '');
    document.getElementById('selectedSupplierMeta').textContent = phone ? 'Phone: ' + phone : '';

    const dueBadge = document.getElementById('supplierDueBadge');
    const dueText = document.getElementById('supplierDueText');
    if (dueBadge && dueText) {
        if (balanceDue && parseFloat(balanceDue) > 0) {
            dueText.textContent = parseFloat(balanceDue).toFixed(2);
            dueBadge.classList.remove('hidden');
        } else {
            dueBadge.classList.add('hidden');
        }
    }

    const creditBadge = document.getElementById('supplierCreditBadge');
    const creditText = document.getElementById('supplierCreditText');
    if (creditBadge && creditText) {
        if (creditLimit && parseFloat(creditLimit) > 0) {
            creditText.textContent = parseFloat(creditLimit).toFixed(2);
            creditBadge.classList.remove('hidden');
        } else {
            creditBadge.classList.add('hidden');
        }
    }

    document.getElementById('selectedSupplier').classList.remove('hidden');
    document.getElementById('supplier_search').value = '';
    document.getElementById('supplierSearchResults').classList.add('hidden');
    document.getElementById('clearSupplierSearchBtn').classList.add('hidden');
}

function clearSelectedSupplier() {
    document.getElementById('supplier_id').value = '';
    document.getElementById('selectedSupplier').classList.add('hidden');
    document.getElementById('supplier_search').value = '';
}

function clearSupplierSearch() {
    document.getElementById('supplier_search').value = '';
    document.getElementById('supplierSearchResults').classList.add('hidden');
    document.getElementById('clearSupplierSearchBtn').classList.add('hidden');
}

function showQuickCreateSupplier() {
    const existingModal = document.getElementById('quickCreateSupplierModal');
    if (existingModal) existingModal.remove();

    const modal = document.createElement('div');
    modal.id = 'quickCreateSupplierModal';
    modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4';
    modal.innerHTML = `
        <div class="relative mx-auto p-5 border w-full max-w-md shadow-2xl rounded-xl bg-white animate-scale-up">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900 flex items-center">
                    <i class="fas fa-truck text-orange-600 mr-2"></i>Quick Create Supplier
                </h3>
                <button type="button" onclick="closeQuickCreateSupplier()" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="quickSupplierErrors" class="hidden mb-3 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg font-medium"></div>

            <form id="quickCreateSupplierForm" onsubmit="submitQuickCreateSupplier(event)" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Supplier Name</label>
                    <input type="text" name="name" placeholder="Contact or business name" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Company Name</label>
                    <input type="text" name="company_name" placeholder="Company name (optional)" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Phone Number <span class="text-red-500 font-bold">*</span></label>
                    <input type="text" name="phone" required placeholder="01XXXXXXXXX" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" placeholder="supplier@example.com" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Address</label>
                    <textarea name="address" rows="2" placeholder="Full address" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-3 border-t border-gray-100">
                    <button type="button" onclick="closeQuickCreateSupplier()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" id="submitQuickSupplierBtn" class="px-4 py-2 bg-orange-600 text-white rounded-lg text-sm font-bold hover:bg-orange-700">
                        <span>Save Supplier</span>
                    </button>
                </div>
            </form>
        </div>
    `;
    document.body.appendChild(modal);
}

function closeQuickCreateSupplier() {
    const modal = document.getElementById('quickCreateSupplierModal');
    if (modal) modal.remove();
}

async function submitQuickCreateSupplier(event) {
    event.preventDefault();
    const errorBox = document.getElementById('quickSupplierErrors');
    if (errorBox) { errorBox.classList.add('hidden'); errorBox.innerHTML = ''; }

    const form = event.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    data._token = '{{ csrf_token() }}';

    const submitBtn = document.getElementById('submitQuickSupplierBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Saving...';
    }

    try {
        const response = await fetch('{{ route("purchase-orders.quick-create-supplier") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': data._token
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (response.ok && result.success && result.data) {
            selectSupplier(result.data.id, result.data.name, result.data.company_name, result.data.phone, result.data.balance_due || 0, result.data.credit_limit || 0);
            closeQuickCreateSupplier();
        } else {
            let errorMsg = result.message || 'Error saving supplier.';
            if (result.errors) {
                const messages = Object.values(result.errors).flat();
                if (messages.length > 0) errorMsg = messages.join('<br>');
            }
            if (errorBox) {
                errorBox.innerHTML = errorMsg;
                errorBox.classList.remove('hidden');
            }
        }
    } catch (err) {
        if (errorBox) {
            errorBox.innerHTML = 'An unexpected error occurred.';
            errorBox.classList.remove('hidden');
        }
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Save Supplier</span>';
        }
    }
}

// ---------------- QUICK CREATE PRODUCT ---------------- //
const poProductCategories = @json($categories ?? []);

function showQuickCreateProduct(prefilledName = '') {
    const existing = document.getElementById('quickCreateProductModal');
    if (existing) existing.remove();

    const catOptions = '<option value="">-- Select Category (Optional) --</option>' + (poProductCategories || []).map(c => {
        return `<option value="${c.id}">${escapeHtml(c.name)}</option>`;
    }).join('');

    const modal = document.createElement('div');
    modal.id = 'quickCreateProductModal';
    modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4';
    modal.innerHTML = `
        <div class="relative mx-auto p-5 border w-full max-w-lg shadow-2xl rounded-xl bg-white animate-scale-up">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900 flex items-center">
                    <i class="fas fa-box text-orange-600 mr-2"></i>Quick Create Product
                </h3>
                <button type="button" onclick="closeQuickCreateProduct()" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="quickProductErrors" class="hidden mb-3 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg font-medium"></div>

            <form id="quickCreateProductForm" onsubmit="submitQuickCreateProduct(event)" class="space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Product Name <span class="text-red-500 font-bold">*</span></label>
                        <input type="text" name="name" id="quick_prod_name" required value="${escapeHtml(prefilledName)}" placeholder="e.g. Wireless Mouse, Cotton T-Shirt..." class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">SKU <span class="text-gray-400 font-normal">(Auto if empty)</span></label>
                        <input type="text" name="sku" placeholder="e.g. SKU-1001" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Barcode / UPC</label>
                        <input type="text" name="barcode" placeholder="Scan or enter barcode" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Purchase / Cost Price <span class="text-red-500 font-bold">*</span></label>
                        <input type="number" step="0.01" min="0" name="cost_price" required placeholder="0.00" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Retail Selling Price</label>
                        <input type="number" step="0.01" min="0" name="selling_price" placeholder="0.00" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Category</label>
                        <select name="category_id" class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                            ${catOptions}
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Unit of Measure</label>
                        <input type="text" name="unit" value="pcs" placeholder="pcs, kg, box, etc." class="block w-full px-3 py-2 text-sm rounded-lg border border-gray-300 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </div>
                <div class="flex justify-end space-x-2 pt-3 border-t border-gray-100">
                    <button type="button" onclick="closeQuickCreateProduct()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" id="submitQuickProductBtn" class="px-4 py-2 bg-orange-600 text-white rounded-lg text-sm font-bold hover:bg-orange-700 shadow-sm">
                        <span>Save & Add to Order</span>
                    </button>
                </div>
            </form>
        </div>
    `;
    document.body.appendChild(modal);
    setTimeout(() => {
        const input = document.getElementById('quick_prod_name');
        if (input) {
            input.focus();
            if (prefilledName) input.setSelectionRange(prefilledName.length, prefilledName.length);
        }
    }, 50);
}

function closeQuickCreateProduct() {
    const modal = document.getElementById('quickCreateProductModal');
    if (modal) modal.remove();
}

async function submitQuickCreateProduct(event) {
    event.preventDefault();
    const errorBox = document.getElementById('quickProductErrors');
    if (errorBox) { errorBox.classList.add('hidden'); errorBox.innerHTML = ''; }

    const form = event.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    data._token = '{{ csrf_token() }}';

    const submitBtn = document.getElementById('submitQuickProductBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Saving...';
    }

    try {
        const response = await fetch('{{ route("purchase-orders.quick-create-product") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': data._token
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (response.ok && result.success && result.data) {
            closeQuickCreateProduct();
            addPoProductFromSearch(result.data);
            const searchInput = document.getElementById('productSearch');
            if (searchInput) searchInput.value = '';
            const resultsDiv = document.getElementById('productSearchResults');
            if (resultsDiv) resultsDiv.classList.add('hidden');
        } else {
            let errorMsg = result.message || 'Error saving product.';
            if (result.errors) {
                const messages = Object.values(result.errors).flat();
                if (messages.length > 0) errorMsg = messages.join('<br>');
            }
            if (errorBox) {
                errorBox.innerHTML = errorMsg;
                errorBox.classList.remove('hidden');
            }
        }
    } catch (err) {
        if (errorBox) {
            errorBox.innerHTML = 'An unexpected error occurred while saving the product.';
            errorBox.classList.remove('hidden');
        }
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Save & Add to Order</span>';
        }
    }
}

// ---------------- PRODUCT SEARCH & INTERACTIVE TABLE ---------------- //
function initializeProductSearch() {
    const searchInput = document.getElementById('productSearch');
    if (!searchInput) return;

    searchInput.addEventListener('keydown', async function(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const term = this.value.trim();
        if (!term) return;

        const resultsDiv = document.getElementById('productSearchResults');
        const warehouseId = document.getElementById('warehouse_id')?.value;
        try {
            let url = `{{ route('purchase-orders.search-products') }}?search=${encodeURIComponent(term)}&limit=20`;
            if (warehouseId) url += `&warehouse_id=${warehouseId}`;

            const response = await fetch(url, { method: 'GET', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('Search failed');
            const result = await response.json();
            const products = result.success ? result.data : [];

            if (products.length === 1) {
                addPoProductFromSearch(products[0], products[0].matched_variant_id);
                this.value = '';
                resultsDiv.classList.add('hidden');
            } else if (products.length > 1) {
                searchProducts(term, false);
            } else {
                const escapedTerm = escapeHtml(term);
                const safeTermJs = escapedTerm.replace(/'/g, "\\'");
                resultsDiv.innerHTML = `
                    <div class="p-4 text-center text-sm text-gray-500">
                        <div>No product found matching "${escapedTerm}".</div>
                        <div class="mt-2 pt-2 border-t border-gray-100">
                            <button type="button" onclick="showQuickCreateProduct('${safeTermJs}')" class="inline-flex items-center text-xs font-bold text-orange-600 hover:text-orange-800 bg-orange-50 hover:bg-orange-100 px-3 py-1.5 rounded-lg border border-orange-200 transition-colors">
                                <i class="fas fa-plus-circle mr-1.5"></i>Quick Create "${escapedTerm}" as New Product
                            </button>
                        </div>
                    </div>
                `;
                resultsDiv.classList.remove('hidden');
            }
        } catch (err) {
            console.error(err);
        }
    });

    searchInput.addEventListener('focus', function() {
        searchProducts(this.value.trim(), this.value.trim().length === 0);
    });

    searchInput.addEventListener('input', function() {
        const term = this.value.trim();
        clearTimeout(productSearchTimeout);
        productSearchTimeout = setTimeout(() => {
            searchProducts(term, term.length === 0);
        }, 250);
    });

    document.addEventListener('click', function(e) {
        const searchDiv = document.getElementById('productSearchResults');
        const container = searchInput?.closest('.relative');
        if (searchDiv && container && !container.contains(e.target)) {
            searchDiv.classList.add('hidden');
        }
    });
}

async function searchProducts(searchTerm, isSuggestions) {
    const resultsDiv = document.getElementById('productSearchResults');
    const warehouseId = document.getElementById('warehouse_id')?.value;
    const limit = isSuggestions ? 12 : 10;
    const hint = document.getElementById('searchStatusHint');
    if (hint) hint.classList.remove('hidden');

    try {
        let url = `{{ route('purchase-orders.search-products') }}?search=${encodeURIComponent(searchTerm)}&limit=${limit}`;
        if (warehouseId) url += `&warehouse_id=${warehouseId}`;

        const response = await fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (!response.ok) throw new Error('Search failed');
        const result = await response.json();
        const products = result.success ? result.data : [];

        if (products.length === 0) {
            const escapedTerm = escapeHtml(searchTerm);
            const safeTermJs = escapedTerm.replace(/'/g, "\\'");
            const quickCreatePrompt = (!isSuggestions && searchTerm)
                ? `<div class="mt-2 pt-2 border-t border-gray-100">
                    <button type="button" onclick="showQuickCreateProduct('${safeTermJs}')" class="inline-flex items-center text-xs font-bold text-orange-600 hover:text-orange-800 bg-orange-50 hover:bg-orange-100 px-3 py-1.5 rounded-lg border border-orange-200 transition-colors">
                        <i class="fas fa-plus-circle mr-1.5"></i>Quick Create "${escapedTerm}" as New Product
                    </button>
                   </div>`
                : '';
            resultsDiv.innerHTML = `<div class="p-4 text-center text-sm text-gray-500">
                <div>${isSuggestions ? 'No products available.' : 'No products found matching "' + escapedTerm + '".'}</div>
                ${quickCreatePrompt}
            </div>`;
            resultsDiv.classList.remove('hidden');
            return;
        }

        let html = '<div class="py-1">';
        if (isSuggestions) {
            html += '<div class="px-4 py-2 bg-gray-50 border-b border-gray-100 text-xs font-bold text-gray-500 uppercase tracking-wider flex items-center justify-between"><span><i class="fas fa-bolt text-amber-500 mr-1"></i>Quick Suggestions</span><span class="text-xs text-gray-400 font-normal">Click to add</span></div>';
        }

        products.forEach((product, idx) => {
            const costPrice = parseFloat(product.cost_price) || 0;
            const currentStock = parseFloat(product.current_stock) || 0;
            const stockBadgeClass = currentStock > 10 ? 'bg-green-50 text-green-700 border-green-200' : (currentStock > 0 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-red-50 text-red-700 border-red-200');
            const inListCount = selectedProducts.filter(p => p.id === product.id).length;

            html += `
                <div class="po-search-item px-4 py-3 hover:bg-orange-50 cursor-pointer transition-all flex items-center justify-between gap-3 border-b border-gray-100" data-idx="${idx}">
                    <div class="min-w-0 flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-lg bg-gray-100 text-gray-600 flex items-center justify-center flex-shrink-0 text-sm">
                            <i class="fas fa-cube"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-gray-900 truncate flex items-center gap-1.5">
                                <span>${escapeHtml(product.name)}</span>
                                ${inListCount > 0 ? '<span class="text-xs font-bold px-1.5 py-0.5 rounded-full bg-orange-100 text-orange-800">' + inListCount + ' in list</span>' : ''}
                                ${product.is_variable && product.variants?.length ? '<span class="text-xs font-bold px-1.5 py-0.5 rounded-full bg-purple-100 text-purple-800">' + product.variants.length + ' variants</span>' : ''}
                            </div>
                            <div class="text-xs text-gray-500 flex items-center gap-2 mt-0.5">
                                ${product.sku ? '<span class="font-mono bg-gray-100 px-1 py-0.5 rounded">SKU: ' + escapeHtml(product.sku) + '</span>' : ''}
                                ${product.barcode ? '<span class="font-mono"><i class="fas fa-barcode mr-0.5 text-gray-400"></i>' + escapeHtml(product.barcode) + '</span>' : ''}
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center space-x-3 flex-shrink-0">
                        <div class="text-right text-xs">
                            <div class="font-bold text-gray-800 font-mono">${costPrice.toFixed(2)} <span class="text-gray-500 font-normal">${STORE_CURRENCY}</span></div>
                            <span class="inline-block text-xs font-semibold px-2 py-0.5 rounded border ${stockBadgeClass}">Stock: ${currentStock}</span>
                        </div>
                        <div class="w-7 h-7 rounded-lg bg-gray-100 text-gray-500 flex items-center justify-center text-xs hover:bg-orange-500 hover:text-white transition-colors">
                            <i class="fas fa-plus"></i>
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        resultsDiv.innerHTML = html;
        resultsDiv.querySelectorAll('.po-search-item').forEach(el => {
            const idx = parseInt(el.getAttribute('data-idx'), 10);
            el.addEventListener('click', () => {
                if (!isNaN(idx) && products[idx]) addPoProductFromSearch(products[idx], products[idx].matched_variant_id);
            });
        });
        resultsDiv.classList.remove('hidden');
    } catch (err) {
        console.error(err);
    } finally {
        if (hint) hint.classList.add('hidden');
    }
}

window.addPoProductFromSearch = function(product, matchedVariantId = null) {
    if (!product || product.id == null) return;
    const searchInput = document.getElementById('productSearch');
    const resultsDiv = document.getElementById('productSearchResults');
    if (searchInput) searchInput.value = '';
    if (resultsDiv) resultsDiv.classList.add('hidden');

    const isVariable = !!product.is_variable && Array.isArray(product.variants) && product.variants.length > 0;
    const targetVariantId = matchedVariantId || product.matched_variant_id || null;

    if (isVariable) {
        if (targetVariantId) {
            const existingVariant = selectedProducts.find(p => p.id === product.id && p.is_variable && parseInt(p.variant_id, 10) === parseInt(targetVariantId, 10));
            if (existingVariant) {
                existingVariant.quantity = (parseFloat(existingVariant.quantity) || 0) + 1;
                updateProductsTable();
                return;
            }
        }

        const newLine = ensurePoLineProductShape({
            lineId: newPoLineId(),
            id: product.id,
            variant_id: targetVariantId ? parseInt(targetVariantId, 10) : null,
            is_variable: true,
            variants: product.variants,
            name: product.name,
            sku: product.sku || '',
            unit: product.unit || '',
            cost_price: parseFloat(product.cost_price) || 0,
            unit_cost: parseFloat(product.cost_price) || 0,
            profit_margin: product.profit_margin != null && product.profit_margin !== '' ? parseFloat(product.profit_margin) : null,
            selling_price: product.selling_price != null ? parseFloat(product.selling_price) : null,
            wholesale_selling_price: product.wholesale_selling_price != null ? parseFloat(product.wholesale_selling_price) : null,
            quantity: 1,
            discount_rate: 0,
            tax_rate: 0,
            current_stock: parseFloat(product.current_stock) || 0,
            notes: '',
            serial_imei: '',
            show_details: false,
        });

        if (targetVariantId) {
            const v = (product.variants || []).find(x => parseInt(x.id, 10) === parseInt(targetVariantId, 10));
            if (v) {
                if (window.PurchasePricingEngine) {
                    window.PurchasePricingEngine.applyVariantSelection(newLine, v);
                }
                newLine.current_stock = parseFloat(v.stock_quantity) || 0;
                if (v.sku) newLine.sku = v.sku;
            }
        }

        selectedProducts.push(newLine);
        updateProductsTable();
        return;
    }

    const existing = selectedProducts.find(p => p.id === product.id && !p.is_variable);
    if (existing) {
        existing.quantity = (parseFloat(existing.quantity) || 0) + 1;
        if (product.current_stock != null) existing.current_stock = parseFloat(product.current_stock) || 0;
        updateProductsTable();
        return;
    }

    selectedProducts.push(ensurePoLineProductShape({
        lineId: newPoLineId(),
        id: product.id,
        variant_id: null,
        is_variable: false,
        variants: [],
        name: product.name,
        sku: product.sku || '',
        unit: product.unit || '',
        cost_price: parseFloat(product.cost_price) || 0,
        unit_cost: parseFloat(product.cost_price) || 0,
        profit_margin: product.profit_margin != null && product.profit_margin !== '' ? parseFloat(product.profit_margin) : null,
        selling_price: product.selling_price != null ? parseFloat(product.selling_price) : null,
        wholesale_selling_price: product.wholesale_selling_price != null ? parseFloat(product.wholesale_selling_price) : null,
        quantity: 1,
        discount_rate: 0,
        tax_rate: 0,
        current_stock: parseFloat(product.current_stock) || 0,
        notes: '',
        serial_imei: '',
        show_details: false,
    }));
    updateProductsTable();
};

window.onPoLineVariantChange = function(lineId, variantId) {
    const p = selectedProducts.find(x => x.lineId === lineId);
    if (!p || !p.is_variable) return;
    const vid = parseInt(variantId, 10) || null;
    p.variant_id = vid && vid > 0 ? vid : null;
    const v = (p.variants || []).find(x => parseInt(x.id, 10) === p.variant_id);
    if (v) {
        if (window.PurchasePricingEngine) {
            window.PurchasePricingEngine.applyVariantSelection(p, v);
        }
        p.current_stock = parseFloat(v.stock_quantity) || 0;
        if (v.sku) p.sku = v.sku;
    }
    updateProductsTable();
};

function removeProduct(lineId) {
    selectedProducts = selectedProducts.filter(p => p.lineId !== lineId);
    updateProductsTable();
}

function toggleLineDetails(lineId) {
    const p = selectedProducts.find(x => x.lineId === lineId);
    if (p) {
        p.show_details = !p.show_details;
        updateProductsTable();
    }
}

function calculatePoLineTotal(product) {
    const qty = parseFloat(product.quantity) || 1;
    const unitCost = parseFloat(product.unit_cost) || 0;
    const discRate = parseFloat(product.discount_rate) || 0;
    const taxRate = parseFloat(product.tax_rate) || 0;
    const lineGrossSubtotal = qty * unitCost;
    const lineDiscountAmt = (lineGrossSubtotal * discRate) / 100;
    const lineTaxable = Math.max(0, lineGrossSubtotal - lineDiscountAmt);
    const lineTaxAmt = (lineTaxable * taxRate) / 100;
    return lineTaxable + lineTaxAmt;
}

function handlePoPricingInput(lineId, field, inputEl) {
    const product = selectedProducts.find(p => p.lineId === lineId);
    const engine = window.PurchasePricingEngine;
    if (!product || !engine) return;

    if (field === 'unit_cost') {
        engine.applyUnitCostChange(product, inputEl.value);
    } else if (field === 'profit_margin') {
        engine.applyProfitMarginChange(product, inputEl.value);
    } else if (field === 'selling_price') {
        engine.applySellingPriceChange(product, inputEl.value);
    }

    const rowEl = inputEl.closest('tr');
    engine.syncRowDom(rowEl, product, {
        activeField: field,
        lineTotalFormatted: calculatePoLineTotal(product).toFixed(2),
    });
    recalculateFinancialSummary();
}

function handlePoPricingCommit(lineId, field, inputEl) {
    const product = selectedProducts.find(p => p.lineId === lineId);
    const engine = window.PurchasePricingEngine;
    if (!product || !engine) return;

    handlePoPricingInput(lineId, field, inputEl);
    if (field === 'unit_cost') {
        inputEl.value = engine.formatInputValue(product.unit_cost, engine.CONFIG.priceDecimals);
    } else if (field === 'profit_margin') {
        inputEl.value = engine.formatInputValue(product.profit_margin, engine.CONFIG.marginDecimals);
    } else if (field === 'selling_price') {
        inputEl.value = engine.formatInputValue(product.selling_price, engine.CONFIG.priceDecimals);
    }
}

function updateProductField(lineId, field, value) {
    const product = selectedProducts.find(p => p.lineId === lineId);
    if (!product) return;

    if (field === 'quantity') {
        product.quantity = Math.max(0.01, parseFloat(value) || 1);
    } else if (field === 'discount_rate' || field === 'tax_rate') {
        product[field] = Math.min(100, Math.max(0, parseFloat(value) || 0));
    } else if (field === 'unit_cost' && window.PurchasePricingEngine) {
        window.PurchasePricingEngine.applyUnitCostChange(product, value);
    } else if (field === 'profit_margin' && window.PurchasePricingEngine) {
        window.PurchasePricingEngine.applyProfitMarginChange(product, value);
    } else if (field === 'selling_price' && window.PurchasePricingEngine) {
        window.PurchasePricingEngine.applySellingPriceChange(product, value);
    } else if (field === 'wholesale_selling_price') {
        product[field] = (value === '' || value === null) ? null : (parseFloat(value) || 0);
    } else {
        product[field] = value;
    }
    updateProductsTable();
}

function stepQuantity(lineId, delta) {
    const product = selectedProducts.find(p => p.lineId === lineId);
    if (!product) return;
    product.quantity = Math.max(1, (parseFloat(product.quantity) || 1) + delta);
    updateProductsTable();
}

async function generateSerialsForLine(lineId, productId) {
    const p = selectedProducts.find(x => x.lineId === lineId);
    if (!p) return;
    const count = Math.max(1, Math.min(100, Math.round(p.quantity)));

    try {
        const url = `{{ route('purchase-orders.generate-serial') }}?product_id=${productId}&count=${count}`;
        const response = await fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const res = await response.json();
        if (res.success && res.data?.serial_imei) {
            p.serial_imei = res.data.serial_imei;
            updateProductsTable();
        }
    } catch (err) {
        console.error('Serial generation failed', err);
    }
}

// ---------------- RENDER PRODUCTS TABLE & RECALCULATIONS ---------------- //
function updateProductsTable() {
    const tbody = document.getElementById('productsTableBody');
    const countBadge = document.getElementById('po-items-count-text');

    if (countBadge) {
        countBadge.textContent = selectedProducts.length + (selectedProducts.length === 1 ? ' item' : ' items');
    }

    const tableColspan = window.enableWholesalePricing ? 10 : 9;

    if (selectedProducts.length === 0) {
        tbody.innerHTML = `
            <tr id="noProductsRow">
                <td colspan="${tableColspan}" class="px-6 py-12 text-center bg-gray-50/50">
                    <div class="w-16 h-16 rounded-2xl bg-orange-50 text-orange-500 flex items-center justify-center mx-auto mb-3 border border-orange-100">
                        <i class="fas fa-dolly text-2xl"></i>
                    </div>
                    <h4 class="text-sm font-bold text-gray-800 mb-1">No products added yet</h4>
                    <p class="text-xs text-gray-500 max-w-sm mx-auto">Scan barcode above or search by product name/SKU to populate items into this purchase order.</p>
                </td>
            </tr>
        `;
        recalculateFinancialSummary();
        return;
    }

    let html = '';
    selectedProducts.forEach((product) => {
        ensurePoLineProductShape(product);
        const lineIdJs = String(product.lineId).replace(/'/g, "\\'");
        const qty = parseFloat(product.quantity) || 1;
        const unitCost = parseFloat(product.unit_cost) || 0;
        const pricingEngine = window.PurchasePricingEngine;
        const profitMarginInput = pricingEngine ? pricingEngine.formatInputValue(product.profit_margin, pricingEngine.CONFIG.marginDecimals) : (product.profit_margin != null ? product.profit_margin : '');
        const sellingPrice = pricingEngine ? pricingEngine.formatInputValue(product.selling_price, pricingEngine.CONFIG.priceDecimals) : (product.selling_price != null ? parseFloat(product.selling_price) : '');
        const wholesaleSellingPrice = product.wholesale_selling_price != null ? parseFloat(product.wholesale_selling_price) : '';
        const discRate = parseFloat(product.discount_rate) || 0;
        const taxRate = parseFloat(product.tax_rate) || 0;
        const lineTotal = calculatePoLineTotal(product);

        let stockText = '0';
        let stockBadgeClass = 'text-red-600 bg-red-50 border-red-200';
        if (product.is_variable) {
            if (product.variant_id) {
                const v = (product.variants || []).find(x => parseInt(x.id, 10) === parseInt(product.variant_id, 10));
                const sq = v ? parseFloat(v.stock_quantity) || 0 : 0;
                stockText = sq.toString();
                stockBadgeClass = sq > 0 ? 'text-gray-600 bg-gray-100 border-gray-200' : 'text-red-600 bg-red-50 border-red-200';
            } else {
                stockText = 'Select variant';
                stockBadgeClass = 'text-amber-700 bg-amber-50 border-amber-200';
            }
        } else {
            const sq = parseFloat(product.current_stock) || 0;
            stockText = sq.toString();
            stockBadgeClass = sq > 0 ? 'text-gray-600 bg-gray-100 border-gray-200' : 'text-red-600 bg-red-50 border-red-200';
        }

        let variantDropdown = '';
        if (product.is_variable && (product.variants || []).length > 0) {
            const options = '<option value="">-- Choose Variant / Size --</option>' + (product.variants || []).map(v => {
                const sel = parseInt(product.variant_id, 10) === parseInt(v.id, 10) ? ' selected' : '';
                return `<option value="${v.id}" ${sel}>${escapeHtml(v.label)} (Stock: ${v.stock_quantity ?? 0})</option>`;
            }).join('');
            const reqWarn = !product.variant_id ? '<span class="text-red-600 text-xs font-semibold block mt-1"><i class="fas fa-exclamation-circle mr-1"></i>Required before saving</span>' : '';
            variantDropdown = `
                <div class="mt-2">
                    <select class="text-xs font-medium rounded-lg border-gray-300 py-1 px-2 focus:border-orange-500 focus:ring-orange-500" onchange="onPoLineVariantChange('${lineIdJs}', this.value)">
                        ${options}
                    </select>
                    ${reqWarn}
                </div>
            `;
        }

        const marginBadge = pricingEngine ? pricingEngine.renderMarginBadgeHtml(unitCost, product.selling_price, product.profit_margin) : '';
        const marginToneClass = pricingEngine ? pricingEngine.getMarginInputToneClass(product.profit_margin) : '';
        const minMarginAttr = pricingEngine ? pricingEngine.CONFIG.minProfitMargin : '';
        const maxMarginAttr = pricingEngine ? pricingEngine.CONFIG.maxProfitMargin : '';

        let wholesalePriceCell = '';
        if (window.enableWholesalePricing) {
            wholesalePriceCell = `
                <td class="px-3 py-3 text-right whitespace-nowrap">
                    <input type="number" step="0.01" min="0" value="${wholesaleSellingPrice}"
                        onchange="updateProductField('${lineIdJs}', 'wholesale_selling_price', this.value)"
                        placeholder="—"
                        class="w-24 text-right rounded-lg border-gray-300 py-1 px-2 text-xs text-gray-800 focus:border-orange-500 focus:ring-orange-500">
                </td>
            `;
        }

        html += `
            <tr class="hover:bg-gray-50 transition-colors" data-line-id="${escapeHtml(product.lineId)}">
                <td class="px-4 py-3">
                    <div class="flex items-start space-x-3">
                        <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center flex-shrink-0 mt-0.5 border border-orange-100 text-xs">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-gray-900 leading-tight">${escapeHtml(product.name)}</div>
                            <div class="flex items-center flex-wrap gap-1.5 mt-1">
                                ${product.sku ? '<span class="text-xs font-mono text-gray-600 bg-gray-100 px-1.5 py-0.5 rounded border border-gray-200">SKU: ' + escapeHtml(product.sku) + '</span>' : ''}
                                <span class="text-xs font-medium px-2 py-0.5 rounded border ${stockBadgeClass}">Stock: ${stockText} ${escapeHtml(product.unit || '')}</span>
                            </div>
                            ${variantDropdown}
                        </div>
                    </div>
                </td>
                <td class="px-3 py-3 text-center whitespace-nowrap">
                    <div class="inline-flex items-center border border-gray-300 rounded-lg overflow-hidden bg-white shadow-sm">
                        <button type="button" onclick="stepQuantity('${lineIdJs}', -1)" class="px-2 py-1 bg-gray-50 hover:bg-gray-100 text-gray-600 text-xs font-bold border-r border-gray-300">-</button>
                        <input type="number" step="any" min="0.01" value="${qty}"
                            onchange="updateProductField('${lineIdJs}', 'quantity', this.value)"
                            class="w-14 text-center border-0 py-1 text-xs font-bold text-gray-800 focus:ring-0">
                        <button type="button" onclick="stepQuantity('${lineIdJs}', 1)" class="px-2 py-1 bg-gray-50 hover:bg-gray-100 text-gray-600 text-xs font-bold border-l border-gray-300">+</button>
                    </div>
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap">
                    <input type="number" step="0.01" min="0" value="${unitCost}"
                        data-field="unit_cost"
                        oninput="handlePoPricingInput('${lineIdJs}', 'unit_cost', this)"
                        onchange="handlePoPricingCommit('${lineIdJs}', 'unit_cost', this)"
                        class="w-24 text-right rounded-lg border-gray-300 py-1 px-2 text-xs font-bold text-gray-800 focus:border-orange-500 focus:ring-orange-500">
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap">
                    <div class="relative inline-flex items-center w-24">
                        <input type="number" step="0.01" min="${minMarginAttr}" max="${maxMarginAttr}" value="${profitMarginInput}"
                            data-field="profit_margin"
                            oninput="handlePoPricingInput('${lineIdJs}', 'profit_margin', this)"
                            onchange="handlePoPricingCommit('${lineIdJs}', 'profit_margin', this)"
                            placeholder="0"
                            class="w-full text-right rounded-lg border-gray-300 py-1 pl-2 pr-6 text-xs font-semibold focus:border-orange-500 focus:ring-orange-500 ${marginToneClass}">
                        <span class="pointer-events-none absolute right-2 text-[11px] font-bold text-gray-400">%</span>
                    </div>
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap">
                    <input type="number" step="0.01" min="0" value="${sellingPrice}"
                        data-field="selling_price"
                        oninput="handlePoPricingInput('${lineIdJs}', 'selling_price', this)"
                        onchange="handlePoPricingCommit('${lineIdJs}', 'selling_price', this)"
                        placeholder="—"
                        class="w-24 text-right rounded-lg border-gray-300 py-1 px-2 text-xs text-gray-800 focus:border-orange-500 focus:ring-orange-500">
                    <span data-role="margin-badge">${marginBadge}</span>
                </td>
                ${wholesalePriceCell}
                <td class="px-3 py-3 text-right whitespace-nowrap">
                    <input type="number" step="0.01" min="0" max="100" value="${discRate}"
                        onchange="updateProductField('${lineIdJs}', 'discount_rate', this.value)"
                        class="w-16 text-right rounded-lg border-gray-300 py-1 px-2 text-xs text-gray-800 focus:border-orange-500 focus:ring-orange-500">
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap">
                    <input type="number" step="0.01" min="0" max="100" value="${taxRate}"
                        onchange="updateProductField('${lineIdJs}', 'tax_rate', this.value)"
                        class="w-16 text-right rounded-lg border-gray-300 py-1 px-2 text-xs text-gray-800 focus:border-orange-500 focus:ring-orange-500">
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <div data-role="line-total" class="font-bold text-sm text-gray-900 font-mono">${lineTotal.toFixed(2)}</div>
                    <span class="text-xs text-gray-400 font-mono">${STORE_CURRENCY}</span>
                </td>
                <td class="px-3 py-3 text-center whitespace-nowrap">
                    <div class="flex items-center justify-center space-x-2">
                        <button type="button" onclick="toggleLineDetails('${lineIdJs}')" class="p-1.5 rounded-lg ${product.show_details ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-500 hover:text-gray-700'} transition-colors" title="Line Notes / Serials">
                            <i class="fas fa-ellipsis-h text-xs"></i>
                        </button>
                        <button type="button" onclick="removeProduct('${lineIdJs}')" class="p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition-colors" title="Remove Item">
                            <i class="fas fa-trash-alt text-xs"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;

        if (product.show_details) {
            html += `
                <tr class="bg-gray-50 border-b border-gray-200">
                    <td colspan="${tableColspan}" class="px-6 py-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Item Specification / Notes</label>
                                <input type="text" value="${escapeHtml(product.notes || '')}"
                                    onchange="updateProductField('${lineIdJs}', 'notes', this.value)"
                                    placeholder="Line-level notes or instructions..."
                                    class="w-full text-xs rounded-lg border-gray-300 bg-white py-1.5 px-3">
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-semibold text-gray-700">Serial Numbers / IMEI</label>
                                    <button type="button" onclick="generateSerialsForLine('${lineIdJs}', ${product.id})" class="text-xs text-orange-600 hover:text-orange-800 font-bold">
                                        <i class="fas fa-magic mr-1"></i> Auto-Generate (${Math.max(1, Math.round(qty))})
                                    </button>
                                </div>
                                <input type="text" value="${escapeHtml(product.serial_imei || '')}"
                                    onchange="updateProductField('${lineIdJs}', 'serial_imei', this.value)"
                                    placeholder="Comma separated serial numbers..."
                                    class="w-full text-xs rounded-lg border-gray-300 bg-white py-1.5 px-3 font-mono">
                            </div>
                        </div>
                    </td>
                </tr>
            `;
        }
    });

    tbody.innerHTML = html;
    recalculateFinancialSummary();
}

// ---------------- FINANCIAL SUMMARY RECALCULATION ---------------- //
function recalculateFinancialSummary() {
    let grossSubtotal = 0;
    let totalLineDiscounts = 0;
    let totalLineTaxes = 0;

    selectedProducts.forEach(p => {
        const qty = parseFloat(p.quantity) || 1;
        const unitCost = parseFloat(p.unit_cost) || 0;
        const discRate = parseFloat(p.discount_rate) || 0;
        const taxRate = parseFloat(p.tax_rate) || 0;

        const lineSubtotal = qty * unitCost;
        const lineDiscount = (lineSubtotal * discRate) / 100;
        const taxable = Math.max(0, lineSubtotal - lineDiscount);
        const lineTax = (taxable * taxRate) / 100;

        grossSubtotal += lineSubtotal;
        totalLineDiscounts += lineDiscount;
        totalLineTaxes += lineTax;
    });

    const discountType = document.getElementById('discount_type')?.value || 'flat';
    const rawDiscountAmount = parseFloat(document.getElementById('discount_amount')?.value || 0);
    const shippingCost = Math.max(0, parseFloat(document.getElementById('shipping_cost')?.value || 0));
    const orderTaxRate = Math.max(0, parseFloat(document.getElementById('tax_rate')?.value || 0));
    const paidAmount = Math.max(0, parseFloat(document.getElementById('paid_amount')?.value || 0));

    const netBeforeOrderDiscount = Math.max(0, grossSubtotal - totalLineDiscounts);
    let orderDiscount = 0;
    if (discountType === 'percentage') {
        const boundedRate = Math.min(100, Math.max(0, rawDiscountAmount));
        orderDiscount = (netBeforeOrderDiscount * boundedRate) / 100;
    } else {
        orderDiscount = Math.min(netBeforeOrderDiscount, Math.max(0, rawDiscountAmount));
    }

    let orderTaxAmount = 0;
    if (orderTaxRate > 0) {
        const taxableAfterOrderDiscount = Math.max(0, netBeforeOrderDiscount - orderDiscount);
        orderTaxAmount = (taxableAfterOrderDiscount * orderTaxRate) / 100;
    }

    const totalTax = totalLineTaxes + orderTaxAmount;
    const grandTotal = Math.max(0, grossSubtotal - totalLineDiscounts - orderDiscount + totalTax + shippingCost);
    const dueAmount = Math.max(0, grandTotal - paidAmount);

    document.getElementById('subtotal-display').textContent = grossSubtotal.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('line-discount-display').textContent = '- ' + totalLineDiscounts.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('order-discount-display').textContent = '- ' + orderDiscount.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('tax-display').textContent = '+ ' + totalTax.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('shipping-display').textContent = '+ ' + shippingCost.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('grand-total-display').textContent = grandTotal.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('paid-display').textContent = paidAmount.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('due-display').textContent = dueAmount.toFixed(2) + ' ' + STORE_CURRENCY;
}

// ---------------- LIVE STOCK REFRESH ON WAREHOUSE SWITCH ---------------- //
async function refreshPoLineItemsStockForWarehouse() {
    const warehouseId = document.getElementById('warehouse_id')?.value;
    if (!warehouseId || !selectedProducts.length) return;
    const productIds = selectedProducts.map(p => p.id);

    try {
        const res = await fetch(@json(route('purchase-orders.line-items-stock')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({ warehouse_id: parseInt(warehouseId, 10), product_ids: productIds }),
        });
        const json = await res.json();
        if (json.success && json.data) {
            selectedProducts.forEach(p => {
                if (!p.is_variable && json.data[p.id] !== undefined) {
                    p.current_stock = parseFloat(json.data[p.id]) || 0;
                }
            });
            updateProductsTable();
        }
    } catch (e) {
        console.error(e);
    }
}

// ---------------- FORM SUBMISSION VALIDATION & PAYLOAD COMPILATION ---------------- //
function showValidationToast(message, focusElementId) {
    let toast = document.getElementById('po-validation-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'po-validation-toast';
        toast.className = 'fixed top-5 right-5 z-50 max-w-sm bg-white border-l-4 border-red-500 shadow-2xl rounded-xl p-4 flex items-start space-x-3 animate-slide-in';
        document.body.appendChild(toast);
    }
    toast.innerHTML = `
        <i class="fas fa-exclamation-circle text-red-500 text-lg mt-0.5"></i>
        <div class="flex-1 text-sm font-semibold text-gray-800">${escapeHtml(message)}</div>
        <button type="button" onclick="this.closest('#po-validation-toast').remove()" class="text-gray-400 hover:text-gray-600">
            <i class="fas fa-times"></i>
        </button>
    `;
    clearTimeout(showValidationToast._timer);
    showValidationToast._timer = setTimeout(() => toast?.remove(), 5000);

    if (focusElementId) {
        const el = document.getElementById(focusElementId);
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.focus();
        }
    }
}

function validateAndSubmitPo(form) {
    const supplierId = document.getElementById('supplier_id')?.value;
    if (!supplierId) {
        showValidationToast('Please select a supplier for this order.', 'supplier_search');
        return false;
    }

    const warehouseId = document.getElementById('warehouse_id')?.value;
    if (!warehouseId) {
        showValidationToast('Please select a target receiving warehouse.', 'warehouse_id');
        return false;
    }

    if (selectedProducts.length === 0) {
        showValidationToast('Please add at least one product to the purchase order.', 'productSearch');
        return false;
    }

    const missingVariant = selectedProducts.find(p => p.is_variable && !p.variant_id);
    if (missingVariant) {
        showValidationToast('Please select a variant for "' + missingVariant.name + '" before saving.', 'productSearch');
        return false;
    }

    const paidAmount = parseFloat(document.getElementById('paid_amount')?.value || 0);
    if (paidAmount > 0) {
        let currentGross = 0;
        let currentLineDiscounts = 0;
        let currentLineTaxes = 0;
        selectedProducts.forEach(p => {
            const q = parseFloat(p.quantity) || 1;
            const uc = parseFloat(p.unit_cost) || 0;
            const dr = parseFloat(p.discount_rate) || 0;
            const tr = parseFloat(p.tax_rate) || 0;
            const ls = q * uc;
            const ld = (ls * dr) / 100;
            const lt = ((Math.max(0, ls - ld)) * tr) / 100;
            currentGross += ls;
            currentLineDiscounts += ld;
            currentLineTaxes += lt;
        });
        const discType = document.getElementById('discount_type')?.value || 'flat';
        const rawDisc = parseFloat(document.getElementById('discount_amount')?.value || 0);
        const shipCost = Math.max(0, parseFloat(document.getElementById('shipping_cost')?.value || 0));
        const ordTaxRate = Math.max(0, parseFloat(document.getElementById('tax_rate')?.value || 0));
        const netBeforeOrderDisc = Math.max(0, currentGross - currentLineDiscounts);
        let ordDisc = 0;
        if (discType === 'percentage') {
            ordDisc = (netBeforeOrderDisc * Math.min(100, Math.max(0, rawDisc))) / 100;
        } else {
            ordDisc = Math.min(netBeforeOrderDisc, Math.max(0, rawDisc));
        }
        let ordTax = 0;
        if (ordTaxRate > 0) {
            ordTax = ((Math.max(0, netBeforeOrderDisc - ordDisc)) * ordTaxRate) / 100;
        }
        const currentGrandTotal = Math.max(0, currentGross - currentLineDiscounts - ordDisc + currentLineTaxes + ordTax + shipCost);

        if (paidAmount > currentGrandTotal + 0.01) {
            showValidationToast(`Advance paid amount (${paidAmount.toFixed(2)}) cannot exceed total order amount (${currentGrandTotal.toFixed(2)}).`, 'paid_amount');
            return false;
        }

        const paymentMethod = document.getElementById('payment_method')?.value;
        if (paymentMethod === 'bank_transfer' || paymentMethod === 'card') {
            const paymentBankId = document.getElementById('payment_bank_id')?.value;
            if (!paymentBankId) {
                showValidationToast('Please select a bank account for the advance payment.', 'payment_bank_id');
                return false;
            }
        }
    }

    document.querySelectorAll('input[name^="items["]').forEach(input => input.remove());

    selectedProducts.forEach((product, index) => {
        ensurePoLineProductShape(product);

        const addInput = (key, value) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `items[${index}][${key}]`;
            input.value = value != null ? value : '';
            form.appendChild(input);
        };

        addInput('product_id', product.id);
        addInput('variant_id', product.variant_id ? product.variant_id : '');
        addInput('quantity', parseFloat(product.quantity) || 1);
        addInput('unit_cost', parseFloat(product.unit_cost) || 0);
        addInput('profit_margin', product.profit_margin != null && product.profit_margin !== '' ? parseFloat(product.profit_margin) : '');
        addInput('selling_price', product.selling_price != null && product.selling_price !== '' ? parseFloat(product.selling_price) : '');
        addInput('wholesale_selling_price', product.wholesale_selling_price != null && product.wholesale_selling_price !== '' ? parseFloat(product.wholesale_selling_price) : '');
        addInput('discount_rate', parseFloat(product.discount_rate) || 0);
        addInput('tax_rate', parseFloat(product.tax_rate) || 0);
        addInput('notes', product.notes || '');
        addInput('serial_imei', product.serial_imei || '');
    });

    const submitBtn = document.getElementById('btn-submit-po');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating Order...';
    }

    return true;
}

// ---------------- INITIALIZATION ---------------- //
document.addEventListener('DOMContentLoaded', function() {
    initializeSupplierSearch();
    initializeProductSearch();

    // Render any restored lines (e.g. from old validation input or deep linked product)
    updateProductsTable();

    const form = document.getElementById('po-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateAndSubmitPo(this)) {
                e.preventDefault();
                return false;
            }
        });
    }

    const warehouseSelect = document.getElementById('warehouse_id');
    if (warehouseSelect) {
        warehouseSelect.addEventListener('change', async function() {
            if (selectedProducts.length) {
                await refreshPoLineItemsStockForWarehouse();
            }
        });
    }

    const isRecurring = document.getElementById('is_recurring');
    const nextRenewalWrap = document.getElementById('next_renewal_wrap');
    if (isRecurring && nextRenewalWrap) {
        isRecurring.addEventListener('change', function() {
            nextRenewalWrap.classList.toggle('hidden', !this.checked);
        });
    }

    ['discount_type', 'discount_amount', 'shipping_cost', 'tax_rate', 'paid_amount'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', recalculateFinancialSummary);
            el.addEventListener('change', recalculateFinancialSummary);
        }
    });

    // Advance payment section dynamic visibility
    const paidAmountInput = document.getElementById('paid_amount');
    const advancePaymentWrap = document.getElementById('advance_payment_details_wrap');
    if (paidAmountInput && advancePaymentWrap) {
        const toggleAdvancePaymentWrap = () => {
            const paidVal = parseFloat(paidAmountInput.value || 0);
            advancePaymentWrap.classList.toggle('hidden', paidVal <= 0);
        };
        paidAmountInput.addEventListener('input', toggleAdvancePaymentWrap);
        paidAmountInput.addEventListener('change', toggleAdvancePaymentWrap);
        toggleAdvancePaymentWrap();
    }

    // Bank account dropdown dynamic visibility based on payment method
    const paymentMethodSelect = document.getElementById('payment_method');
    const bankAccountWrap = document.getElementById('bank_account_wrap');
    if (paymentMethodSelect && bankAccountWrap) {
        paymentMethodSelect.addEventListener('change', function() {
            const isBank = this.value === 'bank_transfer' || this.value === 'card';
            bankAccountWrap.classList.toggle('hidden', !isBank);
        });
    }

    const discountTypeSelect = document.getElementById('discount_type');
    const discountAmountInput = document.getElementById('discount_amount');
    const discountHint = document.getElementById('discount_hint');
    if (discountTypeSelect && discountAmountInput && discountHint) {
        const updateDiscountInputUi = () => {
            if (discountTypeSelect.value === 'percentage') {
                discountAmountInput.max = "100";
                discountAmountInput.placeholder = "e.g. 10 (%)";
                discountHint.textContent = 'Enter percentage rate (0 - 100%)';
            } else {
                discountAmountInput.removeAttribute('max');
                discountAmountInput.placeholder = "0.00";
                discountHint.textContent = 'Flat amount deduction in ' + STORE_CURRENCY;
            }
        };
        discountTypeSelect.addEventListener('change', function() {
            updateDiscountInputUi();
            recalculateFinancialSummary();
        });
        updateDiscountInputUi();
    }
});
</script>
@endsection
