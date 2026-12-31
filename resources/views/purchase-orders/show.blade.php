@extends('layouts.app')

@section('title', 'Purchase Order #' . $purchaseOrder->po_number)

@section('content')
@php
    $poBatches = $poBatches ?? collect();
    $storeCurrency = $storeCurrency ?? 'BDT';
    $linkedVouchers = $linkedVouchers ?? collect();

    // In-memory pre-calculated financials from Action (Zero DB writes on GET)
    $actualSubtotal = $orderMetrics['subtotal'] ?? (float) $purchaseOrder->items->sum('subtotal');
    $itemDiscountAmount = $orderMetrics['itemDiscountAmount'] ?? (float) $purchaseOrder->items->sum('discount_amount');
    $orderDiscountAmount = $orderMetrics['orderDiscountAmount'] ?? 0.0;
    $itemTaxAmount = $orderMetrics['itemTaxAmount'] ?? (float) $purchaseOrder->items->sum('tax_amount');
    $orderTaxAmount = $orderMetrics['orderTaxAmount'] ?? 0.0;
    $totalTaxAmount = $orderMetrics['totalTaxAmount'] ?? ($itemTaxAmount + $orderTaxAmount);
    $actualTotal = $orderMetrics['totalAmount'] ?? (float) $purchaseOrder->total_amount;
    $totalReturnedValue = $orderMetrics['totalReturnedValue'] ?? (float) $purchaseOrder->returns->sum('total_amount');
    $netAfterReturns = $orderMetrics['netAfterReturns'] ?? (float) $purchaseOrder->total_amount;
    $actualPaid = $orderMetrics['paidAmount'] ?? (float) $purchaseOrder->paid_amount;
    $actualDue = $orderMetrics['actualDue'] ?? (float) $purchaseOrder->due_amount;
    $totalRefundsReceived = $orderMetrics['totalRefundsReceived'] ?? (float) $purchaseOrder->refunds->sum('amount');
@endphp

<!-- Toast Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-[120] space-y-2"></div>

