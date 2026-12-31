@extends('layouts.app')

@section('title', 'Create Stock Adjustment — Inventory Management')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    {{-- Header & Breadcrumbs --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <nav class="flex items-center space-x-1.5 text-xs text-gray-500 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:text-orange-600 transition">Inventory</a>
                <i class="fas fa-chevron-right text-3xs text-gray-400"></i>
                <a href="{{ route('adjustments.index') }}" class="hover:text-orange-600 transition">Stock Adjustments</a>
                <i class="fas fa-chevron-right text-3xs text-gray-400"></i>
                <span class="text-gray-800 font-medium">New Adjustment</span>
            </nav>
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center border border-orange-100 shadow-2xs">
                    <i class="fas fa-boxes-packing text-base"></i>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Create Stock Adjustment</h1>
            </div>
            <p class="text-xs text-gray-500 mt-1">Audit inventory, reconcile physical count discrepancies, record damages, or adjust stock levels.</p>
        </div>
        <div>
            <a href="{{ route('adjustments.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-xl shadow-xs text-xs sm:text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Adjustments
            </a>
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-900 px-5 py-3.5 rounded-2xl shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center flex-shrink-0 shadow-2xs">
                    <i class="fas fa-check text-sm"></i>
                </div>
                <p class="text-xs sm:text-sm font-semibold">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').classList.add('hidden')" class="text-emerald-600 hover:text-emerald-800 p-1.5 rounded-lg hover:bg-emerald-100 transition">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div id="alert-error" class="mb-6 bg-rose-50 border border-rose-200 text-rose-900 px-5 py-3.5 rounded-2xl shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center flex-shrink-0 shadow-2xs">
                    <i class="fas fa-exclamation-triangle text-sm"></i>
                </div>
                <p class="text-xs sm:text-sm font-semibold">{{ session('error') ?? $errors->first() }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="text-rose-600 hover:text-rose-800 p-1.5 rounded-lg hover:bg-rose-100 transition">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    <form action="{{ route('adjustments.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6" id="adjustmentForm">
        @csrf

        {{-- 1. General Adjustment Configuration --}}
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-6">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-100">
                <div class="w-9 h-9 bg-orange-50 text-orange-600 border border-orange-100 rounded-xl flex items-center justify-center shadow-2xs">
                    <i class="fas fa-sliders text-sm"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900">Adjustment Setup &amp; Location</h2>
                    <p class="text-2xs text-gray-500">Specify transaction date, target warehouse, and audit reference information</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                {{-- Date & Time --}}
                <div>
                    <label for="datetime" class="block text-2xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">
                        Date &amp; Time <span class="text-rose-500">*</span>
                    </label>
                    <input type="datetime-local" name="datetime" id="datetime" 
                        value="{{ old('datetime', date('Y-m-d\TH:i')) }}" required
                        class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs sm:text-sm @error('datetime') border-rose-500 @enderror">
                    @error('datetime')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Warehouse Selector --}}
                <div>
                    <label for="warehouse_id" class="block text-2xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">
                        Target Warehouse <span class="text-rose-500">*</span>
                    </label>
                    <select name="warehouse_id" id="warehouse_id" required
                        class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs sm:text-sm @error('warehouse_id') border-rose-500 @enderror">
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (old('warehouse_id', $defaultWarehouseId) == $wh->id) ? 'selected' : '' }}>
                                {{ $wh->name }} {{ $wh->is_default ? '(Default)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('warehouse_id')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Reference Number --}}
                <div>
                    <label for="reference_no" class="block text-2xs font-bold text-gray-600 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                        <span>Reference No</span>
                        <button type="button" onclick="generateReference()" class="text-3xs text-orange-600 hover:text-orange-700 font-bold lowercase">
                            <i class="fas fa-rotate text-3xs mr-0.5"></i> regenerate
                        </button>
                    </label>
                    <input type="text" name="reference_no" id="reference_no" 
                        value="{{ old('reference_no') }}"
                        class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs sm:text-sm font-mono @error('reference_no') border-rose-500 @enderror"
                        placeholder="e.g. ADJ-20260825-0001">
                    @error('reference_no')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Adjustment Reason Code --}}
                <div>
                    <label for="reason" class="block text-2xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">
                        Adjustment Reason
                    </label>
                    <select name="reason" id="reason"
                        class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs sm:text-sm">
                        <option value="">-- Select Audit Reason --</option>
                        @foreach($adjustmentReasons as $groupLabel => $reasons)
                            @if(is_array($reasons))
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($reasons as $reasonKey => $reasonLabel)
                                        <option value="{{ $reasonKey }}" {{ old('reason') === $reasonKey ? 'selected' : '' }}>
                                            {{ $reasonLabel }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @else
                                <option value="{{ $groupLabel }}" {{ old('reason') === $groupLabel ? 'selected' : '' }}>
                                    {{ $reasons }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                {{-- File Attachments --}}
                <div class="lg:col-span-4">
                    <label for="attachments" class="block text-2xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">
                        Evidence / Audit Attachments (Optional)
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="file" name="attachments[]" id="attachments" multiple
                            accept="image/*,.pdf,.doc,.docx"
                            class="block w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 border border-gray-300 rounded-xl cursor-pointer">
                    </div>
                    <p class="mt-1 text-3xs text-gray-400">Supported: Images, PDF, Word documents (up to 10MB each).</p>
                    <div id="attachmentPreview" class="mt-2.5 flex flex-wrap gap-2"></div>
                </div>
            </div>
        </div>

        {{-- 2. Product Search and Line Item Entry --}}
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6 pb-4 border-b border-gray-100">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 bg-blue-50 text-blue-600 border border-blue-100 rounded-xl flex items-center justify-center shadow-2xs">
                        <i class="fas fa-barcode text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Products &amp; Quantities</h2>
                        <p class="text-2xs text-gray-500">Scan barcode or search by product name / SKU to adjust stock levels</p>
                    </div>
                </div>
                <div class="text-2xs text-gray-500">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 font-medium">
                        <i class="fas fa-warehouse mr-1.5 text-gray-400"></i> Stock Scoped to Selected Warehouse
                    </span>
                </div>
            </div>

            {{-- Live Search Input --}}
            <div class="mb-5 relative">
                <label for="productSearch" class="block text-2xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">
                    Search &amp; Scan Product
                </label>
                <div class="relative">
                    <input type="text" id="productSearch" 
                        class="block w-full pl-10 pr-24 py-3 rounded-xl border border-gray-300 shadow-xs focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 text-xs sm:text-sm font-medium bg-white"
                        placeholder="Scan barcode with scanner or type product name / SKU (press Enter to auto-add)..."
                        autocomplete="off">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-xs"></i>
                    </div>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center space-x-1.5">
                        <kbd class="hidden sm:inline-flex items-center px-2 py-0.5 text-3xs font-mono text-gray-500 bg-gray-100 rounded border border-gray-200">
                            ↵ Enter
                        </kbd>
                    </div>
                </div>
                <div id="productSearchResults" class="mt-1.5 border border-gray-200 rounded-xl shadow-xl bg-white max-h-64 overflow-y-auto hidden absolute w-full z-50 divide-y divide-gray-100"></div>
            </div>

            {{-- Products Table --}}
            <div class="rounded-xl border border-gray-200/90 overflow-hidden shadow-2xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50 text-2xs font-bold text-gray-600 uppercase tracking-wider">
                            <tr>
                                <th scope="col" class="py-3 pl-4 pr-2 text-left">Product Details</th>
                                <th scope="col" class="px-3 py-3 text-left">Batch / Expiry</th>
                                <th scope="col" class="px-3 py-3 text-left">Serial / IMEI</th>
                                <th scope="col" class="px-3 py-3 text-right">On-Hand</th>
                                <th scope="col" class="px-3 py-3 text-left">Type</th>
                                <th scope="col" class="px-3 py-3 text-right">Adjustment Qty</th>
                                <th scope="col" class="px-3 py-3 text-right">Valuation Impact</th>
                                <th scope="col" class="py-3 pr-4 pl-2 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="productsTableBody" class="bg-white divide-y divide-gray-100 text-xs sm:text-sm">
                            <tr id="noProductsRow">
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                                        <div class="w-12 h-12 rounded-2xl bg-orange-50 border border-orange-100 flex items-center justify-center text-orange-500 mb-2.5 shadow-2xs">
                                            <i class="fas fa-boxes-packing text-lg"></i>
                                        </div>
                                        <h4 class="text-sm font-bold text-gray-900">No Products Added</h4>
                                        <p class="text-2xs text-gray-500 mt-0.5">Scan a barcode or search above to select catalog items for stock adjustment.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Live Summary Metrics Footer --}}
            <div class="mt-5 p-4 rounded-xl bg-gray-50 border border-gray-200/80 flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-4 text-xs">
                    <span class="inline-flex items-center text-gray-600">
                        Total Items: <strong id="summaryTotalItems" class="text-gray-900 ml-1.5 font-bold">0</strong>
                    </span>
                    <span class="inline-flex items-center text-emerald-700">
                        <i class="fas fa-arrow-trend-up mr-1 text-2xs"></i> Total Added: <strong id="summaryTotalAdded" class="ml-1 font-bold">+0.00</strong>
                    </span>
                    <span class="inline-flex items-center text-rose-700">
                        <i class="fas fa-arrow-trend-down mr-1 text-2xs"></i> Total Subtracted: <strong id="summaryTotalSubtracted" class="ml-1 font-bold">-0.00</strong>
                    </span>
                </div>
                <div class="text-right">
                    <span class="text-2xs text-gray-500 block uppercase font-bold tracking-wider">Net Valuation Change</span>
                    <span id="summaryNetValuation" class="text-sm sm:text-base font-black font-mono text-gray-900">0.00 BDT</span>
                </div>
            </div>
        </div>

        {{-- 3. Notes and Remarks --}}
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-6">
            <div class="flex items-center space-x-3 mb-4">
                <div class="w-9 h-9 bg-emerald-50 text-emerald-600 border border-emerald-100 rounded-xl flex items-center justify-center shadow-2xs">
                    <i class="fas fa-comment-dots text-sm"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900">Audit Remarks &amp; Justification</h2>
                    <p class="text-2xs text-gray-500">Provide any additional context or audit notes for this adjustment</p>
                </div>
            </div>

            <div>
                <textarea name="note" id="note" rows="3" 
                    class="block w-full rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs sm:text-sm @error('note') border-rose-500 @enderror"
                    placeholder="Enter audit details, physical count differences, or manager approval remarks...">{{ old('note') }}</textarea>
                @error('note')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Hidden fields for submitted product items --}}
        <div id="productsData" style="display: none;"></div>

        {{-- 4. Actions --}}
        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('adjustments.index') }}" class="px-5 py-2.5 border border-gray-300 rounded-xl text-xs sm:text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition shadow-xs">
                Cancel
            </a>
            <button type="submit" id="btnSubmitAdjustment" class="inline-flex items-center px-6 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors">
                <i class="fas fa-save mr-2"></i> Save Stock Adjustment
            </button>
        </div>
    </form>
