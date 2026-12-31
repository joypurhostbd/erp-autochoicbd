@extends('layouts.app')

@section('title', 'Batch Details - ' . $batch->batch_number)

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-6">
    <div class="sm:flex sm:items-center sm:justify-between mb-6">
        <div class="flex items-center space-x-3">
            <a href="{{ route('batches.index') }}" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left text-lg"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Batch: <span class="font-mono text-orange-600">{{ $batch->batch_number }}</span></h1>
                <p class="mt-1 text-sm text-gray-600">Batch details, available stock, sold items, and stock ledger entries</p>
            </div>
        </div>
        <div class="mt-4 sm:mt-0 flex space-x-2">
            @if($batch->product_id)
            <a href="{{ route('products.show', $batch->product_id) }}" class="inline-flex items-center px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 smooth-transition font-medium text-sm">
                <i class="fas fa-box mr-2"></i>View Product
            </a>
            @endif
            <a href="{{ route('batches.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                Back to Batches
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Batch & Product Details -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Main Batch Info Card -->
            <div class="bg-white shadow-lg rounded-xl p-6 border border-gray-100">
                <div class="flex items-center justify-between pb-4 mb-5 border-b border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-layer-group text-teal-600"></i> Batch Information &amp; Origin
                    </h2>
                    <div>
                        @php $status = $batch->expiry_status; @endphp
                        @if($status === 'expired')
                            <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold bg-red-100 text-red-800">
                                <i class="fas fa-exclamation-circle text-xs"></i> Expired
                            </span>
                        @elseif($status === 'expiring_soon')
                            <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold bg-yellow-100 text-yellow-800">
                                <i class="fas fa-clock text-xs"></i> Expiring Soon
                            </span>
                        @elseif($status === 'expiring_soon_30')
                            <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold bg-orange-100 text-orange-800">
                                <i class="fas fa-clock text-xs"></i> Expiring in 30 Days
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold bg-green-100 text-green-800">
                                <i class="fas fa-check-circle text-xs"></i> Valid Batch
                            </span>
                        @endif
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <!-- Batch Number -->
                    <div class="bg-gray-50/70 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Batch Number</dt>
                        <dd class="mt-1 text-sm font-bold text-gray-900 font-mono text-orange-600">{{ $batch->batch_number }}</dd>
                    </div>

                    <!-- Product Name & Identifiers -->
                    <div class="bg-gray-50/70 p-3.5 rounded-lg border border-gray-100 sm:col-span-2">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Product Name</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            @if($batch->product)
                                <a href="{{ route('products.show', $batch->product_id) }}" class="text-orange-600 hover:text-orange-700 font-bold hover:underline">
                                    {{ $batch->product->name }}
                                </a>
                                <div class="flex items-center gap-3 mt-1 text-xs text-gray-500 font-mono">
                                    <span><strong>SKU:</strong> {{ $batch->product->sku ?? 'N/A' }}</span>
                                    @if(!empty($batch->product->barcode))
                                        <span>· <strong>Barcode:</strong> {{ $batch->product->barcode }}</span>
                                    @endif
                                </div>
                            @else
                                <span class="text-gray-400">N/A</span>
                            @endif
                        </dd>
                    </div>

                    <!-- Warehouse -->
                    <div class="bg-gray-50/70 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Warehouse Location</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900 flex items-center gap-1.5">
                            <i class="fas fa-warehouse text-gray-400 text-xs"></i>
                            {{ $batch->warehouse->name ?? 'N/A' }}
                        </dd>
                    </div>

                    <!-- Category & Brand -->
                    <div class="bg-gray-50/70 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Category / Brand</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            {{ $batch->product->category->name ?? 'Uncategorized' }}
                            @if(!empty($batch->product->brand?->name))
                                <span class="text-xs text-gray-500">({{ $batch->product->brand->name }})</span>
                            @endif
                        </dd>
                    </div>

                    <!-- Stock Quantity & Tracking -->
                    <div class="bg-gray-50/70 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Available Stock</dt>
                        <dd class="mt-1 text-base font-extrabold text-teal-700">
                            {{ number_format((float)$batch->quantity, 2) }} {{ $batch->product->unit ?? 'pcs' }}
                            @if($batch->productSerials->isNotEmpty())
                                <span class="text-xs font-normal text-gray-600 block mt-0.5 font-mono">({{ $availableSerials->count() }} Serials Available)</span>
                            @endif
                        </dd>
                    </div>

                    <!-- Supplier Details (NEW) -->
                    <div class="bg-blue-50/50 p-3.5 rounded-lg border border-blue-100 sm:col-span-2">
                        <dt class="text-xs font-semibold text-blue-800 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fas fa-truck text-blue-600"></i> Supplier Details
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            @if(isset($purchaseOrder) && $purchaseOrder->supplier)
                                <div class="font-bold text-gray-900 flex items-center gap-2">
                                    <a href="{{ route('suppliers.show', $purchaseOrder->supplier->id) }}" class="text-blue-700 hover:underline">
                                        {{ $purchaseOrder->supplier->name }}
                                    </a>
                                </div>
                                <div class="text-xs text-gray-600 flex flex-wrap items-center gap-3 mt-1">
                                    @if(!empty($purchaseOrder->supplier->phone))
                                        <span><i class="fas fa-phone-alt text-gray-400 mr-1"></i> {{ $purchaseOrder->supplier->phone }}</span>
                                    @endif
                                    @if(!empty($purchaseOrder->supplier->email))
                                        <span><i class="fas fa-envelope text-gray-400 mr-1"></i> {{ $purchaseOrder->supplier->email }}</span>
                                    @endif
                                </div>
                            @else
                                <span class="text-gray-500">Direct / Opening Stock Batch</span>
                            @endif
                        </dd>
                    </div>

                    <!-- PO Reference (NEW) -->
                    <div class="bg-blue-50/50 p-3.5 rounded-lg border border-blue-100">
                        <dt class="text-xs font-semibold text-blue-800 uppercase tracking-wider">Purchase Order (PO)</dt>
                        <dd class="mt-1 text-sm">
                            @if(isset($purchaseOrder) && $purchaseOrder->po_number)
                                <a href="{{ route('purchase-orders.show', $purchaseOrder->id) }}" class="font-mono font-bold text-orange-600 hover:underline inline-flex items-center gap-1">
                                    {{ $purchaseOrder->po_number }}
                                    <i class="fas fa-external-link-alt text-xs"></i>
                                </a>
                                <span class="inline-flex items-center ml-1 px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">
                                    {{ ucfirst($purchaseOrder->status) }}
                                </span>
                            @else
                                <span class="text-gray-500 font-mono">N/A</span>
                            @endif
                        </dd>
                    </div>

                    <!-- Purchase Cost Breakdown (NEW) -->
                    <div class="bg-amber-50/50 p-3.5 rounded-lg border border-amber-100 sm:col-span-3">
                        <dt class="text-xs font-semibold text-amber-800 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <i class="fas fa-receipt text-amber-600"></i> Purchase Cost &amp; Discount Breakdown
                        </dt>
                        <dd class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-sm">
                            <div>
                                <span class="text-xs text-gray-500 block">Base Unit Cost:</span>
                                <span class="font-bold text-gray-900">{{ number_format((float)$baseUnitCost, 2) }} BDT</span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 block">Line Discount:</span>
                                <span class="font-semibold text-green-700">
                                    @if($lineDiscountAmount > 0)
                                        -{{ number_format((float)$perUnitLineDiscount, 2) }} BDT ({{ number_format((float)$lineDiscountRate, 2) }}%)
                                    @else
                                        0.00 BDT
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 block">Order Discount:</span>
                                <span class="font-semibold text-green-700">
                                    @if(($perUnitOrderDiscount ?? 0) > 0)
                                        -{{ number_format((float)$perUnitOrderDiscount, 2) }} BDT
                                    @else
                                        0.00 BDT
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 block">Effective Net Unit Cost:</span>
                                <span class="font-extrabold text-orange-600">{{ number_format((float)$netUnitCost, 2) }} BDT</span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 block">Total Net Stock Cost:</span>
                                <span class="font-bold text-gray-900">{{ number_format((float)$totalBatchStockValue, 2) }} BDT</span>
                            </div>
                        </dd>
                    </div>

                    <!-- Manufacturing Date -->
                    <div class="bg-gray-50/70 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Manufacturing Date</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">{{ $batch->manufacturing_date?->format('Y-m-d') ?? 'N/A' }}</dd>
                    </div>

                    <!-- Expiry Date -->
                    <div class="bg-gray-50/70 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Expiry Date</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            @if($batch->expiry_date)
                                <span class="font-medium">{{ $batch->expiry_date->format('Y-m-d') }}</span>
                                @php $daysUntilExpiry = $batch->daysUntilExpiry(); @endphp
                                @if($daysUntilExpiry !== null)
                                    <span class="ml-1.5 text-xs font-medium px-2 py-0.5 rounded-full
                                        {{ $daysUntilExpiry < 0 ? 'bg-red-100 text-red-800' : ($daysUntilExpiry < 30 ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800') }}">
                                        {{ $daysUntilExpiry > 0 ? $daysUntilExpiry . ' days left' : 'Expired' }}
                                    </span>
                                @endif
                            @else
                                <span class="text-gray-500">No expiry</span>
                            @endif
                        </dd>
                    </div>

                    <!-- Received Date -->
                    <div class="bg-gray-50/70 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Received Date</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">{{ $batch->received_date?->format('Y-m-d') ?? 'N/A' }}</dd>
                    </div>

                    @if($batch->notes)
                    <div class="sm:col-span-3 bg-gray-50/70 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Notes</dt>
                        <dd class="mt-1 text-sm text-gray-900 whitespace-pre-wrap">{{ $batch->notes }}</dd>
                    </div>
                    @endif
                </dl>
            </div>

            <!-- CARD 1: Available Serials / IMEI -->
            <div class="bg-white shadow-lg rounded-xl p-6 border border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-green-600"></i> Available Serials / IMEI in Stock
                    </span>
                    <span class="text-xs font-semibold text-green-800 bg-green-100 px-3 py-1 rounded-full">
                        Available: {{ $availableSerials->count() }} Serials
                    </span>
                </h2>
                @if($availableSerials->isEmpty())
                    <p class="text-sm text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-4 py-3">No available serial or IMEI numbers in this batch.</p>
                @else
                    <div class="rounded-lg border border-gray-200 overflow-hidden max-h-80 overflow-y-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50 sticky top-0">
                                <tr>
                                    <th scope="col" class="py-2.5 pl-4 pr-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">#</th>
                                    <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Serial / IMEI</th>
                                    @if($availableSerials->contains(fn($s) => $s->variant_id))
                                    <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Variant</th>
                                    @endif
                                    <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Warehouse</th>
                                    <th scope="col" class="px-3 py-2.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">Unit Selling Price</th>
                                    <th scope="col" class="py-2.5 pl-2 pr-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wide">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach($availableSerials->values() as $index => $serial)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="py-2 pl-4 pr-2 text-xs text-gray-500">{{ $index + 1 }}</td>
                                    <td class="px-3 py-2 text-sm font-mono text-gray-900 font-bold flex items-center gap-2">
                                        <span>{{ $serial->serial_number }}</span>
                                        <button type="button" onclick="navigator.clipboard.writeText('{{ $serial->serial_number }}'); alert('Copied Serial: {{ $serial->serial_number }}');" title="Copy Serial" class="text-gray-400 hover:text-orange-600 transition-colors">
                                            <i class="fas fa-copy text-xs"></i>
                                        </button>
                                    </td>
                                    @if($availableSerials->contains(fn($s) => $s->variant_id))
                                    <td class="px-3 py-2 text-xs text-gray-600">{{ $serial->variant->display_name ?? $serial->variant->name ?? '—' }}</td>
                                    @endif
                                    <td class="px-3 py-2 text-xs text-gray-600">{{ $serial->warehouse->name ?? '—' }}</td>
                                    <td class="px-3 py-2 text-xs font-bold text-gray-900 text-right">
                                        {{ number_format((float)$currentSellingPrice, 2) }} BDT
                                    </td>
                                    <td class="py-2 pl-2 pr-4 text-xs text-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                            <i class="fas fa-check-circle text-xs"></i> Available
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- CARD 2: Sold Serials & Outbound Sales History (NEW CARD) -->
            <div class="bg-white shadow-lg rounded-xl p-6 border border-red-100">
                <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <i class="fas fa-shopping-cart text-red-600"></i> Sold Serials &amp; Outbound Sales History
                    </span>
                    <span class="text-xs font-semibold text-red-800 bg-red-100 px-3 py-1 rounded-full">
                        Sold / Dispensed: {{ $soldSerials->count() + $soldSalesItems->count() + $stockOutLedgers->count() }}
                    </span>
                </h2>

                @if($soldSerials->isEmpty() && $soldSalesItems->isEmpty() && $stockOutLedgers->isEmpty())
                    <p class="text-sm text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-4 py-3">No sold serials or sales records for this batch yet.</p>
                @else
                    @if($soldSalesItems->isNotEmpty())
                    <div class="mb-4">
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Sold Sales Items (POS / Orders)</h3>
                        <div class="rounded-lg border border-red-200 overflow-hidden max-h-72 overflow-y-auto mb-4">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-red-50 sticky top-0">
                                    <tr>
                                        <th scope="col" class="py-2.5 pl-4 pr-2 text-left text-xs font-semibold text-red-900 uppercase">#</th>
                                        <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-red-900 uppercase">Serial / IMEI</th>
                                        <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-red-900 uppercase">Order / Sale #</th>
                                        <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-red-900 uppercase">Customer</th>
                                        <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-red-900 uppercase">Date</th>
                                        <th scope="col" class="px-3 py-2.5 text-right text-xs font-semibold text-red-900 uppercase">Price</th>
                                        <th scope="col" class="py-2.5 pl-2 pr-4 text-left text-xs font-semibold text-red-900 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    @foreach($soldSalesItems as $index => $item)
                                    <tr class="hover:bg-red-50/50">
                                        <td class="py-2 pl-4 pr-2 text-xs text-gray-500">{{ $index + 1 }}</td>
                                        <td class="px-3 py-2 text-sm font-mono text-gray-900 font-semibold">{{ $item->serial_imei ?: ($item->getSerialOrBatchDisplayAttribute()) }}</td>
                                        <td class="px-3 py-2 text-xs font-mono text-gray-700">
                                            @if($item->salesOrder)
                                                <a href="{{ route('sales-orders.show', $item->sales_order_id) }}" target="_blank" class="text-orange-600 hover:underline">
                                                    {{ $item->salesOrder->order_number }}
                                                </a>
                                            @else
                                                POS Sale
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-xs text-gray-600">{{ $item->salesOrder && $item->salesOrder->customer ? $item->salesOrder->customer->name : 'Walk-in Customer' }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-600">{{ $item->created_at->format('Y-m-d H:i') }}</td>
                                        <td class="px-3 py-2 text-xs text-right font-bold text-gray-900">{{ number_format((float)$item->unit_price, 2) }} BDT</td>
                                        <td class="py-2 pl-2 pr-4 text-xs">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                <i class="fas fa-times-circle text-xs"></i> Sold Out
                                            </span>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    @if($soldSerials->isNotEmpty())
                    <div class="mb-4">
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Sold Product Serials</h3>
                        <div class="rounded-lg border border-red-200 overflow-hidden max-h-64 overflow-y-auto mb-4">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-red-50 sticky top-0">
                                    <tr>
                                        <th scope="col" class="py-2.5 pl-4 pr-2 text-left text-xs font-semibold text-red-900 uppercase">#</th>
                                        <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-red-900 uppercase">Serial / IMEI</th>
                                        <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-red-900 uppercase">Warehouse</th>
                                        <th scope="col" class="py-2.5 pl-2 pr-4 text-left text-xs font-semibold text-red-900 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    @foreach($soldSerials->values() as $index => $serial)
                                    <tr class="hover:bg-red-50/50">
                                        <td class="py-2 pl-4 pr-2 text-xs text-gray-500">{{ $index + 1 }}</td>
                                        <td class="px-3 py-2 text-sm font-mono text-gray-900 font-semibold">{{ $serial->serial_number }}</td>
                                        <td class="px-3 py-2 text-xs text-gray-600">{{ $serial->warehouse->name ?? '—' }}</td>
                                        <td class="py-2 pl-2 pr-4 text-xs">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                <i class="fas fa-times-circle text-xs"></i> Sold Out
                                            </span>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    @if($stockOutLedgers->isNotEmpty())
                    <div>
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Outbound Sales Ledger Entries</h3>
                        <div class="rounded-lg border border-gray-200 overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="py-2.5 pl-4 pr-3 text-left text-xs font-semibold text-gray-600 uppercase">Date</th>
                                        <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-gray-600 uppercase">Reference / Sale</th>
                                        <th scope="col" class="px-3 py-2.5 text-right text-xs font-semibold text-gray-600 uppercase">Qty Out</th>
                                        <th scope="col" class="px-3 py-2.5 text-right text-xs font-semibold text-gray-600 uppercase">Unit Price/Cost</th>
                                        <th scope="col" class="py-2.5 pl-3 pr-4 text-right text-xs font-semibold text-gray-600 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    @foreach($stockOutLedgers as $ledger)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-2.5 pl-4 pr-3 text-xs text-gray-700">
                                            {{ $ledger->transaction_date ? $ledger->transaction_date->format('Y-m-d') : $ledger->created_at->format('Y-m-d') }}
                                        </td>
                                        <td class="px-3 py-2.5 text-xs text-gray-900">
                                            <div class="font-medium text-gray-900">{{ $ledger->notes ?: 'Sales Transaction' }}</div>
                                        </td>
                                        <td class="px-3 py-2.5 text-xs text-right font-bold text-red-600">
                                            {{ number_format(abs((float)$ledger->quantity), 2) }}
                                        </td>
                                        <td class="px-3 py-2.5 text-xs text-right text-gray-700">
                                            {{ number_format((float)$ledger->unit_cost, 2) }} BDT
                                        </td>
                                        <td class="py-2.5 pl-3 pr-4 text-right text-xs">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                <i class="fas fa-check text-xs"></i> Sold Out
                                            </span>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                @endif
            </div>

            <!-- Other Records with Same Batch Number -->
            @if(isset($otherBatchesInGroup) && $otherBatchesInGroup->isNotEmpty())
            <div class="bg-white shadow-lg rounded-xl p-6 border border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 mb-3 flex items-center gap-2">
                    <i class="fas fa-tags text-indigo-500"></i> Other Products / Warehouses under Batch #{{ $batch->batch_number }}
                </h2>
                <div class="rounded-lg border border-gray-200 overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="py-2.5 pl-4 pr-3 text-left text-xs font-semibold text-gray-600 uppercase">Product</th>
                                <th scope="col" class="px-3 py-2.5 text-left text-xs font-semibold text-gray-600 uppercase">Warehouse</th>
                                <th scope="col" class="px-3 py-2.5 text-right text-xs font-semibold text-gray-600 uppercase">Qty</th>
                                <th scope="col" class="py-2.5 pl-3 pr-4 text-right text-xs font-semibold text-gray-600 uppercase">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($otherBatchesInGroup as $otherBatch)
                            <tr class="hover:bg-gray-50/80">
                                <td class="py-2.5 pl-4 pr-3 text-sm text-gray-900">
                                    <div class="font-medium text-gray-900">{{ $otherBatch->product->name ?? 'N/A' }}</div>
                                    @if($otherBatch->variant)
                                        <div class="text-xs text-indigo-600">Variant: {{ $otherBatch->variant->name }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-sm text-gray-600">{{ $otherBatch->warehouse->name ?? 'N/A' }}</td>
                                <td class="px-3 py-2.5 text-sm text-right font-medium text-gray-900">{{ number_format((float)$otherBatch->quantity, 2) }}</td>
                                <td class="py-2.5 pl-3 pr-4 text-right text-sm">
                                    <a href="{{ route('batches.show', $otherBatch->id) }}" class="text-orange-600 hover:text-orange-900 font-medium">View</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <!-- Stock Ledger Entries -->
            @if($batch->stockLedgers->count() > 0)
            <div class="bg-white shadow-lg rounded-xl p-6 border border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-history text-blue-600"></i> Full Stock Ledger Entries
                </h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="py-3 pl-4 pr-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide sm:pl-6">Date</th>
                                <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Type</th>
                                <th scope="col" class="px-3 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">Quantity</th>
                                <th scope="col" class="px-3 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">Unit Cost</th>
                                <th scope="col" class="py-3 pl-3 pr-4 sm:pr-6 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">Total Cost</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($batch->stockLedgers as $ledger)
                            <tr class="hover:bg-gray-50/80">
                                <td class="whitespace-nowrap py-3 pl-4 pr-3 text-sm text-gray-700 sm:pl-6">
                                    {{ $ledger->transaction_date ? $ledger->transaction_date->format('Y-m-d') : $ledger->created_at->format('Y-m-d') }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-sm">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold leading-5
                                        {{ $ledger->transaction_type === 'in' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ ucfirst($ledger->transaction_type) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-900 text-right font-medium">
                                    {{ number_format(abs((float)$ledger->quantity), 2) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-600 text-right">
                                    {{ number_format((float)$ledger->unit_cost, 2) }} BDT
                                </td>
                                <td class="whitespace-nowrap py-3 pl-3 pr-4 sm:pr-6 text-sm text-gray-900 font-semibold text-right">
                                    {{ number_format(abs((float)$ledger->total_cost), 2) }} BDT
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>

        <!-- Financial Summary Sidebar -->
        <div class="lg:col-span-1">
            <div class="bg-white shadow-lg rounded-xl p-6 border border-gray-100 sticky top-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-calculator text-indigo-600"></i> Financial &amp; Profit Summary
                </h2>
                <dl class="space-y-4">
                    <!-- Net Unit Cost -->
                    <div class="bg-gray-50 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Net Unit Purchase Cost</dt>
                        <dd class="mt-1 text-xl font-bold text-gray-900">{{ number_format((float)$batch->unit_cost, 2) }} BDT</dd>
                        @if(isset($baseCost) && $baseCost > (float)$batch->unit_cost)
                            <div class="text-xs text-green-700 mt-0.5">
                                Base: {{ number_format($baseCost, 2) }} BDT ({{ number_format($discRate, 2) }}% Off)
                            </div>
                        @endif
                    </div>

                    <!-- Batch Selling Price & Editor -->
                    <div class="bg-gray-50 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Selling Price per Unit</dt>
                        <dd class="mt-1 text-xl font-bold text-gray-900">
                            {{ number_format((float)$currentSellingPrice, 2) }} BDT
                            @if($batch->selling_price === null)
                                <span class="text-xs font-normal text-gray-500 block">(Default product price)</span>
                            @endif
                        </dd>
                        <form method="POST" action="{{ route('batches.update-selling-price', $batch->id) }}" class="mt-3 flex items-center gap-2">
                            @csrf
                            @method('PUT')
                            <input type="number" step="0.01" min="0" name="selling_price"
                                   value="{{ $batch->selling_price !== null ? number_format((float)$batch->selling_price, 2, '.', '') : '' }}"
                                   placeholder="Custom batch price"
                                   class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-orange-500 focus:ring-orange-500">
                            <button type="submit" class="rounded-lg bg-orange-600 px-3 py-2 text-sm font-medium text-white hover:bg-orange-700 smooth-transition flex-shrink-0">Set</button>
                        </form>
                    </div>

                    <!-- Stock Quantity -->
                    <div class="bg-gray-50 p-3.5 rounded-lg border border-gray-100">
                        <dt class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Available Stock Quantity</dt>
                        <dd class="mt-1 text-xl font-bold text-teal-700">{{ number_format((float)$batch->quantity, 2) }} {{ $batch->product->unit ?? 'pcs' }}</dd>
                    </div>

                    <!-- Valuation & Projected Margin Card -->
                    <div class="bg-gradient-to-br from-orange-50/60 to-amber-50/60 p-4 rounded-xl border border-orange-100 space-y-3">
                        <div>
                            <dt class="text-xs font-semibold text-gray-600 uppercase tracking-wider">Total Stock Cost Value</dt>
                            <dd class="mt-0.5 text-lg font-bold text-gray-900">{{ number_format((float)$totalBatchStockValue, 2) }} BDT</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-600 uppercase tracking-wider">Projected Sales Revenue</dt>
                            <dd class="mt-0.5 text-lg font-bold text-blue-900">{{ number_format((float)$projectedSalesValue, 2) }} BDT</dd>
                        </div>
                        <div class="border-t border-orange-200/80 pt-2.5">
                            <dt class="text-xs font-bold text-green-800 uppercase tracking-wider flex items-center justify-between">
                                <span>Expected Gross Profit</span>
                                <span class="text-xs px-2 py-0.5 rounded-full bg-green-200 text-green-900 font-bold">+{{ number_format((float)$markupPercentage, 1) }}% Markup</span>
                            </dt>
                            <dd class="mt-1 text-2xl font-extrabold text-green-700">
                                +{{ number_format((float)$projectedGrossProfit, 2) }} BDT
                            </dd>
                            <div class="text-xs text-gray-500 mt-1">
                                Profit Margin: <strong class="text-gray-800">{{ number_format((float)$marginPercentage, 1) }}%</strong>
                            </div>
                        </div>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
