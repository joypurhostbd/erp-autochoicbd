@extends('layouts.app')

@section('title', 'Point of Sale')

@section('fullWidth')
<style>
    /* Hide number input spinners for free items qty */
    .free-item-qty::-webkit-outer-spin-button,
    .free-item-qty::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .free-item-qty {
        -moz-appearance: textfield;
    }
    /* Sleek POS custom scrollbar */
    .pos-scrollbar::-webkit-scrollbar {
        width: 5px;
        height: 5px;
    }
    .pos-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }
    .pos-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }
    .pos-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
    /* POS 3-Column Desktop & Responsive Workspace Layout */
    @media (min-width: 1024px) {
        .pos-main-row {
            display: flex !important;
            flex-direction: row !important;
            overflow: hidden !important;
            min-height: 0 !important;
        }
        .pos-left-panel {
            width: 62% !important;
            display: flex !important;
            flex-direction: column !important;
            min-width: 0 !important;
            border-right: 1px solid #e2e8f0 !important;
        }
        .pos-right-panel {
            width: 38% !important;
            display: flex !important;
            flex-direction: column !important;
            min-width: 0 !important;
            overflow-y: auto !important;
        }
    }
    @media (min-width: 640px) {
        .pos-inner-row {
            display: flex !important;
            flex-direction: row !important;
            overflow: hidden !important;
            flex: 1 1 0% !important;
            min-height: 0 !important;
        }
        .pos-catalog-panel {
            width: 270px !important;
            flex-shrink: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
            border-right: 1px solid #e2e8f0 !important;
        }
        .pos-cart-panel {
            flex: 1 1 0% !important;
            min-width: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
        }
    }
    @media (max-width: 1023px) {
        .pos-main-row {
            display: flex !important;
            flex-direction: column !important;
            overflow-y: auto !important;
        }
        .pos-left-panel, .pos-right-panel {
            width: 100% !important;
            display: flex !important;
            flex-direction: column !important;
        }
    }
    @media (max-width: 639px) {
        .pos-inner-row {
            display: flex !important;
            flex-direction: column !important;
        }
        .pos-catalog-panel {
            width: 100% !important;
            max-height: 280px !important;
        }
        .pos-cart-panel {
            width: 100% !important;
        }
    }
</style>
<script>
    window.posCurrency = @json($storeCurrency ?? 'BDT');
    window.hideSerialBatchField = {{ ($hideSerialBatchField ?? false) ? 'true' : 'false' }};
