@extends('layouts.app')

@php
    $isEdit = isset($salesOrder) && $salesOrder;
@endphp

@section('title', $isEdit ? ('Edit Sales Order #' . $salesOrder->order_number) : 'Create Sales Order — POS & Order Management')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    {{-- Header & Breadcrumbs --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 text-left">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-3xs font-extrabold uppercase tracking-wider bg-orange-50 text-orange-700 border border-orange-200/80 shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500 animate-pulse"></span>
                    Sales &amp; Fulfillment ERP
                </span>
                <nav class="flex items-center space-x-1.5 text-xs text-slate-500">
                    <a href="{{ route('sales-orders.index') }}" class="hover:text-orange-600 transition-colors font-medium">Sales Orders</a>
                    <i class="fas fa-chevron-right text-3xs text-slate-400"></i>
                    <span class="text-slate-800 font-semibold">{{ $isEdit ? ('Edit #' . $salesOrder->order_number) : 'New Sales Order' }}</span>
                </nav>
            </div>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-orange-600 text-white flex items-center justify-center shadow-xs shrink-0">
                    <i class="fas fa-cart-plus text-lg"></i>
                </div>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        {{ $isEdit ? ('Edit Sales Order #' . $salesOrder->order_number) : 'Create Sales Order' }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $isEdit ? 'Update details, line items, and payment configuration for this order.' : 'Generate order, allocate physical serial lots, and configure billing & settlement.' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2.5 self-start md:self-center">
            <button type="button" onclick="if(typeof toggleSidebarMinimized === 'function') toggleSidebarMinimized();" class="inline-flex items-center justify-center rounded-xl border border-slate-200/90 bg-white px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:border-slate-300 hover:text-orange-600 transition-all cursor-pointer" title="Toggle Full Canvas / Sidebar">
                <i class="fas fa-arrows-left-right-to-line mr-2 text-xs text-orange-600"></i>
                <span>Focus Mode</span>
            </button>
            <a href="{{ route('sales-orders.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200/90 bg-white px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:border-slate-300 hover:text-orange-600 transition-all">
                <i class="fas fa-arrow-left mr-2 text-xs"></i>
                Back to Orders
            </a>
        </div>
    </div>

    <script>
        window.__INITIAL_PRODUCTS__ = @json($initialProducts ?? []);
    </script>

    @if(isset($exchangeReturn) && $exchangeReturn)
    <div class="mb-6 rounded-2xl bg-slate-900 text-white p-4 sm:p-5 shadow-sm border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fade-in">
        <div class="flex items-start sm:items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-blue-600 text-white flex items-center justify-center text-xl shrink-0 shadow-xs">
                <i class="fas fa-arrows-rotate"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-3xs font-extrabold uppercase tracking-wider bg-blue-600 text-white">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-200 animate-ping"></span>
                        Exchange In Sale Mode
                    </span>
                    <span class="font-mono text-xs text-slate-200 font-bold">Voucher #{{ $exchangeReturn->return_number }}</span>
                    <span class="text-3xs text-slate-300 font-semibold uppercase px-2 py-0.5 rounded-md bg-slate-800 border border-slate-700">
                        Status: {{ ucfirst($exchangeReturn->status) }}
                    </span>
                </div>
                <div class="text-sm sm:text-base font-bold text-white mt-1.5 flex flex-wrap items-center gap-2">
                    <span>Exchanging for:</span>
                    <span class="text-amber-400 font-extrabold">{{ $exchangeReturn->customer?->name ?? 'Walk-in Customer' }}</span>
                    @if($exchangeReturn->customer?->phone)
                        <span class="text-xs text-slate-400 font-normal font-mono">({{ $exchangeReturn->customer->phone }})</span>
                    @endif
                </div>
                <div class="text-2xs text-slate-400 mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span>Original Order: <strong class="text-slate-200 font-mono">{{ $exchangeReturn->salesOrder?->order_number ?? 'N/A' }}</strong></span>
                    <span>Return Date: <strong class="text-slate-200">{{ $exchangeReturn->created_at->format('d M Y') }}</strong></span>
                    <span>Warehouse: <strong class="text-slate-200">{{ $exchangeReturn->warehouse?->name ?? 'Default' }}</strong></span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-3 shrink-0 self-end md:self-center">
            <div class="text-right bg-slate-800 px-4 py-2.5 rounded-xl border border-slate-700">
                <div class="text-3xs text-slate-400 font-extrabold uppercase tracking-wider">Approved Return Credit</div>
                <div class="text-lg sm:text-xl font-black text-emerald-400 font-mono tracking-tight" id="bannerReturnCreditText">
                    {{ number_format((float)$exchangeReturn->net_return_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                </div>
            </div>
            <a href="{{ route('sales-orders.create') }}" class="px-3 py-2 text-xs font-semibold text-rose-300 hover:text-white hover:bg-rose-600 rounded-xl transition-colors border border-rose-500/30 inline-flex items-center gap-1.5" title="Exit Exchange Mode and create normal sales order">
                <i class="fas fa-times"></i>
                <span>Exit Exchange</span>
            </a>
        </div>
    </div>
    @endif

    <form action="{{ $isEdit ? route('sales-orders.update', $salesOrder->id) : route('sales-orders.store') }}" method="POST" id="salesOrderForm">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        @if(isset($exchangeReturn) && $exchangeReturn)
            <input type="hidden" name="exchange_return_id" id="exchange_return_id" value="{{ $exchangeReturn->id }}">
            <input type="hidden" id="exchange_return_credit" value="{{ (float)$exchangeReturn->net_return_amount }}">
        @endif

        <div class="so-responsive-layout">

            {{-- LEFT COLUMN GROUP: Order Information, Line Items, Notes --}}
            <div class="so-col-left space-y-6">

                {{-- Basic Information Card --}}
                <div class="so-card-order-info bg-white shadow-xs border border-slate-200/90 rounded-2xl p-4 sm:p-5 transition-all hover:border-slate-300/80">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 bg-orange-50 text-orange-600 rounded-lg flex items-center justify-center border border-orange-100 shadow-2xs">
                                <i class="fas fa-file-invoice text-xs"></i>
                            </div>
                            <div>
                                <h2 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight">Order Information</h2>
                                <p class="text-3xs sm:text-2xs text-slate-500">Customer account, fulfillment warehouse, and order channel</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        {{-- Customer Field --}}
                        <div class="lg:col-span-1">
                            <div class="flex items-center justify-between mb-1">
                                <label for="customer_search" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider">
                                    Customer <span class="text-3xs font-semibold text-orange-600 normal-case">(Walk-in by default)</span>
                                </label>
                                <button type="button" onclick="showQuickCreateCustomer()" class="inline-flex items-center gap-1 text-3xs text-orange-600 hover:text-orange-700 font-bold px-1.5 py-0.5 rounded-md hover:bg-orange-50 transition-colors">
                                    <i class="fas fa-plus-circle text-3xs"></i> Quick Create
                                </button>
                            </div>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                    <i class="fas fa-user text-xs"></i>
                                </div>
                                <input type="text"
                                    id="customer_search"
                                    placeholder="Search customer..."
                                    autocomplete="off"
                                    class="block w-full rounded-xl border-slate-300 has-icon-left has-icon-right py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white placeholder:text-slate-400 font-medium">
                                <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center">
                                    <button type="button" onclick="clearCustomerSearch()" class="text-slate-400 hover:text-slate-600 p-1 rounded-md transition-colors hidden" id="clearCustomerSearchBtn">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                </div>
                                <div id="customerSearchResults" class="mt-1 border border-slate-200 rounded-xl shadow-xl bg-white max-h-60 overflow-y-auto hidden absolute top-full left-0 w-full z-50 divide-y divide-slate-100 text-xs"></div>
                            </div>
                            <select name="customer_id" id="customer_id" class="hidden">
                                <option value="">Walk-in Customer</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}"
                                        data-name="{{ $customer->name }}"
                                        data-phone="{{ $customer->phone ?? '' }}"
                                        data-email="{{ $customer->email ?? '' }}"
                                        data-due="{{ (float)($customer->due_balance ?? 0) }}"
                                        data-limit="{{ (float)($customer->credit_limit ?? 0) }}"
                                        data-points="{{ (float)($customer->loyalty_points ?? 0) }}"
                                        data-credit="{{ (float)($customer->store_credit_balance ?? 0) }}"
                                        {{ (string)(old('customer_id', $defaultCustomerId ?? '') ?? '') === (string)$customer->id ? 'selected' : '' }}>
                                        {{ $customer->name }}{{ $customer->phone ? ' (' . $customer->phone . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="selectedCustomer" class="mt-2 hidden">
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 shadow-2xs">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="space-y-1 flex-1 min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-6 h-6 rounded-md bg-orange-600 text-white flex items-center justify-center text-3xs font-bold shadow-2xs">
                                                    <i class="fas fa-user"></i>
                                                </span>
                                                <span class="text-xs font-bold text-slate-900 truncate" id="selectedCustomerName"></span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-3xs text-slate-500">
                                                <span id="selectedCustomerPhoneWrap" class="inline-flex items-center gap-1 font-mono">
                                                    <i class="fas fa-phone text-3xs text-slate-400"></i>
                                                    <span id="selectedCustomerPhone"></span>
                                                </span>
                                                <span id="selectedCustomerEmailWrap" class="inline-flex items-center gap-1 hidden">
                                                    <i class="fas fa-envelope text-3xs text-slate-400"></i>
                                                    <span id="selectedCustomerEmail"></span>
                                                </span>
                                            </div>
                                            {{-- Badges --}}
                                            <div class="flex flex-wrap items-center gap-1 pt-0.5 font-mono">
                                                <span id="customerDueBadge" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-3xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                    <i class="fas fa-receipt text-3xs"></i>
                                                    <span id="customerDueText">Due: ৳0.00</span>
                                                </span>
                                                <span id="customerWalletBadge" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-3xs font-bold bg-purple-50 text-purple-700 border border-purple-200 hidden">
                                                    <i class="fas fa-wallet text-3xs text-purple-500"></i>
                                                    <span id="customerWalletText">Wallet: ৳0.00</span>
                                                </span>
                                                @if(isset($exchangeReturn) && $exchangeReturn)
                                                <span id="customerExchangeBadge" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-3xs font-bold bg-blue-50 text-blue-700 border border-blue-200 shadow-2xs">
                                                    <i class="fas fa-arrows-rotate text-3xs text-blue-500"></i>
                                                    <span>Return Credit: {{ number_format((float)$exchangeReturn->net_return_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                                                </span>
                                                @endif
                                                <span id="customerLimitBadge" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-3xs font-bold bg-blue-50 text-blue-700 border border-blue-200 hidden">
                                                    <i class="fas fa-credit-card text-3xs"></i>
                                                    <span id="customerLimitText">Limit: ৳0.00</span>
                                                </span>
                                                <span id="customerPointsBadge" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-3xs font-bold bg-amber-50 text-amber-700 border border-amber-200 hidden">
                                                    <i class="fas fa-star text-3xs text-amber-500"></i>
                                                    <span id="customerPointsText">0 pts</span>
                                                </span>
                                            </div>
                                        </div>
                                        <button type="button" onclick="clearSelectedCustomer()" class="text-slate-400 hover:text-rose-600 p-1 rounded-md hover:bg-white transition-colors" title="Change Customer">
                                            <i class="fas fa-times text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @error('customer_id')
                                <p class="mt-1 text-2xs text-rose-600 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Warehouse Field --}}
                        <div>
                            <label for="warehouse_id" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-warehouse text-slate-400"></i>
                                <span>Warehouse</span> <span class="text-rose-500">*</span>
                            </label>
                            <select name="warehouse_id" id="warehouse_id" required class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white font-medium text-slate-800">
                                <option value="">Select Warehouse</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ (string) (old('warehouse_id', $defaultWarehouseId ?? ($salesOrder->warehouse_id ?? '')) ?? '') === (string) $warehouse->id ? 'selected' : '' }}>
                                        {{ $warehouse->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('warehouse_id')
                                <p class="mt-1 text-2xs text-rose-600 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Order Type --}}
                        <div id="orderTypeField">
                            <label for="order_type" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-shop text-slate-400"></i>
                                <span>Order Channel / Type</span> <span class="text-rose-500">*</span>
                            </label>
                            @php
                                $selectedOrderType = old('order_type', $salesOrder->order_type ?? ($defaultOrderType ?? 'retail'));
                            @endphp
                            <select name="order_type" id="order_type" required class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white font-medium text-slate-800">
                                <option value="retail" {{ $selectedOrderType === 'retail' ? 'selected' : '' }}>Retail</option>
                                <option value="pos" {{ $selectedOrderType === 'pos' ? 'selected' : '' }}>POS (Point of Sale)</option>
                                <option value="online" {{ $selectedOrderType === 'online' ? 'selected' : '' }}>Online Order</option>
                                <option value="wholesale" {{ $selectedOrderType === 'wholesale' ? 'selected' : '' }}>Wholesale</option>
                            </select>
                            @error('order_type')
                                <p class="mt-1 text-2xs text-rose-600 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Order Date --}}
                        <div>
                            <label for="order_date" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-calendar-day text-slate-400"></i>
                                <span>Order Date</span> <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="order_date" id="order_date" value="{{ old('order_date', (isset($salesOrder) && $salesOrder && $salesOrder->order_date) ? $salesOrder->order_date->format('Y-m-d') : date('Y-m-d')) }}" required
                                class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white font-medium text-slate-800">
                            @error('order_date')
                                <p class="mt-1 text-2xs text-rose-600 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Order Status --}}
                        <div>
                            <label for="status" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-flag text-slate-400"></i>
                                <span>Order Status</span> <span class="text-rose-500">*</span>
                            </label>
                            @php
                                $selectedStatus = old('status', $salesOrder->status ?? ($defaultOrderStatus ?? 'pending'));
                            @endphp
                            <select name="status" id="status" class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white font-medium text-slate-800">
                                <option value="pending" {{ $selectedStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="completed" {{ $selectedStatus === 'completed' ? 'selected' : '' }}>Completed (Immediate Sale)</option>
                                <option value="draft" {{ $selectedStatus === 'draft' ? 'selected' : '' }}>Draft (Hold Order)</option>
                                <option value="confirmed" {{ $selectedStatus === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                <option value="processing" {{ $selectedStatus === 'processing' ? 'selected' : '' }}>Processing</option>
                            </select>
                            @error('status')
                                <p class="mt-1 text-2xs text-rose-600 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Salesperson / Staff --}}
                        <div>
                            <label for="salesperson" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-user-tie text-slate-400"></i>
                                <span>Salesperson / Staff</span>
                            </label>
                            @if(isset($salespeople) && $salespeople->count() > 1)
                                <select name="salesperson" id="salesperson" class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white font-medium text-slate-800">
                                    @foreach($salespeople as $sp)
                                        <option value="{{ $sp->name }}" {{ old('salesperson', $salesOrder->salesperson ?? auth()->user()->name) == $sp->name ? 'selected' : '' }}>
                                            {{ $sp->name }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" name="salesperson" id="salesperson" value="{{ old('salesperson', $salesOrder->salesperson ?? auth()->user()->name) }}" readonly
                                    class="block w-full rounded-xl border-slate-200 bg-slate-50 shadow-2xs text-xs text-slate-700 py-2 px-3 font-semibold cursor-not-allowed">
                            @endif
                            @error('salesperson')
                                <p class="mt-1 text-2xs text-rose-600 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Quick Tips Notice Box --}}
                    <div class="mt-3.5 p-2.5 bg-slate-50/90 rounded-xl border border-slate-200/80 text-3xs sm:text-2xs text-slate-600">
                        <div class="flex items-start gap-2">
                            <i class="fas fa-circle-info text-orange-500 mt-0.5 text-xs"></i>
                            <div>
                                <span class="font-bold text-slate-800">Operational Guidance:</span>
                                <span class="text-slate-600 ml-1">Select a customer or leave unselected for walk-in sales. Select the fulfillment warehouse to verify available inventory and batch/serial lots.</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Search & Add Products Card --}}
                <div class="so-card-line-items bg-white shadow-xs border border-slate-200/90 rounded-2xl p-4 sm:p-5 transition-all hover:border-slate-300/80">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-3.5 pb-3 border-b border-slate-100">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 bg-orange-50 text-orange-600 rounded-lg flex items-center justify-center border border-orange-100 shadow-2xs">
                                <i class="fas fa-barcode text-xs"></i>
                            </div>
                            <div>
                                <div class="flex items-center space-x-2">
                                    <h2 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight">Line Items &amp; Products</h2>
                                    <span id="itemsCountBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-3xs font-extrabold bg-orange-50 text-orange-700 border border-orange-200/90 font-mono shadow-2xs">
                                        0 items
                                    </span>
                                </div>
                                <p class="text-3xs sm:text-2xs text-slate-500 mt-0.5">Search catalog or scan physical barcodes. Varianted &amp; batch products are resolved automatically.</p>
                            </div>
                        </div>

                        <div class="flex items-center space-x-2 self-start md:self-center">
                            <button type="button" onclick="showProductAutoSuggestions(); document.getElementById('productSearch').focus();" class="inline-flex items-center px-3 py-1.5 border border-slate-200/90 shadow-2xs text-3xs sm:text-2xs font-semibold rounded-xl text-slate-700 bg-white hover:bg-slate-50 hover:border-slate-300 hover:text-orange-600 transition-all cursor-pointer">
                                <i class="fas fa-list mr-1.5 text-orange-600"></i> Browse Products
                            </button>
                            <span class="inline-flex items-center gap-1.5 text-3xs sm:text-2xs font-semibold text-emerald-700 bg-emerald-50/90 border border-emerald-200/90 px-2.5 sm:px-3 py-1.5 rounded-xl shadow-2xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Scanner Ready
                            </span>
                        </div>
                    </div>

                    {{-- Highlighted Hero Search & Barcode Scan Pod --}}
                    <div class="mb-3.5 relative bg-white p-3 sm:p-3.5 rounded-2xl border-2 border-orange-200 shadow-xs transition-all duration-200 focus-within:border-orange-400 focus-within:ring-2 focus-within:ring-orange-400/20">
                        <div class="flex items-center justify-between mb-1.5">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-orange-600 text-white text-3xs font-black tracking-wider uppercase shadow-2xs">
                                    <i class="fas fa-barcode"></i> SCAN / SEARCH
                                </span>
                                <label for="productSearch" class="block text-2xs font-extrabold text-orange-950 uppercase tracking-wider">
                                    Product Catalog &amp; Barcode Scanner
                                </label>
                            </div>
                            <span class="text-3xs text-slate-500 hidden sm:inline-flex items-center gap-1 font-medium">
                                <kbd class="px-1.5 py-0.5 text-3xs font-mono text-slate-700 bg-white rounded-md border border-orange-200/90 shadow-2xs font-bold">↵ Enter</kbd> to add
                            </span>
                        </div>
                        <div class="relative flex items-stretch shadow-xs rounded-xl">
                            <div class="relative flex-grow">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-orange-400/80 z-20">
                                    <i class="fas fa-magnifying-glass text-xs"></i>
                                </div>
                                <input type="text" id="productSearch"
                                    class="block w-full rounded-l-xl rounded-r-none border-2 border-r-0 border-orange-300 has-icon-left has-icon-right py-2 sm:py-2.5 focus:border-orange-500 focus:ring-0 text-xs sm:text-sm font-semibold transition-all bg-white text-slate-900 placeholder:text-slate-400 placeholder:font-normal z-10 focus:z-20 shadow-inner"
                                    placeholder="Type product name, SKU{{ ($hideSerialBatchField ?? false) ? '' : ', Serial/IMEI, batch' }}, or scan barcode..."
                                    autocomplete="off">
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center gap-1.5 z-30">
                                    <button type="button" onclick="clearProductSearch()" class="pointer-events-auto text-slate-400 hover:text-rose-600 hidden p-1 rounded-md transition-colors" id="clearProductSearchBtn" title="Clear search">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                    <span class="text-orange-400/80 text-xs hidden sm:inline-flex items-center" title="Barcode scanner ready">
                                        <i class="fas fa-barcode"></i>
                                    </span>
                                </div>
                            </div>
                            <button type="button" id="btnSearchProductAction" onclick="handleManualProductSearchOrAdd()" class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-2 sm:py-2.5 rounded-r-xl rounded-l-none font-bold text-xs text-white bg-orange-600 hover:bg-orange-700 active:bg-orange-800 border-2 border-l-0 border-orange-600 transition-all duration-150 shrink-0 cursor-pointer select-none z-10 hover:z-20 whitespace-nowrap shadow-xs">
                                <i class="fas fa-plus text-xs"></i>
                                <span>Add / Search</span>
                            </button>
                        </div>
                        <p class="mt-1.5 text-3xs text-slate-600 flex items-center flex-wrap gap-1 font-medium">
                            <i class="fas fa-bolt text-amber-500 text-3xs"></i>
                            <span>Scan barcode or type name/SKU, then press <strong class="font-bold text-orange-700">Enter</strong> or click <strong class="font-bold text-orange-700">Add / Search</strong>. Duplicate scan increments quantity.</span>
                        </p>
                        <div id="productSearchResults" class="mt-1.5 border-2 border-orange-300 rounded-xl shadow-xl bg-white max-h-64 overflow-y-auto hidden absolute left-0 right-0 z-50 divide-y divide-slate-100 text-xs"></div>
                    </div>

                    {{-- Real-time Pricing Below-Cost Alert Banner --}}
                    <div id="priceCostAlertBox" class="mt-2.5 p-2.5 sm:p-3 bg-rose-50/90 border border-rose-200 rounded-xl text-2xs sm:text-xs text-rose-900 hidden shadow-2xs" role="alert">
                        <div class="flex items-start gap-2">
                            <i class="fas fa-ban text-rose-600 mt-0.5 text-xs flex-shrink-0"></i>
                            <div id="priceCostAlertText" class="font-medium leading-relaxed"></div>
                        </div>
                    </div>

                    {{-- Real-time Zero Profit (Price == Cost) Notice Banner --}}
                    <div id="priceCostNoticeBox" class="mt-2.5 p-2.5 sm:p-3 bg-amber-50/90 border border-amber-200 rounded-xl text-2xs sm:text-xs text-amber-900 hidden shadow-2xs" role="status">
                        <div class="flex items-start gap-2">
                            <i class="fas fa-circle-info text-amber-600 mt-0.5 text-xs flex-shrink-0"></i>
                            <div id="priceCostNoticeText" class="font-medium leading-relaxed"></div>
                        </div>
                    </div>

                    {{-- Products Table --}}
                    <div class="mt-3">
                        <div class="overflow-x-auto rounded-xl border border-slate-200/90 shadow-2xs">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50/90 text-3xs sm:text-2xs font-bold text-slate-600 uppercase tracking-wider sticky top-0 z-10 backdrop-blur-xs">
                                    <tr>
                                        <th class="px-2.5 sm:px-3 py-2.5 text-left">Product</th>
                                        @unless($hideSerialBatchField ?? false)
                                        <th class="px-2.5 sm:px-3 py-2.5 text-left">Serial/IMEI / Batch</th>
                                        @endunless
                                        <th class="px-2.5 sm:px-3 py-2.5 text-right w-16 sm:w-20">Qty</th>
                                        <th class="px-2.5 sm:px-3 py-2.5 text-right w-20 sm:w-24">Unit Price</th>
                                        <th class="px-2.5 sm:px-3 py-2.5 text-right w-16 sm:w-20">Disc (%)</th>
                                        @if($showProfitMargin ?? false)
                                        <th class="px-2.5 sm:px-3 py-2.5 text-right w-20 sm:w-24">Profit (%)</th>
                                        @endif
                                        <th class="px-2.5 sm:px-3 py-2.5 text-right w-20 sm:w-24">Total</th>
                                        <th class="px-2.5 sm:px-3 py-2.5 text-center w-10 sm:w-12">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="productsTableBody" class="bg-white divide-y divide-slate-100 text-xs">
                                    @php
                                        $salesItemsColspan = 6 + (!($hideSerialBatchField ?? false) ? 1 : 0) + (($showProfitMargin ?? false) ? 1 : 0);
                                    @endphp
                                    <tr id="noProductsRow">
                                        <td colspan="{{ $salesItemsColspan }}" class="px-3 py-8 text-center text-slate-500">
                                            <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/90 flex items-center justify-center mx-auto mb-2.5 text-slate-400 shadow-2xs">
                                                <i class="fas fa-boxes-stacked text-xl text-slate-400"></i>
                                            </div>
                                            <p class="font-bold text-slate-800 text-xs sm:text-sm">No products added yet</p>
                                            <p class="text-3xs sm:text-2xs text-slate-400 mt-1 max-w-sm mx-auto">Scan barcodes or use the search bar above to allocate inventory into this sales order.</p>
                                            <button type="button" onclick="showProductAutoSuggestions(); document.getElementById('productSearch').focus();" class="mt-3 inline-flex items-center px-3.5 py-1.5 text-xs font-bold text-orange-600 bg-orange-50/90 hover:bg-orange-100 border border-orange-200/80 rounded-xl transition-all shadow-2xs cursor-pointer">
                                                <i class="fas fa-magnifying-glass mr-1.5 text-xs"></i> Browse Catalog
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Notes Card --}}
                <div class="so-card-order-notes bg-white shadow-xs border border-slate-200/90 rounded-2xl p-4 sm:p-5 transition-all hover:border-slate-300/80">
                    <div class="flex items-center space-x-2.5 mb-3 pb-2.5 border-b border-slate-100">
                        <div class="w-8 h-8 bg-slate-50 text-slate-600 rounded-lg flex items-center justify-center border border-slate-200/80 shadow-2xs shrink-0">
                            <i class="fas fa-file-pen text-xs"></i>
                        </div>
                        <div>
                            <h2 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight">Order Notes &amp; Instructions</h2>
                            <p class="text-3xs sm:text-2xs text-slate-500">Internal fulfillment remarks and customer-facing invoice notes</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="notes" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-lock text-slate-400 mr-1 text-3xs"></i> Internal Office Notes
                            </label>
                            <textarea name="notes" id="notes" rows="2"
                                placeholder="Notes visible only to internal staff..."
                                class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs py-2 px-3 placeholder:text-2xs transition-all bg-slate-50/40 focus:bg-white">{{ old('notes', $salesOrder->notes ?? '') }}</textarea>
                            @error('notes')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="customer_notes" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-file-invoice text-slate-400 mr-1 text-3xs"></i> Customer-Facing Notes (Printed on Invoice)
                            </label>
                            <textarea name="customer_notes" id="customer_notes" rows="2"
                                placeholder="Special instructions, warranty terms, or remarks printed on customer invoice..."
                                class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs py-2 px-3 placeholder:text-2xs transition-all bg-slate-50/40 focus:bg-white">{{ old('customer_notes', $salesOrder->customer_notes ?? '') }}</textarea>
                            @error('customer_notes')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN GROUP: Pricing, Payment & Financial Summary --}}
            <div class="so-col-right space-y-6">

                {{-- Pricing & Discounts Card --}}
                <div class="so-card-pricing-discounts bg-white shadow-xs border border-slate-200/90 rounded-2xl p-4 sm:p-5 transition-all hover:border-slate-300/80">
                    <div class="flex items-center space-x-2.5 mb-3.5 pb-2.5 border-b border-slate-100">
                        <div class="w-8 h-8 bg-orange-50 text-orange-600 rounded-lg flex items-center justify-center border border-orange-100 shadow-2xs">
                            <i class="fas fa-tags text-xs"></i>
                        </div>
                        <div>
                            <h2 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight">Pricing &amp; Discounts</h2>
                            <p class="text-3xs text-slate-500">Order-level discounts, delivery, and coupons</p>
                        </div>
                    </div>
                    <div class="space-y-3 text-xs">
                        <div>
                            <label for="discount_type" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-percent text-slate-400"></i>
                                <span>Discount Type</span>
                            </label>
                            <select name="discount_type" id="discount_type"
                                class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white font-medium text-slate-800">
                                <option value="flat" {{ old('discount_type', isset($salesOrder) ? ($salesOrder->discount_type ?? 'flat') : 'flat') === 'flat' ? 'selected' : '' }}>Flat Amount ({{ $storeCurrency ?? 'BDT' }})</option>
                                <option value="percentage" {{ old('discount_type', isset($salesOrder) ? ($salesOrder->discount_type ?? 'flat') : 'flat') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                            </select>
                            @error('discount_type')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="discount_amount" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-minus-circle text-slate-400"></i>
                                <span>Discount Amount</span>
                            </label>
                            <input type="number" name="discount_amount" id="discount_amount" value="{{ old('discount_amount', isset($salesOrder) && $salesOrder ? ($salesOrder->discount_type === 'percentage' ? ($salesOrder->discount_rate ?? 0) : ($salesOrder->discount_amount ?? 0)) : 0) }}" min="0" step="0.01"
                                class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs font-mono font-bold text-slate-900 bg-slate-50/40 focus:bg-white transition-all"
                                placeholder="Enter discount value">
                            <p class="mt-1 text-3xs text-slate-400" id="discount_hint">Enter flat amount in {{ $storeCurrency ?? 'BDT' }}</p>
                            <p class="mt-1.5 text-xs text-rose-600 font-semibold hidden bg-rose-50 p-2.5 rounded-xl border border-rose-200" id="discountMarginWarning" role="alert"></p>
                            @error('discount_amount')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="shipping_cost" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-truck text-slate-400"></i>
                                <span>Shipping / Delivery Fee</span>
                            </label>
                            <input type="number" name="shipping_cost" id="shipping_cost" value="{{ old('shipping_cost', $salesOrder->shipping_cost ?? 0) }}" min="0" step="0.01"
                                class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs font-mono font-bold text-slate-900 bg-slate-50/40 focus:bg-white transition-all">
                            @error('shipping_cost')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="coupon_code" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-ticket text-slate-400"></i>
                                <span>Coupon Code</span>
                            </label>
                            <input type="text" name="coupon_code" id="coupon_code" value="{{ old('coupon_code', $salesOrder->coupon_code ?? '') }}"
                                placeholder="e.g. PROMO2026"
                                class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all uppercase font-mono tracking-wider bg-slate-50/40 focus:bg-white placeholder:normal-case placeholder:font-sans">
                            @error('coupon_code')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="loyalty_points_used" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-star text-amber-500"></i>
                                <span>Loyalty Points Redemption</span>
                            </label>
                            <input type="number" name="loyalty_points_used" id="loyalty_points_used" value="{{ old('loyalty_points_used', 0) }}" min="0" step="0.01"
                                class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs font-mono bg-slate-50/40 focus:bg-white transition-all">
                            <p class="mt-1 text-3xs text-slate-400">
                                1 pt = {{ number_format((float)($loyaltyPointsRedeemRate ?? 1), 2) }} {{ $storeCurrency ?? 'BDT' }} | Earn: {{ number_format((float)($loyaltyPointsEarnRate ?? 1), 2) }} pt / 100 {{ $storeCurrency ?? 'BDT' }}.
                            </p>
                            @error('loyalty_points_used')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Payment & Settlement Card --}}
                <div class="so-card-payment-settlement bg-white shadow-xs border border-slate-200/90 rounded-2xl p-4 sm:p-5 transition-all hover:border-slate-300/80">
                    <div class="flex items-center space-x-2.5 mb-3.5 pb-2.5 border-b border-slate-100">
                        <div class="w-8 h-8 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center border border-emerald-100 shadow-2xs">
                            <i class="fas fa-credit-card text-xs"></i>
                        </div>
                        <div>
                            <h2 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight">Payment &amp; Settlement</h2>
                            <p class="text-3xs text-slate-500">Select payment channel and collected amount</p>
                        </div>
                    </div>
                    <div class="space-y-3 text-xs">
                        <div>
                            <label for="payment_type" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-sliders text-slate-400"></i>
                                <span>Payment Plan</span>
                            </label>
                            @php
                                $selectedPaymentType = old('payment_type', isset($salesOrder) ? ($salesOrder->payment_type ?? 'full') : 'full');
                            @endphp
                            <select name="payment_type" id="payment_type" class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white font-medium text-slate-800">
                                <option value="full" id="payment_type_full_option" {{ $selectedPaymentType === 'full' ? 'selected' : '' }}>Full Payment</option>
                                <option value="partial" id="payment_type_partial_option" {{ $selectedPaymentType === 'partial' ? 'selected' : '' }}>Partial Payment (Due)</option>
                                <option value="emi" id="payment_type_emi_option" {{ $selectedPaymentType === 'emi' ? 'selected' : '' }}>EMI Installments</option>
                            </select>
                            @error('payment_type')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div id="payment_full_partial_section">
                            <label for="payment_method" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                <i class="fas fa-wallet text-slate-400"></i>
                                <span>Payment Method</span>
                            </label>
                            @php
                                $selectedPaymentMethod = old('payment_method', isset($salesOrder) ? ($salesOrder->payment_method ?? 'cash') : 'cash');
                                $isBankMethod = ($selectedPaymentMethod === 'bank' || str_starts_with((string)$selectedPaymentMethod, 'bank_'));
                            @endphp
                            <select name="payment_method" id="payment_method" class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white font-medium text-slate-800">
                                <option value="">Select Method</option>
                                <option value="cash" id="payment_method_cash_option" {{ ($selectedPaymentMethod == 'cash' || empty($selectedPaymentMethod)) ? 'selected' : '' }}>Cash (Drawer: {{ number_format($currentDrawerCash ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }})</option>
                                <option value="bank" id="payment_method_bank_option" {{ $isBankMethod ? 'selected' : '' }}>Bank Transfer / Deposit</option>
                                <option value="store_credit" id="payment_method_store_credit_option" {{ $selectedPaymentMethod == 'store_credit' ? 'selected' : '' }}>Store Credit / Customer Wallet</option>
                                <option value="credit" id="payment_method_credit_option" {{ $selectedPaymentMethod == 'credit' ? 'selected' : '' }}>Credit (Due)</option>
                                <option value="mixed" id="payment_method_mixed_option" {{ $selectedPaymentMethod == 'mixed' ? 'selected' : '' }}>Mixed Payment</option>
                            </select>
                            @error('payment_method')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror

                            <div id="bank_account_field_wrapper" class="{{ $isBankMethod ? '' : 'hidden' }} space-y-1 mt-2.5">
                                <label for="bank_id" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                                    <i class="fas fa-building-columns text-slate-400"></i>
                                    <span>Bank Account <span class="text-rose-500">*</span></span>
                                </label>
                                <select name="bank_id" id="bank_id" class="block w-full rounded-xl border-slate-300 px-3 py-2 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-slate-50/40 focus:bg-white font-medium text-slate-800">
                                    <option value="">— Select Bank Account —</option>
                                    @foreach($banks ?? [] as $bank)
                                        @php
                                            $isBankSelected = (string)old('bank_id', $salesOrder->bank_id ?? '') === (string)$bank->id 
                                                || (string)$selectedPaymentMethod === 'bank_' . $bank->id;
                                        @endphp
                                        <option value="{{ $bank->id }}" data-balance="{{ (float)$bank->opening_balance }}" {{ $isBankSelected ? 'selected' : '' }}>
                                            {{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }} — Bal: {{ number_format((float)$bank->opening_balance, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('bank_id')
                                    <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div id="paid_amount_section">
                            <div class="flex items-center justify-between mb-1">
                                <label for="paid_amount" class="flex items-center gap-1.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">
                                    <i class="fas fa-money-bill-wave text-emerald-600"></i>
                                    <span>Amount Collected Now</span>
                                </label>
                                <button type="button" id="btnPayFullAmount" onclick="payExactAmount()" class="text-3xs font-bold text-emerald-700 hover:text-emerald-800 bg-emerald-100/90 hover:bg-emerald-200/90 px-2 py-0.5 rounded-md transition-colors cursor-pointer inline-flex items-center gap-1 shadow-2xs">
                                    <i class="fas fa-coins text-3xs"></i>
                                    <span>Pay Full Amount</span>
                                </button>
                            </div>
                            <input type="number" name="paid_amount" id="paid_amount" value="{{ old('paid_amount', isset($salesOrder) ? ($salesOrder->paid_amount ?? 0) : 0) }}" min="0" step="0.01"
                                class="block w-full rounded-xl border-emerald-300 bg-emerald-50/50 shadow-2xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 text-xs sm:text-sm transition-all font-mono font-bold text-emerald-900 px-3 py-2">
                            <p class="mt-1 text-3xs text-slate-400" id="paidAmountHelpText">Leave at 0 if no immediate payment received.</p>

                            @error('paid_amount')
                                <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- EMI Section --}}
                        <div id="emi_section" class="hidden space-y-3 p-3.5 bg-slate-50/90 rounded-xl border border-slate-200/90 shadow-2xs">
                            <div>
                                <label for="emi_plan_id" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">EMI Plan</label>
                                <select name="emi_plan_id" id="emi_plan_id" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-white py-2 font-medium">
                                    <option value="">Select EMI Plan</option>
                                    @foreach($emiPlans ?? [] as $plan)
                                        <option value="{{ $plan->id }}" data-months="{{ $plan->months }}" {{ (string)old('emi_plan_id', $salesOrder->emi_plan_id ?? '') === (string)$plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                                    @endforeach
                                </select>
                                @error('emi_plan_id')
                                    <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="emi_bank_id" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">Financing Bank</label>
                                <select name="emi_bank_id" id="emi_bank_id" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs transition-all bg-white py-2 font-medium">
                                    <option value="">Default Rate</option>
                                    @foreach($banks ?? [] as $bank)
                                        <option value="{{ $bank->id }}" {{ (string)old('emi_bank_id', $salesOrder->emi_bank_id ?? '') === (string)$bank->id ? 'selected' : '' }}>{{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }}</option>
                                    @endforeach
                                </select>
                                @error('emi_bank_id')
                                    <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="down_payment" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1">Down Payment ({{ $storeCurrency ?? 'BDT' }})</label>
                                <input type="number" name="down_payment" id="down_payment" value="{{ old('down_payment', isset($salesOrder) ? ($salesOrder->down_payment ?? 0) : 0) }}" min="0" step="0.01"
                                    class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs font-mono py-2 transition-all">
                                @error('down_payment')
                                    <p class="mt-1 text-2xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div id="emi_preview" class="text-xs text-slate-700 bg-white p-3 rounded-xl border border-slate-200/90 hidden shadow-2xs">
                                <span class="font-bold text-slate-900">EMI Schedule:</span> <span id="emi_preview_text" class="font-mono text-slate-600">—</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Order Summary Card (The Executive Ledger) --}}
                <div class="so-card-financial-summary bg-white shadow-xs border border-slate-200/90 rounded-2xl p-4 sm:p-5 transition-all hover:border-slate-300/80">
                    <div class="flex items-center space-x-2.5 mb-3.5 pb-2.5 border-b border-slate-100">
                        <div class="w-8 h-8 bg-orange-50 text-orange-600 rounded-lg flex items-center justify-center border border-orange-100 shadow-2xs">
                            <i class="fas fa-calculator text-xs"></i>
                        </div>
                        <div>
                            <h2 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight">Financial Summary</h2>
                            <p class="text-3xs text-slate-500">Live transaction ledger &amp; totals</p>
                        </div>
                    </div>
                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between items-center py-1 border-b border-slate-50">
                            <dt class="text-slate-500 font-medium">Gross Subtotal</dt>
                            <dd class="text-slate-900 font-bold font-mono text-xs sm:text-sm" id="summarySubtotal">0.00 {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-slate-50">
                            <dt class="text-slate-500 font-medium">Order Discount</dt>
                            <dd class="text-rose-600 font-bold font-mono text-xs sm:text-sm" id="summaryDiscount">0.00 {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-slate-50">
                            <dt class="text-slate-500 font-medium">Shipping / Delivery</dt>
                            <dd class="text-slate-900 font-bold font-mono text-xs sm:text-sm" id="summaryShipping">0.00 {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div id="summaryBillAmountRow" class="flex justify-between items-center py-1 border-b border-slate-50 hidden">
                            <dt class="text-slate-500 font-medium">Bill Amount</dt>
                            <dd class="text-slate-900 font-bold font-mono text-xs sm:text-sm" id="summaryBillAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div id="summaryRoundOffRow" class="flex justify-between items-center py-1 border-b border-slate-50 hidden">
                            <dt class="text-slate-500 font-medium">Round Off Adjustment</dt>
                            <dd class="text-rose-600 font-bold font-mono text-xs sm:text-sm" id="summaryRoundOff">0.00 {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div id="summaryExchangeCreditRow" class="flex justify-between items-center py-1 border-b border-blue-50 {{ (isset($exchangeReturn) && $exchangeReturn) ? '' : 'hidden' }}">
                            <dt class="text-blue-700 font-bold flex items-center gap-1">
                                <i class="fas fa-arrows-rotate text-3xs"></i>
                                <span>Exchange Voucher Credit</span>
                                @if(isset($exchangeReturn) && $exchangeReturn)
                                    <span class="text-3xs font-mono font-normal text-blue-500">({{ $exchangeReturn->return_number }})</span>
                                @endif
                            </dt>
                            <dd class="text-blue-700 font-bold font-mono text-xs sm:text-sm" id="summaryExchangeCredit">
                                -{{ number_format((float)($exchangeReturn->net_return_amount ?? 0), 2) }} {{ $storeCurrency ?? 'BDT' }}
                            </dd>
                        </div>

                        {{-- Hero Net Payable Box --}}
                        <div class="bg-slate-900 text-white p-4 rounded-2xl shadow-sm mt-3 relative overflow-hidden border border-slate-800">
                            <div class="flex justify-between items-baseline">
                                <dt class="text-3xs font-extrabold uppercase tracking-wider text-slate-300" id="summaryTotalLabel">Net Payable Total</dt>
                                <dd class="text-xl sm:text-2xl font-black text-amber-400 font-mono tracking-tight" id="summaryTotal">0.00 {{ $storeCurrency ?? 'BDT' }}</dd>
                            </div>
                        </div>

                        <div id="summaryPaidRow" class="flex justify-between items-center pt-2">
                            <dt class="text-slate-500 font-medium">Collected / Paid</dt>
                            <dd class="text-emerald-700 font-bold font-mono text-xs sm:text-sm" id="summaryPaidAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div id="summaryDueRow" class="flex justify-between items-center py-1">
                            <dt class="text-slate-700 font-semibold">Remaining Due</dt>
                            <dd class="text-amber-600 font-bold font-mono text-xs sm:text-sm" id="summaryDueAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div id="summaryChangeRow" class="flex justify-between items-center py-1 hidden">
                            <dt class="text-slate-700 font-semibold">Change / Return</dt>
                            <dd class="text-blue-600 font-bold font-mono text-xs sm:text-sm" id="summaryChangeAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                    </dl>

                    {{-- Background Queue Lock Banner --}}
                    <div id="backgroundProcessingBanner" class="hidden my-3 p-3.5 bg-amber-50/90 border border-amber-200/90 rounded-2xl text-amber-800 text-xs shadow-2xs">
                        <div class="flex items-center gap-2 font-bold mb-1.5">
                            <i class="fas fa-spinner fa-spin text-orange-600"></i>
                            <span id="backgroundProcessingTitle">Processing order in background...</span>
                        </div>
                        <div class="w-full bg-amber-200/80 rounded-full h-2 mt-2 overflow-hidden shadow-inner">
                            <div id="backgroundProcessingBar" class="bg-orange-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                        <div class="flex justify-between text-3xs text-amber-700 mt-1.5 font-mono font-semibold">
                            <span id="backgroundProcessingCounts">0 / 0</span>
                            <span id="backgroundProcessingPercent">0%</span>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-col space-y-2.5 pt-3.5">
                        <button type="submit" id="btnSubmitSalesOrder" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-orange-600 hover:bg-orange-700 active:bg-orange-800 px-5 py-3 text-sm font-bold text-white shadow-sm hover:shadow transition-all duration-150 cursor-pointer">
                            <i class="fas fa-check-circle text-base" id="btnSubmitSalesOrderIcon"></i>
                            <span id="btnSubmitSalesOrderText">{{ $isEdit ? 'Update Sales Order' : 'Create Sales Order' }}</span>
                        </button>
                        {{-- Walk-in Notice Banner --}}
                        <div id="walkInNoticeBanner" class="hidden p-3 bg-amber-50/90 border border-amber-200 rounded-xl text-amber-800 text-xs shadow-2xs">
                            <div class="flex items-center gap-2 font-semibold">
                                <i class="fas fa-circle-exclamation text-amber-600 text-sm shrink-0"></i>
                                <span id="walkInNoticeText">Walk-in customer requires full payment before creating order.</span>
                            </div>
                        </div>
                        <a href="{{ route('sales-orders.index') }}" class="w-full inline-flex items-center justify-center rounded-xl border border-slate-200/90 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:border-slate-300 hover:text-slate-900 transition-all">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@if($showProfitMargin ?? false)
@include('partials._pricing_margin_engine')
@endif
<script>
window.hideSerialBatchField = {{ ($hideSerialBatchField ?? false) ? 'true' : 'false' }};
window.showProfitMargin = {{ ($showProfitMargin ?? false) ? 'true' : 'false' }};
window.salesItemsColspan = {{ $salesItemsColspan ?? (6 + (!($hideSerialBatchField ?? false) ? 1 : 0) + (($showProfitMargin ?? false) ? 1 : 0)) }};
window.allowSaleBelowCost = {{ ($allowSaleBelowCost ?? false) ? 'true' : 'false' }};

function getProductsTableColspan() {
    return window.salesItemsColspan;
}

function renderLineProfitCellHtml(product) {
    if (!window.showProfitMargin || !window.PricingMarginEngine) {
        return '';
    }
    const unitCost = resolveLineUnitCost(product);
    const metrics = window.PricingMarginEngine.calculateSalesLineProfit(
        unitCost,
        product.unit_price,
        product.discount_rate,
        product.quantity
    );
    return window.PricingMarginEngine.renderSalesProfitCellHtml(metrics, window.storeCurrency || 'BDT');
}

function refreshRowProfitCell(product) {
    if (!window.showProfitMargin || !product) {
        return;
    }
    const cellEl = document.getElementById(`cell-profit-${product.lineId}`);
    if (cellEl) {
        cellEl.innerHTML = renderLineProfitCellHtml(product);
    }
}
window.allowBackorders = {{ ($allowBackorders ?? false) ? 'true' : 'false' }};
window.storeCurrency = @json($storeCurrency ?? 'BDT');
function escapeHtml(s) {
    if (s == null) return '';
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}
function escapeHtmlLineItem(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}
const products = {!! json_encode($products->map(function($product) {
    return [
        'id' => $product->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'custom_field' => $product->custom_field ?? '',
        'selling_price' => (float)$product->selling_price,
        'wholesale_selling_price' => (float)($product->wholesale_selling_price ?? 0),
        'cost_price' => (float)$product->cost_price,
        'stock_quantity' => (float)$product->stock_quantity,
    ];
})->values()->all()) !!};

window.enableWholesalePricing = {{ ($enableWholesalePricing ?? (bool) \App\Modules\Settings\Models\Setting::getValue('enable_wholesale_pricing', false)) ? 'true' : 'false' }};

function resolveProductTargetPrice(product, variant = null) {
    const orderTypeEl = document.getElementById('order_type');
    const orderType = orderTypeEl ? orderTypeEl.value : 'retail';
    const isWholesale = window.enableWholesalePricing && orderType === 'wholesale';

    if (variant) {
        if (isWholesale) {
            const vWholesale = parseFloat(variant.wholesale_price);
            if (!isNaN(vWholesale) && vWholesale > 0) {
                return vWholesale;
            }
            const pWholesale = parseFloat(product.wholesale_selling_price);
            if (!isNaN(pWholesale) && pWholesale > 0) {
                return pWholesale;
            }
        }
        return parseFloat(variant.price) || parseFloat(product.selling_price) || 0;
    }

    if (isWholesale) {
        const pWholesale = parseFloat(product.wholesale_selling_price);
        if (!isNaN(pWholesale) && pWholesale > 0) {
            return pWholesale;
        }
    }
    return parseFloat(product.selling_price) || 0;
}

const DISCOUNT_BELOW_COST_MSG = 'Discount cannot exceed the available profit margin. This discount would result in selling below the cost price.';

function resolveLineUnitCost(line) {
    // Prefer an explicitly resolved line cost (historical edit cost, batch/serial cost,
    // or weighted-average merged cost) before falling back to variant or catalog cost.
    if (line.unit_cost != null && line.unit_cost !== '' && !isNaN(parseFloat(line.unit_cost))) {
        return parseFloat(line.unit_cost);
    }
    if (line.variant_id && Array.isArray(line.variants)) {
        const variant = line.variants.find(v => parseInt(v.id, 10) === parseInt(line.variant_id, 10));
        if (variant && variant.cost != null && variant.cost !== '' && !isNaN(parseFloat(variant.cost))) {
            return parseFloat(variant.cost);
        }
    }
    const catalog = (typeof products !== 'undefined' && Array.isArray(products))
        ? products.find(p => parseInt(p.id, 10) === parseInt(line.id, 10))
        : null;
    return parseFloat(catalog?.cost_price) || 0;
}

function computeLineEconomics(line) {
    const quantity = Math.max(1, Math.round(parseFloat(line.quantity) || 0));
    const unitPrice = parseFloat(line.unit_price) || 0;
    const unitCost = resolveLineUnitCost(line);
    const discountRate = Math.max(0, parseFloat(line.discount_rate) || 0);
    const subtotal = quantity * unitPrice;
    const discountAmount = (subtotal * discountRate) / 100;
    const netAmount = subtotal - discountAmount;
    const totalCost = quantity * unitCost;
    const maxDiscountAmount = Math.max(0, subtotal - totalCost);
    const maxDiscountRate = unitPrice > unitCost && unitPrice > 0
        ? ((unitPrice - unitCost) / unitPrice) * 100
        : 0;

    return {
        quantity,
        unitPrice,
        unitCost,
        discountRate,
        subtotal,
        discountAmount,
        netAmount,
        totalCost,
        maxDiscountAmount,
        maxDiscountRate,
    };
}

function validateDiscountMargins() {
    let subtotal = 0;
    let lineDiscountTotal = 0;
    let totalCost = 0;
    let hasCost = false;

    for (const line of selectedProducts) {
        const economics = computeLineEconomics(line);
        if (economics.unitCost > 0) {
            hasCost = true;
            if (economics.netAmount + 0.0001 < economics.totalCost) {
                return {
                    valid: false,
                    message: DISCOUNT_BELOW_COST_MSG + ` (${line.name})`,
                    scope: 'line',
                    lineId: line.lineId,
                    productName: line.name,
                };
            }
        }
        subtotal += economics.subtotal;
        lineDiscountTotal += economics.discountAmount;
        totalCost += economics.totalCost;
    }

    const discountType = document.getElementById('discount_type')?.value || 'flat';
    const discountValue = parseFloat(document.getElementById('discount_amount')?.value) || 0;
    let orderDiscount = 0;
    if (discountType === 'percentage') {
        orderDiscount = (subtotal * discountValue) / 100;
    } else {
        orderDiscount = discountValue;
    }

    const netTotal = subtotal - lineDiscountTotal - orderDiscount;
    if (hasCost && totalCost > 0 && (netTotal + 0.0001 < totalCost)) {
        return {
            valid: false,
            message: DISCOUNT_BELOW_COST_MSG,
            scope: 'order',
        };
    }

    return { valid: true };
}

function validateAllPricingAndMargins() {
    let priceBelowCostLines = [];
    let zeroProfitLines = [];

    selectedProducts.forEach(line => {
        const unitPrice = parseFloat(line.unit_price) || 0;
        const unitCost = resolveLineUnitCost(line);
        line.unit_cost = unitCost;

        if (unitCost > 0) {
            if (unitPrice + 0.0001 < unitCost) {
                priceBelowCostLines.push({
                    lineId: line.lineId,
                    name: line.name,
                    unitPrice: unitPrice,
                    unitCost: unitCost,
                });
            } else if (Math.abs(unitPrice - unitCost) < 0.0001) {
                zeroProfitLines.push({
                    lineId: line.lineId,
                    name: line.name,
                    unitCost: unitCost,
                });
            }
        }
    });

    const discountCheck = validateDiscountMargins();
    const allowBelowCost = Boolean(window.allowSaleBelowCost);

    return {
        hasPriceBelowCost: priceBelowCostLines.length > 0,
        priceBelowCostLines: priceBelowCostLines,
        zeroProfitLines: zeroProfitLines,
        discountCheck: discountCheck,
        valid: (allowBelowCost || priceBelowCostLines.length === 0) && (allowBelowCost || discountCheck.valid),
    };
}

function isWalkInCustomer() {
    const customerIdEl = document.getElementById('customer_id');
    const val = customerIdEl ? (customerIdEl.value || '').trim() : '';
    if (!val) return true;
    const opt = customerIdEl.options ? customerIdEl.options[customerIdEl.selectedIndex] : null;
    if (opt && (!opt.value || opt.textContent.toLowerCase().includes('walk-in'))) return true;
    return false;
}

function payExactAmount() {
    const paidInput = document.getElementById('paid_amount');
    if (!paidInput) return;
    const total = (typeof window.currentDisplayTotal === 'number') ? window.currentDisplayTotal : 0;
    const exchangeCredit = parseFloat(document.getElementById('exchange_return_credit')?.value) || 0;
    const netPayable = Math.max(0, Math.round((total - exchangeCredit) * 100) / 100);
    paidInput.value = netPayable.toFixed(2);
    updateSummary();
}

function updateSubmitButtonState() {
    const submitBtn = document.getElementById('btnSubmitSalesOrder') || document.querySelector('#salesOrderForm button[type="submit"]');
    if (!submitBtn) return;

    // 1. If currently submitting form, preserve submitting state and spinner
    if (typeof isSubmittingSalesOrder !== 'undefined' && isSubmittingSalesOrder) {
        submitBtn.disabled = true;
        return;
    }

    // 2. If background processing queue is locked
    const bgBanner = document.getElementById('backgroundProcessingBanner');
    if (bgBanner && !bgBanner.classList.contains('hidden')) {
        submitBtn.disabled = true;
        return;
    }

    // 3. Pricing policy violation check
    const allowBelowCost = Boolean(window.allowSaleBelowCost);
    const pricingCheck = typeof validateAllPricingAndMargins === 'function' ? validateAllPricingAndMargins() : { valid: true };
    const pricingBlocked = (!allowBelowCost && (pricingCheck.hasPriceBelowCost || (pricingCheck.discountCheck && !pricingCheck.discountCheck.valid)));
    if (pricingBlocked) {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        submitBtn.classList.remove('hover:from-orange-700', 'hover:to-amber-700', 'active:from-orange-800', 'active:to-amber-800', 'shadow-md', 'hover:shadow-lg');
        submitBtn.title = 'Resolve pricing policy violation before submitting.';
        return;
    }

    // 4. Customer type check: Walk-in vs Registered
    const walkIn = isWalkInCustomer();
    const noticeBanner = document.getElementById('walkInNoticeBanner');
    const noticeText = document.getElementById('walkInNoticeText');
    const cur = window.storeCurrency || 'BDT';

    if (walkIn) {
        const totalPayable = (typeof window.currentNetPayableByCustomer === 'number') ? window.currentNetPayableByCustomer : ((typeof window.currentDisplayTotal === 'number') ? window.currentDisplayTotal : 0);
        const paidInput = document.getElementById('paid_amount');
        const paidAmount = parseFloat(paidInput?.value) || 0;
        const remainingDue = Math.max(0, Math.round((totalPayable - paidAmount) * 100) / 100);
        const hasProducts = typeof selectedProducts !== 'undefined' && Array.isArray(selectedProducts) && selectedProducts.length > 0;

        if (!hasProducts) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            submitBtn.classList.remove('hover:from-orange-700', 'hover:to-amber-700', 'active:from-orange-800', 'active:to-amber-800', 'shadow-md', 'hover:shadow-lg');
            submitBtn.title = 'Add products and complete payment to create order.';
            if (noticeBanner) {
                if (noticeText) noticeText.textContent = 'Walk-in customer order requires full payment.';
                noticeBanner.classList.remove('hidden');
            }
        } else if (remainingDue > 0.001 || paidAmount < totalPayable) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            submitBtn.classList.remove('hover:from-orange-700', 'hover:to-amber-700', 'active:from-orange-800', 'active:to-amber-800', 'shadow-md', 'hover:shadow-lg');
            submitBtn.title = `Walk-in customer requires full payment (Remaining Due: ${remainingDue.toFixed(2)} ${cur}).`;
            if (noticeBanner) {
                if (noticeText) noticeText.textContent = `Walk-in customer requires full payment. Please collect remaining ${remainingDue.toFixed(2)} ${cur} to create order.`;
                noticeBanner.classList.remove('hidden');
            }
        } else {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            submitBtn.classList.add('hover:from-orange-700', 'hover:to-amber-700', 'active:from-orange-800', 'active:to-amber-800', 'shadow-md', 'hover:shadow-lg');
            submitBtn.title = '';
            if (noticeBanner) noticeBanner.classList.add('hidden');
        }
    } else {
        submitBtn.disabled = false;
        submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        submitBtn.classList.add('hover:from-orange-700', 'hover:to-amber-700', 'active:from-orange-800', 'active:to-amber-800', 'shadow-md', 'hover:shadow-lg');
        submitBtn.title = '';
        if (noticeBanner) noticeBanner.classList.add('hidden');
    }
}

function refreshDiscountMarginValidation() {
    const check = validateAllPricingAndMargins();
    const alertBox = document.getElementById('priceCostAlertBox');
    const alertText = document.getElementById('priceCostAlertText');
    const noticeBox = document.getElementById('priceCostNoticeBox');
    const noticeText = document.getElementById('priceCostNoticeText');
    const warningEl = document.getElementById('discountMarginWarning');
    const allowBelowCost = Boolean(window.allowSaleBelowCost);

    // 1. Errors that strictly block submission (only when allowBelowCost is false)
    if (check.hasPriceBelowCost && !allowBelowCost) {
        const msg = check.priceBelowCostLines.map(l => 
            `<div>• <strong>${escapeHtmlLineItem(l.name)}</strong>: Selling price (${l.unitPrice.toFixed(2)} ${window.storeCurrency || 'BDT'}) is set below the minimum allowable price. Please increase the selling price.</div>`
        ).join('');

        if (alertBox && alertText) {
            alertText.innerHTML = `<div class="font-bold mb-1 flex items-center gap-1.5"><i class="fas fa-ban text-rose-600"></i> Pricing Policy Violation:</div>${msg}`;
            alertBox.classList.remove('hidden');
        }
        if (warningEl) {
            warningEl.textContent = 'Selling price cannot be set below the minimum allowable price for one or more items.';
            warningEl.classList.remove('hidden');
        }
    } else if (!check.discountCheck.valid && !allowBelowCost) {
        if (alertBox && alertText) {
            alertText.innerHTML = `<div class="font-bold mb-1 flex items-center gap-1.5"><i class="fas fa-triangle-exclamation text-rose-600"></i> Discount Error:</div><div>${escapeHtmlLineItem(check.discountCheck.message)}</div>`;
            alertBox.classList.remove('hidden');
        }
        if (warningEl) {
            warningEl.textContent = check.discountCheck.message;
            warningEl.classList.remove('hidden');
        }
    } else {
        if (alertBox) alertBox.classList.add('hidden');
        if (warningEl) {
            warningEl.textContent = '';
            warningEl.classList.add('hidden');
        }
    }

    // 2. Informational Notices (does not block submit)
    if (allowBelowCost && check.hasPriceBelowCost) {
        const warningMsg = check.priceBelowCostLines.map(l => 
            `<div>• <strong>${escapeHtmlLineItem(l.name)}</strong>: Selling price (${l.unitPrice.toFixed(2)} ${window.storeCurrency || 'BDT'}) is below cost (${l.unitCost.toFixed(2)} ${window.storeCurrency || 'BDT'}). <span class="text-amber-700 font-medium">(Permitted by store policy)</span></div>`
        ).join('');

        if (noticeBox && noticeText) {
            noticeText.innerHTML = `<div class="font-bold mb-1 flex items-center gap-1.5"><i class="fas fa-triangle-exclamation text-amber-600"></i> Below Cost Warning:</div>${warningMsg}`;
            noticeBox.classList.remove('hidden');
        }
    } else if (allowBelowCost && !check.discountCheck.valid) {
        if (noticeBox && noticeText) {
            noticeText.innerHTML = `<div class="font-bold mb-1 flex items-center gap-1.5"><i class="fas fa-triangle-exclamation text-amber-600"></i> Below Cost Warning:</div><div>${escapeHtmlLineItem(check.discountCheck.message)} <span class="text-amber-700 font-medium">(Permitted by store policy)</span></div>`;
            noticeBox.classList.remove('hidden');
        }
    } else if (check.zeroProfitLines.length > 0 && !check.hasPriceBelowCost) {
        const noticeMsg = check.zeroProfitLines.map(l => 
            `<div>• <strong>${escapeHtmlLineItem(l.name)}</strong>: This item is priced at <strong>0% profit margin</strong> (sold at cost).</div>`
        ).join('');

        if (noticeBox && noticeText) {
            noticeText.innerHTML = `<div class="font-bold mb-1 flex items-center gap-1.5"><i class="fas fa-circle-info text-amber-600"></i> Zero Profit Notice:</div>${noticeMsg}`;
            noticeBox.classList.remove('hidden');
        }
    } else {
        if (noticeBox) noticeBox.classList.add('hidden');
    }

    // Centralized submit button state resolution
    updateSubmitButtonState();
}

// Toggle bank dropdown when payment method changes
function updatePaymentBankVisibility() {
    const method = document.getElementById('payment_method');
    const bankSelect = document.getElementById('bank_id');
    const wrapper = document.getElementById('bank_account_field_wrapper');
    if (!method) return;
    const v = (method.value || '').trim();
    const isBank = (v === 'bank' || v.startsWith('bank_'));
    if (wrapper) {
        wrapper.classList.toggle('hidden', !isBank);
    }
    if (bankSelect) {
        bankSelect.required = isBank;
        if (!isBank) {
            bankSelect.value = '';
        }
    }
}

// Walk-in payment restrictions and auto-sync
function updateCustomerPaymentRestrictions() {
    const isWalkIn = isWalkInCustomer();
    const typeSelect = document.getElementById('payment_type');
    const methodSelect = document.getElementById('payment_method');
    const partialOpt = document.getElementById('payment_type_partial_option');
    const emiOpt = document.getElementById('payment_type_emi_option');
    const creditOpt = document.getElementById('payment_method_credit_option');
    const storeCreditOpt = document.getElementById('payment_method_store_credit_option');
    const helpText = document.getElementById('paidAmountHelpText');

    const totalPayable = (typeof window.currentNetPayableByCustomer === 'number')
        ? window.currentNetPayableByCustomer
        : ((typeof window.currentDisplayTotal === 'number') ? window.currentDisplayTotal : 0);

    if (isWalkIn) {
        if (partialOpt) {
            partialOpt.disabled = true;
            partialOpt.textContent = 'Partial Payment (Due) [Disabled for Walk-in]';
        }
        if (emiOpt) {
            emiOpt.disabled = true;
            emiOpt.textContent = 'EMI Installments [Disabled for Walk-in]';
        }
        if (typeSelect && (typeSelect.value === 'partial' || typeSelect.value === 'emi')) {
            typeSelect.value = 'full';
            updatePaymentTypeVisibility();
        }

        if (creditOpt) {
            creditOpt.disabled = true;
            creditOpt.textContent = 'Credit (Due) [Disabled for Walk-in]';
        }
        if (storeCreditOpt) {
            storeCreditOpt.disabled = true;
            storeCreditOpt.textContent = 'Store Credit [Disabled for Walk-in]';
        }
        if (methodSelect && (methodSelect.value === 'credit' || methodSelect.value === 'store_credit')) {
            methodSelect.value = 'cash';
            updatePaymentBankVisibility();
        }

        if (helpText) {
            helpText.textContent = 'Enter the collected amount. Full payment is required for Walk-in Customer.';
        }
    } else {
        if (partialOpt) {
            partialOpt.disabled = false;
            partialOpt.textContent = 'Partial Payment (Due)';
        }
        if (emiOpt) {
            emiOpt.disabled = false;
            emiOpt.textContent = 'EMI Installments';
        }
        if (creditOpt) {
            creditOpt.disabled = false;
            creditOpt.textContent = 'Credit (Due)';
        }
        if (storeCreditOpt) {
            storeCreditOpt.disabled = false;
            storeCreditOpt.textContent = 'Store Credit / Customer Wallet';
        }
        if (helpText) {
            helpText.textContent = 'Leave at 0 if no immediate payment received.';
        }
    }

    updateSubmitButtonState();
}

// Payment type: show/hide Full-Partial vs EMI
function updatePaymentTypeVisibility() {
    const type = document.getElementById('payment_type');
    const fullPartial = document.getElementById('payment_full_partial_section');
    const paidSection = document.getElementById('paid_amount_section');
    const emiSection = document.getElementById('emi_section');
    if (!type) return;
    const isEmi = (type.value || '') === 'emi';
    if (emiSection) emiSection.classList.toggle('hidden', !isEmi);
    if (fullPartial) fullPartial.classList.toggle('hidden', isEmi);
    if (paidSection) paidSection.classList.toggle('hidden', isEmi);
    if (isEmi) updateEmiPreview();
}
function updateEmiPreview() {
    const totalEl = document.getElementById('summaryTotal');
    const total = totalEl ? parseFloat(String(totalEl.textContent).replace(/[^0-9.-]/g, '')) || 0 : 0;
    const down = parseFloat(document.getElementById('down_payment')?.value || 0) || 0;
    const planSelect = document.getElementById('emi_plan_id');
    const months = planSelect?.selectedOptions?.[0]?.dataset?.months ? parseInt(planSelect.selectedOptions[0].dataset.months, 10) : 0;
    const preview = document.getElementById('emi_preview');
    const previewText = document.getElementById('emi_preview_text');
    if (!preview || !previewText) return;
    if (!months || total <= 0) {
        preview.classList.add('hidden');
        return;
    }
    const principal = total - down;
    if (principal <= 0) {
        preview.classList.remove('hidden');
        previewText.textContent = 'Down payment must be less than total.';
        return;
    }
    const monthly = Math.round((principal / months) * 100) / 100;
    preview.classList.remove('hidden');
    previewText.textContent = 'Monthly: ' + monthly.toFixed(2) + ' ' + (window.storeCurrency || 'BDT') + ' × ' + months + ' months. Remaining: ' + principal.toFixed(2) + ' ' + (window.storeCurrency || 'BDT') + '.';
}
document.getElementById('payment_method')?.addEventListener('change', function() {
    updatePaymentBankVisibility();
    updateCustomerPaymentRestrictions();
});
document.getElementById('payment_type')?.addEventListener('change', function() {
    updatePaymentTypeVisibility();
    updateCustomerPaymentRestrictions();
});
document.getElementById('emi_plan_id')?.addEventListener('change', updateEmiPreview);
document.getElementById('down_payment')?.addEventListener('input', updateEmiPreview);
document.addEventListener('DOMContentLoaded', function() {
    updatePaymentBankVisibility();
    updatePaymentTypeVisibility();
    updateCustomerPaymentRestrictions();
    // When order summary total updates (from item rows), refresh EMI preview and payment restrictions
    const observer = new MutationObserver(function() {
        updateEmiPreview();
        updateCustomerPaymentRestrictions();
    });
    const summaryTotal = document.getElementById('summaryTotal');
    if (summaryTotal) observer.observe(summaryTotal, { childList: true, characterData: true, subtree: true });
});


// Product search and management system
let selectedProducts = Array.isArray(window.__INITIAL_PRODUCTS__) ? window.__INITIAL_PRODUCTS__ : [];
let productSearchTimeout = null;
// Serial/IMEI scanned for a variable product, held across the variant picker (serials are per
// product, not per variant, so the variant still has to be chosen).
let pendingScanSerial = '';

function newLineId() {
    return 'line_' + Date.now() + '_' + Math.random().toString(36).slice(2, 11);
}

function ensureLineProductShape(p) {
    if (!p.lineId) {
        p.lineId = newLineId();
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
    if (typeof p.custom_field === 'undefined' || p.custom_field === null) {
        const found = (typeof products !== 'undefined' && Array.isArray(products)) ? products.find(x => parseInt(x.id, 10) === parseInt(p.id, 10)) : null;
        p.custom_field = found ? (found.custom_field || '') : '';
    }
    if (typeof p.wholesale_selling_price === 'undefined' || p.wholesale_selling_price === null) {
        const found = (typeof products !== 'undefined' && Array.isArray(products)) ? products.find(x => parseInt(x.id, 10) === parseInt(p.id, 10)) : null;
        p.wholesale_selling_price = found ? (parseFloat(found.wholesale_selling_price) || 0) : 0;
    }
    if (typeof p.isPriceManual === 'undefined') {
        p.isPriceManual = typeof p.is_price_manual === 'boolean' ? p.is_price_manual : false;
    }
    return p;
}

selectedProducts = selectedProducts.map(ensureLineProductShape);

window.addProductFromSearch = function(product) {
    if (!product || product.id == null) return;
    const searchInput = document.getElementById('productSearch');
    const clearBtn = document.getElementById('clearProductSearchBtn');
    const resultsDiv = document.getElementById('productSearchResults');
    if (searchInput) searchInput.value = '';
    if (clearBtn) clearBtn.classList.add('hidden');
    if (resultsDiv) resultsDiv.classList.add('hidden');

    const hasST = !!product.has_serial_tracking;
    const availCount = parseInt(product.available_serial_count, 10);
    if (hasST && !isNaN(availCount) && availCount === 0 && !window.allowBackorders) {
        (window.showAlert || alert)('No Serial/IMEI available in this warehouse for this product. Stock out — cannot add.', 'warning');
        return;
    }

    // Scanned by Serial/IMEI or batch: that exact unit is the one being sold, so keep it
    // instead of letting fetchAndFillSerial() pick a different serial from stock.
    const presetSerial = (product.serial_imei != null ? String(product.serial_imei) : '').trim();

    const isVariable = !!product.is_variable && Array.isArray(product.variants) && product.variants.length > 0;

    if (isVariable) {
        // Serials are per product, not per variant, so the variant still has to be chosen —
        // hold the scanned unit so it survives that detour.
        pendingScanSerial = presetSerial;
        showVariantPickerForSalesLine(product);
        return;
    }

    const targetPrice = resolveProductTargetPrice(product);
    const existing = selectedProducts.find(p => p.id === product.id && !p.is_variable && parseFloat(p.unit_price) === targetPrice);
    if (existing) {
        if (presetSerial) {
            const already = splitSerialTokens(existing.serial_imei);
            if (already.includes(presetSerial)) {
                (window.showAlert || alert)('Serial/IMEI "' + presetSerial + '" is already on this order.', 'warning');
                return;
            }
            existing.serial_imei = already.concat([presetSerial]).join(', ');
            existing.quantity = already.length + 1;
        } else {
            existing.quantity = Math.max(1, Math.round(parseFloat(existing.quantity) || 0) + 1);
        }
        existing.current_stock = parseFloat(product.current_stock) || existing.current_stock || 0;
        if (product.unit) existing.unit = product.unit;
        updateProductsTable();
        if (!presetSerial) fetchAndFillSerial(existing);
        return;
    }

    const addedLine = ensureLineProductShape({
        lineId: newLineId(),
        id: product.id,
        variant_id: null,
        is_variable: false,
        variants: [],
        name: product.name,
        sku: product.sku || '',
        barcode: product.barcode || '',
        custom_field: product.custom_field || '',
        unit: product.unit || '',
        selling_price: parseFloat(product.selling_price) || 0,
        wholesale_selling_price: parseFloat(product.wholesale_selling_price) || 0,
        current_stock: parseFloat(product.current_stock) || 0,
        quantity: 1,
        unit_price: targetPrice,
        isPriceManual: false,
        unit_cost: parseFloat(product.unit_cost != null ? product.unit_cost : product.cost_price) || 0,
        discount_rate: 0,
        serial_imei: presetSerial,
        batch_number: product.batch_number || '',
        has_serial_tracking: hasST
    });
    selectedProducts.push(addedLine);
    updateProductsTable();
    if (!presetSerial) {
        syncBatchAllocation(addedLine);
    }
};

function splitSerialTokens(value) {
    const raw = (value != null ? String(value) : '').trim();
    return raw ? raw.split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean) : [];
}

function showVariantPickerForSalesLine(product) {
    const variants = Array.isArray(product.variants) ? product.variants : [];
    if (!variants.length) {
        (window.showAlert || alert)('No variants available for this product in the selected warehouse.', 'warning');
        return;
    }
    const existingModal = document.getElementById('salesVariantModal');
    if (existingModal) existingModal.remove();
    const itemsHtml = variants.map(function(v) {
        const sq = parseFloat(v.stock_quantity) || 0;
        const isOutOfStock = sq <= 0;
        const disabled = (isOutOfStock && !window.allowBackorders) ? 'disabled' : '';
        const dim = isOutOfStock
            ? (window.allowBackorders ? 'border-amber-300 bg-amber-50/40 hover:bg-amber-100/50 hover:border-amber-400' : 'opacity-50 cursor-not-allowed')
            : 'hover:border-orange-400 hover:bg-orange-50';
        const attrs = (v.attributes || []).map(function(a) {
            return (a.attribute_name || '') + ': ' + (a.display_value || '');
        }).filter(Boolean).join(' · ');
        const label = escapeHtmlLineItem(v.label || v.name || ('Variant #' + v.id));
        const stockBadge = isOutOfStock
            ? (window.allowBackorders
                ? `<span class="text-amber-700 font-semibold">Stock: ${sq.toFixed(0)} <span class="bg-amber-100 text-amber-800 text-3xs px-1.5 py-0.5 rounded font-bold uppercase">Backorder</span></span>`
                : `<span class="text-red-600 font-semibold">Stock: ${sq.toFixed(0)}</span>`)
            : `<span class="text-gray-600">Stock: ${sq.toFixed(0)}</span>`;
        return `
            <button type="button" ${disabled} class="w-full text-left border border-gray-200 rounded-lg p-3 transition-colors ${dim}" onclick="addVariableProductWithVariant(${product.id}, ${v.id})">
                <div class="flex items-center justify-between">
                    <div class="font-medium text-gray-900">${label}</div>
                    <div class="text-xs">${stockBadge}</div>
                </div>
                ${attrs ? `<div class="text-xs text-gray-500 mt-1">${escapeHtmlLineItem(attrs)}</div>` : ''}
            </button>
        `;
    }).join('');
    const html = `
        <div id="salesVariantModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-xl">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900">Select variant: ${escapeHtmlLineItem(product.name || '')}</h3>
                    <button type="button" onclick="closeSalesVariantModal()" class="text-gray-500 hover:text-gray-700"><i class="fas fa-times"></i></button>
                </div>
                <div class="p-4 space-y-2 max-h-[70vh] overflow-y-auto">${itemsHtml}</div>
            </div>
        </div>
    `;
    document.body.insertAdjacentHTML('beforeend', html);
}

window.addVariableProductWithVariant = function(productId, variantId) {
    const presetSerial = pendingScanSerial;
    pendingScanSerial = '';
    const p = selectedProducts.find(x => x.id === productId && x.is_variable && parseInt(x.variant_id, 10) === parseInt(variantId, 10));
    const source = (window.__lastSearchedProducts || []).find(x => parseInt(x.id, 10) === parseInt(productId, 10));
    const product = source || products.find(x => parseInt(x.id, 10) === parseInt(productId, 10));
    if (!product) return;
    const hasST = !!product.has_serial_tracking;
    const variant = (product.variants || []).find(x => parseInt(x.id, 10) === parseInt(variantId, 10));
    if (!variant) return;
    if (p) {
        if (presetSerial) {
            const already = splitSerialTokens(p.serial_imei);
            if (already.includes(presetSerial)) {
                (window.showAlert || alert)('Serial/IMEI "' + presetSerial + '" is already on this order.', 'warning');
                closeSalesVariantModal();
                return;
            }
            p.serial_imei = already.concat([presetSerial]).join(', ');
            p.quantity = already.length + 1;
        } else {
            p.quantity = Math.max(1, Math.round(parseFloat(p.quantity) || 0) + 1);
        }
        updateProductsTable();
        closeSalesVariantModal();
        return;
    }
    const targetVariantPrice = resolveProductTargetPrice(product, variant);
    selectedProducts.push(ensureLineProductShape({
            lineId: newLineId(),
            id: product.id,
        variant_id: parseInt(variant.id, 10),
            is_variable: true,
            variants: product.variants,
            name: product.name,
            sku: variant.sku || product.sku || '',
            barcode: product.barcode || '',
            custom_field: product.custom_field || '',
            unit: product.unit || '',
        selling_price: parseFloat(variant.price) || parseFloat(product.selling_price) || 0,
        wholesale_selling_price: parseFloat(variant.wholesale_price) || parseFloat(product.wholesale_selling_price) || 0,
        current_stock: parseFloat(variant.stock_quantity) || 0,
            quantity: 1,
        unit_price: targetVariantPrice,
        isPriceManual: false,
        unit_cost: (variant.cost != null && variant.cost !== '' && !isNaN(parseFloat(variant.cost)))
            ? parseFloat(variant.cost)
            : (parseFloat(product.cost_price) || 0),
            discount_rate: 0,
            serial_imei: presetSerial,
            has_serial_tracking: hasST
        }));
        updateProductsTable();
        const added = selectedProducts[selectedProducts.length - 1];
        if (added && !presetSerial) fetchAndFillSerial(added);
    closeSalesVariantModal();
};

window.closeSalesVariantModal = function() {
    pendingScanSerial = '';
    const modal = document.getElementById('salesVariantModal');
    if (modal) modal.remove();
};

window.onLineVariantChange = function(lineId, variantId) {
    const p = selectedProducts.find(x => x.lineId === lineId);
    if (!p || !p.is_variable) return;
    const vid = parseInt(variantId, 10) || null;
    p.variant_id = vid && vid > 0 ? vid : null;
    const v = (p.variants || []).find(x => parseInt(x.id, 10) === p.variant_id);
    if (v) {
        p.unit_price = resolveProductTargetPrice(p, v);
        p.selling_price = parseFloat(v.price) || p.selling_price;
        p.wholesale_selling_price = parseFloat(v.wholesale_price) || parseFloat(p.wholesale_selling_price) || 0;
        p.unit_cost = (v.cost != null && v.cost !== '' && !isNaN(parseFloat(v.cost)))
            ? parseFloat(v.cost)
            : 0;
        p.current_stock = parseFloat(v.stock_quantity) || 0;
        if (v.sku) p.sku = v.sku;
    }
    updateProductsTable();
};
window.updateProductVariant = window.onLineVariantChange;

// Product search functionality
window.clearProductSearch = function() {
    const searchInput = document.getElementById('productSearch');
    const clearBtn = document.getElementById('clearProductSearchBtn');
    const resultsDiv = document.getElementById('productSearchResults');
    if (searchInput) {
        searchInput.value = '';
        searchInput.focus();
    }
    if (clearBtn) clearBtn.classList.add('hidden');
    if (resultsDiv) resultsDiv.classList.add('hidden');
};

window.handleManualProductSearchOrAdd = async function() {
    const searchInput = document.getElementById('productSearch');
    const resultsDiv = document.getElementById('productSearchResults');
    if (!searchInput) return;
    const searchTerm = searchInput.value.trim();
    if (!searchTerm) {
        showProductAutoSuggestions();
        searchInput.focus();
        return;
    }
    const warehouseId = document.getElementById('warehouse_id')?.value;
    if (searchTerm && await lookupAndAddByCode(searchTerm)) {
        searchInput.value = '';
        const clearBtn = document.getElementById('clearProductSearchBtn');
        if (clearBtn) clearBtn.classList.add('hidden');
        if (resultsDiv) resultsDiv.classList.add('hidden');
        return;
    }
    let url = `{{ route('sales-orders.search-products') }}?search=${encodeURIComponent(searchTerm)}&limit=10`;
    if (warehouseId) url += `&warehouse_id=${warehouseId}`;
    try {
        const response = await fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '' },
            credentials: 'same-origin'
        });
        if (!response.ok) throw new Error('Search failed');
        const result = await response.json();
        const products = result.success ? result.data : [];
        if (products.length === 0) {
            resultsDiv.innerHTML = '<div class="p-4 text-center text-gray-500">No product found</div>';
            resultsDiv.classList.remove('hidden');
            return;
        }
        if (products.length === 1) {
            const p = products[0];
            addProductFromSearch(p);
            searchInput.value = '';
            const clearBtn = document.getElementById('clearProductSearchBtn');
            if (clearBtn) clearBtn.classList.add('hidden');
            resultsDiv.classList.add('hidden');
            return;
        }
        renderProductResults(products);
        resultsDiv.classList.remove('hidden');
    } catch (err) {
        console.error(err);
        resultsDiv.innerHTML = '<div class="p-4 text-center text-red-500">Error searching products</div>';
        resultsDiv.classList.remove('hidden');
    }
};

function initializeProductSearch() {
    const searchInput = document.getElementById('productSearch');
    if (!searchInput) return;
    
    // Show suggestions on focus (including when empty)
    searchInput.addEventListener('focus', function() {
        const searchTerm = this.value.trim();
        const clearBtn = document.getElementById('clearProductSearchBtn');
        if (clearBtn) {
            if (searchTerm.length > 0) clearBtn.classList.remove('hidden');
            else clearBtn.classList.add('hidden');
        }
        if (searchTerm.length >= 1) {
            searchProducts(searchTerm);
        } else {
            showProductAutoSuggestions();
        }
    });
    
    // Search on input (from 1 character for barcode)
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.trim();
        const clearBtn = document.getElementById('clearProductSearchBtn');
        if (clearBtn) {
            if (searchTerm.length > 0) clearBtn.classList.remove('hidden');
            else clearBtn.classList.add('hidden');
        }
        if (searchTerm.length >= 1) {
            clearTimeout(productSearchTimeout);
            productSearchTimeout = setTimeout(() => {
                searchProducts(searchTerm);
            }, 300);
        } else if (searchTerm.length === 0) {
            showProductAutoSuggestions();
        }
    });
    
    // Enter: resolve an exact code (Serial/IMEI, batch, barcode, SKU) first, else add single result or show dropdown
    searchInput.addEventListener('keydown', async function(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        await handleManualProductSearchOrAdd();
    });
    
    // Close search results when clicking outside
    document.addEventListener('click', function(e) {
        const searchDiv = document.getElementById('productSearchResults');
        const searchInput = document.getElementById('productSearch');
        const searchContainer = searchInput?.closest('.relative');
        
        if (searchDiv && searchInput && searchContainer && !searchContainer.contains(e.target)) {
            searchDiv.classList.add('hidden');
        }
    });
}

/**
 * Resolve an exact code — Serial/IMEI, batch number, barcode or SKU — and add it to the order.
 * Returns true when the code was handled (added, rejected, or a picker was shown), false when
 * it is not a code and the caller should fall back to the normal product search.
 */
async function lookupAndAddByCode(code, productId) {
    const warehouseId = document.getElementById('warehouse_id')?.value;
    let url = `{{ route('sales-orders.lookup-product-by-code') }}?code=${encodeURIComponent(code)}`;
    if (warehouseId) url += `&warehouse_id=${encodeURIComponent(warehouseId)}`;
    if (productId) url += `&product_id=${encodeURIComponent(productId)}`;

    try {
        const response = await fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        const result = await response.json();

        if (response.status === 409 && result.data && Array.isArray(result.data.candidates)) {
            showBatchProductPicker(result.data.batch_number, result.data.candidates);
            return true;
        }
        // Serial/batch found but not sellable (sold, wrong warehouse, batch empty) — stop here.
        if (response.status === 422) {
            (window.showAlert || alert)(result.message || 'This code cannot be sold.', 'warning');
            return true;
        }
        if (result.success && result.data) {
            // Variable products open the variant picker, which resolves the product from this cache.
            window.__lastSearchedProducts = [result.data];
            addProductFromSearch(result.data);
            return true;
        }
    } catch (err) {
        console.error('Code lookup failed:', err);
    }
    return false;
}

/** Same batch number on more than one product — let the user pick which one to sell. */
function showBatchProductPicker(batchNumber, candidates) {
    const existingModal = document.getElementById('batchProductPickerModal');
    if (existingModal) existingModal.remove();

    const itemsHtml = candidates.map(function(c) {
        return `
            <button type="button" class="w-full text-left border border-slate-200 rounded-xl p-3.5 transition-all hover:border-orange-400 hover:bg-orange-50/60 shadow-2xs group"
                onclick="pickBatchProduct('${String(batchNumber).replace(/'/g, "\\'")}', ${c.product_id})">
                <div class="flex items-center justify-between">
                    <div class="font-bold text-slate-900 group-hover:text-orange-600 transition-colors">${escapeHtmlLineItem(c.name || '')}</div>
                    <div class="text-xs font-mono font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md">In batch: ${parseFloat(c.quantity || 0).toFixed(2)}</div>
                </div>
                ${c.sku ? `<div class="text-2xs text-slate-500 font-mono mt-1">SKU: ${escapeHtmlLineItem(c.sku)}</div>` : ''}
            </button>
        `;
    }).join('');

    document.body.insertAdjacentHTML('beforeend', `
        <div id="batchProductPickerModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center border border-sky-100 shadow-2xs">
                            <i class="fas fa-layer-group text-xs"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900">Batch ${escapeHtmlLineItem(String(batchNumber))} — Select Product</h3>
                    </div>
                    <button type="button" onclick="closeBatchProductPicker()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-white transition-colors"><i class="fas fa-times text-xs"></i></button>
                </div>
                <div class="p-5 space-y-2.5 max-h-[70vh] overflow-y-auto">${itemsHtml}</div>
            </div>
        </div>
    `);
}

window.pickBatchProduct = async function(batchNumber, productId) {
    closeBatchProductPicker();
    await lookupAndAddByCode(batchNumber, productId);
};

window.closeBatchProductPicker = function() {
    const modal = document.getElementById('batchProductPickerModal');
    if (modal) modal.remove();
};

async function searchProducts(searchTerm) {
    const resultsDiv = document.getElementById('productSearchResults');
    const warehouseId = document.getElementById('warehouse_id')?.value;
    
    try {
        let url = `{{ route('sales-orders.search-products') }}?search=${encodeURIComponent(searchTerm)}&limit=10`;
        if (warehouseId) {
            url += `&warehouse_id=${warehouseId}`;
        }
        
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            credentials: 'same-origin'
        });

        if (!response.ok) {
            throw new Error('Search failed');
        }

        const result = await response.json();
        const products = result.success ? result.data : [];
        window.__lastSearchedProducts = products;

        if (products.length === 0) {
            resultsDiv.innerHTML = '<div class="p-4 text-center text-xs text-slate-500 font-medium">No products found</div>';
            resultsDiv.classList.remove('hidden');
            return;
        }
        renderProductResults(products);
        resultsDiv.classList.remove('hidden');
    } catch (error) {
        console.error('Error searching products:', error);
        resultsDiv.innerHTML = '<div class="p-4 text-center text-xs text-rose-500 font-medium">Error searching products</div>';
        resultsDiv.classList.remove('hidden');
    }
}

function renderProductResults(products) {
    const resultsDiv = document.getElementById('productSearchResults');
    let html = '<div class="py-1">';
    html += '<div class="px-4 py-2 text-3xs font-extrabold text-slate-500 uppercase tracking-wider bg-slate-50/80 border-b border-slate-100 flex items-center justify-between"><span>Catalog Suggestions</span><span>Click to Add</span></div>';
    products.forEach((product, idx) => {
        const inCart = selectedProducts.filter(p => p.id === product.id).length;
        const cartHint = inCart > 0 ? ' <span class="text-orange-600 font-semibold text-3xs bg-orange-50 px-1.5 py-0.5 rounded border border-orange-200">In Cart (' + inCart + ')</span>' : '';
        const sellingPrice = parseFloat(product.selling_price) || 0;
        const currentStock = parseFloat(product.current_stock) || 0;
        const hasST = !!product.has_serial_tracking;
        const availCount = parseInt(product.available_serial_count, 10) || 0;
        const varHint = product.is_variable && product.variants && product.variants.length ? ' <span class="text-indigo-600 font-bold text-3xs bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-200">Variants</span>' : '';
        const bundleHint = product.is_composite ? ' <span class="text-amber-700 font-bold text-3xs bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200">Bundle</span>' : '';
        // Rows matched by Serial/IMEI or batch show which unit will be added.
        let codeHint = '';
        if (product.match_type === 'serial' && product.serial_imei) {
            codeHint = ' <span class="text-emerald-700 font-bold text-3xs font-mono bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">Serial: ' + escapeHtmlLineItem(product.serial_imei) + '</span>';
        } else if (product.match_type === 'batch' && product.batch_number) {
            codeHint = ' <span class="text-sky-700 font-bold text-3xs font-mono bg-sky-50 px-1.5 py-0.5 rounded border border-sky-200">Batch: ' + escapeHtmlLineItem(product.batch_number) + '</span>';
        }
        html += `
            <div class="product-search-row px-4 py-2.5 hover:bg-orange-50/70 cursor-pointer border-b border-slate-100 last:border-0 transition-colors" data-idx="${idx}">
                <div class="font-bold text-xs sm:text-sm text-slate-900 flex items-center flex-wrap gap-1.5">
                    <span>${escapeHtmlLineItem(product.name)}</span>
                    ${product.custom_field ? '<span class="bg-slate-100 text-slate-700 text-3xs font-semibold px-2 py-0.5 rounded-md border border-slate-200">' + escapeHtmlLineItem(product.custom_field) + '</span>' : ''}
                    ${cartHint}${varHint}${bundleHint}${codeHint}
                </div>
                <div class="text-2xs text-slate-500 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 mt-0.5 font-mono">
                    ${product.sku ? '<span>SKU: ' + escapeHtmlLineItem(product.sku) + '</span>' : ''}
                    ${product.barcode ? '<span>| Barcode: ' + escapeHtmlLineItem(product.barcode) + '</span>' : ''}
                    ${currentStock > 0 ? '<span class="text-slate-700 font-semibold">| Stock: ' + currentStock.toFixed(2) + '</span>' : (window.allowBackorders ? '<span class="text-amber-600 font-semibold">| Stock: 0 (Backorder)</span>' : '<span class="text-rose-600 font-semibold">| Out of Stock</span>')}
                    ${hasST ? (availCount > 0 ? '<span class="text-emerald-600 font-semibold">| Serials: ' + availCount + '</span>' : (window.allowBackorders ? '<span class="text-amber-600 font-semibold">| Serials: 0 (Backorder)</span>' : '<span class="text-rose-600 font-semibold">| Serials: 0</span>')) : ''}
                    ${sellingPrice > 0 ? '<span class="text-orange-600 font-bold">| ' + sellingPrice.toFixed(2) + ' ' + (window.storeCurrency || 'BDT') + '</span>' : ''}
                </div>
            </div>
        `;
    });
    html += '</div>';
    resultsDiv.innerHTML = html;
    resultsDiv.querySelectorAll('.product-search-row').forEach((el) => {
        const idx = parseInt(el.getAttribute('data-idx'), 10);
        el.addEventListener('click', function() {
            if (isNaN(idx) || !products[idx]) return;
            const row = products[idx];
            // A batch row must go back through the lookup so the unit is picked out of that
            // batch by the product's FIFO/LIFO method rather than autofilled from general stock.
            if (row.match_type === 'batch' && row.batch_number) {
                const searchInput = document.getElementById('productSearch');
                if (searchInput) searchInput.value = '';
                resultsDiv.classList.add('hidden');
                lookupAndAddByCode(row.batch_number, row.id);
                return;
            }
            addProductFromSearch(row);
        });
    });
}

async function showProductAutoSuggestions() {
    const resultsDiv = document.getElementById('productSearchResults');
    const warehouseId = document.getElementById('warehouse_id')?.value;
    
    try {
        let url = `{{ route('sales-orders.search-products') }}?search=&limit=20`;
        if (warehouseId) {
            url += `&warehouse_id=${warehouseId}`;
        }
        
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            credentials: 'same-origin'
        });

        if (!response.ok) {
            throw new Error('Failed to load suggestions');
        }

        const result = await response.json();
        const products = result.success ? result.data : [];
        window.__lastSearchedProducts = products;

        if (products.length === 0) {
            resultsDiv.innerHTML = '<div class="p-4 text-center text-gray-500">No products available</div>';
            resultsDiv.classList.remove('hidden');
            return;
        }

        renderProductResults(products);
        resultsDiv.classList.remove('hidden');
    } catch (error) {
        console.error('Error loading suggestions:', error);
    }
}

let serialFetchDebounceTimers = {};
let batchSyncDebounceTimers = {};
let pendingSerialFetches = {};
let pendingBatchSyncs = {};
let batchSyncAbortControllers = {};

function fetchAndFillSerial(product, isBackground = false) {
    ensureLineProductShape(product);
    const warehouseId = document.getElementById('warehouse_id')?.value;
    if (!warehouseId) {
        if (product.has_serial_tracking && !isBackground) (window.showAlert || alert)('Please select a warehouse first.', 'warning');
        return Promise.resolve();
    }
    const qty = Math.max(1, Math.min(100000, Math.round(parseFloat(product.quantity) || 1)));
    const own = splitSerialTokens(product.serial_imei);
    if (own.length >= qty) {
        product.serial_imei = own.slice(0, qty).join(', ');
        const textareaEl = document.getElementById(`serial-imei-${product.lineId}`);
        if (textareaEl) {
            textareaEl.value = product.serial_imei.replace(/,\s*/g, '\n');
            textareaEl.rows = Math.min(Math.max(qty, 2), 4);
        } else {
            updateProductsTable();
        }
        updateSummary();
        return Promise.resolve();
    }

    if (pendingSerialFetches[product.lineId]) {
        return pendingSerialFetches[product.lineId];
    }
    
    // Serials from OTHER cart lines that must not be picked
    const otherCartSerials = selectedProducts
        .filter(p => p.lineId !== product.lineId && (p.serial_imei || '').trim())
        .flatMap(p => splitSerialTokens(p.serial_imei));

    const fetchPromise = fetch(`{{ route('sales-orders.available-serials') }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
        body: JSON.stringify({
            product_id: product.id,
            warehouse_id: parseInt(warehouseId, 10),
            limit: qty,
            exclude: otherCartSerials,
        })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success || !data.data) return;
        const serials = data.data.serials || [];
        if (product.has_serial_tracking && serials.length === 0) {
            if (!window.allowBackorders) {
                if (!isBackground) {
                    (window.showAlert || alert)('No Serial/IMEI available in this warehouse for this product. Stock out.', 'warning');
                }
                if (!isSubmittingSalesOrder) {
                    selectedProducts = selectedProducts.filter(p => p.lineId !== product.lineId);
                    updateProductsTable();
                }
                return;
            }
            product.serial_imei = '';
        } else if (serials.length > 0 && serials.length < qty) {
            if (!window.allowBackorders) {
                if (!isBackground) {
                    (window.showAlert || alert)(`Only ${serials.length} serial(s) available in this warehouse. Quantity adjusted.`, 'warning');
                }
                if (!isSubmittingSalesOrder) {
                    product.quantity = serials.length;
                    const qtyInputEl = document.getElementById(`input-qty-${product.lineId}`);
                    if (qtyInputEl) qtyInputEl.value = serials.length;
                }
            }
        }
        product.serial_imei = serials.join(', ');
        if (data.data.unit_cost != null && !isNaN(parseFloat(data.data.unit_cost))) {
            product.unit_cost = parseFloat(data.data.unit_cost);
        }
        const textareaEl = document.getElementById(`serial-imei-${product.lineId}`);
        if (textareaEl) {
            textareaEl.value = product.serial_imei.replace(/,\s*/g, '\n');
            textareaEl.rows = Math.min(Math.max(serials.length, 2), 4);
        }
        updateProductsTable();
        updateSummary();
    })
    .catch((err) => {
        console.error('Failed to fetch available serials:', err);
    })
    .finally(() => {
        delete pendingSerialFetches[product.lineId];
    });

    pendingSerialFetches[product.lineId] = fetchPromise;
    return fetchPromise;
}

async function flushAndAwaitPendingSerials() {
    // 1. Flush any pending serial debounce timers immediately
    const debounceLineIds = Object.keys(serialFetchDebounceTimers);
    debounceLineIds.forEach(lineId => {
        if (serialFetchDebounceTimers[lineId]) {
            clearTimeout(serialFetchDebounceTimers[lineId]);
            delete serialFetchDebounceTimers[lineId];
            const p = selectedProducts.find(item => item.lineId === lineId);
            if (p && p.has_serial_tracking && typeof p.quantity === 'number' && p.quantity >= 1) {
                fetchAndFillSerial(p, true);
            }
        }
    });

    // 2. Clear any pending batch debounce timers (do NOT re-sync or re-split batches during order submit!)
    const batchDebounceLineIds = Object.keys(batchSyncDebounceTimers);
    batchDebounceLineIds.forEach(lineId => {
        if (batchSyncDebounceTimers[lineId]) {
            clearTimeout(batchSyncDebounceTimers[lineId]);
            delete batchSyncDebounceTimers[lineId];
        }
    });

    // 3. Wait for any currently active in-flight fetch promises
    const activePromises = [...Object.values(pendingSerialFetches), ...Object.values(pendingBatchSyncs)];
    if (activePromises.length > 0) {
        await Promise.allSettled(activePromises);
    }

    // 4. Auto-resolve missing serials: check if any serial-tracked products still lack serials
    const missingSerialProducts = selectedProducts.filter(p => {
        if (!p.has_serial_tracking) return false;
        const qty = Math.max(0, Math.round(parseFloat(p.quantity) || 0));
        const serialTokens = splitSerialTokens(p.serial_imei);
        return serialTokens.length < qty;
    });

    if (missingSerialProducts.length > 0) {
        await Promise.allSettled(missingSerialProducts.map(p => {
            return fetchAndFillSerial(p, true);
        }));
    }
}

let isReRenderingTable = false;

async function syncBatchAllocation(product, isSilent = false) {
    ensureLineProductShape(product);
    const warehouseId = document.getElementById('warehouse_id')?.value;
    if (!warehouseId) return Promise.resolve();

    // Guard 1: Never perform batch re-sync during form submission
    if (isSubmittingSalesOrder) {
        return Promise.resolve();
    }

    // Guard 2: Child rows generated from price splits must not trigger independent re-splitting
    if (product.splitParentId) {
        return Promise.resolve();
    }

    if (batchSyncAbortControllers[product.lineId]) {
        try {
            batchSyncAbortControllers[product.lineId].abort();
        } catch (e) {}
    }
    const abortController = new AbortController();
    batchSyncAbortControllers[product.lineId] = abortController;

    const qty = Math.max(1, Math.round(parseFloat(product.splitGroupTotalQty || product.quantity) || 1));
    
    // Serials from OTHER cart lines that must not be picked
    const otherCartSerials = selectedProducts
        .filter(p => p.lineId !== product.lineId && p.splitParentId !== product.lineId && p.splitGroupId !== product.splitGroupId && (p.serial_imei || '').trim())
        .flatMap(p => splitSerialTokens(p.serial_imei));

    let url = `{{ route('sales-orders.preview-batches') }}?product_id=${product.id}&warehouse_id=${warehouseId}&quantity=${qty}&exclude=${encodeURIComponent(otherCartSerials.join(','))}`;
    if (product.variant_id) {
        url += `&variant_id=${encodeURIComponent(product.variant_id)}`;
    }

    const fetchPromise = fetch(url, {
        signal: abortController.signal,
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(r => r.json())
        .then(data => {
            if (!data.success || !data.data || !Array.isArray(data.data.allocations)) return;

            const allocations = data.data.allocations;
            const hasST = !!(product.has_serial_tracking || data.data.has_serial_tracking);
            product.has_serial_tracking = hasST;

            // If product has no batch allocations in this warehouse
            if (allocations.length === 0) {
                if (hasST) {
                    return fetchAndFillSerial(product, true);
                }
                const badgeEl = document.getElementById('batch-preview-' + product.lineId);
                if (badgeEl) badgeEl.textContent = '—';
                return;
            }

            // Group allocations by effective Unit Price
            // Rule: Same product batch with same Unit Price => 1 row. Different Unit Price => new row per price.
            const priceGroups = [];
            for (const alloc of allocations) {
                const allocPrice = (alloc.unit_price != null && parseFloat(alloc.unit_price) > 0)
                    ? parseFloat(alloc.unit_price)
                    : (parseFloat(product.selling_price) || 0);

                const effectivePrice = product.isPriceManual
                    ? (parseFloat(product.unit_price) || 0)
                    : allocPrice;

                let group = priceGroups.find(g => Math.abs(g.unit_price - effectivePrice) < 0.005);
                if (!group) {
                    group = {
                        unit_price: effectivePrice,
                        allocated_quantity: 0,
                        unit_cost: alloc.unit_cost > 0 ? parseFloat(alloc.unit_cost) : (parseFloat(product.unit_cost) || 0),
                        batch_numbers: [],
                        serials: [],
                    };
                    priceGroups.push(group);
                }
                group.allocated_quantity += (parseFloat(alloc.allocated_quantity) || 0);
                if (alloc.batch_number && !group.batch_numbers.includes(alloc.batch_number)) {
                    group.batch_numbers.push(alloc.batch_number);
                }
                if (alloc.serials && Array.isArray(alloc.serials)) {
                    group.serials.push(...alloc.serials);
                } else if (alloc.serial_imei) {
                    group.serials.push(...splitSerialTokens(alloc.serial_imei));
                }
            }

            // Case A: All allocations share the SAME unit price => single row!
            if (priceGroups.length <= 1) {
                const grp = priceGroups[0] || {
                    unit_price: product.unit_price,
                    unit_cost: product.unit_cost,
                    allocated_quantity: allocations[0]?.allocated_quantity || qty,
                    batch_numbers: [allocations[0]?.batch_number].filter(Boolean),
                    serials: []
                };

                product.batch_number = grp.batch_numbers.join(', ');
                product.batch_numbers = grp.batch_numbers;

                const totalAllocated = grp.allocated_quantity;
                const unallocatedRemainder = (window.allowBackorders && qty > totalAllocated) ? (qty - totalAllocated) : 0;
                if (!window.allowBackorders) {
                    product.quantity = grp.allocated_quantity;
                } else {
                    product.quantity = grp.allocated_quantity + unallocatedRemainder;
                }

                if (grp.unit_cost > 0) product.unit_cost = grp.unit_cost;
                if (grp.unit_price > 0 && !product.isPriceManual) product.unit_price = grp.unit_price;

                if (hasST) {
                    if (grp.serials.length > 0) {
                        product.serial_imei = grp.serials.join(', ');
                    }
                }

                // Clean up any previously split sibling rows for this parent
                if (product.splitGroupId) {
                    selectedProducts = selectedProducts.filter(p => p.lineId === product.lineId || p.splitParentId !== product.lineId);
                    delete product.splitGroupId;
                    delete product.splitGroupTotalQty;
                }

                updateProductsTable();
                updateSummary();
                return;
            }

            // Case B: Allocations have DIFFERENT unit prices => primary row + new row for each distinct unit price!
            product.splitGroupId = product.splitGroupId || ('grp_' + product.lineId);
            product.splitGroupTotalQty = qty;

            // Clean up previously split sibling rows
            selectedProducts = selectedProducts.filter(p => p.lineId === product.lineId || p.splitParentId !== product.lineId);

            // Primary row gets priceGroups[0]
            const primaryGroup = priceGroups[0];
            product.batch_number = primaryGroup.batch_numbers.join(', ');
            product.batch_numbers = primaryGroup.batch_numbers;
            const totalAllocatedAll = priceGroups.reduce((sum, g) => sum + (parseFloat(g.allocated_quantity) || 0), 0);
            const unallocatedRemainder = (window.allowBackorders && qty > totalAllocatedAll) ? (qty - totalAllocatedAll) : 0;
            product.quantity = primaryGroup.allocated_quantity + unallocatedRemainder;
            if (primaryGroup.unit_cost > 0) product.unit_cost = primaryGroup.unit_cost;
            if (primaryGroup.unit_price > 0 && !product.isPriceManual) product.unit_price = primaryGroup.unit_price;

            if (hasST && primaryGroup.serials.length > 0) {
                product.serial_imei = primaryGroup.serials.join(', ');
            }

            const currentIndex = selectedProducts.findIndex(p => p.lineId === product.lineId);
            const newRows = [];
            for (let i = 1; i < priceGroups.length; i++) {
                const grp = priceGroups[i];
                const newRow = ensureLineProductShape({
                    lineId: newLineId(),
                    splitParentId: product.lineId,
                    splitGroupId: product.splitGroupId,
                    id: product.id,
                    variant_id: product.variant_id,
                    is_variable: product.is_variable,
                    variants: product.variants,
                    name: product.name,
                    sku: product.sku,
                    barcode: product.barcode,
                    custom_field: product.custom_field,
                    unit: product.unit,
                    selling_price: product.selling_price,
                    wholesale_selling_price: product.wholesale_selling_price,
                    current_stock: product.current_stock,
                    quantity: grp.allocated_quantity,
                    unit_price: grp.unit_price,
                    isPriceManual: product.isPriceManual === true,
                    unit_cost: grp.unit_cost > 0 ? grp.unit_cost : product.unit_cost,
                    discount_rate: product.discount_rate,
                    batch_number: grp.batch_numbers.join(', '),
                    batch_numbers: grp.batch_numbers,
                    has_serial_tracking: hasST,
                    serial_imei: grp.serials.join(', '),
                });
                newRows.push(newRow);
            }

            if (newRows.length > 0) {
                selectedProducts.splice(currentIndex + 1, 0, ...newRows);
                if (!isSilent && window.showAlert) {
                    window.showAlert(`Quantity (${qty}) was split into ${priceGroups.length} rows because batches have different unit prices.`, 'info');
                }
            }

            updateProductsTable();
            updateSummary();
        })
        .catch(e => {
            if (e && e.name === 'AbortError') return;
            console.error('Batch allocation error:', e);
        })
        .finally(() => {
            if (batchSyncAbortControllers[product.lineId] === abortController) {
                delete batchSyncAbortControllers[product.lineId];
            }
            if (pendingBatchSyncs[product.lineId] === fetchPromise) {
                delete pendingBatchSyncs[product.lineId];
            }
        });

    pendingBatchSyncs[product.lineId] = fetchPromise;
    return fetchPromise;
}

/** @deprecated use addProductFromSearch — kept for any legacy callers */
window.addOrIncrementProduct = function(id, name, sku, barcode, sellingPrice, currentStock, hasSerialTracking, availableSerialCount, unit) {
    addProductFromSearch({
        id, name, sku, barcode,
        selling_price: sellingPrice,
        current_stock: currentStock,
        has_serial_tracking: hasSerialTracking,
        available_serial_count: availableSerialCount,
        unit: unit || '',
        is_variable: false,
        variants: [],
    });
};

window.removeProduct = function(lineId) {
    const target = selectedProducts.find(p => p.lineId === lineId);
    if (target && target.splitParentId) {
        const parent = selectedProducts.find(p => p.lineId === target.splitParentId);
        if (parent) {
            delete parent.splitGroupId;
            delete parent.splitGroupTotalQty;
        }
    }
    selectedProducts = selectedProducts.filter(p => p.lineId !== lineId && p.splitParentId !== lineId);
    updateProductsTable();
};

function countSerialImeiEntries(str) {
    if (str == null || String(str).trim() === '') return 0;
    const parts = String(str).split(/[\r\n,]+/).map(function(s) { return s.trim(); }).filter(Boolean);
    return parts.length;
}

function updateRowQuantityAndTotal(product) {
    updateProductsTable();
}

function maybeMergeMatchingPriceRows(targetProduct) {
    if (!targetProduct) return false;
    const targetPrice = parseFloat(targetProduct.unit_price) || 0;
    const targetPid = parseInt(targetProduct.id, 10);
    const targetVid = targetProduct.variant_id ? parseInt(targetProduct.variant_id, 10) : null;

    // Find other rows of the SAME product & SAME variant that have the SAME unit price
    const matchingRows = selectedProducts.filter(p => {
        if (p.lineId === targetProduct.lineId) return false;
        const pPid = parseInt(p.id, 10);
        const pVid = p.variant_id ? parseInt(p.variant_id, 10) : null;
        if (pPid !== targetPid || pVid !== targetVid) return false;
        const pPrice = parseFloat(p.unit_price) || 0;
        return Math.abs(pPrice - targetPrice) < 0.005;
    });

    if (matchingRows.length === 0) return false;

    let mergedQuantity = parseFloat(targetProduct.quantity) || 0;
    let totalCostWeighted = (parseFloat(targetProduct.quantity) || 0) * (parseFloat(targetProduct.unit_cost) || 0);

    // Merge batches
    const allBatches = [];
    const addBatches = (bArr, bStr) => {
        if (Array.isArray(bArr) && bArr.length > 0) {
            bArr.forEach(b => {
                const s = String(b || '').trim();
                if (s && !allBatches.includes(s)) allBatches.push(s);
            });
        } else if (bStr) {
            String(bStr).split(/,\s*/).forEach(b => {
                const s = b.trim();
                if (s && !allBatches.includes(s)) allBatches.push(s);
            });
        }
    };
    addBatches(targetProduct.batch_numbers, targetProduct.batch_number);

    // Merge serials
    const allSerials = splitSerialTokens(targetProduct.serial_imei);

    matchingRows.forEach(row => {
        const rowQty = parseFloat(row.quantity) || 0;
        mergedQuantity += rowQty;
        totalCostWeighted += rowQty * (parseFloat(row.unit_cost) || 0);

        addBatches(row.batch_numbers, row.batch_number);

        const rowSerials = splitSerialTokens(row.serial_imei);
        rowSerials.forEach(s => {
            if (s && !allSerials.includes(s)) allSerials.push(s);
        });
    });

    targetProduct.quantity = Math.max(1, Math.round(mergedQuantity));
    targetProduct.unit_cost = mergedQuantity > 0 ? (totalCostWeighted / mergedQuantity) : targetProduct.unit_cost;
    targetProduct.batch_numbers = allBatches;
    targetProduct.batch_number = allBatches.join(', ');
    if (targetProduct.has_serial_tracking && allSerials.length > 0) {
        targetProduct.serial_imei = allSerials.join(', ');
    }

    // Clean up split tracking flags since rows are now unified into 1 row
    delete targetProduct.splitParentId;
    delete targetProduct.splitGroupId;
    delete targetProduct.splitGroupTotalQty;

    const matchingLineIds = matchingRows.map(r => r.lineId);
    selectedProducts = selectedProducts.filter(p => !matchingLineIds.includes(p.lineId));

    updateProductsTable();
    updateSummary();

    if (typeof window.showAlert === 'function') {
        window.showAlert(`Merged ${matchingRows.length + 1} rows for "${targetProduct.name}" into 1 row (${targetProduct.quantity} total quantity) as Unit Prices are identical.`, 'info');
    }
    return true;
}

window.updateProductField = function(lineId, field, value, isCommit = false, inputEl = null) {
    if (isReRenderingTable) {
        return;
    }
    if (inputEl && inputEl.isConnected === false) {
        return;
    }
    const product = selectedProducts.find(p => p.lineId === lineId);
    if (!product) return;

    if (field === 'quantity') {
        const val = parseFloat(value);
        const parsedQty = isNaN(val) || val < 1 ? (isCommit ? 1 : '') : Math.round(val);
        const qtyChanged = (product.quantity !== parsedQty);
        product.quantity = parsedQty;

        // If this row is the parent of a split group, record user-requested total qty
        if (product.splitGroupId && !product.splitParentId && typeof parsedQty === 'number' && parsedQty >= 1) {
            product.splitGroupTotalQty = parsedQty;
        }
        
        // Immediate visual trimming of serials if decreasing
        if (product.has_serial_tracking && typeof product.quantity === 'number' && product.quantity >= 1) {
            const own = splitSerialTokens(product.serial_imei);
            if (own.length > product.quantity) {
                product.serial_imei = own.slice(0, product.quantity).join(', ');
                const textareaEl = document.getElementById(`serial-imei-${product.lineId}`);
                if (textareaEl) {
                    textareaEl.value = product.serial_imei.replace(/,\s*/g, '\n');
                    textareaEl.rows = Math.min(Math.max(product.quantity, 2), 4);
                }
            }
        }

        // Debounced or committed fetch / allocation only when quantity actually changed
        if (serialFetchDebounceTimers[lineId]) clearTimeout(serialFetchDebounceTimers[lineId]);
        if (batchSyncDebounceTimers[lineId]) clearTimeout(batchSyncDebounceTimers[lineId]);

        if (isCommit) {
            if (product.quantity === '' || product.quantity < 1) product.quantity = 1;
            if (qtyChanged && !product.splitParentId && !isSubmittingSalesOrder) {
                syncBatchAllocation(product);
            }
        } else {
            if (qtyChanged && !product.splitParentId && !isSubmittingSalesOrder) {
                batchSyncDebounceTimers[lineId] = setTimeout(() => {
                    if (typeof product.quantity === 'number' && product.quantity >= 1 && !isSubmittingSalesOrder) {
                        syncBatchAllocation(product);
                    }
                }, 400);
            }
        }
    } else if (field === 'unit_price') {
        const val = parseFloat(value);
        product.unit_price = isNaN(val) || val < 0 ? 0 : val;
        product.isPriceManual = true;

        if (isCommit) {
            const merged = maybeMergeMatchingPriceRows(product);
            if (merged) {
                return;
            }
        }
    } else if (field === 'discount_rate') {
        const val = parseFloat(value);
        product.discount_rate = isNaN(val) || val < 0 ? 0 : Math.min(100, val);
    } else if (field === 'serial_imei') {
        const s = typeof value === 'string' ? value : (value || '');
        const parts = splitSerialTokens(s);
        product.serial_imei = parts.join(', ');
        const count = parts.length;
        if (count >= 1) {
            product.quantity = count;
        }
        updateRowQuantityAndTotal(product);
        return;
    }

    // Dynamic row calculation without wiping out input focus!
    const quantity = Math.max(1, Math.round(parseFloat(product.quantity) || 1));
    const unitPrice = parseFloat(product.unit_price) || 0;
    const unitCost = resolveLineUnitCost(product);
    product.unit_cost = unitCost;
    const discountRate = parseFloat(product.discount_rate) || 0;
    const subtotal = quantity * unitPrice;
    const discountAmount = (subtotal * discountRate) / 100;
    const total = subtotal - discountAmount;

    const lineTotalEl = document.getElementById(`line-total-${product.lineId}`);
    if (lineTotalEl) {
        lineTotalEl.textContent = total.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    }
    refreshRowProfitCell(product);

    // Update dynamic cost and margin badge on this row immediately
    const priceInputEl = document.getElementById(`input-price-${product.lineId}`);
    const costBadgeEl = document.getElementById(`badge-cost-${product.lineId}`);
    const isPriceBelowCost = unitCost > 0 && (unitPrice + 0.0001 < unitCost);
    const isPriceEqualCost = unitCost > 0 && Math.abs(unitPrice - unitCost) < 0.0001;

    if (priceInputEl) {
        priceInputEl.classList.remove(
            'border-rose-500', 'bg-rose-50', 'text-rose-800', 'focus:border-rose-600', 'focus:ring-rose-500',
            'border-amber-400', 'bg-amber-50/70', 'text-amber-900', 'focus:border-amber-500', 'focus:ring-amber-500',
            'border-gray-300', 'bg-white', 'text-gray-900', 'focus:border-orange-500', 'focus:ring-orange-500'
        );
        if (isPriceBelowCost) {
            if (window.allowSaleBelowCost) {
                priceInputEl.classList.add('border-amber-400', 'bg-amber-50/70', 'text-amber-900', 'focus:border-amber-500', 'focus:ring-amber-500');
            } else {
                priceInputEl.classList.add('border-rose-500', 'bg-rose-50', 'text-rose-800', 'focus:border-rose-600', 'focus:ring-rose-500');
            }
        } else if (isPriceEqualCost) {
            priceInputEl.classList.add('border-amber-400', 'bg-amber-50/70', 'text-amber-900', 'focus:border-amber-500', 'focus:ring-amber-500');
        } else {
            priceInputEl.classList.add('border-gray-300', 'bg-white', 'text-gray-900', 'focus:border-orange-500', 'focus:ring-orange-500');
        }
    }

    if (costBadgeEl) {
        if (isPriceBelowCost) {
            if (window.allowSaleBelowCost) {
                costBadgeEl.className = "text-3xs leading-none font-bold text-amber-800 bg-amber-50/90 px-1.5 py-0.5 rounded border border-amber-200/80 mt-1 inline-flex items-center gap-1 font-sans";
                costBadgeEl.innerHTML = `<i class="fas fa-triangle-exclamation text-amber-600 text-[9px]"></i> Below Cost (Allowed)`;
            } else {
                costBadgeEl.className = "text-3xs leading-none font-bold text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200/80 mt-1 inline-flex items-center justify-end gap-1 font-sans";
                costBadgeEl.innerHTML = `<i class="fas fa-circle-exclamation text-[9px]"></i> Below Minimum Price`;
            }
        } else if (isPriceEqualCost) {
            costBadgeEl.className = "text-3xs leading-none font-bold text-amber-800 bg-amber-50/90 px-1.5 py-0.5 rounded border border-amber-200/80 mt-1 inline-flex items-center gap-1 font-sans";
            costBadgeEl.innerHTML = `<i class="fas fa-circle-info text-amber-500 text-[9px]"></i> 0% Profit Margin`;
        } else {
            costBadgeEl.className = "hidden";
            costBadgeEl.innerHTML = "";
        }
    }

    const boBadgeEl = document.getElementById(`badge-bo-${product.lineId}`);
    if (boBadgeEl) {
        const curStockNum = parseFloat(product.current_stock);
        const avail = isNaN(curStockNum) ? 0 : Math.max(0, curStockNum);
        if (window.allowBackorders && quantity > avail) {
            const bo = quantity - avail;
            boBadgeEl.className = "text-3xs font-semibold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200 mt-1 inline-flex items-center gap-1";
            boBadgeEl.innerHTML = `<i class="fas fa-boxes-packing text-3xs text-amber-600"></i> Backorder: ${bo.toFixed(0)} pcs`;
        } else {
            boBadgeEl.className = "hidden";
            boBadgeEl.innerHTML = "";
        }
    }

    updateSummary();
    refreshDiscountMarginValidation();
};

function escapeHtmlLineItem(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

async function refreshLineItemsStockForWarehouse() {
    const warehouseId = document.getElementById('warehouse_id')?.value;
    if (!warehouseId || !selectedProducts.length) return;
    const productIds = selectedProducts.map(function(p) { return p.id; });
    try {
        const res = await fetch(@json(route('sales-orders.line-items-stock')), {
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
            var v = json.data[p.id];
            if (v !== undefined && v !== null) {
                if (p.is_variable) {
                    p.current_stock = parseFloat(v.current_stock) || 0;
                    if (Array.isArray(v.variants) && v.variants.length) {
                        p.variants = v.variants;
                        if (p.variant_id) {
                            const mv = v.variants.find(function(x) { return parseInt(x.id, 10) === parseInt(p.variant_id, 10); });
                            if (mv) {
                                p.current_stock = parseFloat(mv.stock_quantity) || 0;
                                if (!p.isPriceManual) {
                                    p.unit_price = parseFloat(mv.price) || p.unit_price;
                                }
                                if (mv.cost != null && mv.cost !== '' && !isNaN(parseFloat(mv.cost))) {
                                    p.unit_cost = parseFloat(mv.cost);
                                }
                            }
                        }
                    }
                } else {
                    p.current_stock = parseFloat(v.current_stock) || 0;
                }
            }
        });
    } catch (e) { /* ignore */ }
}

// Fetch batch numbers that would be consumed (FIFO/LIFO) for this product/warehouse/quantity — same as POS
async function fetchBatchesPreview(productId, quantity) {
    const warehouseId = document.getElementById('warehouse_id')?.value;
    if (!warehouseId) return { batch_numbers: [], allocations: [] };
    try {
        const res = await fetch(`{{ route('sales-orders.preview-batches') }}?product_id=${productId}&warehouse_id=${encodeURIComponent(warehouseId)}&quantity=${encodeURIComponent(quantity)}`, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (data.success && data.data) return data.data;
    } catch (e) { /* ignore */ }
    return { batch_numbers: [], allocations: [] };
}

function updateProductsTable() {
    const tbody = document.getElementById('productsTableBody');
    const noProductsRow = document.getElementById('noProductsRow');
    const activeEl = document.activeElement;
    const activeId = activeEl && activeEl.id ? activeEl.id : null;
    const activeSelectionStart = (activeEl && typeof activeEl.selectionStart === 'number') ? activeEl.selectionStart : null;
    const activeSelectionEnd = (activeEl && typeof activeEl.selectionEnd === 'number') ? activeEl.selectionEnd : null;
    
    const itemsCountBadge = document.getElementById('itemsCountBadge');
    if (selectedProducts.length === 0) {
        tbody.innerHTML = `
            <tr id="noProductsRow">
                <td colspan="${getProductsTableColspan()}" class="px-4 py-12 text-center text-slate-500">
                    <div class="w-14 h-14 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center mx-auto mb-3 text-slate-400 shadow-2xs">
                        <i class="fas fa-boxes-stacked text-2xl text-slate-400"></i>
                    </div>
                    <p class="font-bold text-slate-800 text-sm">No products added yet</p>
                    <p class="text-xs text-slate-400 mt-1">Search or scan items using the input bar above, or click Browse Products.</p>
                    <button type="button" onclick="showProductAutoSuggestions(); document.getElementById('productSearch').focus();" class="mt-3.5 inline-flex items-center px-4 py-2 text-xs font-bold text-orange-600 bg-orange-50/90 hover:bg-orange-100 border border-orange-200/80 rounded-xl transition-all shadow-2xs">
                        <i class="fas fa-magnifying-glass mr-1.5"></i> Browse Catalog
                    </button>
                </td>
            </tr>
        `;
        if (itemsCountBadge) itemsCountBadge.textContent = '0 items';
        updateSummary();
        return;
    }

    // Remove noProductsRow if it exists
    if (noProductsRow) {
        noProductsRow.remove();
    }
    
    let html = '';
    selectedProducts.forEach((product) => {
        ensureLineProductShape(product);
        const lineIdJs = String(product.lineId).replace(/'/g, "\\'");
        const quantity = Math.max(1, Math.round(parseFloat(product.quantity) || 0));
        product.quantity = quantity;
        const unitPrice = parseFloat(product.unit_price) || 0;
        const unitCost = resolveLineUnitCost(product);
        product.unit_cost = unitCost;
        const discountRate = parseFloat(product.discount_rate) || 0;
        const serialImei = (product.serial_imei != null ? product.serial_imei : '') + '';
        const serialParts = serialImei ? serialImei.split(/,\s*/).filter(Boolean) : [];
        const serialImeiForDisplay = serialParts.join('\n');
        const serialImeiEscaped = serialImeiForDisplay.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\n/g, '&#10;');
        const rows = Math.min(Math.max(serialParts.length, 2), 4);
        const hasSerialTracking = !!product.has_serial_tracking;

        const subtotal = quantity * unitPrice;
        const discountAmount = (subtotal * discountRate) / 100;
        const total = subtotal - discountAmount;

        const isPriceBelowCost = unitCost > 0 && (unitPrice + 0.0001 < unitCost);
        const isPriceEqualCost = unitCost > 0 && Math.abs(unitPrice - unitCost) < 0.0001;

        let priceInputClass = "w-20 sm:w-24 px-2.5 py-1.5 text-xs border rounded-xl text-right font-mono font-bold shadow-2xs transition-all ";
        let costMarginBadge = "";

        if (isPriceBelowCost) {
            if (window.allowSaleBelowCost) {
                priceInputClass += "border-amber-400 bg-amber-50/80 text-amber-950 focus:border-amber-500 focus:ring-amber-500/20";
                costMarginBadge = `<div id="badge-cost-${lineIdJs}" class="text-3xs leading-none font-bold text-amber-800 bg-amber-50/90 px-1.5 py-0.5 rounded border border-amber-200/80 mt-1 inline-flex items-center gap-1 font-sans" title="Selling below cost is permitted by store settings"><i class="fas fa-triangle-exclamation text-amber-600 text-[9px]"></i> Below Cost (Allowed)</div>`;
            } else {
                priceInputClass += "border-rose-500 bg-rose-50 text-rose-900 focus:border-rose-600 focus:ring-rose-500/20";
                costMarginBadge = `<div id="badge-cost-${lineIdJs}" class="text-3xs leading-none font-bold text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200/80 mt-1 inline-flex items-center justify-end gap-1 font-sans"><i class="fas fa-circle-exclamation text-[9px]"></i> Below Minimum Price</div>`;
            }
        } else if (isPriceEqualCost) {
            priceInputClass += "border-amber-400 bg-amber-50/80 text-amber-950 focus:border-amber-500 focus:ring-amber-500/20";
            costMarginBadge = `<div id="badge-cost-${lineIdJs}" class="text-3xs leading-none font-bold text-amber-800 bg-amber-50/90 px-1.5 py-0.5 rounded border border-amber-200/80 mt-1 inline-flex items-center gap-1 font-sans" title="Unit Price equals Unit Cost (0% Profit)"><i class="fas fa-circle-info text-amber-500 text-[9px]"></i> 0% Profit Margin</div>`;
        } else {
            priceInputClass += "border-slate-300 bg-white text-slate-900 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20";
            costMarginBadge = `<div id="badge-cost-${lineIdJs}" class="hidden"></div>`;
        }

        // Serial / Batch display
        let serialBatchCell = '';
        const itemBatches = Array.isArray(product.batch_numbers) && product.batch_numbers.length
            ? product.batch_numbers
            : (product.batch_number ? String(product.batch_number).split(/,\s*/).filter(Boolean) : []);

        let batchBadgeHtml = '';
        if (itemBatches.length > 0) {
            batchBadgeHtml = `<div class="flex flex-wrap gap-1 mb-1">` + itemBatches.map(bn => `
                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-3xs font-bold font-mono bg-sky-50 text-sky-700 border border-sky-200" title="Batch: ${escapeHtmlLineItem(bn)}">
                    <i class="fas fa-layer-group text-sky-500 mr-1 text-3xs"></i> ${escapeHtmlLineItem(bn)}
                </span>
            `).join('') + `</div>`;
        }

        if (hasSerialTracking) {
            serialBatchCell = `
                ${batchBadgeHtml}
                <textarea rows="${rows}" readonly
                    id="serial-imei-${lineIdJs}"
                    title="Assigned automatically from stock. Scan a Serial/IMEI to pick a specific unit."
                    placeholder="Assigned from stock"
                    class="w-full min-w-[130px] rounded-xl border-slate-200 bg-slate-50/70 p-2 text-2xs font-mono text-slate-700 cursor-not-allowed focus:border-slate-200 focus:ring-0 resize-y shadow-2xs">${serialImeiEscaped}</textarea>`;
        } else if (itemBatches.length > 0) {
            serialBatchCell = `<div id="batch-preview-${product.lineId}">${batchBadgeHtml}</div>`;
        } else {
            serialBatchCell = `<span id="batch-preview-${product.lineId}" class="text-2xs text-slate-500 font-mono">—</span>`;
        }

        const serialColumnHtml = window.hideSerialBatchField ? '' : `<td class="px-2.5 sm:px-3 py-2 sm:py-2.5">
                    ${serialBatchCell}
                </td>`;

        let stockText;
        let stockColorClass;
        if (product.is_variable) {
            if (product.variant_id) {
                const v = (product.variants || []).find(x => parseInt(x.id, 10) === parseInt(product.variant_id, 10));
                const sq = v ? parseFloat(v.stock_quantity) : NaN;
                stockText = (isNaN(sq) ? 0 : sq).toFixed(0);
            } else {
                const ts = parseFloat(product.current_stock) || 0;
                stockText = ts.toFixed(0) + ' total';
            }
            stockColorClass = (parseFloat(stockText) || 0) <= 0 ? 'text-rose-600 font-bold' : 'text-slate-500 font-medium';
        } else {
            const stockNum = parseFloat(product.current_stock);
            const stockVal = isNaN(stockNum) ? 0 : stockNum;
            stockText = stockVal.toFixed(2);
            stockColorClass = stockVal <= 0 ? 'text-rose-600 font-bold' : 'text-slate-500 font-medium';
        }
        const unitLabel = product.unit ? ' ' + escapeHtmlLineItem(product.unit) : '';

        let backorderBadge = '';
        const currentStockNum = parseFloat(product.current_stock);
        const availableStock = isNaN(currentStockNum) ? 0 : Math.max(0, currentStockNum);
        if (window.allowBackorders && quantity > availableStock) {
            const boQty = quantity - availableStock;
            backorderBadge = `<div id="badge-bo-${lineIdJs}" class="text-3xs font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 mt-1 inline-flex items-center gap-1 font-sans"><i class="fas fa-boxes-packing text-3xs text-amber-600"></i> Backorder: ${boQty.toFixed(0)} pcs</div>`;
        } else {
            backorderBadge = `<div id="badge-bo-${lineIdJs}" class="hidden"></div>`;
        }

        let variantHtml = '';
        if (product.is_variable && Array.isArray(product.variants) && product.variants.length > 0) {
            let optionsHtml = '<option value="">Select Variant</option>';
            product.variants.forEach(function(v) {
                const vStock = parseFloat(v.stock_quantity) || 0;
                const vCost = parseFloat(v.cost || 0);
                const optDisabled = (vStock <= 0 && !window.allowBackorders) ? 'disabled' : '';
                const stockHint = vStock <= 0
                    ? (window.allowBackorders ? ' (Stock: 0 - Backorder)' : ' (Out of stock)')
                    : ` (Stock: ${vStock.toFixed(0)})`;
                const selected = (product.variant_id && parseInt(product.variant_id, 10) === parseInt(v.id, 10)) ? 'selected' : '';
                optionsHtml += `<option value="${v.id}" data-price="${v.price || product.selling_price}" data-cost="${vCost}" data-stock="${vStock}" ${selected} ${optDisabled}>${escapeHtmlLineItem(v.name)}${stockHint}</option>`;
            });
            variantHtml = `
                <div class="mt-1">
                    <select onchange="updateProductVariant('${lineIdJs}', this.value)" class="w-full text-2xs sm:text-xs font-semibold py-1 px-1.5 border border-slate-300 rounded-xl bg-white text-slate-700 shadow-2xs focus:border-orange-500 focus:ring-1 focus:ring-orange-500">
                        ${optionsHtml}
                    </select>
                </div>
            `;
        }

        html += `
            <tr class="hover:bg-slate-50/70 transition-colors border-b border-slate-100 last:border-b-0" id="row-${lineIdJs}">
                <td class="px-2.5 sm:px-3 py-2 sm:py-2.5">
                    <div class="text-xs font-bold text-slate-900 leading-snug">${escapeHtmlLineItem(product.name)}</div>
                    ${product.custom_field ? `<div class="mt-0.5"><span class="inline-flex items-center px-1.5 py-0.5 rounded text-3xs font-semibold bg-slate-100 text-slate-700 border border-slate-200/60">${escapeHtmlLineItem(product.custom_field)}</span></div>` : ''}
                    ${variantHtml}
                    <div class="text-3xs sm:text-2xs ${stockColorClass} mt-0.5 font-mono">Stock: ${stockText}${unitLabel}</div>
                    ${backorderBadge}
                </td>
                ${serialColumnHtml}
                <td class="px-2.5 sm:px-3 py-2 sm:py-2.5 whitespace-nowrap text-right">
                    <input type="number" step="1" min="1" 
                        value="${quantity}"
                        id="input-qty-${lineIdJs}"
                        oninput="updateProductField('${lineIdJs}', 'quantity', this.value, false, this)"
                        onchange="updateProductField('${lineIdJs}', 'quantity', this.value, true, this)"
                        onblur="updateProductField('${lineIdJs}', 'quantity', this.value, true, this)"
                        class="w-16 sm:w-20 px-2.5 py-1.5 text-xs border border-slate-300 rounded-xl focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-right bg-white shadow-2xs font-mono font-bold text-slate-900">
                </td>
                <td class="px-2.5 sm:px-3 py-2 sm:py-2.5 text-right">
                    <div class="flex flex-col items-end">
                        <input type="number" step="0.01" min="0" 
                            value="${unitPrice.toFixed(2)}"
                            id="input-price-${lineIdJs}"
                            oninput="updateProductField('${lineIdJs}', 'unit_price', this.value, false, this)"
                            onchange="updateProductField('${lineIdJs}', 'unit_price', this.value, true, this)"
                            class="${priceInputClass}">
                        ${costMarginBadge}
                    </div>
                </td>
                <td class="px-2.5 sm:px-3 py-2 sm:py-2.5 whitespace-nowrap text-right">
                    <input type="number" step="0.01" min="0" max="100" 
                        value="${discountRate}"
                        id="input-discount-${lineIdJs}"
                        oninput="updateProductField('${lineIdJs}', 'discount_rate', this.value, false, this)"
                        onchange="updateProductField('${lineIdJs}', 'discount_rate', this.value, true, this)"
                        class="w-16 sm:w-20 px-2.5 py-1.5 text-xs border border-slate-300 rounded-xl focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-right bg-white shadow-2xs font-mono font-bold text-slate-900">
                </td>
                ${window.showProfitMargin ? `<td class="px-2.5 sm:px-3 py-2 sm:py-2.5 whitespace-nowrap text-right" id="cell-profit-${lineIdJs}">${renderLineProfitCellHtml(product)}</td>` : ''}
                <td class="px-2.5 sm:px-3 py-2 sm:py-2.5 whitespace-nowrap text-right">
                    <div class="text-xs font-black font-mono text-slate-900" id="line-total-${lineIdJs}">${total.toFixed(2)} ${window.storeCurrency || 'BDT'}</div>
                </td>
                <td class="px-2 sm:px-2.5 py-2 sm:py-2.5 whitespace-nowrap text-center">
                    <button type="button" onclick="removeProduct('${lineIdJs}')" 
                        class="inline-flex items-center justify-center w-8 h-8 rounded-xl text-rose-500 hover:text-white bg-rose-50 hover:bg-rose-600 border border-rose-200/90 hover:border-rose-600 transition-all duration-150 shadow-2xs group cursor-pointer"
                        title="Remove product">
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                    </button>
                </td>
            </tr>
        `;
    });
    
    isReRenderingTable = true;
    tbody.innerHTML = html;

    // Restore active element focus and cursor position after table re-render
    if (activeId) {
        const newActiveEl = document.getElementById(activeId);
        if (newActiveEl && document.activeElement !== newActiveEl) {
            newActiveEl.focus();
            if (activeSelectionStart !== null && typeof newActiveEl.setSelectionRange === 'function') {
                try {
                    newActiveEl.setSelectionRange(activeSelectionStart, activeSelectionEnd);
                } catch (e) {}
            }
        }
    }

    setTimeout(() => {
        isReRenderingTable = false;
    }, 50);

    updateSummary();

    // Load batch preview (FIFO/LIFO) for batch-tracked products that don't have batch_number assigned yet
    selectedProducts.forEach(async (product) => {
        if (product.has_serial_tracking || product.batch_number || (Array.isArray(product.batch_numbers) && product.batch_numbers.length > 0)) return;
        const el = document.getElementById('batch-preview-' + product.lineId);
        if (!el) return;
        const data = await fetchBatchesPreview(product.id, product.quantity);
        if (data && data.allocations && data.allocations.length) {
            product.batch_number = data.allocations[0].batch_number;
            product.batch_numbers = data.batch_numbers;
            el.className = "inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold font-mono bg-sky-50 text-sky-700 border border-sky-200";
            el.innerHTML = `<i class="fas fa-layer-group text-sky-500 mr-1.5"></i> ${escapeHtmlLineItem(product.batch_number)}`;
        } else {
            el.textContent = '—';
        }
    });
}


function resolveRoundOffBreakdown(grossTotal) {
    const gross = Math.max(0, Math.round(grossTotal * 100) / 100);
    const payable = Math.floor(gross);
    const roundOff = Math.round((gross - payable) * 100) / 100;
    return { gross, roundOff, payable };
}

function updateSummary() {
    let subtotal = 0;
    let totalDiscount = 0;
    let totalQty = 0;

    // Calculate from selectedProducts array
    selectedProducts.forEach(product => {
        const quantity = parseFloat(product.quantity) || 0;
        const unitPrice = parseFloat(product.unit_price) || 0;
        const discountRate = parseFloat(product.discount_rate) || 0;

        const itemSubtotal = quantity * unitPrice;
        const itemDiscount = (itemSubtotal * discountRate) / 100;
        
        subtotal += itemSubtotal;
        totalDiscount += itemDiscount;
        totalQty += quantity;
    });

    const itemsCountBadge = document.getElementById('itemsCountBadge');
    if (itemsCountBadge) {
        const count = selectedProducts.length;
        itemsCountBadge.textContent = count === 1 ? '1 item (' + totalQty + ' qty)' : count + ' items (' + totalQty + ' qty)';
    }
    
    // Apply order-level discount
    const discountType = document.getElementById('discount_type')?.value || 'flat';
    const rawDiscountAmount = parseFloat(document.getElementById('discount_amount')?.value) || 0;
    const discountAmount = Math.max(0, rawDiscountAmount);
    const orderShipping = Math.max(0, parseFloat(document.getElementById('shipping_cost')?.value) || 0);
    
    // Calculate order-level discount based on type
    let orderDiscount = 0;
    if (discountType === 'percentage') {
        orderDiscount = (subtotal * Math.min(100, discountAmount)) / 100;
    } else {
        orderDiscount = discountAmount; // Flat amount
    }
    
    const finalSubtotal = Math.max(0, subtotal - orderDiscount - totalDiscount);
    const grossTotal = finalSubtotal + orderShipping;
    const breakdown = resolveRoundOffBreakdown(grossTotal);
    const displayTotal = breakdown.roundOff > 0 ? breakdown.payable : breakdown.gross;
    window.currentDisplayTotal = displayTotal;
    
    const summarySubtotal = document.getElementById('summarySubtotal');
    const summaryDiscount = document.getElementById('summaryDiscount');
    const summaryTax = document.getElementById('summaryTax');
    const summaryShipping = document.getElementById('summaryShipping');
    const summaryTotal = document.getElementById('summaryTotal');
    const summaryTotalLabel = document.getElementById('summaryTotalLabel');
    const billAmountRow = document.getElementById('summaryBillAmountRow');
    const roundOffRow = document.getElementById('summaryRoundOffRow');
    const summaryBillAmount = document.getElementById('summaryBillAmount');
    const summaryRoundOff = document.getElementById('summaryRoundOff');

    const summaryPaidAmount = document.getElementById('summaryPaidAmount');
    const summaryDueRow = document.getElementById('summaryDueRow');
    const summaryDueAmount = document.getElementById('summaryDueAmount');
    const summaryChangeRow = document.getElementById('summaryChangeRow');
    const summaryChangeAmount = document.getElementById('summaryChangeAmount');
    
    var cur = window.storeCurrency || 'BDT';
    if (summarySubtotal) summarySubtotal.textContent = subtotal.toFixed(2) + ' ' + cur;
    if (summaryDiscount) summaryDiscount.textContent = (orderDiscount + totalDiscount).toFixed(2) + ' ' + cur;
    if (summaryTax) summaryTax.textContent = '0.00 ' + cur;
    if (summaryShipping) summaryShipping.textContent = orderShipping.toFixed(2) + ' ' + cur;
    const exchangeCreditEl = document.getElementById('exchange_return_credit');
    const exchangeCredit = parseFloat(exchangeCreditEl?.value) || 0;
    const summaryExchangeCreditRow = document.getElementById('summaryExchangeCreditRow');
    const summaryExchangeCredit = document.getElementById('summaryExchangeCredit');

    if (exchangeCredit > 0) {
        if (summaryExchangeCreditRow) summaryExchangeCreditRow.classList.remove('hidden');
        if (summaryExchangeCredit) summaryExchangeCredit.textContent = '-' + exchangeCredit.toFixed(2) + ' ' + cur;
    } else {
        if (summaryExchangeCreditRow) summaryExchangeCreditRow.classList.add('hidden');
    }

    const netPayableByCustomer = Math.max(0, Math.round((displayTotal - exchangeCredit) * 100) / 100);
    window.currentNetPayableByCustomer = netPayableByCustomer;

    if (breakdown.roundOff > 0) {
        if (billAmountRow) billAmountRow.classList.remove('hidden');
        if (roundOffRow) roundOffRow.classList.remove('hidden');
        if (summaryBillAmount) summaryBillAmount.textContent = breakdown.gross.toFixed(2) + ' ' + cur;
        if (summaryRoundOff) summaryRoundOff.textContent = breakdown.roundOff.toFixed(2) + ' ' + cur;
        if (summaryTotalLabel) summaryTotalLabel.textContent = exchangeCredit > 0 ? 'Net Payable by Customer' : 'Final Payable';
    } else {
        if (billAmountRow) billAmountRow.classList.add('hidden');
        if (roundOffRow) roundOffRow.classList.add('hidden');
        if (summaryTotalLabel) summaryTotalLabel.textContent = exchangeCredit > 0 ? 'Net Payable by Customer' : 'Total Amount';
    }
    if (summaryTotal) summaryTotal.textContent = (exchangeCredit > 0 ? netPayableByCustomer : displayTotal).toFixed(2) + ' ' + cur;

    // Calculate Paid vs Due vs Change
    const paidInput = document.getElementById('paid_amount');
    const effectivePayable = exchangeCredit > 0 ? netPayableByCustomer : displayTotal;

    const paidAmount = parseFloat(paidInput?.value) || 0;
    const dueAmount = Math.max(0, Math.round((effectivePayable - paidAmount) * 100) / 100);
    const changeAmount = paidAmount > effectivePayable ? Math.round((paidAmount - effectivePayable) * 100) / 100 : 0;

    if (summaryPaidAmount) summaryPaidAmount.textContent = paidAmount.toFixed(2) + ' ' + cur;
    if (summaryDueAmount) summaryDueAmount.textContent = dueAmount.toFixed(2) + ' ' + cur;
    if (summaryChangeAmount) summaryChangeAmount.textContent = changeAmount.toFixed(2) + ' ' + cur;

    if (summaryDueRow) {
        if (paidAmount > 0 && dueAmount <= 0) {
            summaryDueRow.classList.add('hidden');
        } else {
            summaryDueRow.classList.remove('hidden');
        }
    }
    if (summaryChangeRow) {
        summaryChangeRow.classList.toggle('hidden', changeAmount <= 0);
    }

    refreshDiscountMarginValidation();
    updateSubmitButtonState();
    if (typeof updateCustomerPaymentRestrictions === 'function') {
        updateCustomerPaymentRestrictions();
    }
}

function handleOrderDiscountInput(el) {
    if (!el) return;
    updateSummary();
}

// Add event listeners for order-level fields
['shipping_cost'].forEach(id => {
    const element = document.getElementById(id);
    if (element) {
        element.addEventListener('input', updateSummary);
        element.addEventListener('change', updateSummary);
    }
});

const paidAmountEl = document.getElementById('paid_amount');
if (paidAmountEl) {
    paidAmountEl.addEventListener('input', updateSummary);
    paidAmountEl.addEventListener('change', updateSummary);
}

['discount_type', 'discount_amount'].forEach(id => {
    const element = document.getElementById(id);
    if (element) {
        element.addEventListener('focus', function() {
            this.dataset.lastValidValue = this.value;
        });
        element.addEventListener('input', function() { handleOrderDiscountInput(this); });
        element.addEventListener('change', function() { handleOrderDiscountInput(this); });
    }
});

// Update discount hint text based on type
const discountTypeSelect = document.getElementById('discount_type');
const discountHint = document.getElementById('discount_hint');
if (discountTypeSelect && discountHint) {
    discountTypeSelect.addEventListener('change', function() {
        if (this.value === 'percentage') {
            discountHint.textContent = 'Enter percentage (0-100)';
        } else {
            discountHint.textContent = 'Enter flat amount in ' + (window.storeCurrency || 'BDT');
        }
        handleOrderDiscountInput(document.getElementById('discount_amount'));
    });
}

// Customer Search Functionality - Global functions
let customerSearchTimeout = null;

function initializeCustomerSearch() {
    const searchInput = document.getElementById('customer_search');
    if (!searchInput) return;
    
    // Show auto-suggestions on focus
    searchInput.addEventListener('focus', function() {
        const searchTerm = this.value.trim();
        if (searchTerm.length >= 1) {
            searchCustomers(searchTerm);
        } else {
            showCustomerAutoSuggestions();
        }
    });
    
    // Search on input
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.trim();
        const clearBtn = document.getElementById('clearCustomerSearchBtn');
        
        if (searchTerm.length > 0) {
            clearBtn.classList.remove('hidden');
        } else {
            clearBtn.classList.add('hidden');
            document.getElementById('customerSearchResults').classList.add('hidden');
        }
        
        if (searchTerm.length >= 1) {
            clearTimeout(customerSearchTimeout);
            customerSearchTimeout = setTimeout(() => {
                searchCustomers(searchTerm);
            }, 250);
        } else if (searchTerm.length === 0) {
            showCustomerAutoSuggestions();
        }
    });
    
    // Close search results when clicking outside
    document.addEventListener('click', function(e) {
        const searchDiv = document.getElementById('customerSearchResults');
        const searchInput = document.getElementById('customer_search');
        const searchContainer = searchInput?.closest('.relative');
        
        if (searchDiv && searchInput && searchContainer && !searchContainer.contains(e.target)) {
            searchDiv.classList.add('hidden');
        }
    });
}

async function searchCustomers(searchTerm) {
    const resultsDiv = document.getElementById('customerSearchResults');
    
    try {
        const response = await fetch(`{{ route('sales-orders.search-customers') }}?search=${encodeURIComponent(searchTerm)}&limit=10`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            credentials: 'same-origin'
        });

        if (!response.ok) {
            throw new Error('Search failed');
        }

        const result = await response.json();
        const customers = result.success ? result.data : [];

        if (customers.length === 0) {
            resultsDiv.innerHTML = '<div class="p-4 text-center text-xs text-slate-500 font-medium">No customers found</div>';
            resultsDiv.classList.remove('hidden');
            return;
        }

        let html = '<div class="py-1">';
        customers.forEach(customer => {
            const dueBal = parseFloat(customer.due_balance) || 0;
            const dueBadgeHtml = dueBal > 0 
                ? `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-3xs font-bold font-mono bg-rose-50 text-rose-700 border border-rose-200">Due: ৳${dueBal.toFixed(2)}</span>`
                : `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-3xs font-bold font-mono bg-emerald-50 text-emerald-700 border border-emerald-200">Clear</span>`;

            html += `
                <div class="px-4 py-2.5 hover:bg-orange-50/70 cursor-pointer border-b border-slate-100 last:border-0 transition-colors flex items-center justify-between gap-3" 
                     onclick="selectCustomer(${customer.id}, '${customer.name.replace(/'/g, "\\'")}', '${(customer.phone || '').replace(/'/g, "\\'")}', '${(customer.email || '').replace(/'/g, "\\'")}', ${customer.due_balance || 0}, ${customer.loyalty_points || 0}, ${customer.credit_limit || 0})">
                    <div class="min-w-0">
                        <div class="font-bold text-xs sm:text-sm text-slate-900 truncate">${customer.name}</div>
                        <div class="text-2xs text-slate-500 truncate mt-0.5 font-mono">
                            ${customer.phone ? '<i class="fas fa-phone mr-1 text-3xs text-slate-400"></i>' + customer.phone : ''} 
                            ${customer.email ? (customer.phone ? ' <span class="mx-1 text-slate-300">|</span> ' : '') + '<i class="fas fa-envelope mr-1 text-3xs text-slate-400"></i>' + customer.email : ''}
                        </div>
                    </div>
                    <div class="shrink-0 text-right">
                        ${dueBadgeHtml}
                    </div>
                </div>
            `;
        });
        html += '</div>';
        
        resultsDiv.innerHTML = html;
        resultsDiv.classList.remove('hidden');
    } catch (error) {
        console.error('Error searching customers:', error);
        resultsDiv.innerHTML = '<div class="p-4 text-center text-xs text-rose-500 font-medium">Error searching customers</div>';
        resultsDiv.classList.remove('hidden');
    }
}

async function showCustomerAutoSuggestions() {
    const resultsDiv = document.getElementById('customerSearchResults');
    
    try {
        const response = await fetch(`{{ route('sales-orders.search-customers') }}?search=&limit=10`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            credentials: 'same-origin'
        });

        if (!response.ok) {
            throw new Error('Failed to load suggestions');
        }

        const result = await response.json();
        const customers = result.success ? result.data : [];

        if (customers.length === 0) {
            resultsDiv.innerHTML = '<div class="p-4 text-center text-xs text-slate-500 font-medium">No customers available</div>';
            resultsDiv.classList.remove('hidden');
            return;
        }

        let html = '<div class="py-1">';
        html += '<div class="px-4 py-2 text-3xs font-extrabold text-slate-500 uppercase tracking-wider bg-slate-50/80 border-b border-slate-100 flex items-center justify-between"><span>Customer Selection</span><span>Select to Fill</span></div>';
        html += `
            <div class="px-4 py-2.5 hover:bg-orange-50/70 cursor-pointer border-b border-slate-100 transition-colors flex items-center justify-between gap-3 bg-slate-50/40" 
                 onclick="clearSelectedCustomer()">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md bg-orange-100 text-orange-600 flex items-center justify-center text-3xs font-bold">
                        <i class="fas fa-user-clock"></i>
                    </span>
                    <div>
                        <div class="font-bold text-xs sm:text-sm text-slate-900">Walk-in Customer</div>
                        <div class="text-3xs text-slate-500 font-medium">Default point-of-sale customer (no profile required)</div>
                    </div>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-extrabold bg-orange-100 text-orange-700 font-mono">DEFAULT</span>
            </div>
        `;
        
        customers.forEach(customer => {
            const dueBal = parseFloat(customer.due_balance) || 0;
            const dueBadgeHtml = dueBal > 0 
                ? `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-3xs font-bold font-mono bg-rose-50 text-rose-700 border border-rose-200">Due: ৳${dueBal.toFixed(2)}</span>`
                : `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-3xs font-bold font-mono bg-emerald-50 text-emerald-700 border border-emerald-200">Clear</span>`;

            html += `
                <div class="px-4 py-2.5 hover:bg-orange-50/70 cursor-pointer border-b border-slate-100 last:border-0 transition-colors flex items-center justify-between gap-3" 
                     onclick="selectCustomer(${customer.id}, '${customer.name.replace(/'/g, "\\'")}', '${(customer.phone || '').replace(/'/g, "\\'")}', '${(customer.email || '').replace(/'/g, "\\'")}', ${customer.due_balance || 0}, ${customer.loyalty_points || 0}, ${customer.credit_limit || 0})">
                    <div class="min-w-0">
                        <div class="font-bold text-xs sm:text-sm text-slate-900 truncate">${customer.name}</div>
                        <div class="text-2xs text-slate-500 truncate mt-0.5 font-mono">
                            ${customer.phone ? '<i class="fas fa-phone mr-1 text-3xs text-slate-400"></i>' + customer.phone : ''} 
                            ${customer.email ? (customer.phone ? ' <span class="mx-1 text-slate-300">|</span> ' : '') + '<i class="fas fa-envelope mr-1 text-3xs text-slate-400"></i>' + customer.email : ''}
                        </div>
                    </div>
                    <div class="shrink-0 text-right">
                        ${dueBadgeHtml}
                    </div>
                </div>
            `;
        });
        html += '</div>';
        
        resultsDiv.innerHTML = html;
        resultsDiv.classList.remove('hidden');
    } catch (error) {
        console.error('Error loading suggestions:', error);
    }
}

function selectCustomer(id, name, phone = '', email = '', due = 0, points = 0, limit = 0, credit = 0) {
    const customerIdField = document.getElementById('customer_id');
    const selectedCustomerDiv = document.getElementById('selectedCustomer');
    const selectedCustomerName = document.getElementById('selectedCustomerName');
    const customerSearch = document.getElementById('customer_search');
    const customerSearchResults = document.getElementById('customerSearchResults');
    const clearCustomerSearchBtn = document.getElementById('clearCustomerSearchBtn');
    
    // Set the customer ID in the hidden select
    if (customerIdField) {
        let optionExists = false;
        for (let i = 0; i < customerIdField.options.length; i++) {
            if (customerIdField.options[i].value == id) {
                optionExists = true;
                break;
            }
        }
        
        if (!optionExists) {
            const option = document.createElement('option');
            option.value = id;
            option.textContent = name + (phone ? ' (' + phone + ')' : '');
            option.dataset.phone = phone || '';
            option.dataset.email = email || '';
            option.dataset.due = due || 0;
            option.dataset.points = points || 0;
            option.dataset.limit = limit || 0;
            option.dataset.credit = credit || 0;
            customerIdField.appendChild(option);
        }
        
        customerIdField.value = id;
    }
    
    // Update the selected customer display
    if (selectedCustomerName) {
        selectedCustomerName.textContent = name;
    }

    const phoneWrap = document.getElementById('selectedCustomerPhoneWrap');
    const phoneSpan = document.getElementById('selectedCustomerPhone');
    if (phone && phoneSpan && phoneWrap) {
        phoneSpan.textContent = phone;
        phoneWrap.classList.remove('hidden');
    } else if (phoneWrap) {
        phoneWrap.classList.add('hidden');
    }

    const emailWrap = document.getElementById('selectedCustomerEmailWrap');
    const emailSpan = document.getElementById('selectedCustomerEmail');
    if (email && emailSpan && emailWrap) {
        emailSpan.textContent = email;
        emailWrap.classList.remove('hidden');
    } else if (emailWrap) {
        emailWrap.classList.add('hidden');
    }

    // Due balance badge
    const dueBadge = document.getElementById('customerDueBadge');
    const dueText = document.getElementById('customerDueText');
    const dueNum = parseFloat(due) || 0;
    if (dueBadge && dueText) {
        dueText.textContent = 'Due: ৳' + dueNum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (dueNum > 0) {
            dueBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-3xs font-bold bg-rose-50 text-rose-700 border border-rose-200';
        } else {
            dueBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-3xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
        }
        dueBadge.classList.remove('hidden');
    }

    // Credit limit badge
    const limitBadge = document.getElementById('customerLimitBadge');
    const limitText = document.getElementById('customerLimitText');
    const limitNum = parseFloat(limit) || 0;
    if (limitBadge && limitText) {
        if (limitNum > 0) {
            limitText.textContent = 'Limit: ৳' + limitNum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            limitBadge.classList.remove('hidden');
        } else {
            limitBadge.classList.add('hidden');
        }
    }

    // Loyalty points badge
    const pointsBadge = document.getElementById('customerPointsBadge');
    const pointsText = document.getElementById('customerPointsText');
    const pointsNum = parseFloat(points) || 0;
    if (pointsBadge && pointsText) {
        if (pointsNum > 0) {
            pointsText.textContent = pointsNum.toLocaleString('en-US') + ' pts';
            pointsBadge.classList.remove('hidden');
        } else {
            pointsBadge.classList.add('hidden');
        }
    }

    // Wallet / Store Credit badge
    const walletBadge = document.getElementById('customerWalletBadge');
    const walletText = document.getElementById('customerWalletText');
    const creditNum = parseFloat(credit) || 0;
    if (walletBadge && walletText) {
        if (creditNum > 0) {
            walletText.textContent = 'Wallet: ৳' + creditNum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            walletBadge.classList.remove('hidden');
        } else {
            walletBadge.classList.add('hidden');
        }
    }
    
    if (selectedCustomerDiv) {
        selectedCustomerDiv.classList.remove('hidden');
    }
    
    // Clear search
    if (customerSearch) {
        customerSearch.value = '';
    }
    
    if (customerSearchResults) {
        customerSearchResults.classList.add('hidden');
    }
    
    if (clearCustomerSearchBtn) {
        clearCustomerSearchBtn.classList.add('hidden');
    }

    updateSubmitButtonState();
    if (typeof updateCustomerPaymentRestrictions === 'function') {
        updateCustomerPaymentRestrictions();
    }
}

function clearSelectedCustomer() {
    const customerIdField = document.getElementById('customer_id');
    if (customerIdField) {
        customerIdField.value = '';
    }
    
    const selectedCustomerDiv = document.getElementById('selectedCustomer');
    if (selectedCustomerDiv) {
        selectedCustomerDiv.classList.add('hidden');
    }
    
    const customerSearch = document.getElementById('customer_search');
    if (customerSearch) {
        customerSearch.value = '';
    }
    
    const customerSearchResults = document.getElementById('customerSearchResults');
    if (customerSearchResults) {
        customerSearchResults.classList.add('hidden');
    }

    if (typeof updateSummary === 'function') {
        updateSummary();
    }
    updateSubmitButtonState();
    if (typeof updateCustomerPaymentRestrictions === 'function') {
        updateCustomerPaymentRestrictions();
    }
}


function clearCustomerSearch() {
    document.getElementById('customer_search').value = '';
    document.getElementById('customerSearchResults').classList.add('hidden');
    document.getElementById('clearCustomerSearchBtn').classList.add('hidden');
}

// Quick Create Customer Modal
function showQuickCreateCustomer() {
    const modal = document.getElementById('quickCreateCustomerModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeQuickCreateCustomer() {
    const modal = document.getElementById('quickCreateCustomerModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
    // Reset form
    const form = document.getElementById('quickCreateCustomerForm');
    if (form) {
        form.reset();
        const empSelect = document.getElementById('quick_customer_assigned_employee_id');
        if (empSelect) {
            empSelect.value = '{{ $defaultEmployeeId ?? "" }}';
        }
    }
}

async function submitQuickCreateCustomer(e) {
    e.preventDefault();
    
    const form = e.target;
    const formData = new FormData(form);
    
    try {
        const response = await fetch('{{ route("sales-orders.quick-create-customer") }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            body: formData
        });

        const result = await response.json();

        if (result.success && result.data) {
            const customer = result.data;
            
            // Select the newly created customer
            selectCustomer(
                customer.id,
                customer.name,
                customer.phone || '',
                customer.email || '',
                customer.due_balance || 0,
                customer.loyalty_points || 0,
                customer.credit_limit || 0
            );
            
            // Close modal
            closeQuickCreateCustomer();
            
            // Show success message
            console.log('Customer created and selected:', customer);
        } else {
            const errorMsg = (result.errors?.phone?.[0]) || (result.errors?.email?.[0]) || result.message || result.error || 'Unknown error';
            (window.showAlert || alert)(errorMsg, 'error');
            console.error('Customer creation failed:', result);
        }
    } catch (error) {
        console.error('Error creating customer:', error);
        (window.showAlert || alert)('Error creating customer. Please try again.', 'error');
    }
}

let isSubmittingSalesOrder = false;

// Handle form submission - create hidden inputs from selectedProducts
document.getElementById('salesOrderForm').addEventListener('submit', async function(e) {
    if (isSubmittingSalesOrder) {
        return;
    }

    e.preventDefault();

    if (selectedProducts.length === 0) {
        (window.showAlert || alert)('Please add at least one product to the order.', 'warning');
        return false;
    }
    const warehouseId = document.getElementById('warehouse_id')?.value;
    if (!warehouseId) {
        (window.showAlert || alert)('Please select a warehouse.', 'warning');
        return false;
    }

    // Walk-in full payment validation guard
    if (isWalkInCustomer()) {
        const paymentType = document.getElementById('payment_type')?.value;
        const paymentMethod = document.getElementById('payment_method')?.value;
        const totalPayable = (typeof window.currentNetPayableByCustomer === 'number')
            ? window.currentNetPayableByCustomer
            : ((typeof window.currentDisplayTotal === 'number') ? window.currentDisplayTotal : 0);
        const paidInput = document.getElementById('paid_amount');
        const paidAmount = parseFloat(paidInput?.value) || 0;
        const remainingDue = Math.max(0, Math.round((totalPayable - paidAmount) * 100) / 100);

        if (paymentType === 'partial' || paymentType === 'emi') {
            (window.showAlert || alert)('Walk-in Customer cannot make partial or EMI sales. Full payment is required, or please select a registered customer.', 'error');
            return false;
        }

        if (paymentMethod === 'credit' || paymentMethod === 'store_credit') {
            (window.showAlert || alert)('Credit or store credit payment is not allowed for Walk-in Customer. Full payment is required, or please select a registered customer.', 'error');
            return false;
        }

        if (remainingDue > 0.005 || paidAmount < totalPayable - 0.005) {
            const cur = window.storeCurrency || 'BDT';
            (window.showAlert || alert)(`Walk-in Customer cannot have an unpaid or due balance (Due: ${remainingDue.toFixed(2)} ${cur}). Full payment is required, or please select a registered customer.`, 'warning');
            if (paidInput) paidInput.focus();
            updateSubmitButtonState();
            return false;
        }
    }

    // Bank Account requirement validation guard
    const selectedMethod = document.getElementById('payment_method')?.value;
    if (selectedMethod === 'bank' || (selectedMethod && selectedMethod.startsWith('bank_'))) {
        const bankSelect = document.getElementById('bank_id');
        if (!bankSelect || !bankSelect.value) {
            (window.showAlert || alert)('Please select a Deposit Bank Account for Bank payment.', 'warning');
            if (bankSelect) bankSelect.focus();
            return false;
        }
    }


    const form = this;
    const submitBtn = document.getElementById('btnSubmitSalesOrder');
    const submitBtnText = document.getElementById('btnSubmitSalesOrderText');
    const submitBtnIcon = document.getElementById('btnSubmitSalesOrderIcon');
    const origText = submitBtnText ? submitBtnText.textContent : '';
    const origIconClass = submitBtnIcon ? submitBtnIcon.className : '';

    try {
        isSubmittingSalesOrder = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
            if (submitBtnIcon) submitBtnIcon.className = 'fas fa-spinner fa-spin mr-2';
            if (submitBtnText) submitBtnText.textContent = 'Verifying inventory & serials...';
        }

        // Flush debounces and await all pending or missing serial fetches
        await flushAndAwaitPendingSerials();

        for (let i = 0; i < selectedProducts.length; i++) {
            const p = selectedProducts[i];
            if (p.is_variable && !p.variant_id) {
                isSubmittingSalesOrder = false;
                (window.showAlert || alert)('Select a variant (e.g. size) for "' + p.name + '" on each variable product line before saving.', 'warning');
                return false;
            }
            if (p.has_serial_tracking) {
                const qty = Math.max(0, Math.round(parseFloat(p.quantity) || 0));
                const serialTokens = splitSerialTokens(p.serial_imei);
                const serialCount = serialTokens.length;
                if (qty === 0) {
                    isSubmittingSalesOrder = false;
                    (window.showAlert || alert)(`Quantity for "${p.name}" must be at least 1.`, 'warning');
                    return false;
                }
                if (!window.allowBackorders && serialCount !== qty) {
                    isSubmittingSalesOrder = false;
                    (window.showAlert || alert)(`Product "${p.name}" requires one Serial/IMEI per unit (${qty} required, ${serialCount} provided). Only available serials from stock can be used.`, 'warning');
                    return false;
                }
                if (window.allowBackorders && serialCount > qty) {
                    isSubmittingSalesOrder = false;
                    (window.showAlert || alert)(`Product "${p.name}" has more Serial/IMEI tokens (${serialCount}) than ordered quantity (${qty}).`, 'warning');
                    return false;
                }
            }
        }

        const pricingCheck = validateAllPricingAndMargins();
        if (!pricingCheck.valid) {
            isSubmittingSalesOrder = false;
            refreshDiscountMarginValidation();
            if (pricingCheck.hasPriceBelowCost) {
                const firstErr = pricingCheck.priceBelowCostLines[0];
                (window.showAlert || alert)(`Selling price for "${firstErr.name}" (${firstErr.unitPrice.toFixed(2)}) cannot be set below the minimum allowed price.`, 'error');
                const targetInput = document.getElementById(`input-price-${firstErr.lineId}`);
                if (targetInput) targetInput.focus();
            } else if (!pricingCheck.discountCheck.valid) {
                (window.showAlert || alert)(pricingCheck.discountCheck.message, 'warning');
            }
            return false;
        }

        // Remove any existing items inputs
        document.querySelectorAll('input[name^="items["]').forEach(input => input.remove());
        
        // Create new hidden inputs for each product
        selectedProducts.forEach((product, index) => {
            const productIdInput = document.createElement('input');
            productIdInput.type = 'hidden';
            productIdInput.name = `items[${index}][product_id]`;
            productIdInput.value = product.id;

            const variantInput = document.createElement('input');
            variantInput.type = 'hidden';
            variantInput.name = `items[${index}][variant_id]`;
            variantInput.value = product.variant_id ? String(product.variant_id) : '';
            
            const quantityInput = document.createElement('input');
            quantityInput.type = 'hidden';
            quantityInput.name = `items[${index}][quantity]`;
            quantityInput.value = Math.max(1, Math.round(parseFloat(product.quantity) || 0));
            
            const unitPriceInput = document.createElement('input');
            unitPriceInput.type = 'hidden';
            unitPriceInput.name = `items[${index}][unit_price]`;
            unitPriceInput.value = parseFloat(product.unit_price) || 0;
            
            const qty = Math.max(1, Math.round(parseFloat(product.quantity) || 0));
            const price = parseFloat(product.unit_price) || 0;
            const discountRate = parseFloat(product.discount_rate) || 0;
            const discountAmount = Math.round(((qty * price * discountRate) / 100) * 100) / 100;

            const discountRateInput = document.createElement('input');
            discountRateInput.type = 'hidden';
            discountRateInput.name = `items[${index}][discount_rate]`;
            discountRateInput.value = discountRate;

            const discountAmountInput = document.createElement('input');
            discountAmountInput.type = 'hidden';
            discountAmountInput.name = `items[${index}][discount_amount]`;
            discountAmountInput.value = discountAmount;
            
            const serialImeiInput = document.createElement('input');
            serialImeiInput.type = 'hidden';
            serialImeiInput.name = `items[${index}][serial_imei]`;
            const raw = (product.serial_imei != null ? product.serial_imei : '') + '';
            serialImeiInput.value = raw.replace(/\r?\n/g, ', ').replace(/,?\s+,/g, ',').trim();
            
            form.appendChild(productIdInput);
            form.appendChild(variantInput);
            form.appendChild(quantityInput);
            form.appendChild(unitPriceInput);
            form.appendChild(discountRateInput);
            form.appendChild(discountAmountInput);
            form.appendChild(serialImeiInput);

            const itemBatches = Array.isArray(product.batch_numbers) && product.batch_numbers.length
                ? product.batch_numbers
                : (product.batch_number ? String(product.batch_number).split(/,\s*/).filter(Boolean) : []);

            if (itemBatches.length > 0) {
                const batchNumberInput = document.createElement('input');
                batchNumberInput.type = 'hidden';
                batchNumberInput.name = `items[${index}][batch_number]`;
                batchNumberInput.value = itemBatches.join(', ');
                form.appendChild(batchNumberInput);

                itemBatches.forEach((bn, bIdx) => {
                    const batchArrayInput = document.createElement('input');
                    batchArrayInput.type = 'hidden';
                    batchArrayInput.name = `items[${index}][batch_numbers][${bIdx}]`;
                    batchArrayInput.value = bn;
                    form.appendChild(batchArrayInput);
                });
            }
        });

        const totalOrderQty = selectedProducts.reduce((sum, p) => sum + (parseFloat(p.quantity) || 0), 0);
        if (totalOrderQty > 300) {
            const modal = document.getElementById('orderProcessingModal');
            const modalBar = document.getElementById('orderProcessingModalBar');
            const modalPercent = document.getElementById('orderProcessingModalPercent');
            const modalCounts = document.getElementById('orderProcessingModalCounts');
            if (modal) {
                modal.classList.remove('hidden');
                modal.style.display = 'flex';
                if (modalBar) modalBar.style.width = '15%';
                if (modalPercent) modalPercent.textContent = '15%';
                if (modalCounts) modalCounts.textContent = `Queueing ${totalOrderQty} items in 300-chunks...`;
            }
        }

        isSubmittingSalesOrder = true;
        if (submitBtnText) submitBtnText.textContent = 'Saving Order...';
        form.submit();
    } catch (err) {
        isSubmittingSalesOrder = false;
        console.error('Error submitting sales order:', err);
    } finally {
        if (!isSubmittingSalesOrder && submitBtn) {
            submitBtn.classList.remove('opacity-75');
            if (submitBtnIcon) submitBtnIcon.className = origIconClass;
            if (submitBtnText) submitBtnText.textContent = origText;
            updateSubmitButtonState();
        }
    }
});

document.addEventListener('DOMContentLoaded', function() {
    // Initialize customer search
    initializeCustomerSearch();

    // Hydrate existing order items (edit mode)
    if (Array.isArray(selectedProducts) && selectedProducts.length) {
        selectedProducts.forEach(function(p) {
            p.isPriceManual = true;
            if (p.unit_cost == null) {
                p.unit_cost = resolveLineUnitCost(p);
            }
        });
        updateProductsTable();
    } else {
        updateSummary();
    }

    // If opened with preselected customer, hydrate rich customer profile
    const customerSelect = document.getElementById('customer_id');
    if (customerSelect && customerSelect.value) {
        const opt = customerSelect.options[customerSelect.selectedIndex];
        if (opt && opt.value) {
            selectCustomer(
                opt.value,
                opt.textContent.replace(/\s*\([^)]*\)$/, '').trim(),
                opt.dataset.phone || '',
                opt.dataset.email || '',
                parseFloat(opt.dataset.due || 0),
                parseFloat(opt.dataset.points || 0),
                parseFloat(opt.dataset.limit || 0),
                parseFloat(opt.dataset.credit || 0)
            );
        }
    }
    
    // Initialize product search
    initializeProductSearch();

    // Refresh batch preview (FIFO/LIFO) and serials when warehouse changes
    const warehouseSelect = document.getElementById('warehouse_id');
    if (warehouseSelect) {
        warehouseSelect.addEventListener('change', async function() {
            if (selectedProducts.length) {
                await refreshLineItemsStockForWarehouse();
                // Re-fetch serials for all serial-tracked products for the newly selected warehouse
                selectedProducts.forEach(p => {
                    if (p.has_serial_tracking) {
                        p.serial_imei = '';
                        fetchAndFillSerial(p, true);
                    }
                });
                updateProductsTable();
            }
        });
    }

    // Auto-update line items pricing when Order Channel / Type changes (Retail <-> Wholesale)
    const orderTypeSelect = document.getElementById('order_type');
    if (orderTypeSelect) {
        orderTypeSelect.addEventListener('change', function() {
            if (window.enableWholesalePricing && selectedProducts.length) {
                const currentType = this.value;
                let changedCount = 0;

                selectedProducts.forEach(p => {
                    const catalogProduct = (typeof products !== 'undefined' && Array.isArray(products))
                        ? products.find(x => parseInt(x.id, 10) === parseInt(p.id, 10))
                        : null;
                    let variant = null;
                    if (p.is_variable && p.variant_id && Array.isArray(p.variants)) {
                        variant = p.variants.find(v => parseInt(v.id, 10) === parseInt(p.variant_id, 10));
                    }
                    if (!p.isPriceManual && (catalogProduct || variant)) {
                        const targetPrice = resolveProductTargetPrice(catalogProduct || p, variant);
                        if (parseFloat(p.unit_price) !== targetPrice) {
                            p.unit_price = targetPrice;
                            changedCount++;
                        }
                    }
                });

                if (changedCount > 0) {
                    updateProductsTable();
                    if (window.showAlert) {
                        const msg = currentType === 'wholesale'
                            ? `Switched to Wholesale. Applied wholesale rates to ${changedCount} item(s).`
                            : `Switched to ${currentType}. Re-applied retail rates to ${changedCount} item(s).`;
                        window.showAlert(msg, 'info');
                    }
                }
            }
        });
    }
    
    // Modal is configured to close exclusively via the close button to prevent accidental data loss

    // Check background queue status and auto-lock/unlock
    startProcessingStatusPoller();
});