</div>

{{-- Serial / IMEI Management Modal --}}
<div id="serialModal" class="fixed inset-0 z-50 overflow-y-auto hidden bg-gray-900/50 backdrop-blur-xs items-center justify-center p-4" style="display: none;">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 border border-gray-200 animate-scale-in">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fas fa-barcode text-sm"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900" id="serialModalTitle">Serial / IMEI Management</h3>
                    <p class="text-3xs text-gray-500" id="serialModalSubtitle">Manage individual serial / IMEI tracking numbers</p>
                </div>
            </div>
            <button type="button" onclick="closeSerialModal()" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-500 flex items-center justify-center transition">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <div id="serialModalBody" class="space-y-4">
            {{-- Dynamic modal content based on addition / subtraction --}}
        </div>

        <div class="mt-5 flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
            <button type="button" onclick="closeSerialModal()" class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-semibold text-gray-700 bg-white hover:bg-gray-50">
                Cancel
            </button>
            <button type="button" onclick="applySerialSelection()" class="px-5 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-xs">
                Apply Serials
            </button>
        </div>
    </div>
</div>

<script>
let selectedProducts = [];
let searchTimeout = null;
let currentModalProductId = null;
const STORE_CURRENCY = 'BDT';
const maxQtyPerAddAdjustment = {{ config('app.max_quantity_per_add', 1000) }};

