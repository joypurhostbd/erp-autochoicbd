@extends('layouts.app')

@section('title', 'Edit Purchase Order #' . $purchaseOrder->po_number)

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Edit Purchase Order #<span class="font-mono">{{ $purchaseOrder->po_number }}</span></h1>
            <p class="text-sm text-gray-500 mt-1">Update purchase order information</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('purchase-orders.show', $purchaseOrder->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to PO
            </a>
            <a href="{{ route('purchase-orders.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-list mr-2"></i> All Purchase Orders
            </a>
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

    <form action="{{ route('purchase-orders.update', $purchaseOrder->id) }}" method="POST" id="po-form" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Purchase Order Information -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-orange-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-file-invoice text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Purchase Order Information</h2>
                    <p class="text-sm text-gray-500">Basic details and dates</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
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
                        <div id="supplierSearchResults" class="mt-2 border border-gray-200 rounded-lg shadow-lg bg-white max-h-60 overflow-y-auto hidden absolute w-full z-50"></div>
                    </div>
                    <select name="supplier_id" id="supplier_id" class="hidden" required>
                        <option value="">Select Supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ old('supplier_id', $purchaseOrder->supplier_id) == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }} {{ $supplier->company_name ? '(' . $supplier->company_name . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div id="selectedSupplier" class="mt-2 {{ old('supplier_id', $purchaseOrder->supplier_id) ? '' : 'hidden' }}">
                        <div class="flex items-center justify-between bg-orange-50 border border-orange-200 rounded-lg p-2">
                            <div class="flex items-center">
                                <i class="fas fa-truck text-orange-600 mr-2"></i>
                                <span class="text-sm font-medium text-gray-900" id="selectedSupplierName">
                                    @if($purchaseOrder->supplier)
                                        {{ $purchaseOrder->supplier->name }} {{ $purchaseOrder->supplier->company_name ? '(' . $purchaseOrder->supplier->company_name . ')' : '' }}
                                    @endif
                                </span>
                            </div>
                            <button type="button" onclick="clearSelectedSupplier()" class="text-orange-600 hover:text-orange-800">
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

                <div>
                    <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-warehouse mr-1 text-gray-400"></i>Warehouse <span class="text-red-500">*</span>
                    </label>
                    <select name="warehouse_id" id="warehouse_id" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('warehouse_id') border-red-500 @enderror">
                        <option value="">Select Warehouse</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ old('warehouse_id', $purchaseOrder->warehouse_id) == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }} ({{ $warehouse->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('warehouse_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="order_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>Order Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="order_date" id="order_date" value="{{ old('order_date', $purchaseOrder->order_date->format('Y-m-d')) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('order_date') border-red-500 @enderror">
                    @error('order_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="expected_delivery_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-shipping-fast mr-1 text-gray-400"></i>Expected Delivery Date
                    </label>
                    <input type="date" name="expected_delivery_date" id="expected_delivery_date" value="{{ old('expected_delivery_date', $purchaseOrder->expected_delivery_date ? $purchaseOrder->expected_delivery_date->format('Y-m-d') : '') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('expected_delivery_date') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">For delivery reminders</p>
                    @error('expected_delivery_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="payment_due_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-check mr-1 text-gray-400"></i>Payment Due Date
                    </label>
                    <input type="date" name="payment_due_date" id="payment_due_date" value="{{ old('payment_due_date', $purchaseOrder->payment_due_date ? $purchaseOrder->payment_due_date->format('Y-m-d') : '') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('payment_due_date') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">For payment due reminders</p>
                    @error('payment_due_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-redo mr-1 text-gray-400"></i>Recurring Order
                    </label>
                    <label class="inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_recurring" id="is_recurring" value="1" {{ old('is_recurring', $purchaseOrder->is_recurring) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 smooth-transition">
                        <span class="ml-2 text-sm text-gray-700">Mark as recurring (for renewal reminders)</span>
                    </label>
                </div>

                <div id="next_renewal_wrap" class="{{ old('is_recurring', $purchaseOrder->is_recurring) ? '' : 'hidden' }}">
                    <label for="next_renewal_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-sync mr-1 text-gray-400"></i>Next Renewal Date
                    </label>
                    <input type="date" name="next_renewal_date" id="next_renewal_date" value="{{ old('next_renewal_date', $purchaseOrder->next_renewal_date ? $purchaseOrder->next_renewal_date->format('Y-m-d') : '') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('next_renewal_date') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">When to remind for next order</p>
                    @error('next_renewal_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-info-circle mr-1 text-gray-400"></i>Status
                    </label>
                    <select name="status" id="status"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="draft" {{ old('status', $purchaseOrder->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="pending" {{ old('status', $purchaseOrder->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Pricing & Discounts -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-green-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-dollar-sign text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Pricing & Discounts</h2>
                    <p class="text-sm text-gray-500">Discounts and shipping costs</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div>
                    <label for="discount_type" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Discount Type
                    </label>
                    <select name="discount_type" id="discount_type" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('discount_type') border-red-500 @enderror">
                        @php
                            $oldDiscountType = old('discount_type', $purchaseOrder->discount_type ?? ($purchaseOrder->discount_rate > 0 ? 'percentage' : 'flat'));
                        @endphp
                        <option value="percentage" {{ $oldDiscountType == 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                        <option value="flat" {{ $oldDiscountType == 'flat' ? 'selected' : '' }}>Flat Amount (BDT)</option>
                    </select>
                    @error('discount_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="discount_amount" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Discount Amount
                    </label>
                    @php
                        if (old('discount_amount') !== null) {
                            $oldDiscountAmount = old('discount_amount');
                        } elseif ($oldDiscountType === 'percentage') {
                            $oldDiscountAmount = (float) ($purchaseOrder->discount_rate ?? 0);
                        } else {
                            $oldDiscountAmount = (float) ($purchaseOrder->discount_amount ?? 0);
                        }
                    @endphp
                    <input type="number" step="0.01" name="discount_amount" id="discount_amount" value="{{ $oldDiscountAmount }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('discount_amount') border-red-500 @enderror"
                        placeholder="Enter discount">
                    <p class="mt-1 text-xs text-gray-500" id="discount_hint">
                        @if($oldDiscountType == 'flat')
                            Flat amount deduction in {{ $storeCurrency ?? 'BDT' }}
                        @else
                            Enter percentage rate (0 - 100%)
                        @endif
                    </p>
                    @error('discount_amount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="shipping_cost" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-shipping-fast mr-1 text-gray-400"></i>Shipping Cost (BDT)
                    </label>
                    <input type="number" step="0.01" name="shipping_cost" id="shipping_cost" value="{{ old('shipping_cost', $purchaseOrder->shipping_cost ?? 0) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('shipping_cost') border-red-500 @enderror">
                    @error('shipping_cost')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- PO Items / Search & Add Products Card -->
        <div class="bg-white rounded-2xl shadow-xl shadow-slate-200/50 border border-slate-100 p-6 md:p-8 card-hover smooth-transition relative overflow-hidden">
            <!-- Subtle decorative background accent -->
            <div class="absolute top-0 right-0 w-96 h-96 bg-gradient-to-bl from-orange-100/40 via-amber-50/20 to-transparent rounded-full pointer-events-none -mr-20 -mt-20 blur-2xl"></div>

            <!-- Card Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-5 border-b border-slate-100 relative">
                <div class="flex items-center space-x-3.5">
                    <div class="w-12 h-12 bg-gradient-to-tr from-amber-500 via-orange-500 to-orange-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-orange-500/25 ring-4 ring-orange-50">
                        <i class="fas fa-boxes-stacked text-lg"></i>
                    </div>
                    <div>
                        <div class="flex items-center space-x-2.5">
                            <h2 class="text-xl font-bold text-slate-900 tracking-tight">Search & Add Products</h2>
                            <span id="po-items-count-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200/60 transition-all">
                                <span class="w-1.5 h-1.5 rounded-full bg-orange-500 mr-1.5 animate-pulse"></span>
                                <span id="po-items-count-text">0 items</span>
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">Add items manually or use a barcode scanner. Track variants, costs, and selling prices in real-time.</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200/70 px-3 py-1.5 rounded-lg shadow-2xs">
                        <i class="fas fa-barcode mr-1.5 text-emerald-600 text-sm"></i>
                        Barcode Scanner Ready
                    </span>
                </div>
            </div>

            <!-- Modern Search & Scan Input Bar -->
            <div class="mb-6 relative">
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-orange-500 transition-colors">
                        <i class="fas fa-search text-base"></i>
                    </div>
                    <input type="text" id="productSearch" 
                        class="block w-full pl-11 pr-24 py-3.5 rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-white focus:bg-white text-slate-900 placeholder-slate-400 shadow-sm focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 sm:text-sm font-medium transition-all"
                        placeholder="Scan barcode or type product name, SKU..."
                        autocomplete="off">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center space-x-2">
                        <kbd class="hidden sm:inline-flex items-center px-2 py-0.5 text-xs font-mono text-slate-500 bg-slate-200/70 rounded border border-slate-300/60 shadow-2xs">
                            ↵ Enter
                        </kbd>
                    </div>
                </div>
                <div class="flex items-center justify-between mt-2 px-1 text-xs text-slate-500">
                    <span><i class="fas fa-info-circle text-orange-400 mr-1"></i> Press <strong class="text-slate-700">Enter</strong> to auto-add scanned product. Scanning again increases quantity.</span>
                </div>
                <!-- Autocomplete Dropdown with Modern Card Styling -->
                <div id="productSearchResults" class="mt-2 border border-slate-200/80 rounded-2xl shadow-2xl bg-white/95 backdrop-blur-md max-h-72 overflow-y-auto hidden absolute w-full z-50 divide-y divide-slate-100"></div>
            </div>

            <!-- Products Table -->
            <div class="rounded-xl border border-slate-200/80 overflow-hidden shadow-2xs bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200/80">
                        <thead class="bg-gradient-to-r from-slate-50 to-slate-100/70">
                            <tr>
                                <th class="px-5 py-3.5 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Product Info</th>
                                <th class="px-4 py-3.5 text-center text-xs font-bold text-slate-600 uppercase tracking-wider w-28">Quantity</th>
                                <th class="px-4 py-3.5 text-right text-xs font-bold text-slate-600 uppercase tracking-wider w-32">Unit Cost</th>
                                <th class="px-4 py-3.5 text-right text-xs font-bold text-slate-600 uppercase tracking-wider w-28">Profit (%)</th>
                                <th class="px-4 py-3.5 text-right text-xs font-bold text-slate-600 uppercase tracking-wider w-32">Selling Price</th>
                                @if(!empty($enableWholesalePricing))
                                <th class="px-4 py-3.5 text-right text-xs font-bold text-orange-600 uppercase tracking-wider w-32">Wholesale Price</th>
                                @endif
                                <th class="px-4 py-3.5 text-right text-xs font-bold text-slate-600 uppercase tracking-wider w-28">Discount (%)</th>
                                <th class="px-5 py-3.5 text-right text-xs font-bold text-slate-600 uppercase tracking-wider w-36">Total</th>
                                <th class="px-3 py-3.5 text-center text-xs font-bold text-slate-600 uppercase tracking-wider w-14">Action</th>
                            </tr>
                        </thead>
                        <tbody id="productsTableBody" class="bg-white divide-y divide-slate-100">
                            <tr id="noProductsRow">
                                <td colspan="{{ !empty($enableWholesalePricing) ? 9 : 8 }}" class="px-6 py-12 text-center bg-slate-50/40">
                                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-orange-100 to-amber-50 text-orange-500 flex items-center justify-center mx-auto mb-3.5 shadow-sm ring-1 ring-orange-200/50">
                                        <i class="fas fa-dolly text-2xl"></i>
                                    </div>
                                    <h4 class="text-sm font-bold text-slate-800 mb-1">No products added yet</h4>
                                    <p class="text-xs text-slate-500 max-w-sm mx-auto">Scan barcode above or search by product name/SKU to populate items into this purchase order.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Totals Summary Card -->
            <div class="mt-6 pt-6 border-t border-slate-100">
                <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="text-xs text-slate-500 flex items-center space-x-2">
                        <i class="fas fa-shield-alt text-emerald-500"></i>
                        <span>Backend financial calculations & stock validation enabled.</span>
                    </div>
                    <div class="w-full sm:w-96 bg-gradient-to-br from-slate-50 via-white to-orange-50/30 border border-slate-200/80 rounded-2xl p-5 shadow-sm space-y-2.5">
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-slate-500 font-medium">Items Subtotal:</span>
                            <span class="font-semibold text-slate-800" id="subtotal-display">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-slate-500 font-medium">Order Discount:</span>
                            <span class="font-semibold text-emerald-600" id="discount-display">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-slate-500 font-medium">Shipping & Handling:</span>
                            <span class="font-semibold text-slate-800" id="shipping-display">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-base font-bold pt-3 border-t border-slate-200/80">
                            <span class="text-slate-900">Grand Total:</span>
                            <span class="text-lg font-extrabold text-orange-600 bg-orange-50/80 px-3 py-1 rounded-xl border border-orange-200/60" id="total-display">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notes & Terms -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-sticky-note text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Notes & Terms</h2>
                    <p class="text-sm text-gray-500">Additional information and conditions</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-comment-alt mr-1 text-gray-400"></i>Notes
                    </label>
                    <textarea name="notes" id="notes" rows="4"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('notes') border-red-500 @enderror"
                        placeholder="Add any additional notes...">{{ old('notes', $purchaseOrder->notes) }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="terms" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-file-contract mr-1 text-gray-400"></i>Terms & Conditions
                    </label>
                    <textarea name="terms" id="terms" rows="4"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('terms') border-red-500 @enderror"
                        placeholder="Add terms and conditions...">{{ old('terms', $purchaseOrder->terms) }}</textarea>
                    @error('terms')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex justify-end space-x-3">
            <a href="{{ route('purchase-orders.show', $purchaseOrder->id) }}" class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-base font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
            <button type="submit" class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-base font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.02]">
                <i class="fas fa-save mr-2"></i> Update Purchase Order
            </button>
        </div>
    </form>
</div>

@include('purchase-orders.partials._pricing_margin_script')
<script>
const STORE_CURRENCY = @json($storeCurrency ?? 'BDT');
// Supplier search and management
let supplierSearchTimeout = null;

function initializeSupplierSearch() {
    const searchInput = document.getElementById('supplier_search');
    if (!searchInput) return;
    
    // Show suggestions on focus
    searchInput.addEventListener('focus', function() {
        const searchTerm = this.value.trim();
        if (searchTerm.length >= 2) {
            searchSuppliers(searchTerm);
        } else if (searchTerm.length === 0) {
            // Show initial suggestions when empty (first 10 suppliers)
            searchSuppliers('');
        }
    });
    
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.trim();
        
        if (searchTerm.length >= 2) {
            clearTimeout(supplierSearchTimeout);
            supplierSearchTimeout = setTimeout(() => {
                searchSuppliers(searchTerm);
            }, 300);
        } else if (searchTerm.length === 0) {
            document.getElementById('supplierSearchResults').classList.add('hidden');
            document.getElementById('clearSupplierSearchBtn').classList.add('hidden');
        }
    });
    
    // Close search results when clicking outside
    document.addEventListener('click', function(e) {
        const searchDiv = document.getElementById('supplierSearchResults');
        const searchInput = document.getElementById('supplier_search');
        const searchContainer = searchInput?.closest('.relative');
        
        if (searchDiv && searchInput && searchContainer && !searchContainer.contains(e.target)) {
            searchDiv.classList.add('hidden');
        }
    });
}

async function searchSuppliers(searchTerm) {
    const resultsDiv = document.getElementById('supplierSearchResults');
    const clearBtn = document.getElementById('clearSupplierSearchBtn');
    
    try {
        const url = `{{ route('purchase-orders.search-suppliers') }}?search=${encodeURIComponent(searchTerm)}&limit=10`;
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) throw new Error('Search failed');

        const result = await response.json();
        const suppliers = result.success ? result.data : [];

        if (suppliers.length === 0) {
            resultsDiv.innerHTML = '<div class="p-4 text-center text-gray-500">No suppliers found</div>';
            resultsDiv.classList.remove('hidden');
            return;
        }

        let html = '<div class="py-2">';
        suppliers.forEach(supplier => {
            html += `
                <div class="px-4 py-2 hover:bg-orange-50 cursor-pointer border-b border-gray-100 transition-colors" onclick="selectSupplier(${supplier.id}, '${(supplier.name || '').replace(/'/g, "\\'")}', '${(supplier.company_name || '').replace(/'/g, "\\'")}')">
                    <div class="font-medium text-gray-900">${supplier.name}${supplier.company_name ? ' - ' + supplier.company_name : ''}</div>
                    <div class="text-xs text-gray-500">
                        ${supplier.phone ? 'Phone: ' + supplier.phone : ''} 
                        ${supplier.email ? ' | Email: ' + supplier.email : ''}
                    </div>
                </div>
            `;
        });
        html += '</div>';
        
        resultsDiv.innerHTML = html;
        resultsDiv.classList.remove('hidden');
        if (searchTerm) clearBtn.classList.remove('hidden');
    } catch (error) {
        console.error('Error searching suppliers:', error);
        resultsDiv.innerHTML = '<div class="p-4 text-center text-red-500">Error searching suppliers</div>';
        resultsDiv.classList.remove('hidden');
    }
}

function selectSupplier(id, name, companyName) {
    const select = document.getElementById('supplier_id');
    const option = select.querySelector(`option[value="${id}"]`);
    
    if (!option) {
        const newOption = document.createElement('option');
        newOption.value = id;
        newOption.textContent = name + (companyName ? ' (' + companyName + ')' : '');
        select.appendChild(newOption);
    }
    
    select.value = id;
    document.getElementById('selectedSupplierName').textContent = name + (companyName ? ' - ' + companyName : '');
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
    // Create modal similar to customer quick create
    const modal = document.createElement('div');
    modal.id = 'quickCreateSupplierModal';
    modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4';
    modal.innerHTML = `
        <div class="relative mx-auto p-5 border w-full max-w-md shadow-lg rounded-xl bg-white">
            <div class="mt-1">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900 flex items-center">
                        <i class="fas fa-truck text-orange-600 mr-2"></i>Quick Create Supplier
                    </h3>
                    <button type="button" onclick="closeQuickCreateSupplier()" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div id="quickSupplierErrors" class="hidden mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg">
                    <div class="flex items-start">
                        <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-2 shrink-0"></i>
                        <div id="quickSupplierErrorText" class="font-medium"></div>
                    </div>
                </div>

                <form id="quickCreateSupplierForm" onsubmit="submitQuickCreateSupplier(event)">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <input type="text" name="name" placeholder="Supplier contact or business name" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
                        <input type="text" name="company_name" placeholder="Company name (optional)" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone <span class="text-red-500 font-bold">*</span></label>
                        <input type="text" name="phone" id="quickSupplierPhone" required placeholder="01XXXXXXXXX" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" placeholder="supplier@example.com" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                        <textarea name="address" rows="2" placeholder="Full address" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"></textarea>
                    </div>
                    <div class="flex justify-end space-x-3 pt-3 border-t border-gray-100">
                        <button type="button" onclick="closeQuickCreateSupplier()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                            Cancel
                        </button>
                        <button type="submit" id="submitQuickSupplierBtn" class="px-4 py-2 bg-orange-600 text-white rounded-lg text-sm font-semibold hover:bg-orange-700 shadow-sm inline-flex items-center">
                            <span>Create</span>
                        </button>
                    </div>
                </form>
            </div>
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
    const errorText = document.getElementById('quickSupplierErrorText');
    if (errorBox) {
        errorBox.classList.add('hidden');
        if (errorText) errorText.innerHTML = '';
    }

    const form = event.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    data._token = '{{ csrf_token() }}';
    
    const submitBtn = document.getElementById('submitQuickSupplierBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating...';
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
            selectSupplier(result.data.id, result.data.name, result.data.company_name);
            closeQuickCreateSupplier();
            if (typeof showNotification === 'function') {
                showNotification('success', 'Supplier created successfully!');
            }
        } else {
            let errorMsg = result.message || 'Error creating supplier.';
            if (result.errors) {
                const messages = Object.values(result.errors).flat();
                if (messages.length > 0) {
                    errorMsg = messages.join('<br>');
                }
            }
            if (errorBox && errorText) {
                errorText.innerHTML = errorMsg;
                errorBox.classList.remove('hidden');
            } else {
                alert(errorMsg.replace(/<br>/g, '\n'));
            }
        }
    } catch (error) {
        console.error('Error creating supplier:', error);
        if (errorBox && errorText) {
            errorText.innerHTML = 'An unexpected error occurred. Please try again.';
            errorBox.classList.remove('hidden');
        } else {
            alert('Error creating supplier. Please try again.');
        }
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Create</span>';
        }
    }
}

// Product search and management
let selectedProducts = [];
let productSearchTimeout = null;
const poInitialLines = @json($poInitialLines ?? []);
window.enableWholesalePricing = {{ !empty($enableWholesalePricing) ? 'true' : 'false' }};

function newPoLineId() {
    return 'poline_' + Date.now() + '_' + Math.random().toString(36).slice(2, 11);
}

function ensurePoLineProductShape(p) {
    if (!p.lineId) {
        p.lineId = newPoLineId();
    }
    if (typeof p.is_variable === 'undefined') {
        p.is_variable = !!(p.variants && p.variants.length);
    }
    if (!Array.isArray(p.variants)) {
        p.variants = [];
    }
    if (typeof p.variant_id === 'undefined' || p.variant_id === '') {
        p.variant_id = null;
    }
    if (typeof p.selling_price === 'undefined') {
        p.selling_price = null;
    }
    if (typeof p.profit_margin === 'undefined') {
        p.profit_margin = null;
    }
    if (typeof p.wholesale_selling_price === 'undefined') {
        p.wholesale_selling_price = null;
    }
    if (window.PurchasePricingEngine) {
        window.PurchasePricingEngine.hydrateLine(p);
    }
    return p;
}

window.addPoProductFromSearch = function(product) {
    if (!product || product.id == null) return;
    const searchInput = document.getElementById('productSearch');
    const resultsDiv = document.getElementById('productSearchResults');
    if (searchInput) searchInput.value = '';
    if (resultsDiv) resultsDiv.classList.add('hidden');

    const isVariable = !!product.is_variable && Array.isArray(product.variants) && product.variants.length > 0;

    if (isVariable) {
        selectedProducts.push(ensurePoLineProductShape({
            lineId: newPoLineId(),
            id: product.id,
            variant_id: null,
            is_variable: true,
            variants: product.variants,
            name: product.name,
            sku: product.sku || '',
            custom_field: product.custom_field || '',
            unit: product.unit || '',
            cost_price: parseFloat(product.cost_price) || 0,
            quantity: 1,
            unit_cost: parseFloat(product.cost_price) || 0,
            discount_rate: 0,
            current_stock: parseFloat(product.current_stock) || 0,
            profit_margin: product.profit_margin != null && product.profit_margin !== '' ? parseFloat(product.profit_margin) : null,
            selling_price: product.selling_price != null ? parseFloat(product.selling_price) : null,
            wholesale_selling_price: product.wholesale_selling_price != null ? parseFloat(product.wholesale_selling_price) : null
        }));
        updateProductsTable();
        return;
    }

    const existing = selectedProducts.find(p => p.id === product.id && !p.is_variable);
    if (existing) {
        existing.quantity = (parseFloat(existing.quantity) || 0) + 1;
        if (product.current_stock != null) {
            existing.current_stock = parseFloat(product.current_stock) || 0;
        }
        if (product.unit) existing.unit = product.unit;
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
        custom_field: product.custom_field || '',
        unit: product.unit || '',
        cost_price: parseFloat(product.cost_price) || 0,
        quantity: 1,
        unit_cost: parseFloat(product.cost_price) || 0,
        discount_rate: 0,
        current_stock: product.current_stock != null ? parseFloat(product.current_stock) : 0,
        profit_margin: product.profit_margin != null && product.profit_margin !== '' ? parseFloat(product.profit_margin) : null,
        selling_price: product.selling_price != null ? parseFloat(product.selling_price) : null,
        wholesale_selling_price: product.wholesale_selling_price != null ? parseFloat(product.wholesale_selling_price) : null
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

function initializeProductSearch() {
    const searchInput = document.getElementById('productSearch');
    if (!searchInput) return;

    searchInput.addEventListener('keydown', async function(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const term = this.value.trim();
        if (!term) return;
        const resultsDiv = document.getElementById('productSearchResults');
        try {
            const warehouseId = document.getElementById('warehouse_id')?.value;
            let url = `{{ route('purchase-orders.search-products') }}?search=${encodeURIComponent(term)}&limit=20`;
            if (warehouseId) url += `&warehouse_id=${warehouseId}`;
            const response = await fetch(url, { method: 'GET', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('Search failed');
            const result = await response.json();
            const products = result.success ? result.data : [];
            if (products.length === 1) {
                addPoProductFromSearch(products[0]);
                this.value = '';
                resultsDiv.classList.add('hidden');
            } else if (products.length > 1) {
                searchProducts(term, false);
            } else {
                resultsDiv.innerHTML = '<div class="p-4 text-center text-gray-500">No product found for "' + term.replace(/</g, '&lt;') + '"</div>';
                resultsDiv.classList.remove('hidden');
            }
        } catch (err) {
            console.error(err);
            resultsDiv.innerHTML = '<div class="p-4 text-center text-red-500">Search failed</div>';
            resultsDiv.classList.remove('hidden');
        }
    });

    searchInput.addEventListener('focus', function() {
        const searchTerm = this.value.trim();
        searchProducts(searchTerm, searchTerm.length === 0);
    });

    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.trim();
        clearTimeout(productSearchTimeout);
        if (searchTerm.length >= 1) {
            productSearchTimeout = setTimeout(() => searchProducts(searchTerm, false), 300);
        } else {
            productSearchTimeout = setTimeout(() => searchProducts('', true), 100);
        }
    });

    document.addEventListener('click', function(e) {
        const searchDiv = document.getElementById('productSearchResults');
        const inp = document.getElementById('productSearch');
        const searchContainer = inp?.closest('.relative');
        if (searchDiv && inp && searchContainer && !searchContainer.contains(e.target)) {
            searchDiv.classList.add('hidden');
        }
    });
}

async function searchProducts(searchTerm, isSuggestions) {
    const resultsDiv = document.getElementById('productSearchResults');
    const warehouseId = document.getElementById('warehouse_id')?.value;
    const limit = isSuggestions ? 15 : 10;

    try {
        let url = `{{ route('purchase-orders.search-products') }}?search=${encodeURIComponent(searchTerm)}&limit=${limit}`;
        if (warehouseId) {
            url += `&warehouse_id=${warehouseId}`;
        }

        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) throw new Error('Search failed');

        const result = await response.json();
        const products = result.success ? result.data : [];

        if (products.length === 0) {
            resultsDiv.innerHTML = '<div class="p-5 text-center text-slate-500 text-sm"><i class="fas fa-search-minus text-slate-400 text-lg mb-1 block"></i>' + (isSuggestions ? 'No products available to suggest' : 'No products found matching "' + escapeHtmlLineItem(searchTerm) + '"') + '</div>';
            resultsDiv.classList.remove('hidden');
            return;
        }

        let html = '<div class="py-1">';
        if (isSuggestions) {
            html += '<div class="px-4 py-2 bg-slate-50/90 border-b border-slate-100 text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center justify-between"><span><i class="fas fa-bolt text-amber-500 mr-1.5"></i>Quick Suggestions</span><span class="text-2xs font-normal text-slate-400">Click to add</span></div>';
        }
        products.forEach((product, idx) => {
            const costPrice = parseFloat(product.cost_price) || 0;
            const currentStock = product.current_stock != null ? parseFloat(product.current_stock) : null;
            const stockVal = isNaN(currentStock) ? 0 : currentStock;
            const stockText = currentStock != null ? Number(currentStock).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) : '0';
            const stockBadgeClass = stockVal > 10 ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : (stockVal > 0 ? 'bg-amber-50 text-amber-700 border-amber-200/70' : 'bg-rose-50 text-rose-700 border-rose-200/70');
            const lines = selectedProducts.filter(p => p.id === product.id).length;
            const qtyHint = lines > 0 ? `<span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-orange-100 text-orange-800 border border-orange-200/60">${lines} in list</span>` : '';
            const varHint = product.is_variable && product.variants && product.variants.length ? `<span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-purple-100 text-purple-800 border border-purple-200/60"><i class="fas fa-layer-group mr-1"></i>${product.variants.length} variants</span>` : '';

            html += `
                <div class="po-product-search-row px-4 py-3 hover:bg-orange-50/60 cursor-pointer border-b border-slate-100 transition-all flex items-center justify-between gap-3 group" data-idx="${idx}">
                    <div class="flex items-center space-x-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-500 group-hover:bg-gradient-to-tr group-hover:from-orange-500 group-hover:to-amber-500 group-hover:text-white flex items-center justify-center transition-all flex-shrink-0 shadow-2xs">
                            <i class="fas fa-cube text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 text-sm group-hover:text-orange-700 transition-colors flex items-center flex-wrap gap-1.5">
                                <span class="truncate">${escapeHtmlLineItem(product.name)}</span>
                                ${qtyHint}
                                ${varHint}
                            </div>
                            <div class="text-xs text-slate-500 flex items-center space-x-2 mt-0.5">
                                ${product.sku ? '<span class="font-mono text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded text-2xs">SKU: ' + escapeHtmlLineItem(product.sku) + '</span>' : ''}
                                ${product.barcode ? '<span class="font-mono text-slate-600 text-2xs"><i class="fas fa-barcode mr-1 text-slate-400"></i>' + escapeHtmlLineItem(product.barcode) + '</span>' : ''}
                                ${product.custom_field ? '<span class="text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded text-2xs font-medium">' + escapeHtmlLineItem(product.custom_field) + '</span>' : ''}
                            </div>
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0 flex items-center space-x-3">
                        ${costPrice > 0 ? '<div class="text-xs font-bold text-slate-800">' + costPrice.toFixed(2) + ' <span class="text-2xs font-normal text-slate-500">' + STORE_CURRENCY + '</span></div>' : ''}
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border ${stockBadgeClass}">
                            Stock: ${stockText}
                        </span>
                        <div class="w-7 h-7 rounded-lg bg-slate-100 group-hover:bg-orange-100 text-slate-400 group-hover:text-orange-600 flex items-center justify-center transition-colors">
                            <i class="fas fa-plus text-xs"></i>
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        resultsDiv.innerHTML = html;
        resultsDiv.querySelectorAll('.po-product-search-row').forEach((el) => {
            const idx = parseInt(el.getAttribute('data-idx'), 10);
            el.addEventListener('click', function() {
                if (!isNaN(idx) && products[idx]) {
                    addPoProductFromSearch(products[idx]);
                }
            });
        });
        resultsDiv.classList.remove('hidden');
    } catch (error) {
        console.error('Error searching products:', error);
        resultsDiv.innerHTML = '<div class="p-4 text-center text-rose-500 text-sm font-medium">Error searching products. Please try again.</div>';
        resultsDiv.classList.remove('hidden');
    }
}

function escapeHtmlLineItem(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

async function refreshPoLineItemsStockForWarehouse() {
    const warehouseId = document.getElementById('warehouse_id')?.value;
    if (!warehouseId || !selectedProducts.length) return;
    const productIds = selectedProducts.map(function(p) { return p.id; });
    try {
        const res = await fetch(@json(route('purchase-orders.line-items-stock')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            credentials: 'same-origin',
            body: JSON.stringify({ warehouse_id: parseInt(warehouseId, 10), product_ids: productIds }),
        });
        const json = await res.json();
        if (!json.success || !json.data) return;
        selectedProducts.forEach(function(p) {
            if (p.is_variable) {
                return;
            }
            var v = json.data[p.id];
            if (v !== undefined && v !== null) {
                p.current_stock = parseFloat(v) || 0;
            }
        });
    } catch (e) { /* ignore */ }
}

function removeProduct(lineId) {
    selectedProducts = selectedProducts.filter(p => p.lineId !== lineId);
    updateProductsTable();
}

function calculateEditPoLineTotal(product) {
    const quantity = Math.max(1, Math.round(parseFloat(product.quantity) || 1));
    const unitCost = parseFloat(product.unit_cost) || 0;
    const discountRate = parseFloat(product.discount_rate) || 0;
    const subtotal = quantity * unitCost;
    return subtotal - ((subtotal * discountRate) / 100);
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
        lineTotalFormatted: calculateEditPoLineTotal(product).toFixed(2),
    });
    updateSummary();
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
        product[field] = Math.max(1, Math.round(parseFloat(value) || 0));
    } else if (field === 'unit_cost' && window.PurchasePricingEngine) {
        window.PurchasePricingEngine.applyUnitCostChange(product, value);
    } else if (field === 'profit_margin' && window.PurchasePricingEngine) {
        window.PurchasePricingEngine.applyProfitMarginChange(product, value);
    } else if (field === 'selling_price' && window.PurchasePricingEngine) {
        window.PurchasePricingEngine.applySellingPriceChange(product, value);
    } else if (field === 'wholesale_selling_price') {
        product[field] = (value === '' || value === null) ? null : (parseFloat(value) || 0);
    } else {
        product[field] = parseFloat(value) || 0;
    }
    updateProductsTable();
}

function updateProductsTable() {
    const tbody = document.getElementById('productsTableBody');
    const noProductsRow = document.getElementById('noProductsRow');
    const countText = document.getElementById('po-items-count-text');

    if (countText) {
        countText.textContent = selectedProducts.length + (selectedProducts.length === 1 ? ' item' : ' items');
    }

    const tableColspan = window.enableWholesalePricing ? 9 : 8;

    if (selectedProducts.length === 0) {
        tbody.innerHTML = `
            <tr id="noProductsRow">
                <td colspan="${tableColspan}" class="px-6 py-12 text-center bg-slate-50/40">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-orange-100 to-amber-50 text-orange-500 flex items-center justify-center mx-auto mb-3.5 shadow-sm ring-1 ring-orange-200/50">
                        <i class="fas fa-dolly text-2xl"></i>
                    </div>
                    <h4 class="text-sm font-bold text-slate-800 mb-1">No products added yet</h4>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto">Scan barcode above or search by product name/SKU to populate items into this purchase order.</p>
                </td>
            </tr>
        `;
        updateSummary();
        return;
    }

    if (noProductsRow) noProductsRow.remove();

    let html = '';
    selectedProducts.forEach((product) => {
        ensurePoLineProductShape(product);
        const lineIdJs = String(product.lineId).replace(/'/g, "\\'");
        const quantity = Math.max(1, Math.round(parseFloat(product.quantity) || 1));
        const unitCost = parseFloat(product.unit_cost) || 0;
        const pricingEngine = window.PurchasePricingEngine;
        const profitMarginInput = pricingEngine ? pricingEngine.formatInputValue(product.profit_margin, pricingEngine.CONFIG.marginDecimals) : (product.profit_margin != null ? product.profit_margin : '');
        const sellingPrice = pricingEngine ? pricingEngine.formatInputValue(product.selling_price, pricingEngine.CONFIG.priceDecimals) : (product.selling_price != null ? parseFloat(product.selling_price) : '');
        const wholesaleSellingPrice = product.wholesale_selling_price != null ? parseFloat(product.wholesale_selling_price) : '';
        const discountRate = parseFloat(product.discount_rate) || 0;
        const total = calculateEditPoLineTotal(product);
        const marginBadge = pricingEngine ? pricingEngine.renderMarginBadgeHtml(unitCost, product.selling_price, product.profit_margin) : '';
        const marginToneClass = pricingEngine ? pricingEngine.getMarginInputToneClass(product.profit_margin) : '';
        const minMarginAttr = pricingEngine ? pricingEngine.CONFIG.minProfitMargin : '';
        const maxMarginAttr = pricingEngine ? pricingEngine.CONFIG.maxProfitMargin : '';
        let stockText;
        let stockColorClass;
        if (product.is_variable) {
            if (product.variant_id) {
                const v = (product.variants || []).find(x => parseInt(x.id, 10) === parseInt(product.variant_id, 10));
                const sq = v ? parseFloat(v.stock_quantity) : NaN;
                stockText = (isNaN(sq) ? 0 : sq).toFixed(0);
            } else {
                stockText = '—';
            }
            stockColorClass = (parseFloat(stockText) || 0) <= 0 ? 'text-rose-600 bg-rose-50 border-rose-200' : 'text-slate-600 bg-slate-100 border-slate-200';
        } else {
            const stockNum = parseFloat(product.current_stock);
            const stockVal = isNaN(stockNum) ? 0 : stockNum;
            stockText = stockVal.toFixed(2);
            stockColorClass = stockVal <= 0 ? 'text-rose-600 bg-rose-50 border-rose-200' : 'text-slate-600 bg-slate-100 border-slate-200';
        }
        const unitLabel = (product.unit && String(product.unit).trim()) ? ' ' + escapeHtmlLineItem(String(product.unit).trim()) : '';

        let variantHtml = '';
        if (product.is_variable && (product.variants || []).length > 0) {
            const opts = '<option value="">Select variant…</option>' + (product.variants || []).map(v => {
                const sel = parseInt(product.variant_id, 10) === parseInt(v.id, 10) ? ' selected' : '';
                const sq = parseFloat(v.stock_quantity) || 0;
                return '<option value="' + v.id + '"' + sel + '>' + escapeHtmlLineItem(v.label) + ' (stock ' + sq + ')</option>';
            }).join('');
            const warn = !product.variant_id ? '<span class="text-amber-600 text-2xs font-semibold block mt-1"><i class="fas fa-exclamation-triangle mr-1"></i>Required before saving.</span>' : '';
            variantHtml = '<div class="mt-2"><label class="text-2xs font-bold uppercase tracking-wider text-slate-500">Variant / Size</label><select class="mt-0.5 block w-full max-w-xs text-xs font-medium rounded-lg border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500" onchange="onPoLineVariantChange(\'' + lineIdJs + '\', this.value)">' + opts + '</select>' + warn + '</div>';
        }

        let wholesalePriceCell = '';
        if (window.enableWholesalePricing) {
            wholesalePriceCell = `
                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                    <div class="relative inline-block w-28">
                        <input type="number" step="0.01" min="0" value="${wholesaleSellingPrice}" 
                            onchange="updateProductField('${lineIdJs}', 'wholesale_selling_price', this.value)"
                            placeholder="—" class="w-full text-right rounded-lg border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm text-slate-800 py-1.5 pr-2">
                    </div>
                </td>
            `;
        }

        html += `
            <tr class="product-row hover:bg-slate-50/70 transition-colors" data-line-id="${escapeHtmlLineItem(product.lineId)}" data-product-id="${product.id}">
                <td class="px-5 py-3.5">
                    <div class="flex items-start space-x-3">
                        <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center flex-shrink-0 mt-0.5 border border-orange-100">
                            <i class="fas fa-box text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 leading-tight">${escapeHtmlLineItem(product.name)}</div>
                            <div class="flex items-center flex-wrap gap-1.5 mt-1">
                                ${product.sku ? '<span class="text-2xs font-mono text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200/60">SKU: ' + escapeHtmlLineItem(product.sku) + '</span>' : ''}
                                ${product.custom_field ? '<span class="text-2xs font-medium text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200/60">' + escapeHtmlLineItem(product.custom_field) + '</span>' : ''}
                                <span class="text-2xs font-medium px-2 py-0.5 rounded border ${stockColorClass}">
                                    <i class="fas fa-warehouse text-2xs mr-1 opacity-70"></i>Stock: ${stockText}${unitLabel}
                                </span>
                            </div>
                            ${variantHtml}
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3.5 whitespace-nowrap text-center">
                    <input type="number" step="1" min="1" value="${quantity}" 
                        onchange="updateProductField('${lineIdJs}', 'quantity', this.value)"
                        class="w-20 text-center rounded-lg border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm font-bold text-slate-800 py-1.5">
                </td>
                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                    <div class="relative inline-block w-28">
                        <input type="number" step="0.01" min="0" value="${unitCost}"
                            data-field="unit_cost"
                            oninput="handlePoPricingInput('${lineIdJs}', 'unit_cost', this)"
                            onchange="handlePoPricingCommit('${lineIdJs}', 'unit_cost', this)"
                            class="w-full text-right rounded-lg border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm font-medium text-slate-800 py-1.5 pr-2">
                    </div>
                </td>
                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                    <div class="relative inline-flex items-center w-24">
                        <input type="number" step="0.01" min="${minMarginAttr}" max="${maxMarginAttr}" value="${profitMarginInput}"
                            data-field="profit_margin"
                            oninput="handlePoPricingInput('${lineIdJs}', 'profit_margin', this)"
                            onchange="handlePoPricingCommit('${lineIdJs}', 'profit_margin', this)"
                            placeholder="0"
                            class="w-full text-right rounded-lg border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm font-semibold py-1.5 pl-2 pr-6 ${marginToneClass}">
                        <span class="pointer-events-none absolute right-2 text-xs font-bold text-slate-400">%</span>
                    </div>
                </td>
                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                    <div class="relative inline-block w-28">
                        <input type="number" step="0.01" min="0" value="${sellingPrice}"
                            data-field="selling_price"
                            oninput="handlePoPricingInput('${lineIdJs}', 'selling_price', this)"
                            onchange="handlePoPricingCommit('${lineIdJs}', 'selling_price', this)"
                            placeholder="—" class="w-full text-right rounded-lg border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm text-slate-800 py-1.5 pr-2">
                    </div>
                    <span data-role="margin-badge">${marginBadge}</span>
                </td>
                ${wholesalePriceCell}
                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                    <div class="relative inline-block w-20">
                        <input type="number" step="0.01" min="0" max="100" value="${discountRate}" 
                            onchange="updateProductField('${lineIdJs}', 'discount_rate', this.value)"
                            class="w-full text-right rounded-lg border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 sm:text-sm text-slate-800 py-1.5">
                    </div>
                </td>
                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                    <span class="text-sm font-bold text-slate-900 bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200/70 font-mono inline-block">
                        <span data-role="line-total">${total.toFixed(2)}</span> <span class="text-2xs font-normal text-slate-500">${STORE_CURRENCY}</span>
                    </span>
                </td>
                <td class="px-3 py-3.5 whitespace-nowrap text-center">
                    <button type="button" onclick="removeProduct('${lineIdJs}')" class="w-8 h-8 rounded-lg flex items-center justify-center text-rose-500 bg-rose-50 hover:bg-rose-100 hover:text-rose-700 transition-all mx-auto shadow-2xs" title="Remove Item">
                        <i class="fas fa-trash-alt text-xs"></i>
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
    updateSummary();
}

function updateSummary() {
    let subtotal = 0;
    selectedProducts.forEach(product => {
        const quantity = Math.max(1, Math.round(parseFloat(product.quantity) || 1));
        const unitCost = parseFloat(product.unit_cost) || 0;
        const discountRate = parseFloat(product.discount_rate) || 0;

        const itemSubtotal = quantity * unitCost;
        const itemDiscount = (itemSubtotal * discountRate) / 100;
        subtotal += itemSubtotal - itemDiscount;
    });

    const discountType = document.getElementById('discount_type')?.value || 'percentage';
    const discountAmount = parseFloat(document.getElementById('discount_amount')?.value || 0);
    const shippingCost = parseFloat(document.getElementById('shipping_cost')?.value || 0);

    let orderDiscount = 0;
    if (discountType === 'percentage') {
        orderDiscount = (subtotal * discountAmount) / 100;
    } else {
        orderDiscount = discountAmount;
    }

    const total = subtotal - orderDiscount + shippingCost;

    document.getElementById('subtotal-display').textContent = subtotal.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('discount-display').textContent = orderDiscount.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('shipping-display').textContent = shippingCost.toFixed(2) + ' ' + STORE_CURRENCY;
    document.getElementById('total-display').textContent = total.toFixed(2) + ' ' + STORE_CURRENCY;
}

document.getElementById('po-form').addEventListener('submit', function(e) {
    for (let i = 0; i < selectedProducts.length; i++) {
        const p = selectedProducts[i];
        if (p.is_variable && !p.variant_id) {
            e.preventDefault();
            alert('Select a variant (e.g. size) for "' + p.name + '" before saving.');
            return false;
        }
    }
    const form = this;
    document.querySelectorAll('input[name^="items["]').forEach(input => input.remove());

    selectedProducts.forEach((product, index) => {
        ensurePoLineProductShape(product);
        const productIdInput = document.createElement('input');
        productIdInput.type = 'hidden';
        productIdInput.name = `items[${index}][product_id]`;
        productIdInput.value = product.id;
        form.appendChild(productIdInput);

        const variantInput = document.createElement('input');
        variantInput.type = 'hidden';
        variantInput.name = `items[${index}][variant_id]`;
        variantInput.value = product.variant_id ? String(product.variant_id) : '';
        form.appendChild(variantInput);

        const quantityInput = document.createElement('input');
        quantityInput.type = 'hidden';
        quantityInput.name = `items[${index}][quantity]`;
        quantityInput.value = Math.max(1, Math.round(parseFloat(product.quantity) || 1));
        form.appendChild(quantityInput);

        const unitCostInput = document.createElement('input');
        unitCostInput.type = 'hidden';
        unitCostInput.name = `items[${index}][unit_cost]`;
        unitCostInput.value = product.unit_cost;
        form.appendChild(unitCostInput);

        const discountInput = document.createElement('input');
        discountInput.type = 'hidden';
        discountInput.name = `items[${index}][discount_rate]`;
        discountInput.value = product.discount_rate;
        form.appendChild(discountInput);

        if (product.profit_margin != null && product.profit_margin !== '') {
            const profitMarginInput = document.createElement('input');
            profitMarginInput.type = 'hidden';
            profitMarginInput.name = `items[${index}][profit_margin]`;
            profitMarginInput.value = product.profit_margin;
            form.appendChild(profitMarginInput);
        }

        if (product.selling_price != null && product.selling_price !== '') {
            const sellingPriceInput = document.createElement('input');
            sellingPriceInput.type = 'hidden';
            sellingPriceInput.name = `items[${index}][selling_price]`;
            sellingPriceInput.value = product.selling_price;
            form.appendChild(sellingPriceInput);
        }

        if (product.wholesale_selling_price != null && product.wholesale_selling_price !== '') {
            const wholesaleSellingPriceInput = document.createElement('input');
            wholesaleSellingPriceInput.type = 'hidden';
            wholesaleSellingPriceInput.name = `items[${index}][wholesale_selling_price]`;
            wholesaleSellingPriceInput.value = product.wholesale_selling_price;
            form.appendChild(wholesaleSellingPriceInput);
        }
    });
});

document.addEventListener('DOMContentLoaded', function() {
    initializeSupplierSearch();
    initializeProductSearch();
    const warehouseSelect = document.getElementById('warehouse_id');
    if (warehouseSelect) {
        warehouseSelect.addEventListener('change', async function() {
            if (selectedProducts.length) {
                await refreshPoLineItemsStockForWarehouse();
                updateProductsTable();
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
    const supplierSelect = document.getElementById('supplier_id');
    if (supplierSelect && supplierSelect.value) {
        const selectedOption = supplierSelect.options[supplierSelect.selectedIndex];
        if (selectedOption && selectedOption.textContent) {
            document.getElementById('selectedSupplierName').textContent = selectedOption.textContent;
            document.getElementById('selectedSupplier').classList.remove('hidden');
        }
    }

    poInitialLines.forEach(function(line) {
        selectedProducts.push(ensurePoLineProductShape(Object.assign({}, line)));
    });
    updateProductsTable();
    refreshPoLineItemsStockForWarehouse().then(function() { updateProductsTable(); });

    ['discount_type', 'discount_amount', 'shipping_cost'].forEach(id => {
        const element = document.getElementById(id);
        if (element) {
            element.addEventListener('input', updateSummary);
            element.addEventListener('change', updateSummary);
        }
    });

    const discountTypeSelect = document.getElementById('discount_type');
    const discountAmountInput = document.getElementById('discount_amount');
    const discountHint = document.getElementById('discount_hint');
    if (discountTypeSelect && discountAmountInput && discountHint) {
        const updateEditDiscountUi = () => {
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
            updateEditDiscountUi();
            updateSummary();
        });
        updateEditDiscountUi();
    }

    const successAlert = document.getElementById('alert-success');
    if (successAlert) {
        setTimeout(() => {
            successAlert.classList.add('hidden');
        }, 5000);
    }
    const errorAlert = document.getElementById('alert-error');
    if (errorAlert) {
        setTimeout(() => {
            errorAlert.classList.add('hidden');
        }, 5000);
    }
});
</script>
@endsection

