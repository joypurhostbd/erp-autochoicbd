@extends('layouts.app')

@section('title', 'Receive Purchase Order')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-semibold text-gray-900">Receive Purchase Order #{{ $purchaseOrder->po_number }}</h1>
            <p class="mt-2 text-sm text-gray-700">Convert purchase order items to stock</p>
        </div>
        <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none">
            <a href="{{ route('purchase-orders.show', $purchaseOrder->id) }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm hover:bg-gray-50">
                Back to PO
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="mt-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-6 bg-gradient-to-r from-blue-50 to-indigo-50 border-l-4 border-blue-500 rounded-lg p-4 shadow-sm">
        <div class="flex">
            <div class="flex-shrink-0">
                <i class="fas fa-info-circle text-blue-500 text-xl"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm text-blue-800">
                    <strong>Note:</strong> One row per product (or per <strong>variant</strong> when the PO line has a variant). You can receive any quantity up to the remaining PO amount. Large quantities and serial generation are processed smoothly in the background queue.
                </p>
            </div>
        </div>
    </div>

    {{-- Background Queue Progress Banner --}}
    <div id="receive-status-banner" class="mt-6 rounded-xl border border-indigo-200 bg-gradient-to-r from-indigo-50 via-white to-blue-50 p-6 shadow-sm {{ isset($activeRun) ? '' : 'hidden' }}">
        <div class="flex items-start justify-between">
            <div class="flex items-center space-x-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-md">
                    <i class="fas fa-sync-alt fa-spin text-lg" id="receive-status-icon"></i>
                </div>
                <div>
                    <h3 class="text-base font-semibold text-gray-900" id="receive-status-title">
                        Purchase Order Receiving in Progress...
                    </h3>
                    <p class="text-xs text-gray-500" id="receive-status-subtitle">
                        Stock ledgers, product costs, batches, and serial/IMEI records are being synchronized in the background queue.
                    </p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <form method="POST" action="{{ route('purchase-orders.receive.reset', $purchaseOrder->id) }}" onsubmit="return confirm('Reset and cancel this background receive queue?');" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center rounded-lg bg-white px-2.5 py-1 text-xs font-semibold text-rose-600 shadow-sm ring-1 ring-inset ring-rose-200 hover:bg-rose-50 transition-colors">
                        <i class="fas fa-undo-alt mr-1"></i> Reset Stuck Queue
                    </button>
                </form>
                <span id="receive-progress-pct" class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-sm font-bold font-mono text-indigo-700">
                    0%
                </span>
            </div>
        </div>

        <div class="mt-4">
            <div class="flex items-center justify-between text-xs text-gray-600 mb-1.5 font-medium">
                <span id="receive-progress-details">0 / {{ number_format($purchaseOrder->items->sum('quantity')) }} units processed</span>
                <span id="receive-progress-status-badge" class="uppercase tracking-wider text-[11px] font-semibold text-indigo-600">PENDING</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-3.5 overflow-hidden shadow-inner p-0.5">
                <div id="receive-progress-bar" class="bg-gradient-to-r from-indigo-500 to-blue-600 h-2.5 rounded-full transition-all duration-500 ease-out" style="width: 0%"></div>
            </div>
        </div>
    </div>

    <form action="{{ route('purchase-orders.receive.store', $purchaseOrder->id) }}" method="POST" class="mt-8" id="receive-form">
        @csrf
        <div class="bg-white shadow rounded-lg p-6">
            <div class="mb-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">PO Information</h2>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Supplier</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $purchaseOrder->supplier->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Warehouse</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $purchaseOrder->warehouse->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Order Date</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $purchaseOrder->order_date->format('Y-m-d') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="mb-4 space-y-3">
                <h2 class="text-lg font-semibold text-gray-900">Items to Receive</h2>
                <div class="hidden flex flex-wrap items-end gap-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
                    <div class="flex items-center gap-2 flex-1 min-w-[200px] max-w-sm">
                        <label for="serial-scan-input" class="text-sm font-medium text-gray-700 whitespace-nowrap">
                            <i class="fas fa-barcode text-orange-500 mr-1"></i> Scan Serial/IMEI
                        </label>
                        <input type="text" id="serial-scan-input" autocomplete="off"
                            placeholder="Scan here – added to selected row"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm font-mono">
                    </div>
                    <span class="text-gray-400 hidden sm:inline">or</span>
                    <div class="flex items-center gap-2 flex-1 min-w-[200px] max-w-sm">
                        <label for="serial-manual-input" class="text-sm font-medium text-gray-700 whitespace-nowrap">
                            <i class="fas fa-keyboard text-gray-500 mr-1"></i> Manual entry
                        </label>
                        <input type="text" id="serial-manual-input" autocomplete="off"
                            placeholder="Type serial/IMEI and click Add"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm font-mono">
                        <button type="button" id="serial-manual-add-btn" class="shrink-0 inline-flex items-center px-3 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-orange-600 hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500">
                            Add
                        </button>
                    </div>
                </div>
                <p class="text-xs text-gray-500">Enter serial/IMEI in each row’s Serial/IMEI box (one per line or comma-separated). Leave blank to auto-generate on submit; non-batch and batch serials stored per unit (batch: under the batch).</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-300">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Product / variant</th>
                            <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Ordered</th>
                            <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Already Received</th>
                            <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Remaining</th>
                            <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Unit Cost</th>
                            <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Receive Qty *</th>
                            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Batch Info</th>
                            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Serial/IMEI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @foreach($groupedRows as $groupIndex => $group)
                        @php
                            $product = $group['product'];
                            $groupVariant = $group['variant'] ?? null;
                            $unitMultiplier = $groupVariant ? $groupVariant->unitMultiplier() : 1;
                            $itemsInGroup = $group['items'];
                            $firstEntry = $itemsInGroup[0];
                            $firstIndex = $firstEntry['index'];
                            $hasBatchTracking = ($product instanceof \App\Modules\Product\Models\Product)
                                ? $product->hasBatchTracking()
                                : ($product && isset($product->attributes['batch_tracking']) && ($product->attributes['batch_tracking']['enabled'] ?? false));
                            $batchConfig = ($product instanceof \App\Modules\Product\Models\Product)
                                ? $product->getBatchConfig()
                                : ($hasBatchTracking ? ($product->attributes['batch_tracking'] ?? []) : []);
                            $requireBatch = ($product instanceof \App\Modules\Product\Models\Product)
                                ? $product->requireBatchOnPurchase()
                                : ($hasBatchTracking && ($batchConfig['require_batch_on_purchase'] ?? false));
                            $trackManufacturing = $hasBatchTracking && ($batchConfig['track_manufacturing_date'] ?? true);
                            $trackExpiry = ($product instanceof \App\Modules\Product\Models\Product)
                                ? $product->trackExpiryDate()
                                : ($hasBatchTracking && !empty($batchConfig['track_expiry_date']));
                            $autoCalculateExpiry = $hasBatchTracking && ($batchConfig['auto_calculate_expiry'] ?? true);
                            $defaultExpiryDays = $batchConfig['default_expiry_days'] ?? 365;
                            $totalRemaining = $group['total_remaining'];
                            $itemIndices = array_column($itemsInGroup, 'index');
                            $remainings = array_column($itemsInGroup, 'remaining');
                        @endphp
                        <tr class="batch-row product-group-row" data-product-id="{{ $product->id }}" data-unit-multiplier="{{ $unitMultiplier }}" data-has-batch-tracking="{{ $hasBatchTracking ? '1' : '0' }}" data-require-batch="{{ $requireBatch ? '1' : '0' }}" data-auto-calculate-expiry="{{ $autoCalculateExpiry ? '1' : '0' }}" data-default-expiry-days="{{ $defaultExpiryDays }}" data-remaining="{{ $totalRemaining }}" data-item-indices="{{ implode(',', $itemIndices) }}" data-remainings="{{ implode(',', $remainings) }}" data-row-index="{{ $firstIndex }}">
                            <td class="py-4 pl-4 pr-3 text-sm text-gray-900 sm:pl-6">
                                <div class="font-medium">{{ $product->name ?? 'N/A' }}</div>
                                @if($groupVariant)
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-violet-100 text-violet-900">
                                            <i class="fas fa-tags mr-1"></i>{{ $groupVariant->display_name }}
                                        </span>
                                        @if($groupVariant->sku)
                                            <span class="text-xs text-gray-500">SKU: {{ $groupVariant->sku }}</span>
                                        @endif
                                    </div>
                                @elseif(!empty($group['variant_id']))
                                    <div class="mt-1 text-xs text-amber-700">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>Variant #{{ $group['variant_id'] }} (record missing — stock still applies to this line)
                                    </div>
                                @endif
                                @if($hasBatchTracking)
                                    <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800">
                                        <i class="fas fa-layer-group mr-1"></i>Batch Tracked
                                    </span>
                                @endif
                                @foreach($itemsInGroup as $entry)
                                <input type="hidden" name="items[{{ $entry['index'] }}][id]" value="{{ $entry['item']->id }}">
                                <input type="hidden" name="items[{{ $entry['index'] }}][product_id]" value="{{ $entry['item']->product_id }}">
                                @endforeach
                            </td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-right">
                                {{ number_format($group['total_ordered'], 2) }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-right">
                                {{ number_format($group['total_received'], 2) }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900 text-right">
                                {{ number_format($totalRemaining, 2) }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-right">
                                {{ number_format($firstEntry['item']->unit_cost, 2) }} BDT
                            </td>
                            @php
                                $receiveQtyMax = $totalRemaining;
                                $defaultReceiveQty = $receiveQtyMax > 0 ? $receiveQtyMax : 0;
                            @endphp
                            <td class="whitespace-nowrap px-3 py-4 text-sm">
                                <input type="number" step="0.01" id="product-receive-qty-{{ $groupIndex }}" value="{{ $defaultReceiveQty }}" min="0" max="{{ $receiveQtyMax }}"
                                    class="product-receive-qty-input block w-24 rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm text-right smooth-transition"
                                    required>
                                <p class="mt-1 text-[11px] text-indigo-700 receive-base-qty-preview">Base qty: {{ number_format($defaultReceiveQty * $unitMultiplier, 2) }}</p>
                                @foreach($itemsInGroup as $entry)
                                <input type="hidden" name="items[{{ $entry['index'] }}][received_quantity]" class="item-received-qty-hidden" data-index="{{ $entry['index'] }}" value="{{ $entry['remaining'] > 0 ? min($entry['remaining'], $defaultReceiveQty) : 0 }}">
                                @endforeach
                            </td>
                            <td class="px-3 py-4 text-sm">
                                @if($hasBatchTracking)
                                    <div class="batch-info-section space-y-2 min-w-[300px]">
                                        <p class="text-xs text-gray-600 mb-1">One batch for this product — all received qty and serials below.</p>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                                Batch Number @if($requireBatch)<span class="text-red-500">*</span>@endif
                                            </label>
                                            <input type="text" name="items[{{ $firstIndex }}][batch_number]" 
                                                value="{{ old('items.'.$firstIndex.'.batch_number', $group['existing_batch_number'] ?? '') }}"
                                                class="batch-number-input block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-xs @if($requireBatch) required @endif"
                                                placeholder="Enter or scan; leave blank to reuse existing batch">
                                        </div>
                                        @if($trackManufacturing)
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700 mb-1">
                                                    Manufacturing Date
                                                </label>
                                                <input type="date" name="items[{{ $firstIndex }}][manufacturing_date]" 
                                                    class="manufacturing-date-input block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-xs"
                                                    value="{{ old('items.'.$firstIndex.'.manufacturing_date', date('Y-m-d')) }}">
                                            </div>
                                        @endif
                                        @if($trackExpiry)
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700 mb-1">
                                                    Expiry Date (optional)
                                                </label>
                                                <input type="date" name="items[{{ $firstIndex }}][expiry_date]" 
                                                    class="expiry-date-input block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-xs"
                                                    value="{{ old('items.'.$firstIndex.'.expiry_date') }}">
                                            </div>
                                        @endif
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                                Notes (Optional)
                                            </label>
                                            <input type="text" name="items[{{ $firstIndex }}][batch_notes]" 
                                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-xs"
                                                placeholder="Batch notes">
                                        </div>
                                        <div class="pt-2 border-t border-gray-200 mt-2">
                                            <label class="block text-xs font-medium text-gray-700 mb-1">
                                                Serial/IMEI (optional, under this batch)
                                            </label>
                                            <textarea name="items[{{ $firstIndex }}][serial_imei]" rows="2" placeholder="One per line or comma-separated"
                                                class="serial-imei-input block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-xs font-mono"
                                                data-row-index="{{ $firstIndex }}">{{ old('items.'.$firstIndex.'.serial_imei', '') }}</textarea>
                                            <p class="mt-0.5 text-xs text-gray-500">Serials stored under this batch. Leave blank to auto-generate when you submit Receive.</p>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">No batch tracking</span>
                                @endif
                            </td>
                            <td class="px-3 py-4 text-sm">
                                @if($hasBatchTracking)
                                    <span class="text-xs text-gray-400">See Batch Info column</span>
                                @else
                                    <span class="block mb-1 text-xs text-gray-500">Serial/IMEI (required)</span>
                                    <textarea name="items[{{ $firstIndex }}][serial_imei]" rows="2" placeholder="One per line or comma-separated (required)"
                                        class="serial-imei-input block w-full min-w-[140px] rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-xs font-mono"
                                        data-row-index="{{ $firstIndex }}">{{ old('items.'.$firstIndex.'.serial_imei', '') }}</textarea>
                                    <p class="mt-0.5 text-xs text-gray-500">Serial/IMEI count will update Receive Qty automatically.</p>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6 flex justify-end space-x-3">
                <a href="{{ route('purchase-orders.show', $purchaseOrder->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                    <i class="fas fa-times mr-2"></i> Cancel
                </a>
                <button type="submit" id="btn-submit-receive" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 smooth-transition">
                    <i class="fas fa-check-circle mr-2"></i> Receive Items & Update Stock
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
@include('partials.bind-quantity-input-clamp')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const receiveForm = document.querySelector('form');
    // Serial/IMEI scan: append scanned value to the target row's textarea
    const serialScanInput = document.getElementById('serial-scan-input');
    const serialInputs = document.querySelectorAll('.serial-imei-input');
    const receivedQtyInputs = document.querySelectorAll('.received-quantity-input');
    const batchRows = document.querySelectorAll('.batch-row');

    function getTargetSerialRow() {
        const active = document.activeElement;
        if (active && active.classList.contains('serial-imei-input')) {
            return active;
        }
        if (active && (active.classList.contains('received-quantity-input') || active.classList.contains('product-receive-qty-input'))) {
            const row = active.closest('tr');
            return row ? row.querySelector('.serial-imei-input') : null;
        }
        var firstWithQty = null;
        document.querySelectorAll('tr.batch-row').forEach(function(tr) {
            var qtyInput = tr.querySelector('.product-receive-qty-input') || tr.querySelector('.received-quantity-input');
            if (qtyInput && parseFloat(qtyInput.value) > 0 && !firstWithQty) {
                firstWithQty = tr.querySelector('.serial-imei-input');
            }
        });
        return firstWithQty || (serialInputs.length ? serialInputs[0] : null);
    }

    function appendSerialToTargetRow(value) {
        value = (value || '').toString().trim();
        if (!value) return;
        var textarea = getTargetSerialRow();
        if (!textarea) {
            if (serialInputs.length) textarea = serialInputs[0];
            else return;
        }
        var current = (textarea.value || '').trim();
        var newLine = current ? '\n' + value : value;
        textarea.value = current + newLine;
        // When user scans/adds a serial, keep quantity and serials in sync
        syncRowQuantityFromSerials(textarea.closest('tr'));
    }

    // Count serials in a textarea (split by whitespace/comma/newline)
    function countSerials(text) {
        const trimmed = (text || '').trim();
        if (!trimmed) return 0;
        return trimmed.split(/[\s,]+/).filter(Boolean).length;
    }

    function getRowReceiveLimit(row) {
        const remainings = (row.dataset.remainings || '').split(',').map(function (r) { return parseFloat(r) || 0; });
        return remainings.reduce(function (a, b) { return a + b; }, 0);
    }

    // Distribute product receive qty across line items (by remaining order)
    function distributeProductReceiveQty(row) {
        const totalInput = row.querySelector('.product-receive-qty-input');
        const hiddenInputs = row.querySelectorAll('.item-received-qty-hidden');
        if (!totalInput || !hiddenInputs.length) return;
        const remainings = (row.dataset.remainings || '').split(',').map(function (r) { return parseFloat(r) || 0; });
        let totalRequested = parseFloat(totalInput.value) || 0;
        totalRequested = Math.max(0, Math.min(totalRequested, getRowReceiveLimit(row)));
        let left = totalRequested;
        hiddenInputs.forEach(function (input, i) {
            const rem = remainings[i] || 0;
            const assign = Math.min(rem, left);
            input.value = assign;
            left -= assign;
        });
        updateRowBaseQtyPreview(row);
    }

    function getUnitMultiplier(row) {
        const m = parseFloat(row.dataset.unitMultiplier || '1');
        return isNaN(m) || m <= 0 ? 1 : m;
    }

    function updateRowBaseQtyPreview(row) {
        if (!row) return;
        const qtyInput = row.querySelector('.product-receive-qty-input') || row.querySelector('.received-quantity-input');
        const preview = row.querySelector('.receive-base-qty-preview');
        if (!qtyInput || !preview) return;
        const qty = Math.max(0, parseFloat(qtyInput.value) || 0);
        const baseQty = qty * getUnitMultiplier(row);
        preview.textContent = 'Base qty: ' + baseQty.toFixed(2);
    }

    // Sync Receive Qty with number of serials for non-batch products (product-group rows use product-receive-qty-input)
    function syncRowQuantityFromSerials(row) {
        if (!row) return;
        const hasBatchTracking = row.dataset.hasBatchTracking === '1';
        if (hasBatchTracking) return;

        const serialInput = row.querySelector('.serial-imei-input');
        const qtyInput = row.querySelector('.product-receive-qty-input') || row.querySelector('.received-quantity-input');
        if (!serialInput || !qtyInput) return;

        const maxRemaining = parseFloat(row.dataset.remaining || qtyInput.max || '0') || 0;
        const serialCount = countSerials(serialInput.value);
        const multiplier = getUnitMultiplier(row);
        const qtyFromSerials = multiplier > 0 ? (serialCount / multiplier) : serialCount;
        const newQty = qtyFromSerials <= 0 ? 0 : Math.min(qtyFromSerials, maxRemaining || qtyFromSerials);
        qtyInput.value = newQty;
        if (row.classList.contains('product-group-row')) {
            distributeProductReceiveQty(row);
        } else {
            updateRowBaseQtyPreview(row);
        }
    }

    // On load and when product receive qty changes, distribute to hidden item received_quantity inputs
    document.querySelectorAll('.product-group-row').forEach(function(row) {
        const totalInput = row.querySelector('.product-receive-qty-input');
        if (totalInput) {
            bindQuantityInputClamp(totalInput, function () {
                return getRowReceiveLimit(row);
            }, {
                integerOnly: false,
                onClamp: function () {
                    distributeProductReceiveQty(row);
                }
            });
        } else {
            distributeProductReceiveQty(row);
            updateRowBaseQtyPreview(row);
        }
    });

    if (serialScanInput) {
        serialScanInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                var value = this.value.trim();
                if (value) {
                    appendSerialToTargetRow(value);
                    this.value = '';
                }
            }
        });
        serialScanInput.addEventListener('paste', function(e) {
            e.preventDefault();
            var value = (e.clipboardData || window.clipboardData).getData('text').trim();
            if (value) {
                appendSerialToTargetRow(value);
                this.value = '';
            }
        });
        serialScanInput.focus();
    }

    var serialManualInput = document.getElementById('serial-manual-input');
    var serialManualAddBtn = document.getElementById('serial-manual-add-btn');
    function addManualSerial() {
        if (!serialManualInput) return;
        var value = serialManualInput.value.trim();
        if (value) {
            appendSerialToTargetRow(value);
            serialManualInput.value = '';
            serialManualInput.focus();
        }
    }
    if (serialManualAddBtn) {
        serialManualAddBtn.addEventListener('click', addManualSerial);
    }
    if (serialManualInput) {
        serialManualInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addManualSerial();
            }
        });
    }

    // Auto-sync quantity when user edits Serial/IMEI manually (non-batch products)
    serialInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            const row = this.closest('tr');
            // Debounce slightly via requestAnimationFrame so fast typing doesn't spam
            window.requestAnimationFrame(function() {
                syncRowQuantityFromSerials(row);
            });
        });
    });

    // Clicking on a row focuses its Serial/IMEI box (easier manual entry)
    batchRows.forEach(function(row) {
        row.addEventListener('click', function(e) {
            if (e.target.closest('textarea, input, button, select')) return;
            const serialInput = row.querySelector('.serial-imei-input');
            if (serialInput) serialInput.focus();
        });
    });

    // Serials are only auto-generated on the server when you submit Receive (if not manually added or scanned).

    // Auto-generate batch numbers and calculate expiry dates
    batchRows.forEach(row => {
        const hasBatchTracking = row.dataset.hasBatchTracking === '1';
        if (!hasBatchTracking) return;
        
        const requireBatch = row.dataset.requireBatch === '1';
        const autoCalculateExpiry = row.dataset.autoCalculateExpiry === '1';
        const defaultExpiryDays = parseInt(row.dataset.defaultExpiryDays) || 365;
        
        const batchNumberInput = row.querySelector('.batch-number-input');
        const manufacturingDateInput = row.querySelector('.manufacturing-date-input');
        const expiryDateInput = row.querySelector('.expiry-date-input');
        const receivedQtyInput = row.querySelector('.product-receive-qty-input') || row.querySelector('.received-quantity-input');
        const productId = row.dataset.productId;
        
        // Auto-generate batch number if empty
        if (batchNumberInput && !batchNumberInput.value) {
            const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
            const random = Math.random().toString(36).substring(2, 6).toUpperCase();
            batchNumberInput.value = `BATCH-${date}-${random}`;
        }
        
        // Set default manufacturing date to today if empty
        if (manufacturingDateInput && !manufacturingDateInput.value) {
            manufacturingDateInput.value = new Date().toISOString().slice(0, 10);
        }
        
        // Auto-calculate expiry date from manufacturing date (only when user changes mfg date; default is blank)
        if (autoCalculateExpiry && manufacturingDateInput && expiryDateInput) {
            function calculateExpiry() {
                if (manufacturingDateInput.value) {
                    const mfgDate = new Date(manufacturingDateInput.value);
                    mfgDate.setDate(mfgDate.getDate() + defaultExpiryDays);
                    expiryDateInput.value = mfgDate.toISOString().slice(0, 10);
                }
            }
            manufacturingDateInput.addEventListener('change', calculateExpiry);
        }
        
        // Validate batch number if required
        if (requireBatch && batchNumberInput) {
            batchNumberInput.required = true;
            batchNumberInput.addEventListener('blur', function() {
                if (!this.value.trim()) {
                    this.classList.add('border-red-500');
                    this.setCustomValidity('Batch number is required for this product');
                } else {
                    this.classList.remove('border-red-500');
                    this.setCustomValidity('');
                }
            });
        }
    });

    const btnSubmit = document.getElementById('btn-submit-receive');
    const statusBanner = document.getElementById('receive-status-banner');
    const progressBar = document.getElementById('receive-progress-bar');
    const progressPct = document.getElementById('receive-progress-pct');
    const progressDetails = document.getElementById('receive-progress-details');
    const progressStatusBadge = document.getElementById('receive-progress-status-badge');
    const statusIcon = document.getElementById('receive-status-icon');
    let pollInterval = null;
    let isProcessing = false;

    function setProcessingState(processing, statusText = 'Processing in Background Queue...') {
        isProcessing = processing;
        if (btnSubmit) {
            if (processing) {
                btnSubmit.disabled = true;
                btnSubmit.classList.add('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
                btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> ' + statusText;
            } else {
                btnSubmit.disabled = false;
                btnSubmit.classList.remove('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
                btnSubmit.innerHTML = '<i class="fas fa-check-circle mr-2"></i> Receive Items & Update Stock';
            }
        }
        if (statusBanner) {
            if (processing) {
                statusBanner.classList.remove('hidden');
                statusBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
    }

    function updateProgressUI(data) {
        const pct = Math.min(100, Math.max(0, parseInt(data.percentage) || 0));
        if (progressBar) progressBar.style.width = pct + '%';
        if (progressPct) progressPct.textContent = pct + '%';
        if (progressDetails && data.total_units !== undefined) {
            progressDetails.textContent = `${(data.processed_units || 0).toLocaleString()} / ${data.total_units.toLocaleString()} units processed`;
        }
        if (progressStatusBadge) {
            progressStatusBadge.textContent = (data.status || 'PROCESSING').toUpperCase();
        }

        if (data.status === 'completed') {
            if (progressBar) {
                progressBar.style.width = '100%';
                progressBar.classList.remove('from-indigo-500', 'to-blue-600');
                progressBar.classList.add('from-green-500', 'to-emerald-600');
            }
            if (progressPct) {
                progressPct.textContent = '100%';
                progressPct.classList.remove('bg-indigo-100', 'text-indigo-700');
                progressPct.classList.add('bg-green-100', 'text-green-800');
            }
            if (statusIcon) {
                statusIcon.className = 'fas fa-check text-lg';
            }
            if (progressStatusBadge) {
                progressStatusBadge.textContent = 'COMPLETED';
                progressStatusBadge.className = 'uppercase tracking-wider text-[11px] font-semibold text-green-600';
            }
        } else if (data.status === 'failed') {
            if (statusIcon) {
                statusIcon.className = 'fas fa-exclamation-triangle text-lg text-red-500';
            }
            if (progressStatusBadge) {
                progressStatusBadge.textContent = 'FAILED';
                progressStatusBadge.className = 'uppercase tracking-wider text-[11px] font-semibold text-red-600';
            }
        }
    }

    function pollStatus(runId) {
        if (pollInterval) clearInterval(pollInterval);

        const statusUrl = "{{ url('/purchase-orders/receive/status') }}/" + runId;

        pollInterval = setInterval(function() {
            fetch(statusUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                updateProgressUI(data);

                if (data.status === 'completed') {
                    clearInterval(pollInterval);
                    setTimeout(function() {
                        window.location.href = data.redirect_url || "{{ route('purchase-orders.show', $purchaseOrder->id) }}";
                    }, 1200);
                } else if (data.status === 'failed') {
                    clearInterval(pollInterval);
                    setProcessingState(false);
                    alert('Background Queue Error: ' + (data.error_message || 'An error occurred during receiving.'));
                }
            })
            .catch(err => {
                console.error('Polling error:', err);
            });
        }, 1500);
    }

    @if(isset($activeRun))
        setProcessingState(true, 'Processing in Background Queue...');
        pollStatus({{ $activeRun->id }});
    @endif

    // Form submission validation & AJAX queue dispatch
    const form = receiveForm;
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            if (isProcessing) return;

            let isValid = true;
            let firstInvalid = null;
            batchRows.forEach(row => {
                const hasBatchTracking = row.dataset.hasBatchTracking === '1';
                const requireBatch = row.dataset.requireBatch === '1';
                const receivedQtyInput = row.querySelector('.product-receive-qty-input') || row.querySelector('.received-quantity-input');
                const serialInput = row.querySelector('.serial-imei-input');
                const receivedQty = receivedQtyInput ? parseFloat(receivedQtyInput.value) : 0;

                if (receivedQty <= 0) return;

                // Batch products: require batch number if requireBatch; serial/IMEI is optional
                if (hasBatchTracking) {
                    if (requireBatch) {
                        const batchNumberInput = row.querySelector('.batch-number-input');
                        if (batchNumberInput && !batchNumberInput.value.trim()) {
                            batchNumberInput.classList.add('border-red-500');
                            if (!firstInvalid) firstInvalid = batchNumberInput;
                            isValid = false;
                        }
                    }
                    return;
                }

                // Non-batch: serial/IMEI optional; server auto-generates on submit if left blank
                if (serialInput) serialInput.classList.remove('border-red-500');
            });

            if (!isValid) {
                if (firstInvalid) firstInvalid.focus();
                alert('Please fix the errors above (e.g. batch number required where indicated).');
                return;
            }

            setProcessingState(true);
            if (statusBanner) statusBanner.classList.remove('hidden');
            if (progressBar) progressBar.style.width = '5%';
            if (progressPct) progressPct.textContent = '5%';

            const formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => {
                if (!res.ok) {
                    return res.json().then(json => { throw json; });
                }
                return res.json();
            })
            .then(data => {
                if (data.run_id) {
                    pollStatus(data.run_id);
                } else if (data.redirect_url) {
                    window.location.href = data.redirect_url;
                } else {
                    window.location.href = "{{ route('purchase-orders.show', $purchaseOrder->id) }}";
                }
            })
            .catch(err => {
                setProcessingState(false);
                let msg = 'Failed to submit purchase order receive.';
                if (err && err.message) {
                    msg = err.message;
                } else if (err && err.errors) {
                    msg = Object.values(err.errors).flat().join('\n');
                }
                alert(msg);
            });
        });
    }
});
</script>
@endpush

@endsection



