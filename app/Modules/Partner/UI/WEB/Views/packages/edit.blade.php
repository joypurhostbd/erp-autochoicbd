@extends('partner::layouts.partner')

@section('title', 'Edit Package: ' . $package->name)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('partner.packages.index') }}" class="hover:underline">Retail Packages</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-semibold">{{ $package->name }}</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Edit Retail Package (v{{ $package->version }})</h1>
        </div>
        <a href="{{ route('partner.packages.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors">
            &larr; Back to Packages
        </a>
    </div>

    <!-- Package Form -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-2xs">
        <form method="POST" action="{{ route('partner.packages.update', $package->id) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: General Info & Pricing -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-tag text-purple-500 text-xs"></i> General Info &amp; Commercial Pricing
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-bold text-slate-700 mb-1">Package Name <span class="text-rose-500">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $package->name) }}" required
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="billing_period" class="block text-xs font-bold text-slate-700 mb-1">Billing Interval <span class="text-rose-500">*</span></label>
                        <select id="billing_period" name="billing_period" required
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                            <option value="monthly" {{ old('billing_period', $package->billing_period) === 'monthly' ? 'selected' : '' }}>Monthly</option>
                            <option value="yearly" {{ old('billing_period', $package->billing_period) === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        </select>
                    </div>

                    <div>
                        <label for="retail_price" class="block text-xs font-bold text-slate-700 mb-1">
                            Retail Monthly Price (৳) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" step="0.01" id="retail_price" name="retail_price" value="{{ old('retail_price', $package->retail_price) }}" required
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="yearly_price" class="block text-xs font-bold text-slate-700 mb-1">Retail Yearly Price (৳)</label>
                        <input type="number" step="0.01" id="yearly_price" name="yearly_price" value="{{ old('yearly_price', $package->yearly_price) }}"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>
                </div>
            </div>

            <!-- Section 2: Resource Limits -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-sliders text-emerald-500 text-xs"></i> Resource Limits
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="max_users" class="block text-xs font-bold text-slate-700 mb-1">Max Users</label>
                        <input type="number" id="max_users" name="max_users" value="{{ old('max_users', $package->max_users) }}"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="max_products" class="block text-xs font-bold text-slate-700 mb-1">Max Products</label>
                        <input type="number" id="max_products" name="max_products" value="{{ old('max_products', $package->max_products) }}"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="max_warehouses" class="block text-xs font-bold text-slate-700 mb-1">Max Warehouses</label>
                        <input type="number" id="max_warehouses" name="max_warehouses" value="{{ old('max_warehouses', $package->max_warehouses) }}"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="max_orders_per_month" class="block text-xs font-bold text-slate-700 mb-1">Monthly Orders</label>
                        <input type="number" id="max_orders_per_month" name="max_orders_per_month" value="{{ old('max_orders_per_month', $package->max_orders_per_month) }}"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="storage_limit_mb" class="block text-xs font-bold text-slate-700 mb-1">Storage (MB)</label>
                        <input type="number" id="storage_limit_mb" name="storage_limit_mb" value="{{ old('storage_limit_mb', $package->storage_limit_mb) }}"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>
                </div>
            </div>

            <!-- Section 3: Allowed Modules -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-cubes text-blue-500 text-xs"></i> ERP Modules Included
                </h3>

                @php
                    $selectedModuleIds = old('module_ids', $package->modules->pluck('id')->toArray());
                @endphp
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @forelse($modules as $module)
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white transition-colors cursor-pointer">
                            <input type="checkbox" name="module_ids[]" value="{{ $module->id }}"
                                {{ in_array($module->id, $selectedModuleIds) ? 'checked' : '' }}
                                class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500">
                            <div>
                                <span class="text-xs font-bold text-slate-900 block">{{ $module->name }}</span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ $module->slug }}</span>
                            </div>
                        </label>
                    @empty
                        <p class="text-xs text-slate-400 col-span-3">No modules licensed under current contract.</p>
                    @endforelse
                </div>
            </div>

            <!-- Submit Area -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
                <button type="submit"
                    class="px-6 py-2.5 rounded-xl text-white font-bold text-xs shadow-xs hover:brightness-110 active:brightness-95 transition-all flex items-center gap-2 cursor-pointer"
                    style="background-color: var(--partner-primary)">
                    <i class="fas fa-check"></i>
                    <span>Update Package</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