function generateReference() {
    const referenceInput = document.getElementById('reference_no');
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const random = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
    referenceInput.value = `ADJ-${year}${month}${day}-${random}`;
}

document.addEventListener('DOMContentLoaded', async function() {
    const referenceInput = document.getElementById('reference_no');
    if (referenceInput && !referenceInput.value) {
        generateReference();
    }

    const warehouseId = document.getElementById('warehouse_id')?.value || '';
    const oldProducts = @json(old('products', []));

    if (Array.isArray(oldProducts) && oldProducts.length > 0) {
        for (const item of oldProducts) {
            const pId = item.product_id;
            if (!pId) continue;
            try {
                const response = await fetch(`{{ route('adjustments.search-products', [], false) }}?product_id=${encodeURIComponent(pId)}&warehouse_id=${encodeURIComponent(warehouseId)}`, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const res = await response.json();
                if (res.success && res.data && res.data.length > 0) {
                    const p = res.data[0];
                    const existingSerials = Array.isArray(item.serials) ? item.serials : (typeof item.serials === 'string' ? item.serials.split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean) : []);
                    addProduct(
                        p.id,
                        p.name,
                        p.sku || '',
                        p.barcode || '',
                        p.current_stock || 0,
                        p.unit_cost || 0,
                        p.unit || 'pcs',
                        p.batches || [],
                        p.available_serials || [],
                        {
                            type: item.type || 'subtraction',
                            quantity: parseFloat(item.quantity) || 1,
                            batch_id: item.batch_id || '',
                            batch_number: item.batch_number || '',
                            expiry_date: item.expiry_date || '',
                            serials: existingSerials
                        }
                    );
                }
            } catch (err) {
                console.error('Failed to re-hydrate product ' + pId, err);
            }
        }
    } else {
        @if(!empty($preSelectedProduct))
        const preProduct = @json($preSelectedProduct);
        if (preProduct && preProduct.id) {
            addProduct(
                preProduct.id,
                preProduct.name,
                preProduct.sku || '',
                preProduct.barcode || '',
                preProduct.current_stock || 0,
                preProduct.unit_cost || 0,
                preProduct.unit || 'pcs',
                preProduct.batches || [],
                preProduct.available_serials || []
            );
        }
        @endif
    }
});

// Reactively update stock when warehouse selector changes
document.getElementById('warehouse_id')?.addEventListener('change', function() {
    const newWarehouseId = this.value;
    if (selectedProducts.length === 0) return;

    selectedProducts.forEach(product => {
        fetch(`{{ route('adjustments.search-products', [], false) }}?product_id=${encodeURIComponent(product.id)}&warehouse_id=${encodeURIComponent(newWarehouseId)}`, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data && res.data.length > 0) {
                const updated = res.data[0];
                product.current_stock = parseFloat(updated.current_stock) || 0;
                product.batches = updated.batches || [];
                product.available_serials = updated.available_serials || [];
                updateProductsTable();
            }
        })
        .catch(err => console.error('Failed to refresh stock for product ' + product.id, err));
    });
});

// Focus & Input search
const searchInput = document.getElementById('productSearch');
searchInput.addEventListener('focus', function(e) {
    const term = e.target.value.trim();
    if (term.length >= 1) {
        searchProducts(term);
    } else {
        showAutoSuggestions();
    }
});

searchInput.addEventListener('input', function(e) {
    const term = e.target.value.trim();
    clearTimeout(searchTimeout);
    if (term.length === 0) {
        showAutoSuggestions();
        return;
    }
    searchTimeout = setTimeout(() => {
        searchProducts(term);
    }, 250);
});