<div class="min-h-screen bg-slate-50/70">
    <div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-sm text-slate-500 mb-4" aria-label="Breadcrumb">
            <a href="{{ route('purchase-orders.index') }}" class="hover:text-orange-600 transition-colors font-medium">
                <i class="fas fa-arrow-left mr-1"></i> Purchase Orders
            </a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <span class="text-slate-700 font-medium font-mono">PO #{{ $purchaseOrder->po_number }}</span>
        </nav>

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div class="flex items-start gap-4">
                <a href="{{ route('purchase-orders.index') }}" class="flex-shrink-0 p-2 text-slate-500 hover:text-slate-700 hover:bg-white rounded-lg transition-colors">
                    <i class="fas fa-arrow-left text-lg"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Purchase Order <span class="font-mono text-orange-600">#{{ $purchaseOrder->po_number }}</span></h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Created {{ $purchaseOrder->order_date ? $purchaseOrder->order_date->format('M d, Y') : '—' }}
                        @if($purchaseOrder->supplier)
                            · <a href="{{ route('suppliers.show', $purchaseOrder->supplier_id) }}" class="font-medium text-slate-700 hover:text-orange-600 underline decoration-slate-300 underline-offset-2">{{ $purchaseOrder->supplier->name }}</a>
                        @endif
                        @if($purchaseOrder->warehouse)
                            · <span class="text-slate-500">{{ $purchaseOrder->warehouse->name }}</span>
                        @endif
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $statusColors = [
                        'draft' => 'bg-slate-100 text-slate-700',
                        'pending' => 'bg-amber-100 text-amber-800',
                        'approved' => 'bg-blue-100 text-blue-800',
                        'partially_received' => 'bg-violet-100 text-violet-800',
                        'received' => 'bg-emerald-100 text-emerald-800',
                        'cancelled' => 'bg-red-100 text-red-800',
                    ];
                    $statusClass = $statusColors[$purchaseOrder->status] ?? 'bg-slate-100 text-slate-700';
                @endphp
                <span class="inline-flex px-3 py-1.5 text-sm font-semibold rounded-lg {{ $statusClass }}">
                    {{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }}
                </span>

                {{-- Direct Print & Download Invoice --}}
                <button type="button" onclick="window.print()" class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 shadow-2xs transition-colors">
                    <i class="fas fa-print mr-1.5 text-slate-500"></i> Print
                </button>
                <a href="{{ route('purchase-orders.invoice', $purchaseOrder->id) }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-orange-600 hover:bg-orange-700 shadow-2xs transition-colors">
                    <i class="fas fa-file-pdf mr-1.5"></i> Download Invoice
                </a>

                {{-- Primary Action: Make Payment (Prominent in Header if Unpaid) --}}
                @if($actualDue > 0 && (auth()->user()?->hasPermission('purchase-orders.edit') || auth()->user()?->hasPermission('banking.view')) && in_array($purchaseOrder->status, ['received', 'partially_received', 'approved']))
                    <button type="button" onclick="openPaymentModal({{ $purchaseOrder->id }}, '{{ $purchaseOrder->po_number }}', {{ $actualDue }}, {{ $actualTotal }}, {{ $actualPaid }})" 
                        class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-colors">
                        <i class="fas fa-money-bill-wave mr-1.5"></i> Make Payment
                    </button>
                @endif

                @if(in_array($purchaseOrder->status, ['draft', 'pending']) && auth()->user()?->hasPermission('purchase-orders.edit'))
                    <a href="{{ route('purchase-orders.edit', $purchaseOrder->id) }}" class="inline-flex items-center px-4 py-2 border border-slate-300 rounded-lg text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 transition-colors">
                        <i class="fas fa-edit mr-1.5"></i> Edit
                    </a>
                @endif

                @if($purchaseOrder->status === 'pending' && auth()->user()?->hasPermission('purchase-orders.approve'))
                    <form action="{{ route('purchase-orders.approve', $purchaseOrder->id) }}" method="POST" class="inline" id="approve-form">
                        @csrf
                        <button type="button" onclick="confirmApprove()" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 transition-colors">
                            <i class="fas fa-check-circle mr-1.5"></i> Approve
                        </button>
                    </form>
                @endif

                @if(in_array($purchaseOrder->status, ['approved', 'partially_received']) && auth()->user()?->hasPermission('purchase-orders.receive'))
                    <a href="{{ route('purchase-orders.receive', $purchaseOrder->id) }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 transition-colors">
                        <i class="fas fa-truck mr-1.5"></i> Receive Stock
                    </a>
                @endif

                @php
                    $hasReturnable = false;
                    foreach ($purchaseOrder->items as $item) {
                        $received = (float) ($item->received_quantity ?? 0);
                        $returned = (float) ($returnedPerItem[$item->id] ?? 0);
                        if ($received - $returned > 0) { $hasReturnable = true; break; }
                    }
                @endphp
                @if(auth()->user()?->hasPermission('purchase-orders.edit') && in_array($purchaseOrder->status, ['received', 'partially_received']) && $hasReturnable)
                    <button type="button" onclick="openReturnModal()" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-amber-600 hover:bg-amber-700 transition-colors">
                        <i class="fas fa-undo mr-1.5"></i> Return Items
                    </button>
                @endif

                @if(!in_array($purchaseOrder->status, ['received', 'cancelled']) && auth()->user()?->hasPermission('purchase-orders.edit'))
                    <form action="{{ route('purchase-orders.cancel', $purchaseOrder->id) }}" method="POST" class="inline" id="cancel-form">
                        @csrf
                        <button type="button" onclick="confirmCancel()" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-red-600 hover:bg-red-700 transition-colors">
                            <i class="fas fa-times-circle mr-1.5"></i> Cancel
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div id="alert-success" class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 px-6 py-4 rounded-xl flex items-center justify-between">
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

        @if(session('error') || $errors->any())
            <div id="alert-error" class="mb-6 bg-red-50 border border-red-200 text-red-800 px-6 py-4 rounded-xl flex items-center justify-between">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="font-semibold text-red-900">{{ session('error') ?? $errors->first() }}</p>
                    </div>
                </div>
                <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="ml-4 text-red-600 hover:text-red-800 transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left Column: Order Information, Items, Returns, Payments & Accounting -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Order Information Card -->
                <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-orange-100 text-orange-600"><i class="fas fa-file-invoice text-sm"></i></span>
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">Order Information</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Supplier, warehouse, dates & approval trail</p>
                            </div>
                        </div>
                        <span class="font-mono text-xs text-slate-400">ID: {{ $purchaseOrder->id }}</span>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                                        <i class="fas fa-hashtag mr-1"></i>PO Number
                                    </label>
                                    <p class="text-base font-bold text-slate-900 font-mono">{{ $purchaseOrder->po_number }}</p>
                                    @if($purchaseOrder->creator)
                                        <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-1">
                                            <i class="fas fa-user-edit text-slate-400 text-[10px]"></i>
                                            <span>Created by: <strong class="text-slate-700">{{ $purchaseOrder->creator->name }}</strong></span>
                                        </p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                                        <i class="fas fa-calendar-alt mr-1"></i>Order Date
                                    </label>
                                    <p class="text-base text-slate-900">{{ $purchaseOrder->order_date ? $purchaseOrder->order_date->format('F d, Y') : '—' }}</p>
                                </div>
                                @if($purchaseOrder->received_date)
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                                        <i class="fas fa-truck-loading mr-1 text-emerald-600"></i>Received Date
                                    </label>
                                    <p class="text-base font-semibold text-emerald-800">{{ $purchaseOrder->received_date->format('F d, Y') }}</p>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 mt-0.5">Inbound Completed</span>
                                </div>
                                @endif
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                                        <i class="fas fa-info-circle mr-1"></i>Workflow Status
                                    </label>
                                    <span class="inline-flex px-3 py-1 text-xs font-semibold rounded-full {{ $statusClass }}">
                                        {{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }}
                                    </span>
                                    @if($purchaseOrder->approver || $purchaseOrder->approved_at)
                                        <p class="text-xs text-blue-700 mt-1 flex items-center gap-1">
                                            <i class="fas fa-check-circle text-blue-500 text-[10px]"></i>
                                            <span>Approved by: <strong>{{ $purchaseOrder->approver->name ?? 'System Admin' }}</strong> @if($purchaseOrder->approved_at) on {{ $purchaseOrder->approved_at->format('M d, Y') }} @endif</span>
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                                        <i class="fas fa-truck mr-1"></i>Supplier
                                    </label>
                                    @if($purchaseOrder->supplier)
                                        <a href="{{ route('suppliers.show', $purchaseOrder->supplier_id) }}" class="text-base font-bold text-orange-600 hover:text-orange-700 hover:underline flex items-center gap-1">
                                            <span>{{ $purchaseOrder->supplier->name }}</span>
                                            <i class="fas fa-external-link-alt text-[10px]"></i>
                                        </a>
                                        @if($purchaseOrder->supplier->company_name)
                                            <p class="text-xs text-slate-500">{{ $purchaseOrder->supplier->company_name }}</p>
                                        @endif
                                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 mt-1">
                                            @if($purchaseOrder->supplier->phone)
                                                <span><i class="fas fa-phone mr-1 text-slate-400"></i>{{ $purchaseOrder->supplier->phone }}</span>
                                            @endif
                                            @if($purchaseOrder->supplier->email)
                                                <span><i class="fas fa-envelope mr-1 text-slate-400"></i>{{ $purchaseOrder->supplier->email }}</span>
                                            @endif
                                        </div>
                                        @if($purchaseOrder->supplier->balance_due > 0)
                                            <p class="text-xs font-semibold text-rose-600 mt-1">
                                                <i class="fas fa-exclamation-circle mr-1"></i>Supplier Total Due: {{ number_format($purchaseOrder->supplier->balance_due, 2) }} {{ $storeCurrency }}
                                            </p>
                                        @endif
                                    @else
                                        <p class="text-base text-slate-500">N/A</p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                                        <i class="fas fa-warehouse mr-1"></i>Warehouse
                                    </label>
                                    @if($purchaseOrder->warehouse)
                                        <p class="text-base font-semibold text-slate-900">{{ $purchaseOrder->warehouse->name }}</p>
                                        @if($purchaseOrder->warehouse->code)
                                            <p class="text-xs text-slate-500 font-mono">Code: {{ $purchaseOrder->warehouse->code }}</p>
                                        @endif
                                    @else
                                        <p class="text-base text-slate-500">Default Warehouse</p>
                                    @endif
                                </div>
                                @if($purchaseOrder->expected_delivery_date)
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                                        <i class="fas fa-shipping-fast mr-1"></i>Expected Delivery
                                    </label>
                                    <p class="text-base text-slate-900">{{ $purchaseOrder->expected_delivery_date->format('F d, Y') }}</p>
                                    @php
                                        $daysUntil = now()->diffInDays($purchaseOrder->expected_delivery_date, false);
                                    @endphp
                                    @if($daysUntil < 0)
                                        <p class="text-xs text-red-600 font-semibold">{{ abs($daysUntil) }} days overdue</p>
                                    @elseif($daysUntil <= 3)
                                        <p class="text-xs text-amber-600 font-semibold">{{ $daysUntil }} days remaining</p>
                                    @else
                                        <p class="text-xs text-slate-500">{{ $daysUntil }} days remaining</p>
                                    @endif
                                </div>
                                @endif
                                @if($purchaseOrder->payment_due_date)
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">
                                        <i class="fas fa-calendar-check mr-1"></i>Payment Due Date
                                    </label>
                                    <p class="text-base text-slate-900">{{ $purchaseOrder->payment_due_date->format('F d, Y') }}</p>
                                </div>
                                @endif
                            </div>
                        </div>

                        @if($purchaseOrder->notes || $purchaseOrder->terms)
                        <div class="mt-6 pt-6 border-t border-slate-100">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                @if($purchaseOrder->notes)
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                                        <i class="fas fa-comment-alt mr-1"></i>Notes
                                    </label>
                                    <p class="text-xs text-slate-700 bg-slate-50 p-3 rounded-lg border border-slate-100">{{ $purchaseOrder->notes }}</p>
                                </div>
                                @endif
                                @if($purchaseOrder->terms)
                                <div>
                                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                                        <i class="fas fa-file-contract mr-1"></i>Terms & Conditions
                                    </label>
                                    <p class="text-xs text-slate-700 bg-slate-50 p-3 rounded-lg border border-slate-100">{{ $purchaseOrder->terms }}</p>
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Order Items Card -->
                <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-100 text-blue-600"><i class="fas fa-boxes text-sm"></i></span>
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">Order Items</h2>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $purchaseOrder->items->count() }} item(s) ordered</p>
                            </div>
                        </div>
                        <span class="text-xs font-medium text-slate-500">Currency: <strong class="text-slate-800 font-mono">{{ $storeCurrency }}</strong></span>
                    </div>
                    <div class="p-6">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Product</th>
                                        @unless($hideSerialBatchField ?? false)
                                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Batch · Serial/IMEI</th>
                                        @endunless
                                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-slate-600 uppercase tracking-wider">Quantity</th>
                                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-slate-600 uppercase tracking-wider">Received</th>
                                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-slate-600 uppercase tracking-wider">Returned</th>
                                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-slate-600 uppercase tracking-wider">Unit Cost</th>
                                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-slate-600 uppercase tracking-wider">Line Total</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-100">
                                    @forelse($purchaseOrder->items as $item)
                                    @php
                                        $itemReturned = (float) ($returnedPerItem[$item->id] ?? 0);
                                        $receivedQty = (float) ($item->received_quantity ?? 0);
                                        $netKept = $receivedQty - $itemReturned;
                                        $uom = $item->product->unit ?? 'pcs';
                                    @endphp
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            @if($item->product)
                                                <a href="{{ route('products.show', $item->product_id) }}" class="text-sm font-semibold text-slate-900 hover:text-orange-600 hover:underline inline-flex items-center gap-1">
                                                    <span>{{ $item->product->name }}</span>
                                                    <i class="fas fa-external-link-alt text-[10px] text-slate-400"></i>
                                                </a>
                                                @if($item->product->sku)
                                                    <div class="text-xs text-slate-500 font-mono">SKU: {{ $item->product->sku }}</div>
                                                @endif
                                                @if(!empty($item->product->custom_field))
                                                    <div class="text-xs text-slate-600 mt-0.5"><span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-700">{{ $item->product->custom_field }}</span></div>
                                                @endif
                                            @else
                                                <span class="text-sm font-medium text-slate-500">N/A</span>
                                            @endif
                                        </td>
                                        @unless($hideSerialBatchField ?? false)
                                        <td class="px-4 py-4">
                                            @php
                                                $itemBatches = $poBatches->get($item->product_id, collect());
                                                $batchNumbers = $itemBatches->pluck('batch_number')->filter()->unique()->values();
                                                $serialRaw = trim($item->serial_imei ?? '');
                                                $serials = $serialRaw !== '' ? array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', str_replace(["\r\n", "\n", "\r"], ',', $serialRaw))))) : [];
                                                if (isset($poSerialsByBatch) && $itemBatches->isNotEmpty()) {
                                                    $batchSerials = $itemBatches->flatMap(fn($b) => $poSerialsByBatch->get($b->id, collect())->pluck('serial_number'))->all();
                                                    if (! empty($batchSerials)) {
                                                        $serials = array_values(array_unique(array_merge($serials, $batchSerials)));
                                                    }
                                                }
                                            @endphp
                                            <div class="space-y-1.5 max-w-[240px]">
                                                @if($batchNumbers->isNotEmpty())
                                                    <div class="flex flex-wrap items-start gap-1">
                                                        @foreach($batchNumbers as $bn)
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono bg-indigo-50 text-indigo-700 border border-indigo-200" title="Batch Lot">
                                                                <i class="fas fa-layer-group text-[9px] mr-1"></i>{{ $bn }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if(count($serials) > 0)
                                                    <div class="flex flex-wrap items-start gap-1">
                                                        @foreach(array_slice($serials, 0, 3) as $s)
                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-mono bg-slate-100 text-slate-800 border border-slate-200">{{ $s }}</span>
                                                        @endforeach
                                                        @if(count($serials) > 3)
                                                            <button type="button" 
                                                                onclick="viewAllSerials('{{ addslashes($item->product->name ?? 'Product') }}', {{ json_encode($serials) }})" 
                                                                class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-orange-100 text-orange-800 border border-orange-200 hover:bg-orange-200 transition-colors cursor-pointer"
                                                                title="Click to view all {{ count($serials) }} serials">
                                                                +{{ count($serials) - 3 }} more
                                                            </button>
                                                        @endif
                                                    </div>
                                                @elseif($batchNumbers->isEmpty())
                                                    <span class="text-slate-400 text-sm">—</span>
                                                @endif
                                            </div>
                                        </td>
                                        @endunless
                                        <td class="px-4 py-4 whitespace-nowrap text-right">
                                            <div class="text-sm font-bold text-slate-900">{{ number_format($item->quantity, 2) }}</div>
                                            <div class="text-[11px] text-slate-400 font-sans">{{ $uom }}</div>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-right">
                                            @php
                                                $pendingQty = $item->quantity - $receivedQty;
                                                $receivedPercent = $item->quantity > 0 ? ($receivedQty / $item->quantity) * 100 : 0;
                                            @endphp
                                            <div class="text-sm {{ $pendingQty > 0 ? 'text-amber-600' : 'text-emerald-600' }} font-bold">
                                                {{ number_format($receivedQty, 2) }}
                                            </div>
                                            @if($pendingQty > 0)
                                                <div class="text-xs text-slate-500">Pending: {{ number_format($pendingQty, 2) }}</div>
                                            @endif
                                            <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1 max-w-[90px] ml-auto overflow-hidden">
                                                <div class="h-1.5 rounded-full {{ $receivedPercent == 100 ? 'bg-emerald-500' : 'bg-orange-500' }}" style="width: {{ min($receivedPercent, 100) }}%"></div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-right">
                                            @if($itemReturned > 0)
                                                <div class="text-sm text-amber-600 font-bold">−{{ number_format($itemReturned, 2) }}</div>
                                                <div class="text-xs text-slate-500">Kept: {{ number_format($netKept, 2) }}</div>
                                            @else
                                                <span class="text-sm text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-right">
                                            <div class="text-sm text-slate-800 font-mono">{{ number_format($item->unit_cost, 2) }}</div>
                                            @if($item->selling_price !== null || $item->profit_margin !== null)
                                                @php
                                                    $badgeScale = \App\Modules\Purchase\Services\PurchasePricingCalculator::BADGE_SCALE;
                                                    $displayMargin = $item->profit_margin !== null
                                                        ? (float) $item->profit_margin
                                                        : app(\App\Modules\Purchase\Services\PurchasePricingCalculator::class)->calculateMarginFromSellingPrice((float) $item->unit_cost, $item->selling_price !== null ? (float) $item->selling_price : null);
                                                    $roundedDisplayMargin = $displayMargin !== null ? round($displayMargin, $badgeScale) : null;
                                                    $marginTone = $roundedDisplayMargin === null || $roundedDisplayMargin == 0.0
                                                        ? 'text-slate-500'
                                                        : ($roundedDisplayMargin > 0 ? 'text-emerald-600' : 'text-rose-600');
                                                @endphp
                                                <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                                    @if($item->selling_price !== null)
                                                        Sell: {{ number_format((float) $item->selling_price, 2) }}
                                                    @else
                                                        Margin:
                                                    @endif
                                                    @if($roundedDisplayMargin !== null)
                                                        <span class="font-bold {{ $marginTone }}">({{ $roundedDisplayMargin > 0 ? '+' : '' }}{{ number_format($roundedDisplayMargin, $badgeScale) }}%)</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-right">
                                            @php
                                                $itemSubtotal = $item->quantity * $item->unit_cost;
                                                $itemDiscount = $item->discount_amount ?? 0;
                                                $itemTax = $item->tax_amount ?? 0;
                                                $itemTotal = $itemSubtotal - $itemDiscount + $itemTax;
                                            @endphp
                                            <div class="text-sm font-bold text-slate-900 font-mono">{{ number_format($item->total_amount ?? $itemTotal, 2) }}</div>
                                            @if($itemReturned > 0)
                                                <div class="text-[11px] text-amber-600">Ret: −{{ number_format($itemReturned * $item->unit_cost, 2) }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-slate-500">
                                            <i class="fas fa-box-open text-4xl text-slate-300 mb-2"></i>
                                            <p>No items found in this purchase order</p>
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @if($purchaseOrder->returns->isNotEmpty())
                <!-- Product Returns Card -->
                <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-100 text-amber-600"><i class="fas fa-undo text-sm"></i></span>
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">Product Returns</h2>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $purchaseOrder->returns->count() }} return voucher(s) recorded</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6 space-y-4">
                        @foreach($purchaseOrder->returns as $ret)
                        <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/30">
                            <div class="flex justify-between items-start mb-2">
                                <span class="text-sm font-bold text-slate-900">Return #{{ $ret->return_number ?? $ret->id }}</span>
                                <span class="text-sm text-slate-600 font-mono">{{ $ret->return_date->format('M d, Y') }} · {{ number_format($ret->total_amount, 2) }} {{ $storeCurrency }}</span>
                            </div>
                            @if($ret->reason)
                                <p class="text-xs text-slate-600 mb-2">{{ $ret->reason }}</p>
                            @endif
                            <table class="min-w-full text-xs">
                                <thead>
                                    <tr class="text-slate-500 border-b border-slate-200">
                                        <th class="text-left py-1">Product</th>
                                        <th class="text-right py-1">Quantity</th>
                                        <th class="text-right py-1">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($ret->items as $ri)
                                    <tr>
                                        <td class="py-1 text-slate-800">{{ $ri->product->name ?? '—' }}</td>
                                        <td class="text-right py-1">{{ number_format($ri->quantity, 2) }}</td>
                                        <td class="text-right py-1 font-mono">{{ number_format($ri->quantity * $ri->unit_cost, 2) }} {{ $storeCurrency }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @if($ret->refund)
                                <div class="mt-3 pt-3 border-t border-slate-200 flex items-center gap-2 text-xs text-emerald-700">
                                    <i class="fas fa-check-circle"></i>
                                    <span>Refunded {{ number_format($ret->refund->amount, 2) }} {{ $storeCurrency }} ({{ $ret->refund->refund_method_display }}) on {{ $ret->refund->refunded_at->format('M d, Y') }}</span>
                                </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Payment History & Transactions Card (NEW SECTION) -->
                <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden" id="payment-history-card">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                                <i class="fas fa-receipt text-sm"></i>
                            </span>
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">Payment History & Settlements</h2>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $purchaseOrder->payments->count() }} transaction(s) recorded</p>
                            </div>
                        </div>
                        @if($actualDue > 0 && (auth()->user()?->hasPermission('purchase-orders.edit') || auth()->user()?->hasPermission('banking.view')) && in_array($purchaseOrder->status, ['received', 'partially_received', 'approved']))
                            <button type="button" onclick="openPaymentModal({{ $purchaseOrder->id }}, '{{ $purchaseOrder->po_number }}', {{ $actualDue }}, {{ $actualTotal }}, {{ $actualPaid }})" 
                                class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition-colors">
                                <i class="fas fa-plus-circle mr-1.5"></i> Add Payment
                            </button>
                        @endif
                    </div>
                    <div class="p-6">
                        @if($purchaseOrder->payments->isNotEmpty())
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-200 text-sm">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Payment #</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Date</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Method / Bank</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Reference</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Processed By</th>
                                            <th class="px-4 py-3 text-right text-xs font-semibold text-slate-600 uppercase">Amount</th>
                                            <th class="px-4 py-3 text-center text-xs font-semibold text-slate-600 uppercase">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        @foreach($purchaseOrder->payments as $payment)
                                            <tr class="hover:bg-slate-50/60 transition-colors">
                                                <td class="px-4 py-3 font-mono font-bold text-slate-900 text-xs">
                                                    {{ $payment->payment_number ?? ('POP-' . $payment->id) }}
                                                </td>
                                                <td class="px-4 py-3 text-slate-600 text-xs">
                                                    {{ $payment->paid_at ? $payment->paid_at->format('M d, Y h:i A') : $payment->created_at->format('M d, Y') }}
                                                </td>
                                                <td class="px-4 py-3 text-xs">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded font-semibold bg-slate-100 text-slate-800 capitalize">
                                                        {{ str_replace('_', ' ', $payment->payment_method) }}
                                                    </span>
                                                    @if($payment->bank)
                                                        <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1">
                                                            <i class="fas fa-university text-slate-400"></i>
                                                            {{ $payment->bank->name }} ({{ $payment->bank->code ?? $payment->bank->account_number }})
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 font-mono text-xs text-slate-700">
                                                    {{ $payment->reference_number ?: '—' }}
                                                    @if($payment->notes)
                                                        <p class="text-[11px] font-sans text-slate-400 truncate max-w-[160px]" title="{{ $payment->notes }}">{{ $payment->notes }}</p>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 text-xs text-slate-600">
                                                    {{ $payment->processedByUser->name ?? 'System' }}
                                                </td>
                                                <td class="px-4 py-3 text-right font-mono font-bold text-emerald-600 text-sm">
                                                    {{ number_format($payment->amount, 2) }} {{ $storeCurrency }}
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $payment->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                        {{ $payment->status }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="py-8 text-center text-slate-500">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-receipt text-xl"></i>
                                </div>
                                <p class="font-semibold text-slate-700">No payments recorded yet</p>
                                <p class="text-xs text-slate-400 mt-0.5">When payments are made for this purchase order, full ledger records will appear here.</p>
                                @if($actualDue > 0 && (auth()->user()?->hasPermission('purchase-orders.edit') || auth()->user()?->hasPermission('banking.view')) && in_array($purchaseOrder->status, ['received', 'partially_received', 'approved']))
                                    <button type="button" onclick="openPaymentModal({{ $purchaseOrder->id }}, '{{ $purchaseOrder->po_number }}', {{ $actualDue }}, {{ $actualTotal }}, {{ $actualPaid }})" 
                                        class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-colors">
                                        <i class="fas fa-money-bill-wave"></i> Make First Payment
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Linked Accounting Vouchers Card (Modular Monolith Integration) -->
                @if(isset($linkedVouchers) && $linkedVouchers->isNotEmpty())
                <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden" id="accounting-vouchers-card">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                <i class="fas fa-book text-sm"></i>
                            </span>
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">Linked Accounting Vouchers</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Automated Double-entry Bookkeeping & General Ledger Entries</p>
                            </div>
                        </div>
                        <span class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                            {{ $linkedVouchers->count() }} Voucher(s)
                        </span>
                    </div>
                    <div class="p-6 space-y-4">
                        @foreach($linkedVouchers as $v)
                            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/40">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
                                    <div class="flex items-center gap-2.5">
                                        <a href="{{ route('vouchers.show', $v->id) }}" class="font-mono font-bold text-sm text-indigo-600 hover:text-indigo-800 hover:underline inline-flex items-center gap-1">
                                            <span>{{ $v->voucher_number }}</span>
                                            <i class="fas fa-external-link-alt text-[10px]"></i>
                                        </a>
                                        <span class="inline-flex px-2 py-0.5 text-[10px] font-bold rounded uppercase bg-slate-200 text-slate-800">
                                            {{ $v->voucher_type }}
                                        </span>
                                        <span class="inline-flex px-2 py-0.5 text-[10px] font-bold rounded uppercase {{ $v->status === 'posted' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $v->status }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-500 font-medium">
                                        {{ $v->voucher_date ? $v->voucher_date->format('M d, Y') : $v->created_at->format('M d, Y') }} · 
                                        <span class="font-bold text-slate-900">{{ number_format($v->total_amount, 2) }} {{ $storeCurrency }}</span>
                                    </div>
                                </div>

                                <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                                    <table class="min-w-full text-xs">
                                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                            <tr>
                                                <th class="px-3 py-2 text-left font-semibold">Ledger Account</th>
                                                <th class="px-3 py-2 text-left font-semibold">Code</th>
                                                <th class="px-3 py-2 text-right font-semibold">Debit</th>
                                                <th class="px-3 py-2 text-right font-semibold">Credit</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach($v->entries as $entry)
                                                <tr>
                                                    <td class="px-3 py-1.5 font-medium text-slate-800">{{ $entry->ledgerAccount->name ?? '—' }}</td>
                                                    <td class="px-3 py-1.5 font-mono text-slate-500">{{ $entry->ledgerAccount->code ?? '—' }}</td>
                                                    <td class="px-3 py-1.5 text-right font-mono {{ (float)($entry->debit_amount ?? 0) > 0 ? 'font-bold text-slate-900' : 'text-slate-400' }}">
                                                        {{ (float)($entry->debit_amount ?? 0) > 0 ? number_format((float)$entry->debit_amount, 2) : '—' }}
                                                    </td>
                                                    <td class="px-3 py-1.5 text-right font-mono {{ (float)($entry->credit_amount ?? 0) > 0 ? 'font-bold text-slate-900' : 'text-slate-400' }}">
                                                        {{ (float)($entry->credit_amount ?? 0) > 0 ? number_format((float)$entry->credit_amount, 2) : '—' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <!-- Right Column: Order Summary & Quick Actions -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm sticky top-6 overflow-hidden">
                    {{-- Header --}}
                    <div class="px-5 py-4 bg-gradient-to-br from-slate-800 to-slate-900">
                        <h2 class="text-base font-semibold text-white flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-white"><i class="fas fa-calculator text-sm"></i></span>
                            Order Summary
                        </h2>
                        <p class="text-slate-300 text-xs mt-1">Financial totals & balances</p>
                    </div>

                    <div class="p-5">
                        {{-- Order totals --}}
                        <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-4 space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">Subtotal</span>
                                <span class="font-medium tabular-nums text-slate-900 font-mono">{{ number_format($actualSubtotal, 2) }} {{ $storeCurrency }}</span>
                            </div>
                            @if($itemDiscountAmount > 0)
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">Item discounts</span>
                                <span class="font-medium text-emerald-600 tabular-nums font-mono">−{{ number_format($itemDiscountAmount, 2) }} {{ $storeCurrency }}</span>
                            </div>
                            @endif
                            @if($orderDiscountAmount > 0)
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">Order discount</span>
                                <span class="font-medium text-emerald-600 tabular-nums font-mono">−{{ number_format($orderDiscountAmount, 2) }} {{ $storeCurrency }}</span>
                            </div>
                            @endif
                            @if($totalTaxAmount > 0)
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">Tax</span>
                                <span class="font-medium tabular-nums text-slate-900 font-mono">{{ number_format($totalTaxAmount, 2) }} {{ $storeCurrency }}</span>
                            </div>
                            @endif
                            @if($purchaseOrder->shipping_cost > 0)
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">Shipping</span>
                                <span class="font-medium tabular-nums text-slate-900 font-mono">{{ number_format($purchaseOrder->shipping_cost, 2) }} {{ $storeCurrency }}</span>
                            </div>
                            @endif
                            <div class="flex justify-between items-center pt-3 mt-2 border-t border-slate-200">
                                <span class="text-sm font-semibold text-slate-700">Total Order Amount</span>
                                <span class="text-lg font-bold text-orange-600 tabular-nums font-mono">{{ number_format($actualTotal, 2) }} {{ $storeCurrency }}</span>
                            </div>
                        </div>

                        @if($totalReturnedValue > 0)
                        {{-- Returns --}}
                        <div class="mt-4 rounded-xl bg-amber-50/80 border border-amber-100 p-4 space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-amber-800/90">Returned goods</span>
                                <span class="font-semibold text-amber-700 tabular-nums font-mono">−{{ number_format($totalReturnedValue, 2) }} {{ $storeCurrency }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-amber-200/60">
                                <span class="text-sm font-medium text-amber-900">Net Payable</span>
                                <span class="text-base font-bold text-slate-900 tabular-nums font-mono">{{ number_format($netAfterReturns, 2) }} {{ $storeCurrency }}</span>
                            </div>
                        </div>
                        @endif

                        @if(in_array($purchaseOrder->status, ['received', 'partially_received', 'approved']))
                        {{-- Payment Status --}}
                        <div class="mt-4 rounded-xl {{ $actualDue > 0 ? 'bg-orange-50/80 border border-orange-100' : 'bg-emerald-50/80 border border-emerald-100' }} p-4 space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-600">Total Paid</span>
                                <span class="font-semibold text-emerald-700 tabular-nums font-mono">{{ number_format($actualPaid, 2) }} {{ $storeCurrency }}</span>
                            </div>
                            @if($totalRefundsReceived > 0)
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-500">Refunds received</span>
                                <span class="font-medium text-emerald-600 tabular-nums font-mono">+{{ number_format($totalRefundsReceived, 2) }} {{ $storeCurrency }}</span>
                            </div>
                            @endif
                            <div class="flex justify-between items-center pt-3 mt-2 border-t border-slate-200/80">
                                <span class="text-sm font-semibold text-slate-700">Balance Due</span>
                                <span class="text-lg font-extrabold tabular-nums font-mono {{ $actualDue > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                    {{ number_format($actualDue, 2) }} {{ $storeCurrency }}
                                </span>
                            </div>
                            @if($actualDue > 0)
                                @if(auth()->user()?->hasPermission('purchase-orders.edit') || auth()->user()?->hasPermission('banking.view'))
                                <button type="button" onclick="openPaymentModal({{ $purchaseOrder->id }}, '{{ $purchaseOrder->po_number }}', {{ $actualDue }}, {{ $actualTotal }}, {{ $actualPaid }})" 
                                    class="w-full mt-4 inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl text-sm font-semibold text-white bg-orange-600 hover:bg-orange-700 transition-colors shadow-sm cursor-pointer">
                                    <i class="fas fa-money-bill-wave"></i> Make Payment
                                </button>
                                @endif
                            @else
                            <div class="mt-4 flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-emerald-100/80 border border-emerald-200/80">
                                <i class="fas fa-check-circle text-emerald-600"></i>
                                <span class="text-sm font-semibold text-emerald-800">Fully Settled</span>
                            </div>
                            @endif
                        </div>
                        @endif
                    </div>

                    {{-- Quick Actions --}}
                    <div class="px-5 pb-5 pt-2 border-t border-slate-100">
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Quick Actions</p>
                        <div class="space-y-2">
                            <a href="{{ route('purchase-orders.reminder-history', $purchaseOrder->id) }}" class="flex items-center justify-center w-full px-4 py-2 border border-slate-300 rounded-lg text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 transition-colors">
                                <i class="fas fa-bell mr-2 text-slate-400"></i> View Reminders
                            </a>
                            @if(in_array($purchaseOrder->status, ['approved', 'partially_received']) && auth()->user()?->hasPermission('purchase-orders.receive'))
                            <a href="{{ route('purchase-orders.receive', $purchaseOrder->id) }}" class="flex items-center justify-center w-full px-4 py-2 rounded-lg text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 transition-colors">
                                <i class="fas fa-truck mr-2"></i> Receive Stock
                            </a>
                            @endif
                            @if(auth()->user()?->hasPermission('purchase-orders.edit') && in_array($purchaseOrder->status, ['received', 'partially_received']) && isset($hasReturnable) && $hasReturnable)
                            <button type="button" onclick="openReturnModal()" class="w-full flex items-center justify-center px-4 py-2 border border-amber-300 rounded-lg text-sm font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 transition-colors cursor-pointer">
                                <i class="fas fa-undo mr-2"></i> Return Items
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Serial / IMEI Full List Modal -->
<div id="serialsModal" class="fixed inset-0 z-[60] hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm" role="dialog" aria-modal="true">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="relative w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center">
                        <i class="fas fa-barcode"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900" id="serialsModalTitle">Product Serials / IMEIs</h3>
                        <p class="text-xs text-slate-500 font-mono" id="serialsModalSubtitle"></p>
                    </div>
                </div>
                <button type="button" onclick="closeSerialsModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <input type="text" id="serialsModalSearch" placeholder="Search serial/IMEI..." oninput="filterSerialsList()" class="block w-full rounded-xl border-slate-300 text-xs py-2 px-3 focus:ring-orange-500 focus:border-orange-500">
                    <button type="button" onclick="copyAllSerials()" class="flex-shrink-0 px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                        <i class="fas fa-copy mr-1"></i> Copy All
                    </button>
                </div>
                <div class="max-h-72 overflow-y-auto rounded-xl border border-slate-200 p-3 bg-slate-50/50">
                    <div id="serialsModalList" class="flex flex-wrap gap-1.5"></div>
                </div>
            </div>
            <div class="px-6 py-3 border-t border-slate-100 bg-slate-50 flex justify-end">
                <button type="button" onclick="closeSerialsModal()" class="px-4 py-2 text-xs font-semibold rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-100">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Return Products to Supplier Modal (Safe & Bug-Free) -->
<div id="returnModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-modal="true" role="dialog" aria-labelledby="returnModalTitle">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="document.getElementById('returnModal').classList.add('hidden')" aria-hidden="true"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[92vh] flex flex-col overflow-hidden border border-slate-200/80">
            {{-- Header --}}
            <div class="flex-shrink-0 px-6 py-4.5 border-b border-slate-100 bg-slate-50/50">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-200/80 flex items-center justify-center flex-shrink-0 shadow-2xs">
                            <i class="fas fa-undo-alt text-base"></i>
                        </div>
                        <div>
                            <h2 id="returnModalTitle" class="text-base font-bold text-slate-900 tracking-tight">Return Products to Supplier</h2>
                            <p class="text-xs text-slate-500 font-medium mt-0.5">PO <strong class="font-mono text-slate-700">#{{ $purchaseOrder->po_number }}</strong>
                                @if($purchaseOrder->supplier)
                                    · {{ $purchaseOrder->supplier->name }}
                                @endif
                                · {{ $purchaseOrder->warehouse->name ?? '—' }}
                            </p>
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('returnModal').classList.add('hidden')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors" aria-label="Close">
                        <i class="fas fa-times text-sm"></i>
                    </button>
                </div>
            </div>

            <form action="{{ route('purchase.return', $purchaseOrder->id) }}" method="POST" id="returnForm" class="flex flex-col flex-1 min-h-0">
                @csrf
                <input type="hidden" name="purchase_order_id" value="{{ $purchaseOrder->id }}">
                <div class="flex-1 overflow-y-auto">
                    {{-- Return details --}}
                    <div class="px-6 py-4 border-b border-gray-100">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="return_date" class="block text-sm font-medium text-gray-700 mb-1">Return date <span class="text-red-500">*</span></label>
                                <input type="date" id="return_date" name="return_date" value="{{ date('Y-m-d') }}" required
                                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 sm:text-sm">
                            </div>
                            <div>
                                <label for="return_reason" class="block text-sm font-medium text-gray-700 mb-1">Reason (optional)</label>
                                <input type="text" id="return_reason" name="reason" placeholder="e.g. Defective, wrong item, excess stock"
                                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 sm:text-sm">
                            </div>
                        </div>
                    </div>

                    {{-- Items table --}}
                    <div class="px-6 py-4">
                        <p class="text-sm text-gray-600 mb-3">Select quantities to return. Stock will be reduced automatically in warehouse inventory upon processing.</p>
                        <div class="overflow-x-auto overflow-y-auto max-h-[min(50vh,400px)] rounded-xl border border-gray-200 shadow-inner bg-white">
                            <table class="min-w-full text-sm border-collapse" role="grid" aria-label="Return items">
                                <thead class="bg-gray-100 sticky top-0 z-10">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-left font-semibold text-gray-700">Product</th>
                                        @unless($hideSerialBatchField ?? false)
                                        <th scope="col" class="px-4 py-3 text-left font-semibold text-gray-700 whitespace-nowrap">Received Batch · Serial/IMEI</th>
                                        @endunless
                                        <th scope="col" class="px-4 py-3 text-right font-semibold text-gray-700">Rcvd</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold text-gray-700">Ret'd</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold text-gray-700">Max</th>
                                        <th scope="col" class="px-4 py-3 text-right font-semibold text-gray-700">Qty to return</th>
                                        @unless($hideSerialBatchField ?? false)
                                        <th scope="col" class="px-4 py-3 text-left font-semibold text-gray-700">Return Serial/IMEI</th>
                                        <th scope="col" class="px-4 py-3 text-left font-semibold text-gray-700">Return Batch</th>
                                        @endunless
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white" id="returnModalTableBody">
                                    @php $returnItemIndex = 0; @endphp
                                    @foreach($purchaseOrder->items as $item)
                                    @php
                                        $received = (float) ($item->received_quantity ?? 0);
                                        $returned = (float) ($returnedPerItem[$item->id] ?? 0);
                                        $maxReturn = max(0, $received - $returned);
                                        $hasSerial = isset($productsWithSerials[$item->product_id]);
                                        $itemBatches = $poBatches->get($item->product_id, collect());
                                        $itemBatchNumbers = $itemBatches->pluck('batch_number')->filter()->unique()->values()->all();
                                        $serialRaw = trim($item->serial_imei ?? '');
                                        $itemSerials = $serialRaw !== '' ? array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', str_replace(["\r\n", "\n", "\r"], ',', $serialRaw))))) : [];
                                        if (isset($poSerialsByBatch) && $itemBatches->isNotEmpty()) {
                                            $batchSerials = $itemBatches->flatMap(fn($b) => $poSerialsByBatch->get($b->id, collect())->pluck('serial_number'))->all();
                                            if (! empty($batchSerials)) {
                                                $itemSerials = array_values(array_unique(array_merge($itemSerials, $batchSerials)));
                                            }
                                        }
                                        $receivedSerialDisplay = count($itemSerials) > 0 ? implode(', ', array_slice($itemSerials, 0, 5)) . (count($itemSerials) > 5 ? ' (+' . (count($itemSerials)-5) . ' more)' : '') : '';
                                        $receivedBatchDisplay = count($itemBatchNumbers) > 0 ? implode(', ', $itemBatchNumbers) : '';
                                        $receivedSerialBatchDisplay = trim($receivedBatchDisplay . ($receivedBatchDisplay && $receivedSerialDisplay ? ' · ' : '') . $receivedSerialDisplay) ?: '—';
                                    @endphp
                                    @if($maxReturn > 0)
                                    <tr class="return-modal-row hover:bg-amber-50/50 transition-colors" data-item-id="{{ $item->id }}" data-serials='{{ str_replace("'", "&#39;", json_encode($itemSerials)) }}' data-batches='{{ str_replace("'", "&#39;", json_encode($itemBatchNumbers)) }}' data-max="{{ $maxReturn }}" data-unit-cost="{{ number_format($item->unit_cost, 2, '.', '') }}">
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-gray-900">{{ $item->product->name ?? '—' }}</div>
                                            @if($item->product && $item->product->sku)
                                                <div class="text-xs text-gray-500 font-mono">{{ $item->product->sku }}</div>
                                            @endif
                                        </td>
                                        @unless($hideSerialBatchField ?? false)
                                        <td class="px-4 py-3 max-w-[220px]">
                                            <span class="text-gray-600 font-mono text-xs break-all" title="{{ $receivedSerialBatchDisplay }}">{{ $receivedSerialBatchDisplay }}</span>
                                        </td>
                                        @endunless
                                        <td class="px-4 py-3 text-right text-gray-600">{{ number_format($received, 2) }}</td>
                                        <td class="px-4 py-3 text-right text-gray-600">{{ number_format($returned, 2) }}</td>
                                        <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ number_format($maxReturn, 2) }}</td>
                                        <td class="px-4 py-3">
                                            <input type="hidden" name="items[{{ $returnItemIndex }}][purchase_order_item_id]" value="{{ $item->id }}">
                                            <input type="number" step="any" min="0" max="{{ $maxReturn }}" name="items[{{ $returnItemIndex }}][quantity]" value="0"
                                                class="return-qty w-20 text-right rounded-lg border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 sm:text-sm">
                                        </td>
                                        @unless($hideSerialBatchField ?? false)
                                        <td class="px-4 py-3">
                                            <input type="text" name="items[{{ $returnItemIndex }}][serial_imei]" placeholder="{{ $hasSerial ? 'Serials' : '—' }}"
                                                class="return-serial w-full min-w-[100px] max-w-[160px] rounded-lg border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 sm:text-xs font-mono py-1.5">
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="text" name="items[{{ $returnItemIndex }}][batch_number]" placeholder="Batch"
                                                class="return-batch w-full min-w-[90px] max-w-[140px] rounded-lg border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 sm:text-xs font-mono py-1.5">
                                        </td>
                                        @endunless
                                    </tr>
                                    @php $returnItemIndex++; @endphp
                                    @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Supplier refund (Safe: Only enabled when order has paid amount) --}}
                    <div class="px-6 py-4 border-t border-gray-100 bg-green-50/50">
                        @if($actualPaid > 0)
                            <p class="text-sm font-semibold text-gray-800 mb-1"><i class="fas fa-hand-holding-usd text-green-600 mr-1.5"></i>Supplier refund (optional)</p>
                            <p class="text-xs text-gray-600 mb-3">Max refundable from supplier: <strong>{{ number_format($actualPaid, 2) }} {{ $storeCurrency }}</strong>.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="refund_amount" class="block text-sm font-medium text-gray-700 mb-1">Refund amount ({{ $storeCurrency }})</label>
                                    <input type="number" step="0.01" min="0" max="{{ $actualPaid }}" id="refund_amount" name="refund_amount" value="" placeholder="0"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm">
                                </div>
                                <div>
                                    <label for="refund_method" class="block text-sm font-medium text-gray-700 mb-1">Refund method</label>
                                    <select id="refund_method" name="refund_method" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm">
                                        <option value="cash">Cash</option>
                                        @if(isset($banks) && $banks->isNotEmpty())
                                        <optgroup label="Banks">
                                            @foreach($banks as $bank)
                                            <option value="bank_{{ $bank->id }}">{{ $bank->name }}{{ $bank->code ? ' (' . $bank->code . ')' : '' }}</option>
                                            @endforeach
                                        </optgroup>
                                        @endif
                                    </select>
                                </div>
                                <div>
                                    <label for="refund_date" class="block text-sm font-medium text-gray-700 mb-1">Refund date</label>
                                    <input type="date" id="refund_date" name="refund_date" value="{{ date('Y-m-d') }}"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm">
                                </div>
                                <div>
                                    <label for="refund_notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                                    <input type="text" id="refund_notes" name="refund_notes" placeholder="Optional"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm">
                                </div>
                            </div>
                            <input type="text" name="refund_reference" placeholder="Reference (optional)" class="mt-3 block w-full rounded-lg border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 sm:text-sm">
                        @else
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 flex items-start gap-2">
                                <i class="fas fa-info-circle text-amber-600 mt-0.5"></i>
                                <span>This purchase order has 0 paid balance. Returned items will automatically reduce the remaining payable due to the supplier; no supplier cash refund is required or applicable.</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Footer with summary and actions --}}
                <div class="flex-shrink-0 px-6 py-4 border-t border-gray-200 bg-gray-50 rounded-b-2xl flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-4 text-sm">
                        <span id="returnSummaryCount" class="text-gray-600">0 items</span>
                        <span id="returnSummaryTotal" class="font-semibold text-amber-700">0.00 {{ $storeCurrency }}</span>
                    </div>
                    <div class="flex gap-3">
                        <button type="button" onclick="document.getElementById('returnModal').classList.add('hidden')"
                            class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" id="returnSubmitBtn"
                            class="px-5 py-2.5 text-sm font-semibold text-white bg-amber-600 rounded-lg hover:bg-amber-700 shadow-sm transition-colors">
                            <i class="fas fa-undo mr-2"></i>Process Return
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Confirmation Modal (Enterprise Grade) -->
<div id="confirmationModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div id="modalOverlay" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity duration-200"></div>
    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0 relative z-10">
        <div id="modalPanel" class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all duration-200 sm:my-8 sm:w-full sm:max-w-lg border border-slate-200/80">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center space-x-3">
                    <div id="modalIconContainer" class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center flex-shrink-0 shadow-2xs">
                        <div id="modalIcon"><i class="fas fa-clipboard-check text-lg"></i></div>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 tracking-tight" id="modalTitle">Approve Purchase Order</h3>
                        <p class="text-xs text-slate-500 font-medium" id="modalSubtitle">Order Authorization & Workflow Action</p>
                    </div>
                </div>
                <button type="button" onclick="closeConfirmationModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <div class="p-6">
                <p class="text-sm text-slate-600 leading-relaxed mb-4" id="modalMessage">
                    Are you sure you want to approve this purchase order? Once approved, the order will be authorized and staff can proceed to receive inventory stock.
                </p>
                <div class="rounded-xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs text-xs mb-4">
                    <div class="divide-y divide-slate-100">
                        <div class="px-4 py-2.5 flex justify-between items-center bg-slate-50/40">
                            <span class="font-medium text-slate-500">PO Number</span>
                            <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200/60">#{{ $purchaseOrder->po_number }}</span>
                        </div>
                        @if($purchaseOrder->supplier)
                        <div class="px-4 py-2.5 flex justify-between items-center">
                            <span class="font-medium text-slate-500">Supplier</span>
                            <span class="font-semibold text-slate-800 truncate max-w-[220px]">{{ $purchaseOrder->supplier->name }}</span>
                        </div>
                        @endif
                        <div class="px-4 py-3 flex justify-between items-center bg-orange-50/30 border-t border-orange-100">
                            <span class="font-bold text-slate-800">Total Valuation</span>
                            <span class="font-extrabold text-orange-600 font-mono text-sm">{{ number_format($actualTotal, 2) }} {{ $storeCurrency }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-3 rounded-b-2xl">
                <button type="button" onclick="closeConfirmationModal()" 
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-slate-900 shadow-2xs transition-colors text-center">
                    Cancel
                </button>
                <button type="button" id="confirmButton" onclick="executeConfirmAction()" 
                    class="w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 rounded-xl text-xs font-bold text-white shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-offset-2">
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal (Enterprise Pattern: Safe & Connected) -->
<div id="paymentModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="relative w-full max-w-md rounded-2xl border border-slate-200/80 bg-white shadow-2xl overflow-hidden">
            <!-- Modal Header -->
            <div class="px-6 py-4.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200/80 flex items-center justify-center flex-shrink-0 shadow-2xs">
                        <i class="fas fa-money-bill-wave text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 tracking-tight">Record Supplier Payment</h3>
                        <p class="text-xs text-slate-500 font-medium">Accounting & Settlement Voucher</p>
                    </div>
                </div>
                <button type="button" onclick="closePaymentModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors" aria-label="Close">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <!-- Summary Card -->
            <div class="p-6 space-y-4">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 space-y-2 text-xs">
                    <div class="flex justify-between items-center"><span class="font-medium text-slate-500">PO Reference:</span><span class="font-mono font-bold text-slate-900" id="paymentPONumber"></span></div>
                    <div class="flex justify-between items-center"><span class="font-medium text-slate-500">Total Order Amount:</span><span class="font-semibold text-slate-800" id="paymentTotalAmount"></span></div>
                    <div class="flex justify-between items-center"><span class="font-medium text-slate-500">Already Paid:</span><span class="font-semibold text-emerald-600" id="paymentPaidAmount"></span></div>
                    <div class="flex justify-between items-center border-t border-slate-200/80 pt-2"><span class="font-bold text-slate-700">Outstanding Balance:</span><span class="font-extrabold text-rose-600 font-mono text-sm" id="paymentDueAmount"></span></div>
                </div>

                <form id="paymentForm" onsubmit="submitPayment(event)" class="space-y-4">
                    <input type="hidden" id="paymentPOId" name="po_id">
                    <div>
                        <label for="paymentAmount" class="block text-xs font-bold text-slate-700 mb-1.5">Payment Amount ({{ $storeCurrency }}) <span class="text-rose-500">*</span></label>
                        <input type="number" id="paymentAmount" name="amount" step="0.01" min="0.01" required class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm">
                        <p class="mt-1 text-[11px] text-slate-500">Max settleable: <span id="paymentMaxAmount" class="font-semibold"></span> {{ $storeCurrency }}</p>
                    </div>
                    <div>
                        <label for="paymentMethod" class="block text-xs font-bold text-slate-700 mb-1.5">Payment Method <span class="text-rose-500">*</span></label>
                        <select id="paymentMethod" name="payment_method" required class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm">
                            <option value="">Select method</option>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank transfer</option>
                            <option value="card">Card</option>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="rocket">Rocket</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-600 font-medium">Available Account Balance</span>
                            <span id="paymentAvailableAmount" data-available="" class="font-bold text-slate-800 font-mono">—</span>
                        </div>
                        <p id="paymentAvailableHint" class="mt-1 text-[11px] text-slate-500">Select payment method to verify ledger balance.</p>
                    </div>
                    <div id="paymentBankWrap" class="hidden">
                        <label for="paymentBankId" class="block text-xs font-bold text-slate-700 mb-1.5">Bank Account <span class="text-rose-500">*</span></label>
                        <select id="paymentBankId" name="payment_bank_id" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm">
                            <option value="">Select bank account</option>
                            @foreach(($banks ?? []) as $bank)
                                <option value="{{ $bank->id }}">{{ $bank->name }}{{ $bank->code ? ' (' . $bank->code . ')' : '' }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-500">Amount will be debited from selected bank ledger.</p>
                    </div>
                    <div>
                        <label for="paymentReference" class="block text-xs font-bold text-slate-700 mb-1.5">Transaction / Cheque Reference</label>
                        <input type="text" id="paymentReference" name="reference_number" placeholder="e.g. Cheque # / Bank Txn ID" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm">
                    </div>
                    <div>
                        <label for="paymentNotes" class="block text-xs font-bold text-slate-700 mb-1.5">Settlement Notes</label>
                        <textarea id="paymentNotes" name="notes" rows="2" placeholder="Optional notes for accounting ledger" class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-blue-500 focus:ring-blue-500 text-sm"></textarea>
                    </div>
                    <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                        <button type="button" onclick="closePaymentModal()" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors shadow-2xs text-center">Cancel</button>
                        <button type="submit" class="w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-all focus:ring-2 focus:ring-emerald-500">
                            <i class="fas fa-check-circle mr-1.5"></i> Post Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
window.storeCurrency = @json($storeCurrency);

// --- Serials Modal Functions ---
let currentModalSerials = [];
window.viewAllSerials = function(productName, serialsList) {
    currentModalSerials = Array.isArray(serialsList) ? serialsList : [];
    document.getElementById('serialsModalTitle').textContent = productName || 'Product Serials';
    document.getElementById('serialsModalSubtitle').textContent = currentModalSerials.length + ' Total Serials';
    document.getElementById('serialsModalSearch').value = '';
    renderSerialsList(currentModalSerials);
    document.getElementById('serialsModal').classList.remove('hidden');
};

window.closeSerialsModal = function() {
    document.getElementById('serialsModal').classList.add('hidden');
};

function renderSerialsList(serials) {
    const listEl = document.getElementById('serialsModalList');
    if (!listEl) return;
    if (serials.length === 0) {
        listEl.innerHTML = '<p class="text-xs text-slate-400 py-2">No serials match search.</p>';
        return;
    }
    listEl.innerHTML = serials.map(s => `
        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono bg-white text-slate-800 border border-slate-200 select-all shadow-2xs">${s}</span>
    `).join('');
}

window.filterSerialsList = function() {
    const query = (document.getElementById('serialsModalSearch').value || '').trim().toLowerCase();
    const filtered = query 
        ? currentModalSerials.filter(s => s.toLowerCase().includes(query))
        : currentModalSerials;
    renderSerialsList(filtered);
};

window.copyAllSerials = function() {
    if (currentModalSerials.length === 0) return;
    navigator.clipboard.writeText(currentModalSerials.join('\n')).then(() => {
        showToast('Copied ' + currentModalSerials.length + ' serials to clipboard!', 'success', 2500);
    });
};

// --- Return Modal Logic ---
window.openReturnModal = function() {
    var modal = document.getElementById('returnModal');
    if (modal) {
        modal.classList.remove('hidden');
        if (typeof updateReturnSummary === 'function') updateReturnSummary();
    }
};

function updateReturnSummary() {
    var total = 0;
    var count = 0;
    document.querySelectorAll('.return-modal-row').forEach(function(row) {
        var qtyInput = row.querySelector('.return-qty');
        var unitCost = parseFloat(row.getAttribute('data-unit-cost')) || 0;
        var qty = parseFloat(qtyInput && qtyInput.value) || 0;
        if (qty > 0) {
            count++;
            total += qty * unitCost;
        }
    });
    var countEl = document.getElementById('returnSummaryCount');
    var totalEl = document.getElementById('returnSummaryTotal');
    if (countEl) countEl.textContent = count === 0 ? '0 items' : (count === 1 ? '1 item' : count + ' items');
    if (totalEl) totalEl.textContent = total.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    
    var refundAmountEl = document.getElementById('refund_amount');
    var maxRefundable = parseFloat({{ (float)$actualPaid }}) || 0;
    if (refundAmountEl) {
        if (maxRefundable > 0) {
            if (refundAmountEl.value === '' || refundAmountEl.value === '0') {
                refundAmountEl.value = Math.min(total, maxRefundable).toFixed(2);
            }
        } else {
            refundAmountEl.value = '0.00';
        }
    }
}

var returnModal = document.getElementById('returnModal');
if (returnModal) {
    returnModal.addEventListener('input', function(e) {
        if (e.target && e.target.classList.contains('return-qty')) {
            updateReturnSummary();
        }
    });
}

var returnForm = document.getElementById('returnForm');
if (returnForm) {
    returnForm.addEventListener('submit', function(e) {
        var hasQty = false;
        returnForm.querySelectorAll('.return-qty').forEach(function(input) {
            if ((parseFloat(input.value) || 0) > 0) hasQty = true;
        });
        if (!hasQty) {
            e.preventDefault();
            showToast('Please enter at least one quantity to return.', 'warning', 4000);
        }
    });
}

// --- Confirmation Modal Functions ---
let pendingAction = null;
function showConfirmationModal(type, title, subtitle, message, confirmText, confirmClass, iconContainerClass, iconHtml) {
    const modal = document.getElementById('confirmationModal');
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalSubtitle').textContent = subtitle;
    document.getElementById('modalMessage').textContent = message;
    const confirmButton = document.getElementById('confirmButton');
    confirmButton.innerHTML = confirmText;
    confirmButton.className = `w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 rounded-xl text-xs font-bold text-white shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 ${confirmClass}`;
    
    const modalIconContainer = document.getElementById('modalIconContainer');
    modalIconContainer.className = `w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 shadow-2xs ${iconContainerClass}`;
    document.getElementById('modalIcon').innerHTML = iconHtml;

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    pendingAction = type;
}

function closeConfirmationModal() {
    document.getElementById('confirmationModal').classList.add('hidden');
    document.body.style.overflow = '';
    pendingAction = null;
}

function executeConfirmAction() {
    const confirmButton = document.getElementById('confirmButton');
    if (confirmButton) {
        confirmButton.disabled = true;
        confirmButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing...';
    }
    if (pendingAction === 'approve') {
        document.getElementById('approve-form').submit();
    } else if (pendingAction === 'cancel') {
        document.getElementById('cancel-form').submit();
    }
}

function confirmApprove() {
    showConfirmationModal(
        'approve',
        'Approve Purchase Order',
        'Order Authorization & Workflow Action',
        'Are you sure you want to approve this purchase order? Once approved, inbound stock receipt will be authorized.',
        '<i class="fas fa-check-circle mr-1.5"></i> Authorize & Approve',
        'bg-blue-600 hover:bg-blue-700 focus:ring-blue-500',
        'bg-blue-50 text-blue-600 border border-blue-200/80',
        '<i class="fas fa-clipboard-check text-lg"></i>'
    );
}

function confirmCancel() {
    showConfirmationModal(
        'cancel',
        'Cancel Purchase Order',
        'Order Void Action',
        'Are you sure you want to cancel this purchase order? This action cannot be undone.',
        '<i class="fas fa-ban mr-1.5"></i> Void & Cancel Order',
        'bg-rose-600 hover:bg-rose-700 focus:ring-rose-500',
        'bg-rose-50 text-rose-600 border border-rose-200/80',
        '<i class="fas fa-ban text-lg"></i>'
    );
}

// --- Payment Modal Functions ---
function openPaymentModal(poId, poNumber, dueAmount, totalAmount, paidAmount) {
    document.getElementById('paymentPOId').value = poId;
    document.getElementById('paymentPONumber').textContent = poNumber;
    document.getElementById('paymentTotalAmount').textContent = parseFloat(totalAmount).toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    document.getElementById('paymentPaidAmount').textContent = parseFloat(paidAmount).toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    document.getElementById('paymentDueAmount').textContent = parseFloat(dueAmount).toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    document.getElementById('paymentMaxAmount').textContent = parseFloat(dueAmount).toFixed(2);
    document.getElementById('paymentAmount').value = parseFloat(dueAmount).toFixed(2);
    document.getElementById('paymentAmount').max = parseFloat(dueAmount).toFixed(2);
    document.getElementById('paymentModal').classList.remove('hidden');
    updatePaymentBankVisibility();
    refreshPaymentAvailableBalance();
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.add('hidden');
    document.getElementById('paymentForm').reset();
}

function submitPayment(event) {
    event.preventDefault();
    const formData = new FormData(event.target);
    const poId = formData.get('po_id');
    const amount = parseFloat(formData.get('amount'));
    const dueAmount = parseFloat(document.getElementById('paymentDueAmount').textContent.replace(/[^0-9.-]/g, ''));
    
    if (amount > dueAmount + 0.01) {
        showToast('Payment amount cannot exceed due amount!', 'error', 4000);
        return;
    }
    
    if (amount <= 0) {
        showToast('Payment amount must be greater than 0!', 'error', 4000);
        return;
    }

    const paymentMethod = formData.get('payment_method');
    const paymentBankId = formData.get('payment_bank_id');
    if (paymentMethod && paymentMethod !== 'cash' && !paymentBankId) {
        showToast('Please select a bank account for this payment method.', 'error', 4000);
        return;
    }

    const data = {
        amount: amount,
        payment_method: paymentMethod,
        payment_bank_id: paymentBankId || null,
        bank_id: paymentBankId || null,
        reference_number: formData.get('reference_number') || null,
        reference: formData.get('reference_number') || null,
        notes: formData.get('notes') || null,
        _token: '{{ csrf_token() }}'
    };
    
    fetch(`/purchase-orders/${poId}/make-payment`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': data._token
        },
        body: JSON.stringify(data)
    })
    .then(async (response) => {
        const raw = await response.text();
        let payload = {};
        try { payload = raw ? JSON.parse(raw) : {}; } catch (e) { payload = { message: raw || 'Unexpected response.' }; }
        if (!response.ok) {
            return Promise.reject({
                status: response.status,
                message: payload.message || payload.error || `Payment failed (${response.status})`,
                payload: payload
            });
        }
        return payload;
    })
    .then(result => {
        if (result.success !== false && !result.error) {
            showToast(`Payment of ${amount.toFixed(2)} ${window.storeCurrency || 'BDT'} recorded successfully!`, 'success', 3000);
            closePaymentModal();
            setTimeout(() => { window.location.reload(); }, 1200);
        } else {
            showToast('Payment Error: ' + (result.message || result.error || 'Payment failed'), 'error', 5000);
        }
    })
    .catch(error => {
        const validationMessage = (error && error.payload && error.payload.errors)
            ? Object.values(error.payload.errors).flat().find(Boolean)
            : null;
        showToast('Payment Error: ' + (validationMessage || error.message || 'An error occurred.'), 'error', 5000);
    });
}

function updatePaymentBankVisibility() {
    const methodEl = document.getElementById('paymentMethod');
    const wrap = document.getElementById('paymentBankWrap');
    const bankSelect = document.getElementById('paymentBankId');
    if (!methodEl || !wrap || !bankSelect) return;
    const nonCash = (methodEl.value || '') !== '' && methodEl.value !== 'cash';
    wrap.classList.toggle('hidden', !nonCash);
    bankSelect.required = nonCash;
    if (!nonCash) bankSelect.value = '';
    refreshPaymentAvailableBalance();
}

async function refreshPaymentAvailableBalance() {
    const methodEl = document.getElementById('paymentMethod');
    const bankSelect = document.getElementById('paymentBankId');
    const amountEl = document.getElementById('paymentAvailableAmount');
    const hintEl = document.getElementById('paymentAvailableHint');
    if (!methodEl || !amountEl || !hintEl) return;

    amountEl.textContent = '—';
    amountEl.dataset.available = '';
    hintEl.textContent = 'Checking available balance...';

    const method = methodEl.value || '';
    const warehouseId = @json($purchaseOrder->warehouse_id ?? null);

    try {
        if (!method) {
            hintEl.textContent = 'Select payment method to check available balance.';
            return;
        }
        let url = '';
        if (method === 'cash') {
            const params = new URLSearchParams({ source: 'cash', warehouse_id: warehouseId ? String(warehouseId) : '' });
            url = `{{ route('banks.available-balance') }}?${params.toString()}`;
        } else {
            const bankId = bankSelect ? (bankSelect.value || '') : '';
            if (!bankId) {
                hintEl.textContent = 'Select bank account to check available balance.';
                return;
            }
            const params = new URLSearchParams({ source: 'bank', bank_id: bankId });
            url = `{{ route('banks.available-balance') }}?${params.toString()}`;
        }

        const response = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        const payload = await response.json();
        const available = (payload && payload.available != null) ? parseFloat(payload.available) : NaN;

        if (!response.ok || !Number.isFinite(available)) {
            hintEl.textContent = 'Unable to load balance right now.';
            return;
        }

        amountEl.dataset.available = String(available);
        amountEl.textContent = `${available.toFixed(2)} ${window.storeCurrency || 'BDT'}`;
        hintEl.textContent = method === 'cash' ? 'From store cash on hand.' : 'From selected bank balance.';
    } catch (e) {
        hintEl.textContent = 'Unable to load balance right now.';
    }
}

document.getElementById('paymentMethod')?.addEventListener('change', updatePaymentBankVisibility);
document.getElementById('paymentBankId')?.addEventListener('change', refreshPaymentAvailableBalance);

// --- Toast Functions ---
function showToast(message, type = 'info', duration = 3500) {
    const toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) return;
    const toastId = 'toast-' + Date.now();
    const colors = {
        success: 'bg-emerald-600 text-white',
        error: 'bg-rose-600 text-white',
        warning: 'bg-amber-500 text-white',
        info: 'bg-blue-600 text-white'
    };
    const toast = document.createElement('div');
    toast.id = toastId;
    toast.className = `${colors[type] || colors.info} px-5 py-3.5 rounded-xl shadow-xl flex items-center justify-between gap-3 text-xs font-semibold transform transition-all duration-200 min-w-[280px] max-w-md`;
    toast.innerHTML = `<span>${message}</span><button onclick="document.getElementById('${toastId}')?.remove()" class="opacity-80 hover:opacity-100"><i class="fas fa-times"></i></button>`;
    toastContainer.appendChild(toast);
    if (duration > 0) setTimeout(() => toast.remove(), duration);
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeConfirmationModal();
        closePaymentModal();
        closeSerialsModal();
    }
});
</script>
@endsection
