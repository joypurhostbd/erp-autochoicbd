@extends('layouts.app')

@section('title', 'Edit Coupon')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Edit Coupon</h1>
            <p class="text-sm text-gray-500 mt-1">Update coupon information and settings</p>
        </div>
        <a href="{{ route('coupons.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Coupons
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

    <form action="{{ route('coupons.update', $coupon->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        
        <!-- Basic Information Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-orange-400 to-orange-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-ticket-alt text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Basic Information</h2>
                    <p class="text-sm text-gray-500">Coupon code, name, and description</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-barcode mr-1 text-gray-400"></i>Coupon Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="code" id="code" value="{{ old('code', $coupon->code) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition font-mono @error('code') border-red-500 @enderror"
                        placeholder="SUMMER2024">
                    <p class="mt-1 text-xs text-gray-500">Unique coupon code (uppercase recommended)</p>
                    @error('code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Coupon Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name', $coupon->name) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('name') border-red-500 @enderror"
                        placeholder="Summer Sale 2024">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-align-left mr-1 text-gray-400"></i>Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('description') border-red-500 @enderror"
                        placeholder="Enter coupon description...">{{ old('description', $coupon->description) }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Discount Settings Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-blue-400 to-blue-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-percent text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Discount Settings</h2>
                    <p class="text-sm text-gray-500">Configure discount type and value</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Discount Type <span class="text-red-500">*</span>
                    </label>
                    <select name="type" id="type" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('type') border-red-500 @enderror">
                        <option value="percentage" {{ old('type', $coupon->type) == 'percentage' ? 'selected' : '' }}>Percentage</option>
                        <option value="fixed" {{ old('type', $coupon->type) == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                    </select>
                    @error('type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="discount_value" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i>Discount Value <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" name="discount_value" id="discount_value" value="{{ old('discount_value', $coupon->discount_value) }}" required min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('discount_value') border-red-500 @enderror"
                        placeholder="10 or 100">
                    <p class="mt-1 text-xs text-gray-500" id="discount_hint">
                        {{ $coupon->type === 'percentage' ? 'Enter percentage (e.g., 10 for 10%)' : 'Enter fixed amount in ' . ($storeCurrency ?? 'BDT') . ' (e.g., 100)' }}
                    </p>
                    @error('discount_value')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="minimum_purchase" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-shopping-cart mr-1 text-gray-400"></i>Minimum Purchase ({{ $storeCurrency ?? 'BDT' }})
                    </label>
                    <input type="number" step="0.01" name="minimum_purchase" id="minimum_purchase" value="{{ old('minimum_purchase', $coupon->minimum_purchase) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('minimum_purchase') border-red-500 @enderror"
                        placeholder="0">
                    <p class="mt-1 text-xs text-gray-500">Minimum order total required</p>
                    @error('minimum_purchase')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="minimum_quantity" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-cubes mr-1 text-gray-400"></i>Minimum Quantity
                    </label>
                    <input type="number" name="minimum_quantity" id="minimum_quantity" value="{{ old('minimum_quantity', $coupon->minimum_quantity) }}" min="1"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition"
                        placeholder="Leave empty for no limit">
                    <p class="mt-1 text-xs text-gray-500">Minimum number of items in cart required</p>
                </div>
                <div>
                    <label for="maximum_discount" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Maximum Discount ({{ $storeCurrency ?? 'BDT' }})
                    </label>
                    <input type="number" step="0.01" name="maximum_discount" id="maximum_discount" value="{{ old('maximum_discount', $coupon->maximum_discount) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('maximum_discount') border-red-500 @enderror"
                        placeholder="0">
                    <p class="mt-1 text-xs text-gray-500">Only for percentage discounts (caps the discount amount)</p>
                    @error('maximum_discount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Usage Limits Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-green-400 to-green-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chart-line text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Usage Limits</h2>
                    <p class="text-sm text-gray-500">Set coupon usage restrictions</p>
                </div>
            </div>

            @php
                $isSingleUse = (old('usage_limit') !== null ? (int)old('usage_limit') === 1 : (int)($coupon->usage_limit ?? 0) === 1);
            @endphp
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-redo mr-1 text-gray-400"></i>Usage Type
                    </label>
                    <div class="flex flex-wrap gap-4">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" name="usage_type" value="single" {{ ($isSingleUse || old('usage_type') === 'single') ? 'checked' : '' }}
                                class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 smooth-transition usage-type-radio">
                            <span class="ml-2 text-sm text-gray-700">Single-use (one time only)</span>
                        </label>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" name="usage_type" value="recurring" {{ (!$isSingleUse && old('usage_type') !== 'single') ? 'checked' : '' }}
                                class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 smooth-transition usage-type-radio">
                            <span class="ml-2 text-sm text-gray-700">Recurring (unlimited or set limit)</span>
                        </label>
                    </div>
                </div>
                <div id="usage_limit_wrap">
                    <label for="usage_limit" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-users mr-1 text-gray-400"></i>Total Usage Limit
                    </label>
                    <input type="number" name="usage_limit" id="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit) }}" min="1"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('usage_limit') border-red-500 @enderror"
                        placeholder="Leave empty for unlimited">
                    <p class="mt-1 text-xs text-gray-500">Current usage: <span class="font-semibold">{{ $coupon->usage_count ?? 0 }}</span>. For recurring only: total times this coupon can be used.</p>
                    @error('usage_limit')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="usage_limit_per_customer" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-1 text-gray-400"></i>Usage Limit Per Customer
                    </label>
                    <input type="number" name="usage_limit_per_customer" id="usage_limit_per_customer" value="{{ old('usage_limit_per_customer', $coupon->usage_limit_per_customer) }}" min="1"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('usage_limit_per_customer') border-red-500 @enderror"
                        placeholder="1">
                    <p class="mt-1 text-xs text-gray-500">How many times a single customer can use this coupon</p>
                    @error('usage_limit_per_customer')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Validity Period Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-purple-400 to-purple-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Validity Period</h2>
                    <p class="text-sm text-gray-500">Set when the coupon is valid</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="valid_from" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-check mr-1 text-gray-400"></i>Valid From
                    </label>
                    <input type="date" name="valid_from" id="valid_from" value="{{ old('valid_from', $coupon->valid_from?->format('Y-m-d')) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('valid_from') border-red-500 @enderror">
                    @error('valid_from')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="valid_until" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-times mr-1 text-gray-400"></i>Valid Until
                    </label>
                    <input type="date" name="valid_until" id="valid_until" value="{{ old('valid_until', $coupon->valid_until?->format('Y-m-d')) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('valid_until') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">Must be after or equal to valid from date</p>
                    @error('valid_until')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Multi-Condition Promo Engine -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-indigo-400 to-indigo-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-filter text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Multi-Condition Promo Engine</h2>
                    <p class="text-sm text-gray-500">Category, quantity, total, and customer group restrictions</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-folder-open mr-1 text-gray-400"></i>Applicable Categories
                    </label>
                    <select name="applicable_categories[]" multiple
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition h-24">
                        @foreach($categories ?? [] as $cat)
                            <option value="{{ $cat->id }}" {{ in_array($cat->id, old('applicable_categories', $coupon->applicable_categories ?? [])) ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Leave empty for all categories. Hold Ctrl to select multiple.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-folder-minus mr-1 text-gray-400"></i>Excluded Categories
                    </label>
                    <select name="excluded_categories[]" multiple
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition h-24">
                        @foreach($categories ?? [] as $cat)
                            <option value="{{ $cat->id }}" {{ in_array($cat->id, old('excluded_categories', $coupon->excluded_categories ?? [])) ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Categories that cannot use this coupon</p>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-users mr-1 text-gray-400"></i>Applicable Customer Groups
                    </label>
                    <div class="flex flex-wrap gap-4">
                        @php $custGroups = old('applicable_customer_groups', $coupon->applicable_customer_groups ?? []); @endphp
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="applicable_customer_groups[]" value="retail" {{ in_array('retail', $custGroups) ? 'checked' : '' }}
                                class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                            <span class="ml-2 text-sm text-gray-700">Retail</span>
                        </label>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="applicable_customer_groups[]" value="wholesale" {{ in_array('wholesale', $custGroups) ? 'checked' : '' }}
                                class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                            <span class="ml-2 text-sm text-gray-700">Wholesale</span>
                        </label>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="applicable_customer_groups[]" value="vip" {{ in_array('vip', $custGroups) ? 'checked' : '' }}
                                class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                            <span class="ml-2 text-sm text-gray-700">VIP</span>
                        </label>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Leave all unchecked for any customer group</p>
                </div>

                <!-- Applicable Products Search -->
                <div class="md:col-span-2 pt-4 border-t border-gray-100">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-boxes mr-1 text-gray-400"></i>Applicable Products (Specific Selection)
                    </label>
                    <p class="text-xs text-gray-500 mb-2">Search and select single or multiple products to restrict this coupon to specific items. Leave empty for all products.</p>
                    <div class="relative">
                        <div class="flex items-center">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" id="applicable_product_search" placeholder="Type product name or SKU to search..." 
                                class="block w-full pl-10 pr-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500 smooth-transition" autocomplete="off">
                        </div>
                        <div id="applicable_search_results" class="hidden absolute z-30 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl max-h-60 overflow-y-auto divide-y divide-gray-100"></div>
                    </div>
                    <!-- Selected Applicable Products Tags -->
                    <div id="applicable_products_list" class="flex flex-wrap gap-2 mt-3">
                        @foreach($applicableProducts ?? [] as $prod)
                            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-orange-50 text-orange-800 border border-orange-200 shadow-sm" data-id="{{ $prod->id }}">
                                <input type="hidden" name="applicable_products[]" value="{{ $prod->id }}">
                                <span class="mr-1.5"><i class="fas fa-box text-orange-500 mr-1"></i>{{ $prod->name }} {{ $prod->sku ? "({$prod->sku})" : '' }}</span>
                                <button type="button" onclick="this.parentElement.remove()" class="text-orange-400 hover:text-orange-700 focus:outline-none ml-1">
                                    <i class="fas fa-times-circle"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Excluded Products Search -->
                <div class="md:col-span-2 pt-4 border-t border-gray-100">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-ban mr-1 text-gray-400"></i>Excluded Products
                    </label>
                    <p class="text-xs text-gray-500 mb-2">Search and select single or multiple products that cannot be discounted using this coupon.</p>
                    <div class="relative">
                        <div class="flex items-center">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" id="excluded_product_search" placeholder="Type product name or SKU to search..." 
                                class="block w-full pl-10 pr-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-red-500 focus:border-red-500 smooth-transition" autocomplete="off">
                        </div>
                        <div id="excluded_search_results" class="hidden absolute z-30 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl max-h-60 overflow-y-auto divide-y divide-gray-100"></div>
                    </div>
                    <!-- Selected Excluded Products Tags -->
                    <div id="excluded_products_list" class="flex flex-wrap gap-2 mt-3">
                        @foreach($excludedProducts ?? [] as $prod)
                            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-50 text-red-800 border border-red-200 shadow-sm" data-id="{{ $prod->id }}">
                                <input type="hidden" name="excluded_products[]" value="{{ $prod->id }}">
                                <span class="mr-1.5"><i class="fas fa-ban text-red-500 mr-1"></i>{{ $prod->name }} {{ $prod->sku ? "({$prod->sku})" : '' }}</span>
                                <button type="button" onclick="this.parentElement.remove()" class="text-red-400 hover:text-red-700 focus:outline-none ml-1">
                                    <i class="fas fa-times-circle"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Restrictions & Settings Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-red-400 to-red-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-ban text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Restrictions & Settings</h2>
                    <p class="text-sm text-gray-500">Additional coupon restrictions</p>
                </div>
            </div>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div>
                        <label for="loyalty_level" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-crown mr-1 text-gray-400"></i>Required Loyalty Level
                        </label>
                        <select name="loyalty_level" id="loyalty_level"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                            <option value="">Any Level</option>
                            <option value="bronze" {{ old('loyalty_level', $coupon->loyalty_level) == 'bronze' ? 'selected' : '' }}>Bronze</option>
                            <option value="silver" {{ old('loyalty_level', $coupon->loyalty_level) == 'silver' ? 'selected' : '' }}>Silver</option>
                            <option value="gold" {{ old('loyalty_level', $coupon->loyalty_level) == 'gold' ? 'selected' : '' }}>Gold</option>
                            <option value="platinum" {{ old('loyalty_level', $coupon->loyalty_level) == 'platinum' ? 'selected' : '' }}>Platinum</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-3 pt-4 border-t border-gray-200">
                    <div class="flex items-center">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $coupon->is_active) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 smooth-transition">
                        <label for="is_active" class="ml-3 text-sm font-medium text-gray-700">
                            <i class="fas fa-toggle-on mr-1 text-gray-400"></i>Active Coupon
                        </label>
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" name="first_order_only" id="first_order_only" value="1" {{ old('first_order_only', $coupon->first_order_only) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 smooth-transition">
                        <label for="first_order_only" class="ml-3 text-sm font-medium text-gray-700">
                            <i class="fas fa-star mr-1 text-gray-400"></i>First Order Only
                        </label>
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" name="loyalty_only" id="loyalty_only" value="1" {{ old('loyalty_only', $coupon->loyalty_only) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 smooth-transition">
                        <label for="loyalty_only" class="ml-3 text-sm font-medium text-gray-700">
                            <i class="fas fa-crown mr-1 text-gray-400"></i>Loyalty Members Only
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-end space-x-3 bg-white rounded-xl shadow-lg p-6">
            <a href="{{ route('coupons.index') }}" class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
            <button type="submit" class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.02]">
                <i class="fas fa-save mr-2"></i> Update Coupon
            </button>
        </div>
    </form>
</div>

<style>
.smooth-transition {
    transition: all 0.3s ease-in-out;
}
.card-hover:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.08);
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-dismiss success alerts after 5 seconds
    const successAlert = document.getElementById('alert-success');
    if (successAlert) {
        setTimeout(function() {
            successAlert.style.transition = 'all 0.3s ease-out';
            successAlert.style.transform = 'translateX(-100%)';
            successAlert.style.opacity = '0';
            setTimeout(function() {
                successAlert.classList.add('hidden');
            }, 300);
        }, 5000);
    }

    // Usage type: single-use (usage_limit=1) vs recurring (usage_limit empty or number)
    const usageLimitInput = document.getElementById('usage_limit');
    const usageLimitWrap = document.getElementById('usage_limit_wrap');
    document.querySelectorAll('.usage-type-radio').forEach(function(radio) {
        radio.addEventListener('change', function() {
            if (this.value === 'single') {
                usageLimitInput.value = '1';
                usageLimitInput.readOnly = true;
                if (usageLimitWrap) usageLimitWrap.classList.add('opacity-75');
            } else {
                usageLimitInput.readOnly = false;
                if (usageLimitInput.value === '1') usageLimitInput.value = '';
                if (usageLimitWrap) usageLimitWrap.classList.remove('opacity-75');
            }
        });
    });
    if (document.querySelector('input[name="usage_type"][value="single"]')?.checked) {
        usageLimitInput.value = '1';
        usageLimitInput.readOnly = true;
        if (usageLimitWrap) usageLimitWrap.classList.add('opacity-75');
    }

    // Update discount value hint based on type
    const typeSelect = document.getElementById('type');
    const discountHint = document.getElementById('discount_hint');
    if (typeSelect && discountHint) {
        typeSelect.addEventListener('change', function() {
            if (this.value === 'percentage') {
                discountHint.textContent = 'Enter percentage (e.g., 10 for 10%)';
            } else if (this.value === 'fixed') {
                discountHint.textContent = 'Enter fixed amount in ' + (window.storeCurrency || 'BDT') + ' (e.g., 100)';
            }
        });
    }

    // Product Search Initializations
    initProductSearch('applicable_product_search', 'applicable_search_results', 'applicable_products_list', 'applicable_products', 'bg-orange-50', 'text-orange-800', 'border-orange-200', 'fas fa-box text-orange-500');
    initProductSearch('excluded_product_search', 'excluded_search_results', 'excluded_products_list', 'excluded_products', 'bg-red-50', 'text-red-800', 'border-red-200', 'fas fa-ban text-red-500');
});

function initProductSearch(inputId, resultsId, listId, inputName, tagBgClass, tagTextClass, tagBorderClass, iconClass) {
    const input = document.getElementById(inputId);
    const results = document.getElementById(resultsId);
    const list = document.getElementById(listId);
    if (!input || !results || !list) return;

    let timer = null;

    input.addEventListener('input', function() {
        clearTimeout(timer);
        const q = this.value.trim();
        if (q.length < 1) {
            results.classList.add('hidden');
            results.innerHTML = '';
            return;
        }

        timer = setTimeout(() => {
            fetch(`{{ route('coupons.search-products') }}?q=${encodeURIComponent(q)}`)
                .then(res => res.json())
                .then(data => {
                    results.innerHTML = '';
                    if (!data.data || data.data.length === 0) {
                        results.innerHTML = `<div class="px-4 py-3 text-sm text-gray-500 italic">No products found matching "${escapeHtml(q)}"</div>`;
                    } else {
                        data.data.forEach(prod => {
                            const alreadyAdded = list.querySelector(`[data-id="${prod.id}"]`);
                            const item = document.createElement('div');
                            item.className = `px-4 py-2.5 hover:bg-orange-50 cursor-pointer flex items-center justify-between transition-colors ${alreadyAdded ? 'opacity-50 cursor-not-allowed bg-gray-50' : ''}`;
                            item.innerHTML = `
                                <div>
                                    <div class="text-sm font-medium text-gray-900">${escapeHtml(prod.name)}</div>
                                    <div class="text-xs text-gray-500">SKU: ${escapeHtml(prod.sku || 'N/A')}</div>
                                </div>
                                ${alreadyAdded ? '<span class="text-xs font-semibold text-gray-400">Selected</span>' : '<span class="text-xs font-medium text-orange-600 hover:underline"><i class="fas fa-plus mr-1"></i>Select</span>'}
                            `;
                            if (!alreadyAdded) {
                                item.addEventListener('click', function() {
                                    addProductTag(prod.id, prod.name, prod.sku, list, inputName, tagBgClass, tagTextClass, tagBorderClass, iconClass);
                                    results.classList.add('hidden');
                                    input.value = '';
                                });
                            }
                            results.appendChild(item);
                        });
                    }
                    results.classList.remove('hidden');
                })
                .catch(err => {
                    console.error('Error fetching products:', err);
                });
        }, 250);
    });

    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !results.contains(e.target)) {
            results.classList.add('hidden');
        }
    });
}

function addProductTag(id, name, sku, list, inputName, tagBgClass, tagTextClass, tagBorderClass, iconClass) {
    if (list.querySelector(`[data-id="${id}"]`)) return;
    const tag = document.createElement('div');
    tag.className = `inline-flex items-center px-3 py-1 rounded-full text-xs font-medium ${tagBgClass} ${tagTextClass} ${tagBorderClass} shadow-sm`;
    tag.setAttribute('data-id', id);
    tag.innerHTML = `
        <input type="hidden" name="${inputName}[]" value="${id}">
        <span class="mr-1.5"><i class="${iconClass} mr-1"></i>${escapeHtml(name)} ${sku ? '(' + escapeHtml(sku) + ')' : ''}</span>
        <button type="button" onclick="this.parentElement.remove()" class="hover:opacity-75 focus:outline-none ml-1">
            <i class="fas fa-times-circle"></i>
        </button>
    `;
    list.appendChild(tag);
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text).replace(/[&<>"']/g, function(m) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
    });
}
</script>
@endsection