// Handle barcode scan on Enter key
searchInput.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        clearTimeout(searchTimeout);
        searchTimeout = null;
        const term = this.value.trim();
        if (!term) return;

        const resultsDiv = document.getElementById('productSearchResults');
        if (resultsDiv) resultsDiv.classList.add('hidden');

        const warehouseId = document.getElementById('warehouse_id')?.value || '';
        fetch(`{{ route('adjustments.search-products', [], false) }}?search=${encodeURIComponent(term)}&limit=1&warehouse_id=${encodeURIComponent(warehouseId)}`, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data && res.data.length > 0) {
                const p = res.data[0];
                const existing = selectedProducts.find(item => item.id === p.id);
                if (existing) {
                    existing.quantity = Math.min(maxQtyPerAddAdjustment, (parseFloat(existing.quantity) || 0) + 1);
                    updateProductsTable();
                } else {
                    addProduct(p.id, p.name, p.sku || '', p.barcode || '', p.current_stock || 0, p.unit_cost || 0, p.unit || 'pcs', p.batches || [], p.available_serials || []);
                }
                searchInput.value = '';
                if (resultsDiv) resultsDiv.classList.add('hidden');
            }
        })
        .catch(err => console.error(err));
    }
});

// Close suggestions on outside click
document.addEventListener('click', function(e) {
    const searchDiv = document.getElementById('productSearchResults');
    const container = searchInput.closest('.relative');
    if (searchDiv && searchInput && container && !container.contains(e.target)) {
        searchDiv.classList.add('hidden');
    }
});

