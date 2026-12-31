@extends('layouts.app')

@section('title', 'Warranty details')

@php
    $stage = $productWarranty->claim_stage ?? \App\Modules\Product\Models\ProductWarranty::STAGE_WITH_CUSTOMER;
    $stages = [
        \App\Modules\Product\Models\ProductWarranty::STAGE_WITH_CUSTOMER => ['label' => 'With customer', 'icon' => 'fa-user'],
        \App\Modules\Product\Models\ProductWarranty::STAGE_RECEIVED_FROM_CUSTOMER => ['label' => 'Received from customer', 'icon' => 'fa-box-open'],
        \App\Modules\Product\Models\ProductWarranty::STAGE_SENT_TO_SUPPLIER => ['label' => 'Sent to supplier', 'icon' => 'fa-truck'],
        \App\Modules\Product\Models\ProductWarranty::STAGE_AT_SUPPLIER => ['label' => 'At supplier', 'icon' => 'fa-warehouse'],
        \App\Modules\Product\Models\ProductWarranty::STAGE_RETURNED_FROM_SUPPLIER => ['label' => 'Returned from supplier', 'icon' => 'fa-undo'],
        \App\Modules\Product\Models\ProductWarranty::STAGE_READY_FOR_PICKUP => ['label' => 'Ready for pickup', 'icon' => 'fa-bell'],
        \App\Modules\Product\Models\ProductWarranty::STAGE_COLLECTED => ['label' => 'Collected by customer', 'icon' => 'fa-check-circle'],
    ];
    $stageOrder = array_keys($stages);
    $currentIndex = array_search($stage, $stageOrder, true);
    if ($currentIndex === false) {
        $currentIndex = 0;
    }
@endphp

