@extends('layouts.app')

@section('title', 'Opening Stock & Capital Setup — Inventory Management')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header & Breadcrumbs --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-1.5 text-xs text-gray-500 mb-1.5 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-orange-600 transition-colors">Dashboard</a>
                <i class="fas fa-chevron-right text-3xs text-gray-400"></i>
                <a href="{{ route('adjustments.index') }}" class="hover:text-orange-600 transition-colors">Stock Adjustments</a>
                <i class="fas fa-chevron-right text-3xs text-gray-400"></i>
                <span class="text-gray-800 font-semibold">Opening Stock Setup</span>
            </nav>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center border border-orange-100 shadow-2xs">
                    <i class="fas fa-boxes-stacked text-base"></i>
                </div>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                        Opening Stock &amp; Capital Setup
                    </h1>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                        Set initial inventory balances, unit costs, batches &amp; IMEI serials with automated Owner's Capital ledger posting.
                    </p>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('adjustments.index') }}" class="inline-flex items-center px-4 py-2.5 border border-gray-300 rounded-xl shadow-xs text-xs sm:text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 hover:border-gray-400 transition-all">
                <i class="fas fa-arrow-left mr-2 text-xs text-gray-500"></i> Back to Adjustments
            </a>
        </div>
    </div>

    {{-- System Alerts --}}
    @if(session('success'))
        <div id="alert-success" class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-5 py-4 rounded-2xl shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 shadow-2xs">
                    <i class="fas fa-check text-sm"></i>
                </div>
                <div>
                    <p class="text-xs sm:text-sm font-bold text-emerald-900">Success</p>
                    <p class="text-xs text-emerald-800 mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('alert-success').classList.add('hidden')" class="text-emerald-600 hover:text-emerald-900 p-1.5 rounded-lg hover:bg-emerald-100 transition-colors">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    @if(session('error') || (isset($errors) && $errors->any()))
        <div id="alert-error" class="bg-rose-50 border border-rose-200 text-rose-900 px-5 py-4 rounded-2xl shadow-xs flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-600 text-white flex items-center justify-center flex-shrink-0 shadow-2xs">
                    <i class="fas fa-exclamation-triangle text-sm"></i>
                </div>
                <div>
                    <p class="text-xs sm:text-sm font-bold text-rose-900">Validation Notice</p>
                    <p class="text-xs text-rose-800 mt-0.5">{{ session('error') ?? ($errors->first() ?? 'An error occurred during submission.') }}</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('alert-error').classList.add('hidden')" class="text-rose-600 hover:text-rose-900 p-1.5 rounded-lg hover:bg-rose-100 transition-colors">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    {{-- Background Queue Progress Banner (Solid Enterprise Dark Theme) --}}
    <div id="queue-status-banner" class="{{ isset($activeRun) && ($activeRun->isPending() || $activeRun->isProcessing()) ? '' : 'hidden' }} bg-slate-900 text-white rounded-2xl p-6 shadow-md border border-slate-800">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 mb-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-orange-600 text-white flex items-center justify-center flex-shrink-0 shadow-xs">
                    <i class="fas fa-spinner fa-spin text-xl" id="queue-status-spinner"></i>
                </div>
                <div>
                    <h3 class="font-bold text-base sm:text-lg text-white" id="queue-status-title">Processing in Background Queue...</h3>
                    <p class="text-xs text-slate-300 mt-0.5" id="queue-status-message">
                        Opening stock, batches, serials, and capital balance sheet journals are being processed in background queue. Please wait...
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-2xl font-black text-emerald-400 font-mono tracking-tight" id="queue-progress-pct">0%</span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-slate-800 text-orange-400 border border-slate-700" id="queue-status-badge">
                    <i class="fas fa-circle-notch fa-spin mr-1.5"></i> RUNNING
                </span>
            </div>
        </div>

        {{-- Progress Bar Container --}}
        <div class="space-y-1.5">
            <div class="flex justify-between text-xs text-slate-300 font-semibold">
                <span id="queue-progress-details">0 / 0 products processed</span>
                <span id="queue-progress-subpct">0% Completed</span>
            </div>
            <div class="w-full bg-slate-800 rounded-full h-3 p-0.5 border border-slate-700 overflow-hidden">
                <div id="queue-progress-bar" class="bg-emerald-500 h-2 rounded-full transition-all duration-300 ease-out" style="width: 0%"></div>
            </div>
        </div>
    </div>

    {{-- Status KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs border-l-4 border-l-emerald-500">
            <div class="flex items-center justify-between">
                <p class="text-2xs font-bold text-gray-500 uppercase tracking-wider">Configured Products</p>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100 shadow-2xs">
                    <i class="fas fa-check-circle text-xs"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-gray-900 mt-2">
                {{ $configuredCount }} <span class="text-xs font-semibold text-gray-400">/ {{ $totalProducts }}</span>
            </p>
            <p class="text-xs text-emerald-700 mt-1.5 font-medium flex items-center gap-1">
                <i class="fas fa-circle-check text-2xs"></i> Initial stock finalized
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs border-l-4 border-l-amber-500">
            <div class="flex items-center justify-between">
                <p class="text-2xs font-bold text-gray-500 uppercase tracking-wider">Pending Initial Setup</p>
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-100 shadow-2xs">
                    <i class="fas fa-clock text-xs"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-gray-900 mt-2">{{ $pendingCount }}</p>
            <p class="text-xs text-amber-700 mt-1.5 font-medium flex items-center gap-1">
                <i class="fas fa-hourglass-half text-2xs"></i> Awaiting initial stock setup
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs border-l-4 border-l-orange-500">
            <div class="flex items-center justify-between">
                <p class="text-2xs font-bold text-gray-500 uppercase tracking-wider">Total Opening Capital</p>
                <div class="w-8 h-8 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center border border-orange-100 shadow-2xs">
                    <i class="fas fa-wallet text-xs"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-gray-900 mt-2 font-mono">
                ৳ {{ number_format($totalOpeningStockValuation, 2) }}
            </p>
            <p class="text-xs text-orange-700 mt-1.5 font-medium flex items-center gap-1">
                <i class="fas fa-book-bookmark text-2xs"></i> Synced to Owner's Capital
            </p>
        </div>
    </div>

    {{-- Standard Policy & Accounting Notice Card --}}
    <div class="bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs">
        <div class="flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center flex-shrink-0 shadow-2xs">
                <i class="fas fa-scale-balanced text-sm text-amber-400"></i>
            </div>
            <div class="flex-1 text-xs sm:text-sm text-gray-700 space-y-1">
                <h3 class="font-bold text-gray-900 text-sm sm:text-base">
                    Accounting &amp; Traceability Guidelines {{ ($hideSerialBatchField ?? false) ? '(Automated Traceability)' : '(Batch & Serial/IMEI Traceability)' }}
                </h3>
                <p>
                    @if($hideSerialBatchField ?? false)
                        • <strong>Automated Traceability:</strong> Standard batch codes and 15-digit IMEI serial numbers are automatically assigned in the background to ensure complete stock ledger traceability.
                    @else
                        • <strong>Automatic Batch &amp; IMEI Generation:</strong> If batch number or serial/IMEI fields are left blank, standard SKU batch codes and unique 15-digit IMEI serial numbers will be generated automatically upon submission.
                    @endif
                </p>
                <p>
                    • <strong>Double-Entry Ledger Synchronization:</strong> Submitting opening stock records inventory assets and automatically synchronizes with General Ledger (<span class="font-bold text-gray-900">Debit: Inventory Asset</span>, <span class="font-bold text-gray-900">Credit: Owner's Capital</span>).
                </p>
            </div>
        </div>
    </div>

    @if($eligibleProducts->isEmpty())
        {{-- All Products Configured Empty State --}}
        <div class="bg-white rounded-2xl shadow-xs p-12 text-center border border-gray-200/90">
            <div class="w-16 h-16 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center mx-auto mb-4 text-2xl border border-emerald-100 shadow-2xs">
                <i class="fas fa-check-double"></i>
            </div>
            <h3 class="text-xl font-extrabold text-gray-900">All Products Configured</h3>
            <p class="text-sm text-gray-500 mt-2 max-w-md mx-auto leading-relaxed">
                All catalog products have their initial opening stock configured. For routine stock changes, please use standard Stock Adjustments.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('adjustments.create') }}" class="px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-colors">
                    <i class="fas fa-plus mr-1.5"></i> New Stock Adjustment
                </a>
                <a href="{{ route('capital-amounts.index') }}" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-colors">
                    <i class="fas fa-book mr-1.5"></i> View Capital Amounts
                </a>
            </div>
        </div>
    @else
        {{-- Opening Stock Configuration Form --}}
        <form action="{{ route('adjustments.opening-stock.store') }}" method="POST" id="openingStockForm" class="space-y-6">
            @csrf

            {{-- General Information Card --}}
            <div class="bg-white rounded-2xl shadow-xs p-6 border border-gray-200/90">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-100">
                    <div class="w-10 h-10 bg-orange-50 text-orange-600 rounded-xl flex items-center justify-center border border-orange-100 shadow-2xs">
                        <i class="fas fa-clipboard-list text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-gray-900">General Information</h2>
                        <p class="text-xs text-gray-500">Target warehouse location and effective opening transaction date</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label for="warehouse_id" class="block text-2xs font-bold text-gray-600 uppercase tracking-wider mb-2">
                            Warehouse <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 text-xs">
                                <i class="fas fa-warehouse"></i>
                            </div>
                            <select name="warehouse_id" id="warehouse_id" required class="block w-full pl-9 pr-8 py-2.5 rounded-xl border border-gray-300 bg-white text-xs sm:text-sm text-gray-900 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs">
                                @foreach($warehouses as $wh)
                                    <option value="{{ $wh->id }}" {{ old('warehouse_id', $defaultWarehouseId) == $wh->id ? 'selected' : '' }}>
                                        {{ $wh->name }} {{ $wh->code ? "({$wh->code})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="transaction_date" class="block text-2xs font-bold text-gray-600 uppercase tracking-wider mb-2">
                            Opening Date <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 text-xs">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            <input type="date" name="transaction_date" id="transaction_date" required
                                value="{{ old('transaction_date', date('Y-m-d')) }}"
                                class="block w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-gray-300 bg-white text-xs sm:text-sm text-gray-900 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs">
                        </div>
                    </div>

                    <div>
                        <label for="notes" class="block text-2xs font-bold text-gray-600 uppercase tracking-wider mb-2">
                            Reference Notes
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400 text-xs">
                                <i class="fas fa-comment-alt"></i>
                            </div>
                            <input type="text" name="notes" id="notes"
                                value="{{ old('notes', 'Initial Opening Stock & Capital Initialization') }}"
                                class="block w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-gray-300 bg-white text-xs sm:text-sm text-gray-900 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs"
                                placeholder="Enter reference notes">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Products Table Card --}}
            <div class="bg-white rounded-2xl shadow-xs border border-gray-200/90 overflow-hidden">
                <div class="p-5 sm:p-6 bg-gray-50/70 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-orange-50 text-orange-600 rounded-xl flex items-center justify-center border border-orange-100 shadow-2xs">
                            <i class="fas fa-list-check text-sm"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-gray-900">Products Opening Stock {{ ($hideSerialBatchField ?? false) ? 'List' : ', Batch & Serial List' }}</h2>
                            <p class="text-xs text-gray-500">Configure initial quantity, unit cost{{ ($hideSerialBatchField ?? false) ? '' : ', batch number, expiry date and IMEI/Serials' }}</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button" id="btnPopulateAll" class="inline-flex items-center px-4 py-2.5 border border-gray-300 rounded-xl shadow-xs text-xs sm:text-sm font-semibold text-gray-700 bg-white hover:bg-gray-100 hover:border-gray-400 transition-colors">
                            <i class="fas fa-layer-group mr-2 text-orange-600"></i> Add All Pending Products ({{ $pendingCount }})
                        </button>
                        <button type="button" id="btnAddRow" class="inline-flex items-center px-4 py-2.5 border border-transparent rounded-xl shadow-xs text-xs sm:text-sm font-bold text-white bg-orange-600 hover:bg-orange-700 transition-colors">
                            <i class="fas fa-plus mr-2"></i> Add Row
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200" id="itemsTable">
                        <thead class="bg-gray-100/80">
                            <tr>
                                <th class="px-4 py-3.5 text-left text-2xs font-bold text-gray-600 uppercase tracking-wider w-10">#</th>
                                <th class="px-4 py-3.5 text-left text-2xs font-bold text-gray-600 uppercase tracking-wider {{ ($hideSerialBatchField ?? false) ? 'w-1/3' : 'w-1/4' }}">Product <span class="text-rose-500">*</span></th>
                                @unless($hideSerialBatchField ?? false)
                                    <th class="px-4 py-3.5 text-left text-2xs font-bold text-gray-600 uppercase tracking-wider w-44">Batch &amp; Expiry</th>
                                    <th class="px-4 py-3.5 text-left text-2xs font-bold text-gray-600 uppercase tracking-wider w-56">Serials / IMEI</th>
                                @endunless
                                <th class="px-4 py-3.5 text-right text-2xs font-bold text-gray-600 uppercase tracking-wider w-28">Opening Qty <span class="text-rose-500">*</span></th>
                                <th class="px-4 py-3.5 text-right text-2xs font-bold text-gray-600 uppercase tracking-wider w-32">Unit Cost (৳) <span class="text-rose-500">*</span></th>
                                <th class="px-4 py-3.5 text-right text-2xs font-bold text-gray-600 uppercase tracking-wider w-32">Selling Price (৳)</th>
                                <th class="px-4 py-3.5 text-right text-2xs font-bold text-gray-600 uppercase tracking-wider w-36">Valuation (৳)</th>
                                <th class="px-4 py-3.5 text-center text-2xs font-bold text-gray-600 uppercase tracking-wider w-14">Action</th>
                            </tr>
                        </thead>
                        <tbody id="itemsTbody" class="bg-white divide-y divide-gray-200">
                            {{-- Dynamic rows will be inserted here --}}
                        </tbody>
                    </table>
                </div>

                {{-- Live Summary Footer Bar (Solid Dark Theme) --}}
                <div class="p-5 sm:p-6 bg-slate-900 text-white border-t border-slate-800">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                        <div class="space-y-1">
                            <p class="text-xs uppercase tracking-wider text-orange-400 font-bold flex items-center gap-1.5">
                                <i class="fas fa-coins text-amber-400"></i> General Ledger &amp; Balance Sheet Synchronization
                            </p>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-xl">
                                Submitting will record opening inventory with stock traceability, debit <strong class="text-white">Inventory Asset</strong>, and credit <strong class="text-white">Owner's Capital</strong>.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-6 sm:gap-8">
                            <div class="text-left sm:text-right">
                                <p class="text-2xs text-slate-400 uppercase font-bold tracking-wider">Total Items</p>
                                <p class="text-xl font-bold text-white mt-0.5" id="summaryTotalItems">0</p>
                            </div>
                            <div class="text-left sm:text-right">
                                <p class="text-2xs text-slate-400 uppercase font-bold tracking-wider">Total Quantity</p>
                                <p class="text-xl font-bold text-white mt-0.5" id="summaryTotalQty">0</p>
                            </div>
                            <div class="text-left sm:text-right sm:pl-6 sm:border-l sm:border-slate-800">
                                <p class="text-2xs text-emerald-400 uppercase font-bold tracking-wider">Total Capital Valuation</p>
                                <p class="text-2xl sm:text-3xl font-black text-emerald-400 mt-0.5 tracking-tight font-mono" id="summaryTotalValuation">৳ 0.00</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Form Submit & Cancel Actions --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('adjustments.index') }}" id="btnCancel" class="px-6 py-3 border border-gray-300 rounded-xl text-xs sm:text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 hover:border-gray-400 transition-colors shadow-xs">
                    Cancel
                </a>
                <button type="submit" id="btnSubmit" class="inline-flex items-center justify-center px-8 py-3 bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-all">
                    <i class="fas fa-check-circle mr-2 text-sm" id="btnSubmitIcon"></i>
                    <span id="btnSubmitText">Save &amp; Synchronize Capital</span>
                </button>
            </div>
        </form>
    @endif
