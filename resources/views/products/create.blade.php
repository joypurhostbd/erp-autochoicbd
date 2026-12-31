@extends('layouts.app')

@section('title', 'Create Product')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/80">
        <div class="flex items-center space-x-3">
            <div class="w-11 h-11 bg-gradient-to-br from-orange-500 to-amber-600 rounded-xl flex items-center justify-center shadow-md shadow-orange-500/20 text-white shrink-0">
                <i class="fas fa-boxes-stacked text-lg"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
                    <span>Inventory</span>
                    <span>/</span>
                    <a href="{{ route('products.index') }}" class="hover:text-orange-600 transition-colors">Products</a>
                    <span>/</span>
                    <span class="text-orange-600">New Item</span>
                </div>
                <div class="flex items-center gap-2.5 mt-0.5">
                    <h1 class="text-2xl font-black tracking-tight text-slate-900">Create Product</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100/80 text-amber-800 border border-amber-200/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5 animate-pulse"></span> Draft Mode
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Top Action Buttons -->
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('products.index') }}" 
               class="inline-flex items-center px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-xs transition-all">
                <i class="fas fa-arrow-left mr-1.5 text-slate-400"></i> Back to Products
            </a>
            <button type="button" 
                    onclick="document.getElementById('product-create-form').requestSubmit();"
                    class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-bold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 shadow-md shadow-orange-500/20 active:scale-95 transition-all cursor-pointer">
                <i class="fas fa-check-circle mr-1.5"></i> Save &amp; Publish
            </button>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if(session('success'))
        <div id="alert-success" class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3.5 rounded-xl shadow-xs flex items-center justify-between animate-slide-in">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-sm"></i>
                </div>
                <p class="text-sm font-semibold">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').classList.add('hidden')" class="text-emerald-500 hover:text-emerald-800 p-1 rounded-md transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div id="alert-error" class="bg-rose-50 border border-rose-200 text-rose-900 p-4 rounded-xl shadow-xs animate-slide-in">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fas fa-exclamation-triangle text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-1">
                        <p class="text-sm font-bold text-rose-900">Please correct the errors before continuing:</p>
                        <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="text-rose-400 hover:text-rose-700 p-1 transition-colors">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs text-rose-700 font-medium">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <!-- Main Form -->
    <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" id="product-create-form" class="space-y-6">
        @csrf
        {{-- Sent first so max_input_vars never drops Active / inventory flags when many serial fields are posted --}}
        <input type="hidden" name="is_active" id="early_is_active" value="{{ old('is_active', true) ? '1' : '0' }}">
        <input type="hidden" name="track_inventory" id="early_track_inventory" value="{{ old('track_inventory', true) ? '1' : '0' }}">
        <input type="hidden" name="manage_stock" id="early_manage_stock" value="{{ old('manage_stock', true) ? '1' : '0' }}">

        <!-- 2-Column Responsive Workspace Layout -->
        <div class="erp-workspace-grid">
            
            <!-- LEFT MAIN WORKSPACE (8 Columns) -->
            <div class="erp-main-col">
                
                <!-- CARD 1: Basic Information -->
                <div class="erp-card">
                    <div class="erp-card-header">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-xs">
                                <i class="fas fa-cube"></i>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Basic Information</h2>
                                <p class="text-xs text-slate-500">Core identification, catalog naming, and product type</p>
                            </div>
                        </div>
                        <span class="text-3xs font-bold uppercase tracking-wider text-slate-400 bg-slate-100 px-2 py-1 rounded-md">Primary</span>
                    </div>

                    <div class="erp-card-body space-y-5">
                        <!-- Product Name -->
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-1 mb-1.5">
                                <label for="name" class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                                    <i class="fas fa-tag text-orange-500 text-xs"></i> Product Name <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-3xs text-slate-400 font-medium">Clear commercial title</span>
                            </div>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" required
                                class="block w-full px-3.5 py-2.5 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all @error('name') border-rose-500 ring-rose-500/20 @enderror"
                                placeholder="e.g. Wireless Ergonomic Mouse MX Pro">
                            @error('name')
                                <p class="mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1">
                                    <i class="fas fa-circle-exclamation"></i> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- SKU & Barcode Row -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- SKU -->
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1 mb-1.5">
                                    <label for="sku" class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                                        <i class="fas fa-barcode text-orange-500 text-xs"></i> SKU Code <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-3xs text-amber-600 font-semibold bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200/60">Auto-generated</span>
                                </div>
                                <input type="text" name="sku" id="sku" value="{{ old('sku', $suggestedSku ?? '') }}" required
                                    class="block w-full px-3.5 py-2 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all @error('sku') border-rose-500 @enderror"
                                    placeholder="SKU-XXXXX">
                                <p class="mt-1 text-3xs text-slate-400">Unique inventory tracking code</p>
                                @error('sku')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Barcode -->
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1 mb-1.5">
                                    <label for="barcode" class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                                        <i class="fas fa-qrcode text-slate-400 text-xs"></i> Barcode / EAN
                                    </label>
                                    <span class="text-3xs text-slate-400 font-medium">Optional</span>
                                </div>
                                <input type="text" name="barcode" id="barcode" value="{{ old('barcode', $suggestedBarcode ?? '') }}"
                                    class="block w-full px-3.5 py-2 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-mono font-bold text-slate-800 placeholder-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all @error('barcode') border-rose-500 @enderror"
                                    placeholder="Scan or enter code">
                                <p class="mt-1 text-3xs text-slate-400">POS barcode scanner compatible</p>
                                @error('barcode')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Product Type Selector -->
                        <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-1 mb-1.5">
                                <label for="product_type" class="block text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                                    <i class="fas fa-layer-group text-orange-500"></i> Product Classification <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-3xs text-slate-400 font-semibold hidden sm:inline">Determines workflow &amp; variant matrix</span>
                            </div>
                            <select name="product_type" id="product_type" required
                                class="block w-full py-2.5 px-3 bg-white rounded-xl border border-slate-300 text-xs font-bold text-slate-800 shadow-2xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all @error('product_type') border-rose-500 @enderror">
                                <option value="simple" {{ old('product_type', 'simple') == 'simple' ? 'selected' : '' }}>Simple Product (Standard retail unit with fixed price &amp; single stock)</option>
                                <option value="variable" {{ old('product_type') == 'variable' ? 'selected' : '' }}>Variable Product (Configurable matrix: size, color, storage, style)</option>
                                <option value="composite" {{ old('product_type') == 'composite' ? 'selected' : '' }}>Composite Product (Kitted combo / bundled merchandise)</option>
                                <option value="service" {{ old('product_type') == 'service' ? 'selected' : '' }}>Service Product (Non-physical, labor, warranty or software license)</option>
                            </select>
                            <div class="flex items-center gap-2 pt-0.5">
                                <i class="fas fa-circle-info text-orange-500 text-xs"></i>
                                <span id="product_type_help" class="text-xs font-medium text-slate-600">
                                    Simple product with fixed price and stock
                                </span>
                            </div>
                            @error('product_type')
                                <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Product Description -->
                        <div>
                            <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Detailed Description
                            </label>
                            <textarea name="description" id="description" rows="3"
                                class="block w-full p-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all @error('description') border-rose-500 @enderror"
                                placeholder="Add product overview, technical specifications, or internal notes...">{{ old('description') }}</textarea>
                            @error('description')
                                <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                @php
                    $variantAttributes = $variantAttributes ?? collect();
                    $attributesWithValues = $variantAttributes->filter(fn ($a) => $a->values->isNotEmpty());
                    $attributesWithoutValues = $variantAttributes->filter(fn ($a) => $a->values->isEmpty());
                    $isVariableProduct = old('product_type', 'simple') === 'variable';
                @endphp

                @if(($productAttributes ?? collect())->isNotEmpty() || $variantAttributes->isNotEmpty())
                <!-- CARD 2: Product Specifications & Variable Matrix -->
                <div id="product_specifications_card" class="{{ $isVariableProduct ? '' : 'hidden' }} bg-white rounded-2xl border border-purple-200/90 shadow-xs overflow-hidden transition-all duration-200">
                    <div class="px-6 py-4 border-b border-purple-100 bg-purple-50/40 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center font-bold text-xs">
                                <i class="fas fa-sliders"></i>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Product Specifications &amp; Variants</h2>
                                <p class="text-xs text-slate-500">Configure multi-attribute variant matrix (sizes, colors, materials)</p>
                            </div>
                        </div>
                        <span class="text-3xs font-bold uppercase tracking-wider text-purple-700 bg-purple-100 px-2 py-1 rounded-md border border-purple-200">Variable Config</span>
                    </div>

                    <div class="p-6 space-y-6">
                        @if(($productAttributes ?? collect())->isNotEmpty())
                            <!-- Custom Defined Specifications -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($productAttributes as $productAttribute)
                                    <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-200/70">
                                        <label for="product_attribute_{{ $productAttribute->id }}" class="block text-xs font-bold text-slate-700 mb-1.5">
                                            {{ $productAttribute->name }}
                                            <span class="text-3xs font-normal text-slate-400">({{ ucfirst($productAttribute->type) }})</span>
                                            @if($productAttribute->is_required)
                                                <span class="text-rose-500">*</span>
                                            @endif
                                        </label>

                                        @if($productAttribute->type === \App\Models\ProductAttribute::TYPE_IMAGE)
                                            <input type="file"
                                                name="attribute_images[{{ $productAttribute->id }}]"
                                                id="product_attribute_{{ $productAttribute->id }}"
                                                accept="image/jpeg,image/png,image/webp,image/gif"
                                                @if($productAttribute->is_required) required @endif
                                                class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200">
                                            @error('attribute_images.' . $productAttribute->id)
                                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                            @enderror
                                        @else
                                            <input
                                                type="{{ $productAttribute->type === \App\Models\ProductAttribute::TYPE_NUMBER ? 'number' : 'text' }}"
                                                name="attribute_values[{{ $productAttribute->id }}]"
                                                id="product_attribute_{{ $productAttribute->id }}"
                                                value="{{ old('attribute_values.' . $productAttribute->id) }}"
                                                @if($productAttribute->type === \App\Models\ProductAttribute::TYPE_NUMBER) step="any" @endif
                                                @if($productAttribute->type === \App\Models\ProductAttribute::TYPE_COLOR) pattern="#[0-9A-Fa-f]{6}" placeholder="#RRGGBB" @else maxlength="255" placeholder="Enter {{ $productAttribute->name }}" @endif
                                                @if($productAttribute->is_required) required @endif
                                                class="block w-full py-1.5 px-3 bg-white rounded-lg border border-slate-300 text-xs font-medium text-slate-900 focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20">
                                            @error('attribute_values.' . $productAttribute->id)
                                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                            @enderror
                                        @endif
                                        @error('remove_attribute_images.' . $productAttribute->id)
                                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($attributesWithValues->isNotEmpty())
                            <!-- Select Attributes Pills Selection -->
                            <div class="border-t border-slate-200/80 pt-5">
                                <div class="flex items-center justify-between mb-2">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                                        <i class="fas fa-list-check text-purple-600"></i> Select Variant Attributes
                                    </h3>
                                    <span class="text-3xs text-slate-400">Choose attributes to build rows</span>
                                </div>
                                <p class="text-xs text-slate-500 mb-3">Tick each attribute this product uses. You will configure prices, costs, and stock for each combination below.</p>
                                
                                <div class="flex flex-wrap gap-2.5" id="variant_attr_checkboxes">
                                    @foreach($attributesWithValues as $attr)
                                        <label class="group relative inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white hover:border-purple-300 cursor-pointer shadow-2xs transition-all has-[:checked]:border-purple-600 has-[:checked]:bg-purple-50/60 has-[:checked]:ring-1 has-[:checked]:ring-purple-600">
                                            <input type="checkbox" name="variant_attribute_ids[]" value="{{ $attr->id }}" 
                                                class="variant-attr-cb rounded border-slate-300 text-purple-600 focus:ring-purple-500"
                                                {{ in_array($attr->id, old('variant_attribute_ids', []), true) ? 'checked' : '' }}>
                                            <div>
                                                <span class="block text-xs font-bold text-slate-800 group-has-[:checked]:text-purple-900">{{ $attr->name }}</span>
                                                <span class="block text-3xs font-medium text-slate-400">{{ $attr->values->count() }} options</span>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                                @error('variant_attribute_ids')
                                    <p class="mt-2 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Variants Matrix Table -->
                            <div id="variable_variants_card" class="{{ $isVariableProduct ? '' : 'hidden' }} rounded-xl border border-purple-200 bg-purple-50/30 p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-md bg-purple-600 text-white flex items-center justify-center text-3xs">
                                            <i class="fas fa-table-cells"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-bold text-slate-900">Variant Pricing &amp; Inventory Table</h4>
                                            <p class="text-3xs text-slate-500">Configure each SKU variation's retail price, cost, and starting inventory</p>
                                        </div>
                                    </div>
                                    <button type="button" id="btn_add_variant_row" disabled 
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-xs active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed transition-all">
                                        <i class="fas fa-plus mr-1.5 text-3xs"></i> Add Variant Row
                                    </button>
                                </div>

                                <div id="variant_select_types_hint" class="rounded-lg border border-purple-200/80 bg-purple-100/60 p-3 text-xs text-purple-900 flex items-center gap-2">
                                    <i class="fas fa-info-circle text-purple-600"></i>
                                    <span>Select at least one attribute above (e.g. Size, Color) to enable adding variant rows.</span>
                                </div>

                                <div id="variant_rows_table_wrap" class="hidden overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-2xs">
                                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                                        <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-600 text-3xs">
                                            <tr id="variant_table_header_row"></tr>
                                        </thead>
                                        <tbody id="product_variant_rows" class="divide-y divide-slate-100 bg-white font-medium text-slate-800"></tbody>
                                    </table>
                                </div>
                                <p class="text-3xs text-slate-400">Default prices match main product inputs. You can customize each row independently.</p>
                                @error('variants')
                                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        @if($attributesWithoutValues->isNotEmpty())
                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3 text-xs text-amber-900 flex items-start gap-2">
                                <i class="fas fa-triangle-exclamation text-amber-600 mt-0.5"></i>
                                <div>
                                    <p class="font-bold">Attributes Missing Values</p>
                                    <p class="text-3xs text-amber-700 mt-0.5">
                                        {{ $attributesWithoutValues->pluck('name')->join(', ') }} cannot be used until options are configured under 
                                        <a href="{{ route('product-attributes.index') }}" class="font-bold underline text-amber-900 hover:text-amber-950">Product Attributes</a>.
                                    </p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                <!-- CARD 3: Pricing & Commercials -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden transition-all duration-200 hover:shadow-sm">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xs">
                                <i class="fas fa-sack-dollar"></i>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Pricing &amp; Commercials</h2>
                                <p class="text-xs text-slate-500">Procurement cost, retail selling price, and profit margin analysis</p>
                            </div>
                        </div>
                        <span class="text-3xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-100 px-2 py-1 rounded-md">Finance</span>
                    </div>

                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            <!-- Cost Price -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="cost_price" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                        Cost Price <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-3xs font-bold text-slate-400 font-mono">BDT (৳)</span>
                                </div>
                                <div class="erp-input-group @error('cost_price') border-rose-500 @enderror">
                                    <span class="erp-input-group-addon">৳</span>
                                    <input type="number" step="0.01" name="cost_price" id="cost_price" value="{{ old('cost_price', 0) }}" required min="0"
                                        class="erp-input-group-field"
                                        placeholder="0.00">
                                </div>
                                <p class="mt-1 text-3xs text-slate-400">Unit procurement / production cost</p>
                                @error('cost_price')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Selling Price -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="selling_price" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                        Selling Price <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-3xs font-bold text-slate-400 font-mono">BDT (৳)</span>
                                </div>
                                <div class="erp-input-group @error('selling_price') border-rose-500 @enderror">
                                    <span class="erp-input-group-addon">৳</span>
                                    <input type="number" step="0.01" name="selling_price" id="selling_price" value="{{ old('selling_price', 0) }}" required min="0"
                                        class="erp-input-group-field"
                                        placeholder="0.00">
                                </div>
                                <p class="mt-1 text-3xs text-slate-400">Standard POS &amp; retail selling price</p>
                                @error('selling_price')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            @php
                                $wholesalePricingEnabled = (bool) \App\Modules\Settings\Models\Setting::getValue('enable_wholesale_pricing', false);
                            @endphp
                            @if($wholesalePricingEnabled)
                            <!-- Wholesale Price -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="wholesale_selling_price" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                        Wholesale Price
                                    </label>
                                    <span class="text-3xs font-bold text-slate-400 font-mono">BDT (৳)</span>
                                </div>
                                <div class="erp-input-group @error('wholesale_selling_price') border-rose-500 @enderror">
                                    <span class="erp-input-group-addon">৳</span>
                                    <input type="number" step="0.01" min="0" name="wholesale_selling_price" id="wholesale_selling_price" value="{{ old('wholesale_selling_price') }}"
                                        class="erp-input-group-field"
                                        placeholder="0.00">
                                </div>
                                <p class="mt-1 text-3xs text-slate-400">Special B2B rate</p>
                                @error('wholesale_selling_price')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                            @endif
                        </div>

                        <!-- Real-time Financial Profit & Margin Indicator Bar (Enterprise Feature) -->
                        <div class="p-3.5 rounded-xl border border-slate-200/90 bg-slate-50/70 flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-6 flex-wrap">
                                <div>
                                    <span class="block text-3xs font-bold uppercase tracking-wider text-slate-400">Unit Gross Profit</span>
                                    <span id="preview_gross_profit" class="text-sm font-black font-mono text-slate-800">৳ 0.00</span>
                                </div>
                                <div class="h-6 w-px bg-slate-200 hidden sm:block"></div>
                                <div>
                                    <span class="block text-3xs font-bold uppercase tracking-wider text-slate-400">Profit Margin</span>
                                    <span id="preview_margin_pct" class="text-sm font-black font-mono text-slate-800">0.0%</span>
                                </div>
                                <div class="h-6 w-px bg-slate-200 hidden sm:block"></div>
                                <div>
                                    <span class="block text-3xs font-bold uppercase tracking-wider text-slate-400">Markup</span>
                                    <span id="preview_markup_pct" class="text-sm font-black font-mono text-slate-800">0.0%</span>
                                </div>
                            </div>
                            <div id="preview_margin_badge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-700">
                                <i class="fas fa-chart-line text-3xs"></i>
                                <span>Margin Status</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CARD 4: Inventory & Fulfillment -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden transition-all duration-200 hover:shadow-sm">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-xs">
                                <i class="fas fa-warehouse"></i>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Inventory &amp; Warehousing</h2>
                                <p class="text-xs text-slate-500">Initial stock placement, valuation accounting, and serial/IMEI management</p>
                            </div>
                        </div>
                        <span class="text-3xs font-bold uppercase tracking-wider text-blue-700 bg-blue-100 px-2 py-1 rounded-md">Logistics</span>
                    </div>

                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            <!-- Warehouse Selection -->
                            <div>
                                <label for="warehouse_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Primary Warehouse
                                </label>
                                <select name="warehouse_id" id="warehouse_id"
                                    class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all @error('warehouse_id') border-rose-500 @enderror">
                                    <option value="">Select Warehouse</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" {{ old('warehouse_id', $defaultWarehouseId ?? null) == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-3xs text-slate-400">Default fulfillment site</p>
                                @error('warehouse_id')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Unit Field -->
                            <div id="unit_field_wrapper">
                                <label for="unit" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Unit of Measure (UoM)
                                </label>
                                <select name="unit" id="unit"
                                    class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all">
                                    <option value="pcs" {{ old('unit', 'pcs') == 'pcs' ? 'selected' : '' }}>Pieces (pcs)</option>
                                    <option value="kg" {{ old('unit') == 'kg' ? 'selected' : '' }}>Kilograms (kg)</option>
                                    <option value="g" {{ old('unit') == 'g' ? 'selected' : '' }}>Grams (g)</option>
                                    <option value="l" {{ old('unit') == 'l' ? 'selected' : '' }}>Liters (l)</option>
                                    <option value="ml" {{ old('unit') == 'ml' ? 'selected' : '' }}>Milliliters (ml)</option>
                                    <option value="m" {{ old('unit') == 'm' ? 'selected' : '' }}>Meters (m)</option>
                                    <option value="cm" {{ old('unit') == 'cm' ? 'selected' : '' }}>Centimeters (cm)</option>
                                    <option value="box" {{ old('unit') == 'box' ? 'selected' : '' }}>Box (box)</option>
                                    <option value="pack" {{ old('unit') == 'pack' ? 'selected' : '' }}>Pack (pack)</option>
                                </select>
                                <p class="mt-1 text-3xs text-slate-400">Inventory counting unit</p>
                            </div>

                            <!-- Initial Stock Quantity -->
                            <div>
                                <label for="stock_quantity" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Opening Stock Quantity
                                </label>
                                <input type="number" step="1" name="stock_quantity" id="stock_quantity" value="{{ old('stock_quantity', 0) }}" min="0" max="{{ config('app.max_quantity_per_add', 1000) }}"
                                    class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-mono font-bold text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all @error('stock_quantity') border-rose-500 @enderror"
                                    placeholder="0">
                                <p class="mt-1 text-3xs text-slate-400" id="stock_quantity_hint">
                                    You can add up to {{ config('app.max_quantity_per_add', 1000) }} units at a time. When quantity is 1 or more, a Serial / IMEI field is shown for each unit (optional — leave blank to auto-generate). 
                                    <span id="stock_quantity_batch_note" class="hidden text-indigo-600 font-semibold">For batch products (FIFO/LIFO), serials are stored per unit under the batch.</span>
                                </p>
                                @error('stock_quantity')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Min Stock Alert -->
                            <div>
                                <label for="min_stock_level" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Low Stock Alert Level
                                </label>
                                <input type="number" step="0.01" name="min_stock_level" id="min_stock_level" value="{{ old('min_stock_level', 0) }}" min="0"
                                    class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-mono font-bold text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all @error('min_stock_level') border-rose-500 @enderror"
                                    placeholder="0.00">
                                <p class="mt-1 text-3xs text-slate-400">Triggers reorder warnings</p>
                                @error('min_stock_level')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Inventory Costing Method -->
                            <div class="sm:col-span-2">
                                <label for="inventory_method" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Inventory Costing Valuation
                                </label>
                                <select name="inventory_method" id="inventory_method"
                                    class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all">
                                    <option value="fifo" {{ old('inventory_method', 'fifo') == 'fifo' ? 'selected' : '' }}>FIFO (First In First Out - Requires Batch Tracking)</option>
                                    <option value="lifo" {{ old('inventory_method', 'fifo') == 'lifo' ? 'selected' : '' }}>LIFO (Last In First Out - Requires Batch Tracking)</option>
                                    <option value="average" {{ old('inventory_method', 'fifo') == 'average' ? 'selected' : '' }}>Average Cost (Weighted periodic average)</option>
                                </select>
                                <p class="mt-1 text-3xs text-amber-600 font-medium" id="inventory_method_batch_hint" style="display: none;">
                                    <i class="fas fa-info-circle mr-0.5"></i> FIFO/LIFO require Track Batch/Expiry to be enabled automatically.
                                </p>
                            </div>
                        </div>

                        <!-- Dynamic Serial / IMEI Per Unit Container -->
                        <div id="unit_serials_wrapper" class="hidden p-4 rounded-xl border border-blue-200 bg-blue-50/30 space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-md bg-blue-600 text-white flex items-center justify-center text-3xs">
                                        <i class="fas fa-fingerprint"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-xs font-bold text-slate-900">Serial Numbers / IMEI Registration</h3>
                                        <p class="text-3xs text-slate-500" id="unit_serials_hint">Optional: enter a serial or IMEI per unit. Leave blank to auto-generate unique IMEI.</p>
                                    </div>
                                </div>
                                <span class="text-3xs font-mono font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded-full">Unit Tracking</span>
                            </div>
                            <div id="serial_numbers_container" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 max-h-80 overflow-y-auto pr-1"></div>
                        </div>
                    </div>
                </div>

                <!-- CARD 5: Batch Tracking Configuration -->
                <div id="batch_tracking_section" class="bg-white rounded-2xl border border-indigo-200/90 shadow-xs overflow-hidden transition-all duration-200" style="display: none;">
                    <div class="px-6 py-4 border-b border-indigo-100 bg-indigo-50/40 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs">
                                <i class="fas fa-calendar-days"></i>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Batch &amp; Expiry Tracking Lifecycle</h2>
                                <p class="text-xs text-slate-500">Lot number automation, shelf-life calculation, and expiration safety</p>
                            </div>
                        </div>
                        <span class="text-3xs font-bold uppercase tracking-wider text-indigo-700 bg-indigo-100 px-2 py-1 rounded-md">Traceability</span>
                    </div>

                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            <div>
                                <label for="initial_batch_number" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Initial Batch Number
                                </label>
                                <input type="text" name="initial_batch_number" id="initial_batch_number" value="{{ old('initial_batch_number') }}"
                                    class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-mono font-bold text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    placeholder="e.g. LOT-001">
                                <p class="mt-1 text-3xs text-slate-400">First batch code (rest auto-generated)</p>
                            </div>

                            <div>
                                <label for="batch_number_prefix" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Batch Prefix
                                </label>
                                <input type="text" name="batch_number_prefix" id="batch_number_prefix" value="{{ old('batch_number_prefix', 'BATCH') }}"
                                    class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-mono font-bold text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    placeholder="e.g. BATCH">
                                <p class="mt-1 text-3xs text-slate-400">Prefix for sequence generator</p>
                            </div>

                            <div>
                                <label for="batch_number_format" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Batch Format
                                </label>
                                <select name="batch_number_format" id="batch_number_format"
                                    class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                    <option value="sequential" {{ old('batch_number_format', 'sequential') == 'sequential' ? 'selected' : '' }}>Sequential (001, 002, 003...)</option>
                                    <option value="date" {{ old('batch_number_format') == 'date' ? 'selected' : '' }}>Date-based (YYYYMMDD-001)</option>
                                    <option value="sku" {{ old('batch_number_format') == 'sku' ? 'selected' : '' }}>SKU-based (SKU-YYYYMMDD)</option>
                                    <option value="custom" {{ old('batch_number_format') == 'custom' ? 'selected' : '' }}>Custom</option>
                                </select>
                                <p class="mt-1 text-3xs text-slate-400">Auto-numbering rule</p>
                            </div>
                        </div>

                        <!-- Merged Batch Dates Tracking (Manufacturing & Expiry) -->
                        <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-4">
                            <div class="pb-2 border-b border-slate-200/60">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 flex items-center gap-1.5">
                                    <i class="fas fa-calendar-check text-indigo-600"></i> Batch Dates Tracking (Manufacturing &amp; Expiry)
                                </h3>
                                <p class="text-3xs text-slate-500 mt-0.5">Configure manufacturing date recording and expiry/shelf-life tracking for this product's batches (both disabled by default).</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Manufacturing Date Toggle -->
                                <div class="p-3 bg-white rounded-xl border border-slate-200 flex items-start gap-3 shadow-2xs hover:border-indigo-200 transition-colors">
                                    <input type="hidden" name="track_manufacturing_date" value="0">
                                    <input type="checkbox" name="track_manufacturing_date" value="1" id="track_manufacturing_date" {{ old('track_manufacturing_date', '0') == '1' ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 mt-0.5">
                                    <div>
                                        <label for="track_manufacturing_date" class="text-xs font-bold text-slate-900 cursor-pointer flex items-center gap-1.5">
                                            <i class="fas fa-industry text-indigo-600"></i> Track Manufacturing Date
                                        </label>
                                        <p class="text-3xs text-slate-500 mt-0.5">Enable manufacturing date recording during purchase receives and inventory batches.</p>
                                    </div>
                                </div>

                                <!-- Expiry Date Toggle -->
                                <div class="p-3 bg-white rounded-xl border border-slate-200 flex items-start gap-3 shadow-2xs hover:border-indigo-200 transition-colors">
                                    <input type="hidden" name="track_expiry_date" value="0">
                                    <input type="checkbox" name="track_expiry_date" value="1" id="track_expiry_date" {{ old('track_expiry_date', '0') == '1' ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 mt-0.5">
                                    <div>
                                        <label for="track_expiry_date" class="text-xs font-bold text-slate-900 cursor-pointer flex items-center gap-1.5">
                                            <i class="fas fa-calendar-xmark text-indigo-600"></i> Track Expiry Date
                                        </label>
                                        <p class="text-3xs text-slate-500 mt-0.5">Enable expiry date tracking, shelf-life calculations and expiry warnings.</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Manufacturing Date Fields -->
                            <div id="mfg_tracking_fields" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-dashed border-slate-200" style="display: none;">
                                <div>
                                    <label for="default_manufacturing_date" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Initial Manufacturing Date
                                    </label>
                                    <input type="date" name="default_manufacturing_date" id="default_manufacturing_date" value="{{ old('default_manufacturing_date') }}"
                                        class="block w-full py-2 px-3 bg-white rounded-xl border border-slate-200 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                    <p class="mt-1 text-3xs text-slate-400">Default production date for initial lot</p>
                                </div>

                                <div class="flex items-center pt-2 sm:pt-6">
                                    <div>
                                        <input type="hidden" name="auto_calculate_expiry" value="0">
                                        <label class="flex items-center cursor-pointer">
                                            <input type="checkbox" name="auto_calculate_expiry" value="1" id="auto_calculate_expiry" {{ old('auto_calculate_expiry', '0') == '1' ? 'checked' : '' }}
                                                class="rounded border-slate-300 text-orange-600 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                                            <span class="ml-2 text-xs font-bold text-slate-800">
                                                Auto-Calculate Expiry from Mfg Date
                                            </span>
                                        </label>
                                        <p class="mt-0.5 text-3xs text-slate-400 ml-6">Computes: Expiry Date = Mfg Date + Default Expiry Days</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Expiry Date Fields -->
                            <div id="expiry_tracking_fields" class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-dashed border-slate-200" style="display: none;">
                                <div>
                                    <label for="default_expiry_days" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Shelf Life (Days)
                                    </label>
                                    <input type="number" name="default_expiry_days" id="default_expiry_days" value="{{ old('default_expiry_days', 365) }}" min="1"
                                        class="block w-full py-2 px-3 bg-white rounded-xl border border-slate-200 text-xs font-mono font-bold text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                        placeholder="365">
                                    <p class="mt-1 text-3xs text-slate-400">Total days from mfg to expiry</p>
                                </div>

                                <div>
                                    <label for="expiry_warning_days" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Warning Alert (Days)
                                    </label>
                                    <input type="number" name="expiry_warning_days" id="expiry_warning_days" value="{{ old('expiry_warning_days', 30) }}" min="1"
                                        class="block w-full py-2 px-3 bg-white rounded-xl border border-slate-200 text-xs font-mono font-bold text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                        placeholder="30">
                                    <p class="mt-1 text-3xs text-slate-400">Days prior to alert staff</p>
                                </div>

                                <div>
                                    <label for="default_expiry_date" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Fixed Expiry Date
                                    </label>
                                    <input type="date" name="default_expiry_date" id="default_expiry_date" value="{{ old('default_expiry_date') }}"
                                        class="block w-full py-2 px-3 bg-white rounded-xl border border-slate-200 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                    <p class="mt-1 text-3xs text-slate-400">Explicit expiration timestamp</p>
                                </div>
                            </div>
                        </div>

                        <!-- Enforcements -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-200/70">
                                <label class="flex items-center cursor-pointer">
                                    <input type="checkbox" name="require_batch_on_purchase" value="1" id="require_batch_on_purchase" {{ old('require_batch_on_purchase') ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <span class="ml-2 text-xs font-bold text-slate-800">
                                        Require Batch on Purchase
                                    </span>
                                </label>
                                <p class="mt-1 text-3xs text-slate-500 ml-6">Must provide lot code when receiving stock from vendors</p>
                            </div>

                            <div class="p-3 bg-slate-50/70 rounded-xl border border-slate-200/70">
                                <label class="flex items-center cursor-pointer">
                                    <input type="checkbox" name="require_batch_on_sale" value="1" id="require_batch_on_sale" {{ old('require_batch_on_sale') ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <span class="ml-2 text-xs font-bold text-slate-800">
                                        Require Batch on Sale
                                    </span>
                                </label>
                                <p class="mt-1 text-3xs text-slate-500 ml-6">Cashier must scan/select lot number during checkout</p>
                            </div>
                        </div>

                        <p class="text-3xs text-amber-700 bg-amber-50 p-2.5 rounded-lg border border-amber-200/60" id="require_batch_hint" style="display: none;">
                            <i class="fas fa-shield-halved mr-1 text-amber-600"></i> Under FIFO/LIFO costing, Require Batch on Purchase and Require Batch on Sale are mandatory and locked.
                        </p>
                    </div>
                </div>

            </div>

            <!-- RIGHT SIDEBAR (4 Columns) -->
            <div class="erp-sidebar-col">
                
                <!-- SIDEBAR CARD 1: Status & Operational Switches -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden transition-all duration-200 hover:shadow-sm">
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-2">
                            <i class="fas fa-toggle-on text-orange-500"></i> Status &amp; Controls
                        </h3>
                        <span class="text-3xs font-bold text-slate-400">Master Flags</span>
                    </div>

                    <div class="p-5 divide-y divide-slate-100">
                        <!-- Active Switch -->
                        <div class="py-2.5 flex items-center justify-between first:pt-0">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">Catalog Visibility</span>
                                <span class="block text-3xs text-slate-400">Available in POS and Sales channels</span>
                            </div>
                            <label class="erp-toggle">
                                <input type="checkbox" id="cb_is_active" aria-label="Active" {{ old('is_active', true) ? 'checked' : '' }}>
                                <span class="erp-toggle-slider toggle-emerald"></span>
                            </label>
                        </div>

                        <!-- Track Inventory Switch -->
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">Track Inventory</span>
                                <span class="block text-3xs text-slate-400">Record stock balances &amp; deductions</span>
                            </div>
                            <label class="erp-toggle">
                                <input type="checkbox" id="track_inventory" aria-label="Track Inventory" {{ old('track_inventory', true) ? 'checked' : '' }}>
                                <span class="erp-toggle-slider toggle-blue"></span>
                            </label>
                        </div>

                        <!-- Manage Stock Switch -->
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">Manage Stock</span>
                                <span class="block text-3xs text-slate-400">Prevent checkout when out of stock</span>
                            </div>
                            <label class="erp-toggle">
                                <input type="checkbox" id="manage_stock" aria-label="Manage Stock" {{ old('manage_stock', true) ? 'checked' : '' }}>
                                <span class="erp-toggle-slider toggle-purple"></span>
                            </label>
                        </div>

                        <!-- Track Batch/Expiry Switch -->
                        <div class="py-2.5 flex items-center justify-between last:pb-0">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">Track Batch / Expiry</span>
                                <span class="block text-3xs text-slate-400">Lot tracking, shelf life &amp; expiration</span>
                            </div>
                            <label class="erp-toggle">
                                <input type="hidden" name="track_batch" value="0">
                                <input type="checkbox" name="track_batch" value="1" id="track_batch" {{ old('track_batch') ? 'checked' : '' }}>
                                <span class="erp-toggle-slider toggle-indigo"></span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- SIDEBAR CARD 2: Media & Image Upload -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden transition-all duration-200 hover:shadow-sm">
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-2">
                            <i class="fas fa-image text-slate-500"></i> Product Media
                        </h3>
                        <span class="text-3xs font-bold text-slate-400">Assets</span>
                    </div>

                    <div class="p-5">
                        @include('products.partials._image_upload_field')
                    </div>
                </div>

                <!-- SIDEBAR CARD 3: Organization & Taxonomy -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden transition-all duration-200 hover:shadow-sm">
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-2">
                            <i class="fas fa-tags text-slate-500"></i> Organization &amp; Metadata
                        </h3>
                        <span class="text-3xs font-bold text-slate-400">Taxonomy</span>
                    </div>

                    <div class="p-5 space-y-4">
                        <!-- Category -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="category_id" class="block text-xs font-bold text-slate-700">Category</label>
                                <a href="{{ route('categories.index') }}" target="_blank" class="text-3xs font-bold text-orange-600 hover:underline">Manage</a>
                            </div>
                            <div class="relative">
                                <select name="category_id" id="category_id"
                                    class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all @error('category_id') border-rose-500 @enderror">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('category_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Brand -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="brand_id" class="block text-xs font-bold text-slate-700">Brand</label>
                                <a href="{{ route('brands.index') }}" target="_blank" class="text-3xs font-bold text-orange-600 hover:underline">Manage</a>
                            </div>
                            <select name="brand_id" id="brand_id"
                                class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all @error('brand_id') border-rose-500 @enderror">
                                <option value="">Select Brand</option>
                                @foreach(($brands ?? []) as $brand)
                                    <option value="{{ $brand->id }}" {{ (string) old('brand_id') === (string) $brand->id ? 'selected' : '' }}>
                                        {{ $brand->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('brand_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Warranty -->
                        <div>
                            <label for="warranty" class="block text-xs font-bold text-slate-700 mb-1">Product Warranty</label>
                            <input type="text" name="warranty" id="warranty" value="{{ old('warranty') }}"
                                class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-medium text-slate-800 placeholder-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all @error('warranty') border-rose-500 @enderror"
                                placeholder="e.g. 1 Year Official, 6 Months">
                            @error('warranty')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Custom Field -->
                        <div>
                            <label for="custom_field" class="block text-xs font-bold text-slate-700 mb-1">Custom Reference Field</label>
                            <input type="text" name="custom_field" id="custom_field" value="{{ old('custom_field') }}"
                                class="block w-full py-2 px-3 bg-slate-50/50 hover:bg-white focus:bg-white rounded-xl border border-slate-200 text-xs font-medium text-slate-800 placeholder-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all @error('custom_field') border-rose-500 @enderror"
                                placeholder="e.g. Model No, HS Code, Shelf Ref">
                            <p class="mt-1 text-3xs text-slate-400">Included on invoices &amp; POS receipts</p>
                            @error('custom_field')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- SIDEBAR CARD 4: Real-time Live Product Preview Card -->
                <div class="bg-gradient-to-br from-slate-900 to-slate-950 rounded-2xl p-5 text-white shadow-lg space-y-4 border border-slate-800">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <span class="text-3xs font-bold uppercase tracking-widest text-slate-400 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span> Live Preview
                        </span>
                        <span id="preview_type_pill" class="text-3xs font-bold uppercase px-2 py-0.5 rounded-full bg-orange-500/20 text-orange-300 border border-orange-500/30">Simple</span>
                    </div>

                    <div class="flex items-start gap-3.5">
                        <div class="w-16 h-16 rounded-xl bg-slate-800/90 border border-slate-700/80 flex items-center justify-center shrink-0 overflow-hidden" id="preview_thumbnail_container">
                            <i class="fas fa-cube text-2xl text-slate-500" id="preview_thumbnail_icon"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <span id="preview_category_badge" class="inline-block text-3xs font-bold text-slate-400 uppercase tracking-wider mb-0.5">Uncategorized</span>
                            <h4 id="preview_name_text" class="text-sm font-bold text-white truncate">Untitled Product</h4>
                            <p id="preview_brand_text" class="text-3xs text-slate-400 truncate">No Brand</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-800/80">
                        <div>
                            <span class="block text-3xs text-slate-400 font-bold uppercase">Price</span>
                            <span id="preview_card_price" class="text-base font-black font-mono text-emerald-400">৳ 0.00</span>
                        </div>
                        <div>
                            <span class="block text-3xs text-slate-400 font-bold uppercase">Stock Status</span>
                            <span id="preview_card_stock" class="text-xs font-bold text-slate-300">0 pcs available</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-800/60 flex items-center justify-between text-3xs text-slate-400 font-mono">
                        <span id="preview_card_sku">SKU: {{ $suggestedSku ?? '—' }}</span>
                        <span id="preview_card_barcode">Barcode: {{ $suggestedBarcode ?? '—' }}</span>
                    </div>
                </div>

            </div>
        </div>

        <!-- Sticky / Fixed Bottom Action Bar -->
        <div class="bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 p-4 shadow-lg sticky bottom-4 z-20 transition-all">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <i class="fas fa-circle-info text-blue-500"></i>
                    <span>All fields marked with <span class="text-rose-500 font-bold">*</span> are required for submission.</span>
                </div>
                <div class="flex items-center gap-3 self-end sm:self-auto">
                    <a href="{{ route('products.index') }}" 
                       class="inline-flex items-center px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-xs transition-all">
                        <i class="fas fa-xmark mr-1.5"></i> Cancel
                    </a>
                    <button type="submit" 
                            class="inline-flex items-center px-6 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 shadow-md shadow-orange-500/20 active:scale-95 transition-all cursor-pointer">
                        <i class="fas fa-save mr-1.5"></i> Create Product
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

@php
    $variantAttrColumnsForJs = $attributesWithValues->map(function ($a) {
        return [
            'id' => $a->id,
            'name' => $a->name,
            'values' => $a->values->map(function ($v) {
                return [
                    'id' => $v->id,
                    'label' => $v->display_value ?: $v->value,
                    'unit_quantity' => (float) ($v->unit_quantity ?? 1),
                ];
            })->values()->all(),
        ];
    })->values()->all();
    $warehouseOptionsForJs = $warehouses->map(function ($w) {
        return ['id' => $w->id, 'name' => $w->name];
    })->values()->all();
@endphp

@include('partials.bind-quantity-input-clamp')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const maxQtyPerAdd = {{ config('app.max_quantity_per_add', 1000) }};
    const productCreateForm = document.getElementById('product-create-form');
    const productType = document.getElementById('product_type');
    const productTypeHelp = document.getElementById('product_type_help');
    const productSpecificationsCard = document.getElementById('product_specifications_card');
    const trackInventory = document.getElementById('track_inventory');
    const manageStock = document.getElementById('manage_stock');
    const trackBatch = document.getElementById('track_batch');
    const batchTrackingSection = document.getElementById('batch_tracking_section');
    const stockQuantity = document.getElementById('stock_quantity');
    const minStockLevel = document.getElementById('min_stock_level');
    const unitFieldWrapper = document.getElementById('unit_field_wrapper');

    function syncCriticalCheckboxes() {
        const cbActive = document.getElementById('cb_is_active');
        const earlyActive = document.getElementById('early_is_active');
        const earlyTrack = document.getElementById('early_track_inventory');
        const earlyManage = document.getElementById('early_manage_stock');
        if (cbActive && earlyActive) earlyActive.value = cbActive.checked ? '1' : '0';
        if (trackInventory && earlyTrack) earlyTrack.value = trackInventory.checked ? '1' : '0';
        if (manageStock && earlyManage) earlyManage.value = manageStock.checked ? '1' : '0';
    }
    syncCriticalCheckboxes();
    document.getElementById('cb_is_active')?.addEventListener('change', syncCriticalCheckboxes);
    trackInventory?.addEventListener('change', function () {
        syncCriticalCheckboxes();
        updateUnitSerialsInputs();
    });
    manageStock?.addEventListener('change', function () {
        syncCriticalCheckboxes();
        updateUnitSerialsInputs();
    });
    if (productCreateForm) {
        productCreateForm.addEventListener('submit', syncCriticalCheckboxes);
    }

    const inventoryMethod = document.getElementById('inventory_method');
    const unitSerialsWrapper = document.getElementById('unit_serials_wrapper');
    const serialNumbersContainer = document.getElementById('serial_numbers_container');
    const oldSerials = @json(old('serial_numbers', []));
    const defaultStockQtyHintHtml = 'You can add up to ' + maxQtyPerAdd + ' units at a time. When quantity is 1 or more, a Serial / IMEI field is shown for each unit (optional — leave blank to auto-generate). <span id="stock_quantity_batch_note" class="hidden text-indigo-600 font-semibold">For batch products (FIFO/LIFO), serials are stored per unit under the batch.</span>';
    const variantAttrColumns = @json($variantAttrColumnsForJs);
    const warehouseOptions = @json($warehouseOptionsForJs);
    window.wholesalePricingEnabled = {{ $wholesalePricingEnabled ? 'true' : 'false' }};
    let variantRowIndex = 0;

    function escapeVariantHtml(s) {
        return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function getSelectedVariantColumns() {
        const ids = [];
        document.querySelectorAll('.variant-attr-cb:checked').forEach(function (cb) {
            const n = parseInt(cb.value, 10);
            if (!isNaN(n)) ids.push(n);
        });
        if (!variantAttrColumns || !variantAttrColumns.length) return [];
        return variantAttrColumns.filter(function (col) {
            return ids.indexOf(col.id) !== -1;
        });
    }

    function rebuildVariantTableHeader() {
        const tr = document.getElementById('variant_table_header_row');
        if (!tr) return;
        const cols = getSelectedVariantColumns();
        let html = '';
        cols.forEach(function (col) {
            html += '<th class="px-3 py-2 text-left font-bold text-slate-700">' + escapeVariantHtml(col.name) + '</th>';
        });
        html += '<th class="px-3 py-2 text-left font-bold text-slate-700">Selling Price <span class="text-rose-500">*</span></th>';
        if (window.wholesalePricingEnabled) {
            html += '<th class="px-3 py-2 text-left font-bold text-slate-700">Wholesale Price</th>';
        }
        html += '<th class="px-3 py-2 text-left font-bold text-slate-700">Cost Price <span class="text-rose-500">*</span></th>';
        html += '<th class="px-3 py-2 text-left font-bold text-slate-700">Stock Qty</th>';
        html += '<th class="px-3 py-2 text-left font-bold text-slate-700">Warehouse</th>';
        html += '<th class="px-3 py-2 w-10"></th>';
        tr.innerHTML = html;
    }

    function onVariantAttributeSelectionChange() {
        rebuildVariantTableHeader();
        const tb = document.getElementById('product_variant_rows');
        if (tb) tb.innerHTML = '';
        variantRowIndex = 0;
        const cols = getSelectedVariantColumns();
        const wrap = document.getElementById('variant_rows_table_wrap');
        const hint = document.getElementById('variant_select_types_hint');
        const btn = document.getElementById('btn_add_variant_row');
        if (cols.length === 0) {
            if (wrap) wrap.classList.add('hidden');
            if (hint) hint.classList.remove('hidden');
            if (btn) btn.disabled = true;
        } else {
            if (wrap) wrap.classList.remove('hidden');
            if (hint) hint.classList.add('hidden');
            if (btn) btn.disabled = false;
        }
    }

    function addProductVariantRow() {
        const cols = getSelectedVariantColumns();
        if (!cols.length) return;
        const tbody = document.getElementById('product_variant_rows');
        if (!tbody) return;
        const idx = variantRowIndex++;
        const sellingEl = document.getElementById('selling_price');
        const costEl = document.getElementById('cost_price');
        const whEl = document.getElementById('warehouse_id');
        const defPrice = sellingEl && sellingEl.value !== '' ? sellingEl.value : '0';
        const defCost = costEl && costEl.value !== '' ? costEl.value : '0';
        const defWh = whEl ? whEl.value : '';
        let whOpts = '<option value="">Same as product</option>';
        (warehouseOptions || []).forEach(function (w) {
            whOpts += '<option value="' + w.id + '"' + (String(w.id) === String(defWh) ? ' selected' : '') + '>' + escapeVariantHtml(w.name) + '</option>';
        });
        let html = '';
        cols.forEach(function (col) {
            let opts = '<option value="">— ' + escapeVariantHtml(col.name) + ' —</option>';
            (col.values || []).forEach(function (v) {
                opts += '<option value="' + v.id + '">' + escapeVariantHtml(v.label) + '</option>';
            });
            html += '<td class="px-3 py-2 align-top"><select data-variant-attr-select="1" name="variants[' + idx + '][attrs][' + col.id + ']" class="block w-full min-w-[8rem] rounded-lg border-slate-200 text-xs font-semibold text-slate-800">' + opts + '</select></td>';
        });
        html += '<td class="px-3 py-2 align-top"><input type="number" step="0.01" min="0" name="variants[' + idx + '][price]" value="' + defPrice + '" required class="block w-24 rounded-lg border-slate-200 text-xs font-mono font-bold"></td>';
        if (window.wholesalePricingEnabled) {
            const wholesaleEl = document.getElementById('wholesale_selling_price');
            const defWholesale = wholesaleEl && wholesaleEl.value !== '' ? wholesaleEl.value : '';
            html += '<td class="px-3 py-2 align-top"><input type="number" step="0.01" min="0" name="variants[' + idx + '][wholesale_price]" value="' + defWholesale + '" placeholder="0.00" class="block w-24 rounded-lg border-slate-200 text-xs font-mono font-bold"></td>';
        }
        html += '<td class="px-3 py-2 align-top"><input type="number" step="0.01" min="0" name="variants[' + idx + '][cost]" value="' + defCost + '" required class="block w-24 rounded-lg border-slate-200 text-xs font-mono font-bold"></td>';
        html += '<td class="px-3 py-2 align-top"><input type="number" step="1" min="0" name="variants[' + idx + '][stock_quantity]" value="0" class="block w-20 rounded-lg border-slate-200 text-xs font-mono font-bold" data-variant-stock-input="1"><p class="mt-1 text-[11px] text-indigo-700 font-semibold variant-base-qty-preview">Base qty: 0</p></td>';
        html += '<td class="px-3 py-2 align-top"><select name="variants[' + idx + '][warehouse_id]" class="block w-full min-w-[8rem] rounded-lg border-slate-200 text-xs font-semibold text-slate-800">' + whOpts + '</select></td>';
        html += '<td class="px-2 py-2 align-top text-center"><button type="button" class="text-rose-500 hover:text-rose-700 p-1 transition-colors cursor-pointer" title="Remove row" aria-label="Remove row"><i class="fas fa-trash-can text-xs"></i></button></td>';
        const tr = document.createElement('tr');
        tr.innerHTML = html;
        tr.dataset.variantRow = '1';
        const rm = tr.querySelector('button');
        if (rm) rm.addEventListener('click', function () { tr.remove(); });
        tr.querySelectorAll('[data-variant-attr-select="1"], [data-variant-stock-input="1"]').forEach(function (el) {
            el.addEventListener('change', function () { refreshVariantBaseQtyPreview(tr); });
            el.addEventListener('input', function () { refreshVariantBaseQtyPreview(tr); });
        });
        refreshVariantBaseQtyPreview(tr);
        tbody.appendChild(tr);
    }

    function unitQtyForSelection(colId, valueId) {
        const cid = parseInt(colId, 10);
        const vid = parseInt(valueId, 10);
        if (isNaN(cid) || isNaN(vid)) return 1;
        const col = (variantAttrColumns || []).find(function (c) { return parseInt(c.id, 10) === cid; });
        if (!col) return 1;
        const val = (col.values || []).find(function (v) { return parseInt(v.id, 10) === vid; });
        if (!val) return 1;
        const q = parseFloat(val.unit_quantity);
        return isNaN(q) || q <= 0 ? 1 : q;
    }

    function refreshVariantBaseQtyPreview(tr) {
        if (!tr) return;
        const stockInput = tr.querySelector('[data-variant-stock-input="1"]');
        const preview = tr.querySelector('.variant-base-qty-preview');
        if (!stockInput || !preview) return;
        const entered = Math.max(0, parseFloat(stockInput.value) || 0);
        let multiplier = 1;
        tr.querySelectorAll('[data-variant-attr-select="1"]').forEach(function (sel) {
            const name = sel.getAttribute('name') || '';
            const m = name.match(/\[attrs\]\[(\d+)\]/);
            if (!m) return;
            multiplier *= unitQtyForSelection(m[1], sel.value);
        });
        const base = entered * Math.max(1, multiplier);
        preview.textContent = 'Base qty: ' + Math.round(base) + ' (x' + Number(multiplier.toFixed(4)).toString() + ')';
    }

    const btnAddVariant = document.getElementById('btn_add_variant_row');
    if (btnAddVariant) {
        btnAddVariant.addEventListener('click', function () { addProductVariantRow(); });
    }

    function updateUnitSerialsInputs() {
        if (productType && productType.value === 'variable') {
            if (unitSerialsWrapper) unitSerialsWrapper.classList.add('hidden');
            if (serialNumbersContainer) serialNumbersContainer.innerHTML = '';
            return;
        }
        if (productType && (productType.value === 'service' || productType.value === 'composite')) {
            if (unitSerialsWrapper) unitSerialsWrapper.classList.add('hidden');
            if (serialNumbersContainer) serialNumbersContainer.innerHTML = '';
            return;
        }
        if (trackInventory && !trackInventory.checked) {
            if (unitSerialsWrapper) unitSerialsWrapper.classList.add('hidden');
            if (serialNumbersContainer) serialNumbersContainer.innerHTML = '';
            return;
        }
        const qty = Math.max(0, parseInt(stockQuantity && stockQuantity.value ? stockQuantity.value : 0, 10) || 0);
        const isBatchProduct = trackBatch && trackBatch.checked;
        let batchNote = document.getElementById('stock_quantity_batch_note');
        if (batchNote) batchNote.classList.toggle('hidden', !isBatchProduct);

        if (!unitSerialsWrapper || !serialNumbersContainer) return;
        if (qty < 1) {
            unitSerialsWrapper.classList.add('hidden');
            serialNumbersContainer.innerHTML = '';
            return;
        }
        unitSerialsWrapper.classList.remove('hidden');
        serialNumbersContainer.innerHTML = '';
        const labelText = isBatchProduct
            ? 'Unit %d (under Batch)'
            : 'Unit %d (optional IMEI)';
        for (let i = 0; i < qty; i++) {
            const label = document.createElement('label');
            label.className = 'block text-3xs font-bold uppercase tracking-wider text-slate-500 mb-1';
            label.textContent = labelText.replace('%d', String(i + 1));
            const input = document.createElement('input');
            input.type = 'text';
            input.name = 'serial_numbers[]';
            input.placeholder = 'SN or IMEI (optional)';
            input.className = 'block w-full py-1.5 px-2.5 rounded-lg border border-slate-200 bg-white text-xs font-mono font-bold text-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500';
            if (oldSerials && oldSerials[i]) input.value = oldSerials[i];
            const div = document.createElement('div');
            div.className = 'p-2 rounded-lg bg-white/70 border border-slate-200/80';
            div.appendChild(label);
            div.appendChild(input);
            serialNumbersContainer.appendChild(div);
        }
    }

    // FIFO/LIFO: Track Batch/Expiry required; Require Batch on Purchase and Require Batch on Sale required.
    const requireBatchOnPurchase = document.getElementById('require_batch_on_purchase');
    const requireBatchOnSale = document.getElementById('require_batch_on_sale');
    const requireBatchHint = document.getElementById('require_batch_hint');
    if (trackBatch && batchTrackingSection && inventoryMethod) {
        function isFifoOrLifo() { return inventoryMethod.value === 'fifo' || inventoryMethod.value === 'lifo'; }
        function applyRequireBatchForFifoLifo() {
            if (isFifoOrLifo()) {
                if (requireBatchOnPurchase) requireBatchOnPurchase.checked = true;
                if (requireBatchOnSale) requireBatchOnSale.checked = true;
            }
        }
        function updateBatchRequirement() {
            const method = inventoryMethod.value;
            const hint = document.getElementById('inventory_method_batch_hint');
            if (method === 'fifo' || method === 'lifo') {
                trackBatch.checked = true;
                batchTrackingSection.style.display = 'block';
                if (hint) hint.style.display = 'block';
                applyRequireBatchForFifoLifo();
            } else {
                if (hint) hint.style.display = 'none';
            }
            if (requireBatchHint) requireBatchHint.style.display = 'block';
        }
        inventoryMethod.addEventListener('change', function() {
            updateBatchRequirement();
        });
        trackBatch.addEventListener('change', function() {
            if (this.checked) {
                batchTrackingSection.style.display = 'block';
                if (isFifoOrLifo()) applyRequireBatchForFifoLifo();
            } else {
                if (isFifoOrLifo()) {
                    this.checked = true;
                    batchTrackingSection.style.display = 'block';
                    applyRequireBatchForFifoLifo();
                } else {
                    batchTrackingSection.style.display = 'none';
                }
            }
            updateUnitSerialsInputs();
        });
        if (requireBatchOnPurchase) requireBatchOnPurchase.addEventListener('change', function() {
            if (isFifoOrLifo() && !this.checked) this.checked = true;
        });
        if (requireBatchOnSale) requireBatchOnSale.addEventListener('change', function() {
            if (isFifoOrLifo() && !this.checked) this.checked = true;
        });
        if (trackBatch.checked) batchTrackingSection.style.display = 'block';
        updateBatchRequirement();
        applyRequireBatchForFifoLifo();
    }

    const trackMfgDate = document.getElementById('track_manufacturing_date');
    const mfgTrackingFields = document.getElementById('mfg_tracking_fields');
    if (trackMfgDate && mfgTrackingFields) {
        function toggleMfgFields() {
            mfgTrackingFields.style.display = trackMfgDate.checked ? 'grid' : 'none';
        }
        trackMfgDate.addEventListener('change', toggleMfgFields);
        toggleMfgFields();
    }

    const trackExpiryDate = document.getElementById('track_expiry_date');
    const expiryTrackingFields = document.getElementById('expiry_tracking_fields');
    if (trackExpiryDate && expiryTrackingFields) {
        function toggleExpiryFields() {
            expiryTrackingFields.style.display = trackExpiryDate.checked ? 'grid' : 'none';
        }
        trackExpiryDate.addEventListener('change', toggleExpiryFields);
        toggleExpiryFields();
    }
    
    // --- UX Enhancements: Live Profit & Margin Indicator ---
    const costInput = document.getElementById('cost_price');
    const sellingInput = document.getElementById('selling_price');
    const profitEl = document.getElementById('preview_gross_profit');
    const marginEl = document.getElementById('preview_margin_pct');
    const markupEl = document.getElementById('preview_markup_pct');
    const badgeEl = document.getElementById('preview_margin_badge');

    function calculateFinancialMetrics() {
        const cost = parseFloat(costInput?.value) || 0;
        const selling = parseFloat(sellingInput?.value) || 0;
        const profit = selling - cost;
        const marginPct = selling > 0 ? (profit / selling) * 100 : 0;
        const markupPct = cost > 0 ? (profit / cost) * 100 : 0;

        if (profitEl) {
            profitEl.textContent = (profit < 0 ? '-৳ ' : '৳ ') + Math.abs(profit).toFixed(2);
            profitEl.className = 'text-sm font-black font-mono ' + (profit > 0 ? 'text-emerald-600' : (profit < 0 ? 'text-rose-600' : 'text-slate-800'));
        }
        if (marginEl) {
            marginEl.textContent = marginPct.toFixed(1) + '%';
            marginEl.className = 'text-sm font-black font-mono ' + (marginPct > 15 ? 'text-emerald-600' : (marginPct < 0 ? 'text-rose-600' : 'text-amber-600'));
        }
        if (markupEl) {
            markupEl.textContent = markupPct.toFixed(1) + '%';
        }
        if (badgeEl) {
            if (selling === 0 && cost === 0) {
                badgeEl.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-700';
                badgeEl.innerHTML = '<i class="fas fa-chart-line text-3xs"></i><span>Ready</span>';
            } else if (profit < 0) {
                badgeEl.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200';
                badgeEl.innerHTML = '<i class="fas fa-triangle-exclamation text-3xs"></i><span>Loss Warning</span>';
            } else if (marginPct >= 20) {
                badgeEl.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200';
                badgeEl.innerHTML = '<i class="fas fa-circle-check text-3xs"></i><span>Healthy Margin</span>';
            } else {
                badgeEl.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200';
                badgeEl.innerHTML = '<i class="fas fa-info-circle text-3xs"></i><span>Low Margin</span>';
            }
        }
    }
    costInput?.addEventListener('input', calculateFinancialMetrics);
    sellingInput?.addEventListener('input', calculateFinancialMetrics);
    calculateFinancialMetrics();

    // --- UX Enhancements: Live Product Preview Card in Sidebar ---
    const nameInput = document.getElementById('name');
    const skuInput = document.getElementById('sku');
    const barcodeInput = document.getElementById('barcode');
    const categorySelect = document.getElementById('category_id');
    const brandSelect = document.getElementById('brand_id');
    const previewName = document.getElementById('preview_name_text');
    const previewBrand = document.getElementById('preview_brand_text');
    const previewCategory = document.getElementById('preview_category_badge');
    const previewPrice = document.getElementById('preview_card_price');
    const previewStock = document.getElementById('preview_card_stock');
    const previewSku = document.getElementById('preview_card_sku');
    const previewBarcode = document.getElementById('preview_card_barcode');
    const previewTypePill = document.getElementById('preview_type_pill');

    function updateLivePreview() {
        if (previewName) previewName.textContent = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : 'Untitled Product';
        if (previewBrand) {
            const brandText = brandSelect && brandSelect.selectedIndex > 0 ? brandSelect.options[brandSelect.selectedIndex].text : 'No Brand';
            previewBrand.textContent = brandText;
        }
        if (previewCategory) {
            const catText = categorySelect && categorySelect.selectedIndex > 0 ? categorySelect.options[categorySelect.selectedIndex].text : 'Uncategorized';
            previewCategory.textContent = catText;
        }
        if (previewPrice) {
            const price = parseFloat(sellingInput?.value) || 0;
            previewPrice.textContent = '৳ ' + price.toFixed(2);
        }
        if (previewSku) previewSku.textContent = 'SKU: ' + ((skuInput && skuInput.value.trim()) ? skuInput.value.trim() : '—');
        if (previewBarcode) previewBarcode.textContent = 'Barcode: ' + ((barcodeInput && barcodeInput.value.trim()) ? barcodeInput.value.trim() : '—');
        if (previewTypePill && productType) {
            previewTypePill.textContent = productType.value.toUpperCase();
        }
        if (previewStock) {
            const type = productType ? productType.value : 'simple';
            if (type === 'service') {
                previewStock.textContent = 'Service (No stock)';
            } else if (type === 'variable') {
                previewStock.textContent = 'Multi-variant Matrix';
            } else {
                const qty = parseInt(stockQuantity?.value, 10) || 0;
                const unit = document.getElementById('unit')?.value || 'pcs';
                previewStock.textContent = qty + ' ' + unit + ' starting';
            }
        }
    }

    [nameInput, skuInput, barcodeInput, sellingInput].forEach(function(el) {
        el?.addEventListener('input', updateLivePreview);
    });
    [categorySelect, brandSelect, document.getElementById('unit')].forEach(function(el) {
        el?.addEventListener('change', updateLivePreview);
    });

    function updateProductSpecificationVisibility(type) {
        if (!productSpecificationsCard) return;

        const isVariable = type === 'variable';
        productSpecificationsCard.classList.toggle('hidden', !isVariable);
        productSpecificationsCard.querySelectorAll('input, select, textarea').forEach(function (field) {
            field.disabled = !isVariable;
        });
    }

    function updateProductTypeHelp() {
        const type = productType.value;
        updateProductSpecificationVisibility(type);
        const helpTexts = {
            'simple': 'Simple product with fixed price and stock',
            'variable': 'Choose variant types (e.g. Size), then add rows: pick values (18″, 12″…), price, cost, and stock.',
            'composite': 'Bundle or kit containing multiple products',
            'service': 'Service product (no physical inventory)'
        };
        if (productTypeHelp) {
            productTypeHelp.textContent = helpTexts[type] || '';
        }

        const variableCard = document.getElementById('variable_variants_card');
        const stockHint = document.getElementById('stock_quantity_hint');
        
        // Handle service products
        const unitSerialsWrap = document.getElementById('unit_serials_wrapper');
        if (type === 'service') {
            document.querySelectorAll('.variant-attr-cb').forEach(function (cb) { cb.checked = false; });
            if (variableCard) {
                variableCard.classList.add('hidden');
                const tb = document.getElementById('product_variant_rows');
                if (tb) tb.innerHTML = '';
                variantRowIndex = 0;
            }
            if (trackInventory) trackInventory.checked = false;
            if (manageStock) manageStock.checked = false;
            if (stockQuantity) {
                stockQuantity.closest('div').style.display = 'none';
                stockQuantity.disabled = false;
            }
            if (minStockLevel) minStockLevel.closest('div').style.display = 'none';
            if (inventoryMethod) inventoryMethod.closest('div').style.display = 'none';
            if (unitSerialsWrap) unitSerialsWrap.classList.add('hidden');
            if (stockHint) stockHint.innerHTML = defaultStockQtyHintHtml;
        } else if (type === 'variable') {
            if (variableCard) variableCard.classList.remove('hidden');
            if (unitFieldWrapper) unitFieldWrapper.style.display = 'none';
            if (stockQuantity) {
                stockQuantity.closest('div').style.display = 'block';
                stockQuantity.value = '0';
                stockQuantity.disabled = true;
            }
            if (minStockLevel) minStockLevel.closest('div').style.display = 'block';
            if (inventoryMethod) inventoryMethod.closest('div').style.display = 'block';
            if (stockHint) {
                stockHint.textContent = 'For variable products, stock is entered per variant in the table below.';
            }
            onVariantAttributeSelectionChange();
            updateUnitSerialsInputs();
        } else {
            document.querySelectorAll('.variant-attr-cb').forEach(function (cb) { cb.checked = false; });
            if (variableCard) {
                variableCard.classList.add('hidden');
                const tb = document.getElementById('product_variant_rows');
                if (tb) tb.innerHTML = '';
                variantRowIndex = 0;
            }
            if (unitFieldWrapper) unitFieldWrapper.style.display = 'block';
            if (stockQuantity) {
                stockQuantity.closest('div').style.display = 'block';
                stockQuantity.disabled = false;
            }
            if (minStockLevel) minStockLevel.closest('div').style.display = 'block';
            if (inventoryMethod) inventoryMethod.closest('div').style.display = 'block';
            if (stockHint) stockHint.innerHTML = defaultStockQtyHintHtml;
            updateUnitSerialsInputs();
        }
        updateLivePreview();
    }
    
    if (productType) {
        productType.addEventListener('change', updateProductTypeHelp);
        updateProductTypeHelp();
    }

    document.querySelectorAll('.variant-attr-cb').forEach(function (cb) {
        cb.addEventListener('change', onVariantAttributeSelectionChange);
    });
    if (productType && productType.value === 'variable' && document.getElementById('variant_table_header_row')) {
        onVariantAttributeSelectionChange();
    }

    if (stockQuantity) {
        bindQuantityInputClamp(stockQuantity, function () {
            return maxQtyPerAdd;
        }, {
            integerOnly: true,
            onClamp: function () {
                updateUnitSerialsInputs();
                updateLivePreview();
            }
        });
        stockQuantity.addEventListener('input', updateLivePreview);
    }

    updateLivePreview();
});
</script>

@include('products.partials._image_upload_script')

<style>
/* Robust Scoped Grid Layout (CSP & Fallback safe) */
.erp-workspace-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
    align-items: start;
}
@media (min-width: 1024px) {
    .erp-workspace-grid {
        grid-template-columns: minmax(0, 8fr) minmax(0, 4fr);
        gap: 1.5rem;
    }
}
@media (min-width: 1280px) {
    .erp-workspace-grid {
        grid-template-columns: minmax(0, 8.2fr) minmax(0, 3.8fr);
        gap: 1.75rem;
    }
}
.erp-main-col {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    min-width: 0;
}
.erp-sidebar-col {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    min-width: 0;
}
.erp-card {
    background-color: #ffffff;
    border-radius: 1rem;
    border: 1px solid rgba(226, 232, 240, 0.9);
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
    overflow: hidden;
    transition: all 0.2s ease-in-out;
}
.erp-card-header {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #f1f5f9;
    background-color: rgba(248, 250, 252, 0.6);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.erp-card-body {
    padding: 1.5rem;
}

/* Ergonomic Enterprise Toggle Switches */
.erp-toggle {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
    flex-shrink: 0;
}
.erp-toggle input {
    opacity: 0;
    width: 0;
    height: 0;
}
.erp-toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #cbd5e1;
    transition: .25s cubic-bezier(0.16, 1, 0.3, 1);
    border-radius: 24px;
}
.erp-toggle-slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .25s cubic-bezier(0.16, 1, 0.3, 1);
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,0.25);
}
.erp-toggle input:checked + .erp-toggle-slider {
    background-color: #f97316;
}
.erp-toggle input:checked + .erp-toggle-slider.toggle-emerald {
    background-color: #10b981;
}
.erp-toggle input:checked + .erp-toggle-slider.toggle-blue {
    background-color: #2563eb;
}
.erp-toggle input:checked + .erp-toggle-slider.toggle-purple {
    background-color: #9333ea;
}
.erp-toggle input:checked + .erp-toggle-slider.toggle-indigo {
    background-color: #4f46e5;
}
.erp-toggle input:checked + .erp-toggle-slider:before {
    transform: translateX(20px);
}

/* Ergonomic Enterprise Input Groups (100% immune to padding collisions) */
.erp-input-group {
    display: flex;
    align-items: stretch;
    border: 1px solid #cbd5e1;
    border-radius: 0.75rem;
    overflow: hidden;
    background-color: #ffffff;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.erp-input-group:focus-within {
    border-color: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
}
.erp-input-group-addon {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 0.85rem;
    background-color: #f1f5f9;
    color: #475569;
    font-weight: 700;
    font-size: 0.8125rem;
    border-right: 1px solid #e2e8f0;
    user-select: none;
}
input.erp-input-group-field:not([type="checkbox"]):not([type="radio"]) {
    border: none !important;
    outline: none !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    width: 100%;
    font-weight: 700;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.875rem;
    color: #0f172a;
    background-color: #ffffff;
    padding: 8px 12px !important;
}

@keyframes slideIn {
    from {
        transform: translateY(-8px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}
.animate-slide-in {
    animation: slideIn 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
</style>
@endsection