@section('content')
<div class="min-h-screen bg-slate-50/60">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <nav class="flex items-center gap-2 text-sm text-slate-500 mb-6">
            <a href="{{ route('dashboard') }}" class="hover:text-orange-600 font-medium">Dashboard</a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <a href="{{ route('product-warranty.index') }}" class="hover:text-orange-600 font-medium">Product Warranty</a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <span class="text-slate-700 font-medium">Warranty #{{ $productWarranty->id }}</span>
        </nav>

        <header class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">{{ $productWarranty->product_name ?? $productWarranty->product?->name ?? 'Warranty' }}</h1>
                <p class="mt-1 text-sm text-slate-500">Warranty valid until {{ $productWarranty->end_date->format('M j, Y') }}</p>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium mt-2
                    @if($productWarranty->status === 'returned') bg-slate-100 text-slate-700
                    @elseif($productWarranty->status === 'active' && $productWarranty->end_date->isFuture()) bg-emerald-50 text-emerald-700
                    @else bg-amber-50 text-amber-700
                    @endif">
                    @if($productWarranty->status === 'returned') Returned
                    @elseif($productWarranty->end_date->isFuture()) Active
                    @else Expired
                    @endif
                </span>
                @if($stage !== \App\Modules\Product\Models\ProductWarranty::STAGE_WITH_CUSTOMER && $stage !== \App\Modules\Product\Models\ProductWarranty::STAGE_COLLECTED)
                <span class="ml-2 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium bg-teal-50 text-teal-700">Claim: {{ $stages[$stage]['label'] ?? $stage }}</span>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('product-warranty.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Back to list</a>
            </div>
        </header>

        {{-- Active warranty with customer: choose Return to stock OR Start claim (send to supplier) --}}
        @php $hasClaimStage = \Illuminate\Support\Facades\Schema::hasColumn('product_warranties', 'claim_stage'); @endphp
        @if($hasClaimStage && $productWarranty->status === 'active' && $productWarranty->end_date->isFuture() && ($stage === \App\Modules\Product\Models\ProductWarranty::STAGE_WITH_CUSTOMER || empty($productWarranty->claim_stage)) && auth()->user()->hasPermission('warranty.manage'))
        <div id="start-claim" class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80">
                <h2 class="text-base font-semibold text-slate-900">Product taken back from customer – what next?</h2>
                <p class="text-sm text-slate-600 mt-1">Choose one: <strong>Return to stock</strong> (add back to inventory, no supplier), or <strong>Start warranty claim</strong> (send to supplier for check/repair, then customer collects).</p>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="rounded-lg border-2 border-teal-200 bg-teal-50/50 p-5">
                    <h3 class="text-sm font-semibold text-teal-900">Start warranty claim (send to supplier)</h3>
                    <p class="mt-1 text-xs text-slate-600">Receive the product from the customer, then send it to the supplier. Supplier checks/repairs and sends it back. You then notify the customer and they collect.</p>
                    <form action="{{ route('product-warranty.receive-from-customer', $productWarranty) }}" method="POST" class="mt-4">
                        @csrf
                        <div class="mb-3">
                            <label for="receive_notes" class="block text-xs font-medium text-slate-700 mb-1">Notes (optional)</label>
                            <textarea id="receive_notes" name="notes" rows="2" placeholder="e.g. Condition when received" class="block w-full rounded-lg border-slate-300 text-sm py-2 px-3">{{ old('notes') }}</textarea>
                        </div>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Receive from customer</button>
                    </form>
                </div>
                <div class="rounded-lg border-2 border-amber-200 bg-amber-50/50 p-5">
                    <h3 class="text-sm font-semibold text-amber-900">Return to stock</h3>
                    <p class="mt-1 text-xs text-slate-600">Product is added back to inventory and serial/IMEI is restored. No supplier involved. Use when the item is not going for repair/claim.</p>
                    <a href="{{ route('product-warranty.return', $productWarranty) }}" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-amber-700">Process return to stock</a>
                </div>
            </div>
        </div>
        @endif

        {{-- Workflow timeline (when claim has started) --}}
        @if($stage !== \App\Modules\Product\Models\ProductWarranty::STAGE_WITH_CUSTOMER || $productWarranty->received_from_customer_at)
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-semibold text-slate-900">Warranty claim workflow</h2>
            </div>
            <div class="px-6 py-5">
                <div class="flex flex-wrap gap-x-6 gap-y-4">
                    @foreach($stageOrder as $i => $s)
                        @php $done = $i <= $currentIndex || ($s === \App\Modules\Product\Models\ProductWarranty::STAGE_COLLECTED && $stage === \App\Modules\Product\Models\ProductWarranty::STAGE_COLLECTED); @endphp
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full text-sm {{ $done ? 'bg-teal-100 text-teal-700' : 'bg-slate-100 text-slate-400' }}">
                                @if($done && $s === $stage)<i class="fas {{ $stages[$s]['icon'] ?? 'fa-circle' }}"></i>
                                @elseif($done)<i class="fas fa-check text-teal-600"></i>
                                @else<i class="fas {{ $stages[$s]['icon'] ?? 'fa-circle' }}"></i>
                                @endif
                            </span>
                            <span class="text-sm {{ $done ? 'font-medium text-slate-900' : 'text-slate-500' }}">{{ $stages[$s]['label'] ?? $s }}</span>
                        </div>
                        @if($s !== \App\Modules\Product\Models\ProductWarranty::STAGE_COLLECTED)
                        <span class="text-slate-300 hidden sm:inline">→</span>
                        @endif
                    @endforeach
                </div>
                @if($productWarranty->supplier)
                <p class="mt-3 text-sm text-slate-600"><strong>Supplier:</strong> {{ $productWarranty->supplier->name }}</p>
                @endif
            </div>
        </div>
        @endif

        {{-- Next action: Send to supplier --}}
        @if($stage === \App\Modules\Product\Models\ProductWarranty::STAGE_RECEIVED_FROM_CUSTOMER && auth()->user()->hasPermission('warranty.manage'))
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-slate-100 bg-teal-50/80">
                <h2 class="text-base font-semibold text-slate-900">Next: Send to supplier</h2>
            </div>
            <form action="{{ route('product-warranty.send-to-supplier', $productWarranty) }}" method="POST" class="p-6">
                @csrf
                <div class="mb-4">
                    <label for="supplier_id" class="block text-sm font-medium text-slate-700 mb-1">Supplier <span class="text-red-500">*</span></label>
                    <select id="supplier_id" name="supplier_id" required class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">
                        <option value="">Select supplier</option>
                        @foreach($suppliers ?? [] as $sup)
                            <option value="{{ $sup->id }}" {{ old('supplier_id', $defaultSupplierId ?? $productWarranty->supplier_id) == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                        @endforeach
                    </select>
                    @if(isset($defaultSupplierId) && $defaultSupplierId)
                    <p class="mt-1 text-xs text-slate-500">Pre-selected from this product’s purchase history (most recent order).</p>
                    @endif
                </div>
                <div class="mb-4">
                    <label for="send_notes" class="block text-sm font-medium text-slate-700 mb-1">Notes (optional)</label>
                    <textarea id="send_notes" name="notes" rows="2" class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">{{ old('notes') }}</textarea>
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Mark sent to supplier</button>
            </form>
        </div>
        @endif

        {{-- Next action: Mark at supplier (optional step when product is with supplier) --}}
        @if($stage === \App\Modules\Product\Models\ProductWarranty::STAGE_SENT_TO_SUPPLIER && auth()->user()->hasPermission('warranty.manage'))
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80">
                <h2 class="text-base font-semibold text-slate-900">Supplier has the product</h2>
                <p class="text-sm text-slate-600 mt-1">Mark that the supplier has received it and is checking or repairing. When they send it back to you, use "Returned from supplier" below.</p>
            </div>
            <form action="{{ route('product-warranty.mark-at-supplier', $productWarranty) }}" method="POST" class="p-6">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-slate-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-700">Mark at supplier</button>
            </form>
        </div>
        @endif

        {{-- Next action: Returned from supplier --}}
        @if(in_array($stage, [\App\Modules\Product\Models\ProductWarranty::STAGE_SENT_TO_SUPPLIER, \App\Modules\Product\Models\ProductWarranty::STAGE_AT_SUPPLIER], true) && auth()->user()->hasPermission('warranty.manage'))
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-slate-100 bg-teal-50/80">
                <h2 class="text-base font-semibold text-slate-900">Next: Product returned from supplier</h2>
                <p class="text-sm text-slate-600 mt-1">Supplier has sent the product back to you. Record that you received it. Then notify the customer that their warranty product is on its way or ready for pickup.</p>
            </div>
            <form action="{{ route('product-warranty.returned-from-supplier', $productWarranty) }}" method="POST" class="p-6">
                @csrf
                <div class="mb-4">
                    <label for="returned_notes" class="block text-sm font-medium text-slate-700 mb-1">Notes (optional)</label>
                    <textarea id="returned_notes" name="notes" rows="2" placeholder="e.g. Condition, tracking number" class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">{{ old('notes') }}</textarea>
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Mark returned from supplier</button>
            </form>
        </div>
        @endif

        {{-- Next action: Notify customer --}}
        @if($stage === \App\Modules\Product\Models\ProductWarranty::STAGE_RETURNED_FROM_SUPPLIER && auth()->user()->hasPermission('warranty.manage'))
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-slate-100 bg-teal-50/80">
                <h2 class="text-base font-semibold text-slate-900">Next: Notify customer</h2>
                <p class="text-sm text-slate-600 mt-1">Inform the customer that their warranty product is on its way back or ready for pickup. Then they can come and collect it.</p>
                @if($productWarranty->customer)
                <div class="mt-3 flex flex-wrap gap-4 text-sm">
                    <span class="font-medium text-slate-700">{{ $productWarranty->customer->name }}</span>
                    @if($productWarranty->customer->phone)
                    <a href="tel:{{ $productWarranty->customer->phone }}" class="text-teal-600 hover:text-teal-800 font-medium"><i class="fas fa-phone mr-1"></i>{{ $productWarranty->customer->phone }}</a>
                    @endif
                    @if($productWarranty->customer->email)
                    <a href="mailto:{{ $productWarranty->customer->email }}" class="text-teal-600 hover:text-teal-800 font-medium"><i class="fas fa-envelope mr-1"></i>{{ $productWarranty->customer->email }}</a>
                    @endif
                </div>
                @endif
            </div>
            <form action="{{ route('product-warranty.notify-customer', $productWarranty) }}" method="POST" class="p-6">
                @csrf
                <div class="mb-4">
                    <label for="notify_notes" class="block text-sm font-medium text-slate-700 mb-1">Notes (optional)</label>
                    <textarea id="notify_notes" name="notes" rows="2" placeholder="e.g. SMS sent: Product ready for pickup. Called customer." class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">{{ old('notes') }}</textarea>
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Mark customer notified</button>
            </form>
        </div>
        @endif

        {{-- Next action: Collected by customer --}}
        @if(in_array($stage, [\App\Modules\Product\Models\ProductWarranty::STAGE_READY_FOR_PICKUP, \App\Modules\Product\Models\ProductWarranty::STAGE_RETURNED_FROM_SUPPLIER], true) && auth()->user()->hasPermission('warranty.manage'))
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-slate-100 bg-teal-50/80">
                <h2 class="text-base font-semibold text-slate-900">Next: Customer collected</h2>
                <p class="text-sm text-slate-600 mt-1">When the customer has taken the product, mark as collected. This closes the warranty claim.</p>
                @if($productWarranty->customer && $stage === \App\Modules\Product\Models\ProductWarranty::STAGE_READY_FOR_PICKUP)
                <div class="mt-3 flex flex-wrap gap-4 text-sm">
                    <span class="font-medium text-slate-700">{{ $productWarranty->customer->name }}</span>
                    @if($productWarranty->customer->phone)<a href="tel:{{ $productWarranty->customer->phone }}" class="text-teal-600 hover:text-teal-800"><i class="fas fa-phone mr-1"></i>{{ $productWarranty->customer->phone }}</a>@endif
                    @if($productWarranty->customer->email)<a href="mailto:{{ $productWarranty->customer->email }}" class="text-teal-600 hover:text-teal-800"><i class="fas fa-envelope mr-1"></i>{{ $productWarranty->customer->email }}</a>@endif
                </div>
                @endif
            </div>
            <form action="{{ route('product-warranty.mark-collected', $productWarranty) }}" method="POST" class="p-6">
                @csrf
                <div class="mb-4">
                    <label for="collected_notes" class="block text-sm font-medium text-slate-700 mb-1">Notes (optional)</label>
                    <textarea id="collected_notes" name="notes" rows="2" class="block w-full rounded-lg border-slate-300 text-sm py-2.5 px-3">{{ old('notes') }}</textarea>
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Mark collected by customer</button>
            </form>
        </div>
        @endif

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-semibold text-slate-900">Details</h2>
            </div>
            <dl class="px-6 py-5 grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Product</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-900">{{ $productWarranty->product_name ?? $productWarranty->product?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Warranty valid from</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $productWarranty->start_date->format('M j, Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Warranty valid until</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $productWarranty->end_date->format('M j, Y') }}</dd>
                </div>
                @if($productWarranty->warranty_type)
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Warranty type</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $productWarranty->warranty_type }}</dd>
                </div>
                @endif
                @if($productWarranty->serial_imei)
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Serial / IMEI</dt>
                    <dd class="mt-1 text-sm font-mono text-slate-900">{{ $productWarranty->serial_imei }}</dd>
                </div>
                @endif
                @if($productWarranty->customer)
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Customer</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $productWarranty->customer->name }}</dd>
                </div>
                @endif
                @if($productWarranty->salesOrder)
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Sales order</dt>
                    <dd class="mt-1"><a href="{{ route('sales-orders.show', $productWarranty->salesOrder) }}" class="text-sm font-medium text-orange-600 hover:text-orange-700">{{ $productWarranty->salesOrder->order_number }}</a></dd>
                </div>
                @endif
                @if($productWarranty->received_from_customer_at)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Received from customer</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $productWarranty->received_from_customer_at->format('M j, Y H:i') }}</dd>
                    @if($productWarranty->received_from_customer_notes)<dd class="mt-1 text-sm text-slate-600">{{ $productWarranty->received_from_customer_notes }}</dd>@endif
                </div>
                @endif
                @if($productWarranty->sent_to_supplier_at)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Sent to supplier</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $productWarranty->sent_to_supplier_at->format('M j, Y H:i') }}@if($productWarranty->supplier) — {{ $productWarranty->supplier->name }}@endif</dd>
                    @if($productWarranty->sent_to_supplier_notes)<dd class="mt-1 text-sm text-slate-600">{{ $productWarranty->sent_to_supplier_notes }}</dd>@endif
                </div>
                @endif
                @if($productWarranty->returned_from_supplier_at)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Returned from supplier</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $productWarranty->returned_from_supplier_at->format('M j, Y H:i') }}</dd>
                    @if($productWarranty->returned_from_supplier_notes)<dd class="mt-1 text-sm text-slate-600">{{ $productWarranty->returned_from_supplier_notes }}</dd>@endif
                </div>
                @endif
                @if($productWarranty->notified_customer_at)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Customer notified</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $productWarranty->notified_customer_at->format('M j, Y H:i') }}</dd>
                    @if($productWarranty->notified_customer_notes)<dd class="mt-1 text-sm text-slate-600">{{ $productWarranty->notified_customer_notes }}</dd>@endif
                </div>
                @endif
                @if($productWarranty->collected_at)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Collected by customer</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $productWarranty->collected_at->format('M j, Y H:i') }}</dd>
                    @if($productWarranty->collected_notes)<dd class="mt-1 text-sm text-slate-600">{{ $productWarranty->collected_notes }}</dd>@endif
                </div>
                @endif
                @if($productWarranty->status === 'returned' && $productWarranty->returned_at && !$productWarranty->claim_stage)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Returned at (to stock)</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $productWarranty->returned_at?->format('M j, Y H:i') }}</dd>
                    @if($productWarranty->return_notes)
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider mt-3">Return notes</dt>
                    <dd class="mt-1 text-sm text-slate-600">{{ $productWarranty->return_notes }}</dd>
                    @endif
                </div>
                @endif
                @if($productWarranty->notes)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Notes</dt>
                    <dd class="mt-1 text-sm text-slate-600">{{ $productWarranty->notes }}</dd>
                </div>
                @endif
            </dl>
        </div>
    </div>
</div>
@endsection
