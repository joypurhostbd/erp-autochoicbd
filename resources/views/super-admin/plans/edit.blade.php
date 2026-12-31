@extends('layouts.super-admin')

@section('title', 'Edit Plan')
@section('subtitle', 'Update plan details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Edit Plan: {{ $plan->name }}</h1>
            <p class="text-sm text-gray-600 mt-1">Update plan features, limits, and modules</p>
        </div>
        <a href="{{ route('super-admin.plans.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-all">
            <i class="fas fa-arrow-left mr-2"></i>Back to Plans
        </a>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500 text-xl"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="this.parentElement.remove()" class="text-green-600 hover:text-green-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <p class="font-medium">
                        @if(session('error'))
                            {{ session('error') }}
                        @else
                            Please fix the following errors:
                        @endif
                    </p>
                </div>
                <button onclick="this.closest('div').remove()" class="text-red-600 hover:text-red-800 transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            @if($errors->any())
                <ul class="list-disc list-inside mt-2 text-sm space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <form action="{{ route('super-admin.plans.update', $plan) }}" method="POST" class="bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden">
        @csrf
        @method('PUT')

        <div class="p-6 space-y-8">
            <!-- Basic Information Section -->
            <div class="pb-8 border-b border-gray-200">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-orange-100 to-orange-200 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-info-circle text-orange-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Basic Information</h2>
                        <p class="text-sm text-gray-600">Plan name, description, and status</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="name" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-tag text-gray-400 mr-1"></i>Plan Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name', $plan->name) }}" required
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('name') border-red-500 @enderror">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="slug" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-hashtag text-gray-400 mr-1"></i>Slug
                        </label>
                        <input type="text" name="slug" id="slug" value="{{ old('slug', $plan->slug) }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 font-mono transition-all @error('slug') border-red-500 @enderror">
                        @error('slug')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-gray-500">URL-friendly identifier</p>
                    </div>

                    <div class="md:col-span-2">
                        <label for="description" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-align-left text-gray-400 mr-1"></i>Description
                        </label>
                        <textarea name="description" id="description" rows="3"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('description') border-red-500 @enderror">{{ old('description', $plan->description) }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="sort_order" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-sort-numeric-down text-gray-400 mr-1"></i>Sort Order
                        </label>
                        <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $plan->sort_order) }}" min="0"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all">
                        <p class="mt-1 text-xs text-gray-500">Lower numbers appear first</p>
                    </div>

                    <div class="flex items-end">
                        <label class="flex items-start p-4 bg-gray-50 rounded-xl border-2 border-gray-200 hover:border-green-300 transition-all cursor-pointer group w-full">
                            <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $plan->is_active) ? 'checked' : '' }}
                                class="mt-1 rounded border-gray-300 text-green-600 focus:ring-green-500 w-5 h-5">
                            <div class="ml-3 flex-1">
                                <div class="flex items-center">
                                    <span class="text-sm font-semibold text-gray-900">Active Plan</span>
                                    <span class="ml-2 px-2 py-0.5 bg-green-100 text-green-700 text-xs font-semibold rounded">Enabled</span>
                                </div>
                                <p class="text-xs text-gray-600 mt-1">Active plans are available for tenant subscription</p>
                            </div>
                            <i class="fas fa-check-circle text-gray-300 group-hover:text-green-500 transition-colors ml-2"></i>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Pricing & Billing Section -->
            <div class="pb-8 border-b border-gray-200">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-green-200 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Pricing & Billing</h2>
                        <p class="text-sm text-gray-600">Set pricing and billing cycle</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div>
                        <label for="price" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-money-bill-wave text-gray-400 mr-1"></i>Monthly Price ({{ $currency ?? 'BDT' }}) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="price" id="price" value="{{ old('price', $plan->price) }}" step="0.01" min="0" required
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('price') border-red-500 @enderror">
                        @error('price')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-gray-500">Base monthly fee</p>
                    </div>

                    <div>
                        <label for="yearly_price" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-calendar-check text-gray-400 mr-1"></i>Yearly Price ({{ $currency ?? 'BDT' }})
                        </label>
                        <input type="number" name="yearly_price" id="yearly_price" value="{{ old('yearly_price', $plan->yearly_price) }}" step="0.01" min="0"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('yearly_price') border-red-500 @enderror"
                            placeholder="Optional, e.g. 10000">
                        @error('yearly_price')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <div id="yearly_savings_hint" class="hidden mt-1.5 inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800"></div>
                        <p class="mt-1 text-xs text-gray-500">Leave empty to use monthly x 12</p>
                    </div>

                    <div>
                        <label for="billing_period" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-calendar-alt text-gray-400 mr-1"></i>Billing Cycle <span class="text-red-500">*</span>
                        </label>
                        <select name="billing_period" id="billing_period" required
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all">
                            @foreach($billingPeriods as $periodValue => $periodLabel)
                                <option value="{{ $periodValue }}" {{ old('billing_period', $plan->billing_period) === $periodValue ? 'selected' : '' }}>
                                    {{ $periodLabel }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Choose 'Monthly & Yearly' for both</p>
                    </div>

                    <div>
                        <label for="trial_days" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-gift text-gray-400 mr-1"></i>Trial Days
                        </label>
                        <input type="number" name="trial_days" id="trial_days" value="{{ old('trial_days', $plan->trial_days) }}" min="0"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all"
                            placeholder="0">
                        <p class="mt-1 text-xs text-gray-500">Number of free trial days</p>
                    </div>
                </div>
            </div>

            <!-- Resource Limits Section -->
            <div class="pb-8 border-b border-gray-200">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-blue-200 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-sliders-h text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Resource Limits</h2>
                        <p class="text-sm text-gray-600">Set usage restrictions (leave empty for unlimited)</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div>
                        <label for="max_users" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-users text-gray-400 mr-1"></i>Max Users
                        </label>
                        <input type="number" name="max_users" id="max_users" value="{{ old('max_users', $plan->max_users) }}" min="0"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all"
                            placeholder="Unlimited if empty">
                    </div>

                    <div>
                        <label for="max_products" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-box text-gray-400 mr-1"></i>Max Products
                        </label>
                        <input type="number" name="max_products" id="max_products" value="{{ old('max_products', $plan->max_products) }}" min="0"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all"
                            placeholder="Unlimited if empty">
                    </div>

                    <div>
                        <label for="max_warehouses" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-warehouse text-gray-400 mr-1"></i>Max Warehouses
                        </label>
                        <input type="number" name="max_warehouses" id="max_warehouses" value="{{ old('max_warehouses', $plan->max_warehouses) }}" min="0"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all"
                            placeholder="Unlimited if empty">
                    </div>

                    <div>
                        <label for="max_orders_per_month" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-shopping-cart text-gray-400 mr-1"></i>Max Orders/Month
                        </label>
                        <input type="number" name="max_orders_per_month" id="max_orders_per_month" value="{{ old('max_orders_per_month', $plan->max_orders_per_month) }}" min="0"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all"
                            placeholder="Unlimited if empty">
                    </div>

                    <div>
                        <label for="storage_limit_mb" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-hdd text-gray-400 mr-1"></i>Storage Limit (MB)
                        </label>
                        <input type="number" name="storage_limit_mb" id="storage_limit_mb" value="{{ old('storage_limit_mb', $plan->storage_limit_mb) }}" min="0"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all"
                            placeholder="Unlimited if empty">
                    </div>
                </div>
            </div>

            <!-- SMS Balance & Messaging Package -->
            @include('super-admin.plans._sms_package_section')

            <!-- Features & Additional Limits (Dynamic) -->
            @include('super-admin.plans._features_builder', ['features' => $plan->features ?? []])

            <!-- Modules Selection Section -->
            <div>
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-purple-200 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-puzzle-piece text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Assign Modules</h2>
                        <p class="text-sm text-gray-600">Select modules to include in this plan</p>
                    </div>
                </div>
                
                @if($parentModules->count() > 0)
                    <div class="space-y-6">
                        @foreach($parentModules as $parentModule)
                        <div class="border-2 border-gray-200 rounded-xl p-6 hover:border-orange-300 transition-all module-parent-container" data-parent-id="{{ $parentModule->id }}">
                            <!-- Parent Module -->
                            <label class="flex items-start p-4 bg-gradient-to-r from-orange-50 to-orange-100 rounded-xl border-2 border-orange-200 hover:border-orange-400 cursor-pointer transition-all mb-4">
                                <input type="checkbox" name="modules[]" value="{{ $parentModule->id }}" 
                                    class="mt-1 rounded border-gray-300 text-orange-600 focus:ring-orange-500 w-5 h-5 parent-module-checkbox"
                                    data-parent-id="{{ $parentModule->id }}"
                                    data-module-slug="{{ $parentModule->slug }}"
                                    {{ in_array($parentModule->id, old('modules', $selectedModules)) ? 'checked' : '' }}>
                                <div class="ml-3 flex-1">
                                    <div class="flex items-center mb-1">
                                        <div class="w-10 h-10 bg-gradient-to-br from-orange-100 to-orange-200 rounded-lg flex items-center justify-center mr-3">
                                            <i class="{{ $parentModule->icon ?? 'fas fa-cube' }} text-orange-600"></i>
                                        </div>
                                        <span class="text-base font-bold text-gray-900">{{ $parentModule->name }}</span>
                                        @if($parentModule->is_core)
                                        <span class="ml-2 px-2 py-1 bg-red-100 text-red-700 text-xs font-bold rounded">Core</span>
                                        @endif
                                    </div>
                                    @if($parentModule->description)
                                    <p class="text-sm text-gray-600">{{ $parentModule->description }}</p>
                                    @endif
                                </div>
                            </label>

                            <!-- Sub-Modules -->
                            @if($parentModule->children->count() > 0)
                            <div class="ml-8 mt-4 pl-6 border-l-2 border-dashed border-gray-300">
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">
                                        <i class="fas fa-indent mr-2 text-purple-500"></i>Sub-Modules ({{ $parentModule->children->count() }})
                                    </h4>
                                    <button type="button" onclick="toggleAllSubModules({{ $parentModule->id }})" class="text-xs text-purple-600 hover:text-purple-700 font-semibold">
                                        Toggle All
                                    </button>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                    @foreach($parentModule->children as $subModule)
                                    <div class="p-3 bg-gray-50 rounded-lg border-2 border-gray-200 hover:border-purple-300 transition-all sub-module-checkbox" data-parent-id="{{ $parentModule->id }}">
                                        <label class="flex items-start cursor-pointer">
                                            <input type="checkbox" name="modules[]" value="{{ $subModule->id }}" 
                                                class="mt-1 rounded border-gray-300 text-purple-600 focus:ring-purple-500 w-4 h-4 child-module-checkbox"
                                                data-parent-id="{{ $parentModule->id }}"
                                                {{ in_array($subModule->id, old('modules', $selectedModules)) ? 'checked' : '' }}>
                                            <div class="ml-3 flex-1 min-w-0">
                                                <div class="flex items-center mb-1">
                                                    <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center mr-2 flex-shrink-0">
                                                        <i class="{{ $subModule->icon ?? 'fas fa-cube' }} text-purple-600 text-xs"></i>
                                                    </div>
                                                    <span class="text-sm font-semibold text-gray-900 truncate">{{ $subModule->name }}</span>
                                                    @if($subModule->is_core)
                                                    <span class="ml-2 px-1.5 py-0.5 bg-red-100 text-red-700 text-xs font-bold rounded flex-shrink-0">Core</span>
                                                    @endif
                                                </div>
                                                @if($subModule->description)
                                                <p class="text-xs text-gray-600 line-clamp-2">{{ $subModule->description }}</p>
                                                @endif
                                            </div>
                                        </label>

                                        @if($subModule->children->count() > 0)
                                        <div class="mt-3 pl-4 border-l-2 border-dashed border-indigo-200 space-y-2">
                                            @foreach($subModule->children as $leafModule)
                                            <label class="flex items-start p-2 bg-indigo-50 rounded-md border border-indigo-100 hover:border-indigo-300 cursor-pointer transition-all">
                                                <input type="checkbox" name="modules[]" value="{{ $leafModule->id }}"
                                                    class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4 child-module-checkbox"
                                                    data-parent-id="{{ $parentModule->id }}"
                                                    {{ in_array($leafModule->id, old('modules', $selectedModules)) ? 'checked' : '' }}>
                                                <div class="ml-2.5 min-w-0">
                                                    <p class="text-xs font-semibold text-indigo-900 truncate">{{ $leafModule->name }}</p>
                                                    @if(is_array($leafModule->actions) && count($leafModule->actions) > 0)
                                                    <div class="mt-1 flex flex-wrap gap-1">
                                                        @foreach($leafModule->actions as $action)
                                                        <span class="px-1.5 py-0.5 bg-white border border-indigo-200 rounded text-[10px] uppercase text-indigo-700">{{ $action }}</span>
                                                        @endforeach
                                                    </div>
                                                    @endif
                                                </div>
                                            </label>
                                            @endforeach
                                        </div>
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                @else
                <div class="bg-yellow-50 border-2 border-yellow-200 rounded-xl p-6">
                    <div class="flex items-start space-x-3">
                        <i class="fas fa-exclamation-triangle text-yellow-600 text-xl mt-0.5"></i>
                        <div>
                            <p class="text-sm font-semibold text-yellow-800 mb-1">No modules available</p>
                            <p class="text-sm text-yellow-700">
                                Create modules first before creating plans. 
                                <a href="{{ route('super-admin.modules.create') }}" class="underline font-semibold">Create modules here</a>.
                            </p>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Form Actions -->
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">
                <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                <span>Fields marked with <span class="text-red-500">*</span> are required</span>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('super-admin.plans.index') }}" class="px-6 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-all">
                    <i class="fas fa-times mr-2"></i>Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg text-sm font-medium hover:from-orange-600 hover:to-orange-700 shadow-lg transition-all transform hover:scale-105">
                    <i class="fas fa-save mr-2"></i>Update Plan
                </button>
            </div>
        </div>
    </form>
</div>

@include('super-admin.plans._plans_script')
@endsection