</script>
<div id="posContainer" class="min-h-[calc(100vh-4rem)] lg:h-[calc(100vh-4rem)] flex flex-col bg-slate-100 overflow-hidden" data-currency="{{ $storeCurrency ?? 'BDT' }}">
    <!-- Top Header Bar -->
    <div class="bg-white border-b border-slate-200/90 px-3 py-1.5 shrink-0 shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <!-- Outlet Badge -->
                <div class="flex items-center space-x-1.5 bg-slate-50 border border-slate-200/80 px-2.5 py-1 rounded-lg">
                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    <span class="text-slate-500 text-[11px] font-medium">Outlet:</span>
                    <span class="font-bold text-slate-800 text-xs" id="outletName">{{ $defaultWarehouse?->name ?? 'Select Warehouse' }}</span>
                </div>
                <!-- User/Cashier Badge -->
                <div class="flex items-center space-x-1.5 bg-slate-50 border border-slate-200/80 px-2.5 py-1 rounded-lg">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    <span class="text-slate-500 text-[11px] font-medium">User:</span>
                    <span class="font-semibold text-slate-800 text-xs">{{ auth()->user()?->name ?? 'L41306' }}</span>
                </div>
                <!-- Terminal & Version -->
                <div class="hidden sm:flex items-center space-x-1 bg-slate-50 border border-slate-200/80 px-2 py-1 rounded-lg text-slate-500 text-[11px]">
                    <span>Term:</span>
                    <span class="font-mono font-semibold text-slate-700">R01</span>
                    <span class="text-slate-300">·</span>
                    <span>v</span>
                    <span class="font-mono text-slate-600">4.0.2</span>
                </div>
                <!-- Last Invoice -->
                <div class="flex items-center space-x-1.5 bg-emerald-50/80 border border-emerald-200/80 px-2.5 py-1 rounded-lg">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span class="text-emerald-700 text-[11px] font-medium">Last Inv:</span>
                    <span class="font-mono font-bold text-emerald-800 text-xs" id="lastInvoiceNo">---</span>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <button type="button" id="fullscreenBtn" onclick="toggleFullscreen()" 
                    class="px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-semibold transition-all flex items-center space-x-1.5 shadow-2xs cursor-pointer">
                    <svg id="fullscreenIcon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
                    </svg>
                    <span id="fullscreenText" class="hidden sm:inline">Full Screen</span>
                </button>
                <button type="button" onclick="refreshProductStock()" 
                    class="px-2.5 py-1 bg-white hover:bg-slate-50 active:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-all flex items-center space-x-1.5 shadow-2xs group cursor-pointer"
                    title="Refresh Product Stock">
                    <svg class="w-3.5 h-3.5 text-slate-500 group-hover:rotate-180 transition-transform duration-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    <span class="hidden md:inline">Refresh Stock</span>
                </button>
                <div class="relative">
                    <select id="warehouseSelect" class="pl-2.5 pr-7 py-1 bg-slate-50 hover:bg-slate-100 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 shadow-2xs transition-all cursor-pointer">
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ (string)$warehouse->id === (string)($defaultWarehouse?->id ?? '') ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if(isset($defaultCustomerId) && $defaultCustomerId)
                <input type="hidden" id="posDefaultCustomerId" value="{{ $defaultCustomerId }}">
                @endif
            </div>
        </div>
    </div>

    @if(isset($exchangeReturn) && $exchangeReturn)
    <div id="exchangeVoucherBanner" class="bg-slate-900 text-white px-4 py-2 flex flex-wrap items-center justify-between gap-2 border-b-2 border-emerald-500 shadow-sm z-10 shrink-0">
        <div class="flex items-center gap-2 text-xs">
            <div class="p-1.5 bg-slate-800 rounded-lg border border-slate-700">
                <i class="fas fa-exchange-alt text-emerald-400 text-sm"></i>
            </div>
            <div>
                <span class="font-bold uppercase tracking-wider text-[11px] text-emerald-400">Exchange Mode Active:</span>
                <span class="font-mono font-bold bg-slate-800 border border-slate-700 px-2 py-0.5 rounded text-white ml-1">{{ $exchangeReturn->return_number }}</span>
                <span class="inline-block text-slate-200 ml-2">Customer: <strong class="text-amber-400">{{ $exchangeReturn->customer ? $exchangeReturn->customer->name : 'Walk-in Customer' }}</strong>@if($exchangeReturn->customer?->phone) <span class="text-slate-400 font-mono text-[11px]">({{ $exchangeReturn->customer->phone }})</span>@endif</span>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="text-xs bg-slate-800 text-emerald-400 border border-slate-700 px-2.5 py-1 rounded-lg font-bold">
                Approved Return Credit: {{ number_format($exchangeReturn->net_return_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
            </span>
            <a href="{{ route('returns.show', $exchangeReturn->id) }}" class="text-xs text-slate-300 underline font-medium hover:text-white">
                Back to Return
            </a>
        </div>
        <input type="hidden" id="posExchangeReturnId" value="{{ $exchangeReturn->id }}">
        <input type="hidden" id="posExchangeReturnCredit" value="{{ (float)$exchangeReturn->net_return_amount }}">
    </div>
    @endif

    @if(!empty($readOnlyComplianceMode))
    <div class="bg-gradient-to-r {{ !empty($isSubscriptionGracePeriod) ? 'from-rose-600 to-red-700' : 'from-amber-500 to-amber-600' }} text-white px-4 py-2 flex items-center justify-between shadow-md z-10 shrink-0">
        <div class="flex items-center space-x-2 text-xs">
            <svg class="w-4 h-4 animate-pulse shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
            </svg>
            @if(!empty($isSubscriptionGracePeriod))
                <span class="font-bold">সাবস্ক্রিপশনের মেয়াদ শেষ — পিওএস রিড-অনলি মোডে রয়েছে (Grace Period: আর {{ $graceDaysRemaining }} দিন বাকি)। নতুন সেলস সম্পন্ন করা যাবে না।</span>
            @else
                <span class="font-bold">সিস্টেমটি রিড-অনলি মোডে রয়েছে। কোনো নতুন সেলস সম্পন্ন করা যাবে না।</span>
            @endif
        </div>
        <div class="flex items-center space-x-2">
            @if(!empty($isSubscriptionGracePeriod))
                <a href="{{ route('settings.subscription.upgrade') }}" target="_blank" class="px-3 py-1 bg-white text-rose-700 hover:bg-rose-50 rounded text-xs font-bold shadow-sm transition-all flex items-center space-x-1">
                    <span>রিনিউ করুন (Renew)</span>
                </a>
            @endif
            <a href="{{ route('dashboard') }}" class="px-2.5 py-1 bg-black/20 hover:bg-black/30 rounded text-xs font-medium text-white transition-colors">
                ড্যাশবোর্ড
            </a>
        </div>
    </div>
    @endif

    <!-- Main Content Area -->
    <div class="flex-1 pos-main-row min-h-0">
        <!-- Left Section - Customer & Items -->
        <div class="pos-left-panel bg-white">
            <!-- Customer Information Bar -->
            <div class="bg-slate-50/90 border-b border-slate-200 px-3 py-2 shrink-0">
                <div class="grid grid-cols-12 gap-2 text-xs items-center">
                    <div class="col-span-12 md:col-span-5">
                        <label class="block text-slate-600 mb-1 text-xs font-semibold flex items-center space-x-1">
                            <span>Customer [L]</span>
                        </label>
                        <div class="flex space-x-1.5">
                            <input type="text" id="customerSearch" placeholder="Search customer..." 
                                value="{{ $defaultCustomer?->name ?? '' }}"
                                class="w-1/2 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-medium focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 shadow-2xs transition-all"
                                autocomplete="off">
                            <select id="customerSelect" class="w-1/2 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-medium focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 shadow-2xs transition-all truncate">
                                <option value="" data-name="Walk-in Customer" data-phone="" data-points="0" {{ empty($defaultCustomerId) ? 'selected' : '' }}>Walk-in Customer</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" 
                                        {{ (isset($defaultCustomerId) && (string)$defaultCustomerId === (string)$customer->id) ? 'selected' : '' }}
                                        data-phone="{{ $customer->phone ?? '' }}" 
                                        data-points="{{ $customer->actual_loyalty_points ?? $customer->loyalty_points ?? 0 }}"
                                        data-email="{{ $customer->email ?? '' }}"
                                        data-address="{{ $customer->address ?? '' }}"
                                        data-name="{{ $customer->name }}">
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="button" onclick="setWalkInCustomer()" 
                                class="px-2.5 py-1.5 bg-slate-700 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold transition-all shadow-2xs flex items-center justify-center whitespace-nowrap cursor-pointer"
                                title="Reset to Walk-in Customer">
                                Walk-in
                            </button>
                            <button type="button" id="addCustomerBtn" onclick="openAddCustomerModal(event)" 
                                class="px-2.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-semibold transition-all shadow-2xs flex items-center justify-center cursor-pointer"
                                title="Add New Customer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="col-span-6 sm:col-span-3 md:col-span-2">
                        <label class="block text-slate-500 mb-1 text-[11px] font-medium">Mobile #</label>
                        <input type="text" id="customerPhone" readonly
                            value="{{ $defaultCustomer?->phone ?? '' }}"
                            class="w-full px-2 py-1 bg-slate-100 border border-slate-200 rounded-lg text-xs font-mono font-medium text-slate-700 select-all cursor-default">
                    </div>
                    <div class="col-span-6 sm:col-span-3 md:col-span-1">
                        <label class="block text-amber-700 mb-1 text-[11px] font-medium">Points</label>
                        <input type="text" id="customerPoints" readonly 
                            value="{{ $defaultCustomer ? ($defaultCustomer->actual_loyalty_points ?? $defaultCustomer->loyalty_points ?? 0) : '0' }}"
                            class="w-full px-2 py-1 bg-amber-50/80 border border-amber-200/80 rounded-lg text-xs font-mono font-bold text-amber-800 text-right select-all cursor-default">
                    </div>
                    <div class="col-span-6 sm:col-span-3 md:col-span-2">
                        <label class="block text-emerald-700 mb-1 text-[11px] font-medium">Store Credit</label>
                        <input type="text" id="customerWallet" readonly 
                            value="{{ $defaultCustomer ? number_format((float)($defaultCustomer->store_credit_balance ?? 0), 2) : '0.00' }}"
                            class="w-full px-2 py-1 bg-emerald-50/80 border border-emerald-200/80 rounded-lg text-xs font-mono font-bold text-emerald-700 text-right select-all cursor-default"
                            title="Store Credit - Due Amount">
                    </div>
                    <div class="col-span-6 sm:col-span-3 md:col-span-2">
                        <label class="block text-rose-600 mb-1 text-[11px] font-semibold">Previous Due</label>
                        <input type="text" id="customerPreviousDue" readonly 
                            value="{{ $defaultCustomer ? number_format((float)($defaultCustomer->due_balance ?? 0), 2) : '0.00' }}"
                            class="w-full px-2 py-1 bg-rose-50/80 border border-rose-200/80 rounded-lg text-xs font-mono font-bold text-rose-600 text-right select-all cursor-default"
                            title="Customer's existing total due balance">
                    </div>
                    <div class="col-span-12">
                        <div class="flex items-center space-x-1.5 text-[11px] text-slate-500">
                            <svg class="w-3.5 h-3.5 text-amber-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                            </svg>
                            <span>Loyalty rules: earn <strong class="text-slate-700">{{ number_format((float)($loyaltyPointsEarnRate ?? 1), 2) }} pt</strong> per 100 {{ $storeCurrency ?? 'BDT' }}, redeem 1 pt = <strong class="text-slate-700">{{ number_format((float)($loyaltyPointsRedeemRate ?? 1), 2) }} {{ $storeCurrency ?? 'BDT' }}</strong>.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Item Entry Area -->
            <div class="pos-inner-row min-h-0">
                <!-- Product Search (Left Sidebar) -->
                <div class="pos-catalog-panel bg-slate-50/60 p-2.5">
                    <!-- Category Filter -->
                    <select id="categoryFilter" class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 mb-2 shadow-2xs cursor-pointer">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    
                    <!-- Product Search -->
                    <div class="relative mb-2">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" id="productSearch" placeholder="Search name, SKU{{ ($hideSerialBatchField ?? false) ? ' or barcode' : ', barcode, or scan Serial/IMEI or batch' }}..."
                            class="w-full pl-8 pr-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-medium text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 shadow-2xs"
                            autofocus>
                    </div>

                    @unless($hideSerialBatchField ?? false)
                    <!-- Serial/IMEI lookup result (shown when product is found by serial) -->
                    <div id="serialLookupResult" class="hidden mb-2 p-2.5 rounded-lg text-xs border border-emerald-300 bg-emerald-50/90 shadow-2xs">
                        <div class="font-semibold text-emerald-800 mb-1 flex items-center space-x-1">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>Serial/IMEI lookup</span>
                        </div>
                        <div id="serialLookupContent" class="text-slate-700 space-y-0.5 font-mono text-[11px]"></div>
                    </div>
                    @endunless

                    <div id="productsList" class="flex-1 overflow-y-auto space-y-1.5 pr-0.5 pos-scrollbar">
                        @foreach($products as $product)
                        @php
                            $productSerial = $product->serial_number ?? '';
                            $allSerials = $productSerial;
                            $allBatches = ($product->batches ?? collect())->pluck('batch_number')->implode(' ');
                            $displayName = $product->compositeProduct?->name ?? $product->name;
                            $isCompositeProduct = $product->isComposite();
                            $unitPrice = $product->pos_unit_price ?? $product->getEffectiveSellingPrice();
                        @endphp
                        <button type="button" onclick="addProductToCart({{ $product->id }}, '{{ addslashes($displayName) }}', {{ $unitPrice }}, '{{ addslashes($product->sku ?? '') }}', {{ $product->stock_quantity }}, null, '', '')" 
                            class="w-full text-left p-2 border border-slate-200/90 rounded-xl bg-white hover:bg-amber-50/40 hover:border-amber-400 hover:shadow-sm transition-all flex items-start space-x-2.5 {{ $product->stock_quantity <= 0 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer active:scale-[0.99]' }}"
                            data-category-id="{{ $product->category_id ?? '' }}" data-product-id="{{ $product->id }}" data-sku="{{ $product->sku ?? '' }}" data-barcode="{{ $product->barcode ?? '' }}" data-serial="{{ $productSerial }}" data-serials="{{ $allSerials }}" data-batches="{{ $allBatches }}" data-bundle-name="{{ $product->compositeProduct?->name ?? '' }}" data-base-name="{{ $product->name }}" data-display-name="{{ e($displayName) }}" data-stock="{{ $product->stock_quantity }}">
                            <!-- Product Image -->
                            <div class="flex-shrink-0">
                                @if($product->image)
                                    <img src="{{ tenant_storage_url($product->image) }}" 
                                         alt="{{ $product->name }}"
                                         class="w-11 h-11 object-cover rounded-lg border border-slate-200"
                                         onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTQgMTZMMTAgMTBMMTQgMTRMMjAgOEwyMCAxNkgyMFYyMEg0VjE2WiIgZmlsbD0iI0U1RTdFQiIvPgo8Y2lyY2xlIGN4PSI2IiBjeT0iNiIgcj0iMiIgZmlsbD0iI0U1RTdFQiIvPgo8L3N2Zz4K';">
                                @else
                                    <div class="w-11 h-11 bg-slate-100 rounded-lg border border-slate-200 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                    </div>
                                @endif
                            </div>
                            <!-- Product Info -->
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-slate-900 truncate text-xs leading-snug">{{ $displayName }}</div>
                                @if($isCompositeProduct)
                                <div class="text-[10px] text-amber-700 font-medium mt-0.5"><span class="bg-amber-50 border border-amber-200 px-1 py-0.5 rounded">Bundle · {{ $product->name }}</span></div>
                                @endif
                                @if($product->is_variable)
                                <div class="text-[10px] text-violet-700 font-medium mt-0.5"><span class="bg-violet-50 border border-violet-200 px-1 py-0.5 rounded">Variable product</span></div>
                                @endif
                                @if(!empty($product->custom_field))
                                <div class="text-[10px] text-slate-600 font-medium mt-0.5"><span class="bg-slate-100 px-1 py-0.5 rounded">{{ $product->custom_field }}</span></div>
                                @endif
                                <div class="text-slate-500 text-[11px] font-mono mt-0.5">SKU: {{ $product->sku }}</div>
                                @unless($hideSerialBatchField ?? false)
                                @if($productSerial)
                                <div class="text-slate-500 text-[11px] mt-0.5 font-mono">Serial: {{ $productSerial }}</div>
                                @endif
                                @endunless
                                <div class="flex justify-between items-center mt-1 pt-1 border-t border-slate-100">
                                    <span class="text-xs font-mono font-bold text-amber-600">{{ number_format($unitPrice, 2) }} <span class="text-[10px] text-slate-400 font-normal">{{ $storeCurrency ?? 'BDT' }}</span></span>
                                    <span class="text-xs text-gray-500 font-medium {{ $product->stock_quantity > 0 ? 'text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded' : 'text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded' }}">Qty: {{ number_format($product->stock_quantity, 0) }}</span>
                                </div>
                            </div>
                        </button>
                        @endforeach
                    </div>
                </div>

                <!-- Cart Items (Center/Right) -->
                <div class="pos-cart-panel bg-white">
                    <!-- Item Entry Table -->
                    <div class="flex-1 overflow-auto pos-scrollbar">
                        <table class="w-full text-xs">
                            <thead class="bg-slate-100 text-slate-600 uppercase font-semibold text-[11px] tracking-wider sticky top-0 z-10 border-b border-slate-200 shadow-2xs">
                                <tr>
                                    <th class="px-3 py-2 text-left whitespace-nowrap">Code</th>
                                    <th class="px-3 py-2 text-left">Description</th>
                                    <th class="px-3 py-2 text-right whitespace-nowrap">Unit Price</th>
                                    <th class="px-3 py-2 text-center whitespace-nowrap">Quantity</th>
                                    @unless($hideSerialBatchField ?? false)
                                    <th class="px-3 py-2 text-left whitespace-nowrap">Serial/Batch</th>
                                    @endunless
                                </tr>
                            </thead>
                            <tbody id="cartItemsTable" class="divide-y divide-slate-100 bg-white">
                                <tr>
                                    <td colspan="{{ ($hideSerialBatchField ?? false) ? 4 : 5 }}" class="px-4 py-16 text-center text-slate-400 font-medium text-xs">
                                        <div class="flex flex-col items-center justify-center space-y-2">
                                            <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                            </div>
                                            <span class="text-sm font-semibold text-slate-600">No items in cart</span>
                                            <span class="text-xs text-slate-400">Scan barcode or pick products from the left catalog</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Section - Summary & Payment -->
        <div class="pos-right-panel bg-white border-l border-slate-200">
            <!-- Summary Section -->
            <div class="p-3 border-b border-slate-200 bg-slate-50/70 shadow-2xs shrink-0">
                <!-- Cart Header & Hold/Recall Actions -->
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/80">
                    <div class="flex items-center space-x-1.5">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                        <span class="text-xs font-bold text-slate-800">Cart Summary</span>
                        <span class="text-xs font-mono font-bold text-amber-800 bg-amber-100 border border-amber-300 px-2 py-0.5 rounded-full" id="itemsCount">0</span>
                    </div>
                    <div class="flex items-center space-x-1.5">
                        <button type="button" id="holdInvoiceBtn" title="Hold Invoice [F10]" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-all shadow-2xs flex items-center space-x-1 cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>Hold</span>
                        </button>
                        <button type="button" id="recallInvoiceBtn" title="Recall Invoice [F11]" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition-all shadow-2xs flex items-center space-x-1 cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            <span>Recall</span>
                        </button>
                    </div>
                </div>

                <!-- Promo / Coupon Code -->
                <div class="py-1.5 border-b border-slate-200/80">
                    <div class="flex items-center space-x-1.5">
                        <input type="text" id="couponCode" placeholder="Promo / Coupon code" 
                            class="flex-1 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-medium text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 shadow-2xs transition-all"
                            autocomplete="off">
                        <button type="button" id="applyCouponBtn" 
                            class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-semibold transition-colors shadow-2xs cursor-pointer">
                            Apply
                        </button>
                        <button type="button" id="removeCouponBtn" 
                            class="px-3 py-1.5 bg-rose-500 hover:bg-rose-600 text-white rounded-lg text-xs font-semibold transition-colors shadow-2xs hidden cursor-pointer">
                            Remove
                        </button>
                    </div>
                    <div id="couponMessage" class="mt-0.5 text-xs"></div>
                    <div id="couponInfo" class="mt-0.5 text-xs font-semibold text-emerald-600 hidden"></div>
                </div>

                <!-- Financial Breakdown -->
                <div class="py-1.5 space-y-1 text-xs border-b border-slate-200/80">
                    <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-slate-600">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 text-[11px]">MRP Total:</span>
                            <span class="font-mono font-semibold text-slate-800" id="mrpTotal">0.00</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 text-[11px]">(+) SD:</span>
                            <span class="font-mono font-semibold text-slate-800" id="sdAmount">0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-rose-600">
                            <span class="text-[11px]">(-) Discount:</span>
                            <span class="font-mono font-bold" id="discountAmount">0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-rose-600" id="couponDiscountRow" style="display: none;">
                            <span class="text-[11px]">(-) Coupon:</span>
                            <span class="font-mono font-bold" id="couponDiscountAmount">0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-rose-600" id="roundOffSummaryRow" style="display: none;">
                            <span class="text-[11px]">(-) Round Off:</span>
                            <span class="font-mono font-bold" id="summaryRoundOffAmount">0.00</span>
                        </div>
                    </div>
                </div>

                <!-- Highlighted Net Payable / Bill Amount (User's Concept) -->
                <div class="mt-2 p-2.5 bg-gradient-to-r from-amber-500/10 via-amber-500/15 to-amber-600/10 border border-amber-300 rounded-xl shadow-2xs flex items-center justify-between">
                    <div class="flex flex-col">
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-900 flex items-center space-x-1">
                            <span>Net Payable</span>
                        </span>
                        <span class="text-[10px] text-slate-500 font-medium">Bill Gross: <span class="font-mono font-semibold text-slate-700" id="billGrossTotal">0.00</span> {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <div class="flex items-baseline space-x-1 text-right">
                        <span class="text-xs font-bold text-amber-700">{{ $storeCurrency ?? 'BDT' }}</span>
                        <span class="text-2xl font-mono font-black text-amber-700 tracking-tight" id="finalPayableTotal">0.00</span>
                    </div>
                </div>
            </div>

            <!-- Payment / Tender Section -->
            <div class="flex-1 p-3 overflow-y-auto pos-scrollbar bg-slate-50/40" style="min-height: 0;">
                <div class="flex items-center justify-between mb-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center space-x-1.5">
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        <span>Tender & Payment</span>
                    </h3>
                    <div class="flex items-center space-x-1.5 text-xs">
                        <span class="text-[11px] text-slate-500 font-medium">Remaining Due:</span>
                        <input type="number" id="payableAmount" step="0.01" value="0.00" readonly
                            class="w-24 text-right px-2 py-0.5 bg-white border border-slate-300 rounded-lg font-mono font-bold text-xs text-rose-600 shadow-2xs">
                    </div>
                </div>

                <!-- Bank & Card Payment Methods -->
                <div class="bg-white border border-slate-200/90 rounded-xl p-2.5 shadow-xs mb-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2 flex items-center space-x-1.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        <span>Bank & Digital Methods</span>
                    </div>
                    <table class="w-full text-xs">
                        <thead class="bg-slate-100/80 text-slate-600 text-[10px] uppercase font-semibold">
                            <tr>
                                <th class="px-2 py-1 text-left rounded-l">Method</th>
                                <th class="px-2 py-1 text-right">Amount</th>
                                <th class="px-2 py-1 text-left rounded-r">Ref No</th>
                            </tr>
                        </thead>
                        <tbody id="paymentMethodsTable" class="divide-y divide-slate-100">
                            @foreach($banks ?? [] as $bank)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-2 py-1.5 text-slate-800 font-semibold text-xs whitespace-nowrap">
                                    <div class="flex items-center space-x-1.5">
                                        <span class="w-2 h-2 rounded-full bg-slate-300"></span>
                                        <span>{{ $bank->name }}</span>
                                    </div>
                                </td>
                                <td class="px-1 py-1 text-right">
                                    <input type="number" name="payment_bank_{{ $bank->id }}" step="0.01" min="0" value="0.00"
                                        class="w-full text-right px-2 py-1 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 rounded-lg text-xs font-mono font-bold text-slate-800 payment-input transition-colors shadow-2xs" data-bank-id="{{ $bank->id }}">
                                </td>
                                <td class="px-1 py-1">
                                    <input type="text" name="ref_bank_{{ $bank->id }}" placeholder="Ref #"
                                        class="w-full px-2 py-1 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 rounded-lg text-xs text-slate-700 transition-colors shadow-2xs">
                                </td>
                            </tr>
                            @endforeach
                            <tr id="walletPaymentRow" style="display: none;" class="bg-emerald-50/60">
                                <td class="px-2 py-2 text-emerald-900 font-bold text-xs">
                                    <div>Wallet Balance</div>
                                    <div class="text-[10px] text-emerald-600 font-normal font-mono" id="walletBalanceInfo">Available: 0.00</div>
                                </td>
                                <td class="px-1 py-1 text-right">
                                    <input type="number" name="payment_wallet" step="0.01" min="0" value="0.00" 
                                        class="w-full text-right px-2 py-1 bg-white border border-emerald-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 rounded-lg text-xs font-mono font-bold text-emerald-700 payment-input shadow-2xs"
                                        id="walletPaymentInput" placeholder="0.00">
                                </td>
                                <td class="px-1 py-1">
                                    <button type="button" id="useFullWalletBtn" 
                                        class="w-full px-2 py-1 bg-emerald-600 text-white rounded-lg text-xs font-semibold hover:bg-emerald-700 transition-colors shadow-2xs cursor-pointer whitespace-nowrap">
                                        Use Full
                                    </button>
                                </td>
                            </tr>
                            <tr id="emiOptionRow" class="bg-amber-50/70 hidden">
                                <td class="px-2 py-1.5 font-semibold text-amber-900 text-xs rounded-lg" colspan="3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <label class="inline-flex items-center cursor-pointer">
                                            <input type="checkbox" id="useEmiCheckbox" class="rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                                            <span class="ml-1.5 text-xs font-bold text-amber-900">EMI Plan</span>
                                        </label>
                                        <select id="emiPlanSelect" class="rounded-lg border-amber-300 text-xs py-1 px-2 bg-white hidden" style="max-width: 140px;">
                                            <option value="">Plan</option>
                                            @foreach($emiPlans ?? [] as $plan)
                                                <option value="{{ $plan->id }}" data-months="{{ $plan->months }}">{{ $plan->name }}</option>
                                            @endforeach
                                        </select>
                                        <span class="text-xs text-amber-800 font-medium">Down:</span>
                                        <input type="number" id="emiDownPayment" step="0.01" min="0" value="0.00" class="w-24 text-right border border-amber-300 rounded-lg text-xs py-1 px-2 font-mono hidden">
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Cash Tender Console (Primary Retail Flow) -->
                <div class="bg-white border border-slate-200/90 rounded-xl p-3 shadow-xs mb-3">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-slate-800 flex items-center space-x-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Cash Receive</span>
                        </label>
                        <div class="flex items-center space-x-1">
                            <button type="button" onclick="setQuickCash('exact')" 
                                class="px-2 py-0.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-md text-[11px] font-bold transition-all shadow-2xs cursor-pointer">
                                Exact
                            </button>
                            <button type="button" onclick="setQuickCash('add', 100)" 
                                class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md text-[11px] font-semibold transition-all shadow-2xs cursor-pointer">
                                +100
                            </button>
                            <button type="button" onclick="setQuickCash('add', 500)" 
                                class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md text-[11px] font-semibold transition-all shadow-2xs cursor-pointer">
                                +500
                            </button>
                            <button type="button" onclick="setQuickCash('add', 1000)" 
                                class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md text-[11px] font-semibold transition-all shadow-2xs cursor-pointer">
                                +1000
                            </button>
                        </div>
                    </div>
                    <div class="relative mb-2">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 font-bold text-xs">
                            {{ $storeCurrency ?? 'BDT' }}
                        </div>
                        <input type="number" id="cashReceive" step="0.01" min="0" value="0.00" 
                            class="w-full pl-12 pr-3 py-2 bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 rounded-xl text-base font-mono font-bold text-slate-900 transition-all text-right shadow-2xs">
                    </div>

                    <!-- Soothing Change Due Banner -->
                    <div class="bg-emerald-50/80 border border-emerald-200 rounded-lg p-2 flex items-center justify-between">
                        <div class="flex items-center space-x-1.5">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span class="text-xs font-bold text-emerald-900">Change Due:</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <input type="number" id="changeAmount" step="0.01" value="0.00" readonly
                                class="w-24 text-right px-2 py-0.5 bg-white border border-emerald-300 rounded-md font-mono font-black text-sm text-emerald-700 shadow-2xs">
                            <label class="inline-flex items-center space-x-1 text-[11px] text-emerald-800 cursor-pointer">
                                <input type="checkbox" id="changeReturnedCheckbox"
                                    class="rounded border-emerald-400 text-emerald-600 focus:ring-emerald-500" checked>
                                <span class="text-[10px] leading-tight text-emerald-700 font-medium whitespace-nowrap">Cash given</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Footer Details (Round Off Waived Fraction) -->
                <div class="flex items-center justify-between text-slate-500 px-1 text-xs">
                    <span class="text-[11px]">Round Off Waived:</span>
                    <div class="flex items-center space-x-1">
                        <input type="number" id="roundOff" step="0.01" min="0" value="0.00" readonly
                            class="w-16 text-right px-1.5 py-0.5 bg-slate-100 border-0 rounded text-xs font-mono font-semibold text-rose-500">
                        <span class="text-[10px] text-slate-400">{{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Section -->
    <div class="bg-white border-t border-slate-200 px-3 py-2 flex flex-col md:flex-row items-center justify-between shadow-lg shrink-0 gap-3" style="min-height: 5.5rem;">
        <!-- Left: Free Items & Agent Info -->
        <div class="w-full md:w-2/3 flex flex-col sm:flex-row gap-3">
            <!-- Free Items -->
            <div class="flex-1 bg-slate-50/70 border border-slate-200/80 rounded-xl p-2">
                <div class="flex items-center justify-between mb-1.5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center space-x-1">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"></path></svg>
                        <span>FREE ITEMS</span>
                    </h4>
                    <button type="button" onclick="openFreeItemModal()" 
                        class="px-2 py-0.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-xs font-semibold transition-colors shadow-2xs flex items-center space-x-1 cursor-pointer"
                        title="Add Free Item">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Add</span>
                    </button>
                </div>
                <div class="max-h-16 overflow-y-auto pos-scrollbar">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-200/70 text-slate-700 uppercase font-semibold text-[10px] sticky top-0">
                            <tr>
                                <th class="px-2 py-0.5 text-left rounded-l">Code</th>
                                <th class="px-2 py-0.5 text-left">Description</th>
                                <th class="px-2 py-0.5 text-center">Qty</th>
                                <th class="px-2 py-0.5 text-center rounded-r">Action</th>
                            </tr>
                        </thead>
                        <tbody id="freeItemsTable" class="divide-y divide-slate-100 bg-white">
                            <tr>
                                <td colspan="4" class="px-2 py-1.5 text-center text-slate-400 text-xs font-medium">No free items</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Agent Info -->
            <div class="flex-1 bg-slate-50/70 border border-slate-200/80 rounded-xl p-2">
                <div class="flex items-center justify-between mb-1">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Source & Salesperson</h4>
                </div>
                <div class="flex flex-wrap items-center gap-3 mb-1.5">
                    <label class="text-[11px] text-slate-500 font-medium">Source:</label>
                    <label class="inline-flex items-center space-x-1 cursor-pointer">
                        <input type="checkbox" name="source" value="leaflet" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 text-xs w-3.5 h-3.5">
                        <span class="text-xs text-slate-700">Leaflet</span>
                    </label>
                    <label class="inline-flex items-center space-x-1 cursor-pointer">
                        <input type="checkbox" name="source" value="na" checked class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 text-xs w-3.5 h-3.5">
                        <span class="text-xs text-slate-700">NA</span>
                    </label>
                    <label class="inline-flex items-center space-x-1 cursor-pointer">
                        <input type="checkbox" name="source" value="sms" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 text-xs w-3.5 h-3.5">
                        <span class="text-xs text-slate-700">SMS</span>
                    </label>
                </div>
                <div class="relative">
                    <input type="text" value="{{ auth()->user()?->name ?? 'Salesperson' }}" readonly
                        class="w-full px-2.5 py-1 bg-slate-100 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 cursor-not-allowed">
                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] text-slate-400">Salesperson</span>
                </div>
            </div>
        </div>
        <!-- Right: Action Buttons -->
        <div class="w-full md:w-1/3 flex justify-end items-center space-x-2">
            <button type="button" id="voidBtn" class="px-4 py-2.5 bg-rose-50 hover:bg-rose-100 active:scale-95 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs transition-all shadow-2xs cursor-pointer">
                VOID
            </button>
            <button type="button" id="exitBtn" onclick="window.location.href='/dashboard'" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 border border-slate-200 rounded-xl font-semibold text-xs transition-all shadow-2xs cursor-pointer">
                EXIT
            </button>
            <button type="button" id="completeOrderBtn" class="flex-1 sm:flex-initial px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 active:scale-95 text-white rounded-xl font-bold text-sm shadow-md hover:shadow-emerald-500/25 transition-all flex items-center justify-center space-x-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                <span>COMPLETE & PRINT</span>
            </button>
        </div>
    </div>

    <!-- Free Item Selection Modal - Inside posContainer for fullscreen support -->
    <div id="freeItemModal" style="display: none; background-color: rgba(15, 23, 42, 0.45); backdrop-filter: blur(2px);" class="fixed inset-0 z-[99998] items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full border border-gray-200 max-h-[80vh] flex flex-col overflow-hidden">
        <div class="bg-gradient-to-r from-green-600 to-emerald-600 text-white px-4 py-3 flex items-center justify-between shadow-sm">
            <h3 class="text-xs font-bold uppercase tracking-wider flex items-center">
                <i class="fas fa-gift mr-2"></i>Add Free Item
            </h3>
            <button type="button" onclick="closeFreeItemModal()" class="text-green-100 hover:text-white transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        <div class="p-4 flex-1 overflow-hidden flex flex-col">
            <!-- Search Input -->
            <div class="mb-3">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Search Product</label>
                <input type="text" id="freeItemSearch" 
                    class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:border-green-500 focus:ring-1 focus:ring-green-500 shadow-xs"
                    placeholder="Type product name or SKU..."
                    autocomplete="off">
            </div>
            
            <!-- Product List -->
            <div class="flex-1 overflow-y-auto border border-gray-200 rounded-lg" style="max-height: 280px;">
                <div id="freeItemProductList" class="divide-y divide-gray-200">
                    <div class="px-3 py-4 text-center text-gray-500 text-xs">
                        Type to search for products...
                    </div>
                </div>
            </div>
            
            <!-- Selected Item Info -->
            <div id="freeItemSelectedInfo" class="mt-3 p-3 bg-green-50 border border-green-200 rounded-lg hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-green-800" id="freeItemSelectedName">Selected Product</p>
                        <p class="text-[11px] text-green-600" id="freeItemSelectedSku">SKU: N/A</p>
                    </div>
                    <div class="flex items-center space-x-2">
                        <label class="text-xs font-semibold text-gray-700">Qty:</label>
                        <input type="number" id="freeItemQuantity" value="1" min="1" step="1"
                            class="w-16 px-2 py-1 border border-gray-300 rounded-lg text-xs text-center focus:border-green-500 shadow-xs">
                    </div>
                </div>
            </div>
            
            <!-- Reason Field -->
            <div id="freeItemReasonSection" class="mt-3 hidden">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Reason (Optional)</label>
                <input type="text" id="freeItemReason" 
                    class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:border-green-500 focus:ring-1 focus:ring-green-500 shadow-xs"
                    placeholder="e.g., Promotional offer, Customer complaint...">
            </div>
        </div>
        <div class="border-t border-gray-100 px-4 py-3 flex space-x-2 bg-gray-50/50">
            <button type="button" onclick="closeFreeItemModal()" 
                class="flex-1 px-3 py-2 bg-gray-200 text-gray-700 hover:bg-gray-300 rounded-lg text-xs font-semibold transition-colors">
                Cancel
            </button>
            <button type="button" onclick="addSelectedFreeItem()" id="addFreeItemBtn"
                class="flex-1 px-3 py-2 bg-green-600 text-white rounded-lg text-xs font-semibold hover:bg-green-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed shadow-md" disabled>
                <i class="fas fa-plus mr-1"></i>Add Free Item
            </button>
        </div>
    </div>
    </div>

    <!-- Add Customer Modal - Inside posContainer for fullscreen support -->
    <div id="addCustomerModal" style="display: none; background-color: rgba(15, 23, 42, 0.45); backdrop-filter: blur(2px);" class="fixed inset-0 z-[99998] items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-sm w-full border border-gray-200 overflow-hidden transform transition-all animate-scale-in">
        <div class="bg-gradient-to-r from-orange-500 to-orange-600 text-white px-4 py-3 flex items-center justify-between shadow-sm">
            <div class="flex items-center space-x-2">
                <i class="fas fa-user-plus text-xs"></i>
                <h3 class="text-xs font-bold uppercase tracking-wider">Add New Customer</h3>
            </div>
            <button type="button" onclick="closeAddCustomerModal()" class="text-orange-100 hover:text-white transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        <form id="addCustomerForm" class="p-4 space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Customer Name</label>
                <input type="text" id="newCustomerName"
                    class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs"
                    placeholder="Leave empty for auto-name">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Mobile Number <span class="text-red-500">*</span></label>
                <input type="text" id="newCustomerPhone" required
                    class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs font-mono"
                    placeholder="01XXXXXXXXX">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                <input type="email" id="newCustomerEmail"
                    class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs"
                    placeholder="email@example.com">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Address</label>
                <input type="text" id="newCustomerAddress"
                    class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs"
                    placeholder="Customer address">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Assigned Staff / Employee</label>
                <select id="newCustomerAssignedEmployee"
                    class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs {{ empty($canAssignAnyStaff) ? 'bg-gray-50 cursor-not-allowed pointer-events-none' : '' }}"
                    {{ empty($canAssignAnyStaff) ? 'disabled' : '' }}>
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
                    <p class="mt-1 text-[10px] text-gray-500 italic">Automatically assigned to your staff account.</p>
                @endif
            </div>
            <div class="flex space-x-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="closeAddCustomerModal()" 
                    class="flex-1 px-3 py-2 bg-gray-100 text-gray-700 hover:bg-gray-200 rounded-lg text-xs font-semibold transition-colors">
                    Cancel
                </button>
                <button type="submit" 
                    class="flex-1 px-3 py-2 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white rounded-lg text-xs font-semibold shadow-md transition-colors">
                    Add Customer
                </button>
            </div>
        </form>
    </div>
    </div>

    <!-- Toast Notification Container - Inside POS for fullscreen support -->
    <div id="toastContainer" class="fixed top-4 right-4 z-[99999] flex flex-col space-y-2 max-w-md"></div>

</div>
<!-- End of posContainer -->

<script>
// Custom Toast Notification System
function showToast(message, type = 'info', duration = 3000) {
    const toastContainer = document.getElementById('toastContainer');
    const toastId = 'toast-' + Date.now();
    
    const typeConfig = {
        success: {
            bg: 'bg-green-500',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>`
        },
        error: {
            bg: 'bg-red-500',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>`
        },
        warning: {
            bg: 'bg-yellow-500',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>`
        },
        info: {
            bg: 'bg-blue-500',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>`
        }
    };
    
    const config = typeConfig[type] || typeConfig.info;
    
    const toast = document.createElement('div');
    toast.id = toastId;
    toast.className = `${config.bg} text-white px-4 py-3 rounded-lg shadow-xl flex items-center space-x-3 transform transition-all duration-300 ease-in-out opacity-0 translate-x-full`;
    
    toast.innerHTML = `
        <div class="flex-shrink-0">
            ${config.icon}
        </div>
        <div class="flex-1 text-sm font-medium">
            ${message}
        </div>
        <button onclick="closeToast('${toastId}')" class="flex-shrink-0 text-white hover:text-gray-200 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

// Custom Confirm Dialog
function showConfirm(message, callback) {
    const confirmId = 'confirm-' + Date.now();
    const overlay = document.createElement('div');
    overlay.id = confirmId + '-overlay';
    overlay.className = 'fixed inset-0 bg-gray-900 bg-opacity-50 z-[99999] flex items-center justify-center';
    
    overlay.innerHTML = `
        <div class="bg-white rounded-lg shadow-2xl max-w-md w-full mx-4 border-2 border-gray-600 transform transition-all">
            <div class="bg-orange-500 text-white px-4 py-3 rounded-t-lg">
                <h3 class="text-base font-bold">Confirm</h3>
            </div>
            <div class="p-4">
                <p class="text-sm text-gray-700 mb-4">${message}</p>
                <div class="flex space-x-2 justify-end">
                    <button onclick="closeConfirm('${confirmId}', false)" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded text-sm font-semibold hover:bg-gray-400 transition-colors">
                        Cancel
                    </button>
                    <button onclick="closeConfirm('${confirmId}', true)" 
                        class="px-4 py-2 bg-orange-500 text-white rounded text-sm font-semibold hover:bg-orange-600 transition-colors">
                        Confirm
                    </button>
                </div>
            </div>
        </div>
    `;
    
    // Append to POS container if in fullscreen, otherwise to body
    const posContainer = document.getElementById('posContainer');
    const isFullscreen = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
    
    if (isFullscreen && posContainer) {
        posContainer.appendChild(overlay);
    } else {
        document.body.appendChild(overlay);
    }
    
    window.confirmCallbacks = window.confirmCallbacks || {};
    window.confirmCallbacks[confirmId] = callback;
}

function closeConfirm(confirmId, result) {
    const overlay = document.getElementById(confirmId + '-overlay');
    if (overlay) {
        overlay.remove();
        if (window.confirmCallbacks && window.confirmCallbacks[confirmId]) {
            window.confirmCallbacks[confirmId](result);
            delete window.confirmCallbacks[confirmId];
        }
    }
}

// Custom Prompt Dialog
function showPrompt(message, defaultValue = '', callback) {
    const promptId = 'prompt-' + Date.now();
    const overlay = document.createElement('div');
    overlay.id = promptId + '-overlay';
    overlay.className = 'fixed inset-0 bg-gray-900 bg-opacity-50 z-[99999] flex items-center justify-center';
    
    overlay.innerHTML = `
        <div class="bg-white rounded-lg shadow-2xl max-w-md w-full mx-4 border-2 border-gray-600 transform transition-all">
            <div class="bg-orange-500 text-white px-4 py-3 rounded-t-lg">
                <h3 class="text-base font-bold">Input</h3>
            </div>
            <div class="p-4">
                <p class="text-sm text-gray-700 mb-3">${message}</p>
                <input type="text" id="${promptId}-input" value="${defaultValue}" 
                    class="w-full px-3 py-2 border-2 border-gray-500 rounded text-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500 mb-4">
                <div class="flex space-x-2 justify-end">
                    <button onclick="closePrompt('${promptId}', null)" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded text-sm font-semibold hover:bg-gray-400 transition-colors">
                        Cancel
                    </button>
                    <button onclick="closePrompt('${promptId}', document.getElementById('${promptId}-input').value)" 
                        class="px-4 py-2 bg-orange-500 text-white rounded text-sm font-semibold hover:bg-orange-600 transition-colors">
                        OK
                    </button>
                </div>
            </div>
        </div>
    `;
    
    // Append to POS container if in fullscreen, otherwise to body
    const posContainer = document.getElementById('posContainer');
    const isFullscreen = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
    
    if (isFullscreen && posContainer) {
        posContainer.appendChild(overlay);
    } else {
        document.body.appendChild(overlay);
    }
    
    // Focus input
    setTimeout(() => {
        const input = document.getElementById(promptId + '-input');
        if (input) {
            input.focus();
            input.select();
        }
    }, 100);
    
    // Enter key to submit
    const input = document.getElementById(promptId + '-input');
    if (input) {
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                closePrompt(promptId, this.value);
            } else if (e.key === 'Escape') {
                closePrompt(promptId, null);
            }
        });
    }
    
    window.promptCallbacks = window.promptCallbacks || {};
    window.promptCallbacks[promptId] = callback;
}

function closePrompt(promptId, result) {
    const overlay = document.getElementById(promptId + '-overlay');
    if (overlay) {
        overlay.remove();
        if (window.promptCallbacks && window.promptCallbacks[promptId]) {
            window.promptCallbacks[promptId](result);
            delete window.promptCallbacks[promptId];
        }
    }
}

// Replace browser alerts with custom notifications
const originalAlert = window.alert;
window.alert = function(message) {
    showToast(message, 'info', 4000);
};

const products = {!! json_encode($products->map(function($product) {
    $displayName = $product->compositeProduct?->name ?? $product->name;
    $allSerials = $product->serial_number ?? '';
    $allBatches = ($product->batches ?? collect())->pluck('batch_number')->implode(' ');
    return [
        'id' => $product->id,
        'name' => $displayName,
        'base_name' => $product->name,
        'bundle_name' => $product->compositeProduct?->name,
        'sku' => $product->sku,
        'barcode' => $product->barcode ?? '',
        'custom_field' => $product->custom_field ?? '',
        'serial_number' => $product->serial_number ?? '',
        'serials' => $allSerials,
        'batches' => $allBatches,
        'selling_price' => (float) ($product->pos_unit_price ?? $product->getEffectiveSellingPrice()),
        'stock_quantity' => (float)$product->stock_quantity,
        'image' => tenant_storage_url($product->image),
        'category_id' => $product->category_id ?? null,
        'product_type' => $product->product_type ?? 'simple',
        'is_variable' => $product->is_variable ?? false,
        'is_composite' => $product->isComposite(),
    ];
})->values()->all()) !!};

let cart = [];
let freeItems = []; // Store free items separately from cart
let selectedFreeItem = null; // Currently selected free item in modal
let selectedCustomerId = null;
let selectedWarehouseId = document.getElementById('warehouseSelect').value;
let appliedCoupon = null; // Store applied coupon data

// Add Customer Modal Functions
window.openAddCustomerModal = function(e) {
    if (e && typeof e.preventDefault === 'function') e.preventDefault();
    if (e && typeof e.stopPropagation === 'function') e.stopPropagation();
    const modal = document.getElementById('addCustomerModal');
    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => {
            document.getElementById('newCustomerName')?.focus();
        }, 50);
    }
};

window.closeAddCustomerModal = function(e) {
    if (e && typeof e.preventDefault === 'function') e.preventDefault();
    if (e && typeof e.stopPropagation === 'function') e.stopPropagation();
    const modal = document.getElementById('addCustomerModal');
    if (modal) {
        modal.style.display = 'none';
        document.getElementById('addCustomerForm')?.reset();
        const empSelect = document.getElementById('newCustomerAssignedEmployee');
        if (empSelect) empSelect.value = '{{ $defaultEmployeeId ?? "" }}';
    }
};

// ==================== FREE ITEMS FUNCTIONALITY ====================

// Open Free Item Modal
function openFreeItemModal() {
    const modal = document.getElementById('freeItemModal');
    if (modal) {
        modal.style.display = 'flex';
        const searchInput = document.getElementById('freeItemSearch');
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
        }
        selectedFreeItem = null;
        resetFreeItemModal();
        updateFreeItemProductList('');
    }
}

// Close Free Item Modal
function closeFreeItemModal() {
    const modal = document.getElementById('freeItemModal');
    if (modal) {
        modal.style.display = 'none';
    }
    resetFreeItemModal();
}

// Reset Free Item Modal
function resetFreeItemModal() {
    selectedFreeItem = null;
    document.getElementById('freeItemSelectedInfo').classList.add('hidden');
    document.getElementById('freeItemReasonSection').classList.add('hidden');
    document.getElementById('addFreeItemBtn').disabled = true;
    document.getElementById('freeItemQuantity').value = 1;
    document.getElementById('freeItemReason').value = '';
}

// Search Free Item Products
document.getElementById('freeItemSearch').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase().trim();
    updateFreeItemProductList(searchTerm);
});

// Update Free Item Product List
function updateFreeItemProductList(searchTerm) {
    const container = document.getElementById('freeItemProductList');
    
    if (!searchTerm || searchTerm.length < 2) {
        container.innerHTML = '<div class="px-3 py-4 text-center text-gray-500 text-sm">Type at least 2 characters to search...</div>';
        return;
    }
    
    // Filter products based on search
    const filteredProducts = products.filter(p => {
        const name = (p.name || '').toLowerCase();
        const sku = (p.sku || '').toLowerCase();
        return name.includes(searchTerm) || sku.includes(searchTerm);
    }).slice(0, 20); // Limit to 20 results
    
    if (filteredProducts.length === 0) {
        container.innerHTML = '<div class="px-3 py-4 text-center text-gray-500 text-sm">No products found</div>';
        return;
    }
    
    container.innerHTML = filteredProducts.map(product => `
        <div class="px-3 py-2 hover:bg-green-50 cursor-pointer flex items-center justify-between transition-colors"
            onclick="selectFreeItem(${product.id}, '${escapeHtml(product.name)}', '${escapeHtml(product.sku || 'N/A')}', ${product.stock_quantity || 0})">
            <div>
                <p class="text-sm font-medium text-gray-900">${escapeHtml(product.name)}</p>
                <p class="text-xs text-gray-500">SKU: ${escapeHtml(product.sku || 'N/A')} | Stock: ${product.stock_quantity || 0}</p>
            </div>
            <div class="text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
            </div>
        </div>
    `).join('');
}

// Escape HTML for safe display
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML.replace(/'/g, "\\'");
}

// Select Free Item
function selectFreeItem(productId, productName, productSku, stock) {
    selectedFreeItem = {
        product_id: productId,
        product_name: productName.replace(/\\'/g, "'"),
        product_sku: productSku.replace(/\\'/g, "'"),
        stock: stock
    };
    
    document.getElementById('freeItemSelectedName').textContent = selectedFreeItem.product_name;
    document.getElementById('freeItemSelectedSku').textContent = 'SKU: ' + selectedFreeItem.product_sku;
    document.getElementById('freeItemSelectedInfo').classList.remove('hidden');
    document.getElementById('freeItemReasonSection').classList.remove('hidden');
    document.getElementById('addFreeItemBtn').disabled = false;
    document.getElementById('freeItemQuantity').value = 1;
    document.getElementById('freeItemQuantity').focus();
}

// Add Selected Free Item
function addSelectedFreeItem() {
    if (!selectedFreeItem) {
        showToast('Please select a product first!', 'warning', 3000);
        return;
    }
    
    const quantity = parseInt(document.getElementById('freeItemQuantity').value) || 1;
    const reason = document.getElementById('freeItemReason').value.trim();
    
    if (quantity <= 0) {
        showToast('Quantity must be at least 1!', 'warning', 3000);
        return;
    }
    
    // Check if free item already exists in the list
    const existingIndex = freeItems.findIndex(item => item.product_id === selectedFreeItem.product_id);
    
    if (existingIndex >= 0) {
        // Update quantity
        freeItems[existingIndex].quantity += quantity;
        if (reason) {
            freeItems[existingIndex].reason = reason;
        }
    } else {
        // Add new free item
        freeItems.push({
            product_id: selectedFreeItem.product_id,
            product_name: selectedFreeItem.product_name,
            product_sku: selectedFreeItem.product_sku,
            quantity: quantity,
            reason: reason,
            unit_price: 0 // Free items have 0 price
        });
    }
    
    updateFreeItemsTable();
    closeFreeItemModal();
    showToast('Free item added successfully!', 'success', 3000);
}

// Update Free Items Table Display
function updateFreeItemsTable() {
    const tbody = document.getElementById('freeItemsTable');
    
    if (freeItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="px-2 py-1.5 text-center text-slate-400 text-xs font-medium">No free items</td></tr>';
        return;
    }
    
    tbody.innerHTML = freeItems.map((item, index) => `
        <tr class="hover:bg-emerald-50/50 transition-colors">
            <td class="px-2 py-1 text-xs font-mono font-semibold text-slate-700">${escapeHtmlDisplay(item.product_sku)}</td>
            <td class="px-2 py-1 text-xs text-slate-900" title="${escapeHtmlDisplay(item.reason || '')}">
                ${escapeHtmlDisplay(item.product_name)}
                ${item.reason ? '<span class="text-emerald-600 text-[10px] font-bold ml-0.5" title="' + escapeHtmlDisplay(item.reason) + '">*</span>' : ''}
            </td>
            <td class="px-2 py-1 text-center">
                <div class="inline-flex items-center justify-center space-x-1 bg-slate-100 p-0.5 rounded-lg border border-slate-200">
                    <button onclick="updateFreeItemQty(${index}, -1)" class="w-5 h-5 bg-white rounded text-xs hover:bg-slate-200 flex items-center justify-center font-bold text-slate-700 shadow-2xs cursor-pointer">-</button>
                    <span class="w-7 text-center text-xs font-mono font-bold text-slate-800">${item.quantity}</span>
                    <button onclick="updateFreeItemQty(${index}, 1)" class="w-5 h-5 bg-white rounded text-xs hover:bg-slate-200 flex items-center justify-center font-bold text-slate-700 shadow-2xs cursor-pointer">+</button>
                </div>
            </td>
            <td class="px-2 py-1 text-center">
                <button onclick="removeFreeItem(${index})" class="text-rose-500 hover:text-rose-700 p-1 rounded hover:bg-rose-50 transition-colors cursor-pointer" title="Remove">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                </button>
            </td>
        </tr>
    `).join('');
}

// Helper for safe display
function escapeHtmlDisplay(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Update Free Item Quantity
function updateFreeItemQty(index, change) {
    if (index < 0 || index >= freeItems.length) return;
    
    const newQty = freeItems[index].quantity + change;
    if (newQty <= 0) {
        removeFreeItem(index);
    } else {
        freeItems[index].quantity = newQty;
        updateFreeItemsTable();
    }
}

// Set Free Item Quantity
function setFreeItemQty(index, value) {
    if (index < 0 || index >= freeItems.length) return;
    
    const newQty = parseInt(value) || 0;
    if (newQty <= 0) {
        removeFreeItem(index);
    } else {
        freeItems[index].quantity = newQty;
        updateFreeItemsTable();
    }
}

// Remove Free Item
function removeFreeItem(index) {
    if (index < 0 || index >= freeItems.length) return;
    
    freeItems.splice(index, 1);
    updateFreeItemsTable();
    showToast('Free item removed', 'info', 2000);
}

// Clear All Free Items
function clearFreeItems() {
    freeItems = [];
    updateFreeItemsTable();
}

// ==================== END FREE ITEMS FUNCTIONALITY ====================

// Add Customer Form Submission
document.getElementById('addCustomerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const name = document.getElementById('newCustomerName').value.trim();
    const phone = document.getElementById('newCustomerPhone').value.trim();
    const email = document.getElementById('newCustomerEmail').value.trim();
    const address = document.getElementById('newCustomerAddress').value.trim();
    const assignedEmployeeId = document.getElementById('newCustomerAssignedEmployee')?.value || null;
    
    // Phone is required and must be unique
    if (!phone) {
        showToast('Please enter customer phone number. It must be unique.', 'warning', 3000);
        return;
    }
    
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch('{{ route("pos.customers.quick-create") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || ''
            },
            body: JSON.stringify({
                name: name,
                phone: phone || null,
                email: email || null,
                address: address || null,
                assigned_employee_id: assignedEmployeeId ? parseInt(assignedEmployeeId) : null
            })
        });
        
        const result = await response.json();
        
        if (response.ok && (result.success !== false)) {
            const customer = result.data || result;
            
            // Add new customer to dropdown
            const customerSelect = document.getElementById('customerSelect');
            const newOption = document.createElement('option');
            newOption.value = customer.id;
            newOption.dataset.phone = customer.phone || '';
            newOption.dataset.points = customer.loyalty_points || 0;
            newOption.dataset.email = customer.email || '';
            newOption.dataset.address = customer.address || '';
            newOption.dataset.name = customer.name;
            newOption.textContent = customer.name;
            
            // Insert before "Walk-in" option
            customerSelect.insertBefore(newOption, customerSelect.options[1]);
            
            // Select the new customer
            customerSelect.value = customer.id;
            updateCustomerFields(newOption);
            
            // Close modal and clear form
            closeAddCustomerModal();
            
            // Focus product search for quick entry
            document.getElementById('productSearch').focus();
        } else {
            let errorMsg = result.message || result.error || (result.errors?.phone?.[0]) || (result.data?.message) || 'Failed to create customer';

            // Custom message when phone is already taken
            if (result.errors && result.errors.phone && result.errors.phone[0] && result.errors.phone[0].toLowerCase().includes('has already been taken')) {
                errorMsg = 'This phone number is already saved for another customer. Please use the Customer search box and search by this phone number to select that customer.';
            }

            showToast(errorMsg, 'error', 4000);
        }
    } catch (error) {
        console.error('Add customer error:', error);
        showToast('An error occurred while creating the customer. Please try again.', 'error', 4000);
    }
});

// Close modal on outside click
const addCustomerModalEl = document.getElementById('addCustomerModal');
if (addCustomerModalEl) {
    addCustomerModalEl.addEventListener('click', function(e) {
        if (e.target === this) {
            closeAddCustomerModal();
        }
    });
}

const freeItemModalEl = document.getElementById('freeItemModal');
if (freeItemModalEl) {
    freeItemModalEl.addEventListener('click', function(e) {
        if (e.target === this) {
            closeFreeItemModal();
        }
    });
}

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    const modal = document.getElementById('addCustomerModal');
    if (e.key === 'Escape' && modal && modal.style.display !== 'none') {
        closeAddCustomerModal();
    }
    const freeModal = document.getElementById('freeItemModal');
    if (e.key === 'Escape' && freeModal && freeModal.style.display !== 'none') {
        closeFreeItemModal();
    }
});

// Warehouse Selection
// Function to refresh product stock from server
async function refreshProductStock() {
    const warehouseId = document.getElementById('warehouseSelect').value;
    
    try {
        const response = await fetch('{{ route("pos.refresh-stock") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                warehouse_id: warehouseId
            })
        });
        
        const result = await response.json();
        
        if (result.success && result.data) {
            // Update products array with new stock quantities
            result.data.forEach(stockUpdate => {
                const product = products.find(p => p.id === stockUpdate.id);
                if (product) {
                    product.stock_quantity = stockUpdate.stock_quantity;
                    
                    // Update the product button in the UI
                    const productButton = document.querySelector(`button[onclick*="addProductToCart(${product.id}"]`);
                    if (productButton) {
                        // Update stock quantity display
                        const stockSpan = productButton.querySelector('.text-xs.text-gray-500');
                        if (stockSpan) {
                            stockSpan.textContent = `Qty: ${Math.round(product.stock_quantity)}`;
                        }
                        
                        // Update button state (enabled/disabled)
                        productButton.setAttribute('data-stock', String(product.stock_quantity));
                        if (product.stock_quantity <= 0) {
                            productButton.classList.add('opacity-50', 'cursor-not-allowed');
                            productButton.classList.remove('hover:bg-orange-50', 'hover:border-orange-500');
                        } else {
                            productButton.classList.remove('opacity-50', 'cursor-not-allowed');
                            productButton.classList.add('hover:bg-orange-50', 'hover:border-orange-500');
                        }
                        
                        // Update onclick attribute with new stock value (keep serial_number if present)
                        const onclickAttr = productButton.getAttribute('onclick');
                        if (onclickAttr) {
                            const serialArg = (product.serial_number || '').replace(/'/g, "\\'");
                            const newOnclick = onclickAttr.replace(
                                /addProductToCart\([^)]+\)/,
                                `addProductToCart(${product.id}, '${product.name.replace(/'/g, "\\'")}', ${product.selling_price}, '${product.sku}', ${product.stock_quantity}, null, '${serialArg}')`
                            );
                            productButton.setAttribute('onclick', newOnclick);
                        }
                    }
                }
            });
            
            filterProducts();
            
            // Update cart items stock if they exist
            cart.forEach(item => {
                const product = products.find(p => p.id === item.product_id);
                if (product) {
                    item.stock = product.stock_quantity;
                }
            });
            
            updateCart(); // Refresh cart display with updated stock
            
            showToast('Product stock updated', 'success', 2000);
        }
    } catch (error) {
        console.error('Error refreshing product stock:', error);
        showToast('Failed to refresh product stock', 'error', 3000);
    }
}

