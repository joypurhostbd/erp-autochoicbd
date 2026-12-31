@extends('layouts.app')

@section('title', 'Products')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Products Catalog</h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Central inventory management, pricing margins, stock valuations, and item tracking.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Export Filtered CSV --}}
            <a id="products-export-csv-btn" data-base-url="{{ route('products.index') }}" href="{{ route('products.index', array_merge(request()->except('page'), ['export' => 'csv'])) }}" class="inline-flex items-center px-3.5 py-2 border border-gray-200 rounded-xl shadow-xs text-xs font-semibold text-gray-700 bg-white hover:bg-gray-50 transition" title="Export Current List to CSV">
                <i class="fas fa-file-csv mr-1.5 text-emerald-600 text-sm"></i> Export CSV
            </a>

            @hasPermission('products.create')
            <a href="{{ route('products.bulk-upload.form') }}" class="inline-flex items-center px-3.5 py-2 border border-gray-200 rounded-xl shadow-xs text-xs font-semibold text-gray-700 bg-white hover:bg-gray-50 transition">
                <i class="fas fa-cloud-upload-alt mr-1.5 text-orange-500"></i> Bulk Upload
            </a>
            <a href="{{ route('products.create') }}" class="inline-flex items-center px-4 py-2 rounded-xl shadow-xs text-xs sm:text-sm font-bold text-white bg-orange-600 hover:bg-orange-700 transition">
                <i class="fas fa-plus mr-1.5"></i> Add Product
            </a>
            @endhasPermission
        </div>
    </div>

    {{-- Top Executive Catalog KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        {{-- Card 1: Total Catalog Products --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Catalog Items</span>
                <span class="p-2.5 rounded-xl bg-orange-50 text-orange-600 border border-orange-100">
                    <i class="fas fa-boxes text-sm"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-gray-900 tracking-tight">{{ number_format($metrics['total_products'] ?? 0) }}</span>
                <span class="text-xs font-bold text-gray-500">Products</span>
            </div>
            <div class="mt-2.5 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-emerald-700 font-bold flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> {{ $metrics['active_products'] ?? 0 }} Active
                </span>
                <span class="text-gray-400 font-medium">{{ $metrics['inactive_products'] ?? 0 }} Inactive</span>
            </div>
        </div>

        {{-- Card 2: Total On-Hand Stock --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total On-Hand Stock</span>
                <span class="p-2.5 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100">
                    <i class="fas fa-cubes text-sm"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-gray-900 tracking-tight">{{ number_format($metrics['total_stock'] ?? 0) }}</span>
                <span class="text-xs font-bold text-gray-500">Units in Stock</span>
            </div>
            <div class="mt-2.5 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-gray-500">Warehouses: <strong class="text-gray-800">{{ $warehouses->count() }} Locations</strong></span>
                <span class="text-emerald-700 font-bold text-2xs">Tracked</span>
            </div>
        </div>

        {{-- Card 3: Total Asset Valuation --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Inventory Asset Value</span>
                <span class="p-2.5 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100">
                    <i class="fas fa-vault text-sm"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                @if($pinVerified ?? false)
                    <span class="text-3xl font-black text-indigo-700 tracking-tight">{{ number_format($metrics['total_cost_val'] ?? 0, 2) }}</span>
                    <span class="text-xs font-bold text-gray-500">{{ $storeCurrency ?? 'BDT' }}</span>
                @else
                    <span class="text-3xl font-black text-gray-400 tracking-widest blur-2xs select-none">******</span>
                    <button type="button" onclick="showPinModal()" class="text-indigo-600 hover:text-indigo-800 transition-colors text-xs font-bold flex items-center gap-1">
                        <i class="fas fa-lock text-xs"></i> Unlock
                    </button>
                @endif
            </div>
            <div class="mt-2.5 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-gray-500">Retail Worth:</span>
                <span class="font-bold text-gray-900">{{ number_format($metrics['total_retail_val'] ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
            </div>
        </div>

        {{-- Card 4: Stock Health Alerts --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Stock Health Alerts</span>
                <span class="p-2.5 rounded-xl bg-amber-50 text-amber-600 border border-amber-100">
                    <i class="fas fa-exclamation-triangle text-sm"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-amber-700 tracking-tight">{{ number_format($metrics['low_stock_count'] ?? 0) }}</span>
                <span class="text-xs font-bold text-gray-500">Low Stock Alert(s)</span>
            </div>
            <div class="mt-2.5 flex items-center justify-between text-xs pt-2 border-t border-gray-100">
                <span class="text-rose-600 font-bold flex items-center gap-1">
                    <i class="fas fa-times-circle text-2xs"></i> {{ $metrics['out_of_stock_count'] ?? 0 }} Out of Stock
                </span>
                <a href="{{ route('products.index', ['stock_status' => 'low_stock']) }}" class="text-orange-600 font-bold hover:underline text-2xs">View Alerts</a>
            </div>
        </div>
    </div>

    <!-- Advanced Multi-Faceted Filters Card -->
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-5 mb-6">
        <form id="products-filter-form" method="GET" action="{{ route('products.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5 text-xs">
                {{-- Search --}}
                <div class="lg:col-span-2">
                    <label for="search" class="block font-bold text-gray-700 mb-1.5">
                        <i class="fas fa-search mr-1 text-gray-400"></i>Search Products
                    </label>
                    <div class="relative">
                        <input type="text" name="search" id="search" value="{{ request('search') }}"
                            placeholder="Name, SKU, Barcode, Serial..."
                            class="block w-full rounded-xl bg-gray-50 border-gray-200 text-xs sm:text-sm focus:border-orange-500 focus:ring-orange-500 focus:bg-white transition"
                            autocomplete="off">
                    </div>
                </div>

                {{-- Category --}}
                <div>
                    <label for="category_id" class="block font-bold text-gray-700 mb-1.5">Category</label>
                    <select name="category_id" id="category_id"
                        class="block w-full rounded-xl bg-gray-50 border-gray-200 text-xs font-medium focus:border-orange-500 focus:ring-orange-500 focus:bg-white transition">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Brand --}}
                @if(isset($brands) && $brands->isNotEmpty())
                <div>
                    <label for="brand_id" class="block font-bold text-gray-700 mb-1.5">Brand</label>
                    <select name="brand_id" id="brand_id"
                        class="block w-full rounded-xl bg-gray-50 border-gray-200 text-xs font-medium focus:border-orange-500 focus:ring-orange-500 focus:bg-white transition">
                        <option value="">All Brands</option>
                        <option value="unassigned" {{ request('brand_id') === 'unassigned' ? 'selected' : '' }}>⚠️ Unassigned (No Brand)</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" {{ request('brand_id') == $brand->id ? 'selected' : '' }}>
                                {{ $brand->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                {{-- Product Type --}}
                <div>
                    <label for="product_type" class="block font-bold text-gray-700 mb-1.5">Product Type</label>
                    <select name="product_type" id="product_type"
                        class="block w-full rounded-xl bg-gray-50 border-gray-200 text-xs font-medium focus:border-orange-500 focus:ring-orange-500 focus:bg-white transition">
                        <option value="">All Types</option>
                        <option value="simple" {{ request('product_type') === 'simple' ? 'selected' : '' }}>Simple Product</option>
                        <option value="variable" {{ request('product_type') === 'variable' ? 'selected' : '' }}>Variable Product</option>
                        <option value="composite" {{ request('product_type') === 'composite' ? 'selected' : '' }}>Composite / Bundle</option>
                        <option value="service" {{ request('product_type') === 'service' ? 'selected' : '' }}>Service</option>
                    </select>
                </div>

                {{-- Stock Status --}}
                <div>
                    <label for="stock_status" class="block font-bold text-gray-700 mb-1.5">Stock Level</label>
                    <select name="stock_status" id="stock_status"
                        class="block w-full rounded-xl bg-gray-50 border-gray-200 text-xs font-medium focus:border-orange-500 focus:ring-orange-500 focus:bg-white transition">
                        <option value="">All Stock Levels</option>
                        <option value="in_stock" {{ request('stock_status') === 'in_stock' ? 'selected' : '' }}>In Stock</option>
                        <option value="low_stock" {{ request('stock_status') === 'low_stock' || request('low_stock') ? 'selected' : '' }}>Low Stock Alerts</option>
                        <option value="out_of_stock" {{ request('stock_status') === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                    </select>
                </div>

                {{-- Sort By --}}
                <div>
                    <label for="sort_by" class="block font-bold text-gray-700 mb-1.5">Sort By</label>
                    <select name="sort_by" id="sort_by"
                        class="block w-full rounded-xl bg-gray-50 border-gray-200 text-xs font-medium focus:border-orange-500 focus:ring-orange-500 focus:bg-white transition">
                        <option value="name" {{ request('sort_by') === 'name' ? 'selected' : '' }}>Name (A to Z)</option>
                        <option value="stock_desc" {{ request('sort_by') === 'stock_desc' ? 'selected' : '' }}>Stock (High to Low)</option>
                        <option value="stock_asc" {{ request('sort_by') === 'stock_asc' ? 'selected' : '' }}>Stock (Low to High)</option>
                        <option value="price_desc" {{ request('sort_by') === 'price_desc' ? 'selected' : '' }}>Price (High to Low)</option>
                        <option value="price_asc" {{ request('sort_by') === 'price_asc' ? 'selected' : '' }}>Price (Low to High)</option>
                        <option value="latest" {{ request('sort_by') === 'latest' ? 'selected' : '' }}>Recently Created</option>
                    </select>
                </div>

                {{-- Action Buttons --}}
                <div class="lg:col-span-2 flex items-end gap-2">
                    <button type="submit" id="products-filter-btn" class="flex-1 inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-xl shadow-xs text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 transition">
                        <i class="fas fa-filter mr-1.5"></i> Apply Filters
                    </button>
                    <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center px-3.5 py-2 border border-gray-200 rounded-xl shadow-xs text-xs font-semibold text-gray-700 bg-white hover:bg-gray-50 transition" title="Clear all filters">
                        <i class="fas fa-undo-alt mr-1"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    @hasPermission('products.delete')
    <form id="bulk-system-form" method="POST" action="{{ route('products.bulk-system.delete') }}" class="hidden" aria-hidden="true">
        @csrf
    </form>
    <div id="bulk-system-bar" class="hidden mb-4 rounded-2xl border border-amber-200 bg-gradient-to-r from-amber-50 to-orange-50 px-4 py-3 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center justify-center h-8 w-8 rounded-xl bg-orange-600 text-white text-xs font-bold" id="bulk-system-count" aria-live="polite">0</span>
            <div>
                <p class="text-xs font-bold text-gray-900">Bulk Product Selection</p>
                <p class="text-2xs text-gray-600">Delete selected products. Items linked to sales, purchases, or bundles are safely preserved.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" id="bulk-system-clear" class="inline-flex items-center px-3 py-1.5 border border-gray-300 rounded-xl text-xs font-medium text-gray-700 bg-white hover:bg-gray-50">
                Clear selection
            </button>
            @hasPermission('products.edit')
            <button type="button" id="bulk-system-assign-brand-btn" class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 shadow-xs">
                <i class="fas fa-tag mr-1.5"></i> Assign Brand
            </button>
            @endhasPermission
            <button type="button" id="bulk-system-open-modal" class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-xs">
                <i class="fas fa-trash-alt mr-1.5"></i> Delete selected
            </button>
        </div>
    </div>
    @endhasPermission

    <div id="products-filter-error" role="alert" aria-live="polite" class="hidden mb-4"></div>

    <!-- Products Table Card -->
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        @hasPermission('products.delete')
                        <th scope="col" class="px-3 py-3.5 w-10">
                            <input type="checkbox" id="bulk-system-select-all" title="Select all on this page"
                                class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500"
                                aria-label="Select all products on this page">
                        </th>
                        @endhasPermission
                        <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Image</th>
                        <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Product Name</th>
                        <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">SKU / Barcode</th>
                        <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Category</th>
                        <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Stock Status</th>
                        <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Cost Price</th>
                        <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Selling Price</th>
                        <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody id="products-tbody" class="bg-white divide-y divide-gray-200">
                    @include('products.partials.tbody', ['products' => $products])
                </tbody>
            </table>
        </div>

        <!-- Table Footer Pagination -->
        <div id="products-pagination" class="px-6 py-4 bg-gray-50/80 border-t border-gray-200">
            @include('products.partials.pagination', ['products' => $products])
        </div>
    </div>
</div>

@hasPermission('products.delete')
<!-- Bulk system delete confirmation -->
<div id="bulkSystemDeleteModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen p-4 text-center">
        <div id="bulkSystemDeleteOverlay" class="fixed inset-0 bg-gray-900 bg-opacity-75 backdrop-blur-sm transition-opacity animate-fade-in"></div>
        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl text-left overflow-hidden transform transition-all animate-slide-up">
            <div class="bg-gradient-to-r from-red-50 to-orange-50 border-l-4 border-red-500 px-6 py-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-layer-group text-red-500 text-3xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-bold text-gray-900">Bulk system — delete products</h3>
                        <p class="text-sm text-gray-600 mt-1">Permanent removal for products that are not linked elsewhere</p>
                    </div>
                </div>
            </div>
            <div class="bg-white px-6 py-5">
                <p class="text-sm text-gray-700 mb-3">
                    You are about to delete <strong id="bulkSystemDeleteCount" class="text-red-600 font-bold">0</strong> product(s). Products that appear on sales, purchase orders, returns, refunds, composite bundles, or WooCommerce will <strong>not</strong> be deleted; the rest will be removed.
                </p>
                <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3">
                    <i class="fas fa-info-circle mr-1"></i> You will see a summary after the operation (deleted count and any skipped names).
                </p>
            </div>
            <div class="bg-gray-50 px-6 py-4 flex justify-end space-x-3">
                <button type="button" onclick="closeBulkSystemDeleteModal()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                    Cancel
                </button>
                <button type="submit" form="bulk-system-form" id="bulkSystemConfirmSubmit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 smooth-transition">
                    <i class="fas fa-trash-alt mr-2"></i> Confirm bulk delete
                </button>
            </div>
        </div>
    </div>
</div>
@endhasPermission

@hasPermission('products.edit')
<!-- Bulk Assign Brand Modal -->
<div id="bulkAssignBrandModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen p-4 text-center">
        <div id="bulkAssignBrandOverlay" class="fixed inset-0 bg-gray-900 bg-opacity-75 backdrop-blur-sm transition-opacity animate-fade-in"></div>
        <div class="relative z-10 w-full max-w-md bg-white rounded-2xl shadow-2xl text-left overflow-hidden transform transition-all animate-slide-up">
            <div class="bg-gradient-to-r from-orange-50 to-amber-50 border-l-4 border-orange-500 px-6 py-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-tag text-orange-500 text-3xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-bold text-gray-900">Assign Brand</h3>
                        <p class="text-sm text-gray-600 mt-1">Bulk assign brand to selected products</p>
                    </div>
                </div>
            </div>
            <form id="bulk-assign-brand-form" method="POST" action="{{ route('products.bulk-system.assign-brand') }}">
                @csrf
                <div class="bg-white px-6 py-5 space-y-4">
                    <p class="text-sm text-gray-700">
                        Assign brand to <strong id="bulkAssignBrandCount" class="text-orange-600 font-bold">0</strong> selected product(s):
                    </p>
                    <div>
                        <label for="bulk_brand_id" class="block text-xs font-bold text-gray-700 mb-1.5">Select Brand</label>
                        <select name="brand_id" id="bulk_brand_id" required
                            class="block w-full rounded-xl bg-gray-50 border-gray-200 text-xs font-medium focus:border-orange-500 focus:ring-orange-500 focus:bg-white transition py-2 px-3">
                            <option value="">-- Choose Brand --</option>
                            @foreach($brands ?? [] as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="bulkAssignBrandHiddenInputs"></div>
                </div>
                <div class="bg-gray-50 px-6 py-4 flex justify-end space-x-3">
                    <button type="button" onclick="closeBulkAssignBrandModal()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 smooth-transition">
                        <i class="fas fa-check mr-2"></i> Confirm Assignment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endhasPermission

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

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.animate-fade-in {
    animation: fadeIn 0.2s ease-out;
}

@keyframes slideUp {
    from {
        transform: translateY(20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.animate-slide-up {
    animation: slideUp 0.3s ease-out;
}

/* Auto-dismiss alerts after 5 seconds */
@keyframes fadeOut {
    from {
        opacity: 1;
    }
    to {
        opacity: 0;
        transform: translateX(-100%);
    }
}

.alert-auto-dismiss {
    animation: slideIn 0.3s ease-out, fadeOut 0.3s ease-out 4.7s forwards;
}
</style>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen p-4 text-center">
        <!-- Background overlay -->
        <div id="deleteConfirmOverlay" class="fixed inset-0 bg-gray-900 bg-opacity-75 backdrop-blur-sm transition-opacity animate-fade-in"></div>

        <!-- Modal panel -->
        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl text-left overflow-hidden transform transition-all animate-slide-up">
            <div class="bg-gradient-to-r from-red-50 to-orange-50 border-l-4 border-red-500 px-6 py-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-red-500 text-3xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-bold text-gray-900">Delete Product</h3>
                        <p class="text-sm text-gray-600 mt-1">This action cannot be undone</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white px-6 py-5">
                <p class="text-sm text-gray-700 mb-3">
                    Are you sure you want to delete <strong id="deleteProductName" class="text-gray-900"></strong>?
                </p>
                <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 space-y-1">
                    <p class="text-xs font-semibold text-amber-900 flex items-center">
                        <i class="fas fa-info-circle mr-1.5 text-amber-600"></i> Enterprise Deletion Policy
                    </p>
                    <p class="text-xs text-amber-800">
                        • <strong>Unused Product</strong>: If this product has no transaction or inventory history, it will be permanently deleted and its SKU / Barcode will be released for reuse.
                    </p>
                    <p class="text-xs text-amber-800">
                        • <strong>Historical Product</strong>: If this product is linked to existing sales, purchases, or inventory movements, permanent deletion will be prevented to protect historical records. You can archive it instead.
                    </p>
                </div>
            </div>

            <div class="bg-gray-50 px-6 py-4 flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteConfirm()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition">
                    <i class="fas fa-times mr-2"></i>
                    Cancel
                </button>
                <form id="deleteProductForm" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 smooth-transition">
                        <i class="fas fa-trash-alt mr-2"></i>
                        Delete Product
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@include('partials.live-table-filter')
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

    // Auto-dismiss info alerts after 5 seconds
    const infoAlert = document.getElementById('alert-info');
    if (infoAlert) {
        setTimeout(function() {
            infoAlert.style.transition = 'all 0.3s ease-out';
            infoAlert.style.transform = 'translateX(-100%)';
            infoAlert.style.opacity = '0';
            setTimeout(function() {
                infoAlert.classList.add('hidden');
            }, 300);
        }, 5000);
    }

    // Close modal when clicking outside
    document.getElementById('deleteConfirmOverlay').addEventListener('click', function() {
        closeDeleteConfirm();
    });

    var bulkSystemForm = document.getElementById('bulk-system-form');
    var bulkSystemBar = document.getElementById('bulk-system-bar');
    var bulkSystemCountEl = document.getElementById('bulk-system-count');
    var bulkSystemSelectAll = document.getElementById('bulk-system-select-all');
    var bulkSystemOpenModal = document.getElementById('bulk-system-open-modal');
    var bulkSystemClear = document.getElementById('bulk-system-clear');
    var bulkSystemDeleteOverlay = document.getElementById('bulkSystemDeleteOverlay');

    function getBulkSelectedCount() {
        return document.querySelectorAll('.product-bulk-checkbox:checked').length;
    }

    function updateBulkSystemBar() {
        if (!bulkSystemBar || !bulkSystemCountEl) return;
        var n = getBulkSelectedCount();
        bulkSystemCountEl.textContent = String(n);
        bulkSystemBar.classList.toggle('hidden', n < 1);
        if (bulkSystemSelectAll) {
            var boxes = document.querySelectorAll('.product-bulk-checkbox');
            var total = boxes.length;
            bulkSystemSelectAll.checked = total > 0 && n === total;
            bulkSystemSelectAll.indeterminate = n > 0 && n < total;
        }
    }

    document.addEventListener('change', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('product-bulk-checkbox')) {
            updateBulkSystemBar();
        }
    });

    if (bulkSystemSelectAll) {
        bulkSystemSelectAll.addEventListener('change', function() {
            var on = this.checked;
            document.querySelectorAll('.product-bulk-checkbox').forEach(function(cb) { cb.checked = on; });
            updateBulkSystemBar();
        });
    }

    if (bulkSystemClear) {
        bulkSystemClear.addEventListener('click', function() {
            document.querySelectorAll('.product-bulk-checkbox').forEach(function(cb) { cb.checked = false; });
            if (bulkSystemSelectAll) bulkSystemSelectAll.checked = false;
            updateBulkSystemBar();
        });
    }

    if (bulkSystemOpenModal) {
        bulkSystemOpenModal.addEventListener('click', function() {
            var n = getBulkSelectedCount();
            if (n < 1) return;
            var c = document.getElementById('bulkSystemDeleteCount');
            if (c) c.textContent = String(n);
            var m = document.getElementById('bulkSystemDeleteModal');
            if (m) {
                m.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        });
    }

    if (bulkSystemDeleteOverlay) {
        bulkSystemDeleteOverlay.addEventListener('click', function() {
            closeBulkSystemDeleteModal();
        });
    }

    var bulkSystemAssignBrandBtn = document.getElementById('bulk-system-assign-brand-btn');
    var bulkAssignBrandOverlay = document.getElementById('bulkAssignBrandOverlay');
    var bulkAssignBrandForm = document.getElementById('bulk-assign-brand-form');

    if (bulkSystemAssignBrandBtn) {
        bulkSystemAssignBrandBtn.addEventListener('click', function() {
            var selectedCheckboxes = document.querySelectorAll('.product-bulk-checkbox:checked');
            var n = selectedCheckboxes.length;
            if (n < 1) return;

            var c = document.getElementById('bulkAssignBrandCount');
            if (c) c.textContent = String(n);

            var container = document.getElementById('bulkAssignBrandHiddenInputs');
            if (container) {
                container.innerHTML = '';
                selectedCheckboxes.forEach(function(cb) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'product_ids[]';
                    input.value = cb.value;
                    container.appendChild(input);
                });
            }

            var m = document.getElementById('bulkAssignBrandModal');
            if (m) {
                m.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        });
    }

    if (bulkAssignBrandOverlay) {
        bulkAssignBrandOverlay.addEventListener('click', function() {
            closeBulkAssignBrandModal();
        });
    }

    if (bulkSystemForm) {
        bulkSystemForm.addEventListener('submit', function(e) {
            if (getBulkSelectedCount() < 1) {
                e.preventDefault();
                return false;
            }
        });
    }

    window.updateBulkSystemBar = updateBulkSystemBar;

    // Close modal on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDeleteConfirm();
            closeBulkSystemDeleteModal();
            closeBulkAssignBrandModal();
        }
    });

    // AJAX product search
    var productsTbody = document.getElementById('products-tbody');
    var productsFilterBtn = document.getElementById('products-filter-btn');
    var productsExportCsvBtn = document.getElementById('products-export-csv-btn');

    // Stock column sorting (client-side, current page rows)
    var stockSortBtn = document.getElementById('products-stock-sort');
    var stockSortIcon = document.getElementById('products-stock-sort-icon');
    var stockSortDir = 'asc'; // first click: lowest stock items first

    function applyStockSort(dir) {
        var tbody = document.getElementById('products-tbody');
        if (!tbody) return;
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        rows = rows.filter(function(r) { return r.querySelectorAll('td').length > 1; }); // skip empty row
        rows.sort(function(a, b) {
            var av = parseFloat(a.getAttribute('data-stock') || '0') || 0;
            var bv = parseFloat(b.getAttribute('data-stock') || '0') || 0;
            return dir === 'asc' ? (av - bv) : (bv - av);
        });
        rows.forEach(function(r) { tbody.appendChild(r); });

        if (stockSortIcon) {
            stockSortIcon.innerHTML = dir === 'asc'
                ? '<i class="fas fa-sort-amount-down-alt"></i>'
                : '<i class="fas fa-sort-amount-up-alt"></i>';
        }
    }

    function bindStockSort() {
        if (!stockSortBtn) return;
        stockSortBtn.onclick = function() {
            applyStockSort(stockSortDir);
            stockSortDir = stockSortDir === 'asc' ? 'desc' : 'asc';
        };
    }

    function updateProductsExportUrl(currentUrl) {
        if (!productsExportCsvBtn) return;
        var baseExportUrl = productsExportCsvBtn.getAttribute('data-base-url') || window.location.pathname;
        var exportUrl = new URL(baseExportUrl, window.location.origin);
        var sourceUrl = new URL(currentUrl || window.location.href, window.location.origin);
        sourceUrl.searchParams.forEach(function(value, key) {
            if (key !== 'page' && key !== 'export' && String(value).trim() !== '') {
                exportUrl.searchParams.set(key, value);
            }
        });
        exportUrl.searchParams.set('export', 'csv');
        productsExportCsvBtn.href = exportUrl.toString();
    }

    bindStockSort();

    if (typeof window.createLiveTableFilter === 'function') {
        window.createLiveTableFilter({
            form: '#products-filter-form',
            errorContainer: '#products-filter-error',
            debounceMs: 350,
            defaultParams: { per_page: '50' },
            resetPageOnFilter: 'delete',
            syncHistory: true,
            targets: [
                { key: 'tbody', selector: '#products-tbody', mode: 'innerHTML' },
                { key: 'pagination', selector: '#products-pagination', mode: 'innerHTML' },
            ],
            paginationSelector: '#products-pagination',
            onLoadingChange: function(isLoading) {
                if (productsFilterBtn) {
                    productsFilterBtn.disabled = isLoading;
                    var icon = productsFilterBtn.querySelector('i');
                    if (icon) {
                        icon.className = isLoading ? 'fas fa-spinner fa-spin mr-1.5' : 'fas fa-filter mr-1.5';
                    }
                }
                if (productsTbody) {
                    productsTbody.style.opacity = isLoading ? '0.6' : '1';
                }
            },
            onUrlChange: function(url) {
                updateProductsExportUrl(url);
            },
            onSuccess: function() {
                if (typeof window.updateBulkSystemBar === 'function') {
                    window.updateBulkSystemBar();
                }
                // Reapply sorting after AJAX refresh (if user already sorted)
                if (stockSortIcon && stockSortIcon.querySelector('.fa-sort-amount-down-alt')) applyStockSort('asc');
                if (stockSortIcon && stockSortIcon.querySelector('.fa-sort-amount-up-alt')) applyStockSort('desc');
            },
        });
    }
});

function showDeleteConfirm(productId, productName) {
    const modal = document.getElementById('deleteConfirmModal');
    const form = document.getElementById('deleteProductForm');
    const nameElement = document.getElementById('deleteProductName');
    
    // Set form action - construct the delete route URL
    const baseUrl = '{{ url("/") }}';
    form.action = baseUrl + '/products/' + productId;
    
    // Set product name
    nameElement.textContent = productName;
    
    // Show modal
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

function closeBulkSystemDeleteModal() {
    var m = document.getElementById('bulkSystemDeleteModal');
    if (m) {
        m.classList.add('hidden');
        document.body.style.overflow = '';
    }
}

function closeBulkAssignBrandModal() {
    var m = document.getElementById('bulkAssignBrandModal');
    if (m) {
        m.classList.add('hidden');
        document.body.style.overflow = '';
    }
}
</script>

@include('reports.partials.manager-pin', ['pinVerified' => $pinVerified ?? false])
@endsection