let processingStatusInterval = null;

async function checkBackgroundProcessingStatus() {
    try {
        const response = await fetch(`{{ route('sales-orders.processing-status') }}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok) return;
        const data = await response.json();
        
        const banner = document.getElementById('backgroundProcessingBanner');
        const modal = document.getElementById('orderProcessingModal');
        const submitBtn = document.getElementById('btnSubmitSalesOrder');
        const submitBtnText = document.getElementById('btnSubmitSalesOrderText');
        const submitBtnIcon = document.getElementById('btnSubmitSalesOrderIcon');
        const titleEl = document.getElementById('backgroundProcessingTitle');
        const barEl = document.getElementById('backgroundProcessingBar');
        const countsEl = document.getElementById('backgroundProcessingCounts');
        const percentEl = document.getElementById('backgroundProcessingPercent');

        const modalTitle = document.getElementById('orderProcessingModalTitle');
        const modalBar = document.getElementById('orderProcessingModalBar');
        const modalCounts = document.getElementById('orderProcessingModalCounts');
        const modalPercent = document.getElementById('orderProcessingModalPercent');
        const modalIcon = document.getElementById('orderProcessingModalIcon');

        if (data.is_locked) {
            if (banner) banner.classList.remove('hidden');
            if (modal) {
                modal.classList.remove('hidden');
                modal.style.display = 'flex';
            }
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-60', 'cursor-not-allowed');
                if (submitBtnIcon) submitBtnIcon.className = 'fas fa-spinner fa-spin mr-2';
                if (submitBtnText) submitBtnText.textContent = 'Processing Background Order...';
            }

            const statusTitle = `Processing order #${data.order_id || ''} in background...`;
            const progressVal = `${Math.max(10, data.progress || 0)}%`;
            const countText = `${data.processed || 0} / ${data.total || 0} units`;

            if (titleEl) titleEl.textContent = statusTitle;
            if (barEl) barEl.style.width = progressVal;
            if (countsEl) countsEl.textContent = countText;
            if (percentEl) percentEl.textContent = progressVal;

            if (modalTitle) modalTitle.textContent = statusTitle;
            if (modalBar) modalBar.style.width = progressVal;
            if (modalCounts) modalCounts.textContent = countText;
            if (modalPercent) modalPercent.textContent = progressVal;

            if (!processingStatusInterval) {
                processingStatusInterval = setInterval(checkBackgroundProcessingStatus, 800);
            }
        } else {
            if (modal && !modal.classList.contains('hidden')) {
                if (modalBar) modalBar.style.width = '100%';
                if (modalPercent) modalPercent.textContent = '100%';
                if (modalTitle) modalTitle.textContent = 'Order Processing Completed!';
                if (modalIcon) modalIcon.className = 'fas fa-check-circle text-2xl text-emerald-600';
                setTimeout(() => {
                    modal.classList.add('hidden');
                    modal.style.display = 'none';
                }, 800);
            }
            if (banner && !banner.classList.contains('hidden')) {
                banner.classList.add('hidden');
                (window.showAlert || alert)('Previous background order processing completed! Ready for new sales.', 'success');
            }
            if (submitBtn) {
                submitBtn.classList.remove('opacity-60');
                if (submitBtnIcon) submitBtnIcon.className = 'fas fa-check-circle mr-2';
                if (submitBtnText) submitBtnText.textContent = '{{ $isEdit ? "Update Sales Order" : "Create Sales Order" }}';
                updateSubmitButtonState();
            }
            if (processingStatusInterval) {
                clearInterval(processingStatusInterval);
                processingStatusInterval = null;
            }
        }
    } catch (e) {
        console.error('Error checking processing status:', e);
    }
}