document.getElementById('warehouseSelect').addEventListener('change', async function() {
    // Refresh product stock when warehouse changes
    refreshProductStock();
    selectedWarehouseId = this.value;
    document.getElementById('outletName').textContent = this.options[this.selectedIndex].text;
    // Refresh batch numbers for cart items that have no serial/IMEI (batches are per-warehouse)
    for (let i = 0; i < cart.length; i++) {
        await refreshBatchesForItem(i);
    }
    updateCart();
});

// Customer Selection
document.getElementById('customerSelect').addEventListener('change', function() {
    console.log('Customer select changed to:', this.value); // Debug log
    const selectedOption = this.options[this.selectedIndex];
    console.log('Selected option:', selectedOption); // Debug log
    updateCustomerFields(selectedOption);
});

// Also trigger on initial load if customer is already selected (or pre-filled from URL, e.g. Refund modal "New sale")
document.addEventListener('DOMContentLoaded', function() {
    const customerSelect = document.getElementById('customerSelect');
    const defaultCustomerInput = document.getElementById('posDefaultCustomerId');
    if (defaultCustomerInput && defaultCustomerInput.value && customerSelect) {
        customerSelect.value = defaultCustomerInput.value;
    }
    if (customerSelect) {
        const idx = customerSelect.selectedIndex >= 0 ? customerSelect.selectedIndex : 0;
        updateCustomerFields(customerSelect.options[idx]);
    }
    filterProducts();
});