function renderProductSuggestions(products, isSearch = false) {
    const resultsDiv = document.getElementById('productSearchResults');
    if (!products || products.length === 0) {
        resultsDiv.innerHTML = `<div class="p-4 text-center text-gray-500 text-xs">${isSearch ? 'No products matching search' : 'No products available'}</div>`;
        resultsDiv.classList.remove('hidden');
        return;
    }

    let html = '<div class="py-1 divide-y divide-gray-100">';
    if (!isSearch) {
        html += '<div class="px-4 py-2 text-3xs font-bold text-gray-400 uppercase bg-gray-50/80">Suggested Catalog Products</div>';
    }

    products.forEach((product, index) => {
        const currentStock = parseFloat(product.current_stock) || 0;
        const alreadyAdded = selectedProducts.some(sp => sp.id === product.id);
        const batchCount = (product.batches || []).length;
        const serialCount = (product.available_serials || []).length;

        html += `
            <div class="product-suggestion-item px-4 py-3 hover:bg-orange-50/70 cursor-pointer transition-colors flex items-center justify-between gap-3 ${alreadyAdded ? 'bg-orange-50/30' : ''}" data-index="${index}">
                <div class="min-w-0">
                    <div class="font-semibold text-gray-900 text-xs truncate flex items-center gap-1.5">
                        <span>${escapeHtml(product.name)}</span>
                        ${alreadyAdded ? '<span class="px-1.5 py-0.2 rounded text-3xs bg-orange-100 text-orange-800 font-bold">in list</span>' : ''}
                    </div>
                    <div class="text-3xs text-gray-500 flex items-center gap-2 mt-0.5 font-mono">
                        ${product.sku ? '<span>SKU: ' + escapeHtml(product.sku) + '</span>' : ''}
                        ${product.barcode ? '<span>| Barcode: ' + escapeHtml(product.barcode) + '</span>' : ''}
                        ${batchCount > 0 ? '<span class="text-indigo-600 font-semibold">| ' + batchCount + ' Batches</span>' : ''}
                        ${serialCount > 0 ? '<span class="text-blue-600 font-semibold">| ' + serialCount + ' Serials</span>' : ''}
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <span class="px-2 py-0.5 rounded-full text-3xs font-bold ${currentStock > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'}">
                        Stock: ${currentStock.toFixed(2)} ${escapeHtml(product.unit || 'pcs')}
                    </span>
                    <div class="w-6 h-6 rounded-lg bg-gray-100 flex items-center justify-center text-gray-400 text-xs">
                        <i class="fas fa-plus"></i>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';

    resultsDiv.innerHTML = html;
    resultsDiv.classList.remove('hidden');

    resultsDiv.querySelectorAll('.product-suggestion-item').forEach(el => {
        el.addEventListener('click', function() {
            const idx = parseInt(this.getAttribute('data-index'), 10);
            const selected = products[idx];
            if (selected) {
                const existing = selectedProducts.find(p => p.id === selected.id);
                if (existing) {
                    existing.quantity = Math.min(maxQtyPerAddAdjustment, (parseFloat(existing.quantity) || 0) + 1);
                    updateProductsTable();
                } else {
                    addProduct(
                        selected.id,
                        selected.name,
                        selected.sku || '',
                        selected.barcode || '',
                        selected.current_stock || 0,
                        selected.unit_cost || 0,
                        selected.unit || 'pcs',
                        selected.batches || [],
                        selected.available_serials || []
                    );
                }
                searchInput.value = '';
                resultsDiv.classList.add('hidden');
            }
        });
    });
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

async function showAutoSuggestions() {
    const resultsDiv = document.getElementById('productSearchResults');
    const warehouseId = document.getElementById('warehouse_id')?.value;
    let url = `{{ route('adjustments.search-products', [], false) }}?search=&limit=15`;
    if (warehouseId) {
        url += `&warehouse_id=${encodeURIComponent(warehouseId)}`;
    }
    try {
        const response = await fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok) throw new Error('Failed to load suggestions');
        const result = await response.json();
        renderProductSuggestions(result.data || [], false);
    } catch (error) {
        console.error('Error loading suggestions:', error);
        resultsDiv.innerHTML = '<div class="p-4 text-center text-rose-500 text-xs">Error loading suggestions</div>';
        resultsDiv.classList.remove('hidden');
    }
}

async function searchProducts(searchTerm) {
    const resultsDiv = document.getElementById('productSearchResults');
    const warehouseId = document.getElementById('warehouse_id')?.value;
    let url = `{{ route('adjustments.search-products', [], false) }}?search=${encodeURIComponent(searchTerm)}&limit=15`;
    if (warehouseId) {
        url += `&warehouse_id=${encodeURIComponent(warehouseId)}`;
    }
    try {
        const response = await fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok) throw new Error('Search failed');
        const result = await response.json();
        renderProductSuggestions(result.data || [], true);
    } catch (error) {
        console.error('Error searching products:', error);
        resultsDiv.innerHTML = '<div class="p-4 text-center text-rose-500 text-xs">Error searching products</div>';
        resultsDiv.classList.remove('hidden');
    }
}

window.addProduct = function(id, name, sku, barcode, currentStock, unitCost, unit, batches = [], availableSerials = [], initialData = null) {
    if (selectedProducts.find(p => p.id === id)) {
        return;
    }

    const defaultBatchId = batches.length > 0 ? batches[0].id : '';
    const initialType = initialData?.type || 'subtraction';
    const initialQty = initialData?.quantity !== undefined ? parseFloat(initialData.quantity) : 1.00;
    const initialBatchId = initialData?.batch_id !== undefined ? initialData.batch_id : defaultBatchId;
    const initialBatchNumber = initialData?.batch_number || '';
    const initialExpiryDate = initialData?.expiry_date || '';
    const initialSerials = Array.isArray(initialData?.serials) ? initialData.serials : [];

    selectedProducts.push({
        id: id,
        name: name,
        sku: sku,
        barcode: barcode,
        unit: unit || 'pcs',
        unit_cost: parseFloat(unitCost) || 0,
        current_stock: parseFloat(currentStock) || 0,
        type: initialType,
        quantity: initialQty,
        batches: batches,
        available_serials: availableSerials,
        batch_id: initialBatchId,
        batch_number: initialBatchNumber,
        expiry_date: initialExpiryDate,
        serials: initialSerials
    });

    updateProductsTable();
};

window.removeProduct = function(id) {
    selectedProducts = selectedProducts.filter(p => p.id !== id);
    updateProductsTable();
};

window.updateProductQuantity = function(id, quantity) {
    const product = selectedProducts.find(p => p.id === id);
    if (product) {
        let qty = Math.abs(parseFloat(quantity) || 0);
        if (qty > maxQtyPerAddAdjustment) {
            alert('Max allowed quantity per adjustment is ' + maxQtyPerAddAdjustment);
            qty = maxQtyPerAddAdjustment;
        }
        product.quantity = qty;
        updateProductsTable();
    }
};

window.updateProductType = function(id, type) {
    const product = selectedProducts.find(p => p.id === id);
    if (product) {
        product.type = String(type).toLowerCase();
        // Clear selected serials on type change to prevent mismatch
        product.serials = [];
        updateProductsTable();
    }
};

window.updateProductBatchId = function(id, batchId) {
    const product = selectedProducts.find(p => p.id === id);
    if (product) {
        product.batch_id = batchId;
        if (batchId === 'new') {
            product.batch_number = '';
        } else {
            const b = (product.batches || []).find(item => String(item.id) === String(batchId));
            if (b) {
                product.batch_number = b.batch_number;
                product.expiry_date = b.expiry_date || '';
            }
        }
        updateProductsTable();
    }
};

window.updateProductBatchNumber = function(id, val) {
    const product = selectedProducts.find(p => p.id === id);
    if (product) product.batch_number = val;
};

window.updateProductExpiryDate = function(id, val) {
    const product = selectedProducts.find(p => p.id === id);
    if (product) product.expiry_date = val;
};

// Serial Modal Logic
window.openSerialModal = function(productId) {
    currentModalProductId = productId;
    const product = selectedProducts.find(p => p.id === productId);
    if (!product) return;

    const modal = document.getElementById('serialModal');
    const title = document.getElementById('serialModalTitle');
    const subtitle = document.getElementById('serialModalSubtitle');
    const body = document.getElementById('serialModalBody');

    title.textContent = `Serials / IMEIs — ${product.name}`;
    const isSubtraction = product.type === 'subtraction';

    subtitle.textContent = isSubtraction 
        ? `Select available Serial/IMEIs to subtract from stock (${(product.available_serials || []).length} available)`
        : `Enter / scan new Serial/IMEIs to add into stock`;

    if (isSubtraction) {
        const available = product.available_serials || [];
        if (available.length === 0) {
            body.innerHTML = `
                <div class="p-4 text-center text-gray-500 bg-gray-50 rounded-xl">
                    <i class="fas fa-circle-exclamation text-amber-500 text-xl mb-1.5 block"></i>
                    <p class="text-xs font-semibold text-gray-700">No active Serials/IMEIs found in this warehouse.</p>
                    <p class="text-3xs text-gray-400 mt-0.5">You can adjust quantity directly without serial selection.</p>
                </div>
            `;
        } else {
            let listHtml = `
                <div class="mb-2.5">
                    <input type="text" id="serialSearchFilter" oninput="filterModalSerials(this.value)" placeholder="Search IMEI / Serial number..." 
                        class="w-full text-xs rounded-xl border border-gray-300 py-2 px-3 focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-xl divide-y divide-gray-100 p-1" id="serialChecklistContainer">
            `;
            available.forEach(serial => {
                const isChecked = (product.serials || []).includes(serial);
                listHtml += `
                    <label class="flex items-center gap-2.5 px-3 py-2 hover:bg-orange-50/60 rounded-lg cursor-pointer text-xs serial-item-label">
                        <input type="checkbox" value="${escapeHtml(serial)}" class="serial-checkbox rounded text-orange-600 focus:ring-orange-500" ${isChecked ? 'checked' : ''}>
                        <span class="font-mono text-gray-800">${escapeHtml(serial)}</span>
                    </label>
                `;
            });
            listHtml += '</div>';
            body.innerHTML = listHtml;
        }
    } else {
        // Addition: Textarea to type/paste + Auto-generate button
        const currentVal = (product.serials || []).join('\n');
        const targetQty = Math.max(1, parseInt(product.quantity) || 1);
        body.innerHTML = `
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-2xs font-bold text-gray-600 uppercase">Enter / Paste IMEIs (1 per line or comma-separated)</label>
                    <button type="button" onclick="autoGenerateModalSerials(${product.id})" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-2xs font-bold bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 shadow-2xs transition">
                        <i class="fas fa-bolt text-blue-500"></i> Auto-Generate ${targetQty} Serial(s)
                    </button>
                </div>
                <textarea id="serialInputTextarea" rows="6" 
                    placeholder="e.g.\n864501058291011\n864501058291012\n864501058291013"
                    class="w-full text-xs font-mono rounded-xl border border-gray-300 p-3 focus:border-orange-500 focus:ring-orange-500">${escapeHtml(currentVal)}</textarea>
                
                <div class="mt-2.5 p-2.5 rounded-xl bg-blue-50/80 border border-blue-200 flex items-start gap-2 text-2xs text-blue-800">
                    <i class="fas fa-magic text-blue-500 mt-0.5 flex-shrink-0"></i>
                    <div>
                        <span class="font-bold">⚡ Smart Auto-Fill:</span> If left empty, the system will automatically auto-generate unique sequential serial numbers for this product upon saving.
                    </div>
                </div>
            </div>
        `;
    }

    modal.style.display = 'flex';
    modal.classList.remove('hidden');
    modal.classList.add('flex');
};

window.autoGenerateModalSerials = function(productId) {
    const product = selectedProducts.find(p => p.id === productId);
    if (!product) return;
    const qty = Math.max(1, parseInt(product.quantity) || 1);
    const textarea = document.getElementById('serialInputTextarea');
    if (!textarea) return;

    const skuClean = (product.sku || 'SN').replace(/[^A-Za-z0-9]/g, '');
    const now = new Date();
    const dateStr = now.getFullYear().toString().slice(-2) + 
                    String(now.getMonth() + 1).padStart(2, '0') + 
                    String(now.getDate()).padStart(2, '0');
    
    const generated = [];
    for (let i = 1; i <= qty; i++) {
        const rand = Math.floor(100 + Math.random() * 900);
        const seq = String(i).padStart(3, '0');
        generated.push(`${skuClean}-${dateStr}-${rand}${seq}`);
    }
    textarea.value = generated.join('\n');
};

window.filterModalSerials = function(searchTerm) {
    const term = (searchTerm || '').toLowerCase();
    document.querySelectorAll('.serial-item-label').forEach(label => {
        const text = label.textContent.toLowerCase();
        label.style.display = text.includes(term) ? '' : 'none';
    });
};

window.closeSerialModal = function() {
    const modal = document.getElementById('serialModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    currentModalProductId = null;
};

window.applySerialSelection = function() {
    if (!currentModalProductId) return;
    const product = selectedProducts.find(p => p.id === currentModalProductId);
    if (!product) return;

    if (product.type === 'subtraction') {
        const checked = Array.from(document.querySelectorAll('.serial-checkbox:checked')).map(cb => cb.value.trim());
        product.serials = checked;
        if (checked.length > 0) {
            product.quantity = checked.length;
        }
    } else {
        const textarea = document.getElementById('serialInputTextarea');
        if (textarea) {
            const raw = textarea.value.trim();
            const lines = raw ? raw.split(/[\r\n,]+/).map(s => s.trim()).filter(s => s.length > 0) : [];
            product.serials = lines;
            if (lines.length > 0) {
                product.quantity = lines.length;
            }
        }
    }

    closeSerialModal();
    updateProductsTable();
};

function updateProductsTable() {
    const tbody = document.getElementById('productsTableBody');
    if (selectedProducts.length === 0) {
        tbody.innerHTML = `
            <tr id="noProductsRow">
                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                    <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                        <div class="w-12 h-12 rounded-2xl bg-orange-50 border border-orange-100 flex items-center justify-center text-orange-500 mb-2.5 shadow-2xs">
                            <i class="fas fa-boxes-packing text-lg"></i>
                        </div>
                        <h4 class="text-sm font-bold text-gray-900">No Products Added</h4>
                        <p class="text-2xs text-gray-500 mt-0.5">Scan a barcode or search above to select catalog items for stock adjustment.</p>
                    </div>
                </td>
            </tr>
        `;
        updateSummaryMetrics();
        return;
    }

    let html = '';
    selectedProducts.forEach(product => {
        const productType = String(product.type || 'subtraction').toLowerCase();
        const currentStock = parseFloat(product.current_stock) || 0;
        const qty = parseFloat(product.quantity) || 0;
        const unitCost = parseFloat(product.unit_cost) || 0;
        
        const batches = product.batches || [];
        const selectedBatch = (product.batch_id && product.batch_id !== 'new') 
            ? batches.find(b => String(b.id) === String(product.batch_id)) 
            : null;
        const onHandQty = selectedBatch ? (parseFloat(selectedBatch.quantity) || 0) : currentStock;

        let newStock = productType === 'subtraction' ? onHandQty - qty : onHandQty + qty;
        let isNegative = productType === 'subtraction' && (onHandQty - qty < 0);
        let lineValuation = qty * unitCost * (productType === 'subtraction' ? -1 : 1);
        let batchCellHtml = '';
        if (batches.length > 0) {
            batchCellHtml = `
                <select onchange="updateProductBatchId(${product.id}, this.value)"
                    class="rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-2xs py-1.5 font-mono max-w-[140px]">
                    <option value="">-- Select Batch --</option>
                    ${batches.map(b => `<option value="${b.id}" ${String(product.batch_id) === String(b.id) ? 'selected' : ''}>${escapeHtml(b.batch_number)} (${b.quantity})</option>`).join('')}
                    <option value="new" ${product.batch_id === 'new' ? 'selected' : ''}>+ New Batch</option>
                </select>
            `;
            if (product.batch_id === 'new') {
                batchCellHtml += `
                    <div class="mt-1 flex flex-col gap-1">
                        <input type="text" placeholder="Batch #" value="${escapeHtml(product.batch_number || '')}" oninput="updateProductBatchNumber(${product.id}, this.value)" class="text-3xs py-1 px-2 border border-gray-300 rounded-lg max-w-[140px]">
                        <input type="date" value="${escapeHtml(product.expiry_date || '')}" oninput="updateProductExpiryDate(${product.id}, this.value)" class="text-3xs py-1 px-2 border border-gray-300 rounded-lg max-w-[140px]">
                    </div>
                `;
            }
        } else {
            batchCellHtml = `
                <div class="flex flex-col gap-1">
                    <input type="text" placeholder="Batch / Lot (Opt)" value="${escapeHtml(product.batch_number || '')}"
                        oninput="updateProductBatchNumber(${product.id}, this.value)"
                        class="rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-2xs py-1.5 px-2.5 max-w-[130px]">
                    <input type="date" value="${escapeHtml(product.expiry_date || '')}"
                        oninput="updateProductExpiryDate(${product.id}, this.value)"
                        class="rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-3xs py-1 px-2 max-w-[130px]" title="Expiry Date (Optional)">
                </div>
            `;
        }

        const serialCount = (product.serials || []).length;
        const serialQtyMismatch = serialCount > 0 && serialCount !== Math.round(qty);
        const serialCellHtml = `
            <div class="flex flex-col items-start gap-1">
                <button type="button" onclick="openSerialModal(${product.id})"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border text-2xs font-semibold transition ${serialCount > 0 ? 'bg-blue-50 text-blue-700 border-blue-200 shadow-2xs' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'}">
                    <i class="fas fa-barcode text-3xs"></i>
                    <span>${serialCount > 0 ? serialCount + ' IMEI(s)' : '+ Add/Pick IMEI'}</span>
                </button>
                ${serialQtyMismatch ? '<span class="text-3xs text-amber-600 font-bold" title="Selected serials count (' + serialCount + ') does not match quantity (' + Math.round(qty) + ')"><i class="fas fa-triangle-exclamation mr-0.5"></i>' + serialCount + ' ≠ ' + Math.round(qty) + '</span>' : ''}
            </div>
        `;

        html += `
            <tr class="hover:bg-gray-50/70 transition-colors ${isNegative ? 'bg-rose-50/50' : ''}">
                <td class="py-3 pl-4 pr-2">
                    <div class="font-bold text-gray-900 text-xs">${escapeHtml(product.name)}</div>
                    <div class="text-3xs text-gray-400 font-mono">${product.sku ? escapeHtml(product.sku) : '—'}</div>
                </td>
                <td class="px-3 py-3 whitespace-nowrap">
                    ${batchCellHtml}
                </td>
                <td class="px-3 py-3 whitespace-nowrap">
                    ${serialCellHtml}
                </td>
                <td class="px-3 py-3 whitespace-nowrap text-right font-medium text-xs">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold ${onHandQty > 0 ? 'bg-gray-100 text-gray-800' : 'bg-rose-100 text-rose-800'}">
                        ${onHandQty.toFixed(2)}
                    </span>
                    ${selectedBatch ? '<span class="block text-3xs text-gray-400 font-mono">in batch</span>' : ''}
                </td>
                <td class="px-3 py-3 whitespace-nowrap">
                    <select onchange="updateProductType(${product.id}, this.value)"
                        class="rounded-xl border-gray-300 shadow-xs focus:border-orange-500 focus:ring-orange-500 text-xs py-1.5 font-semibold ${productType === 'addition' ? 'text-emerald-700 bg-emerald-50/50' : 'text-rose-700 bg-rose-50/50'}">
                        <option value="subtraction" ${productType === 'subtraction' ? 'selected' : ''}>— Decrease (-)</option>
                        <option value="addition" ${productType === 'addition' ? 'selected' : ''}>+ Increase (+)</option>
                    </select>
                </td>
                <td class="px-3 py-3 whitespace-nowrap text-right">
                    <div class="inline-flex items-center justify-end gap-1.5">
                        <span class="font-bold ${productType === 'addition' ? 'text-emerald-600' : 'text-rose-600'} text-sm">${productType === 'addition' ? '+' : '—'}</span>
                        <input type="number" step="0.01" min="0.01" max="${maxQtyPerAddAdjustment}"
                            value="${qty}"
                            onchange="updateProductQuantity(${product.id}, this.value)"
                            class="w-20 px-2.5 py-1.5 text-xs font-bold rounded-xl border border-gray-300 focus:border-orange-500 focus:ring-orange-500 text-right ${isNegative ? 'border-rose-500 ring-1 ring-rose-500' : ''}">
                    </div>
                    ${isNegative ? '<div class="text-3xs text-rose-600 font-bold mt-1">Warning: Negative (' + newStock.toFixed(2) + ')</div>' : ''}
                </td>
                <td class="px-3 py-3 whitespace-nowrap text-right font-mono text-xs font-bold ${lineValuation >= 0 ? 'text-emerald-700' : 'text-rose-700'}">
                    ${lineValuation >= 0 ? '+' : ''}${lineValuation.toFixed(2)} ${STORE_CURRENCY}
                </td>
                <td class="py-3 pr-4 pl-2 text-center whitespace-nowrap">
                    <button type="button" onclick="removeProduct(${product.id})" class="w-8 h-8 rounded-lg bg-gray-100 hover:bg-rose-100 text-gray-500 hover:text-rose-600 transition flex items-center justify-center">
                        <i class="fas fa-trash-can text-xs"></i>
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
    updateSummaryMetrics();
}

function updateSummaryMetrics() {
    let totalItems = selectedProducts.length;
    let totalAdded = 0;
    let totalSubtracted = 0;
    let netValuation = 0;

    selectedProducts.forEach(p => {
        const qty = parseFloat(p.quantity) || 0;
        const unitCost = parseFloat(p.unit_cost) || 0;
        if (p.type === 'addition') {
            totalAdded += qty;
            netValuation += (qty * unitCost);
        } else {
            totalSubtracted += qty;
            netValuation -= (qty * unitCost);
        }
    });

    document.getElementById('summaryTotalItems').textContent = totalItems;
    document.getElementById('summaryTotalAdded').textContent = `+${totalAdded.toFixed(2)}`;
    document.getElementById('summaryTotalSubtracted').textContent = `-${totalSubtracted.toFixed(2)}`;
    
    const valEl = document.getElementById('summaryNetValuation');
    valEl.textContent = `${netValuation >= 0 ? '+' : ''}${netValuation.toFixed(2)} ${STORE_CURRENCY}`;
    valEl.className = `text-sm sm:text-base font-black font-mono ${netValuation >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
}

// Form Submission handling
document.getElementById('adjustmentForm').addEventListener('submit', function(e) {
    if (selectedProducts.length === 0) {
        e.preventDefault();
        alert('Please add at least one product to adjust.');
        return false;
    }

    let hasNegativeStockError = false;
    let errorDetails = [];

    selectedProducts.forEach(p => {
        const qty = parseFloat(p.quantity) || 0;
        if (qty <= 0) {
            errorDetails.push(`${p.name}: Quantity must be greater than 0.`);
        }
        const batches = p.batches || [];
        const selectedBatch = (p.batch_id && p.batch_id !== 'new') 
            ? batches.find(b => String(b.id) === String(p.batch_id)) 
            : null;
        const effectiveStock = selectedBatch ? (parseFloat(selectedBatch.quantity) || 0) : (parseFloat(p.current_stock) || 0);

        if (p.type === 'subtraction' && (effectiveStock - qty) < 0) {
            hasNegativeStockError = true;
            const contextName = selectedBatch ? `${p.name} (Batch ${selectedBatch.batch_number})` : p.name;
            errorDetails.push(`${contextName}: Adjustment would cause negative stock (${(effectiveStock - qty).toFixed(2)}). Available: ${effectiveStock.toFixed(2)}.`);
        }
    });

    if (errorDetails.length > 0) {
        e.preventDefault();
        alert('Validation Errors:\n\n' + errorDetails.join('\n'));
        return false;
    }

    // Populate hidden inputs
    const container = document.getElementById('productsData');
    container.innerHTML = '';
    selectedProducts.forEach((p, idx) => {
        let html = `
            <input type="hidden" name="products[${idx}][product_id]" value="${p.id}">
            <input type="hidden" name="products[${idx}][type]" value="${p.type}">
            <input type="hidden" name="products[${idx}][quantity]" value="${Math.abs(p.quantity)}">
        `;
        if (p.batch_id && p.batch_id !== 'new') {
            html += `<input type="hidden" name="products[${idx}][batch_id]" value="${p.batch_id}">`;
        }
        if (p.batch_number) {
            html += `<input type="hidden" name="products[${idx}][batch_number]" value="${escapeHtml(p.batch_number)}">`;
        }
        if (p.expiry_date) {
            html += `<input type="hidden" name="products[${idx}][expiry_date]" value="${escapeHtml(p.expiry_date)}">`;
        }
        if (p.serials && p.serials.length > 0) {
            p.serials.forEach((serial, sIdx) => {
                html += `<input type="hidden" name="products[${idx}][serials][${sIdx}]" value="${escapeHtml(serial)}">`;
            });
        }
        container.innerHTML += html;
    });

    const submitBtn = document.getElementById('btnSubmitAdjustment');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing Adjustment...';
    }
});

// Attachment Preview
document.getElementById('attachments').addEventListener('change', function(e) {
    const previewDiv = document.getElementById('attachmentPreview');
    previewDiv.innerHTML = '';
    Array.from(e.target.files).forEach(file => {
        const isImg = file.type.startsWith('image/');
        const div = document.createElement('div');
        div.className = 'flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-100 border border-gray-200 text-2xs text-gray-700';
        div.innerHTML = `<i class="fas ${isImg ? 'fa-image text-blue-500' : 'fa-file-pdf text-rose-500'}"></i> <span class="max-w-xs truncate">${escapeHtml(file.name)}</span>`;
        previewDiv.appendChild(div);
    });
});
</script>
@endsection