</div>

{{-- Product Data JSON --}}
<script>
    const eligibleProducts = @json($eligibleProducts);
    const activeRunId = @json(isset($activeRun) && ($activeRun->isPending() || $activeRun->isProcessing()) ? $activeRun->id : null);
    const hideSerialBatch = @json((bool) ($hideSerialBatchField ?? false));
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tbody = document.getElementById('itemsTbody');
    const btnAddRow = document.getElementById('btnAddRow');
    const btnPopulateAll = document.getElementById('btnPopulateAll');
    const btnSubmit = document.getElementById('btnSubmit');
    const btnSubmitText = document.getElementById('btnSubmitText');
    const btnSubmitIcon = document.getElementById('btnSubmitIcon');
    const btnCancel = document.getElementById('btnCancel');
    const summaryTotalItems = document.getElementById('summaryTotalItems');
    const summaryTotalQty = document.getElementById('summaryTotalQty');
    const summaryTotalValuation = document.getElementById('summaryTotalValuation');
    const form = document.getElementById('openingStockForm');
    const banner = document.getElementById('queue-status-banner');
    const bannerTitle = document.getElementById('queue-status-title');
    const bannerMessage = document.getElementById('queue-status-message');
    const bannerBadge = document.getElementById('queue-status-badge');
    const queueProgressPct = document.getElementById('queue-progress-pct');
    const queueProgressSubPct = document.getElementById('queue-progress-subpct');
    const queueProgressDetails = document.getElementById('queue-progress-details');
    const queueProgressBar = document.getElementById('queue-progress-bar');
    const queueStatusSpinner = document.getElementById('queue-status-spinner');

    let rowCount = 0;
    let isProcessing = false;
    let pollInterval = null;

    function generateIMEISerial() {
        const now = new Date();
        const y = String(now.getFullYear()).slice(-2);
        const m = String(now.getMonth() + 1).padStart(2, '0');
        const d = String(now.getDate()).padStart(2, '0');
        const timePart = y + m + d;
        const randomPart = String(Math.floor(Math.random() * 10000000)).padStart(7, '0');
        const extraPart = String(Math.floor(Math.random() * 100)).padStart(2, '0');
        return (timePart + randomPart + extraPart).slice(0, 15);
    }

    function createRow(productData = null) {
        rowCount++;
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-orange-50/20 transition-colors';
        tr.id = 'row_' + rowCount;

        let optionsHtml = '<option value="">-- Select Product --</option>';
        eligibleProducts.forEach(function(p) {
            const isSelected = productData && productData.id === p.id ? 'selected' : '';
            const skuText = p.sku ? ` (${p.sku})` : '';
            const catText = p.category ? ` [${p.category.name}]` : '';
            optionsHtml += `<option value="${p.id}" ${isSelected} data-cost="${p.cost_price || 0}" data-price="${p.selling_price || 0}" data-unit="${p.unit || 'pcs'}" data-sku="${p.sku || ''}">${p.name}${skuText}${catText}</option>`;
        });

        const initialQty = productData ? (parseFloat(productData.stock_quantity) || 1) : 1;
        const initialCost = productData ? (parseFloat(productData.cost_price) || 0) : 0;
        const initialPrice = productData ? (parseFloat(productData.selling_price) || 0) : 0;
        const initialTotal = (initialQty * initialCost).toFixed(2);
        const defaultBatch = productData && productData.sku ? ('B-' + productData.sku) : '';

        const batchColumnHtml = hideSerialBatch ? `
            <input type="hidden" name="items[${rowCount}][batch_number]" value="${defaultBatch}" class="batch-input">
            <input type="hidden" name="items[${rowCount}][expiry_date]" class="expiry-input">
        ` : `
            <td class="px-4 py-3 align-top space-y-1.5">
                <input type="text" name="items[${rowCount}][batch_number]" value="${defaultBatch}" class="batch-input block w-full text-xs rounded-lg border border-gray-300 bg-white focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs" placeholder="Auto-generated if empty">
                <input type="date" name="items[${rowCount}][expiry_date]" class="expiry-input block w-full text-xs rounded-lg border border-gray-300 bg-white focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs text-gray-700" title="Expiry Date">
            </td>
        `;

        const serialColumnHtml = hideSerialBatch ? `
            <textarea name="items[${rowCount}][serial_numbers]" class="serial-input hidden"></textarea>
        ` : `
            <td class="px-4 py-3 align-top">
                <textarea name="items[${rowCount}][serial_numbers]" rows="2" class="serial-input block w-full text-xs rounded-lg border border-gray-300 bg-white focus:border-orange-500 focus:ring-1 focus:ring-orange-500 font-mono shadow-xs" placeholder="Auto-generated if empty (one per line)"></textarea>
            </td>
        `;

        tr.innerHTML = `
            <td class="px-4 py-3.5 text-xs text-gray-500 font-bold row-index align-top pt-4.5">${rowCount}</td>
            <td class="px-4 py-3.5 align-top">
                <select name="items[${rowCount}][product_id]" required class="product-select block w-full rounded-xl border border-gray-300 bg-white text-xs sm:text-sm text-gray-900 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs">
                    ${optionsHtml}
                </select>
            </td>
            ${batchColumnHtml}
            ${serialColumnHtml}
            <td class="px-4 py-3.5 align-top">
                <input type="number" step="any" min="0.01" name="items[${rowCount}][quantity]" value="${initialQty}" required class="qty-input block w-full text-right rounded-xl border border-gray-300 bg-white text-xs sm:text-sm text-gray-900 font-bold focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs" placeholder="0">
            </td>
            <td class="px-4 py-3.5 align-top">
                <input type="number" step="any" min="0" name="items[${rowCount}][unit_cost]" value="${initialCost}" required class="cost-input block w-full text-right rounded-xl border border-gray-300 bg-white text-xs sm:text-sm text-gray-900 font-bold focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs" placeholder="0.00">
            </td>
            <td class="px-4 py-3.5 align-top">
                <input type="number" step="any" min="0" name="items[${rowCount}][selling_price]" value="${initialPrice}" class="price-input block w-full text-right rounded-xl border border-gray-300 bg-white text-xs sm:text-sm text-gray-900 font-semibold focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-xs" placeholder="0.00">
            </td>
            <td class="px-4 py-3.5 text-right font-black text-gray-900 line-total align-top pt-4.5 text-xs sm:text-sm font-mono">
                ৳ ${initialTotal}
            </td>
            <td class="px-4 py-3.5 text-center align-top pt-3.5">
                <button type="button" class="btn-remove-row text-rose-500 hover:text-rose-700 p-2 rounded-xl hover:bg-rose-50 transition-colors" title="Remove Row">
                    <i class="fas fa-trash-can text-xs sm:text-sm"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);

        const selectEl = tr.querySelector('.product-select');
        const qtyEl = tr.querySelector('.qty-input');
        const costEl = tr.querySelector('.cost-input');
        const priceEl = tr.querySelector('.price-input');
        const batchEl = tr.querySelector('.batch-input');
        const removeBtn = tr.querySelector('.btn-remove-row');

        selectEl.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            if (opt) {
                if (opt.dataset.cost && (parseFloat(costEl.value) === 0 || !costEl.value)) costEl.value = opt.dataset.cost;
                if (opt.dataset.price && (parseFloat(priceEl.value) === 0 || !priceEl.value)) priceEl.value = opt.dataset.price;
                if (opt.dataset.sku && batchEl && !batchEl.value) batchEl.value = 'B-' + opt.dataset.sku;
            }
            updateRowTotal(tr);
            updateSummary();
        });

        qtyEl.addEventListener('input', () => { updateRowTotal(tr); updateSummary(); });
        costEl.addEventListener('input', () => { updateRowTotal(tr); updateSummary(); });

        removeBtn.addEventListener('click', function() {
            if (isProcessing) return;
            tr.remove();
            reindexRows();
            updateSummary();
        });

        updateRowTotal(tr);
        updateSummary();
    }

    function updateRowTotal(tr) {
        const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
        const cost = parseFloat(tr.querySelector('.cost-input').value) || 0;
        const total = (qty * cost).toFixed(2);
        tr.querySelector('.line-total').textContent = '৳ ' + Number(total).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function reindexRows() {
        const rows = tbody.querySelectorAll('tr');
        rows.forEach((r, idx) => r.querySelector('.row-index').textContent = idx + 1);
    }

    function updateSummary() {
        const rows = tbody.querySelectorAll('tr');
        let totalItems = 0, totalQty = 0, totalValuation = 0;
        rows.forEach(function(r) {
            const prodId = r.querySelector('.product-select').value;
            const qty = parseFloat(r.querySelector('.qty-input').value) || 0;
            const cost = parseFloat(r.querySelector('.cost-input').value) || 0;
            if (prodId) {
                totalItems++;
                totalQty += qty;
                totalValuation += (qty * cost);
            }
        });
        if (summaryTotalItems) summaryTotalItems.textContent = totalItems;
        if (summaryTotalQty) summaryTotalQty.textContent = totalQty.toLocaleString('en-US');
        if (summaryTotalValuation) summaryTotalValuation.textContent = '৳ ' + totalValuation.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function autoFillBatchAndSerials() {
        const rows = tbody.querySelectorAll('tr');
        rows.forEach(function(r) {
            const selectEl = r.querySelector('.product-select');
            const batchEl = r.querySelector('.batch-input');
            const serialEl = r.querySelector('.serial-input');
            const qtyEl = r.querySelector('.qty-input');
            if (!selectEl || !qtyEl) return;

            const opt = selectEl.options[selectEl.selectedIndex];
            const prodId = selectEl.value;
            const sku = opt ? (opt.dataset.sku || '') : '';
            const qty = Math.max(1, Math.round(parseFloat(qtyEl.value) || 1));

            if (batchEl && (!batchEl.value || batchEl.value.trim() === '')) {
                const cleanSku = sku ? sku.trim().toUpperCase() : ('PROD-' + prodId);
                batchEl.value = 'B-' + cleanSku;
            }
            if (serialEl && (!serialEl.value || serialEl.value.trim() === '')) {
                if (qty <= 500) {
                    const generated = [];
                    for (let i = 0; i < qty; i++) generated.push(generateIMEISerial());
                    serialEl.value = generated.join('\n');
                }
            }
        });
    }

    function setProcessingState(processing, statusText = 'Processing in Background...') {
        isProcessing = processing;
        if (btnSubmit) {
            btnSubmit.disabled = processing;
            if (processing) {
                btnSubmit.classList.add('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
                btnSubmitText.textContent = statusText;
                btnSubmitIcon.className = 'fas fa-spinner fa-spin mr-2 text-sm';
            } else {
                btnSubmit.classList.remove('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
                btnSubmitText.textContent = 'Save & Synchronize Capital';
                btnSubmitIcon.className = 'fas fa-check-circle mr-2 text-sm';
            }
        }

        if (btnAddRow) btnAddRow.disabled = processing;
        if (btnPopulateAll) btnPopulateAll.disabled = processing;
        if (btnCancel) {
            if (processing) {
                btnCancel.classList.add('pointer-events-none', 'opacity-50');
            } else {
                btnCancel.classList.remove('pointer-events-none', 'opacity-50');
            }
        }

        if (banner) {
            if (processing) {
                banner.classList.remove('hidden');
            }
        }
    }

    function startPolling(runId) {
        setProcessingState(true, 'Processing in Background Queue...');

        if (pollInterval) {
            clearInterval(pollInterval);
        }

        const pollUrl = `{{ url('/adjustments/opening-stock/status') }}/${runId}`;

        const checkStatus = function() {
            fetch(pollUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    clearInterval(pollInterval);
                    setProcessingState(false);
                    alert(data.message || 'Status check failed.');
                    return;
                }

                const pct = typeof data.percentage !== 'undefined' ? data.percentage : 0;
                const processed = data.processed_items || 0;
                const total = data.total_items || 0;

                if (queueProgressBar) queueProgressBar.style.width = pct + '%';
                if (queueProgressPct) queueProgressPct.textContent = pct + '%';
                if (queueProgressSubPct) queueProgressSubPct.textContent = pct + '% Completed';
                if (queueProgressDetails) queueProgressDetails.textContent = `${processed} / ${total} products processed`;

                if (bannerTitle) bannerTitle.textContent = data.message || 'Processing in Background Queue...';
                if (bannerBadge) {
                    bannerBadge.innerHTML = `<i class="fas fa-circle-notch fa-spin mr-1.5"></i> ${data.status.toUpperCase()}`;
                }

                if (data.status === 'completed') {
                    clearInterval(pollInterval);
                    if (queueProgressBar) queueProgressBar.style.width = '100%';
                    if (queueProgressPct) queueProgressPct.textContent = '100%';
                    if (queueProgressSubPct) queueProgressSubPct.textContent = '100% Completed';
                    if (queueStatusSpinner) queueStatusSpinner.className = 'fas fa-check-circle text-xl text-emerald-400';

                    if (bannerTitle) bannerTitle.textContent = 'Completed Successfully!';
                    if (bannerMessage) bannerMessage.textContent = data.message;
                    if (bannerBadge) {
                        bannerBadge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40';
                        bannerBadge.innerHTML = '<i class="fas fa-check-circle mr-1.5"></i> COMPLETED';
                    }

                    setTimeout(() => {
                        window.location.href = data.redirect_url || '{{ route("adjustments.index") }}';
                    }, 1200);
                } else if (data.status === 'failed') {
                    clearInterval(pollInterval);
                    setProcessingState(false);
                    if (queueStatusSpinner) queueStatusSpinner.className = 'fas fa-times-circle text-xl text-rose-400';
                    if (bannerTitle) bannerTitle.textContent = 'Background Processing Failed';
                    if (bannerMessage) bannerMessage.textContent = data.error_message || 'An error occurred during background execution.';
                    if (bannerBadge) {
                        bannerBadge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-500/20 text-rose-300 border border-rose-500/40';
                        bannerBadge.innerHTML = '<i class="fas fa-times-circle mr-1.5"></i> FAILED';
                    }
                    alert('Background Queue Error: ' + (data.error_message || 'Operation failed'));
                }
            })
            .catch(err => {
                console.error('Polling error:', err);
            });
        };

        checkStatus();
        pollInterval = setInterval(checkStatus, 1500);
    }

    if (btnAddRow) {
        btnAddRow.addEventListener('click', function() {
            if (isProcessing) return;
            createRow();
        });
    }

    if (btnPopulateAll) {
        btnPopulateAll.addEventListener('click', function() {
            if (isProcessing) return;
            tbody.innerHTML = '';
            rowCount = 0;
            eligibleProducts.forEach(function(p) {
                createRow(p);
            });
        });
    }

    // Initialize with 1 empty row if eligible products exist
    if (tbody && eligibleProducts.length > 0) {
        createRow();
    }

    // If an active background run is already in progress, start polling immediately
    if (activeRunId) {
        startPolling(activeRunId);
    }

    // Form Submission & Queue Dispatch
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            if (isProcessing) {
                return false;
            }

            const rows = tbody.querySelectorAll('tr');
            if (rows.length === 0) {
                alert('Please add at least one product.');
                return false;
            }

            const selectedProducts = new Set();
            for (let i = 0; i < rows.length; i++) {
                const prodId = rows[i].querySelector('.product-select').value;
                if (!prodId) {
                    alert('Please select a product for all rows.');
                    return false;
                }
                if (selectedProducts.has(prodId)) {
                    alert('Duplicate product selected in row ' + (i + 1) + '. Each product can only be added once.');
                    return false;
                }
                selectedProducts.add(prodId);
            }

            // 1. Auto Fill BATCH & Serial/IMEI if not filled
            autoFillBatchAndSerials();

            // 2. Disable button & show spinner immediately
            setProcessingState(true, 'Queuing in Background...');

            // 3. Submit via AJAX
            const formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.message || 'Server returned error ' + res.status);
                }
                return data;
            })
            .then(data => {
                if (data.success && data.run_id) {
                    startPolling(data.run_id);
                } else {
                    setProcessingState(false);
                    alert(data.message || 'Failed to queue opening stock.');
                }
            })
            .catch(err => {
                console.error(err);
                setProcessingState(false);
                alert('Submission Error: ' + err.message);
            });

            return false;
        });
    }
});
</script>
@endsection