// Update Customer Fields Function
async function updateCustomerFields(selectedOption) {
    if (!selectedOption) {
        selectedOption = document.getElementById('customerSelect').options[document.getElementById('customerSelect').selectedIndex];
    }
    
    selectedCustomerId = selectedOption.value || null;
    console.log('updateCustomerFields called with customer ID:', selectedCustomerId); // Debug log

    // Update customer search input to match current selection
    const searchInput = document.getElementById('customerSearch');
    if (searchInput) {
        searchInput.value = selectedOption.value ? (selectedOption.dataset.name || selectedOption.text).trim() : '';
    }
    
    // Update phone
    if (selectedOption.dataset.phone) {
        document.getElementById('customerPhone').value = selectedOption.dataset.phone;
    } else {
        document.getElementById('customerPhone').value = '';
    }
    
    // Update points
    const points = selectedOption.dataset.points || 0;
    document.getElementById('customerPoints').value = parseFloat(points).toFixed(0);
    
    // Load wallet info if customer is selected
    if (selectedCustomerId) {
        // Show loading state
        const walletInput = document.getElementById('customerWallet');
        if (walletInput) {
            walletInput.value = 'Loading...';
            walletInput.classList.remove('text-red-600', 'text-green-600');
            walletInput.classList.add('text-gray-500');
        }
        const dueInput = document.getElementById('customerPreviousDue');
        if (dueInput) {
            dueInput.value = '...';
            dueInput.classList.remove('text-rose-600', 'font-bold');
            dueInput.classList.add('text-gray-500');
        }
        
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            // Use tenant web route (has proper tenant context)
            const walletUrl = `/pos/customers/${selectedCustomerId}/wallet`;
            console.log('Fetching wallet from:', walletUrl); // Debug log
            
            const response = await fetch(walletUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin' // Include cookies for session/auth
            });
            
            console.log('Wallet API Response Status:', response.status, response.statusText); // Debug log
            
            if (response.ok) {
                const data = await response.json();
                console.log('Wallet API Response:', data); // Debug log
                
                if (data.success && data.data) {
                    const wallet = data.data;
                    // Store current wallet summary for later use in receipt printing
                    window.currentCustomerWallet = wallet;
                    const walletBalance = parseFloat(wallet.wallet_balance || 0);
                    const storeCredit = parseFloat(wallet.store_credit_balance || 0);
                    const totalDue = parseFloat(wallet.total_due || 0);
                    // Only store credit can be deducted at POS; refund_owed must be added as credit first
                    const maxWalletPayment = parseFloat(wallet.max_wallet_payment ?? wallet.store_credit_balance ?? 0);
                    
                    console.log('Wallet Data:', { walletBalance, storeCredit, totalDue, maxWalletPayment });
                    
                    // Update wallet display (show net balance for info)
                    const walletInput = document.getElementById('customerWallet');
                    if (walletInput) {
                        walletInput.value = wallet.formatted_wallet || '0.00';
                        
                        if (walletBalance >= 0) {
                            walletInput.classList.remove('text-red-600');
                            walletInput.classList.add('text-green-600');
                        } else {
                            walletInput.classList.remove('text-green-600');
                            walletInput.classList.add('text-red-600');
                        }
                        
                        let tooltip = `Store Credit: ${wallet.formatted_store_credit || '0.00'}\nDue Amount: ${wallet.formatted_due || '0.00'}\nNet Balance: ${wallet.formatted_wallet || '0.00'}`;
                        if ((wallet.refund_owed || 0) > 0) {
                            tooltip += `\nRefund to receive: ${wallet.formatted_refund_owed || '0.00'} (add as credit on customer page to use at POS)`;
                        }
                        walletInput.title = tooltip;
                    }

                    // Update customer previous due display
                    const dueInput = document.getElementById('customerPreviousDue');
                    if (dueInput) {
                        dueInput.value = wallet.formatted_due || totalDue.toFixed(2);
                        if (totalDue > 0) {
                            dueInput.classList.remove('text-gray-700');
                            dueInput.classList.add('text-rose-600', 'font-bold');
                        } else {
                            dueInput.classList.remove('text-rose-600', 'font-bold');
                            dueInput.classList.add('text-gray-700');
                        }
                        dueInput.title = `Total Due: ${wallet.formatted_due || totalDue.toFixed(2)} (Opening: ${wallet.formatted_opening_due || (wallet.opening_due || 0).toFixed(2)})`;
                    }
                    
                    // Show/hide wallet payment row - cap at store credit only (max_wallet_payment)
                    const walletPaymentRow = document.getElementById('walletPaymentRow');
                    const walletPaymentInput = document.getElementById('walletPaymentInput');
                    const walletBalanceInfo = document.getElementById('walletBalanceInfo');
                    
                    if (selectedCustomerId && walletPaymentRow && walletPaymentInput && walletBalanceInfo) {
                        walletPaymentRow.style.display = '';
                        walletPaymentInput.value = '0.00';
                        const emiRow = document.getElementById('emiOptionRow');
                        if (emiRow) emiRow.classList.remove('hidden');
                        
                        const maxWallet = Math.max(0, maxWalletPayment);
                        walletPaymentInput.max = maxWallet.toFixed(2);
                        walletPaymentInput.dataset.maxStoreCredit = maxWallet.toFixed(2);
                        walletPaymentInput.placeholder = `Max: ${maxWallet.toFixed(2)}`;
                        
                        let infoText = `Can use: ${maxWallet.toFixed(2)} ${window.posCurrency || 'BDT'} (store credit)`;
                        if ((wallet.refund_owed || 0) > 0 && maxWallet < walletBalance) {
                            infoText += ` · Refund ${wallet.formatted_refund_owed || '0.00'} — add as credit on customer page to use`;
                        }
                        walletBalanceInfo.textContent = infoText;
                        if (walletBalance < 0) {
                            walletBalanceInfo.classList.add('text-red-600');
                            walletBalanceInfo.classList.remove('text-gray-600');
                        } else {
                            walletBalanceInfo.classList.remove('text-red-600');
                            walletBalanceInfo.classList.add('text-gray-600');
                        }
                        
                        const useFullBtn = document.getElementById('useFullWalletBtn');
                        if (useFullBtn) {
                            if (maxWallet > 0) {
                                useFullBtn.disabled = false;
                                useFullBtn.textContent = 'Use Full';
                                useFullBtn.classList.remove('bg-gray-400', 'cursor-not-allowed');
                                useFullBtn.classList.add('bg-green-600', 'hover:bg-green-700');
                            } else {
                                useFullBtn.disabled = true;
                                useFullBtn.textContent = (wallet.refund_owed || 0) > 0 ? 'Add refund as credit first' : (walletBalance < 0 ? 'Negative Balance' : 'No Balance');
                                useFullBtn.classList.remove('bg-green-600', 'hover:bg-green-700');
                                useFullBtn.classList.add('bg-gray-400', 'cursor-not-allowed');
                            }
                        }
                    } else {
                        if (walletPaymentRow) {
                            walletPaymentRow.style.display = 'none';
                        }
                        if (walletPaymentInput) {
                            walletPaymentInput.value = '0.00';
                        }
                    }
                } else {
                    console.warn('Wallet API response missing data:', data);
                    // Reset wallet display if API doesn't return expected data
                    const walletInput = document.getElementById('customerWallet');
                    if (walletInput) {
                        walletInput.value = '0.00';
                        walletInput.classList.remove('text-red-600', 'text-green-600');
                    }
                    const dueInput = document.getElementById('customerPreviousDue');
                    if (dueInput) {
                        dueInput.value = '0.00';
                        dueInput.classList.remove('text-rose-600', 'font-bold');
                    }
                    const walletPaymentRow = document.getElementById('walletPaymentRow');
                    if (walletPaymentRow) {
                        walletPaymentRow.style.display = 'none';
                    }
                }
            } else {
                const errorData = await response.json().catch(() => ({}));
                console.error('Wallet API Error:', response.status, errorData);
                // Reset wallet display on error
                const walletInput = document.getElementById('customerWallet');
                if (walletInput) {
                    walletInput.value = '0.00';
                    walletInput.classList.remove('text-red-600', 'text-green-600');
                }
                const dueInput = document.getElementById('customerPreviousDue');
                if (dueInput) {
                    dueInput.value = '0.00';
                    dueInput.classList.remove('text-rose-600', 'font-bold');
                }
                window.currentCustomerWallet = null;
                const walletPaymentRow = document.getElementById('walletPaymentRow');
                if (walletPaymentRow) {
                    walletPaymentRow.style.display = 'none';
                }
            }
        } catch (error) {
            console.error('Error loading wallet:', error);
            // Reset wallet display on error
            const walletInput = document.getElementById('customerWallet');
            if (walletInput) {
                walletInput.value = '0.00';
                walletInput.classList.remove('text-red-600', 'text-green-600');
            }
            const dueInput = document.getElementById('customerPreviousDue');
            if (dueInput) {
                dueInput.value = '0.00';
                dueInput.classList.remove('text-rose-600', 'font-bold');
            }
            const walletPaymentRow = document.getElementById('walletPaymentRow');
            if (walletPaymentRow) {
                walletPaymentRow.style.display = 'none';
            }
            window.currentCustomerWallet = null;
        }
    } else {
        // No customer selected - reset wallet display and hide EMI
        const walletInput = document.getElementById('customerWallet');
        if (walletInput) {
            walletInput.value = '0.00';
            walletInput.classList.remove('text-red-600', 'text-green-600');
        }
        const dueInput = document.getElementById('customerPreviousDue');
        if (dueInput) {
            dueInput.value = '0.00';
            dueInput.classList.remove('text-rose-600', 'font-bold');
        }
        const walletPaymentRow = document.getElementById('walletPaymentRow');
        if (walletPaymentRow) {
            walletPaymentRow.style.display = 'none';
        }
        const emiRow = document.getElementById('emiOptionRow');
        if (emiRow) emiRow.classList.add('hidden');
    }
    
    // Update customer amount (cart total) and re-validate coupon for this customer
    updateCustomerAmount();
    if (appliedCoupon?.code) {
        await revalidateAppliedCoupon(true);
    }
}

// Quick helper to reset to Walk-in Customer
function setWalkInCustomer() {
    const customerSelect = document.getElementById('customerSelect');
    const customerSearch = document.getElementById('customerSearch');
    if (customerSearch) customerSearch.value = '';
    if (customerSelect) {
        customerSelect.value = '';
        updateCustomerFields(customerSelect.options[0]);
    }
    showToast('Switched to Walk-in Customer', 'info', 2000);
}

// Customer Search - Enhanced search by name, phone, email, or any part
document.getElementById('customerSearch').addEventListener('input', function() {
    const searchTerm = this.value.trim().toLowerCase();
    const customerSelect = document.getElementById('customerSelect');
    const options = customerSelect.options;
    
    if (!searchTerm) {
        // Clear selection if search is empty
        customerSelect.value = '';
        updateCustomerFields(customerSelect.options[0]);
        return;
    }

    // Direct match for walk-in / walk-in customer
    if (searchTerm === 'walk' || searchTerm === 'walk-in' || searchTerm === 'walk in' || 'walk-in customer'.includes(searchTerm)) {
        customerSelect.value = '';
        updateCustomerFields(customerSelect.options[0]);
        return;
    }
    
    let found = false;
    
    // Search through all options
    for (let i = 0; i < options.length; i++) {
        const option = options[i];
        if (!option.value) continue; // Skip "Walk-in" option
        
        const name = (option.dataset.name || option.text).toLowerCase();
        const phone = (option.dataset.phone || '').toLowerCase().replace(/\s+/g, '');
        const email = (option.dataset.email || '').toLowerCase();
        const searchTermClean = searchTerm.replace(/\s+/g, '').replace(/[^\d\w]/g, '');
        const phoneClean = phone.replace(/[^\d]/g, '');
        
        // Search by name, phone (with or without formatting), email, or partial match
        if (name.includes(searchTerm) || 
            phone.includes(searchTerm) || 
            phoneClean.includes(searchTermClean) ||
            email.includes(searchTerm) ||
            name.includes(searchTerm)) {
            
            customerSelect.value = option.value;
            updateCustomerFields(option);
            found = true;
            break; // Select first match
        }
    }
    
    // If no match found and search has value, show no customer
    if (!found && searchTerm) {
        customerSelect.value = '';
        document.getElementById('customerPhone').value = '';
        document.getElementById('customerPoints').value = '0';
        document.getElementById('customerWallet').value = '0.00';
        document.getElementById('customerWallet').classList.remove('text-red-600', 'text-green-600');
        if (document.getElementById('customerPreviousDue')) {
            document.getElementById('customerPreviousDue').value = '0.00';
            document.getElementById('customerPreviousDue').classList.remove('text-rose-600', 'font-bold');
        }
        selectedCustomerId = null;
    }
});

// Customer Search - Enter key to select first match or clear
document.getElementById('customerSearch').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const searchTerm = this.value.trim().toLowerCase();
        if (!searchTerm) {
            // Clear selection on Enter if empty
            document.getElementById('customerSelect').value = '';
            updateCustomerFields(document.getElementById('customerSelect').options[0]);
        }
        // Focus next field or product search
        document.getElementById('productSearch').focus();
    }
    
    // Arrow down to focus dropdown
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        document.getElementById('customerSelect').focus();
    }
});

// Customer Select - Enter key to move to product search
document.getElementById('customerSelect').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        document.getElementById('productSearch').focus();
    }
});

// POS product search helpers (prefix match → partial match → in-stock → alphabetical)
function posProductSearchFields(source) {
    const displayName = (source.displayName ?? source.name ?? source.getAttribute?.('data-display-name') ?? source.querySelector?.('.font-medium')?.textContent ?? '').toLowerCase().trim();
    return {
        displayName,
        sku: (source.sku ?? source.getAttribute?.('data-sku') ?? '').toLowerCase(),
        barcode: (source.barcode ?? source.getAttribute?.('data-barcode') ?? '').toLowerCase(),
        serial: (source.serial ?? source.serial_number ?? source.getAttribute?.('data-serial') ?? '').toLowerCase(),
        serials: (source.serials ?? source.getAttribute?.('data-serials') ?? '').toLowerCase(),
        batches: (source.batches ?? source.getAttribute?.('data-batches') ?? '').toLowerCase(),
        bundleName: (source.bundleName ?? source.bundle_name ?? source.getAttribute?.('data-bundle-name') ?? '').toLowerCase(),
        baseName: (source.baseName ?? source.base_name ?? source.getAttribute?.('data-base-name') ?? '').toLowerCase(),
    };
}

function posProductNamePrefixMatch(fields, searchTerm) {
    if (!searchTerm) {
        return false;
    }
    return fields.displayName.startsWith(searchTerm)
        || fields.bundleName.startsWith(searchTerm)
        || fields.baseName.startsWith(searchTerm);
}

function posProductSearchMatch(fields, searchTerm) {
    if (!searchTerm) {
        return true;
    }
    return posProductNamePrefixMatch(fields, searchTerm)
        || fields.displayName.includes(searchTerm)
        || fields.sku.includes(searchTerm)
        || fields.barcode.includes(searchTerm)
        || fields.serial.includes(searchTerm)
        || fields.serials.includes(searchTerm)
        || fields.batches.includes(searchTerm)
        || fields.bundleName.includes(searchTerm)
        || fields.baseName.includes(searchTerm);
}

function posProductSearchRank(source, searchTerm, categoryId) {
    const categoryMatch = !categoryId || String(source.category_id ?? source.getAttribute?.('data-category-id') ?? '') === String(categoryId);
    const stock = parseFloat(source.stock_quantity ?? source.getAttribute?.('data-stock') ?? '0');
    const inStock = stock > 0;
    const fields = posProductSearchFields(source);
    const sortName = fields.displayName || fields.baseName || fields.sku;

    if (!categoryMatch) {
        return { visible: false, prefixGroup: 2, inStock, sortName };
    }

    if (!searchTerm) {
        return { visible: true, prefixGroup: 0, inStock, sortName };
    }

    if (!posProductSearchMatch(fields, searchTerm)) {
        return { visible: false, prefixGroup: 2, inStock, sortName };
    }

    return {
        visible: true,
        prefixGroup: posProductNamePrefixMatch(fields, searchTerm) ? 0 : 1,
        inStock,
        sortName,
    };
}

function comparePosProductSearchRank(a, b) {
    if (!a.visible && !b.visible) {
        return a.sortName.localeCompare(b.sortName);
    }
    if (!a.visible) {
        return 1;
    }
    if (!b.visible) {
        return -1;
    }
    if (a.prefixGroup !== b.prefixGroup) {
        return a.prefixGroup - b.prefixGroup;
    }
    if (a.inStock !== b.inStock) {
        return a.inStock ? -1 : 1;
    }
    return a.sortName.localeCompare(b.sortName);
}

// Filter and sort products by category, search term, stock, and name priority
function filterProducts() {
    const searchTerm = document.getElementById('productSearch').value.toLowerCase().trim();
    const selectedCategoryId = document.getElementById('categoryFilter').value;
    const container = document.getElementById('productsList');
    const productButtons = Array.from(container.querySelectorAll(':scope > button'));

    const ranked = productButtons.map(button => ({
        button,
        rank: posProductSearchRank(button, searchTerm, selectedCategoryId),
    }));

    ranked.sort((a, b) => comparePosProductSearchRank(a.rank, b.rank));

    ranked.forEach(({ button, rank }) => {
        button.style.display = rank.visible ? 'block' : 'none';
        container.appendChild(button);
    });
}

// Display code lookup result (product found by Serial/IMEI, batch, barcode or SKU)
function showSerialLookupResult(data) {
    const panel = document.getElementById('serialLookupResult');
    const content = document.getElementById('serialLookupContent');
    if (!panel || !content) return;
    const serial = (data.serial_number || data.serial_imei || '').trim() || '—';
    const batch = (data.batch_number || '').trim();
    content.innerHTML = `
        <div><span class="font-medium text-gray-600">Serial/IMEI:</span> <span class="font-mono font-semibold">${escapeHtml(serial)}</span></div>
        ${batch ? `<div><span class="font-medium text-gray-600">Batch:</span> <span class="font-mono font-semibold">${escapeHtml(batch)}</span></div>` : ''}
        <div><span class="font-medium text-gray-600">Product:</span> ${escapeHtml(data.name || '')}</div>
        <div><span class="font-medium text-gray-600">SKU:</span> ${escapeHtml(data.sku || '—')}</div>
        <div><span class="font-medium text-gray-600">Unit price:</span> ${parseFloat(data.selling_price || 0).toFixed(2)} ${window.posCurrency || 'BDT'}</div>
        <div><span class="font-medium text-gray-600">Stock:</span> ${parseInt(data.stock_quantity || 0, 10)}</div>
    `;
    panel.classList.remove('hidden', 'border-red-300', 'bg-red-50');
    panel.classList.add('border-green-300', 'bg-green-50');
    panel.querySelector('.font-semibold').textContent = 'Serial/IMEI · Batch lookup';
    panel.querySelector('.font-semibold').className = 'font-semibold text-green-800 mb-1';
}

// Display code not found
function showSerialLookupNotFound(code) {
    const panel = document.getElementById('serialLookupResult');
    const content = document.getElementById('serialLookupContent');
    if (!panel || !content) return;
    content.innerHTML = `<div class="text-red-700 font-medium">No product found for Serial/IMEI or batch: <span class="font-mono">${escapeHtml(code)}</span></div>`;
    panel.classList.remove('hidden', 'border-green-300', 'bg-green-50');
    panel.classList.add('border-red-300', 'bg-red-50');
    const heading = panel.querySelector('.font-semibold');
    if (heading) { heading.textContent = 'Serial/IMEI · Batch lookup'; heading.className = 'font-semibold text-red-800 mb-1'; }
}

// Display selected cart item's serial/IMEI in the panel
function showSelectedCartItemSerial(index) {
    const panel = document.getElementById('serialLookupResult');
    const content = document.getElementById('serialLookupContent');
    if (!panel || !content || !cart[index]) return;
    const item = cart[index];
    const serialVal = (item.serial_imei != null ? item.serial_imei : '').trim() || '—';
    content.innerHTML = `
        <div><span class="font-medium text-gray-600">Product:</span> ${escapeHtml(item.product_name || '')}</div>
        <div><span class="font-medium text-gray-600">Code:</span> ${escapeHtml(item.product_sku || '—')}</div>
        <div><span class="font-medium text-gray-600">Serial/IMEI:</span> <span class="font-mono font-semibold text-gray-900">${escapeHtml(serialVal)}</span></div>
        <div><span class="font-medium text-gray-600">Qty:</span> ${item.quantity} × ${parseFloat(item.unit_price).toFixed(2)} ${window.posCurrency || 'BDT'}</div>
    `;
    panel.classList.remove('hidden', 'border-red-300', 'bg-red-50', 'border-green-300', 'bg-green-50');
    panel.classList.add('border-blue-300', 'bg-blue-50');
    const heading = panel.querySelector('.font-semibold');
    if (heading) { heading.textContent = 'Selected cart item'; heading.className = 'font-semibold text-blue-800 mb-1'; }
}

// Select a cart row (click on row) — show its serial/IMEI in the panel
let selectedCartIndex = null;
function selectCartItem(event, index) {
    if (event.target.tagName === 'INPUT' || event.target.tagName === 'BUTTON' || event.target.closest('button') || event.target.closest('input')) return;
    selectedCartIndex = index;
    showSelectedCartItemSerial(index);
    updateCart();
}

/**
 * Resolve a scanned/typed code — Serial/IMEI, batch number, barcode or SKU — and add it to the cart.
 * A Serial/IMEI adds that exact unit; a batch number adds the next unit out of that batch following
 * the product's FIFO/LIFO inventory method. Returns true when the code was handled.
 */
async function lookupAndAddByCode(code, productId) {
    const searchInput = document.getElementById('productSearch');
    let url = `/api/pos/lookup-by-code?code=${encodeURIComponent(code)}&warehouse_id=${encodeURIComponent(selectedWarehouseId || '')}`;
    if (productId) url += `&product_id=${encodeURIComponent(productId)}`;

    try {
        const res = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        const data = await res.json();

        if (res.status === 409 && data.data && Array.isArray(data.data.candidates)) {
            showBatchProductPicker(data.data.batch_number, data.data.candidates);
            return true;
        }
        // Found, but not sellable here (sold, other warehouse, batch empty) — stop, do not guess.
        if (res.status === 422) {
            showToast(data.message || 'This code cannot be sold.', 'warning', 4000);
            return true;
        }
        if (data.success && data.data) {
            const p = data.data;
            const serialVal = (p.serial_number || p.serial_imei || '').trim();
            showSerialLookupResult(p);
            if (!(p.stock_quantity > 0)) {
                showToast('Product out of stock', 'warning', 3000);
                return true;
            }
            await addProductToCart(p.id, p.name, p.selling_price, p.sku || '', p.stock_quantity, null, serialVal);
            const label = serialVal
                ? ' — Serial/IMEI: ' + serialVal
                : (p.batch_number ? ' — Batch: ' + p.batch_number : '');
            showToast('Added: ' + p.name + label, 'success', 3500);
            if (searchInput) searchInput.value = '';
            filterProducts();
            return true;
        }
    } catch (e) { /* fall through to local barcode/SKU match */ }
    return false;
}

/** Same batch number on more than one product — let the user pick which one to sell. */
function showBatchProductPicker(batchNumber, candidates) {
    const existing = document.getElementById('batchProductPickerModal');
    if (existing) existing.remove();

    const itemsHtml = candidates.map(function(c) {
        return `
            <button type="button" class="w-full text-left border border-gray-300 rounded-lg p-3 hover:border-orange-500 hover:bg-orange-50"
                onclick="pickBatchProduct('${String(batchNumber).replace(/'/g, "\\'")}', ${c.product_id})">
                <div class="flex items-center justify-between">
                    <div class="font-medium text-gray-900">${escapeHtml(c.name || '')}</div>
                    <div class="text-xs text-gray-600">In batch: ${parseFloat(c.quantity || 0).toFixed(2)}</div>
                </div>
                ${c.sku ? `<div class="text-xs text-gray-500 mt-1">SKU: ${escapeHtml(c.sku)}</div>` : ''}
            </button>
        `;
    }).join('');

    document.body.insertAdjacentHTML('beforeend', `
        <div id="batchProductPickerModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-xl">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900">Batch ${escapeHtml(String(batchNumber))} — select product</h3>
                    <button type="button" onclick="closeBatchProductPicker()" class="text-gray-500 hover:text-gray-700">&times;</button>
                </div>
                <div class="p-4 space-y-2 max-h-[70vh] overflow-y-auto">${itemsHtml}</div>
            </div>
        </div>
    `);
}

async function pickBatchProduct(batchNumber, productId) {
    closeBatchProductPicker();
    await lookupAndAddByCode(batchNumber, productId);
}

function closeBatchProductPicker() {
    const modal = document.getElementById('batchProductPickerModal');
    if (modal) modal.remove();
}

// Handle scanner: Enter key — resolve Serial/IMEI or batch number (when not hidden), then barcode/SKU match
async function handleProductSearchEnter() {
    const searchInput = document.getElementById('productSearch');
    const searchTerm = (searchInput.value || '').trim();
    if (!searchTerm) return;
    
    // 1. Try resolving by code via server API (Serial/IMEI, Batch Number, Barcode, SKU)
    if (!window.hideSerialBatchField) {
        if (await lookupAndAddByCode(searchTerm)) {
            return;
        }
    }
    
    // 2. Local exact/prefix match fallback
    const t = searchTerm.toLowerCase();
    const match = products.filter(function(pr) {
        const fields = posProductSearchFields(pr);
        return fields.barcode === t || fields.sku === t || fields.displayName === t || fields.serial === t
            || posProductSearchMatch(fields, t);
    });
    match.sort(function(a, b) {
        return comparePosProductSearchRank(
            posProductSearchRank(a, t, ''),
            posProductSearchRank(b, t, '')
        );
    });
    
    if (match.length === 1 && match[0].stock_quantity > 0) {
        const pr = match[0];
        let matchedSerial = '';
        if (pr.serials && pr.serials.split(' ').includes(searchTerm.toLowerCase())) {
            matchedSerial = searchTerm;
        }
        await addProductToCart(pr.id, pr.name, pr.selling_price, pr.sku || '', pr.stock_quantity, null, matchedSerial);
        showToast('Added: ' + pr.name + (matchedSerial ? ' — Serial: ' + matchedSerial : ''), 'success', 3500);
        searchInput.value = '';
        filterProducts();
    } else if (match.length > 1) {
        filterProducts();
    } else {
        if (!window.hideSerialBatchField) {
            showSerialLookupNotFound(searchTerm);
        }
    }
}

