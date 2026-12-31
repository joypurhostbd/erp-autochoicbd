@extends('layouts.app')

@section('title', $product->name)

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center space-x-2">
            <a href="{{ route('products.index') }}" class="text-orange-600 hover:text-orange-700">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Product Details</h1>
        </div>
        <div class="flex space-x-2">
            @hasPermission('products.edit')
            <a href="{{ route('products.edit', $product) }}" class="inline-flex items-center px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 smooth-transition">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            @endhasPermission
        </div>
    </div>

    <div class="bg-white shadow-lg rounded-xl overflow-hidden border border-gray-100">
        <div class="p-6">
            <div class="flex flex-col md:flex-row gap-6">
                @if($product->image)
                <div class="flex-shrink-0">
                    <img src="{{ url('/storage/' . $product->image) }}" alt="{{ $product->name }}"
                         class="w-48 h-48 object-cover rounded-lg border border-gray-200"
                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNNCA0aDE2djE2SDRWNHoiIHN0cm9rZT0iI0U1RTdFQiIgc3Ryb2tlLXdpZHRoPSIyIi8+PC9zdmc+';">
                </div>
                @endif
                <div class="flex-1 min-w-0">
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">{{ $product->name }}</h2>
                    <p class="text-sm text-gray-500 mb-4">{{ $product->sku }} @if($product->barcode) · {{ $product->barcode }} @endif</p>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">Category</dt>
                            <dd class="mt-0.5 text-sm text-gray-900">{{ $product->category->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">Type</dt>
                            <dd class="mt-0.5 text-sm text-gray-900">
                                @if($product->is_service) Service
                                @elseif($product->isVariable()) Variable
                                @elseif($product->is_composite) Composite
                                @else Simple
                                @endif
                            </dd>
                        </div>
                        @if($product->warranty)
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">Warranty</dt>
                            <dd class="mt-0.5 text-sm text-gray-900">{{ $product->warranty }}</dd>
                        </div>
                        @endif
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">Cost / Selling price</dt>
                            <dd class="mt-0.5 text-sm text-gray-900">
                                @if($product->isVariable() && $variants->isNotEmpty())
                                    <span class="text-gray-600">Set per variant</span>
                                    <span class="block text-xs text-gray-500 mt-1">Parent: {{ number_format($product->cost_price ?? 0, 2) }} / {{ number_format($product->selling_price ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }} (default / reference)</span>
                                @else
                                    {{ number_format($product->cost_price ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }} / {{ number_format($product->selling_price ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                @endif
                            </dd>
                        </div>
                        @php
                            $showTrackInventory = array_key_exists('track_inventory', $product->getAttributes()) ? (bool) $product->getAttribute('track_inventory') : false;
                        @endphp
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">Stock</dt>
                            <dd class="mt-0.5 text-sm text-gray-900">
                                @if(! $showTrackInventory)
                                    Not tracked
                                @elseif($product->isVariable())
                                    <span class="font-medium text-gray-900">{{ number_format($totalVariantStock ?? 0, 0) }} {{ $product->unit ?? 'pcs' }}</span>
                                    <span class="block text-xs text-gray-500 mt-1">Total across variants (parent quantity is not used for sales)</span>
                                @else
                                    {{ number_format($product->stock_quantity ?? 0, 2) . ' ' . ($product->unit ?? 'pcs') }}
                                @endif
                            </dd>
                        </div>
                        @if($showTrackInventory)
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">Inventory method</dt>
                            <dd class="mt-0.5">
                                @if(($product->inventory_method ?? 'fifo') === 'lifo')
                                    <span class="px-2 py-0.5 inline-flex text-xs font-semibold rounded-full bg-indigo-100 text-indigo-800" title="Latest batch (highest created_at) reduced first">LIFO</span>
                                @elseif(($product->inventory_method ?? 'fifo') === 'average')
                                    <span class="px-2 py-0.5 inline-flex text-xs font-semibold rounded-full bg-slate-100 text-slate-800" title="Weighted average cost">Average</span>
                                @else
                                    <span class="px-2 py-0.5 inline-flex text-xs font-semibold rounded-full bg-teal-100 text-teal-800" title="Oldest batch (lowest created_at) reduced first">FIFO</span>
                                @endif
                            </dd>
                        </div>
                        @endif
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">Status</dt>
                            <dd class="mt-0.5">
                                @if($product->is_active)
                                    <span class="px-2 py-0.5 inline-flex text-xs font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                @else
                                    <span class="px-2 py-0.5 inline-flex text-xs font-semibold rounded-full bg-gray-100 text-gray-800">Inactive</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            @if($product->description)
            <div class="mt-6 pt-6 border-t border-gray-200">
                <h3 class="text-sm font-medium text-gray-500 uppercase mb-2">Description</h3>
                <p class="text-sm text-gray-900 whitespace-pre-wrap">{{ $product->description }}</p>
            </div>
            @endif

            @if(($productSpecificationValues ?? collect())->isNotEmpty())
            <div class="mt-6 pt-6 border-t border-gray-200">
                <h3 class="text-sm font-medium text-gray-500 uppercase mb-3">Product Specifications</h3>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach($productSpecificationValues as $productAttribute)
                        <div>
                            <dt class="text-xs font-medium text-gray-500 uppercase">{{ $productAttribute['name'] }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                @if($productAttribute['type'] === \App\Models\ProductAttribute::TYPE_IMAGE)
                                    <img src="{{ url('/storage/' . $productAttribute['value']) }}" alt="{{ $productAttribute['name'] }}" class="h-20 w-20 rounded-lg border border-gray-200 object-cover">
                                @elseif($productAttribute['type'] === \App\Models\ProductAttribute::TYPE_COLOR)
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-5 w-5 rounded-full border border-gray-300" style="background-color: {{ $productAttribute['value'] }}"></span>
                                        {{ $productAttribute['value'] }}
                                    </span>
                                @else
                                    {{ $productAttribute['value'] }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
            @endif

            @if($product->isVariable())
            <div class="mt-6 pt-6 border-t border-gray-200">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                    <h3 class="text-sm font-medium text-gray-500 uppercase">
                        <i class="fas fa-tags mr-1 text-violet-500"></i>Variants
                    </h3>
                    @hasPermission('products.edit')
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('products.variants.index', $product) }}" class="text-sm text-orange-600 hover:text-orange-700 font-medium">
                            <i class="fas fa-list mr-1"></i>Manage variants
                        </a>
                        <a href="{{ route('products.edit', $product) }}" class="text-sm text-gray-600 hover:text-gray-800 font-medium">
                            <i class="fas fa-edit mr-1"></i>Edit product
                        </a>
                    </div>
                    @endhasPermission
                </div>
                @if($variants->isEmpty())
                    <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">No variants yet. Add them on the edit page to sell this product by size, color, etc.</p>
                @else
                    <div class="rounded-lg border border-gray-200 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="py-3 pl-4 pr-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide sm:pl-6">Variant</th>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">SKU</th>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide hidden md:table-cell">Barcode</th>
                                        <th scope="col" class="px-3 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ $storeCurrency ?? 'BDT' }} price</th>
                                        <th scope="col" class="px-3 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide hidden sm:table-cell">Cost</th>
                                        <th scope="col" class="px-3 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">Stock</th>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide hidden lg:table-cell">Warehouse</th>
                                        <th scope="col" class="py-3 pl-3 pr-4 sm:pr-6 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    @foreach($variants as $variant)
                                    <tr class="hover:bg-gray-50/80">
                                        <td class="py-3 pl-4 pr-3 text-sm text-gray-900 sm:pl-6">
                                            <div class="font-medium text-gray-900">{{ $variant->display_name }}</div>
                                            @php
                                                $attrBits = $variant->attributeValues->map(function ($av) {
                                                    $an = $av->attribute->name ?? '';
                                                    $dv = $av->display_value ?: $av->value;
                                                    return $an !== '' ? ($an . ': ' . $dv) : $dv;
                                                })->filter()->values();
                                            @endphp
                                            @if($attrBits->isNotEmpty())
                                                <div class="text-xs text-gray-500 mt-0.5">{{ $attrBits->implode(' · ') }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-sm font-mono text-gray-700">{{ $variant->sku_or_generated }}</td>
                                        <td class="px-3 py-3 text-sm font-mono text-gray-600 hidden md:table-cell">{{ $variant->barcode ?: '—' }}</td>
                                        <td class="px-3 py-3 text-sm text-right font-medium text-gray-900">{{ number_format((float) $variant->price, 2) }}</td>
                                        <td class="px-3 py-3 text-sm text-right text-gray-600 hidden sm:table-cell">{{ number_format((float) ($variant->cost ?? 0), 2) }}</td>
                                        <td class="px-3 py-3 text-sm text-right">
                                            @if($showTrackInventory)
                                                <span class="font-medium {{ (int) $variant->stock_quantity <= 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format((int) $variant->stock_quantity, 0) }}</span>
                                            @else
                                                <span class="text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-sm text-gray-600 hidden lg:table-cell">
                                            {{ $variant->warehouse ? $variant->warehouse->name : 'Any / default' }}
                                        </td>
                                        <td class="py-3 pl-3 pr-4 sm:pr-6 text-sm">
                                            @if($variant->is_active)
                                                <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                            @else
                                                <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">Inactive</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">Sales and purchase receiving use each variant’s own price, cost, and stock.</p>
                @endif
            </div>
            @endif

            @php
                $serialsList = $serialsList ?? collect();
                $batchesList = $batchesList ?? collect();
                $isFifoLifo = $isFifoLifo ?? false;
                $batchTrackingEnabled = $batchTrackingEnabled ?? false;
                $showBatchSection = $batchesList->isNotEmpty() || $isFifoLifo || $batchTrackingEnabled;
                $unbatchedSerials = $serialsList->filter(fn ($s) => empty($s->batch_id));
            @endphp

            {{-- NEW CARD: Batches and Products/Units under each Batch --}}
            @if($showBatchSection || $batchesList->isNotEmpty())
            <div class="mt-8 pt-6 border-t border-gray-200">
                <div class="bg-gradient-to-r from-teal-50/50 to-slate-50 border border-teal-100 rounded-xl p-5 sm:p-6 mb-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                                <i class="fas fa-layer-group text-teal-600"></i>
                                <span>Product Batches &amp; Batch-wise Inventory</span>
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">All active batches and the individual physical products / serials tracked under each batch.</p>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-teal-100 text-teal-800 border border-teal-200">
                                <i class="fas fa-cubes"></i> Batches: {{ $batchesList->count() }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                <i class="fas fa-boxes"></i> Total Batch Stock: {{ number_format((float)$batchesList->sum('quantity'), 2) }} {{ $product->unit ?? 'pcs' }}
                            </span>
                        </div>
                    </div>

                    @if($batchesList->isEmpty())
                        <div class="bg-white rounded-lg border border-dashed border-gray-300 p-6 text-center">
                            <i class="fas fa-box-open text-gray-400 text-3xl mb-2"></i>
                            <p class="text-sm font-medium text-gray-700">No batches created for this product yet.</p>
                            <p class="text-xs text-gray-500 mt-1">Batches are automatically created when receiving purchase orders or adding initial inventory.</p>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach($batchesList as $batch)
                            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden transition hover:border-teal-300">
                                {{-- Batch Header / Info bar --}}
                                <div class="bg-gray-50/80 px-4 py-3.5 border-b border-gray-200 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <a href="{{ route('batches.show', $batch->id) }}" target="_blank" class="text-sm font-bold font-mono text-orange-600 hover:text-orange-700 hover:underline inline-flex items-center gap-1.5" title="View Batch Details">
                                            <i class="fas fa-barcode text-gray-400"></i>
                                            <span>{{ $batch->batch_number }}</span>
                                            <i class="fas fa-external-link-alt text-xs opacity-75"></i>
                                        </a>
                                        @if($batch->warehouse)
                                        <span class="inline-flex items-center text-xs font-medium text-gray-700 bg-white border border-gray-200 px-2.5 py-0.5 rounded-full">
                                            <i class="fas fa-warehouse text-gray-400 mr-1"></i> {{ $batch->warehouse->name }}
                                        </span>
                                        @endif
                                        @if($batch->variant)
                                        <span class="inline-flex items-center text-xs font-medium text-indigo-700 bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 rounded-full">
                                            <i class="fas fa-tag text-indigo-500 mr-1"></i> Variant: {{ $batch->variant->display_name ?? $batch->variant->name }}
                                        </span>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        {{-- Expiry Status --}}
                                        @if($batch->expiry_date)
                                            @php $daysRemaining = $batch->daysUntilExpiry(); @endphp
                                            @if($daysRemaining !== null && $daysRemaining < 0)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i> Expired ({{ $batch->expiry_date->format('Y-m-d') }})
                                                </span>
                                            @elseif($daysRemaining !== null && $daysRemaining <= 30)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                                    <i class="fas fa-clock mr-1"></i> Expiring Soon ({{ $batch->expiry_date->format('Y-m-d') }})
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    <i class="fas fa-check-circle mr-1"></i> Valid ({{ $batch->expiry_date->format('Y-m-d') }})
                                                </span>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                                No Expiry Date
                                            </span>
                                        @endif

                                        {{-- Current Stock in Batch --}}
                                        <span class="inline-flex items-center text-xs font-bold text-gray-900 bg-white border border-gray-200 px-3 py-1 rounded-md shadow-xs">
                                            <span class="text-gray-500 font-normal mr-1">Stock:</span> {{ number_format((float)$batch->quantity, 2) }} {{ $product->unit ?? 'pcs' }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Batch Details Row --}}
                                <div class="px-4 py-3 bg-white grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs border-b border-gray-100">
                                    <div>
                                        <span class="text-gray-500 block">Unit Cost:</span>
                                        <span class="font-semibold text-gray-900">{{ number_format((float)$batch->unit_cost, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 block">Selling Price:</span>
                                        <span class="font-semibold text-gray-900">
                                            @if($batch->selling_price !== null)
                                                {{ number_format((float)$batch->selling_price, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                            @else
                                                <span class="text-gray-400 font-normal">Default ({{ number_format((float)($product->selling_price ?? 0), 2) }})</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 block">Mfg Date:</span>
                                        <span class="text-gray-900">{{ $batch->manufacturing_date ? $batch->manufacturing_date->format('Y-m-d') : '—' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 block">Received Date:</span>
                                        <span class="text-gray-900">{{ $batch->received_date ? $batch->received_date->format('Y-m-d') : ($batch->created_at ? $batch->created_at->format('Y-m-d') : '—') }}</span>
                                    </div>
                                </div>

                                {{-- Products / Serials Under This Batch --}}
                                <div class="p-4 bg-gray-50/40">
                                    <div class="flex items-center justify-between mb-2.5">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 flex items-center gap-1.5">
                                            <i class="fas fa-fingerprint text-teal-600"></i>
                                            <span>Products / Serials in Batch #{{ $batch->batch_number }}</span>
                                        </h4>
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $batch->productSerials->isNotEmpty() ? 'bg-teal-50 text-teal-700 border border-teal-200' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $batch->productSerials->count() }} Serial Unit(s)
                                        </span>
                                    </div>

                                    @if($batch->productSerials->isNotEmpty())
                                        <div class="rounded-lg border border-gray-200 overflow-hidden max-h-60 overflow-y-auto bg-white shadow-xs">
                                            <table class="min-w-full divide-y divide-gray-200">
                                                <thead class="bg-gray-50 sticky top-0">
                                                    <tr>
                                                        <th scope="col" class="py-2 pl-3 pr-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">#</th>
                                                        <th scope="col" class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Serial / IMEI</th>
                                                        @if($batch->productSerials->contains(fn($s) => $s->variant_id))
                                                        <th scope="col" class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Variant</th>
                                                        @endif
                                                        <th scope="col" class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Warehouse</th>
                                                        <th scope="col" class="py-2 pl-2 pr-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100">
                                                    @foreach($batch->productSerials as $sIndex => $serial)
                                                    <tr class="hover:bg-gray-50/80">
                                                        <td class="py-1.5 pl-3 pr-2 text-xs text-gray-500">{{ $sIndex + 1 }}</td>
                                                        <td class="px-3 py-1.5 text-xs font-mono font-bold text-gray-900">{{ $serial->serial_number }}</td>
                                                        <td class="px-3 py-1.5 text-xs text-gray-600">{{ $serial->warehouse->name ?? ($batch->warehouse->name ?? '—') }}</td>
                                                        <td class="py-1.5 pl-2 pr-3 text-right text-xs">
                                                            @if($serial->status === \App\Modules\Product\Models\ProductSerial::STATUS_AVAILABLE || $serial->status === 'available')
                                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                                    <i class="fas fa-check-circle text-xs"></i> Available
                                                                </span>
                                                            @elseif($serial->status === \App\Modules\Product\Models\ProductSerial::STATUS_SOLD || $serial->status === 'sold')
                                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                                    <i class="fas fa-times-circle text-xs"></i> Sold
                                                                </span>
                                                                @if($serial->salesOrderItem && $serial->salesOrderItem->salesOrder)
                                                                    <a href="{{ route('sales-orders.show', $serial->salesOrderItem->sales_order_id) }}" target="_blank" class="block text-2xs text-orange-600 hover:underline mt-0.5 font-mono">
                                                                        {{ $serial->salesOrderItem->salesOrder->order_number }}
                                                                    </a>
                                                                @endif
                                                            @else
                                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">
                                                                    {{ ucfirst($serial->status) }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="text-xs text-gray-600 bg-white border border-dashed border-gray-200 rounded-lg p-3 flex items-center justify-between">
                                            <span class="flex items-center gap-1.5">
                                                <i class="fas fa-info-circle text-teal-500"></i>
                                                Bulk inventory batch (individual Serial/IMEI tracking was not enabled when receiving this batch).
                                            </span>
                                            <span class="font-bold text-gray-900">{{ number_format((float)$batch->quantity, 2) }} {{ $product->unit ?? 'pcs' }} in stock</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Unbatched / General Serials Section (if product has serials without batch_id) --}}
            @if(isset($unbatchedSerials) && $unbatchedSerials->isNotEmpty())
            <div class="mt-6 pt-6 border-t border-gray-200">
                <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-fingerprint text-orange-500"></i>
                            <span>Direct Stock / Unassigned Serials &amp; IMEIs</span>
                        </h3>
                        <span class="text-xs font-semibold bg-orange-100 text-orange-800 px-2.5 py-0.5 rounded-full">
                            {{ $unbatchedSerials->count() }} Unit(s)
                        </span>
                    </div>
                    <div class="rounded-lg border border-gray-200 overflow-hidden max-h-72 overflow-y-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50 sticky top-0">
                                <tr>
                                    <th scope="col" class="py-2 pl-4 pr-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">#</th>
                                    <th scope="col" class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Serial / IMEI</th>
                                    @if($unbatchedSerials->contains(fn($s) => $s->variant_id))
                                    <th scope="col" class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Variant</th>
                                    @endif
                                    <th scope="col" class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Warehouse</th>
                                    <th scope="col" class="py-2 pl-2 pr-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach($unbatchedSerials->values() as $uIndex => $serial)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="py-2 pl-4 pr-2 text-xs text-gray-500">{{ $uIndex + 1 }}</td>
                                    <td class="px-3 py-2 text-xs font-mono font-bold text-gray-900">{{ $serial->serial_number }}</td>
                                    @if($unbatchedSerials->contains(fn($s) => $s->variant_id))
                                    <td class="px-3 py-2 text-xs text-gray-600">{{ $serial->variant->display_name ?? $serial->variant->name ?? '—' }}</td>
                                    @endif
                                    <td class="px-3 py-2 text-xs text-gray-600">{{ $serial->warehouse->name ?? '—' }}</td>
                                    <td class="py-2 pl-2 pr-4 text-right text-xs">
                                        @if($serial->status === \App\Modules\Product\Models\ProductSerial::STATUS_AVAILABLE || $serial->status === 'available')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                <i class="fas fa-check-circle text-xs"></i> Available
                                            </span>
                                        @elseif($serial->status === \App\Modules\Product\Models\ProductSerial::STATUS_SOLD || $serial->status === 'sold')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                <i class="fas fa-times-circle text-xs"></i> Sold
                                            </span>
                                            @if($serial->salesOrderItem && $serial->salesOrderItem->salesOrder)
                                                <a href="{{ route('sales-orders.show', $serial->salesOrderItem->sales_order_id) }}" target="_blank" class="block text-2xs text-orange-600 hover:underline mt-0.5 font-mono">
                                                    {{ $serial->salesOrderItem->salesOrder->order_number }}
                                                </a>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                                {{ ucfirst($serial->status) }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