function startProcessingStatusPoller() {
    checkBackgroundProcessingStatus();
}
</script>

<style>
    /* ============================================================
       RESPONSIVE SALES ORDER CREATION LAYOUT (ZERO JS INTERFERENCE)
       ============================================================ */
    .so-responsive-layout {
        display: grid;
        gap: 1.5rem;
    }

    /* Assign Grid Area Names to Cards */
    .so-card-order-info { grid-area: order-info; }
    .so-card-line-items { grid-area: line-items; }
    .so-card-order-notes { grid-area: order-notes; }
    .so-card-pricing-discounts { grid-area: pricing-discounts; }
    .so-card-payment-settlement { grid-area: payment-settlement; }
    .so-card-financial-summary { grid-area: financial-summary; }

    /* 1. Mobile Screen (< 768px): 1-Column Sequential Natural Workflow */
    @media (max-width: 767.98px) {
        .so-responsive-layout {
            grid-template-columns: minmax(0, 1fr);
            grid-template-areas:
                "order-info"
                "line-items"
                "pricing-discounts"
                "payment-settlement"
                "financial-summary"
                "order-notes";
            gap: 1.25rem;
            width: 100%;
            max-width: 100%;
        }
        .so-col-left, .so-col-right {
            display: contents;
        }
        .so-card-order-info,
        .so-card-line-items,
        .so-card-pricing-discounts,
        .so-card-payment-settlement,
        .so-card-financial-summary,
        .so-card-order-notes {
            min-width: 0 !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
        }
    }

    /* 2. Tablet & Medium Screen (768px - 1279.98px): Balanced 2-Column Workflow */
    @media (min-width: 768px) and (max-width: 1279.98px) {
        .so-responsive-layout {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            grid-template-areas:
                "order-info order-info"
                "line-items line-items"
                "pricing-discounts payment-settlement"
                "financial-summary financial-summary"
                "order-notes order-notes";
            gap: 1.5rem;
        }
        .so-col-left, .so-col-right {
            display: contents;
        }
    }

    /* 3. Big Screen (>= 1280px): Asymmetric 2-Column Workspace + Sticky Ledger */
    @media (min-width: 1280px) {
        .so-responsive-layout {
            grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
            gap: 1.5rem;
            align-items: start;
        }
        .so-col-left {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        .so-col-right {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            position: sticky;
            top: 1.25rem;
            max-height: calc(100vh - 2.5rem);
            overflow-y: auto;
            padding-right: 0.25rem;
        }
        .so-col-right::-webkit-scrollbar {
            width: 4px;
        }
        .so-col-right::-webkit-scrollbar-thumb {
            background: rgba(203, 213, 225, 0.6);
            border-radius: 9999px;
        }
        .so-col-right::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.8);
        }
    }

    .smooth-transition {
        transition: all 0.3s ease-in-out;
    }
    .card-hover:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    .item-row {
        transition: all 0.2s ease-in-out;
    }
    .item-row:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    /* Compact typography micro-utilities for dense ERP tables & cards */
    .has-icon-left {
        padding-left: 2.35rem !important;
    }
    .has-icon-right {
        padding-right: 2.35rem !important;
    }
    .text-2xs {
        font-size: 0.6875rem !important;
        line-height: 0.95rem !important;
    }
    .text-3xs {
        font-size: 0.625rem !important;
        line-height: 0.85rem !important;
    }

    /* Consistent compact height and typography across Order Info, Line Items, and Order Notes */
    .so-card-order-info input:not([type="checkbox"]):not([type="radio"]),
    .so-card-order-info select,
    .so-card-line-items input:not([type="checkbox"]):not([type="radio"]),
    .so-card-line-items select,
    .so-card-order-notes textarea {
        font-size: 0.8125rem;
    }

    @media (max-width: 639.98px) {
        .so-card-order-info input:not([type="checkbox"]):not([type="radio"]),
        .so-card-order-info select,
        .so-card-line-items input:not([type="checkbox"]):not([type="radio"]),
        .so-card-line-items select,
        .so-card-order-notes textarea {
            font-size: 0.75rem;
        }
    }

    #customer_search {
        padding-left: 2.25rem !important;
        padding-right: 2.25rem !important;
    }
    #productSearch {
        padding-left: 2.5rem !important;
        padding-right: 3.5rem !important;
    }

    /* Fix Font Awesome icon display */
    .fas, .far, .fab, .fal, .fad {
        display: inline-block;
        font-style: normal;
        font-variant: normal;
        text-rendering: auto;
        line-height: 1;
        vertical-align: middle;
    }
    
    /* Ensure icons are properly aligned in flex containers */
    .flex.items-center i {
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
</style>

<!-- Quick Create Customer Modal -->
<div id="quickCreateCustomerModal" class="hidden fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-50 items-center justify-center p-4" style="display: none;">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full border border-slate-200/90 overflow-hidden transform transition-all">
        <div class="flex items-center justify-between p-6 pb-4 border-b border-slate-100 bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center border border-orange-100 shadow-2xs">
                    <i class="fas fa-user-plus text-xs"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900 tracking-tight">Quick Create Customer</h3>
                    <p class="text-3xs text-slate-500">Add new customer record on-the-fly</p>
                </div>
            </div>
            <button type="button" onclick="closeQuickCreateCustomer()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-rose-50 text-slate-500 hover:text-rose-600 border border-slate-200 hover:border-rose-200 shadow-2xs flex items-center justify-center transition-all duration-150 group cursor-pointer shrink-0" title="Close modal">
                <i class="fas fa-times text-sm transition-transform group-hover:rotate-90 group-hover:scale-110"></i>
            </button>
        </div>

        <form id="quickCreateCustomerForm" onsubmit="submitQuickCreateCustomer(event)" class="p-6 pt-5">
            <div class="space-y-4 text-xs">
                <div>
                    <label for="quick_customer_name" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Customer Name
                    </label>
                    <input type="text" name="name" id="quick_customer_name"
                        placeholder="Full name or company name..."
                        class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs sm:text-sm py-2.5 transition-all">
                </div>

                <div>
                    <label for="quick_customer_phone" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Phone / Barcode <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="phone" id="quick_customer_phone" required
                        class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs sm:text-sm font-mono py-2.5 transition-all font-semibold"
                        placeholder="01XXXXXXXXX">
                </div>

                <div>
                    <label for="quick_customer_email" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Email Address
                    </label>
                    <input type="email" name="email" id="quick_customer_email"
                        placeholder="email@example.com"
                        class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs sm:text-sm py-2.5 transition-all">
                </div>

                <div>
                    <label for="quick_customer_address" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Delivery / Billing Address
                    </label>
                    <textarea name="address" id="quick_customer_address" rows="2"
                        placeholder="Street address, city, area..."
                        class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs sm:text-sm transition-all"></textarea>
                </div>

                <div>
                    <label for="quick_customer_assigned_employee_id" class="block text-2xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                        Assigned Staff / Employee
                    </label>
                    <select name="assigned_employee_id" id="quick_customer_assigned_employee_id"
                        class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-xs sm:text-sm py-2.5 transition-all font-medium {{ empty($canAssignAnyStaff) ? 'bg-slate-50 cursor-not-allowed pointer-events-none' : '' }}"
                        {{ empty($canAssignAnyStaff) ? 'readonly tabindex="-1"' : '' }}>
                        <option value="">— Unassigned —</option>
                        @if(isset($employees))
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" {{ (isset($defaultEmployeeId) && $defaultEmployeeId == $emp->id) ? 'selected' : '' }}>
                                    {{ $emp->full_name }} ({{ $emp->employment_position ?? $emp->designation ?? 'Staff' }}){{ (isset($defaultEmployeeId) && $defaultEmployeeId == $emp->id) ? ' — (You)' : '' }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    @if(empty($canAssignAnyStaff))
                        <p class="mt-1 text-2xs text-slate-400 italic">Automatically assigned to your staff account.</p>
                    @endif
                </div>
            </div>

            <div class="flex justify-end gap-2.5 mt-6 pt-4 border-t border-slate-100">
                <button type="button" onclick="closeQuickCreateCustomer()"
                    class="px-4 py-2.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:border-slate-300 transition-all">
                    Cancel
                </button>
                <button type="submit"
                    class="px-5 py-2.5 text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 active:bg-orange-800 rounded-xl shadow-xs transition-all">
                    <i class="fas fa-check mr-1.5"></i> Save Customer
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Background Queue Processing Overlay & Progress Modal -->
<div id="orderProcessingModal" class="hidden fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-50 items-center justify-center p-4" style="display: none;">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full border border-slate-100 overflow-hidden transform transition-all p-7 text-center">
        <div class="w-16 h-16 bg-orange-50 text-orange-600 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-orange-100 shadow-inner">
            <i id="orderProcessingModalIcon" class="fas fa-layer-group text-2xl animate-bounce"></i>
        </div>
        
        <h3 id="orderProcessingModalTitle" class="text-base font-bold text-slate-900 mb-1 tracking-tight">Processing Background Order...</h3>
        <p id="orderProcessingModalSubtitle" class="text-xs text-slate-500 mb-5">Serial chunking and inventory fulfillment is active.</p>

        <!-- Progress bar -->
        <div class="w-full bg-slate-100 rounded-full h-3.5 mb-2 overflow-hidden p-0.5 border border-slate-200 shadow-inner">
            <div id="orderProcessingModalBar" class="bg-orange-600 h-full rounded-full transition-all duration-300 relative overflow-hidden" style="width: 0%">
                <div class="absolute inset-0 bg-white/20 animate-pulse"></div>
            </div>
        </div>

        <div class="flex justify-between items-center text-xs font-semibold text-slate-700 px-1 mb-4 font-mono">
            <span id="orderProcessingModalCounts" class="text-slate-500">0 / 0 serials</span>
            <span id="orderProcessingModalPercent" class="text-orange-600 font-bold">0%</span>
        </div>

        <div class="p-3.5 bg-amber-50/90 rounded-2xl border border-amber-200/90 text-left flex items-start gap-2.5">
            <i class="fas fa-info-circle text-amber-600 text-sm mt-0.5 shrink-0"></i>
            <p class="text-2xs text-amber-900 leading-relaxed font-medium">
                High-volume orders are synchronized in <strong>300-unit chunks</strong> to ensure speed and zero database locking.
            </p>
        </div>
    </div>
</div>
@endsection

