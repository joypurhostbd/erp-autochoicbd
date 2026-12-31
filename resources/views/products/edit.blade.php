@extends('layouts.app')

@section('title', 'Edit Product')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-box text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Edit Product</h1>
                    <p class="text-sm text-gray-600 mt-1">Update product information</p>
                </div>
            </div>
            <a href="{{ route('products.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Products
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

    <form action="{{ route('products.update', $product->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6" id="product-edit-form">
        @csrf
        @method('PUT')
        {{-- Critical checkboxes sent first so they are never dropped by max_input_vars when there are many batches --}}
        @php
            $init_active = session()->hasOldInput('is_active') ? (bool) old('is_active') : $product->is_active;
            $init_track = session()->hasOldInput('track_inventory') ? (bool) old('track_inventory') : $product->track_inventory;
            $init_manage = session()->hasOldInput('manage_stock') ? (bool) old('manage_stock') : ($product->manage_stock ?? true);
        @endphp
        <input type="hidden" name="is_active" id="early_is_active" value="{{ $init_active ? '1' : '0' }}">
        <input type="hidden" name="track_inventory" id="early_track_inventory" value="{{ $init_track ? '1' : '0' }}">
        <input type="hidden" name="manage_stock" id="early_manage_stock" value="{{ $init_manage ? '1' : '0' }}">

        <!-- Basic Information Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-box text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Basic Information</h2>
                    <p class="text-sm text-gray-600">Product name, SKU, category, and type</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Product Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('name') border-red-500 @enderror"
                        placeholder="Enter product name">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="sku" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-barcode mr-1 text-gray-400"></i>SKU <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="sku" id="sku" value="{{ old('sku', $product->sku) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition font-mono @error('sku') border-red-500 @enderror"
                        placeholder="Enter SKU">
                    @error('sku')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="barcode" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-qrcode mr-1 text-gray-400"></i>Barcode
                    </label>
                    <input type="text" name="barcode" id="barcode" value="{{ old('barcode', $product->barcode) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition font-mono @error('barcode') border-red-500 @enderror"
                        placeholder="Enter barcode (optional)">
                    @error('barcode')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="category_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-folder mr-1 text-gray-400"></i>Category
                    </label>
                    <select name="category_id" id="category_id"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('category_id') border-red-500 @enderror">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="brand_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-certificate mr-1 text-gray-400"></i>Brand
                    </label>
                    <select name="brand_id" id="brand_id"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('brand_id') border-red-500 @enderror">
                        <option value="">Select Brand</option>
                        @php
                            $selectedBrandId = (string) old('brand_id', $product->brand_id ?? '');
                        @endphp
                        @foreach(($brands ?? []) as $brand)
                            <option value="{{ $brand->id }}" {{ $selectedBrandId === (string) $brand->id ? 'selected' : '' }}>
                                {{ $brand->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">
                        Select a brand from the list. You can manage brands from the Brands menu.
                    </p>
                    @error('brand_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="product_type" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-cube mr-1 text-gray-400"></i>Product Type <span class="text-red-500">*</span>
                    </label>
                    <select name="product_type" id="product_type" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('product_type') border-red-500 @enderror">
                        @php
                            $currentType = old('product_type', $product->product_type ?? ($product->is_variable ? 'variable' : ($product->is_composite ? 'composite' : ($product->is_service ? 'service' : 'simple'))));
                        @endphp
                        <option value="simple" {{ $currentType == 'simple' ? 'selected' : '' }}>Simple Product</option>
                        <option value="variable" {{ $currentType == 'variable' ? 'selected' : '' }}>Variable Product (with variants)</option>
                        <option value="composite" {{ $currentType == 'composite' ? 'selected' : '' }}>Composite Product (Bundle/Kit)</option>
                        <option value="service" {{ $currentType == 'service' ? 'selected' : '' }}>Service Product</option>
                    </select>
                    @error('product_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500">
                        <span id="product_type_help">Simple product with fixed price and stock</span>
                    </p>
                </div>

                <div>
                    <label for="warranty" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-shield-alt mr-1 text-gray-400"></i>Product Warranty
                    </label>
                    <input type="text" name="warranty" id="warranty" value="{{ old('warranty', $product->warranty) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('warranty') border-red-500 @enderror"
                        placeholder="e.g. 1 Year, 2 Years, 6 Months">
                    <p class="mt-1 text-xs text-gray-500">Warranty period or terms for returns</p>
                    @error('warranty')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="custom_field" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-edit mr-1 text-gray-400"></i>Custom Field
                    </label>
                    <input type="text" name="custom_field" id="custom_field" value="{{ old('custom_field', $product->custom_field) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('custom_field') border-red-500 @enderror"
                        placeholder="e.g. abc 123, Model No, Custom Code">
                    <p class="mt-1 text-xs text-gray-500">Shown in Purchase, POS, Sales &amp; Invoices (auto-hidden if left blank)</p>
                    @error('custom_field')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        @if(($productAttributes ?? collect())->isNotEmpty())
        <!-- Product Specification Attributes Card -->
        <div id="product_specifications_card" class="{{ ($currentType ?? 'simple') === 'variable' ? '' : 'hidden' }} bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-violet-500 to-purple-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-list-alt text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Product Specifications</h2>
                    <p class="text-sm text-gray-600">Specifications for this Variable Product; Select options are configured as variants</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach($productAttributes as $productAttribute)
                    <div>
                        <label for="product_attribute_{{ $productAttribute->id }}" class="block text-sm font-medium text-gray-700 mb-2">
                            {{ $productAttribute->name }}
                            <span class="text-xs font-normal text-gray-400">({{ ucfirst($productAttribute->type) }})</span>
                            @if($productAttribute->is_required)
                                <span class="text-red-500">*</span>
                            @endif
                        </label>

                        @if($productAttribute->type === \App\Models\ProductAttribute::TYPE_IMAGE)
                            @php $currentAttributeImage = $productAttributeValues[$productAttribute->id] ?? ''; @endphp
                            @if($currentAttributeImage)
                                <img src="{{ url('/storage/' . $currentAttributeImage) }}" alt="{{ $productAttribute->name }}" class="mb-3 h-20 w-20 rounded-lg border border-gray-200 object-cover">
                            @endif
                            <input type="file"
                                name="attribute_images[{{ $productAttribute->id }}]"
                                id="product_attribute_{{ $productAttribute->id }}"
                                accept="image/jpeg,image/png,image/webp,image/gif"
                                @if($productAttribute->is_required && !$currentAttributeImage) required @endif
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('attribute_images.' . $productAttribute->id) border-red-500 @enderror">
                            @if($currentAttributeImage && !$productAttribute->is_required)
                                <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-600">
                                    <input type="checkbox" name="remove_attribute_images[{{ $productAttribute->id }}]" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                    Remove current image
                                </label>
                            @endif
                            @error('attribute_images.' . $productAttribute->id)
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        @else
                            <input
                                type="{{ $productAttribute->type === \App\Models\ProductAttribute::TYPE_NUMBER ? 'number' : 'text' }}"
                                name="attribute_values[{{ $productAttribute->id }}]"
                                id="product_attribute_{{ $productAttribute->id }}"
                                value="{{ old('attribute_values.' . $productAttribute->id, $productAttributeValues[$productAttribute->id] ?? '') }}"
                                @if($productAttribute->type === \App\Models\ProductAttribute::TYPE_NUMBER) step="any" @endif
                                @if($productAttribute->type === \App\Models\ProductAttribute::TYPE_COLOR) pattern="#[0-9A-Fa-f]{6}" placeholder="#RRGGBB" @else maxlength="255" placeholder="Enter {{ $productAttribute->name }}" @endif
                                @if($productAttribute->is_required) required @endif
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('attribute_values.' . $productAttribute->id) border-red-500 @enderror">
                            @error('attribute_values.' . $productAttribute->id)
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        @endif

                        @error('remove_attribute_images.' . $productAttribute->id)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Pricing & Inventory Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-dollar-sign text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Pricing & Inventory</h2>
                    <p class="text-sm text-gray-600">Cost, selling price, stock, and inventory settings</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="cost_price" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i>Cost Price (BDT) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" name="cost_price" id="cost_price" value="{{ old('cost_price', $product->cost_price) }}" required min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('cost_price') border-red-500 @enderror"
                        placeholder="0.00">
                    @error('cost_price')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="selling_price" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Selling Price (BDT) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" name="selling_price" id="selling_price" value="{{ old('selling_price', $product->selling_price) }}" required min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('selling_price') border-red-500 @enderror"
                        placeholder="0.00">
                    @error('selling_price')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @php
                    $wholesalePricingEnabled = (bool) \App\Modules\Settings\Models\Setting::getValue('enable_wholesale_pricing', false);
                @endphp
                @if($wholesalePricingEnabled)
                <div>
                    <label for="wholesale_selling_price" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-boxes-stacked mr-1 text-gray-400"></i>Wholesale Selling Price (BDT)
                    </label>
                    <input type="number" step="0.01" min="0" name="wholesale_selling_price" id="wholesale_selling_price" value="{{ old('wholesale_selling_price', $product->wholesale_selling_price) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('wholesale_selling_price') border-red-500 @enderror"
                        placeholder="0.00">
                    <p class="mt-1 text-xs text-gray-500">Auto-applied in Sales Orders when Wholesale channel is selected (leave blank or 0 for retail price fallback).</p>
                    @error('wholesale_selling_price')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                @endif

                <div>
                    <label for="unit" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-ruler mr-1 text-gray-400"></i>Unit
                    </label>
                    <select name="unit" id="unit"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="pcs" {{ old('unit', $product->unit) == 'pcs' ? 'selected' : '' }}>Pieces</option>
                        <option value="kg" {{ old('unit', $product->unit) == 'kg' ? 'selected' : '' }}>Kilograms</option>
                        <option value="g" {{ old('unit', $product->unit) == 'g' ? 'selected' : '' }}>Grams</option>
                        <option value="l" {{ old('unit', $product->unit) == 'l' ? 'selected' : '' }}>Liters</option>
                        <option value="ml" {{ old('unit', $product->unit) == 'ml' ? 'selected' : '' }}>Milliliters</option>
                        <option value="m" {{ old('unit', $product->unit) == 'm' ? 'selected' : '' }}>Meters</option>
                        <option value="cm" {{ old('unit', $product->unit) == 'cm' ? 'selected' : '' }}>Centimeters</option>
                        <option value="box" {{ old('unit', $product->unit) == 'box' ? 'selected' : '' }}>Box</option>
                        <option value="pack" {{ old('unit', $product->unit) == 'pack' ? 'selected' : '' }}>Pack</option>
                    </select>
                </div>

                <div>
                    <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-warehouse mr-1 text-gray-400"></i>Warehouse
                    </label>
                    <select name="warehouse_id" id="warehouse_id"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('warehouse_id') border-red-500 @enderror">
                        <option value="">Select Warehouse</option>
                        @php $editWarehouseId = old('warehouse_id') !== null && old('warehouse_id') !== '' ? (int) old('warehouse_id') : ($selectedWarehouseId !== null ? (int) $selectedWarehouseId : null); @endphp
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" 
                                {{ $editWarehouseId !== null && $editWarehouseId === (int) $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Select warehouse for stock adjustment (if applicable)</p>
                    @error('warehouse_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @php
                    $maxQtyPerAdd = config('app.max_quantity_per_add', 1000);
                    $currentStockNum = (float) ($currentStockFromLedger ?? 0);
                    $maxStockQuantity = $currentStockNum + $maxQtyPerAdd;
                @endphp
                <div>
                    <label for="stock_quantity" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-boxes mr-1 text-gray-400"></i>Stock Quantity
                    </label>
                    <input type="number" step="0.01" name="stock_quantity" id="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity) }}" min="0" max="{{ $maxStockQuantity }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('stock_quantity') border-red-500 @enderror"
                        placeholder="0.00" data-current-stock="{{ $currentStockNum }}" data-max-add="{{ $maxQtyPerAdd }}">
                    <p class="mt-1 text-xs text-gray-500" id="stock_quantity_hint">You can add up to {{ $maxQtyPerAdd }} units at a time. Actual stock is from stock ledger; adjust here to create an adjustment. When quantity is 1 or more, a Serial / IMEI field is shown for each unit. <span id="stock_quantity_batch_note" class="hidden text-indigo-600">For batch products (FIFO/LIFO), serials are stored per unit under the batch.</span></p>
                    @error('stock_quantity')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="min_stock_level" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-exclamation-triangle mr-1 text-gray-400"></i>Min Stock Level
                    </label>
                    <input type="number" step="0.01" name="min_stock_level" id="min_stock_level" value="{{ old('min_stock_level', $product->min_stock_level) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('min_stock_level') border-red-500 @enderror"
                        placeholder="0.00">
                    <p class="mt-1 text-xs text-gray-500">Alert when stock falls below this level</p>
                    @error('min_stock_level')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div id="unit_serials_wrapper" class="hidden md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-fingerprint mr-1 text-gray-400"></i>Serial / IMEI per unit
                    </label>
                    <p class="text-xs text-gray-600 mb-3" id="unit_serials_hint">Optional: enter a serial or IMEI per unit. Leave blank to auto-generate on save. <span id="serial_section_batch_note" class="hidden text-indigo-600">For batch products (FIFO/LIFO), serials are stored per unit under the batch.</span></p>
                    <div id="serial_numbers_container" class="space-y-2 max-h-96 overflow-y-auto pr-2"></div>
                    @error('serial_numbers')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="inventory_method" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-sort-amount-down mr-1 text-gray-400"></i>Inventory Method
                    </label>
                    <select name="inventory_method" id="inventory_method"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <option value="fifo" {{ old('inventory_method', $product->inventory_method) == 'fifo' ? 'selected' : '' }}>FIFO (First In First Out)</option>
                        <option value="lifo" {{ old('inventory_method', $product->inventory_method) == 'lifo' ? 'selected' : '' }}>LIFO (Last In First Out)</option>
                        <option value="average" {{ old('inventory_method', $product->inventory_method) == 'average' ? 'selected' : '' }}>Average Cost</option>
                    </select>
                    <p class="mt-1 text-xs text-amber-600" id="inventory_method_batch_hint" style="display: none;"><i class="fas fa-info-circle mr-0.5"></i> FIFO/LIFO require Track Batch/Expiry to be enabled.</p>
                </div>
            </div>
        </div>

        <!-- Additional Information Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-info-circle text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Additional Information</h2>
                    <p class="text-sm text-gray-600">Description, image, and product settings</p>
                </div>
            </div>

            <div class="space-y-6">
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-align-left mr-1 text-gray-400"></i>Description
                    </label>
                    <textarea name="description" id="description" rows="4"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('description') border-red-500 @enderror"
                        placeholder="Enter product description (optional)">{{ old('description', $product->description) }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @include('products.partials._image_upload_field', ['product' => $product])

                <div class="flex items-center space-x-6 flex-wrap">
                    <label class="flex items-center">
                        <input type="checkbox" id="cb_is_active" aria-label="Active" {{ (session()->hasOldInput() ? (session()->hasOldInput('is_active') ? (bool) old('is_active') : false) : $product->is_active) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-orange-600 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                        <span class="ml-2 text-sm text-gray-700">
                            <i class="fas fa-check-circle mr-1 text-green-500"></i> Active
                        </span>
                    </label>

                    <label class="flex items-center">
                        <input type="checkbox" id="track_inventory" aria-label="Track Inventory" {{ (session()->hasOldInput() ? (session()->hasOldInput('track_inventory') ? (bool) old('track_inventory') : false) : $product->track_inventory) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-orange-600 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                        <span class="ml-2 text-sm text-gray-700">
                            <i class="fas fa-warehouse mr-1 text-blue-500"></i> Track Inventory
                        </span>
                    </label>

                    <label class="flex items-center">
                        <input type="checkbox" id="manage_stock" aria-label="Manage Stock" {{ (session()->hasOldInput() ? (session()->hasOldInput('manage_stock') ? (bool) old('manage_stock') : false) : ($product->manage_stock ?? true)) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-orange-600 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                        <span class="ml-2 text-sm text-gray-700">
                            <i class="fas fa-boxes mr-1 text-purple-500"></i> Manage Stock
                        </span>
                    </label>

                    <label class="flex items-center">
                        <input type="hidden" name="track_batch" value="0">
                        <input type="checkbox" name="track_batch" value="1" id="track_batch" {{ (session()->hasOldInput() ? (session()->hasOldInput('track_batch') ? (bool) old('track_batch') : false) : ($product->attributes['batch_tracking']['enabled'] ?? false)) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-orange-600 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                        <span class="ml-2 text-sm text-gray-700">
                            <i class="fas fa-layer-group mr-1 text-indigo-500"></i> Track Batch/Expiry
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Batch Tracking: one configuration card per batch (each batch created when product is purchased or initial stock added) -->
        @php
            $batchTracking = $product->attributes['batch_tracking'] ?? [];
        @endphp
        <div id="batch_tracking_section" class="space-y-6" style="display: {{ (!empty($batchTracking['enabled'])) ? 'block' : 'none' }};">
            {{-- Default settings for NEW batches (used when receiving future purchase orders) — keep compact so product update still has these inputs --}}
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-2">Default settings for new batches</h2>
                <p class="text-sm text-gray-500 mb-4">Used when creating batches on future purchase receives. Edit each existing batch in the cards below.</p>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="batch_number_prefix" class="block text-sm font-medium text-gray-700 mb-1">Batch Number Prefix</label>
                        <input type="text" name="batch_number_prefix" id="batch_number_prefix" value="{{ old('batch_number_prefix', $batchTracking['batch_number_prefix'] ?? '') }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" placeholder="e.g., BATCH">
                    </div>
                    <div>
                        <label for="batch_number_format" class="block text-sm font-medium text-gray-700 mb-1">Batch Number Format</label>
                        <select name="batch_number_format" id="batch_number_format" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="sequential" {{ old('batch_number_format', $batchTracking['batch_number_format'] ?? 'sequential') == 'sequential' ? 'selected' : '' }}>Sequential</option>
                            <option value="date" {{ old('batch_number_format', $batchTracking['batch_number_format'] ?? '') == 'date' ? 'selected' : '' }}>Date-based</option>
                            <option value="sku" {{ old('batch_number_format', $batchTracking['batch_number_format'] ?? '') == 'sku' ? 'selected' : '' }}>SKU-based</option>
                            <option value="custom" {{ old('batch_number_format', $batchTracking['batch_number_format'] ?? '') == 'custom' ? 'selected' : '' }}>Custom</option>
                        </select>
                    </div>
                </div>

                <!-- Merged Batch Dates Tracking (Manufacturing & Expiry) -->
                <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-4 mb-4">
                    <div class="pb-2 border-b border-slate-200/60">
                        <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-calendar-check text-indigo-600"></i> Batch Dates Tracking (Manufacturing &amp; Expiry)
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Configure default manufacturing date recording and expiry tracking for future batches.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Manufacturing Date Toggle -->
                        <div class="p-3.5 bg-white rounded-lg border border-gray-200 flex items-start gap-3 shadow-xs">
                            <input type="hidden" name="track_manufacturing_date" value="0">
                            <input type="checkbox" name="track_manufacturing_date" value="1" id="track_manufacturing_date" {{ (session()->hasOldInput() ? (session()->hasOldInput('track_manufacturing_date') ? (bool) old('track_manufacturing_date') : false) : (!empty($batchTracking['track_manufacturing_date']))) ? 'checked' : '' }}
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 mt-0.5">
                            <div>
                                <label for="track_manufacturing_date" class="text-sm font-semibold text-gray-900 cursor-pointer flex items-center gap-1.5">
                                    <i class="fas fa-industry text-indigo-600"></i> Track Manufacturing Date for Batches
                                </label>
                                <p class="text-xs text-gray-500 mt-0.5">Enable manufacturing date recording for new batches.</p>
                            </div>
                        </div>

                        <!-- Expiry Date Toggle -->
                        <div class="p-3.5 bg-white rounded-lg border border-gray-200 flex items-start gap-3 shadow-xs">
                            <input type="hidden" name="track_expiry_date" value="0">
                            <input type="checkbox" name="track_expiry_date" value="1" id="track_expiry_date" {{ (session()->hasOldInput() ? (session()->hasOldInput('track_expiry_date') ? (bool) old('track_expiry_date') : false) : (!empty($batchTracking['track_expiry_date']))) ? 'checked' : '' }}
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 mt-0.5">
                            <div>
                                <label for="track_expiry_date" class="text-sm font-semibold text-gray-900 cursor-pointer flex items-center gap-1.5">
                                    <i class="fas fa-calendar-alt text-indigo-600"></i> Track Expiry Date for Batches
                                </label>
                                <p class="text-xs text-gray-500 mt-0.5">Enable expiry date tracking and shelf-life warning calculations.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Manufacturing Date Fields -->
                    <div id="mfg_tracking_fields" class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-dashed border-gray-200" style="display: none;">
                        <div>
                            <label for="default_manufacturing_date" class="block text-sm font-medium text-gray-700 mb-1">Default Manufacturing Date</label>
                            <input type="date" name="default_manufacturing_date" id="default_manufacturing_date" value="{{ old('default_manufacturing_date', $batchTracking['default_manufacturing_date'] ?? '') }}"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <div class="flex items-center pt-2 md:pt-4">
                            <div>
                                <input type="hidden" name="auto_calculate_expiry" value="0">
                                <label class="flex items-center cursor-pointer">
                                    <input type="checkbox" name="auto_calculate_expiry" value="1" id="auto_calculate_expiry" {{ (session()->hasOldInput() ? (session()->hasOldInput('auto_calculate_expiry') ? (bool) old('auto_calculate_expiry') : false) : (!empty($batchTracking['auto_calculate_expiry']))) ? 'checked' : '' }}
                                        class="rounded border-gray-300 text-orange-600 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                                    <span class="ml-2 text-sm font-medium text-gray-700">
                                        <i class="fas fa-calculator mr-1 text-orange-500"></i> Auto-Calculate Expiry from Mfg Date
                                    </span>
                                </label>
                                <p class="mt-0.5 text-xs text-gray-500 ml-6">Calculates Expiry Date as (Mfg Date + Default Expiry Days)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Expiry Date Fields -->
                    <div id="expiry_tracking_fields" class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-dashed border-gray-200" style="display: none;">
                        <div>
                            <label for="default_expiry_days" class="block text-sm font-medium text-gray-700 mb-1">Default Expiry Days</label>
                            <input type="number" name="default_expiry_days" id="default_expiry_days" value="{{ old('default_expiry_days', $batchTracking['default_expiry_days'] ?? 365) }}" min="1"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="expiry_warning_days" class="block text-sm font-medium text-gray-700 mb-1">Expiry Warning Days</label>
                            <input type="number" name="expiry_warning_days" id="expiry_warning_days" value="{{ old('expiry_warning_days', $batchTracking['expiry_warning_days'] ?? 30) }}" min="1"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="default_expiry_date" class="block text-sm font-medium text-gray-700 mb-1">Default Expiry Date</label>
                            <input type="date" name="default_expiry_date" id="default_expiry_date" value="{{ old('default_expiry_date', $batchTracking['default_expiry_date'] ?? '') }}"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-4">
                    <label class="flex items-center"><input type="checkbox" name="require_batch_on_purchase" value="1" id="require_batch_on_purchase" {{ (session()->hasOldInput() ? (session()->hasOldInput('require_batch_on_purchase') ? (bool) old('require_batch_on_purchase') : false) : ($batchTracking['require_batch_on_purchase'] ?? false)) ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600"> <span class="ml-2 text-sm">Require Batch on Purchase</span></label>
                    <label class="flex items-center"><input type="checkbox" name="require_batch_on_sale" value="1" id="require_batch_on_sale" {{ (session()->hasOldInput() ? (session()->hasOldInput('require_batch_on_sale') ? (bool) old('require_batch_on_sale') : false) : ($batchTracking['require_batch_on_sale'] ?? false)) ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600"> <span class="ml-2 text-sm">Require Batch on Sale</span></label>
                </div>
                <p class="mt-3 text-xs text-amber-600" id="require_batch_hint" style="display: none;"><i class="fas fa-info-circle mr-0.5"></i> With FIFO/LIFO, Require Batch on Purchase and Require Batch on Sale are required.</p>
            </div>

            {{-- One Batch Tracking Configuration card per batch; one section per batch updates all units in that batch --}}
            @if(!empty($batchesForEdit))
                @foreach($batchesForEdit as $row)
                @php
                    $bid = $row['id'];
                    $batchNumber = old('batches.'.$bid.'.batch_number', $row['batch_number']);
                    $batchMfg = old('batches.'.$bid.'.manufacturing_date', $row['manufacturing_date']);
                    $batchExp = old('batches.'.$bid.'.expiry_date', $row['expiry_date']);
                    $batchNotes = old('batches.'.$bid.'.notes', $row['notes']);
                    $batchFormat = old('batches.'.$bid.'.batch_number_format', $row['batch_number_format'] ?? 'sequential');
                    $batchExpiryDays = old('batches.'.$bid.'.default_expiry_days', $row['default_expiry_days'] ?? 365);
                    $batchWarningDays = old('batches.'.$bid.'.expiry_warning_days', $row['expiry_warning_days'] ?? 30);
                    $batchDefaultExp = old('batches.'.$bid.'.default_expiry_date', $row['default_expiry_date'] ?? '');
                    $batchReqPurchase = (bool) old('batches.'.$bid.'.require_batch_on_purchase', $row['require_batch_on_purchase'] ?? false);
                    $batchReqSale = (bool) old('batches.'.$bid.'.require_batch_on_sale', $row['require_batch_on_sale'] ?? false);
                @endphp
                <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
                    <div class="flex items-center space-x-3 mb-4 pb-3 border-b border-gray-200">
                        <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-layer-group text-indigo-600"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Batch Tracking Configuration</h3>
                            <p class="text-xs text-gray-500">Warehouse: {{ $row['warehouse_name'] }} · Qty: {{ $row['quantity'] }}</p>
                        </div>
                    </div>
                    {{-- Batch Number: the batch identifier (from PO receive or product create); editable here --}}
                    <div class="mb-4">
                        <label for="batch_number_{{ $bid }}" class="block text-sm font-medium text-gray-700 mb-1">Batch Number</label>
                        <input type="text" id="batch_number_{{ $bid }}" name="batches[{{ $bid }}][batch_number]" value="{{ $batchNumber }}"
                            class="block w-full max-w-md rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" placeholder="e.g., BATCH-0001">
                        <p class="mt-0.5 text-xs text-gray-500">Batch identifier for this receive; the entire batch quantity is updated together.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Batch Number Format</label>
                            <select name="batches[{{ $bid }}][batch_number_format]" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                                <option value="sequential" {{ $batchFormat == 'sequential' ? 'selected' : '' }}>Sequential</option>
                                <option value="date" {{ $batchFormat == 'date' ? 'selected' : '' }}>Date-based</option>
                                <option value="sku" {{ $batchFormat == 'sku' ? 'selected' : '' }}>SKU-based</option>
                                <option value="custom" {{ $batchFormat == 'custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Default Expiry Days</label>
                            <input type="number" name="batches[{{ $bid }}][default_expiry_days]" value="{{ $batchExpiryDays }}" min="1"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Expiry Warning Days</label>
                            <input type="number" name="batches[{{ $bid }}][expiry_warning_days]" value="{{ $batchWarningDays }}" min="1"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Default Expiry Date</label>
                            <input type="date" name="batches[{{ $bid }}][default_expiry_date]" value="{{ $batchDefaultExp }}"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Manufacturing Date</label>
                            <input type="date" name="batches[{{ $bid }}][manufacturing_date]" value="{{ $batchMfg }}"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Expiry Date</label>
                            <input type="date" name="batches[{{ $bid }}][expiry_date]" value="{{ $batchExp }}"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                            <input type="text" name="batches[{{ $bid }}][notes]" value="{{ $batchNotes }}"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" placeholder="Optional">
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-4">
                        <label class="flex items-center"><input type="checkbox" name="batches[{{ $bid }}][require_batch_on_purchase]" value="1" {{ $batchReqPurchase ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600"> <span class="ml-2 text-sm">Require Batch on Purchase</span></label>
                        <label class="flex items-center"><input type="checkbox" name="batches[{{ $bid }}][require_batch_on_sale]" value="1" {{ $batchReqSale ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600"> <span class="ml-2 text-sm">Require Batch on Sale</span></label>
                    </div>
                </div>
                @endforeach
            @else
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <p class="text-sm text-gray-500">No batches yet. A new Batch Tracking Configuration card is created each time you receive this product via a <a href="{{ route('purchase-orders.index') }}" class="text-orange-600 hover:underline">Purchase Order</a> or add initial stock when creating the product.</p>
            </div>
            @endif
        </div>

        <!-- Action Buttons -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-600">
                    <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                    <span>Fill in all required fields marked with <span class="text-red-500">*</span></span>
                </div>
                <div class="flex items-center space-x-3">
                    <a href="{{ route('products.index') }}" 
                       class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        <i class="fas fa-times mr-2"></i> Cancel
                    </a>
                    <button type="submit" 
                            class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.02] shadow-md">
                        <i class="fas fa-save mr-2"></i> Update Product
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('product-edit-form');
    const productType = document.getElementById('product_type');
    const productTypeHelp = document.getElementById('product_type_help');
    const productSpecificationsCard = document.getElementById('product_specifications_card');
    const trackInventory = document.getElementById('track_inventory');
    const manageStock = document.getElementById('manage_stock');
    const trackBatch = document.getElementById('track_batch');

    // Sync Active, Track Inventory, Manage Stock to early hidden inputs (so they are never dropped when form has many fields)
    function syncCriticalCheckboxes() {
        var cbActive = document.getElementById('cb_is_active');
        var earlyActive = document.getElementById('early_is_active');
        if (cbActive && earlyActive) earlyActive.value = cbActive.checked ? '1' : '0';
        if (trackInventory && document.getElementById('early_track_inventory')) document.getElementById('early_track_inventory').value = trackInventory.checked ? '1' : '0';
        if (manageStock && document.getElementById('early_manage_stock')) document.getElementById('early_manage_stock').value = manageStock.checked ? '1' : '0';
    }
    syncCriticalCheckboxes();
    if (document.getElementById('cb_is_active')) document.getElementById('cb_is_active').addEventListener('change', syncCriticalCheckboxes);
    if (trackInventory) trackInventory.addEventListener('change', syncCriticalCheckboxes);
    if (manageStock) manageStock.addEventListener('change', syncCriticalCheckboxes);
    // On submit: save critical flags via PATCH first (so they always persist), then submit form with params in URL
    if (form) form.addEventListener('submit', function(e) {
        if (form.getAttribute('data-critical-set') === '1') return; // Already set action; let submit proceed
        syncCriticalCheckboxes();
        var fullAction = form.action;
        var base = fullAction.split('?')[0];
        var isActive = document.getElementById('early_is_active') ? document.getElementById('early_is_active').value : '0';
        var trackInv = document.getElementById('early_track_inventory') ? document.getElementById('early_track_inventory').value : '0';
        var manageStk = document.getElementById('early_manage_stock') ? document.getElementById('early_manage_stock').value : '1';
        form.setAttribute('data-critical-set', '1');
        form.action = base + '?critical_is_active=' + encodeURIComponent(isActive) + '&critical_track_inventory=' + encodeURIComponent(trackInv) + '&critical_manage_stock=' + encodeURIComponent(manageStk);
        e.preventDefault();
        var criticalFlagsUrl = base.replace(/\/?$/, '') + '/critical-flags';
        var tokenEl = document.querySelector('input[name="_token"]');
        var token = tokenEl ? tokenEl.value : '';
        var body = new FormData();
        body.append('_token', token);
        body.append('_method', 'PATCH');
        body.append('is_active', isActive);
        body.append('track_inventory', trackInv);
        body.append('manage_stock', manageStk);
        fetch(criticalFlagsUrl, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function() { form.submit(); })
            .catch(function() { form.submit(); });
    });
    const batchTrackingSection = document.getElementById('batch_tracking_section');
    const stockQuantity = document.getElementById('stock_quantity');
    const minStockLevel = document.getElementById('min_stock_level');
    const inventoryMethod = document.getElementById('inventory_method');
    const unitSerialsWrapper = document.getElementById('unit_serials_wrapper');
    const serialNumbersContainer = document.getElementById('serial_numbers_container');
    const existingSerials = @json($product->productSerials->map(fn($s) => ['id' => $s->id, 'serial_number' => $s->serial_number])->values()->all());
    const oldSerials = @json(old('serial_numbers', []));
    const currentStockFromLedger = {{ (float) ($currentStockFromLedger ?? 0) }};
    const maxQtyPerAddEdit = {{ config('app.max_quantity_per_add', 1000) }};
    if (stockQuantity) {
        function enforceMaxAddEdit() {
            var current = parseFloat(stockQuantity.getAttribute('data-current-stock')) || 0;
            var maxAdd = parseFloat(stockQuantity.getAttribute('data-max-add')) || 500;
            var maxTotal = current + maxAdd;
            var v = parseFloat(stockQuantity.value);
            if (!isNaN(v) && v > maxTotal) {
                alert('You can add up to ' + maxAdd + ' units at a time. Current stock: ' + current + '. Enter ' + maxTotal + ' or less.');
                stockQuantity.value = maxTotal;
            }
        }
        stockQuantity.addEventListener('change', enforceMaxAddEdit);
        stockQuantity.addEventListener('input', enforceMaxAddEdit);
    }

    function updateUnitSerialsInputs() {
        if (!unitSerialsWrapper || !serialNumbersContainer) return;
        const type = productType ? productType.value : 'simple';
        if (type === 'service' || type === 'variable' || type === 'composite') {
            unitSerialsWrapper.classList.add('hidden');
            serialNumbersContainer.innerHTML = '';
            return;
        }
        if (trackInventory && !trackInventory.checked) {
            unitSerialsWrapper.classList.add('hidden');
            serialNumbersContainer.innerHTML = '';
            return;
        }
        const qty = Math.max(0, Math.floor(parseFloat(stockQuantity && stockQuantity.value ? stockQuantity.value : 0) || 0));
        const isBatchProduct = trackBatch && trackBatch.checked;
        const batchNote = document.getElementById('stock_quantity_batch_note');
        if (batchNote) batchNote.classList.toggle('hidden', !isBatchProduct);
        const serialBatchNote = document.getElementById('serial_section_batch_note');
        if (serialBatchNote) serialBatchNote.classList.toggle('hidden', !isBatchProduct);
        if (qty < 1) {
            unitSerialsWrapper.classList.add('hidden');
            serialNumbersContainer.innerHTML = '';
            return;
        }
        const rowsToRender = Math.max(qty, existingSerials.length);
        unitSerialsWrapper.classList.remove('hidden');
        serialNumbersContainer.innerHTML = '';
        const labelText = isBatchProduct
            ? 'Unit %d — Serial/IMEI (optional, under Batch)'
            : 'Unit %d (optional – leave blank to auto-generate IMEI)';
        for (let i = 0; i < rowsToRender; i++) {
            const label = document.createElement('label');
            label.className = 'block text-xs text-gray-500 mb-0.5';
            label.textContent = labelText.replace('%d', String(i + 1));
            const input = document.createElement('input');
            input.type = 'text';
            if (i < existingSerials.length) {
                input.name = 'serial_numbers[' + existingSerials[i].id + ']';
                const val = (oldSerials && oldSerials[existingSerials[i].id] !== undefined) ? oldSerials[existingSerials[i].id] : existingSerials[i].serial_number;
                input.value = val || '';
            } else {
                input.name = 'serial_numbers[new_' + (i - existingSerials.length) + ']';
                const newKey = 'new_' + (i - existingSerials.length);
                input.value = (oldSerials && oldSerials[newKey] !== undefined) ? oldSerials[newKey] : '';
            }
            input.placeholder = 'Optional: e.g. SN-001 or IMEI';
            input.className = 'block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm';
            const div = document.createElement('div');
            div.appendChild(label);
            div.appendChild(input);
            serialNumbersContainer.appendChild(div);
        }
    }
    
    function updateProductTypeHelp() {
        const type = productType.value;
        const helpTexts = {
            'simple': 'Simple product with fixed price and stock',
            'variable': 'Product with multiple variants (size, color, etc.)',
            'composite': 'Bundle or kit containing multiple products',
            'service': 'Service product (no physical inventory)'
        };
        if (productTypeHelp) {
            productTypeHelp.textContent = helpTexts[type] || helpTexts['simple'];
        }
    }
    
    function updateFieldStates() {
        const type = productType.value;
        const isService = type === 'service';
        const isVariable = type === 'variable';
        const isComposite = type === 'composite';

        if (productSpecificationsCard) {
            productSpecificationsCard.classList.toggle('hidden', !isVariable);
            productSpecificationsCard.querySelectorAll('input, select, textarea').forEach(function (field) {
                field.disabled = !isVariable;
            });
        }
        
        // Service products don't manage stock
        if (isService) {
            manageStock.checked = false;
            trackInventory.checked = false;
            manageStock.disabled = true;
            trackInventory.disabled = true;
            if (stockQuantity) stockQuantity.disabled = true;
            if (minStockLevel) minStockLevel.disabled = true;
            if (inventoryMethod) inventoryMethod.disabled = true;
            if (unitSerialsWrapper) unitSerialsWrapper.classList.add('hidden');
        } else {
            manageStock.disabled = false;
            trackInventory.disabled = false;
            if (stockQuantity) stockQuantity.disabled = false;
            if (minStockLevel) minStockLevel.disabled = false;
            if (inventoryMethod) inventoryMethod.disabled = false;
            updateUnitSerialsInputs();
        }
        
        // Variable products - stock is managed at variant level
        if (isVariable) {
            if (stockQuantity) {
                stockQuantity.value = 0;
                stockQuantity.disabled = true;
            }
            if (minStockLevel) {
                minStockLevel.value = 0;
                minStockLevel.disabled = true;
            }
        }
        
        // Composite products - stock is managed at component level
        if (isComposite) {
            if (stockQuantity) {
                stockQuantity.value = 0;
                stockQuantity.disabled = true;
            }
            if (minStockLevel) {
                minStockLevel.value = 0;
                minStockLevel.disabled = true;
            }
        }
    }
    
    // FIFO/LIFO: Track Batch/Expiry required; Require Batch on Purchase and Require Batch on Sale required (auto-checked, locked). Average: all optional.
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
            updateUnitSerialsInputs();
        }
        inventoryMethod.addEventListener('change', updateBatchRequirement);
        trackBatch.addEventListener('change', function() {
            if (this.checked) {
                batchTrackingSection.style.display = 'block';
                if (isFifoOrLifo()) applyRequireBatchForFifoLifo();
                updateUnitSerialsInputs();
            } else {
                if (isFifoOrLifo()) {
                    this.checked = true;
                    batchTrackingSection.style.display = 'block';
                    applyRequireBatchForFifoLifo();
                } else {
                    batchTrackingSection.style.display = 'none';
                }
                updateUnitSerialsInputs();
            }
        });
        if (requireBatchOnPurchase) requireBatchOnPurchase.addEventListener('change', function() {
            if (isFifoOrLifo() && !this.checked) this.checked = true;
        });
        if (requireBatchOnSale) requireBatchOnSale.addEventListener('change', function() {
            if (isFifoOrLifo() && !this.checked) this.checked = true;
        });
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
    
    // Initial state
    updateProductTypeHelp();
    updateFieldStates();
    updateUnitSerialsInputs();

    if (stockQuantity) {
        stockQuantity.addEventListener('input', updateUnitSerialsInputs);
        stockQuantity.addEventListener('change', updateUnitSerialsInputs);
    }
    
    // Event listeners
    productType.addEventListener('change', function() {
        updateProductTypeHelp();
        updateFieldStates();
    });
    
    manageStock.addEventListener('change', function() {
        if (!manageStock.checked) {
            trackInventory.checked = false;
        }
        updateUnitSerialsInputs();
    });
    
    trackInventory.addEventListener('change', function() {
        if (trackInventory.checked) {
            manageStock.checked = true;
        }
        updateUnitSerialsInputs();
    });

    // Before submit: sync hidden inputs to checkbox state so server gets exactly one value per field
    if (form) {
        form.addEventListener('submit', function() {
            ['is_active', 'track_inventory', 'manage_stock', 'track_batch'].forEach(function(name) {
                const checkbox = form.querySelector('input[type="checkbox"][name="' + name + '"]');
                const hidden = form.querySelector('input[type="hidden"][name="' + name + '"]');
                if (hidden && checkbox) {
                    hidden.value = checkbox.checked ? '1' : '0';
                    checkbox.disabled = true;
                }
            });
        });
    }

    // Product Image client-side preview & reset
});
</script>

@include('products.partials._image_upload_script')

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
@endsection