// Product Search
document.getElementById('productSearch').addEventListener('input', filterProducts);
document.getElementById('productSearch').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        handleProductSearchEnter();
    }
});

// Category Filter
document.getElementById('categoryFilter').addEventListener('change', filterProducts);

// Fetch N available serials for a product (Serial / IMEI per unit) and return array
async function fetchAvailableSerials(productId, limit, excludeSerials) {
    const warehouseId = selectedWarehouseId;
    const exclude = Array.isArray(excludeSerials) ? excludeSerials.join(',') : (excludeSerials || '');
    try {
        const res = await fetch(`/api/pos/products/${productId}/available-serials?warehouse_id=${encodeURIComponent(warehouseId)}&limit=${limit}&exclude=${encodeURIComponent(exclude)}`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        const data = await res.json();
        if (data.success && data.data && data.data.serials && data.data.serials.length) return data.data.serials;
    } catch (e) { /* ignore */ }
    return [];
}

// Fetch batch numbers that would be consumed for this product/warehouse/quantity (FIFO/LIFO)
async function fetchBatchesPreview(productId, quantity) {
    const warehouseId = selectedWarehouseId;
    if (!warehouseId) return [];
    try {
        const res = await fetch(`/api/pos/products/${productId}/batches-preview?warehouse_id=${encodeURIComponent(warehouseId)}&quantity=${encodeURIComponent(quantity)}`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        const data = await res.json();
        if (data.success && data.data && Array.isArray(data.data.batch_numbers)) return data.data.batch_numbers;
    } catch (e) { /* ignore */ }
    return [];
}

// Refresh batch_numbers for a cart item that has no serial/IMEI
async function refreshBatchesForItem(index) {
    const item = cart[index];
    if (!item || (item.serial_imei && String(item.serial_imei).trim())) return;
    const batchNumbers = await fetchBatchesPreview(item.product_id, item.quantity);
    item.batch_numbers = batchNumbers;
}

// Assign serials to a cart item (one per unit) so each unit has a different serial
async function assignSerialsToCartItem(cartIndex, countToAssign) {
    const item = cart[cartIndex];
    if (!item || countToAssign < 1) return;
    const existing = (item.serial_imei || '').split(',').map(s => s.trim()).filter(Boolean);
    const serials = await fetchAvailableSerials(item.product_id, countToAssign, existing);
    if (serials.length) {
        item.serial_imei = existing.length ? (existing.join(', ') + ', ' + serials.join(', ')) : serials.join(', ');
        updateCart();
    }
}

// Serial/IMEI scanned for a variable product: serials are per product, not per variant, so the
// variant still has to be chosen. Hold the scanned unit here so it survives that detour.
let pendingScanSerial = '';

// Add Product to Cart (serialImei set when added via serial/IMEI scan; else we fetch one per unit)
async function addProductToCart(productId, productName, price, sku, stock, variantId = null, serialImei = '', variantSummary = '') {
    // Check if product is variable and needs variant selection
    const product = products.find(p => p.id === productId);
    if (product && product.is_variable && !variantId) {
        pendingScanSerial = serialImei || '';
        await showVariantSelection(productId);
        return;
    }

    // Fetch fresh stock and price from API when warehouse is selected
    // Skip when a serial/IMEI is provided — batch-specific price is already resolved
    if (selectedWarehouseId && product && variantId == null && !serialImei) {
        try {
            const response = await fetch(`/api/pos/products/${productId}?warehouse_id=${selectedWarehouseId}`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            const result = await response.json();
            if (response.ok && result.success && result.data) {
                if (result.data.stock != null) {
                    const freshStock = typeof result.data.stock === 'object' ? (result.data.stock.current ?? stock) : result.data.stock;
                    stock = Number(freshStock);
                    product.stock_quantity = stock;
                }
                const effectivePrice = result.data.composite_price ?? result.data.selling_price ?? result.data.price?.calculated ?? result.data.price?.default;
                if (effectivePrice != null) {
                    price = Number(effectivePrice);
                    product.selling_price = price;
                }
            }
        } catch (e) { /* use existing stock/price on error */ }
    }
    
    if (stock <= 0) {
        showToast('Product is out of stock!', 'error', 3000);
        return;
    }
    
    const existingItem = variantId 
        ? cart.find(item => item.product_id === productId && item.variant_id === variantId && item.unit_price === price)
        : cart.find(item => item.product_id === productId && !item.variant_id && item.unit_price === price);
    
    if (existingItem) {
        const currentQty = Math.round(existingItem.quantity);
        // One Serial/IMEI is one physical unit — it cannot be sold twice on the same sale.
        if (serialImei && countSerialOrBatchEntries(existingItem.serial_imei) > 0) {
            const already = String(existingItem.serial_imei).split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean);
            if (already.includes(serialImei)) {
                showToast('Serial/IMEI "' + serialImei + '" is already in the cart.', 'warning', 3500);
                return;
            }
        }
        if (currentQty >= stock) {
            showToast('Maximum stock available reached!', 'warning', 3000);
            return;
        }
        existingItem.quantity = currentQty + 1;
        existingItem.total = parseFloat((existingItem.quantity * existingItem.unit_price).toFixed(2));
        const idx = cart.indexOf(existingItem);
        if (serialImei && typeof existingItem.serial_imei === 'string') {
            existingItem.serial_imei = existingItem.serial_imei ? (existingItem.serial_imei + ', ' + serialImei) : serialImei;
        } else {
            await assignSerialsToCartItem(idx, 1);
            await refreshBatchesForItem(idx);
        }
        await refreshBatchesForItem(idx);
    } else {
        const matchedProd = products.find(p => p.id === productId);
        const itemCustomField = matchedProd ? (matchedProd.custom_field || '') : '';
        cart.push({
            product_id: productId,
            variant_id: variantId || null,
            product_name: productName,
            product_sku: sku,
            custom_field: itemCustomField,
            variant_summary: variantSummary || '',
            unit_price: price,
            quantity: 1,
            total: price,
            stock: stock,
            serial_imei: serialImei || ''
        });
        if (!serialImei) {
            await assignSerialsToCartItem(cart.length - 1, 1);
            await refreshBatchesForItem(cart.length - 1);
        }
    }
    
    updateCart();
    document.getElementById('productSearch').focus();
    document.getElementById('productSearch').value = '';
}

// Show Variant Selection Modal
async function showVariantSelection(productId) {
    try {
        const warehouseId = selectedWarehouseId;
        const response = await fetch(`/api/pos/products/${productId}?warehouse_id=${warehouseId}`, {
            headers: {
                'Accept': 'application/json',
            }
        });
        
        const result = await response.json();
        
        if (!response.ok || !result.success) {
            showToast('Failed to load product variants', 'error', 3000);
            return;
        }
        
        const productData = result.data;
        const variants = productData.variants || [];
        
        if (variants.length === 0) {
            showToast('No variants available for this product', 'warning', 3000);
            return;
        }
        
        // Create variant selection modal
        const modalHtml = `
            <div id="variantModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
                <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
                    <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-gray-900">Select Variant - ${productData.product.name}</h3>
                        <button onclick="closeVariantModal()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div class="p-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            ${variants.map(variant => `
                                <button onclick="selectVariant(${productId}, ${variant.id}, '${variant.name.replace(/'/g, "\\'")}', ${variant.price}, '${variant.sku || ''}', ${variant.stock_quantity}, '${((variant.attributes || []).map(attr => `${attr.attribute_name}: ${attr.display_value || attr.value}`).join(' · ')).replace(/'/g, "\\'")}')"
                                    class="p-3 border-2 rounded-lg text-left hover:border-orange-500 hover:bg-orange-50 transition-colors ${variant.stock_quantity <= 0 ? 'opacity-50 cursor-not-allowed' : ''}"
                                    ${variant.stock_quantity <= 0 ? 'disabled' : ''}>
                                    <div class="flex items-start space-x-3">
                                        ${variant.image ? `
                                            <img src="${variant.image}" alt="${variant.name}" class="w-16 h-16 object-cover rounded">
                                        ` : ''}
                                        <div class="flex-1">
                                            <div class="font-medium text-gray-900">${variant.name}</div>
                                            ${variant.attributes && variant.attributes.length > 0 ? `
                                                <div class="mt-1 flex flex-wrap gap-1">
                                                    ${variant.attributes.map(attr => `
                                                        <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-700">
                                                            ${attr.attribute_name}: ${attr.display_value || attr.value}
                                                        </span>
                                                    `).join('')}
                                                </div>
                                            ` : ''}
                                            <div class="mt-2 flex justify-between items-center">
                                                <span class="text-sm font-semibold text-orange-600">${(parseFloat(variant.price) || 0).toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                                                <span class="text-xs text-gray-500">Stock: ${variant.stock_quantity}</span>
                                            </div>
                                        </div>
                                    </div>
                                </button>
                            `).join('')}
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHtml);
    } catch (error) {
        console.error('Error loading variants:', error);
        showToast('Failed to load product variants', 'error', 3000);
    }
}

// Select Variant
function selectVariant(productId, variantId, variantName, price, sku, stock, variantSummary) {
    const serialImei = pendingScanSerial;
    pendingScanSerial = '';
    closeVariantModal();
    addProductToCart(productId, variantName, price, sku, stock, variantId, serialImei, variantSummary || '');
}

// Close Variant Modal
function closeVariantModal() {
    pendingScanSerial = '';
    const modal = document.getElementById('variantModal');
    if (modal) {
        modal.remove();
    }
}

// Remove from Cart
function removeFromCart(index) {
    cart.splice(index, 1);
    updateCart();
}

// Update Quantity
async function updateQuantity(index, change) {
    const item = cart[index];
    if (!item) return;
    const oldQty = Math.round(item.quantity);
    const newQuantity = oldQty + change;
    
    if (newQuantity <= 0) {
        removeFromCart(index);
        return;
    }
    
    if (newQuantity > item.stock) {
        showToast('Maximum stock available reached!', 'warning', 3000);
        return;
    }
    
    item.quantity = newQuantity;
    item.total = parseFloat((item.quantity * item.unit_price).toFixed(2));
    if (newQuantity > oldQty) {
        await assignSerialsToCartItem(index, newQuantity - oldQty);
    } else {
        const serials = (item.serial_imei || '').split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean);
        if (serials.length > newQuantity) item.serial_imei = serials.slice(0, newQuantity).join(', ');
        if (item.batch_numbers && Array.isArray(item.batch_numbers) && item.batch_numbers.length > newQuantity) {
            item.batch_numbers = item.batch_numbers.slice(0, newQuantity);
        }
    }
    await refreshBatchesForItem(index);
    updateCart();
}

// Update Cart Display
function updateCart() {
    const tbody = document.getElementById('cartItemsTable');
    
    if (cart.length === 0) {
        selectedCartIndex = null;
        var colSpan = window.hideSerialBatchField ? 4 : 5;
        tbody.innerHTML = `<tr>
            <td colspan="${colSpan}" class="px-4 py-16 text-center text-slate-400 font-medium text-xs">
                <div class="flex flex-col items-center justify-center space-y-2">
                    <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    </div>
                    <span class="text-sm font-semibold text-slate-600">No items in cart</span>
                    <span class="text-xs text-slate-400">Scan barcode or pick products from the left catalog</span>
                </div>
            </td>
        </tr>`;
    } else {
        if (selectedCartIndex !== null && selectedCartIndex >= cart.length) selectedCartIndex = null;
        tbody.innerHTML = cart.map((item, index) => {
            const serialVal = (item.serial_imei != null ? item.serial_imei : '') + '';
            const serialEsc = serialVal.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const isSelected = index === selectedCartIndex;
            var serialTd = window.hideSerialBatchField ? '' : `<td class="px-3 py-2">
                    ${serialVal.trim() ? `
                        <div class="flex items-center space-x-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-blue-50 text-blue-800 border border-blue-200 font-mono font-bold text-xs" title="Serial/IMEI: ${serialEsc}">
                                <i class="fas fa-barcode mr-1 text-blue-600"></i>${serialEsc}
                            </span>
                        </div>
                    ` : (item.batch_numbers && item.batch_numbers.length ? `
                        <div class="flex items-center space-x-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-purple-50 text-purple-800 border border-purple-200 font-mono font-bold text-xs" title="Batch: ${item.batch_numbers.map(b => String(b).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;')).join(', ')}">
                                <i class="fas fa-layer-group mr-1 text-purple-600"></i>${item.batch_numbers.map(b => String(b).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;')).join(', ')}
                            </span>
                        </div>
                    ` : `<span class="text-slate-400 font-mono text-[11px] italic">Assigned from stock</span>`)}
                </td>`;
            return `
            <tr class="cursor-pointer transition-colors ${isSelected ? 'bg-amber-50/80 border-l-4 border-l-amber-500 shadow-2xs' : 'hover:bg-slate-50/80 border-l-4 border-l-transparent'}" onclick="selectCartItem(event, ${index})" title="${window.hideSerialBatchField ? 'Click to select' : 'Click to show Serial/IMEI here'}">
                <td class="px-3 py-2 text-xs font-mono font-semibold text-slate-700 whitespace-nowrap">
                    <span class="bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200 whitespace-nowrap">${item.product_sku || 'N/A'}</span>
                </td>
                <td class="px-3 py-2 text-xs text-slate-900">
                    <div class="font-medium text-slate-900 leading-snug">${item.product_name}</div>
                    ${item.variant_id ? '<span class="text-[11px] font-semibold text-violet-700 inline-flex items-center mt-0.5">· Variant</span>' : ''}
                    ${item.variant_summary ? `<span class="text-[10px] text-violet-600 block">${escapeHtml(item.variant_summary)}</span>` : ''}
                    ${item.custom_field ? `<span class="text-[10px] text-slate-600 block mt-0.5"><span class="bg-slate-100 px-1 py-0.5 rounded font-medium">${escapeHtml(item.custom_field)}</span></span>` : ''}
                </td>
                <td class="px-3 py-2 text-right text-xs font-mono font-bold text-slate-800 whitespace-nowrap">${item.unit_price.toFixed(2)}</td>
                <td class="px-3 py-2 text-right whitespace-nowrap">
                    <div class="inline-flex items-center space-x-1 bg-slate-100/90 p-0.5 rounded-lg border border-slate-200">
                        <button onclick="updateQuantity(${index}, -1)" class="w-6 h-6 flex items-center justify-center bg-white hover:bg-slate-200 active:scale-95 text-slate-700 rounded text-xs font-bold shadow-2xs transition-all cursor-pointer">-</button>
                        <input type="number" value="${item.quantity.toFixed(0)}" min="1" step="1" 
                            onchange="updateQuantityByInput(${index}, this.value)"
                            class="w-14 text-center font-mono font-semibold text-xs py-0.5 bg-transparent border-0 focus:ring-0 text-slate-800">
                        <button onclick="updateQuantity(${index}, 1)" class="w-6 h-6 flex items-center justify-center bg-white hover:bg-slate-200 active:scale-95 text-slate-700 rounded text-xs font-bold shadow-2xs transition-all cursor-pointer">+</button>
                    </div>
                </td>
                ${serialTd}
            </tr>
        `;
        }).join('');
    }
    
    scheduleCouponRevalidation();
}

// Update Quantity by Input
async function updateQuantityByInput(index, value) {
    const item = cart[index];
    if (!item) return;
    const oldQty = Math.round(item.quantity);
    const newQuantity = Math.round(parseFloat(value) || 1);
    
    if (newQuantity <= 0) {
        removeFromCart(index);
        return;
    }
    
    if (newQuantity > item.stock) {
        showToast('Maximum stock available reached!', 'warning', 3000);
        item.quantity = Math.round(item.stock);
        updateCart();
        return;
    }
    
    item.quantity = newQuantity;
    item.total = parseFloat((item.quantity * item.unit_price).toFixed(2));
    if (newQuantity > oldQty) {
        await assignSerialsToCartItem(index, newQuantity - oldQty);
    } else {
        const serials = (item.serial_imei || '').split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean);
        if (serials.length > newQuantity) item.serial_imei = serials.slice(0, newQuantity).join(', ');
        if (item.batch_numbers && Array.isArray(item.batch_numbers) && item.batch_numbers.length > newQuantity) {
            item.batch_numbers = item.batch_numbers.slice(0, newQuantity);
        }
    }
    await refreshBatchesForItem(index);
    updateCart();
}

// Count serial/IMEI or batch entries (comma or newline separated)
function countSerialOrBatchEntries(str) {
    if (str == null || String(str).trim() === '') return 0;
    return String(str).split(/[\r\n,]+/).map(function(s) { return s.trim(); }).filter(Boolean).length;
}

// Update Serial/IMEI for cart item — quantity updates automatically from number of entries
function updateCartItemSerial(index, value) {
    const item = cart[index];
    if (!item) return;
    const raw = value != null ? String(value).trim() : '';
    const parts = raw ? raw.split(/[\r\n,]+/).map(function(s) { return s.trim(); }).filter(Boolean) : [];
    item.serial_imei = parts.join(', ');
    const count = parts.length;
    if (count >= 1) {
        item.quantity = Math.min(count, item.stock != null ? item.stock : 999);
        item.total = parseFloat((item.quantity * item.unit_price).toFixed(2));
    }
    updateCart();
}

// Update batch numbers for cart item — quantity updates automatically from number of batch entries
function updateCartItemBatch(index, value) {
    const item = cart[index];
    if (!item) return;
    const raw = value != null ? String(value).trim() : '';
    const parts = raw ? raw.split(/[\r\n,]+/).map(function(s) { return s.trim(); }).filter(Boolean) : [];
    item.batch_numbers = parts;
    const count = parts.length;
    if (count >= 1) {
        item.quantity = Math.min(count, item.stock != null ? item.stock : 999);
        item.total = parseFloat((item.quantity * item.unit_price).toFixed(2));
    } else {
        item.quantity = 1;
        item.total = parseFloat((item.quantity * item.unit_price).toFixed(2));
    }
    updateCart();
}

// Order total after coupon — prefer server-validated payable total when a coupon is applied.
function getOrderTotal() {
    const mrpTotal = cart.reduce((sum, item) => sum + item.total, 0);
    if (appliedCoupon?.code) {
        let couponDiscount = 0;
        if (appliedCoupon.discount != null) {
            couponDiscount = Math.min(parseFloat(appliedCoupon.discount) || 0, mrpTotal);
        }
        const serverPayable = appliedCoupon.payableTotal != null
            ? parseFloat(appliedCoupon.payableTotal)
            : null;
        if (serverPayable != null && !Number.isNaN(serverPayable)) {
            return parseFloat(Math.max(0, Math.min(serverPayable, mrpTotal)).toFixed(2));
        }
        return parseFloat((mrpTotal - couponDiscount).toFixed(2));
    }
    return parseFloat(document.getElementById('billGrossTotal')?.textContent) || 0;
}

// Round bill down to whole currency: 48.98 → round off 0.98, payable 48.00.
function getCartRoundOff(cartTotal) {
    const grossTotal = parseFloat((parseFloat(cartTotal) || 0).toFixed(2));
    const payableTotal = Math.floor(grossTotal);
    const roundOff = parseFloat((grossTotal - payableTotal).toFixed(2));
    return {
        grossTotal,
        roundOff,
        effectiveTotal: parseFloat(payableTotal.toFixed(2)),
    };
}

function getEffectiveOrderTotal() {
    return getCartRoundOff(getOrderTotal()).effectiveTotal;
}

let couponRevalidateTimer = null;

function scheduleCouponRevalidation() {
    if (!appliedCoupon?.code) {
        calculateTotals();
        return;
    }
    clearTimeout(couponRevalidateTimer);
    couponRevalidateTimer = setTimeout(() => {
        revalidateAppliedCoupon(true);
    }, 250);
}

async function revalidateAppliedCoupon(silent = true) {
    if (!appliedCoupon?.code) {
        calculateTotals();
        return true;
    }
    const ok = await validateCouponCode(appliedCoupon.code, silent);
    if (!ok) {
        removeCoupon(true);
        return false;
    }
    calculateTotals();
    return true;
}

// Calculate Totals
function calculateTotals() {
    const mrpTotal = cart.reduce((sum, item) => sum + item.total, 0);
    const discount = 0; // Can be added later
    
    // Coupon discount/total always come from the last successful API validation.
    let couponDiscount = 0;
    let total = parseFloat((mrpTotal - discount).toFixed(2));

    if (appliedCoupon?.code) {
        const serverPayable = appliedCoupon.payableTotal != null
            ? parseFloat(appliedCoupon.payableTotal)
            : null;
        const serverDiscount = appliedCoupon.discount != null
            ? parseFloat(appliedCoupon.discount) || 0
            : 0;

        if (serverPayable != null && !Number.isNaN(serverPayable)) {
            total = parseFloat(Math.max(0, Math.min(serverPayable, mrpTotal)).toFixed(2));
            couponDiscount = parseFloat(Math.max(0, mrpTotal - total).toFixed(2));
        } else if (serverDiscount > 0) {
            couponDiscount = Math.min(serverDiscount, mrpTotal);
            total = parseFloat((mrpTotal - discount - couponDiscount).toFixed(2));
        }
    }
    
    document.getElementById('itemsCount').textContent = cart.length;
    document.getElementById('mrpTotal').textContent = mrpTotal.toFixed(2);
    document.getElementById('sdAmount').textContent = '0.00';
    document.getElementById('discountAmount').textContent = discount.toFixed(2);
    
    // Show/hide coupon discount row
    if (couponDiscount > 0) {
        document.getElementById('couponDiscountRow').style.display = 'flex';
        document.getElementById('couponDiscountAmount').textContent = couponDiscount.toFixed(2);
    } else {
        document.getElementById('couponDiscountRow').style.display = 'none';
    }
    
    const { grossTotal, roundOff, effectiveTotal } = getCartRoundOff(total);
    const roundOffRow = document.getElementById('roundOffSummaryRow');
    const summaryRoundOff = document.getElementById('summaryRoundOffAmount');
    if (roundOffRow && summaryRoundOff) {
        if (roundOff > 0) {
            roundOffRow.style.display = 'flex';
            summaryRoundOff.textContent = roundOff.toFixed(2);
        } else {
            roundOffRow.style.display = 'none';
            summaryRoundOff.textContent = '0.00';
        }
    }
    const billGrossEl = document.getElementById('billGrossTotal');
    const finalPayableEl = document.getElementById('finalPayableTotal');
    if (billGrossEl) billGrossEl.textContent = grossTotal.toFixed(2);
    if (finalPayableEl) finalPayableEl.textContent = effectiveTotal.toFixed(2);

    document.getElementById('payableAmount').value = effectiveTotal.toFixed(2);
    
    updateCustomerAmount();
    updatePaymentTotals();
}

// Update Customer Amount
function updateCustomerAmount() {
    const el = document.getElementById('customerAmount');
    if (el) {
        const total = getEffectiveOrderTotal();
        el.value = total.toFixed(2);
    }
}

// Update Payment Totals
function updatePaymentTotals() {
    const paymentInputs = document.querySelectorAll('.payment-input');
    let totalFromPaymentMethods = 0;

    paymentInputs.forEach(input => {
        totalFromPaymentMethods += parseFloat(input.value) || 0;
    });

    const cartTotal = getOrderTotal();
    const { roundOff, effectiveTotal } = getCartRoundOff(cartTotal);
    const cashReceive = parseFloat(document.getElementById('cashReceive').value) || 0;

    document.getElementById('roundOff').value = roundOff.toFixed(2);

    // Payable = remaining after payments, based on rounded order total
    const remainingPayable = Math.max(0, effectiveTotal - totalFromPaymentMethods - cashReceive);
    document.getElementById('payableAmount').value = remainingPayable.toFixed(2);

    // Change = cash received minus the amount still owed before cash (excess cash to return)
    const payableBeforeCash = Math.max(0, effectiveTotal - totalFromPaymentMethods);
    const change = Math.max(0, cashReceive - payableBeforeCash);
    document.getElementById('changeAmount').value = change.toFixed(2);

    // Update wallet payment max: cap by store credit and remaining before wallet
    if (selectedCustomerId && document.getElementById('walletPaymentInput')) {
        const walletInput = document.getElementById('walletPaymentInput');
        if (walletInput) {
            const maxStoreCredit = parseFloat(walletInput.dataset.maxStoreCredit || 0) || parseFloat(walletInput.max || 0);
            const currentWalletPayment = parseFloat(walletInput.value) || 0;
            const otherPaymentMethods = totalFromPaymentMethods - currentWalletPayment;
            const remainingBeforeWallet = Math.max(0, effectiveTotal - otherPaymentMethods);
            const maxWalletUse = Math.min(maxStoreCredit, remainingBeforeWallet);
            walletInput.max = maxWalletUse.toFixed(2);
        }
    }
}

// Payment Input Listeners
document.querySelectorAll('.payment-input').forEach(input => {
    input.addEventListener('input', updatePaymentTotals);
});

document.getElementById('cashReceive').addEventListener('input', updatePaymentTotals);

// Quick Cash Helper for instant cash entry
function setQuickCash(type, amount) {
    const cashInput = document.getElementById('cashReceive');
    if (!cashInput) return;
    const currentVal = parseFloat(cashInput.value) || 0;
    if (type === 'exact') {
        const payableInput = document.getElementById('payableAmount');
        const finalPayableEl = document.getElementById('finalPayableTotal');
        const remainingPayable = parseFloat(payableInput?.value) || 0;
        const finalTotal = parseFloat(finalPayableEl?.textContent) || 0;
        if (currentVal === 0) {
            cashInput.value = (remainingPayable > 0 ? remainingPayable : finalTotal).toFixed(2);
        } else if (remainingPayable > 0) {
            cashInput.value = (currentVal + remainingPayable).toFixed(2);
        }
    } else if (type === 'add') {
        cashInput.value = (currentVal + amount).toFixed(2);
    }
    cashInput.dispatchEvent(new Event('input', { bubbles: true }));
    cashInput.dispatchEvent(new Event('change', { bubbles: true }));
}

// EMI checkbox: show/hide plan and down payment
document.getElementById('useEmiCheckbox')?.addEventListener('change', function() {
    const useEmi = this.checked;
    document.getElementById('emiPlanSelect')?.classList.toggle('hidden', !useEmi);
    document.getElementById('emiDownPayment')?.classList.toggle('hidden', !useEmi);
    if (!useEmi) {
        document.getElementById('emiPlanSelect').value = '';
        document.getElementById('emiDownPayment').value = '0.00';
    }
    updatePaymentTotals();
});

// Wallet Payment - Use Full Button
document.getElementById('useFullWalletBtn')?.addEventListener('click', function() {
    if (!selectedCustomerId) {
        showToast('Please select a customer first!', 'warning', 3000);
        return;
    }
    
    const walletBalance = parseFloat(document.getElementById('customerWallet').value.replace(/[^\d.-]/g, '')) || 0;
    const maxWallet = parseFloat(document.getElementById('walletPaymentInput')?.max || 0);
    
    if (maxWallet <= 0) {
        if (walletBalance < 0) {
            showToast('Customer has negative wallet balance (has due amounts)!', 'warning', 3000);
        } else {
            showToast('No wallet balance available!', 'warning', 3000);
        }
        return;
    }
    
    // Payable now shows remaining to pay; use it as the amount wallet can cover
    const remainingPayable = parseFloat(document.getElementById('payableAmount').value) || 0;
    const walletToUse = Math.min(maxWallet, remainingPayable);
    
    if (walletToUse > 0) {
        document.getElementById('walletPaymentInput').value = walletToUse.toFixed(2);
        updatePaymentTotals();
        showToast(`Using ${walletToUse.toFixed(2)} ${window.posCurrency || 'BDT'} from wallet`, 'success', 2000);
    } else {
        showToast('No wallet payment needed', 'info', 2000);
    }
});

// Wallet Payment Input Listener
document.getElementById('walletPaymentInput')?.addEventListener('input', function() {
    const walletBalance = parseFloat(document.getElementById('customerWallet').value.replace(/[^\d.-]/g, '')) || 0;
    const walletPayment = parseFloat(this.value) || 0;
    const maxWallet = parseFloat(this.max) || 0;
    
    // Validate against available wallet balance (max attribute)
    if (walletPayment > maxWallet && maxWallet > 0) {
        showToast(`Available wallet balance is only ${maxWallet.toFixed(2)} ${window.posCurrency || 'BDT'}`, 'warning', 3000);
        this.value = maxWallet.toFixed(2);
    } else if (walletPayment < 0) {
        this.value = '0.00';
    }
    
    updatePaymentTotals();
});

// Coupon Functions
async function validateCouponCode(code, silent = false) {
    if (!code || code.trim() === '') {
        if (!silent) {
            showToast('Please enter a coupon code', 'warning', 3000);
        }
        return false;
    }
    
    if (cart.length === 0) {
        if (!silent) {
            showToast('Please add items to cart first', 'warning', 3000);
        }
        return false;
    }
    
    const mrpTotal = cart.reduce((sum, item) => sum + item.total, 0);
    
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const items = cart.map(item => ({
            product_id: item.product_id,
            quantity: parseFloat(item.quantity),
            unit_price: parseFloat(item.unit_price)
        }));
        const response = await fetch('/api/coupons/validate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || ''
            },
            body: JSON.stringify({
                code: code.trim(),
                subtotal: mrpTotal,
                customer_id: selectedCustomerId || null,
                items: items
            })
        });
        
        const result = await response.json();
        
        if (response.ok && result.success !== false) {
            const payableTotal = result.data.payable_total != null
                ? parseFloat(result.data.payable_total)
                : null;
            let discount = parseFloat(result.data.discount || 0) || 0;
            if (payableTotal != null && !Number.isNaN(payableTotal)) {
                discount = parseFloat(Math.max(0, mrpTotal - payableTotal).toFixed(2));
            }
            if (discount <= 0) {
                const errorMsg = result.message || 'This coupon does not apply to the items in your cart.';
                if (!silent) {
                    showToast(errorMsg, 'error', 4000);
                }
                const couponMessage = document.getElementById('couponMessage');
                couponMessage.textContent = errorMsg;
                couponMessage.className = 'mt-1 text-xs text-red-600';
                document.getElementById('couponInfo').classList.add('hidden');
                return false;
            }
            appliedCoupon = {
                code: code.trim(),
                discount: discount,
                payableTotal: payableTotal != null ? payableTotal : parseFloat((mrpTotal - discount).toFixed(2)),
                coupon: result.data.coupon
            };
            
            // Update UI
            document.getElementById('couponCode').value = code.trim();
            document.getElementById('couponCode').disabled = true;
            document.getElementById('applyCouponBtn').classList.add('hidden');
            document.getElementById('removeCouponBtn').classList.remove('hidden');
            
            const couponMessage = document.getElementById('couponMessage');
            couponMessage.textContent = '';
            couponMessage.className = 'mt-1 text-xs';
            
            const couponInfo = document.getElementById('couponInfo');
            const couponName = result.data.coupon?.name || code.trim();
            const discountAmount = parseFloat(result.data.discount || 0).toFixed(2);
            couponInfo.textContent = `${couponName}: -${discountAmount} ${window.posCurrency || 'BDT'}`;
            couponInfo.classList.remove('hidden');
            
            if (!silent) {
                showToast('Coupon applied successfully!', 'success', 3000);
            }
            
            // Recalculate totals
            calculateTotals();
            
            return true;
        } else {
            // Coupon is invalid
            const errorMsg = result.message || result.error || 'Invalid coupon code';
            
            if (!silent) {
                showToast(errorMsg, 'error', 4000);
            }
            
            // Update UI
            const couponMessage = document.getElementById('couponMessage');
            couponMessage.textContent = errorMsg;
            couponMessage.className = 'mt-1 text-xs text-red-600';
            
            document.getElementById('couponInfo').classList.add('hidden');
            
            return false;
        }
    } catch (error) {
        console.error('Coupon validation error:', error);
        if (!silent) {
            showToast('An error occurred while validating the coupon. Please try again.', 'error', 4000);
        }
        return false;
    }
}

function removeCoupon(silent = false) {
    appliedCoupon = null;
    
    // Update UI
    document.getElementById('couponCode').value = '';
    document.getElementById('couponCode').disabled = false;
    document.getElementById('applyCouponBtn').classList.remove('hidden');
    document.getElementById('removeCouponBtn').classList.add('hidden');
    document.getElementById('couponMessage').textContent = '';
    document.getElementById('couponMessage').className = 'mt-1 text-xs';
    document.getElementById('couponInfo').classList.add('hidden');
    
    // Recalculate totals
    calculateTotals();
    
    if (!silent) {
        showToast('Coupon removed', 'info', 2000);
    }
}

// Apply Coupon Button
document.getElementById('applyCouponBtn').addEventListener('click', function() {
    const code = document.getElementById('couponCode').value.trim();
    validateCouponCode(code);
});

// Remove Coupon Button
document.getElementById('removeCouponBtn').addEventListener('click', function() {
    removeCoupon();
});

// Coupon Code Input - Enter key to apply
document.getElementById('couponCode').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !this.disabled) {
        e.preventDefault();
        const code = this.value.trim();
        if (code) {
            validateCouponCode(code);
        }
    }
});

// Complete Order & Print Button
document.getElementById('completeOrderBtn').addEventListener('click', function() {
    checkout();
});

// Auto-checkout when Enter is pressed in cash receive
document.getElementById('cashReceive').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && cart.length > 0) {
        e.preventDefault();
        checkout();
    }
});

// Hold Invoice Function - Store cart in localStorage
function holdInvoice() {
    if (cart.length === 0 && freeItems.length === 0) {
        showToast('No items in cart to hold!', 'warning', 3000);
        return;
    }
    
    const invoiceData = {
        cart: cart,
        freeItems: freeItems, // Include free items
        customer_id: selectedCustomerId,
        warehouse_id: selectedWarehouseId,
        customer_phone: document.getElementById('customerPhone').value,
        customer_points: document.getElementById('customerPoints').value,
        timestamp: new Date().toISOString()
    };
    
    const heldInvoices = JSON.parse(localStorage.getItem('heldInvoices') || '[]');
    heldInvoices.push(invoiceData);
    localStorage.setItem('heldInvoices', JSON.stringify(heldInvoices));
    
    showToast('Invoice held successfully! You can recall it later.', 'success', 3000);
}

// Recall Invoice Function - Retrieve from localStorage
function recallInvoice() {
    const heldInvoices = JSON.parse(localStorage.getItem('heldInvoices') || '[]');
    
    if (heldInvoices.length === 0) {
        showToast('No held invoices found!', 'warning', 3000);
        return;
    }
    
    // Show list of held invoices
    if (heldInvoices.length === 1) {
        showConfirm('Load the held invoice? Current cart will be replaced.', function(result) {
            if (result) {
                loadHeldInvoice(heldInvoices[0], 0);
            }
        });
    } else {
        // Show selection dialog
        const invoiceList = heldInvoices.map((inv, idx) => {
            const date = new Date(inv.timestamp).toLocaleString();
            const itemCount = inv.cart.length;
            const total = inv.cart.reduce((sum, item) => sum + (item.quantity * item.unit_price), 0).toFixed(2);
            return `${idx + 1}. ${date} - ${itemCount} items - ${total} ${window.posCurrency || 'BDT'}`;
        }).join('\n');
        
        showPrompt(`Select invoice to recall:\n\n${invoiceList}\n\nEnter number (1-${heldInvoices.length}):`, '', function(selection) {
            if (selection !== null) {
                const index = parseInt(selection) - 1;
                if (index >= 0 && index < heldInvoices.length) {
                    showConfirm('Load this held invoice? Current cart will be replaced.', function(result) {
                        if (result) {
                            loadHeldInvoice(heldInvoices[index], index);
                        }
                    });
                } else {
                    showToast('Invalid selection!', 'error', 3000);
                }
            }
        });
    }
}

// Load Held Invoice into Cart
function loadHeldInvoice(invoiceData, index) {
    cart = invoiceData.cart || [];
    freeItems = invoiceData.freeItems || []; // Restore free items
    selectedCustomerId = invoiceData.customer_id || null;
    selectedWarehouseId = invoiceData.warehouse_id || document.getElementById('warehouseSelect').value;
    
    // Update UI
    if (selectedWarehouseId) {
        document.getElementById('warehouseSelect').value = selectedWarehouseId;
        document.getElementById('warehouseSelect').dispatchEvent(new Event('change'));
    }
    
    if (selectedCustomerId) {
        const customerSelect = document.getElementById('customerSelect');
        customerSelect.value = selectedCustomerId;
        const selectedOption = customerSelect.options[customerSelect.selectedIndex];
        updateCustomerFields(selectedOption);
    } else {
        // Clear customer fields
        document.getElementById('customerSelect').value = '';
        document.getElementById('customerSearch').value = '';
        updateCustomerFields(document.getElementById('customerSelect').options[0]);
    }
    
    updateCart();
    updateFreeItemsTable(); // Update free items display
    
    // Remove from held invoices
    const heldInvoices = JSON.parse(localStorage.getItem('heldInvoices') || '[]');
    heldInvoices.splice(index, 1);
    localStorage.setItem('heldInvoices', JSON.stringify(heldInvoices));
    
    showToast('Invoice recalled successfully!', 'success', 3000);
    document.getElementById('productSearch').focus();
}

// Reset Cart and Form
function resetCart() {
    cart = [];
    freeItems = []; // Clear free items too
    
    // Clear customer fields
    document.getElementById('customerSelect').value = '';
    document.getElementById('customerSearch').value = '';
    updateCustomerFields(document.getElementById('customerSelect').options[0]);
    
    const custAmtEl = document.getElementById('customerAmount');
    if (custAmtEl) custAmtEl.value = '0.00';
    document.getElementById('cashReceive').value = '0.00';
    
    // Clear payment inputs
    document.querySelectorAll('.payment-input').forEach(input => input.value = '0.00');
    document.querySelectorAll('input[name^="ref_"]').forEach(input => input.value = '');
    
    // Clear coupon
    removeCoupon();
    
    selectedCustomerId = null;
    updateCart();
    updateFreeItemsTable(); // Update free items display
}

// Hold Invoice Button
document.getElementById('holdInvoiceBtn').addEventListener('click', function() {
    holdInvoice();
});

// Recall Invoice Button
document.getElementById('recallInvoiceBtn').addEventListener('click', function() {
    recallInvoice();
});

// Print Receipt Function (can be called after order completion or manually)
function printReceipt() {
    // Get the last invoice number from the display
    const lastInvoiceNo = document.getElementById('lastInvoiceNo').textContent;
    
    if (lastInvoiceNo === '---' || !lastInvoiceNo) {
        showToast('No completed order to print!', 'warning', 3000);
        return;
    }
    
    // Use stored customer data if available, otherwise get from current selection
    const customerName = window.lastCompletedCustomerName || (() => {
        const customerSelect = document.getElementById('customerSelect');
        const selectedOption = customerSelect.options[customerSelect.selectedIndex];
        return selectedOption.value ? (selectedOption.dataset.name || selectedOption.text) : 'Walk-in Customer';
    })();
    const customerPhone = window.lastCompletedCustomerPhone || document.getElementById('customerPhone').value || '';
    const customerEmail = window.lastCompletedCustomerEmail || '';
    const customerAddress = window.lastCompletedCustomerAddress || '';
    const customerPoints = window.lastCompletedCustomerPoints || document.getElementById('customerPoints').value || '0';
    const wallet = window.lastCompletedWallet || null;
    const changeToWallet = window.lastCompletedChangeToWallet || 0;
    
    // Create print window with receipt
    const printWindow = window.open('', '_blank');
    const payableAmount = window.lastCompletedPayableAmount || parseFloat(document.getElementById('payableAmount').value) || 0;
    const roundOff = Math.abs(parseFloat(window.lastCompletedRoundOff || 0) || 0);
    const grossTotal = roundOff > 0 ? parseFloat((payableAmount + roundOff).toFixed(2)) : payableAmount;
    const cashReceive = window.lastCompletedCashReceive || parseFloat(document.getElementById('cashReceive').value) || 0;
    const changeAmount = window.lastCompletedChangeAmount || parseFloat(document.getElementById('changeAmount').value) || 0;
    const mrpTotal = window.lastCompletedMrpTotal || parseFloat(document.getElementById('mrpTotal').textContent) || 0;
    
    // Use stored cart data if available, otherwise show message
    const storedCart = window.lastCompletedCart || [];
    const storedFreeItems = window.lastCompletedFreeItems || [];
    
    if (storedCart.length === 0 && storedFreeItems.length === 0) {
        showToast('No order data available to print!', 'warning', 3000);
        return;
    }
    
    const rDocType = '<!DOCTYPE html>';
    const rHtmlOpen = '<' + 'html>';
    const rHtmlClose = '<' + '/html>';
    const rHeadOpen = '<' + 'head>';
    const rHeadClose = '<' + '/head>';
    const rStyleOpen = '<' + 'style>';
    const rStyleClose = '<' + '/style>';
    const rBodyOpen = '<' + 'body>';
    const rBodyClose = '<' + '/body>';

    const receiptHtml = `
        ${rDocType}
        ${rHtmlOpen}
        ${rHeadOpen}
            <title>POS Receipt</title>
            ${rStyleOpen}
                body { font-family: Arial, sans-serif; padding: 20px; max-width: 320px; margin: 0 auto; }
                .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px; }
                .header h1 { margin: 0; font-size: 22px; font-weight: bold; }
                .info { margin-bottom: 15px; font-size: 11px; }
                .info div { margin: 3px 0; }
                .customer-section { background-color: #f5f5f5; padding: 10px; border-radius: 5px; margin-bottom: 15px; border: 1px solid #ddd; }
                .customer-section h3 { margin: 0 0 8px 0; font-size: 14px; font-weight: bold; color: #333; }
                .customer-section div { margin: 3px 0; font-size: 12px; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 11px; table-layout: fixed; }
                table th, table td { padding: 4px; border-bottom: 1px solid #ddd; }
                table th { background-color: #f0f0f0; font-weight: bold; }
                table td.serial-cell { font-size: 10px; font-family: monospace; word-break: break-word; max-width: 90px; }
                .total-section { border-top: 2px solid #000; padding-top: 10px; margin-top: 15px; }
                .total-row { display: flex; justify-content: space-between; margin: 5px 0; font-size: 14px; }
                .grand-total { font-weight: bold; font-size: 18px; margin-top: 10px; border-top: 1px solid #000; padding-top: 5px; }
                .footer { text-align: center; margin-top: 20px; padding-top: 10px; border-top: 1px solid #ddd; font-size: 11px; }
                .free-items-section { background-color: #ecfdf5; }
                @media print { 
                    body { padding: 10px; }
                    button { display: none; }
                    .customer-section { background-color: #f5f5f5 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                    .free-items-section { background-color: #ecfdf5 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
            ${rStyleClose}
        ${rHeadClose}
        ${rBodyOpen}
            <div class="header">
                <h1>POS RECEIPT</h1>
            </div>
            <div class="info">
                <div><strong>Outlet:</strong> ${(document.getElementById('outletName') && document.getElementById('outletName').textContent) || 'Store'}</div>
                <div><strong>User:</strong> ${window.lastCompletedSalesperson || '{{ auth()->user()->name ?? "POS" }}'}</div>
                <div><strong>Terminal:</strong> POS</div>
                <div><strong>Date:</strong> ${new Date().toLocaleString()}</div>
                <div><strong>Invoice #:</strong> ${lastInvoiceNo}</div>
                ${window.lastCompletedOrderId ? `<div><strong>Order ID:</strong> ${window.lastCompletedOrderId}</div>` : ''}
            </div>
            
            ${customerName !== 'Walk-in Customer' || customerPhone || customerEmail || customerAddress ? `
            <div class="customer-section">
                <h3>Customer Details</h3>
                ${customerName !== 'Walk-in Customer' ? `<div><strong>Name:</strong> ${customerName}</div>` : ''}
                ${customerPhone ? `<div><strong>Phone:</strong> ${customerPhone}</div>` : ''}
                ${customerEmail ? `<div><strong>Email:</strong> ${customerEmail}</div>` : ''}
                ${customerAddress ? `<div><strong>Address:</strong> ${customerAddress}</div>` : ''}
                ${customerPoints && parseFloat(customerPoints) > 0 ? `<div><strong>Loyalty Points:</strong> ${parseFloat(customerPoints).toFixed(0)}</div>` : ''}
                ${wallet ? `<div><strong>Store Credit:</strong> ${wallet.formatted_store_credit || (wallet.store_credit_balance != null ? Number(wallet.store_credit_balance).toFixed(2) : '0.00')}</div>` : ''}
                ${wallet && (wallet.refund_owed || 0) > 0 ? `<div><strong>Refund to Receive:</strong> ${wallet.formatted_refund_owed || Number(wallet.refund_owed).toFixed(2)}</div>` : ''}
                ${changeAmount > 0 ? `<div><strong>Change:</strong> ${changeAmount.toFixed(2)} ${window.posCurrency || 'BDT'}${changeToWallet > 0 ? ' (added to wallet)' : ' (returned in cash)'}</div>` : ''}
            </div>
            ` : ''}
            
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th style="text-align: center;">Qty</th>
                        <th style="text-align: right;">Price</th>
                        <th style="text-align: right;">Total</th>
                        ${window.hideSerialBatchField ? '' : '<th>Serial/IMEI / Batch</th>'}
                    </tr>
                </thead>
                <tbody>
                    ${storedCart.map(item => {
                        const serialDisplay = (item.serial_imei && String(item.serial_imei).trim()) ? String(item.serial_imei).trim()
                            : (item.batch_numbers && item.batch_numbers.length) ? item.batch_numbers.join(', ') : '—';
                        const serialTd = window.hideSerialBatchField ? '' : `<td class="serial-cell">${serialDisplay}</td>`;
                        return `
                        <tr>
                            <td>${item.product_name}${item.product_sku ? ' (' + item.product_sku + ')' : ''}</td>
                            <td style="text-align: center;">${item.quantity}</td>
                            <td style="text-align: right;">${item.unit_price.toFixed(2)}</td>
                            <td style="text-align: right;">${item.total.toFixed(2)}</td>
                            ${serialTd}
                        </tr>
                    `;
                    }).join('')}
                </tbody>
            </table>
            
            ${storedFreeItems.length > 0 ? `
            <div style="margin-top: 15px; padding: 10px; background-color: #ecfdf5; border: 1px dashed #10b981; border-radius: 5px;">
                <div style="font-weight: bold; font-size: 13px; color: #059669; margin-bottom: 8px; text-align: center;">
                    <span style="margin-right: 5px;">🎁</span> FREE ITEMS <span style="margin-left: 5px;">🎁</span>
                </div>
                <table style="width: 100%; border-collapse: collapse; font-size: 11px;">
                    <thead>
                        <tr style="background-color: #d1fae5;">
                            <th style="padding: 4px; text-align: left; border-bottom: 1px solid #10b981;">Item</th>
                            <th style="padding: 4px; text-align: right; border-bottom: 1px solid #10b981;">Qty</th>
                            <th style="padding: 4px; text-align: right; border-bottom: 1px solid #10b981;">Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${storedFreeItems.map(item => `
                            <tr>
                                <td style="padding: 4px; border-bottom: 1px solid #d1fae5;">${item.product_name}${item.product_sku ? ' (' + item.product_sku + ')' : ''}${item.reason ? '<br><small style="color: #6b7280;">' + item.reason + '</small>' : ''}</td>
                                <td style="padding: 4px; text-align: right; border-bottom: 1px solid #d1fae5;">${item.quantity}</td>
                                <td style="padding: 4px; text-align: right; border-bottom: 1px solid #d1fae5; color: #059669; font-weight: bold;">FREE</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            ` : ''}
            <div class="total-section">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>${(window.lastCompletedSubtotal || mrpTotal).toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                </div>
                ${(window.lastCompletedDiscount || 0) > 0 ? `
                <div class="total-row" style="color: #dc2626;">
                    <span>Discount:</span>
                    <span>-${(window.lastCompletedDiscount || 0).toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                </div>
                ` : ''}
                ${(window.lastCompletedCouponDiscount || 0) > 0 ? `
                <div class="total-row" style="color: #dc2626;">
                    <span>Coupon Discount:</span>
                    <span>-${(window.lastCompletedCouponDiscount || 0).toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                </div>
                ` : ''}
                ${(window.lastCompletedLoyaltyPointsUsed || 0) > 0 ? `
                <div class="total-row" style="color: #dc2626;">
                    <span>Loyalty Points Used:</span>
                    <span>-${(window.lastCompletedLoyaltyPointsUsed || 0).toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                </div>
                ` : ''}
                ${(window.lastCompletedTax || 0) > 0 ? `
                <div class="total-row">
                    <span>Tax:</span>
                    <span>${(window.lastCompletedTax || 0).toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                </div>
                ` : ''}
                ${roundOff > 0 ? `
                <div class="total-row">
                    <span>Bill Amount:</span>
                    <span>${grossTotal.toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                </div>
                <div class="total-row" style="color: #dc2626;">
                    <span>Round Off:</span>
                    <span>${roundOff.toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                </div>
                ` : ''}
                <div class="total-row grand-total">
                    <span>${roundOff > 0 ? 'Final Payable:' : 'TOTAL:'}</span>
                    <span>${payableAmount.toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                </div>
            </div>
            
            <div class="payment-section" style="border-top: 2px solid #000; padding-top: 10px; margin-top: 15px; font-size: 12px;">
                <div style="margin-bottom: 8px; font-weight: bold; font-size: 13px;">Payment Details:</div>
                <div style="margin-bottom: 5px;">
                    <strong>Payment Status:</strong> ${(window.lastCompletedPaymentStatus || 'paid').toUpperCase()}
                </div>
                ${(window.lastCompletedPayments || []).length > 0 ? `
                <div style="margin-top: 8px; margin-bottom: 5px;"><strong>Payment Methods:</strong></div>
                ${(window.lastCompletedPayments || []).map(payment => {
                    const methodName = payment.display_name || payment.method.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                    return `<div style="margin-left: 15px; margin-bottom: 3px;">
                        ${methodName}: ${parseFloat(payment.amount || 0).toFixed(2)} ${window.posCurrency || 'BDT'}
                        ${payment.reference ? ' (Ref: ' + payment.reference + ')' : ''}
                    </div>`;
                }).join('')}
                ` : `
                <div style="margin-left: 15px; margin-bottom: 3px;">
                    ${(function() {
                        const names = { cash: 'Cash', card: 'Card', nagad: 'Nagad', sslcommerz: 'eCom Online', store_credit: 'Wallet Balance', mixed: 'Mixed', due: 'Due', credit: 'Credit' };
                        const m = window.lastCompletedPaymentMethod || 'cash';
                        return (names[m] || m.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()));
                    })()}: ${(window.lastCompletedTotalPaid || cashReceive).toFixed(2)} ${window.posCurrency || 'BDT'}
                </div>
                `}
                <div style="margin-top: 8px; display: flex; justify-content: space-between;">
                    <span><strong>Total Paid:</strong></span>
                    <span><strong>${(window.lastCompletedTotalPaid || cashReceive).toFixed(2)} ${window.posCurrency || 'BDT'}</strong></span>
                </div>
                ${(function() {
                    const dueSummary = window.lastCompletedCustomerDueSummary;
                    const orderDue = (window.lastCompletedDueAmount || 0);
                    const prevDue = dueSummary ? parseFloat(dueSummary.previous_due || 0) : 0;
                    const totalDue = dueSummary ? parseFloat(dueSummary.total_due || (prevDue + orderDue)) : orderDue;

                    if (orderDue <= 0 && prevDue <= 0 && totalDue <= 0) return '';

                    return `
                    <div style="margin-top: 8px; padding-top: 6px; border-top: 1px dashed #bbb; font-size: 11px;">
                        ${orderDue > 0 ? `
                        <div style="display: flex; justify-content: space-between; color: #dc2626; font-weight: bold; margin-bottom: 2px;">
                            <span>This Invoice Due:</span>
                            <span>${orderDue.toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                        </div>
                        ` : ''}
                        ${prevDue > 0 ? `
                        <div style="display: flex; justify-content: space-between; color: #4b5563; margin-bottom: 2px;">
                            <span>Previous Balance Due:</span>
                            <span>${prevDue.toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                        </div>
                        ` : ''}
                        ${totalDue > 0 ? `
                        <div style="display: flex; justify-content: space-between; color: #991b1b; font-weight: bold; margin-top: 4px; padding-top: 3px; border-top: 1px solid #ddd; font-size: 12px;">
                            <span>Total Outstanding Due:</span>
                            <span>${totalDue.toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                        </div>
                        ` : ''}
                    </div>
                    `;
                })()}
                ${changeAmount > 0 ? `
                <div style="margin-top: 5px; display: flex; justify-content: space-between;">
                    <span>${changeToWallet > 0 ? 'Change added to wallet:' : 'Change returned in cash:'}</span>
                    <span>${changeAmount.toFixed(2)} ${window.posCurrency || 'BDT'}</span>
                </div>
                ` : ''}
                ${(window.lastCompletedLoyaltyPointsEarned || 0) > 0 ? `
                <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #ddd; color: #059669;">
                    <strong>Loyalty Points Earned:</strong> ${parseFloat(window.lastCompletedLoyaltyPointsEarned || 0).toFixed(0)} points
                </div>
                ` : ''}
            </div>
            <div class="footer">
                <div><strong>Thank you for your purchase!</strong></div>
                <div>${new Date().toLocaleString()}</div>
            </div>
            <button onclick="window.print()" style="margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; border-radius: 5px;">Print Receipt</button>
        ${rBodyClose}
        ${rHtmlClose}
    `;
    
    if (!printWindow) {
        showToast('Receipt popup was blocked by browser. Please allow popups to print receipts.', 'warning', 5000);
        return;
    }
    printWindow.document.write(receiptHtml);
    printWindow.document.close();
    
    // Auto-print after a short delay
    setTimeout(() => {
        try {
            printWindow.print();
        } catch (e) {
            console.error('Print error:', e);
        }
    }, 500);
}

// Void Button
document.getElementById('voidBtn').addEventListener('click', function() {
    if (cart.length === 0 && freeItems.length === 0) {
        showToast('No invoice to void!', 'warning', 3000);
        return;
    }
    showConfirm('Are you sure you want to void this invoice? All items will be cleared.', function(result) {
        if (result) {
            resetCart();
            showToast('Invoice voided', 'success', 3000);
            document.getElementById('productSearch').focus();
        }
    });
});

// Keyboard Shortcuts
document.addEventListener('keydown', function(e) {
    // Prevent shortcuts when typing in inputs
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'SELECT' || e.target.tagName === 'TEXTAREA') {
        // Allow Enter in cash receive for checkout
        if (e.key === 'Enter' && e.target.id === 'cashReceive' && cart.length > 0) {
            e.preventDefault();
            checkout();
            return;
        }
        // Allow F keys
        if (e.key.startsWith('F') && !e.ctrlKey && !e.altKey && !e.shiftKey) {
            // Continue to process F keys
        } else {
            return;
        }
    }
    
    // F2 - Focus product search
    if (e.key === 'F2') {
        e.preventDefault();
        document.getElementById('productSearch').focus();
    }
    
    // F3 - Focus customer search
    if (e.key === 'F3') {
        e.preventDefault();
        document.getElementById('customerSearch').focus();
    }
    
    // F9 - Checkout
    if (e.key === 'F9' && !e.ctrlKey && !e.altKey && !e.shiftKey) {
        e.preventDefault();
        if (cart.length > 0) {
            checkout();
        } else {
            showToast('Cart is empty!', 'warning', 3000);
        }
    }
    
    // F10 - Hold Invoice
    if (e.key === 'F10' && !e.ctrlKey && !e.altKey && !e.shiftKey) {
        e.preventDefault();
        holdInvoice();
    }
    
    // F11 - Recall Invoice
    if (e.key === 'F11' && !e.ctrlKey && !e.altKey && !e.shiftKey) {
        e.preventDefault();
        recallInvoice();
    }
});

// Fullscreen Toggle
function toggleFullscreen() {
    const posContainer = document.getElementById('posContainer');
    
    if (!document.fullscreenElement && !document.webkitFullscreenElement && !document.msFullscreenElement) {
        // Enter fullscreen - target the POS container
        if (posContainer.requestFullscreen) {
            posContainer.requestFullscreen();
        } else if (posContainer.webkitRequestFullscreen) {
            posContainer.webkitRequestFullscreen(Element.ALLOW_KEYBOARD_INPUT);
        } else if (posContainer.mozRequestFullScreen) {
            posContainer.mozRequestFullScreen();
        } else if (posContainer.msRequestFullscreen) {
            posContainer.msRequestFullscreen();
        }
    } else {
        // Exit fullscreen
        if (document.exitFullscreen) {
            document.exitFullscreen();
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        } else if (document.mozCancelFullScreen) {
            document.mozCancelFullScreen();
        } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
        }
    }
}

// Listen for fullscreen changes
document.addEventListener('fullscreenchange', updateFullscreenButton);
document.addEventListener('webkitfullscreenchange', updateFullscreenButton);
document.addEventListener('mozfullscreenchange', updateFullscreenButton);
document.addEventListener('MSFullscreenChange', updateFullscreenButton);

function updateFullscreenButton() {
    const posContainer = document.getElementById('posContainer');
    const isFullscreen = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
    const fullscreenIcon = document.getElementById('fullscreenIcon');
    const fullscreenText = document.getElementById('fullscreenText');
    
    if (isFullscreen) {
        // Adjust container to use full viewport height
        posContainer.style.height = '100vh';
        posContainer.style.position = 'fixed';
        posContainer.style.top = '0';
        posContainer.style.left = '0';
        posContainer.style.width = '100vw';
        posContainer.style.zIndex = '9999';
        posContainer.style.backgroundColor = '#f9fafb';
        
        fullscreenIcon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6v12M18 18V6"></path>
        `;
        fullscreenText.textContent = 'Exit Full Screen';
    } else {
        // Restore original styling
        posContainer.style.height = 'calc(100vh - 4rem)';
        posContainer.style.position = '';
        posContainer.style.top = '';
        posContainer.style.left = '';
        posContainer.style.width = '';
        posContainer.style.zIndex = '';
        
        fullscreenIcon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
        `;
        fullscreenText.textContent = 'Full Screen';
    }
}

// Checkout Mutex & Button State
let isProcessingCheckout = false;

function setCheckoutBtnState(processing) {
    const btn = document.getElementById('completeOrderBtn');
    if (!btn) return;
    if (processing) {
        btn.disabled = true;
        if (!btn.dataset.originalHtml) {
            btn.dataset.originalHtml = btn.innerHTML;
        }
        btn.innerHTML = `<svg class="animate-spin -ml-1 mr-2 h-5 w-5 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg><span>Processing...</span>`;
        btn.classList.add('opacity-75', 'cursor-not-allowed');
    } else {
        btn.disabled = false;
        if (btn.dataset.originalHtml) {
            btn.innerHTML = btn.dataset.originalHtml;
        }
        btn.classList.remove('opacity-75', 'cursor-not-allowed');
    }
}

// Checkout Function
async function checkout() {
    const isReadOnly = {{ !empty($readOnlyComplianceMode) ? 'true' : 'false' }};
    if (isReadOnly) {
        showToast('{{ !empty($isSubscriptionGracePeriod) ? "সাবস্ক্রিপশনের মেয়াদ শেষ হওয়ায় স্টোরটি রিড-অনলি মোডে রয়েছে। নতুন সেল সম্পন্ন করতে অনুগ্রহ করে সাবস্ক্রিপশন রিনিউ করুন।" : "System is in read-only mode. New transactions are blocked." }}', 'error', 6000);
        return;
    }

    if (isProcessingCheckout) {
        console.warn('Checkout already in progress, ignoring click.');
        return;
    }

    // Allow checkout if either cart has items OR freeItems has items
    if (cart.length === 0 && freeItems.length === 0) {
        showToast('Cart is empty! Add items or free items to checkout.', 'warning', 3000);
        return;
    }
    
    if (!selectedWarehouseId) {
        showToast('Please select a warehouse!', 'warning', 3000);
        return;
    }

    // Customer change can re-validate coupons asynchronously (wallet load); ensure discount is current before due/payment math.
    if (appliedCoupon?.code) {
        const couponOk = await revalidateAppliedCoupon(true);
        if (!couponOk) {
            showToast('Coupon is no longer valid for this customer or cart. Please review the total and try again.', 'error', 5000);
            return;
        }
    }
    calculateTotals();

    const orderTotal = getOrderTotal();
    const { roundOff, effectiveTotal: effectiveOrderTotal } = getCartRoundOff(orderTotal);
    const cashReceive = parseFloat(document.getElementById('cashReceive').value) || 0;
    const changeAmount = parseFloat(document.getElementById('changeAmount').value) || 0;
    const changeCheckbox = document.getElementById('changeReturnedCheckbox');
    let isChangeReturned = changeCheckbox ? changeCheckbox.checked : true;

    // If no registered customer, always return change in cash
    if (!selectedCustomerId && changeCheckbox && !isChangeReturned && changeAmount > 0) {
        isChangeReturned = true;
        changeCheckbox.checked = true;
        showToast('Walk-in customer: change must be returned in cash. Change to wallet is only allowed for registered customers.', 'info', 4000);
    }

    // Amount of change that should go to wallet (only for registered customers when unchecked)
    const changeToWallet = (!isChangeReturned && selectedCustomerId && changeAmount > 0) ? changeAmount : 0;
    window.currentChangeToWallet = changeToWallet;

    // Collect all payment methods
    const paymentInputs = document.querySelectorAll('.payment-input');
    let totalPaid = 0;

    // Get wallet payment first (if customer selected)
    const walletPayment = parseFloat(document.getElementById('walletPaymentInput')?.value || 0);
    if (walletPayment > 0) {
        totalPaid += walletPayment;
    }

    // Get cash payment
    if (cashReceive > 0) {
        totalPaid += cashReceive;
    }

    // Get other payment methods (wallet is counted separately above)
    paymentInputs.forEach(input => {
        if (input.name === 'payment_wallet') {
            return;
        }
        const amount = parseFloat(input.value) || 0;
        if (amount > 0) {
            totalPaid += amount;
        }
    });

    // EMI: validate and proceed with down payment only
    const useEmiCheckbox = document.getElementById('useEmiCheckbox');
    if (useEmiCheckbox && useEmiCheckbox.checked) {
        if (!selectedCustomerId) {
            showToast('Please select a customer for EMI.', 'warning', 3000);
            return;
        }
        const emiPlanSelect = document.getElementById('emiPlanSelect');
        const emiDownPaymentInput = document.getElementById('emiDownPayment');
        const emiPlanId = emiPlanSelect?.value;
        const downPayment = parseFloat(emiDownPaymentInput?.value || 0) || 0;
        if (!emiPlanId) {
            showToast('Please select an EMI plan.', 'warning', 3000);
            return;
        }
        if (downPayment >= effectiveOrderTotal) {
            showToast('Down payment must be less than order total.', 'warning', 3000);
            return;
        }
        proceedCheckout(downPayment, effectiveOrderTotal, false);
        return;
    }

    // Validate payment - Walk-in customer must enter payment; due sale is NOT allowed for Walk-in Customer
    if (totalPaid === 0 && !selectedCustomerId) {
        showToast('Please enter payment amount! Due sale is not allowed for Walk-in Customer.', 'warning', 4000);
        document.getElementById('cashReceive').focus();
        return;
    }

    // Compare total paid to rounded order total for due-sale check
    if (totalPaid + 0.001 < effectiveOrderTotal) {
        if (selectedCustomerId) {
            const dueAmount = effectiveOrderTotal - totalPaid;
            const previousDue = parseFloat(window.currentCustomerWallet?.total_due || document.getElementById('customerPreviousDue')?.value || 0) || 0;
            const newTotalDue = previousDue + dueAmount;
            
            let confirmMsg = `Payment: ${totalPaid.toFixed(2)} / Payable: ${effectiveOrderTotal.toFixed(2)}\n\n` +
                             `• This Invoice Due: ${dueAmount.toFixed(2)} ${window.posCurrency || 'BDT'}\n`;
            if (previousDue > 0) {
                confirmMsg += `• Previous Balance Due: ${previousDue.toFixed(2)} ${window.posCurrency || 'BDT'}\n` +
                              `• Total Outstanding Due: ${newTotalDue.toFixed(2)} ${window.posCurrency || 'BDT'}\n`;
            }
            confirmMsg += `\nContinue as due sale?`;

            showConfirm(confirmMsg, function(result) {
                if (result) {
                    proceedCheckout(totalPaid, effectiveOrderTotal, true);
                }
            });
            return;
        } else {
            showToast(`Total payment (${totalPaid.toFixed(2)}) is less than payable amount (${effectiveOrderTotal.toFixed(2)}). Due sale is not allowed for Walk-in Customer!`, 'error', 5000);
            document.getElementById('cashReceive').focus();
            return;
        }
    }

    proceedCheckout(totalPaid, effectiveOrderTotal, false);
}

// Proceed with checkout
async function proceedCheckout(totalPaid, payableAmount, isDueSale = false) {
    if (isProcessingCheckout) {
        console.warn('Checkout already in progress, ignoring duplicate call');
        return;
    }
    isProcessingCheckout = true;
    setCheckoutBtnState(true);
    const cashReceive = parseFloat(document.getElementById('cashReceive').value) || 0;
    const changeAmount = parseFloat(document.getElementById('changeAmount').value) || 0;
    const changeToWallet = (selectedCustomerId && window.currentChangeToWallet && window.currentChangeToWallet > 0)
        ? window.currentChangeToWallet
        : 0;
    const paymentInputs = document.querySelectorAll('.payment-input');
    
    // Collect all payment methods with amounts
    const payments = [];
    let hasMultiplePayments = false;
    let walletPaymentUsed = 0;
    
    // Get wallet payment first (if customer selected and wallet has balance)
    const walletPayment = parseFloat(document.getElementById('walletPaymentInput')?.value || 0);
    if (walletPayment > 0 && selectedCustomerId) {
        walletPaymentUsed = walletPayment;
        payments.push({
            method: 'store_credit',
            amount: walletPayment,
            reference: null,
            display_name: 'Wallet Balance'
        });
    }
    
    // POS banks from Bank Management (dynamic)
    window.posBanks = @json($banks ?? []);
    const paymentMethodMap = { cash: 'cash', store_credit: 'store_credit' };
    const paymentDisplayNames = {
        'cash': 'Cash',
        'store_credit': 'Wallet Balance',
        'card': 'Card',
        'nagad': 'Nagad',
        'sslcommerz': 'eCom Online',
        'mixed': 'Mixed',
        'due': 'Due',
        'credit': 'Credit'
    };
    (window.posBanks || []).forEach(function(bank) {
        const key = 'payment_bank_' + bank.id;
        paymentMethodMap[key] = bank.code === 'NAGAD' ? 'nagad' : (bank.code === 'ECOMONLINE' ? 'sslcommerz' : 'card');
        paymentDisplayNames[key] = bank.name;
    });

    // Collect all payment methods (excluding cash receive and wallet, which are handled separately)
    paymentInputs.forEach(input => {
        const amount = parseFloat(input.value) || 0;
        if (amount > 0 && input.name !== 'payment_wallet') {
            const methodName = input.name;
            const methodCode = paymentMethodMap[methodName] || 'cash';
            const refInput = document.querySelector(`input[name="ref_${methodName.replace('payment_', '')}"]`);
            const reference = refInput ? refInput.value.trim() : null;
            const payload = {
                method: methodCode,
                amount: amount,
                reference: reference || null,
                display_name: paymentDisplayNames[methodName] || paymentDisplayNames[methodCode] || methodCode
            };
            if (methodName.startsWith('payment_bank_')) {
                const bankId = parseInt(methodName.replace('payment_bank_', ''), 10);
                if (!isNaN(bankId)) payload.bank_id = bankId;
            }
            payments.push(payload);
        }
    });

    // Add cash receive payment if any (this is the main cash payment)
    if (cashReceive > 0) {
        payments.push({
            method: 'cash',
            amount: cashReceive,
            reference: null,
            display_name: 'Cash'
        });
    }
    
    // Determine primary payment method
    let paymentMethod = 'cash';
    if (isDueSale && totalPaid === 0) {
        paymentMethod = 'due';
    } else if (isDueSale && totalPaid < payableAmount) {
        paymentMethod = 'credit'; // Partial payment on credit
    } else if (payments.length === 0) {
        paymentMethod = 'cash';
    } else if (payments.length === 1) {
        paymentMethod = payments[0].method;
        // If wallet payment is the only payment, use store_credit
        if (walletPaymentUsed > 0 && payments[0].method === 'store_credit') {
            paymentMethod = 'store_credit';
        }
    } else {
        paymentMethod = 'mixed';
        hasMultiplePayments = true;
    }
    
    // EMI: override payment to down payment only
    const useEmiCheckbox = document.getElementById('useEmiCheckbox');
    const isEmi = useEmiCheckbox && useEmiCheckbox.checked;
    const emiPlanSelect = document.getElementById('emiPlanSelect');
    const emiDownPaymentInput = document.getElementById('emiDownPayment');
    if (isEmi) {
        if (!selectedCustomerId) {
            showToast('Please select a customer for EMI.', 'warning', 3000);
            return;
        }
        const emiPlanId = emiPlanSelect?.value;
        const downPayment = parseFloat(emiDownPaymentInput?.value || 0) || 0;
        if (!emiPlanId) {
            showToast('Please select an EMI plan.', 'warning', 3000);
            return;
        }
        if (downPayment >= payableAmount) {
            showToast('Down payment must be less than order total.', 'warning', 3000);
            return;
        }
        paymentMethod = 'emi';
        totalPaid = downPayment;
    }
    
    // Combine regular items with free items (free items have unit_price = 0)
    const allItems = [
        ...cart.map(item => ({
            product_id: parseInt(item.product_id),
            variant_id: item.variant_id ? parseInt(item.variant_id) : null,
            quantity: parseFloat(item.quantity),
            unit_price: parseFloat(item.unit_price),
            serial_imei: (item.serial_imei != null ? String(item.serial_imei).trim() : '') || null,
            is_free_item: false
        })),
        ...freeItems.map(item => ({
            product_id: parseInt(item.product_id),
            variant_id: null,
            quantity: parseFloat(item.quantity),
            unit_price: 0, // Free items have 0 price
            is_free_item: true,
            notes: item.reason || 'Free item'
        }))
    ];
    
    const orderData = {
        warehouse_id: parseInt(selectedWarehouseId),
        customer_id: selectedCustomerId || null,
        items: allItems,
        discount_rate: 0,
        tax_rate: 0,
        payment_method: paymentMethod,
        payment_amount: totalPaid,
        payments: isEmi ? null : (payments.length > 0 ? payments : null), // EMI: only down payment
        store_credit_used: isEmi ? 0 : walletPaymentUsed,
        change_to_wallet: changeToWallet > 0 ? changeToWallet : null,
        is_due_sale: isEmi ? false : (isDueSale || (totalPaid + 0.001 < payableAmount && selectedCustomerId)),
        round_off_amount: Math.abs(getCartRoundOff(getOrderTotal()).roundOff),
        coupon_code: appliedCoupon ? appliedCoupon.code : null,
        notes: null,
        exchange_return_id: document.getElementById('posExchangeReturnId')?.value ? parseInt(document.getElementById('posExchangeReturnId').value) : null
    };
    if (isEmi) {
        orderData.payment_type = 'emi';
        orderData.emi_plan_id = parseInt(emiPlanSelect?.value || 0);
        orderData.down_payment = parseFloat(emiDownPaymentInput?.value || 0) || 0;
    }
    
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        console.log('Sending checkout request:', orderData); // Debug log
        
        let response;
        try {
            response = await fetch('/api/pos/checkout', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify(orderData)
            });
        } catch (fetchError) {
            console.error('Network error during checkout:', fetchError);
            showToast('Network error: Unable to connect to server. Please check your connection.', 'error', 6000);
            return;
        }
        
        console.log('Checkout response status:', response.status, response.statusText); // Debug log
        
        // Parse response JSON
        let result;
        try {
            const responseText = await response.text();
            console.log('Checkout response text (first 500 chars):', responseText.substring(0, 500)); // Debug log
            result = JSON.parse(responseText);
            console.log('Checkout response data:', result); // Debug log
        } catch (parseError) {
            console.error('Failed to parse response as JSON:', parseError);
            showToast('Server returned invalid response. Status: ' + response.status + '. Please check the console (F12) for details.', 'error', 6000);
            return;
        }
        
        // If response is not ok, handle error
        if (!response.ok) {
            const errorMsg = result.message || result.error || (result.data?.message) || `Server error (${response.status}): ${response.statusText}`;
            console.error('Checkout API error:', response.status, result);
            
            // Check for validation errors
            if (result.errors && typeof result.errors === 'object') {
                const validationErrors = Object.values(result.errors).flat().join(', ');
                showToast('Validation Error: ' + validationErrors, 'error', 6000);
                return;
            }
            
            // Check if error is about insufficient stock
            if (errorMsg.toLowerCase().includes('insufficient stock')) {
                showConfirm(
                    errorMsg + '\n\nDo you want to proceed anyway and allow negative stock?',
                    function(confirmed) {
                        if (confirmed) {
                            orderData.allow_stock_override = true;
                            retryCheckout(orderData);
                        }
                    }
                );
            } else {
                showToast('Error: ' + errorMsg, 'error', 6000);
            }
            return;
        }
        
        if (result.success !== false && !result.error) {
            const orderNumber = result.data?.receipt?.order_number || result.data?.order?.order_number || result.order?.order_number || 'N/A';
            const orderData = result.data?.order || result.data || {};
            const orderPayments = result.data?.payments || orderData.payments || [];
            document.getElementById('lastInvoiceNo').textContent = orderNumber;
            
            // Merge server item data (serial_imei, batch_numbers) into cart for receipt
            const orderItemsOverride = orderData.items || [];
            for (let i = 0; i < cart.length && i < orderItemsOverride.length; i++) {
                if (orderItemsOverride[i].serial_imei != null && String(orderItemsOverride[i].serial_imei).trim() !== '') {
                    cart[i].serial_imei = orderItemsOverride[i].serial_imei;
                }
                if (orderItemsOverride[i].batch_numbers && orderItemsOverride[i].batch_numbers.length) {
                    cart[i].batch_numbers = orderItemsOverride[i].batch_numbers;
                }
            }
            // Store cart data and customer info before resetting for receipt printing (payableAmount param = order total)
            window.lastCompletedCart = JSON.parse(JSON.stringify(cart));
            window.lastCompletedFreeItems = JSON.parse(JSON.stringify(freeItems)); // Store free items for receipt
            window.lastCompletedPayableAmount = parseFloat(orderData.total_amount ?? payableAmount) || 0;
            window.lastCompletedRoundOff = parseFloat(orderData.round_off_amount ?? document.getElementById('roundOff')?.value ?? 0) || 0;
            window.lastCompletedCashReceive = parseFloat(document.getElementById('cashReceive').value) || 0;
            window.lastCompletedChangeAmount = parseFloat(document.getElementById('changeAmount').value) || 0;
            window.lastCompletedChangeToWallet = window.currentChangeToWallet || 0;
            window.lastCompletedMrpTotal = parseFloat(orderData.subtotal ?? document.getElementById('mrpTotal').textContent) || 0;

            // Store payment details - prefer client payments (have full display names for receipt)
            const paymentDisplayNamesFromCode = { card: 'Card', nagad: 'Nagad', sslcommerz: 'eCom Online', store_credit: 'Wallet Balance', cash: 'Cash', mixed: 'Mixed', due: 'Due', credit: 'Credit' };
            if (payments && payments.length > 0) {
                window.lastCompletedPayments = payments;
            } else if (orderPayments && orderPayments.length > 0) {
                window.lastCompletedPayments = orderPayments.map(p => ({
                    method: p.payment_method || p.method,
                    amount: parseFloat(p.amount || 0),
                    reference: p.reference_number || p.reference || null,
                    display_name: paymentDisplayNamesFromCode[p.payment_method || p.method] || (p.payment_method || p.method)
                }));
            } else {
                window.lastCompletedPayments = [];
            }
            window.lastCompletedWalletPayment = walletPaymentUsed || 0;
            window.lastCompletedTotalPaid = parseFloat(orderData.paid_amount || totalPaid || 0);
            window.lastCompletedPaymentMethod = orderData.payment_method || paymentMethod || 'cash';
            window.lastCompletedDueAmount = orderData.due_amount != null
                ? parseFloat(orderData.due_amount)
                : Math.max(0, window.lastCompletedPayableAmount - window.lastCompletedTotalPaid);
            window.lastCompletedPaymentStatus = orderData.payment_status || (window.lastCompletedDueAmount > 0 ? 'partial' : 'paid');
            window.lastCompletedCustomerDueSummary = result.data?.customer_due_summary || null;

            // Store order details
            window.lastCompletedOrderId = orderData.id || null;
            window.lastCompletedSubtotal = parseFloat(orderData.subtotal || window.lastCompletedMrpTotal);
            window.lastCompletedDiscount = parseFloat(orderData.discount_amount || 0);
            window.lastCompletedTax = parseFloat(orderData.tax_amount || 0);
            window.lastCompletedCouponDiscount = parseFloat(orderData.coupon_discount || 0);
            window.lastCompletedLoyaltyPointsUsed = parseFloat(orderData.loyalty_points_used || 0);
            window.lastCompletedLoyaltyPointsEarned = parseFloat(orderData.loyalty_points_earned || 0);
            
            // Store salesperson info
            if (orderData.salesperson && typeof orderData.salesperson === 'object') {
                window.lastCompletedSalesperson = orderData.salesperson.name || 'N/A';
            } else if (orderData.salesperson) {
                window.lastCompletedSalesperson = orderData.salesperson;
            } else {
                // Get from current logged-in user as fallback
                const salespersonInput = document.querySelector('input[value*="{{ auth()->user()->name }}"]');
                window.lastCompletedSalesperson = salespersonInput ? salespersonInput.value : '{{ auth()->user()->name ?? "N/A" }}';
            }
            
            // Store customer data
            const customerSelect = document.getElementById('customerSelect');
            const selectedOption = customerSelect.options[customerSelect.selectedIndex];
            window.lastCompletedCustomerName = selectedOption.value ? (selectedOption.dataset.name || selectedOption.text) : 'Walk-in Customer';
            window.lastCompletedCustomerPhone = selectedOption.dataset.phone || document.getElementById('customerPhone').value || '';
            window.lastCompletedCustomerEmail = selectedOption.dataset.email || '';
            window.lastCompletedCustomerAddress = selectedOption.dataset.address || '';
            window.lastCompletedCustomerPoints = selectedOption.dataset.points || document.getElementById('customerPoints').value || '0';
            // Store latest wallet summary for receipt (retry path)
            window.lastCompletedWallet = window.currentCustomerWallet || null;
            // Store latest wallet summary for receipt
            window.lastCompletedWallet = window.currentCustomerWallet || null;
            
            // Show success message
            showToast('Order completed successfully and saved to store! Order #' + orderNumber, 'success', 5000);
            
            // Ask if user wants to print receipt
            showConfirm('Order completed successfully! Do you want to print the receipt?', function(result) {
                if (result) {
                    // Print receipt
                    setTimeout(() => {
                        printReceipt();
                    }, 300);
                }
            });
            
            // Clear cart and reset
            resetCart();
            
            // Auto focus product search for next sale
            setTimeout(() => {
                document.getElementById('productSearch').focus();
            }, 1000);
        } else {
            // This should not happen if we handled !response.ok above, but keep as fallback
            const errorMsg = result.message || result.error || (result.data?.message) || 'Failed to complete order';
            console.error('Unexpected error in checkout:', result);
            showToast('Error: ' + errorMsg, 'error', 6000);
        }
    } catch (error) {
        console.error('Checkout error (catch block):', error);
        
        // Try to extract error message
        let errorMessage = 'An error occurred while processing the order.';
        
        if (error.message) {
            errorMessage = error.message;
        } else if (error.toString) {
            errorMessage = error.toString();
        } else if (typeof error === 'string') {
            errorMessage = error;
        }
        
        // Show detailed error message with instructions
        const fullErrorMessage = errorMessage + ' Please check the browser console (F12) for details.';
        showToast('Error: ' + fullErrorMessage, 'error', 8000);
        
        // Log full error for debugging
        console.error('=== CHECKOUT ERROR DETAILS ===');
        console.error('Error object:', error);
        console.error('Error message:', error.message);
        console.error('Error stack:', error.stack);
        console.error('Error name:', error.name);
        console.error('Error type:', typeof error);
        console.error('Error string:', String(error));
        console.error('============================');
    } finally {
        isProcessingCheckout = false;
        setCheckoutBtnState(false);
    }
}

// Retry checkout with stock override
async function retryCheckout(orderData) {
    if (isProcessingCheckout) {
        console.warn('Checkout already in progress, ignoring duplicate call');
        return;
    }
    isProcessingCheckout = true;
    setCheckoutBtnState(true);
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        console.log('Retrying checkout with stock override:', orderData); // Debug log
        
        // Store original orderData before it gets shadowed by response
        const originalOrderData = orderData;
        
        // Extract walletPaymentUsed from original orderData if available, otherwise calculate it
        let walletPaymentUsed = originalOrderData.store_credit_used || 0;
        if (walletPaymentUsed === 0 && originalOrderData.payments) {
            // Find wallet payment in payments array
            const walletPayment = originalOrderData.payments.find(p => p.method === 'store_credit');
            if (walletPayment) {
                walletPaymentUsed = parseFloat(walletPayment.amount || 0);
            }
        }
        
        // Calculate totalPaid from original orderData
        const totalPaid = originalOrderData.payment_amount || 0;
        
        // Get paymentMethod from original orderData
        const paymentMethod = originalOrderData.payment_method || 'cash';
        
        let response;
        try {
            response = await fetch('/api/pos/checkout', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify(orderData)
            });
        } catch (fetchError) {
            console.error('Network error during retry checkout:', fetchError);
            showToast('Network error: Unable to connect to server. Please check your connection.', 'error', 6000);
            return;
        }
        
        console.log('Retry checkout response status:', response.status); // Debug log
        
        // Parse response JSON
        let result;
        try {
            const responseText = await response.text();
            result = JSON.parse(responseText);
            console.log('Retry checkout response data:', result); // Debug log
        } catch (parseError) {
            console.error('Failed to parse retry checkout response as JSON:', parseError);
            showToast('Server returned invalid response. Status: ' + response.status + '. Please check the console (F12) for details.', 'error', 6000);
            return;
        }
        
        // If response is not ok, handle error
        if (!response.ok) {
            const errorMsg = result.message || result.error || (result.data?.message) || `Server error (${response.status}): ${response.statusText}`;
            console.error('Retry checkout API error:', response.status, result);
            
            // Check for validation errors
            if (result.errors && typeof result.errors === 'object') {
                const validationErrors = Object.values(result.errors).flat().join(', ');
                showToast('Validation Error: ' + validationErrors, 'error', 6000);
                return;
            }
            
            showToast('Error: ' + errorMsg, 'error', 6000);
            return;
        }
        
        if (result.success !== false && !result.error) {
            const orderNumber = result.data?.receipt?.order_number || result.data?.order?.order_number || result.order?.order_number || 'N/A';
            const orderData = result.data?.order || result.data || {};
            const orderPayments = result.data?.payments || orderData.payments || [];
            document.getElementById('lastInvoiceNo').textContent = orderNumber;
            
            // Merge batch_numbers from order response into cart for receipt (show batch when no serial/IMEI)
            const orderItemsOverride = orderData.items || [];
            for (let i = 0; i < cart.length && i < orderItemsOverride.length; i++) {
                if (orderItemsOverride[i].serial_imei != null && String(orderItemsOverride[i].serial_imei).trim() !== '') {
                    cart[i].serial_imei = orderItemsOverride[i].serial_imei;
                }
                if (orderItemsOverride[i].batch_numbers && orderItemsOverride[i].batch_numbers.length) {
                    cart[i].batch_numbers = orderItemsOverride[i].batch_numbers;
                }
            }
            // Store cart data and customer info before resetting for receipt printing (payableAmount param = order total)
            window.lastCompletedCart = JSON.parse(JSON.stringify(cart));
            window.lastCompletedFreeItems = JSON.parse(JSON.stringify(freeItems)); // Store free items for receipt
            window.lastCompletedPayableAmount = parseFloat(orderData.total_amount ?? payableAmount) || 0;
            window.lastCompletedRoundOff = parseFloat(orderData.round_off_amount ?? document.getElementById('roundOff')?.value ?? 0) || 0;
            window.lastCompletedCashReceive = parseFloat(document.getElementById('cashReceive').value) || 0;
            window.lastCompletedChangeAmount = parseFloat(document.getElementById('changeAmount').value) || 0;
            window.lastCompletedChangeToWallet = window.currentChangeToWallet || 0;
            window.lastCompletedMrpTotal = parseFloat(orderData.subtotal ?? document.getElementById('mrpTotal').textContent) || 0;

            // Store payment details - prefer client payments (have full display names for receipt)
            const paymentDisplayNamesFromCode = { card: 'Card', nagad: 'Nagad', sslcommerz: 'eCom Online', store_credit: 'Wallet Balance', cash: 'Cash', mixed: 'Mixed', due: 'Due', credit: 'Credit' };
            if (payments && payments.length > 0) {
                window.lastCompletedPayments = payments;
            } else if (orderPayments && orderPayments.length > 0) {
                window.lastCompletedPayments = orderPayments.map(p => ({
                    method: p.payment_method || p.method,
                    amount: parseFloat(p.amount || 0),
                    reference: p.reference_number || p.reference || null,
                    display_name: paymentDisplayNamesFromCode[p.payment_method || p.method] || (p.payment_method || p.method)
                }));
            } else {
                const clientPayments = orderData.payments || [];
                if (clientPayments.length > 0) {
                    window.lastCompletedPayments = clientPayments.map(p => ({
                        ...p,
                        display_name: paymentDisplayNamesFromCode[p.payment_method || p.method] || (p.payment_method || p.method)
                    }));
                } else {
                    window.lastCompletedPayments = [];
                }
            }
            window.lastCompletedWalletPayment = walletPaymentUsed || 0;
            window.lastCompletedTotalPaid = parseFloat(orderData.paid_amount || totalPaid || 0);
            window.lastCompletedPaymentMethod = orderData.payment_method || paymentMethod || 'cash';
            window.lastCompletedDueAmount = orderData.due_amount != null
                ? parseFloat(orderData.due_amount)
                : Math.max(0, window.lastCompletedPayableAmount - window.lastCompletedTotalPaid);
            window.lastCompletedPaymentStatus = orderData.payment_status || (window.lastCompletedDueAmount > 0 ? 'partial' : 'paid');
            window.lastCompletedCustomerDueSummary = result.data?.customer_due_summary || null;

            // Store order details
            window.lastCompletedOrderId = orderData.id || null;
            window.lastCompletedSubtotal = parseFloat(orderData.subtotal || window.lastCompletedMrpTotal);
            window.lastCompletedDiscount = parseFloat(orderData.discount_amount || 0);
            window.lastCompletedTax = parseFloat(orderData.tax_amount || 0);
            window.lastCompletedCouponDiscount = parseFloat(orderData.coupon_discount || 0);
            window.lastCompletedLoyaltyPointsUsed = parseFloat(orderData.loyalty_points_used || 0);
            window.lastCompletedLoyaltyPointsEarned = parseFloat(orderData.loyalty_points_earned || 0);
            
            // Store salesperson info
            if (orderData.salesperson && typeof orderData.salesperson === 'object') {
                window.lastCompletedSalesperson = orderData.salesperson.name || 'N/A';
            } else if (orderData.salesperson) {
                window.lastCompletedSalesperson = orderData.salesperson;
            } else {
                // Get from current logged-in user as fallback
                const salespersonInput = document.querySelector('input[value*="{{ auth()->user()->name }}"]');
                window.lastCompletedSalesperson = salespersonInput ? salespersonInput.value : '{{ auth()->user()->name ?? "N/A" }}';
            }
            
            // Store customer data
            const customerSelect = document.getElementById('customerSelect');
            const selectedOption = customerSelect.options[customerSelect.selectedIndex];
            window.lastCompletedCustomerName = selectedOption.value ? (selectedOption.dataset.name || selectedOption.text) : 'Walk-in Customer';
            window.lastCompletedCustomerPhone = selectedOption.dataset.phone || document.getElementById('customerPhone').value || '';
            window.lastCompletedCustomerEmail = selectedOption.dataset.email || '';
            window.lastCompletedCustomerAddress = selectedOption.dataset.address || '';
            window.lastCompletedCustomerPoints = selectedOption.dataset.points || document.getElementById('customerPoints').value || '0';
            
            showToast('Order completed successfully (stock override) and saved to store! Order #' + orderNumber, 'success', 5000);
            
            // Ask if user wants to print receipt
            showConfirm('Order completed successfully! Do you want to print the receipt?', function(result) {
                if (result) {
                    // Print receipt
                    setTimeout(() => {
                        printReceipt();
                    }, 300);
                }
            });
            
            resetCart();
            
            setTimeout(() => {
                document.getElementById('productSearch').focus();
            }, 1000);
        } else {
            const errorMsg = result.message || result.error || (result.data?.message) || 'Failed to complete order';
            showToast(errorMsg, 'error', 5000);
        }
    } catch (error) {
        console.error('Retry checkout error (catch block):', error);
        
        // Try to extract error message
        let errorMessage = 'An error occurred while processing the order.';
        
        if (error.message) {
            errorMessage = error.message;
        } else if (error.toString) {
            errorMessage = error.toString();
        } else if (typeof error === 'string') {
            errorMessage = error;
        }
        
        // Show detailed error message
        showToast('Error: ' + errorMessage + ' Please check the browser console (F12) for details.', 'error', 8000);
        
        // Log full error for debugging
        console.error('=== RETRY CHECKOUT ERROR DETAILS ===');
        console.error('Error object:', error);
        console.error('Error message:', error.message);
        console.error('Error stack:', error.stack);
        console.error('Error name:', error.name);
        console.error('Error type:', typeof error);
        console.error('Error string:', String(error));
        console.error('===================================');
    } finally {
        isProcessingCheckout = false;
        setCheckoutBtnState(false);
    }
}
</script>
@endsection
