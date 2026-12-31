@extends('layouts.app')

@php
    $salesOrder = $salesOrder ?? $order ?? null;
    $banks = $banks ?? collect();
    $hideSerialBatchField = $hideSerialBatchField ?? false;
    $returnedSerialsPerItem = $returnedSerialsPerItem ?? [];

    $customerWallet = ($salesOrder && $salesOrder->customer && $salesOrder->customer->id)
        ? app(\App\Modules\Crm\Services\CustomerService::class)->getCustomerWalletSummary($salesOrder->customer)
        : [];
    $customerTotalDue = (float) ($customerWallet['total_due'] ?? ($salesOrder?->due_amount ?? 0));
    $customerInvoiceDue = (float) ($customerWallet['invoice_due'] ?? ($salesOrder?->due_amount ?? 0));
    $customerOpeningDue = (float) ($customerWallet['opening_due'] ?? 0);
    $customerOtherInvoiceDue = max(0.0, round($customerInvoiceDue - (float) ($salesOrder?->due_amount ?? 0), 2));
    $customerDefaultDueType = $customerInvoiceDue > 0 ? 'invoice_due' : 'opening_due';
    $customerDefaultDueAmount = $customerInvoiceDue > 0 ? $customerInvoiceDue : $customerOpeningDue;
    $excessAllocations = $salesOrder ? $salesOrder->getExcessPaymentAllocations() : [
        'has_excess' => false,
        'total_collected' => (float) ($salesOrder?->paid_amount ?? 0),
        'this_order_paid' => (float) ($salesOrder?->paid_amount ?? 0),
        'total_excess' => 0.0,
        'other_orders' => [],
        'other_orders_total' => 0.0,
        'opening_due' => [],
        'opening_due_total' => 0.0,
    ];
@endphp

@section('title', ($salesOrder?->return_sales_order_id ? 'Return Order' : 'Sales Order') . ' #' . ($salesOrder?->order_number ?? ''))

@php
    $hideLayoutAlerts = true; // Hide layout alerts since we handle them as toasts
@endphp

@section('content')
@php
    $isReturnOrder = $salesOrder->return_sales_order_id && $salesOrder->originalOrder;
@endphp
<div class="px-4 sm:px-6 lg:px-8 {{ $isReturnOrder ? 'return-order-page' : '' }}">
    <div class="{{ $isReturnOrder ? 'pb-4 border-b-4 border-red-400' : '' }}">
        <div class="mb-4">
            <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                <h1 class="text-2xl font-semibold text-gray-900">
                    @if($isReturnOrder)
                        Return order #{{ $salesOrder->order_number }}
                    @else
                        Sales Order #{{ $salesOrder->order_number }}
                    @endif
                </h1>

                @if($isReturnOrder)
                    <span class="inline-flex items-center rounded-md bg-red-600 px-3 py-1 text-sm font-bold uppercase tracking-wide text-white shadow-sm">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                        </svg>
                        Return order
                    </span>
                @else
                    {{-- Order Lifecycle Status Badge --}}
                    @php
                        $orderStatusVal = (string) $salesOrder->status;
                        $statusBadgeClass = match($orderStatusVal) {
                            'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'processing' => 'bg-blue-100 text-blue-800 border-blue-200',
                            'confirmed' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                            'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'suspended' => 'bg-gray-100 text-gray-800 border-gray-200',
                            'cancelled', 'voided' => 'bg-rose-100 text-rose-800 border-rose-200',
                            default => 'bg-gray-100 text-gray-800 border-gray-200',
                        };
                        $statusBadgeDot = match($orderStatusVal) {
                            'completed' => 'bg-emerald-500',
                            'processing' => 'bg-blue-500 animate-pulse',
                            'confirmed' => 'bg-indigo-500',
                            'pending' => 'bg-amber-500',
                            'suspended' => 'bg-gray-400',
                            'cancelled', 'voided' => 'bg-rose-500',
                            default => 'bg-gray-400',
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold border {{ $statusBadgeClass }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $statusBadgeDot }}"></span>
                        {{ ucfirst($orderStatusVal) }}
                    </span>

                    {{-- Payment Status Badge --}}
                    @php
                        $effPaymentStatus = method_exists($salesOrder, 'effectivePaymentStatus') ? $salesOrder->effectivePaymentStatus() : (string) $salesOrder->payment_status;
                        $paymentBadgeClass = match($effPaymentStatus) {
                            'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-300',
                            'partial', 'partially_refunded' => 'bg-amber-50 text-amber-700 border-amber-300',
                            'refunded' => 'bg-purple-50 text-purple-700 border-purple-300',
                            default => 'bg-rose-50 text-rose-700 border-rose-300',
                        };
                        $paymentBadgeLabel = match($effPaymentStatus) {
                            'paid' => 'Paid',
                            'partial' => 'Partially Paid (Due: ' . number_format($salesOrder->due_amount, 2) . ' ' . ($storeCurrency ?? 'BDT') . ')',
                            'refunded' => 'Refunded',
                            'partially_refunded' => 'Partially Refunded',
                            default => 'Unpaid (Due: ' . number_format($salesOrder->due_amount, 2) . ' ' . ($storeCurrency ?? 'BDT') . ')',
                        };
                    @endphp
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold border {{ $paymentBadgeClass }}">
                        {{ $paymentBadgeLabel }}
                    </span>

                    {{-- Fulfillment Status Badge --}}
                    @if($salesOrder->fulfillment_status)
                        @php
                            $fulfillBadgeClass = match($salesOrder->fulfillment_status) {
                                'fulfilled' => 'bg-teal-50 text-teal-700 border-teal-300',
                                'partial' => 'bg-amber-50 text-amber-700 border-amber-300',
                                default => 'bg-slate-100 text-slate-700 border-slate-300',
                            };
                        @endphp
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium border {{ $fulfillBadgeClass }}">
                            {{ ucfirst($salesOrder->fulfillment_status) }}
                            @if($salesOrder->hasBackorders())
                                (Backorder)
                            @endif
                        </span>
                    @endif

                    {{-- Order Channel / Type Badge --}}
                    @if($salesOrder->order_type)
                        <span class="inline-flex items-center rounded-full bg-slate-100 border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 uppercase tracking-wider">
                            {{ $salesOrder->order_type }}
                        </span>
                    @endif
                @endif
            </div>
            <p class="mt-2 text-sm text-gray-600 flex flex-wrap items-center gap-x-2 gap-y-1">
                @if($isReturnOrder)
                    <span>Items returned from original order. Stock and payments are adjusted for this return.</span>
                @else
                    <span>Order details and items</span>
                    <span class="text-gray-300">•</span>
                    <span>Placed on <strong class="text-gray-800">{{ $salesOrder->order_date ? $salesOrder->order_date->format('d M Y') : 'N/A' }}</strong></span>
                    <span class="text-gray-300">•</span>
                    <span>Warehouse: <strong class="text-gray-800">{{ $salesOrder->warehouse?->name ?? 'Default Warehouse' }}</strong></span>
                    <span class="text-gray-300">•</span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-xs sm:text-sm shadow-2xs">
                        <i class="fas fa-user text-blue-600 text-xs"></i>
                        <span class="text-blue-700 font-medium">Customer:</span>
                        @if($salesOrder->customer)
                            <a href="{{ route('customers.show', $salesOrder->customer->id) }}" class="font-bold text-blue-900 hover:text-blue-700 hover:underline">
                                {{ $salesOrder->customer->name }}
                            </a>
                        @else
                            <strong class="font-bold text-blue-900">Walk-in Customer</strong>
                        @endif
                    </span>
                @endif
            </p>
        </div>
        <div class="flex flex-nowrap gap-2 overflow-x-auto">
            @if(in_array($salesOrder->status, ['draft', 'pending', 'confirmed', 'processing']))
            <a href="{{ route('sales-orders.edit', $salesOrder->id) }}" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition-colors whitespace-nowrap">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5h2m-1 0v14m-7-7h14"></path>
                </svg>
                Edit
            </a>
            @endif
            @if(in_array($salesOrder->status, ['draft', 'pending']))
            <form action="{{ route('sales-orders.start-processing', $salesOrder->id) }}" method="POST" class="inline flex-shrink-0" id="startProcessingForm">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition-colors whitespace-nowrap cursor-pointer">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Start Processing
                </button>
            </form>
            @endif
            @if(in_array($salesOrder->status, ['draft', 'pending', 'confirmed', 'processing']))
            <form action="{{ route('sales-orders.complete', $salesOrder->id) }}" method="POST" class="inline flex-shrink-0" id="completeForm">
                @csrf
                <button type="button" onclick="showConfirm('Are you sure you want to complete this order? This will process stock out and create stock ledger entries.', function(result) { if (result) { var f = document.getElementById('completeForm'); if (f) { setTimeout(function() { f.submit(); }, 0); } } });" class="inline-flex items-center justify-center rounded-lg bg-green-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-green-700 transition-colors whitespace-nowrap">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Complete Order
                </button>
            </form>
            @endif
            @if(in_array($salesOrder->status, ['completed', 'pending', 'confirmed', 'processing']))
            <form action="{{ route('sales-orders.void', $salesOrder->id) }}" method="POST" class="inline flex-shrink-0" onsubmit="return confirmVoid()">
                @csrf
                <button type="button" onclick="showVoidModal()" class="inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-red-700 transition-colors whitespace-nowrap">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                    Void Order
                </button>
            </form>
            @endif
            @if(in_array($salesOrder->status, ['draft', 'pending']))
            <form action="{{ route('sales-orders.suspend', $salesOrder->id) }}" method="POST" class="inline flex-shrink-0" id="suspendForm">
                @csrf
                <button type="button" onclick="showConfirm('Are you sure you want to suspend this order?', function(result) { if(result) { document.getElementById(\'suspendForm\').submit(); } });" class="inline-flex items-center justify-center rounded-lg bg-yellow-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-yellow-700 transition-colors whitespace-nowrap">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Suspend
                </button>
            </form>
            @endif
            @if($salesOrder->status === 'suspended')
            <form action="{{ route('sales-orders.resume', $salesOrder->id) }}" method="POST" class="inline flex-shrink-0">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition-colors whitespace-nowrap">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Resume
                </button>
            </form>
            @endif
            @hasPermission('sales-orders.edit')
            @if($salesOrder->due_amount > 0 && in_array($salesOrder->status, ['pending', 'confirmed', 'processing', 'completed']))
            <button type="button" onclick="openSalesOrderPaymentModal()" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors whitespace-nowrap cursor-pointer" title="Collect due payment: settles this invoice first, then auto-allocates excess to other orders via FIFO">
                <i class="fas fa-hand-holding-dollar mr-2 text-base"></i>
                Collect Due ({{ number_format($salesOrder->due_amount, 2) }})
            </button>
            @elseif($salesOrder->due_amount <= 0 && $customerTotalDue > 0 && $salesOrder->customer && in_array($salesOrder->status, ['pending', 'confirmed', 'processing', 'completed']))
            @hasPermission('customers.edit')
            <button type="button" onclick="openSalesOrderPaymentModal()" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors whitespace-nowrap cursor-pointer" title="This order is fully paid. Collect remaining customer dues (FIFO invoices / opening balance)">
                <i class="fas fa-hand-holding-dollar mr-2 text-base"></i>
                Collect Customer Due ({{ number_format($customerTotalDue, 2) }})
            </button>
            @endhasPermission
            @endif
            @endhasPermission

            @if(in_array($salesOrder->status, ['completed', 'refunded']))
            @if(auth()->user()->hasPermission('returns.create') || auth()->user()->hasPermission('sales-orders.refund'))
            @if($salesOrder->status !== 'refunded' && (($salesOrder->paid_amount > 0) || ($salesOrder->due_amount > 0)))
            <a href="{{ route('returns.create', ['order_id' => $salesOrder->order_number ?: $salesOrder->id]) }}" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors whitespace-nowrap">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                </svg>
                Return / Refund
            </a>
            @endif
            @endif
            @if($salesOrder->hasBackorders())
            @hasPermission('sales-orders.edit')
            <button type="button" onclick="openFulfillBackorderModal()" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 transition-colors whitespace-nowrap" title="Deliver remaining backordered items">
                <i class="fas fa-boxes-packing mr-2"></i>
                Deliver Backorder
            </button>
            @endhasPermission
            @endif
            <a href="{{ route('sales-orders.receipt', $salesOrder->id) }}" target="_blank" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg bg-green-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-green-700 transition-colors whitespace-nowrap">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Receipt
            </a>
            <a href="{{ route('sales-orders.invoice', $salesOrder->id) }}" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors whitespace-nowrap">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Download Invoice
            </a>
            <button type="button" onclick="showEmailModal()" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition-colors whitespace-nowrap">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                </svg>
                Email Receipt
            </button>
            @endif
            @if(!in_array($salesOrder->status, ['voided', 'cancelled', 'refunded']) && $salesOrder->status !== 'completed')
            <a href="{{ route('sales-orders.invoice', $salesOrder->id) }}" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors whitespace-nowrap">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Download Invoice
            </a>
            @endif
            <a href="{{ route('sales-orders.index') }}" class="inline-flex flex-shrink-0 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors whitespace-nowrap">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back to Orders
            </a>
        </div>
    </div>

    {{-- Return order: full-width prominent banner --}}
    @if($isReturnOrder)
    <div class="mt-6 rounded-xl bg-gradient-to-r from-red-600 to-red-700 px-6 py-4 shadow-lg">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center text-white">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/20">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                    </svg>
                </span>
                <div class="ml-4">
                    <p class="text-sm font-medium text-red-100">Returned from original order</p>
                    <p class="text-lg font-bold text-white">
                        <a href="{{ route('sales-orders.show', $salesOrder->originalOrder->id) }}" class="hover:underline focus:underline">
                            Order #{{ $salesOrder->originalOrder->order_number }}
                        </a>
                        <span class="ml-2 text-base font-normal text-red-100">— {{ $salesOrder->originalOrder->order_date->format('M d, Y') }} · {{ number_format($salesOrder->originalOrder->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                    </p>
                </div>
            </div>
            <a href="{{ route('sales-orders.show', $salesOrder->originalOrder->id) }}" class="inline-flex items-center rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-red-700 shadow-sm hover:bg-red-50 transition-colors">
                View original order
                <svg class="ml-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                </svg>
            </a>
        </div>
    </div>
    @endif

    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Order Information -->
        <div class="lg:col-span-2">
            <div class="bg-white shadow-sm border border-gray-200 rounded-lg overflow-hidden {{ $isReturnOrder ? 'border-l-4 border-l-red-500' : '' }}">
                <button type="button" 
                    id="orderInfoToggleBtn" 
                    onclick="toggleOrderInformation()" 
                    class="w-full flex items-center justify-between p-5 text-left hover:bg-gray-50/80 transition-colors focus:outline-none cursor-pointer">
                    <div class="flex items-center gap-3">
                        @if($isReturnOrder)
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-600 flex-shrink-0">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                                </svg>
                            </span>
                        @else
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 flex-shrink-0">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </span>
                        @endif
                        <div>
                            <h2 class="text-base sm:text-lg font-semibold text-gray-900 flex items-center gap-2">
                                Order Information
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">Order metadata, customer, warehouse & status breakdown</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-sm font-medium text-gray-500 flex-shrink-0">
                        <span id="orderInfoToggleLabel" class="text-xs text-gray-400 hidden sm:inline">Show details</span>
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors">
                            <svg id="orderInfoChevron" class="h-4 w-4 transform transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </span>
                    </div>
                </button>
                <div id="orderInfoBody" class="hidden border-t border-gray-200 p-6 bg-white">
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Order Number</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $salesOrder->order_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Order Date</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $salesOrder->order_date->format('Y-m-d') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Customer</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $salesOrder->customer->name ?? 'Walk-in' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Warehouse</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $salesOrder->warehouse->name ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Order Type</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                @if($isReturnOrder)
                                    <span class="inline-flex items-center rounded-md bg-red-100 px-2 py-0.5 font-semibold text-red-800">Return order</span>
                                @else
                                    {{ strtoupper($salesOrder->order_type) }}
                                @endif
                            </dd>
                        </div>
                        @if($isReturnOrder)
                        <div class="sm:col-span-2">
                            <dt class="text-sm font-medium text-gray-500">Original order</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <a href="{{ route('sales-orders.show', $salesOrder->originalOrder->id) }}" class="font-medium text-red-700 hover:text-red-900 underline">
                                    Order #{{ $salesOrder->originalOrder->order_number }}
                                </a>
                                <span class="text-gray-500"> — {{ $salesOrder->originalOrder->order_date->format('Y-m-d') }} · {{ number_format($salesOrder->originalOrder->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                            </dd>
                        </div>
                        @endif
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Order Status</dt>
                            <dd class="mt-1 text-sm">
                                <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                    @if($salesOrder->status === 'completed') bg-green-100 text-green-800
                                    @elseif($salesOrder->status === 'processing') bg-blue-100 text-blue-800
                                    @elseif($salesOrder->status === 'confirmed') bg-indigo-100 text-indigo-800
                                    @elseif($salesOrder->status === 'refunded') bg-orange-100 text-orange-800
                                    @elseif($salesOrder->status === 'pending') bg-yellow-100 text-yellow-800
                                    @elseif($salesOrder->status === 'cancelled') bg-red-100 text-red-800
                                    @else bg-gray-100 text-gray-800
                                    @endif">
                                    {{ ucfirst($salesOrder->status) }}
                                </span>
                            </dd>
                        </div>
                        @if($salesOrder->fulfillment_status)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Fulfillment Status</dt>
                            <dd class="mt-1 text-sm">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold leading-5
                                    @if($salesOrder->fulfillment_status === 'fulfilled') bg-green-100 text-green-800
                                    @elseif($salesOrder->fulfillment_status === 'partial') bg-amber-100 text-amber-800
                                    @else bg-gray-100 text-gray-800
                                    @endif">
                                    {{ ucfirst($salesOrder->fulfillment_status) }}
                                    @if($salesOrder->hasBackorders())
                                        (Backorder)
                                    @endif
                                </span>
                            </dd>
                        </div>
                        @endif
                        @if($salesOrder->returnStatus() !== 'none')
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Return Status</dt>
                            <dd class="mt-1 text-sm">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold leading-5 bg-amber-100 text-amber-800">
                                    {{ $salesOrder->returnStatusLabel() }}
                                </span>
                            </dd>
                        </div>
                        @endif
                        @if($salesOrder->refundStatus() !== 'none')
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Refund Status</dt>
                            <dd class="mt-1 text-sm">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold leading-5 bg-orange-100 text-orange-800">
                                    {{ $salesOrder->refundStatusLabel() }}
                                </span>
                            </dd>
                        </div>
                        @endif
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Payment Status</dt>
                            <dd class="mt-1 text-sm">
                                @php
                                    $effPayStatus = $salesOrder->effectivePaymentStatus();
                                @endphp
                                <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                                    @if($effPayStatus === 'paid') bg-green-100 text-green-800
                                    @elseif($effPayStatus === 'partial') bg-yellow-100 text-yellow-800
                                    @elseif($effPayStatus === 'partially_refunded' || $effPayStatus === 'refunded') bg-orange-100 text-orange-800
                                    @else bg-red-100 text-red-800
                                    @endif">
                                    {{ $salesOrder->effectivePaymentStatusLabel() }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Payment Method</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $salesOrder->payment_method ? ucfirst($salesOrder->payment_method) : 'N/A' }}</dd>
                        </div>
                        @if($salesOrder->salesperson)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Salesperson</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $salesOrder->salesperson }}</dd>
                        </div>
                        @endif
                        @if($salesOrder->notes)
                        <div class="sm:col-span-2">
                            <dt class="text-sm font-medium text-gray-500">Notes</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $salesOrder->notes }}</dd>
                        </div>
                        @endif
                    </dl>
                </div>
            </div>

            <!-- Order Items -->
            @php
                $hasItemReturns = ($salesOrder->items ?? collect())->contains(fn($i) => $i->returned_quantity > 0);
            @endphp
            @if($salesOrder->hasBackorders())
            <div class="mt-6 rounded-lg bg-amber-50 border border-amber-200 p-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3 flex-1 md:flex md:justify-between">
                        <p class="text-sm text-amber-800">
                            <strong>This order contains backordered items.</strong> Total delivered: partial. You can deliver remaining backordered items once stock is available.
                        </p>
                        @hasPermission('sales-orders.edit')
                        <p class="mt-2 md:mt-0 md:ml-6">
                            <button type="button" onclick="openFulfillBackorderModal()" class="whitespace-nowrap text-sm font-semibold text-amber-800 underline hover:text-amber-900">
                                Deliver Backorder Now &rarr;
                            </button>
                        </p>
                        @endhasPermission
                    </div>
                </div>
            </div>
            @endif
            <div class="mt-6 bg-white shadow-sm border border-gray-200 rounded-lg p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-6 pb-4 border-b border-gray-200 flex items-center justify-between">
                    <span>Order Items</span>
                    @if($hasItemReturns)
                        <span class="text-xs font-normal text-orange-700 bg-orange-50 border border-orange-200 px-2.5 py-1 rounded-md">
                            Contains returned items — Original quantities preserved
                        </span>
                    @endif
                </h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Product</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">SKU</th>
                                @unless($hideSerialBatchField ?? false)
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Serial/IMEI / Batch</th>
                                @endunless
                                @if($hasItemReturns)
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Original Qty</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-orange-700">Returned Qty</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Net Qty</th>
                                @elseif($salesOrder->hasBackorders())
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Ordered Qty</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-emerald-700">Delivered</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-amber-700">Backorder</th>
                                @else
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Quantity</th>
                                @endif
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Unit Price</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @php
                                $rsid = $returnedSerialsPerItem ?? [];
                            @endphp
                            @forelse($salesOrder->items ?? collect() as $item)
                            @php
                                $returnedSerials = $rsid[$item->id] ?? [];
                                $serialRaw = trim($item->serial_imei ?? '');
                                $serialsList = $serialRaw !== ''
                                    ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialRaw))))
                                    : [];
                                $remainingSerials = !empty($returnedSerials)
                                    ? array_values(array_diff($serialsList, $returnedSerials))
                                    : $serialsList;
                                $batchList = $item->getBatchNumbersArray();
                                if (empty($batchList) && !empty($item->batch_number)) {
                                    $batchList = array_values(array_filter(array_map('trim', explode(',', (string) $item->batch_number))));
                                }
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors {{ $item->returned_quantity > 0 ? 'bg-orange-50/20' : '' }}">
                                <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">
                                    <div>{{ $item->product_name }}</div>
                                    @if($item->product && !empty($item->product->custom_field))
                                        <div class="mt-0.5"><span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-700">{{ $item->product->custom_field }}</span></div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->product_sku }}</td>
                                @unless($hideSerialBatchField ?? false)
                                <td class="px-3 py-4 text-sm text-gray-700">
                                    @if(!empty($remainingSerials))
                                        <div class="font-mono text-gray-700 text-xs"><span class="text-gray-400">SN:</span> {{ implode(', ', $remainingSerials) }}</div>
                                    @endif
                                    @if(!empty($batchList))
                                        <div class="font-mono text-xs text-indigo-700 mt-0.5"><span class="text-gray-400">Batch:</span> {{ implode(', ', $batchList) }}</div>
                                    @endif
                                    @if(empty($remainingSerials) && empty($batchList))
                                        @if(($item->serial_or_batch_display ?? '') !== '')
                                            <div class="font-mono text-gray-700 text-xs">{{ $item->serial_or_batch_display }}</div>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    @endif
                                </td>
                                @endunless
                                @if($hasItemReturns)
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-700 text-right font-medium">
                                    {{ number_format($item->quantity, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-orange-600 text-right font-semibold">
                                    @if($item->returned_quantity > 0)
                                        -{{ number_format($item->returned_quantity, 2) }}
                                    @else
                                        0.00
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-900 text-right font-bold">
                                    {{ number_format($item->net_quantity, 2) }}
                                </td>
                                @elseif($salesOrder->hasBackorders())
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-900 text-right font-medium">
                                    {{ number_format($item->quantity, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-emerald-700 text-right font-semibold">
                                    {{ number_format($item->delivered_quantity ?? $item->quantity, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-amber-700 text-right font-semibold">
                                    @if(($item->backorder_quantity ?? 0) > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-800">
                                            {{ number_format($item->backorder_quantity, 2) }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">0.00</span>
                                    @endif
                                </td>
                                @else
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-right">
                                    {{ number_format($item->quantity, 2) }}
                                </td>
                                @endif
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-right">
                                    <div>{{ number_format($item->unit_price, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                                    @if((float) $item->discount_amount > 0)
                                        <div class="text-xs text-red-600 font-medium mt-0.5">Disc: -{{ number_format($item->discount_amount, 2) }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900 text-right">
                                    {{ number_format($item->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ ($hideSerialBatchField ?? false) ? ($hasItemReturns || $salesOrder->hasBackorders() ? 7 : 5) : ($hasItemReturns || $salesOrder->hasBackorders() ? 8 : 6) }}" class="px-6 py-4 text-center text-gray-500">No items found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Return orders created against this order --}}
            @if($salesOrder->returnOrders && $salesOrder->returnOrders->isNotEmpty())
            <div class="mt-6 bg-white shadow-sm border border-red-200 rounded-lg p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4 pb-4 border-b border-gray-200 flex items-center">
                    <svg class="w-5 h-5 text-red-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                    </svg>
                    Return orders ({{ $salesOrder->returnOrders->count() }})
                </h2>
                <ul class="space-y-2">
                    @foreach($salesOrder->returnOrders as $returnOrder)
                    <li class="flex items-center justify-between py-2 border-b border-gray-100 last:border-0">
                        <div>
                            <a href="{{ route('sales-orders.show', $returnOrder->id) }}" class="text-sm font-medium text-orange-600 hover:text-orange-800">
                                Order #{{ $returnOrder->order_number }}
                            </a>
                            <span class="text-xs text-gray-500 ml-2">{{ $returnOrder->order_date->format('Y-m-d') }} · {{ number_format($returnOrder->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                        <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5
                            @if($returnOrder->status === 'completed') bg-green-100 text-green-800
                            @elseif($returnOrder->status === 'voided') bg-red-100 text-red-800
                            @else bg-gray-100 text-gray-800
                            @endif">{{ ucfirst($returnOrder->status) }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            {{-- EMI Installment Schedule (When Sales Order is EMI) --}}
            @if($salesOrder->isEmi() && $salesOrder->emiInstallments && $salesOrder->emiInstallments->isNotEmpty())
            <div class="mt-6 bg-white shadow-sm border border-amber-200 rounded-lg p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-4 border-b border-gray-200">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 flex items-center">
                            <span class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-600">
                                <i class="fas fa-calendar-alt text-base"></i>
                            </span>
                            EMI Installment Schedule ({{ $salesOrder->emiInstallments->count() }} Installments)
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Plan: <span class="font-semibold text-gray-700">{{ $salesOrder->emiPlan->name ?? 'Custom Plan' }}</span>
                            ({{ $salesOrder->emiPlan->months ?? $salesOrder->emiInstallments->count() }} Months @ {{ (float)($salesOrder->emiPlan->interest_rate ?? 0) }}% Interest)
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-gray-500">Remaining Balance:</span>
                        <span class="text-base font-bold font-mono text-amber-700 block">
                            {{ number_format($salesOrder->emi_remaining_balance ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs border border-gray-100 rounded-lg">
                        <thead class="bg-gray-50 text-gray-700">
                            <tr>
                                <th class="px-3 py-2.5 text-center font-semibold">#</th>
                                <th class="px-3 py-2.5 text-left font-semibold">Due Date</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Installment Amount</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Paid Amount</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Remaining</th>
                                <th class="px-3 py-2.5 text-center font-semibold">Status</th>
                                <th class="px-3 py-2.5 text-center font-semibold">Paid Date</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Receipt / Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @foreach($salesOrder->emiInstallments as $inst)
                            @php
                                $isOverdue = $inst->isOverdue();
                                $remainingAmt = $inst->remainingAmount();
                            @endphp
                            <tr class="hover:bg-amber-50/30 transition {{ $isOverdue ? 'bg-red-50/40' : '' }}">
                                <td class="px-3 py-2.5 text-center font-mono font-bold text-gray-800">
                                    {{ $inst->installment_number }}
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span class="font-medium {{ $isOverdue ? 'text-red-700 font-bold' : 'text-gray-900' }}">
                                        {{ $inst->due_date ? $inst->due_date->format('M d, Y') : '—' }}
                                    </span>
                                    @if($isOverdue)
                                        <span class="ml-1 inline-flex items-center px-1.5 py-0.2 rounded text-3xs font-bold bg-red-100 text-red-700 uppercase">Overdue</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono font-semibold text-gray-900">
                                    {{ number_format($inst->amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono font-semibold text-emerald-600">
                                    {{ number_format($inst->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono font-bold {{ $remainingAmt > 0 ? 'text-amber-700' : 'text-gray-400' }}">
                                    {{ number_format($remainingAmt, 2) }} {{ $storeCurrency ?? 'BDT' }}
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-3xs font-bold uppercase tracking-wider
                                        @if($inst->status === 'paid') bg-green-100 text-green-800
                                        @elseif($inst->status === 'partially_paid') bg-amber-100 text-amber-800
                                        @elseif($inst->status === 'cancelled') bg-gray-200 text-gray-700
                                        @elseif($isOverdue || $inst->status === 'overdue') bg-red-100 text-red-800
                                        @else bg-blue-100 text-blue-800 @endif">
                                        {{ ucfirst(str_replace('_', ' ', $inst->status)) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-center text-gray-600 whitespace-nowrap">
                                    {{ $inst->paid_at ? $inst->paid_at->format('M d, Y H:i') : '—' }}
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    @if($inst->status === 'paid' || $inst->paid_amount > 0)
                                    <a href="{{ route('emi.print-receipt', $inst->id) }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1 rounded-md border border-emerald-200 transition">
                                        <i class="fas fa-print"></i> Receipt
                                    </a>
                                    @elseif($salesOrder->status === 'completed' && in_array($inst->status, ['pending', 'overdue']))
                                    <a href="{{ route('emi.index', ['search' => $salesOrder->order_number]) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100 px-2 py-1 rounded-md border border-amber-200 transition">
                                        <i class="fas fa-hand-holding-dollar"></i> Pay in EMI
                                    </a>
                                    @else
                                    <span class="text-gray-400 text-xs">—</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- Payment Transactions History --}}
            @php
                $paymentsList = $salesOrder->payments ? $salesOrder->payments->sortByDesc('paid_at') : collect();
                $hasPayments = $paymentsList->isNotEmpty();
            @endphp
            <div class="mt-6 bg-white shadow-sm border border-gray-200 rounded-lg p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900 flex items-center">
                        <svg class="w-5 h-5 text-emerald-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        Payment Transactions ({{ $paymentsList->count() }})
                    </h2>
                    @if($hasPayments)
                    <div class="text-right">
                        @if($excessAllocations['has_excess'])
                        <p class="text-sm font-bold text-emerald-700 flex items-center justify-end gap-1.5 font-mono">
                            <span>Total Collected at Invoice:</span>
                            <span>{{ number_format($excessAllocations['total_collected'], 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                        </p>
                        <p class="text-2xs text-slate-500 mt-0.5">
                            ({{ number_format($salesOrder->paid_amount, 2) }} this order • {{ number_format($excessAllocations['total_excess'], 2) }} FIFO to past orders)
                        </p>
                        @else
                        <p class="text-sm font-medium text-gray-700 flex items-center gap-1.5">
                            Total Collected: <span class="text-emerald-600 font-semibold font-mono">{{ number_format($salesOrder->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                        </p>
                        @endif
                    </div>
                    @endif
                </div>

                @if($hasPayments)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs border border-gray-100 rounded-lg">
                        <thead class="bg-gray-50 text-gray-700">
                            <tr>
                                <th class="px-3 py-2.5 text-left font-semibold">Payment #</th>
                                <th class="px-3 py-2.5 text-left font-semibold">Date & Time</th>
                                <th class="px-3 py-2.5 text-left font-semibold">Method</th>
                                <th class="px-3 py-2.5 text-left font-semibold">Reference / Trx ID</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Amount</th>
                                <th class="px-3 py-2.5 text-center font-semibold">Status</th>
                                <th class="px-3 py-2.5 text-left font-semibold">Received By</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @foreach($paymentsList as $pmt)
                            @php
                                $m = strtolower($pmt->payment_method ?? 'cash');
                                $mLabel = ucfirst(str_replace('_', ' ', $m));
                                if ($pmt->bank) {
                                    $mLabel = $pmt->bank->name . ($pmt->bank->account_number ? ' (' . $pmt->bank->account_number . ')' : '');
                                } elseif ($m === 'store_credit') {
                                    $mLabel = 'Store Credit / Wallet';
                                }
                            @endphp
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-3 py-2.5 font-mono font-bold text-gray-900">{{ $pmt->payment_number ?: 'PAY-' . str_pad((string)$pmt->id, 6, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-3 py-2.5 text-gray-600 whitespace-nowrap">{{ $pmt->paid_at ? $pmt->paid_at->format('M d, Y H:i') : $pmt->created_at->format('M d, Y H:i') }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold
                                        @if($m === 'cash') bg-emerald-100 text-emerald-800
                                        @elseif($m === 'store_credit') bg-blue-100 text-blue-800
                                        @elseif(str_starts_with($m, 'bank') || $pmt->bank_id) bg-purple-100 text-purple-800
                                        @else bg-gray-100 text-gray-800 @endif">
                                        {{ $mLabel }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-gray-600 font-mono">{{ $pmt->reference_number ?: '—' }}</td>
                                <td class="px-3 py-2.5 text-right font-mono font-bold text-emerald-700">{{ number_format($pmt->amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-3xs font-bold uppercase tracking-wider
                                        @if($pmt->status === 'completed') bg-green-100 text-green-800
                                        @else bg-yellow-100 text-yellow-800 @endif">
                                        {{ $pmt->status }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-gray-600">{{ $pmt->processedByUser->name ?? 'System' }}</td>
                            </tr>
                            @endforeach
                            @if($excessAllocations['has_excess'])
                            @foreach($excessAllocations['other_orders'] as $oo)
                            <tr class="bg-orange-50/60 border-t border-dashed border-orange-200">
                                <td colspan="7" class="px-3 py-2 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-orange-950">
                                        <div class="flex items-center gap-1.5 font-medium flex-wrap">
                                            <span class="w-5 h-5 rounded-md bg-orange-100 text-orange-600 flex items-center justify-center text-2xs shrink-0">
                                                <i class="fas fa-layer-group"></i>
                                            </span>
                                            <span>Excess Cash Collected &amp; Auto-Allocated via FIFO:</span>
                                            <strong class="font-mono text-orange-700 font-bold">{{ number_format($oo['amount'], 2) }} {{ $storeCurrency ?? 'BDT' }}</strong>
                                            <span class="text-slate-500">→ Settled Past Order:</span>
                                            <a href="{{ route('sales-orders.show', $oo['order_id']) }}" class="font-mono font-bold text-orange-600 hover:underline inline-flex items-center gap-0.5">
                                                #{{ $oo['order_number'] }}
                                                <svg class="w-3 h-3 ml-0.5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                            </a>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-3xs font-bold bg-orange-200 text-orange-800">FIFO Past Order Settle</span>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                            @if($excessAllocations['opening_due_total'] > 0.005)
                            <tr class="bg-amber-50/60 border-t border-dashed border-amber-200">
                                <td colspan="7" class="px-3 py-2 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-amber-950">
                                        <div class="flex items-center gap-1.5 font-medium">
                                            <span class="w-5 h-5 rounded-md bg-amber-100 text-amber-600 flex items-center justify-center text-2xs shrink-0">
                                                <i class="fas fa-book-open"></i>
                                            </span>
                                            <span>Excess Cash Collected &amp; Applied to Opening Due:</span>
                                            <strong class="font-mono text-amber-700 font-bold">{{ number_format($excessAllocations['opening_due_total'], 2) }} {{ $storeCurrency ?? 'BDT' }}</strong>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-3xs font-bold bg-amber-200 text-amber-800">Opening Due Settle</span>
                                    </div>
                                </td>
                            </tr>
                            @endif
                            @endif
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-sm text-gray-500 text-center py-4">No payments recorded for this order yet.</p>
                @endif
            </div>

            {{-- Refunds & Returns history --}}
            @php
                $refundsList = $salesOrder->refunds ? $salesOrder->refunds->sortByDesc('processed_at') : collect();
                $returnsList = $salesOrder->returns ? $salesOrder->returns->sortByDesc('created_at') : collect();
                $hasRefundsOrReturns = $refundsList->isNotEmpty() || $returnsList->isNotEmpty();
                $totalRefunded = $salesOrder->totalRefundedAmount();
            @endphp
            <div class="mt-6 bg-white shadow-sm border border-gray-200 rounded-lg p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900 flex items-center">
                        <svg class="w-5 h-5 text-orange-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                        </svg>
                        Invoice Refund Details
                    </h2>
                    @if($hasRefundsOrReturns)
                    <p class="text-sm font-medium text-gray-700 flex items-center gap-1.5">
                        Total refunded: <span class="text-orange-600 font-semibold">{{ number_format($totalRefunded, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                        @if($salesOrder->refundMethodsSummary())
                        <span class="text-xs font-semibold text-orange-700 bg-orange-100 px-2 py-0.5 rounded-full">({{ $salesOrder->refundMethodsSummary() }})</span>
                        @endif
                    </p>
                    @endif
                </div>

                @if($hasRefundsOrReturns)
                <div class="space-y-4">
                    {{-- 1. Render SalesReturn Vouchers (e.g. RET-2026-000001) --}}
                    @foreach($returnsList as $sReturn)
                    <div class="border border-orange-200 rounded-lg overflow-hidden bg-orange-50/20 shadow-sm">
                        <div class="px-4 py-3 bg-orange-100/60 border-b border-orange-200 flex flex-wrap items-center gap-x-4 gap-y-2">
                            <span class="font-bold text-orange-900 text-sm flex items-center">
                                <svg class="w-4 h-4 mr-1 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <a href="{{ route('returns.show', $sReturn->id) }}" class="hover:underline text-orange-900">
                                    Voucher #{{ $sReturn->return_number }}
                                </a>
                            </span>

                            <span class="text-gray-900 font-medium text-xs">
                                {{ $sReturn->refunded_at ? $sReturn->refunded_at->format('M d, Y H:i') : ($sReturn->inspected_at ? $sReturn->inspected_at->format('M d, Y H:i') : $sReturn->created_at->format('M d, Y H:i')) }}
                            </span>

                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold
                                @if(in_array($sReturn->status, ['completed', 'refunded'])) bg-emerald-100 text-emerald-800
                                @elseif(in_array($sReturn->status, ['inspected', 'received', 'approved'])) bg-amber-100 text-amber-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ ucfirst(str_replace('_', ' ', $sReturn->status)) }}
                            </span>

                            <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium bg-orange-100 text-orange-800">
                                {{ ucfirst($sReturn->return_mode ?? 'Refund') }}
                            </span>

                            <span class="text-gray-900 font-bold text-base ml-auto">
                                {{ number_format($sReturn->net_return_amount ?? $sReturn->subtotal, 2) }} {{ $storeCurrency ?? 'BDT' }}
                            </span>

                            @php
                                $byUser = $sReturn->refundedByUser->name ?? ($sReturn->inspectedByUser->name ?? ($sReturn->createdByUser->name ?? '—'));
                            @endphp
                            <span class="text-gray-500 text-xs">By {{ $byUser }}</span>
                        </div>

                        @if($sReturn->reason_summary || $sReturn->staff_note || $sReturn->customer_note)
                        <div class="px-4 py-2 text-xs text-gray-600 border-b border-orange-100 bg-white/60">
                            <span class="font-semibold text-gray-700">Reason / Notes:</span>
                            {{ implode(' | ', array_filter([$sReturn->reason_summary, $sReturn->staff_note, $sReturn->customer_note])) }}
                        </div>
                        @endif

                        @if($sReturn->items && $sReturn->items->isNotEmpty())
                        <div class="px-4 py-3 bg-white">
                            <div class="text-xs font-bold text-gray-700 uppercase tracking-wide mb-2 flex items-center">
                                <svg class="w-3.5 h-3.5 mr-1 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                </svg>
                                Returned Items Breakdown ({{ $sReturn->items->count() }} line items)
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-xs border border-gray-200 rounded-lg">
                                    <thead class="bg-gray-100 text-gray-700">
                                        <tr>
                                            <th class="px-3 py-2 text-left font-semibold">Product</th>
                                            @unless($hideSerialBatchField ?? false)
                                            <th class="px-3 py-2 text-left font-semibold">Serial/IMEI / Batch</th>
                                            @endunless
                                            <th class="px-3 py-2 text-right font-semibold">Returned Qty</th>
                                            <th class="px-3 py-2 text-right font-semibold">Unit Price</th>
                                            <th class="px-3 py-2 text-right font-semibold">Line Total</th>
                                            <th class="px-3 py-2 text-left font-semibold">Stock Disposition</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-100">
                                        @foreach($sReturn->items as $rItem)
                                        @php
                                            $prodName = $rItem->product->name ?? '—';
                                            $serialsStr = $rItem->serial_imei ?: '—';
                                        @endphp
                                        <tr class="hover:bg-orange-50/30 transition">
                                            <td class="px-3 py-2 text-gray-900 font-medium">{{ $prodName }}</td>
                                            @unless($hideSerialBatchField ?? false)
                                            <td class="px-3 py-2 text-gray-700 font-mono text-xs max-w-[250px] whitespace-normal break-words" title="{{ $serialsStr }}">{{ $serialsStr }}</td>
                                            @endunless
                                            <td class="px-3 py-2 text-right text-gray-900 font-bold">{{ number_format($rItem->return_quantity, 2) }}</td>
                                            <td class="px-3 py-2 text-right text-gray-700">{{ number_format($rItem->unit_price, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                            <td class="px-3 py-2 text-right font-bold text-gray-900">{{ number_format($rItem->line_total, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                            <td class="px-3 py-2">
                                                @if($rItem->disposition === 'restore_to_stock' || $rItem->disposition === 'restore')
                                                    <span class="inline-flex items-center text-emerald-700 font-semibold text-xs">
                                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                        Restored to stock
                                                    </span>
                                                @elseif($rItem->disposition === 'damaged_inventory' || $rItem->disposition === 'damaged')
                                                    <span class="inline-flex items-center text-rose-600 font-semibold text-xs">
                                                        Damaged inventory
                                                    </span>
                                                @else
                                                    <span class="text-gray-500 text-xs">{{ ucfirst(str_replace('_', ' ', $rItem->disposition ?? 'processed')) }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif
                    </div>
                    @endforeach

                    {{-- 2. Render Direct Refunds (SalesOrderRefund) --}}
                    @foreach($refundsList->values() as $index => $refund)
                    <div class="border border-gray-200 rounded-lg overflow-hidden {{ $refund->refund_type === 'product_return' ? 'bg-orange-50/30' : '' }}">
                        <div class="px-4 py-3 bg-gray-50/80 border-b border-gray-200 flex flex-wrap items-center gap-x-4 gap-y-2">
                            <span class="font-medium text-gray-500 text-xs uppercase tracking-wide">Direct Refund #{{ $index + 1 }}</span>
                            <span class="text-gray-900 font-medium">
                                {{ $refund->processed_at ? $refund->processed_at->format('M d, Y H:i') : $refund->created_at->format('M d, Y H:i') }}
                            </span>
                            <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium
                                @if($refund->refund_type === 'full') bg-red-100 text-red-800
                                @elseif($refund->refund_type === 'product_return') bg-orange-100 text-orange-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ $refund->refund_type === 'full' ? 'Full refund' : ($refund->refund_type === 'product_return' ? 'Product return' : 'Partial refund') }}
                            </span>
                            <span class="text-gray-900 font-semibold">{{ number_format($refund->amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                            @if($refund->return_disposition)
                            <span class="text-gray-600 text-xs">
                                @if($refund->return_disposition === 'restore')
                                    <span class="text-green-700 font-medium">Restored to stock</span>
                                @elseif($refund->return_disposition === 'damaged')
                                    <span class="text-red-600 font-medium">Damaged</span>
                                @else
                                    <span class="text-gray-600">Other</span>
                                @endif
                            </span>
                            @endif
                            <span class="text-gray-500 text-xs ml-auto">By {{ $refund->processedByUser->name ?? '—' }}</span>
                        </div>
                        @if($refund->reason)
                        <div class="px-4 py-2 text-sm text-gray-600 border-b border-gray-100">
                            <span class="text-gray-500 font-medium">Reason:</span> {{ $refund->reason }}
                        </div>
                        @endif
                        @if($refund->refund_type === 'product_return' && !empty($refund->details))
                        <div class="px-4 py-3">
                            <div class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-2">Returned items</div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm border border-gray-200 rounded-lg">
                                    <thead class="bg-gray-100">
                                        <tr>
                                            <th class="px-3 py-1.5 text-left font-medium text-gray-700">Product</th>
                                            @unless($hideSerialBatchField ?? false)
                                            <th class="px-3 py-1.5 text-left font-medium text-gray-700">Serial/IMEI / Batch</th>
                                            @endunless
                                            <th class="px-3 py-1.5 text-right font-medium text-gray-700">Qty</th>
                                            <th class="px-3 py-1.5 text-right font-medium text-gray-700">Unit price</th>
                                            <th class="px-3 py-1.5 text-right font-medium text-gray-700">Refund</th>
                                            <th class="px-3 py-1.5 text-left font-medium text-gray-700">Stock</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-100">
                                        @foreach($refund->details as $line)
                                        @php
                                            $qty = (float) ($line['quantity'] ?? 0);
                                            $unitPrice = (float) ($line['unit_price'] ?? 0);
                                            $lineRefund = $qty * $unitPrice;
                                            $serialOrBatch = $line['serial_imei'] ?? null;
                                        @endphp
                                        <tr class="hover:bg-gray-50/50">
                                            <td class="px-3 py-2 text-gray-900 font-medium">{{ $line['product_name'] ?? '—' }}</td>
                                            @unless($hideSerialBatchField ?? false)
                                            <td class="px-3 py-2 text-gray-700 font-mono text-xs max-w-[180px] truncate" title="{{ $serialOrBatch }}">{{ $serialOrBatch ?: '—' }}</td>
                                            @endunless
                                            <td class="px-3 py-2 text-right text-gray-700">{{ number_format($qty, 2) }}</td>
                                            <td class="px-3 py-2 text-right text-gray-700">{{ number_format($unitPrice, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                            <td class="px-3 py-2 text-right font-medium text-gray-900">{{ number_format($lineRefund, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                                            <td class="px-3 py-2">
                                                @if(!empty($line['restored_to_stock']))
                                                    <span class="text-green-700 text-xs font-medium">Restored</span>
                                                @else
                                                    <span class="text-gray-400 text-xs">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
                @else
                <div class="text-center py-8 px-4">
                    <svg class="mx-auto h-10 w-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <p class="mt-2 text-sm text-gray-500">No refunds or returns for this order.</p>
                    <p class="mt-1 text-xs text-gray-400">Use the Refund button above to process a return or refund.</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Order Summary -->
        <div class="lg:col-span-1">
            <div class="bg-white shadow-sm border border-gray-200 rounded-lg p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-6 pb-4 border-b border-gray-200">Order Summary</h2>
                <dl class="space-y-4">
                    @include('sales-orders.partials.order-summary-totals', ['salesOrder' => $salesOrder])
                    @if($salesOrder->isEmi())
                    <div class="border-t border-gray-200 pt-4 mt-4 p-3 bg-amber-50 rounded-lg border border-amber-200">
                        <div class="text-sm font-semibold text-amber-800 mb-2">EMI Details</div>
                        <dl class="space-y-1 text-sm">
                            <div class="flex justify-between"><dt class="text-gray-600">Down Payment</dt><dd>{{ number_format($salesOrder->down_payment, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd></div>
                            <div class="flex justify-between"><dt class="text-gray-600">EMI Plan</dt><dd>{{ $salesOrder->emiPlan->display_name ?? '—' }}</dd></div>
                            <div class="flex justify-between"><dt class="text-gray-600">Monthly Installment</dt><dd>{{ number_format($salesOrder->emi_monthly_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd></div>
                            <div class="flex justify-between"><dt class="text-gray-600">Next Due Date</dt><dd>{{ $salesOrder->emi_next_due_date ? $salesOrder->emi_next_due_date->format('Y-m-d') : '—' }}</dd></div>
                            <div class="flex justify-between font-medium"><dt class="text-gray-700">Remaining Balance</dt><dd class="text-amber-800">{{ number_format($salesOrder->emi_remaining_balance ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd></div>
                        </dl>
                        @if(($salesOrder->emi_remaining_balance ?? 0) > 0)
                        <a href="{{ route('emi.index') }}" class="inline-flex items-center mt-2 text-xs font-medium text-amber-700 hover:text-amber-900">Collect EMI payment →</a>
                        @endif
                    </div>
                    @endif
                    @php
                        $totalRefunded = $salesOrder->totalRefundedAmount();
                        $netPaid = $salesOrder->netPaidAmount();
                        $changeAmount = max(0, (float) $salesOrder->paid_amount - (float) $salesOrder->total_amount);
                    @endphp
                    @if($salesOrder->paid_amount > 0 || $totalRefunded > 0 || $salesOrder->due_amount > 0)
                    <div class="border-t border-gray-200 pt-4 space-y-2">
                        @if($totalRefunded > 0)
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-500">Paid</dt>
                            <dd class="text-gray-900 font-semibold">{{ number_format($salesOrder->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-500">Net Paid</dt>
                            <dd class="text-green-600 font-semibold">{{ number_format($netPaid, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        @else
                        @if($salesOrder->paid_amount > 0)
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-500">{{ ($excessAllocations['has_excess'] ?? false) ? 'Paid for this Order' : 'Paid Amount' }}</dt>
                            <dd class="text-green-600 font-semibold">{{ number_format($salesOrder->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        @if(!empty($excessAllocations['has_excess']))
                        <div class="flex justify-between text-xs text-orange-700 font-medium">
                            <dt class="flex items-center gap-1">
                                <i class="fas fa-layer-group text-2xs"></i>
                                <span>Excess (Past Orders FIFO)</span>
                            </dt>
                            <dd class="font-mono font-bold">+{{ number_format($excessAllocations['total_excess'], 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div class="flex justify-between text-sm pt-1 border-t border-gray-200 font-bold text-slate-900">
                            <dt>Total Cash Collected</dt>
                            <dd class="text-emerald-700 font-mono">{{ number_format($excessAllocations['total_collected'], 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        @endif
                        @endif
                        @endif
                        @if($changeAmount > 0 && $totalRefunded <= 0)
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-500">Change Amount</dt>
                            <dd class="text-gray-900 font-semibold">{{ number_format($changeAmount, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        @endif
                        @if(!in_array($salesOrder->status, ['voided', 'cancelled', 'refunded']) && $salesOrder->due_amount > 0)
                        <div class="flex justify-between items-center text-sm mt-2">
                            <dt class="text-gray-500">Due Amount</dt>
                            <dd class="text-red-600 font-semibold">{{ number_format($salesOrder->due_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        @hasPermission('sales-orders.edit')
                        @if(in_array($salesOrder->status, ['pending', 'confirmed', 'processing', 'completed']) && $salesOrder->due_amount > 0)
                        <button type="button" onclick="openSalesOrderPaymentModal()" class="mt-3 w-full inline-flex items-center justify-center rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors cursor-pointer" title="Collect due payment: settles this invoice first, then auto-allocates excess to other orders via FIFO">
                            <i class="fas fa-hand-holding-dollar mr-2 text-base"></i>
                            Collect Due ({{ number_format($salesOrder->due_amount, 2) }})
                        </button>
                        @if($customerTotalDue > $salesOrder->due_amount)
                        <p class="text-3xs text-slate-500 text-center mt-1.5 leading-tight">
                            <i class="fas fa-info-circle text-orange-500 mr-1"></i> Customer Total Due: <strong class="font-mono text-slate-700">{{ number_format($customerTotalDue, 2) }} {{ $storeCurrency ?? 'BDT' }}</strong> (can pay full balance via FIFO)
                        </p>
                        @endif
                        @endif
                        @endhasPermission
                        @elseif(in_array($salesOrder->status, ['voided', 'cancelled', 'refunded']))
                        <div class="flex justify-between text-sm mt-2">
                            <dt class="text-gray-500">Due Amount</dt>
                            <dd class="text-gray-500">—</dd>
                        </div>
                        @endif
                    </div>
                    @endif

                    @if($salesOrder->customer && $salesOrder->customer->id && $salesOrder->due_amount <= 0 && $customerTotalDue > 0)
                        @hasPermission('customers.edit')
                        <div class="mt-3">
                            <button type="button" onclick="openSalesOrderPaymentModal()" class="w-full inline-flex items-center justify-center rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors cursor-pointer" title="This order is fully paid. Collect remaining customer dues (FIFO invoices / opening balance)">
                                <i class="fas fa-hand-holding-dollar mr-2"></i>
                                Collect Customer Due ({{ number_format($customerTotalDue, 2) }})
                            </button>
                        </div>
                        @endhasPermission
                    @endif
                        @php
                            $adjPool = $salesOrder->customer ? $salesOrder->customer->adjustmentPool : null;
                            $adjAvailable = (float) ($adjPool?->available_amount ?? 0);
                        @endphp
                        @if($adjAvailable > 0)
                        <div class="mt-3 p-2.5 bg-purple-50 border border-purple-200 rounded-xl text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-purple-900 flex items-center gap-1.5">
                                    <i class="fas fa-layer-group text-purple-600"></i> Adjustment Pool
                                </span>
                                <span class="px-1.5 py-0.5 rounded-full text-3xs font-semibold bg-purple-200 text-purple-800">Tracked</span>
                            </div>
                            <p class="mt-1 text-xs font-mono font-bold text-purple-800">{{ number_format($adjAvailable, 2) }} {{ $storeCurrency ?? 'BDT' }}</p>
                            <p class="text-3xs text-purple-600 mt-0.5">Available under-payment difference tracked for return offset</p>
                        </div>
                        @endif
                    @if($salesOrder->loyalty_points_earned > 0)
                    <div class="border-t border-gray-200 pt-4">
                        <div class="flex justify-between text-sm">
                            <dt class="text-gray-500">Loyalty Points Earned</dt>
                            <dd class="text-blue-600 font-semibold">{{ number_format($salesOrder->loyalty_points_earned, 0) }} Points</dd>
                        </div>
                    </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</div>



@if($salesOrder->hasBackorders())
@hasPermission('sales-orders.edit')
<!-- Deliver Backorder Modal with Barcode & Serial Tracking -->
<div id="fulfillBackorderModal" style="display: none;" class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-50 flex items-center justify-center p-4 overflow-y-auto hidden">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full border border-slate-200 overflow-hidden my-6 animate-in fade-in zoom-in-95 duration-150">
        <!-- Header -->
        <div class="bg-gradient-to-r from-amber-600 to-amber-700 text-white px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center backdrop-blur-xs">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold tracking-tight">Deliver Backorder Items</h3>
                    <p class="text-xs text-amber-100 font-mono">Order #{{ $salesOrder->order_number }}</p>
                </div>
            </div>
            <button type="button" onclick="closeFulfillBackorderModal()" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white/80 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <form action="{{ route('sales-orders.fulfill-backorder', $salesOrder->id) }}" method="POST" id="fulfillBackorderForm">
            @csrf
            <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                <p class="text-xs text-slate-600 leading-relaxed">
                    Scan or assign Serial/IMEI barcodes from newly stocked inventory to fulfill backordered items. Scanned units will be deducted from inventory and linked to this order.
                </p>

                @foreach($salesOrder->items as $boItem)
                    @if(($boItem->backorder_quantity ?? 0) > 0)
                    @php
                        $isSerialItem = (bool) ($boItem->product?->has_serial_tracking ?? false);
                        $boQty = (float) $boItem->backorder_quantity;
                    @endphp
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3" id="boItemCard_{{ $boItem->id }}">
                        <div class="flex items-start justify-between gap-3 pb-2.5 border-b border-slate-200/80">
                            <div>
                                <div class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                                    <span>{{ $boItem->product_name }}</span>
                                    @if($isSerialItem)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-3xs font-bold bg-purple-100 text-purple-700">
                                            <i class="fas fa-barcode mr-1"></i> Serial/IMEI
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 font-mono mt-0.5">{{ $boItem->product_sku }}</div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="text-3xs uppercase font-bold text-slate-400 block tracking-wider">Backordered</span>
                                <span class="text-xs font-mono font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
                                    {{ number_format($boQty, 2) }}
                                </span>
                            </div>
                        </div>

                        @if($isSerialItem)
                        <!-- Barcode Scanner & Serial Management for this item -->
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-700 flex items-center gap-1">
                                    <i class="fas fa-barcode text-slate-500"></i> Scan Serial Barcodes:
                                </span>
                                <div class="flex items-center gap-2">
                                    <span class="text-3xs text-slate-500 font-medium" id="boStockInfo_{{ $boItem->id }}">Checking stock...</span>
                                    <button type="button" 
                                            onclick="boAutoFillStockSerials({{ $boItem->id }}, {{ $boItem->product_id }}, {{ $salesOrder->warehouse_id ?? 1 }}, {{ $boQty }})"
                                            class="inline-flex items-center px-2 py-0.5 rounded-lg text-3xs font-bold text-amber-800 bg-amber-100 hover:bg-amber-200 transition-colors cursor-pointer"
                                            title="Auto-fill available serials from warehouse in FIFO order">
                                        <i class="fas fa-wand-magic-sparkles mr-1"></i> Auto-fill from Stock
                                    </button>
                                </div>
                            </div>

                            <!-- Scanner input field -->
                            <div class="relative flex items-center">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                    <i class="fas fa-barcode"></i>
                                </div>
                                <input type="text"
                                       id="boScanInput_{{ $boItem->id }}"
                                       placeholder="Scan barcode or type Serial/IMEI and press Enter..."
                                       onkeydown="handleBoScannerKey(event, {{ $boItem->id }}, {{ $boQty }})"
                                       class="block w-full pl-9 pr-24 rounded-xl border-slate-300 text-xs shadow-2xs font-mono focus:border-amber-500 focus:ring-amber-500 py-2">
                                <button type="button"
                                        onclick="triggerBoManualAdd({{ $boItem->id }}, {{ $boQty }})"
                                        class="absolute right-1.5 px-2.5 py-1 rounded-lg text-3xs font-bold bg-slate-900 text-white hover:bg-slate-800 transition cursor-pointer">
                                    Add Serial
                                </button>
                            </div>

                            <!-- Chips container for scanned serials -->
                            <div class="p-2.5 bg-white border border-slate-200 rounded-xl min-h-[44px]">
                                <div id="boChipsContainer_{{ $boItem->id }}" class="flex flex-wrap gap-1.5 items-center">
                                    <span class="text-3xs text-slate-400 italic" id="boEmptyPrompt_{{ $boItem->id }}">
                                        No serials scanned yet. Scan barcodes or click "Auto-fill from Stock".
                                    </span>
                                </div>
                            </div>

                            <!-- Scanned counter and hidden inputs -->
                            <div class="flex items-center justify-between text-xs pt-1">
                                <div class="text-slate-600 text-3xs">
                                    Scanned: <strong id="boCountLabel_{{ $boItem->id }}" class="text-slate-900 font-mono text-xs">0</strong> / <span class="font-mono">{{ (float) $boQty }}</span> units
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-3xs text-slate-500 font-medium">Deliver Qty:</span>
                                    <input type="number"
                                           name="fulfill_items[{{ $boItem->id }}]"
                                           id="boDeliverQtyInput_{{ $boItem->id }}"
                                           value="0"
                                           min="0"
                                           max="{{ (float) $boQty }}"
                                           step="1"
                                           readonly
                                           class="w-16 text-right rounded-lg border-slate-200 bg-slate-100 text-xs font-mono font-bold py-1 px-2 text-slate-700">
                                </div>
                            </div>

                            <input type="hidden" name="fulfill_serials[{{ $boItem->id }}]" id="boSerialsInput_{{ $boItem->id }}" value="">
                        </div>
                        @else
                        <!-- Standard Item without serials -->
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-xs font-medium text-slate-600">Quantity to deliver from stock:</span>
                            <div class="flex items-center gap-2">
                                <input type="number"
                                       name="fulfill_items[{{ $boItem->id }}]"
                                       value="{{ (float) $boQty }}"
                                       min="0"
                                       max="{{ (float) $boQty }}"
                                       step="0.01"
                                       class="w-24 text-right rounded-lg border-slate-300 text-xs font-mono font-bold py-1.5 px-2 focus:border-amber-500 focus:ring-amber-500">
                                <span class="text-xs text-slate-500">units</span>
                            </div>
                        </div>
                        @endif
                    </div>
                    @endif
                @endforeach

                <div>
                    <label for="fulfill_notes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Delivery Notes (Optional)
                    </label>
                    <textarea id="fulfill_notes" name="notes" rows="2" class="block w-full rounded-xl border-slate-300 text-xs focus:border-amber-500 focus:ring-amber-500" placeholder="e.g. Scanned units from newly stocked shipment"></textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 p-4 border-t border-slate-100 bg-slate-50">
                <button type="button" onclick="closeFulfillBackorderModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Confirm &amp; Deduct Stock</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endhasPermission
@endif

<!-- Void Order Modal -->
<div id="voidModal" style="display: none;" class="fixed inset-0 bg-gray-600 bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Void Sales Order</h3>
            <p class="text-sm text-gray-600 mb-4">Please provide a reason for voiding this order. This action cannot be undone.</p>
            <form action="{{ route('sales-orders.void', $salesOrder->id) }}" method="POST" id="voidForm">
                @csrf
                <div class="mb-4">
                    <label for="void_reason" class="block text-sm font-medium text-gray-700 mb-2">Reason *</label>
                    <textarea id="void_reason" name="reason" rows="4" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 sm:text-sm" placeholder="Enter reason for voiding this order..."></textarea>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="hideVoidModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-md hover:bg-red-700">
                        Void Order
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Email Receipt Modal -->
<div id="emailModal" style="display: none;" class="fixed inset-0 bg-gray-600 bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Email Receipt</h3>
            <form action="{{ route('sales-orders.receipt.email', $salesOrder->id) }}" method="POST" id="emailForm">
                @csrf
                <div class="mb-4">
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                    <input type="email" id="email" name="email" required value="{{ $salesOrder->customer->email ?? '' }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="customer@example.com">
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="hideEmailModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md hover:bg-indigo-700">
                        Send Receipt
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@hasPermission('sales-orders.edit')
@if(($salesOrder->due_amount > 0 || $customerTotalDue > 0) && in_array($salesOrder->status, ['pending', 'confirmed', 'processing', 'completed']))
@php
    $salesOrderPaymentPayload = [
        'id' => $salesOrder->id,
        'orderNumber' => $salesOrder->order_number,
        'dueAmount' => (float) $salesOrder->due_amount,
        'totalAmount' => (float) $salesOrder->total_amount,
        'paidAmount' => (float) $salesOrder->paid_amount,
        'customerId' => $salesOrder->customer_id,
        'customerName' => $salesOrder->customer?->name,
        'otherInvoiceDue' => $customerOtherInvoiceDue,
        'openingDue' => $customerOpeningDue,
        'customerTotalDue' => max((float) $salesOrder->due_amount, $customerTotalDue),
        'drawerCash' => (float) ($currentDrawerCash ?? 0),
        'sessionNumber' => $openCashSession?->session_number ?? 'N/A',
        'storeCreditBalance' => (float) ($customerWallet['store_credit_balance'] ?? ($salesOrder->customer?->store_credit_balance ?? 0)),
        'walletBalance' => (float) ($customerWallet['wallet_balance'] ?? 0),
    ];
@endphp
<script type="application/json" id="salesOrderPaymentData">@json($salesOrderPaymentPayload)</script>
@endif
<!-- Standard Enterprise ERP Payment Modal (Clean Reference UI with This Invoice 1st Priority) -->
<div id="paymentModal" style="display: none;" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-50 flex items-center justify-center p-3 sm:p-4 overflow-y-auto hidden">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden my-6 max-h-[92vh] flex flex-col animate-in fade-in zoom-in-95 duration-150">
        <!-- Clean White Modal Header with Orange Badge -->
        <div class="p-5 sm:p-6 pb-4 border-b border-slate-100 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-orange-600 text-white flex items-center justify-center shadow-xs shrink-0">
                    <i class="fas fa-hand-holding-dollar text-base"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900 leading-tight">Collect Due Payment</h3>
                    <p class="text-2xs text-slate-500 mt-0.5">
                        Order <span class="font-mono font-bold text-orange-600" id="paymentOrderNumber">#{{ $salesOrder->order_number }}</span>
                        @if($salesOrder->customer)
                        &bull; <span class="text-slate-700 font-medium">{{ $salesOrder->customer->name }}</span>
                        @if($salesOrder->customer->phone)
                        &bull; <span class="text-slate-400">{{ $salesOrder->customer->phone }}</span>
                        @endif
                        @else
                        &bull; <span class="text-slate-400">Walk-in Customer</span>
                        @endif
                    </p>
                </div>
            </div>
            <button type="button" onclick="closePaymentModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer" aria-label="Close">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <div class="p-5 sm:p-6 pt-4 space-y-4 overflow-y-auto">
            <!-- Financial KPI Summary Cards (Consolidated 3 Cards: Clean Badgeless Layout) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-center" id="paymentKpiContainer">
                <!-- Card 1: INVOICE DUE (This Invoice + Other Invoices FIFO) -->
                <div class="p-2.5 sm:p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 text-center flex flex-col justify-between">
                    <div>
                        <span class="block text-3xs font-bold text-emerald-800 uppercase tracking-wider mb-1">Invoice Due</span>
                        <div class="text-sm sm:text-base font-mono font-black text-emerald-950 my-0.5" id="paymentTotalInvoiceDue">
                            {{ number_format((float)$salesOrder->due_amount + (float)$customerOtherInvoiceDue, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </div>
                    </div>
                    <div class="pt-1.5 mt-1 border-t border-emerald-200/70 text-3xs text-slate-600 leading-tight">
                        <span>This: <strong class="font-mono text-emerald-900" id="paymentDueAmount">{{ number_format($salesOrder->due_amount, 2) }}</strong></span><span id="modalCardOtherOrders" class="{{ (float)$customerOtherInvoiceDue > 0.005 ? '' : 'hidden' }}"> • Other: <strong class="font-mono text-slate-700" id="paymentOtherOrdersDue">{{ number_format($customerOtherInvoiceDue, 2) }}</strong></span>
                    </div>
                </div>

                <!-- Card 2: OPENING DUE (Manual balance) -->
                <div class="p-2.5 sm:p-3 rounded-xl bg-amber-50/70 border border-amber-200 text-center flex flex-col justify-between" id="modalCardOpeningDue">
                    <div>
                        <span class="block text-3xs font-bold text-amber-800 uppercase tracking-wider mb-1">Opening Due</span>
                        <div class="text-sm sm:text-base font-mono font-black text-amber-950 my-0.5" id="paymentOpeningDue">
                            {{ number_format($customerOpeningDue, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </div>
                    </div>
                    <div class="pt-1.5 mt-1 border-t border-amber-200/70 text-3xs text-amber-800 leading-tight">
                        <span>Direct Ledger</span>
                    </div>
                </div>

                <!-- Card 3: TOTAL DUE (Grand Total) -->
                <div class="p-2.5 sm:p-3 rounded-xl bg-rose-50/70 border border-rose-200 text-center flex flex-col justify-between">
                    <div>
                        <span class="block text-3xs font-bold text-rose-800 uppercase tracking-wider mb-1">Total Due</span>
                        <div class="text-sm sm:text-base font-mono font-black text-rose-950 my-0.5" id="paymentCustomerTotalDue">
                            {{ number_format(max((float)$salesOrder->due_amount, $customerTotalDue), 2) }} {{ $storeCurrency ?? 'BDT' }}
                        </div>
                    </div>
                    <div class="pt-1.5 mt-1 border-t border-rose-200/70 text-3xs text-rose-800 leading-tight">
                        <span>Customer Total</span>
                    </div>
                </div>
            </div>

            @php
                $orderCustAdj = $salesOrder->customer ? $salesOrder->customer->adjustmentPool : null;
                $orderCustAdjBal = (float) ($orderCustAdj?->available_amount ?? 0);
            @endphp
            @if($orderCustAdjBal > 0)
            <div class="p-2.5 bg-purple-50 border border-purple-200 rounded-xl text-xs flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-xs shadow-2xs"><i class="fas fa-layer-group"></i></span>
                    <div>
                        <p class="font-bold text-purple-900 leading-tight">Customer Adjustment Pool</p>
                        <p class="text-3xs text-purple-700">Available under-payment balance: <strong>{{ number_format($orderCustAdjBal, 2) }} {{ $storeCurrency ?? 'BDT' }}</strong></p>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full text-3xs font-semibold bg-purple-200 text-purple-800">Tracked</span>
            </div>
            @endif

            <form id="paymentForm" onsubmit="submitPayment(event)" class="space-y-3.5">
                <input type="hidden" id="paymentOrderId" name="order_id" value="{{ $salesOrder->id }}">
                <input type="hidden" id="paymentCustomerId" name="customer_id" value="{{ $salesOrder->customer_id }}">

                <!-- Payment Allocation Option Cards -->
                <div id="paymentAllocationOptionSection">
                    <label class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Payment Allocation Option <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <label class="relative flex flex-col p-2.5 rounded-xl border border-orange-500 bg-orange-50/40 ring-1 ring-orange-500 cursor-pointer transition-all order-target-label" id="label_order_target_invoice_due">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fas fa-file-invoice text-orange-600"></i> Invoice Due
                                </span>
                                <input type="radio" name="allocation_mode" value="invoice_due" class="text-orange-600 focus:ring-orange-500" checked onchange="updatePaymentAllocationMode('invoice_due')">
                            </div>
                            <span class="text-3xs text-slate-600 leading-tight">
                                Settle <strong class="text-emerald-800">This Invoice #{{ $salesOrder->order_number }} 1st (1st Priority)</strong>, then FIFO to other orders
                            </span>
                        </label>

                        <label class="relative flex flex-col p-2.5 rounded-xl border border-slate-200 bg-white hover:border-orange-400 cursor-pointer transition-all order-target-label" id="label_order_target_opening_due">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fas fa-book-open text-amber-600"></i> Opening Due
                                </span>
                                <input type="radio" name="allocation_mode" value="opening_due" class="text-orange-600 focus:ring-orange-500" onchange="updatePaymentAllocationMode('opening_due')">
                            </div>
                            <span class="text-3xs text-slate-600 leading-tight">Directly settle previous manual due balance</span>
                        </label>
                    </div>
                </div>

                <!-- Prominently Highlighted Payment Amount Input Container -->
                <div class="p-3.5 sm:p-4 rounded-2xl bg-gradient-to-br from-orange-50/90 via-orange-50/30 to-amber-50/50 border-2 border-orange-500 shadow-sm transition-all focus-within:ring-4 focus-within:ring-orange-100 focus-within:border-orange-600">
                    @php
                        $orderCustCredit = (float) ($customerWallet['store_credit_balance'] ?? ($salesOrder->customer?->store_credit_balance ?? 0));
                    @endphp
                    <div class="flex items-center justify-between mb-2">
                        <label for="paymentAmount" class="text-xs font-black text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                            <span class="w-6 h-6 rounded-lg bg-orange-600 text-white flex items-center justify-center text-2xs shadow-2xs">
                                <i class="fas fa-hand-holding-dollar"></i>
                            </span>
                            <span>Payment Amount <span class="text-orange-600">({{ $storeCurrency ?? 'BDT' }})</span></span>
                            <span class="text-rose-500 text-sm">*</span>
                        </label>
                        <div class="flex items-center gap-1.5">
                            @if($orderCustCredit > 0.005)
                            <button type="button" onclick="applyStoreCreditPreset()" class="px-2 py-0.5 bg-purple-100 hover:bg-purple-200 text-purple-800 border border-purple-300 rounded-md text-3xs font-bold transition flex items-center gap-1 cursor-pointer" title="Auto-fill available store credit">
                                <i class="fas fa-wallet text-3xs text-purple-600"></i> Use Credit (৳ {{ number_format(min((float)$salesOrder->due_amount, $orderCustCredit), 2) }})
                            </button>
                            @endif
                            <span class="text-2xs font-semibold text-slate-600 bg-white/90 border border-slate-200 px-2.5 py-0.5 rounded-md shadow-2xs">
                                Max: <strong id="paymentMaxAmount" class="font-mono text-slate-900">0.00</strong> {{ $storeCurrency ?? 'BDT' }}
                            </span>
                        </div>
                    </div>
                    <div class="relative">
                        <input type="number" id="paymentAmount" name="amount" step="0.01" min="0.01" required
                            oninput="handlePaymentAmountChange()"
                            placeholder="0.00"
                            class="block w-full rounded-xl border-2 border-orange-300 bg-white shadow-inner focus:border-orange-600 focus:ring-0 text-xl sm:text-2xl font-black font-mono text-slate-900 py-2.5 sm:py-3 pl-4 pr-16 tracking-tight">
                        <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none">
                            <span class="bg-orange-600 text-white font-black text-xs px-2.5 py-1 rounded-lg shadow-2xs font-mono">
                                {{ $storeCurrency ?? 'BDT' }}
                            </span>
                        </div>
                    </div>
                    <p class="text-3xs text-slate-500 mt-1.5 flex items-center gap-1">
                        <i class="fas fa-info-circle text-orange-500"></i>
                        <span>Enter amount received from customer. Settles this invoice first; excess auto-allocates via FIFO.</span>
                    </p>
                </div>

                <!-- Settlement Adjustment (Payment Difference) Panel -->
                <div id="orderSettlementContainer" class="hidden p-3 bg-amber-50/90 rounded-xl border border-amber-200 text-xs transition-all">
                    <div class="flex items-start gap-2.5">
                        <input type="checkbox" id="orderEnableSettlementAdjustment" onchange="toggleOrderSettlementAdjustment(this.checked)" class="mt-0.5 rounded border-amber-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                        <div class="flex-1">
                            <label for="orderEnableSettlementAdjustment" class="font-bold text-amber-900 cursor-pointer flex items-center gap-1.5 flex-wrap">
                                <span>Settle difference (<span id="orderSettlementScope">this invoice</span>)</span>
                                <span id="orderSettlementBadge" class="px-2 py-0.5 rounded-full text-3xs font-bold bg-amber-200 text-amber-900 font-mono">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                            </label>
                            <p class="text-3xs text-amber-700 mt-1 leading-normal" id="orderSettlementExplainer">
                                The unpaid shortfall (<span id="orderSettlementText" class="font-mono font-bold">0.00</span> {{ $storeCurrency ?? 'BDT' }}) will be recorded under <strong>Payment Difference Expense (PDIFF001)</strong> and marked as fully settled.
                            </p>
                        </div>
                    </div>
                </div>
                <input type="hidden" id="orderSettlementAdjustmentInput" name="settlement_adjustment" value="0.00">

                <!-- Real-Time Dynamic Allocation Preview Box -->
                <div class="p-3 bg-slate-50/90 rounded-xl border border-slate-200 text-2xs space-y-1.5 font-sans" id="orderAllocationPreviewBox">
                    <div class="flex items-center justify-between text-slate-700" id="previewRowThisOrder">
                        <span class="truncate pr-2 font-medium text-slate-600"><i class="fas fa-file-invoice mr-1.5 text-emerald-600"></i>This Invoice:</span>
                        <span class="font-mono font-bold text-slate-900 shrink-0 text-right" id="previewThisOrderOutcome">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <div id="previewExcessOrdersRow" style="display: none;" class="items-center justify-between text-slate-700">
                        <span class="truncate pr-2 font-medium text-slate-600"><i class="fas fa-layer-group mr-1.5 text-orange-500"></i>Other Invoices:</span>
                        <span class="font-mono font-bold text-slate-900 shrink-0 text-right" id="previewExcessOrdersAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <div id="previewExcessOpeningRow" style="display: none;" class="items-center justify-between text-slate-700">
                        <span class="truncate pr-2 font-medium text-slate-600"><i class="fas fa-book-open mr-1.5 text-amber-500"></i>Opening Due:</span>
                        <span class="font-mono font-bold text-slate-900 shrink-0 text-right" id="previewExcessOpeningAmount">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <div id="orderPreviewSettlementRow" style="display: none;" class="items-center justify-between text-amber-800 font-medium">
                        <span class="truncate pr-2"><i class="fas fa-balance-scale mr-1.5 text-amber-600"></i>Difference:</span>
                        <span class="font-mono font-bold shrink-0 text-right" id="orderPreviewSettlementAdj">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-700 border-t border-slate-200/80 pt-1.5" id="previewRemainingDueRow">
                        <span class="font-semibold text-slate-700">Remaining Due:</span>
                        <span class="font-mono font-bold text-rose-600 shrink-0 text-right" id="previewRemainingDue">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                </div>

                <!-- Payment Method Selection -->
                <div>
                    <label for="paymentMethod" class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Payment Method <span class="text-rose-500">*</span>
                    </label>
                    <select id="paymentMethod" name="payment_method" required onchange="handlePaymentMethodChange()"
                        class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2.5 font-medium">
                        <option value="cash" selected>Cash (Drawer: {{ number_format($currentDrawerCash ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }})</option>
                        @foreach($banks ?? [] as $bank)
                            <option value="bank_{{ $bank->id }}" data-balance="{{ (float)$bank->opening_balance }}" data-name="{{ $bank->name }}" data-account="{{ $bank->account_number }}">
                                {{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }} — Bal: {{ number_format((float)$bank->opening_balance, 2) }} {{ $storeCurrency ?? 'BDT' }}
                            </option>
                        @endforeach
                        @php
                            $activeGateways = $paymentGateways ?? \App\Modules\Sales\Models\PaymentGateway::where('is_active', true)->orderBy('display_name')->get();
                        @endphp
                        @foreach($activeGateways as $gateway)
                            <option value="{{ $gateway->gateway_name }}" data-type="gateway" data-name="{{ $gateway->display_name }}">
                                {{ $gateway->display_name }} (Online Gateway)
                            </option>
                        @endforeach
                        <option value="store_credit">
                            Store Credit / Customer Wallet
                        </option>
                        <option value="mixed" class="font-bold text-orange-600 bg-orange-50/50">
                            ⚡ Mixed / Split Payment (Multi-Channel)
                        </option>
                    </select>
                </div>

                <!-- Dynamic Live Channel Context & Balance Box -->
                <div id="paymentMethodContextCard" class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs transition-all">
                    <!-- Dynamic info populated by handlePaymentMethodChange() -->
                </div>

                <!-- Dynamic Mixed / Split Payment Channels Container -->
                <div id="mixedPaymentSection" class="hidden space-y-2.5 p-3.5 bg-slate-50/80 rounded-2xl border border-orange-200 shadow-2xs">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-200/80">
                        <div class="flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-md bg-orange-100 text-orange-600 flex items-center justify-center text-xs font-bold">
                                <i class="fas fa-layer-group"></i>
                            </span>
                            <span class="text-xs font-bold text-slate-800">Split Payment Channels</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-3xs font-medium text-slate-500">Tender Total:</span>
                            <span id="mixedTenderTotalBadge" class="font-mono font-bold text-xs px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-800">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                            <span id="mixedDifferenceBadge" class="text-3xs font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200">0.00 {{ $storeCurrency ?? 'BDT' }}</span>
                        </div>
                    </div>

                    <!-- Channels List -->
                    <div class="space-y-2 max-h-[300px] overflow-y-auto pr-1">
                        <!-- Cash Tender -->
                        <div class="p-2.5 bg-white rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs hover:border-slate-300 transition-colors">
                            <div class="flex items-center gap-2 min-w-[150px]">
                                <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                    <i class="fas fa-money-bill-wave text-2xs"></i>
                                </span>
                                <div>
                                    <span class="font-bold text-slate-800 block leading-tight">Cash (Drawer)</span>
                                    <span class="text-3xs text-slate-400">Avail: {{ number_format($currentDrawerCash ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-1 justify-end">
                                <div class="relative w-36">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 text-3xs font-mono">৳</span>
                                    <input type="number" step="any" min="0" placeholder="0.00"
                                        id="mixed_cash_amount"
                                        data-method="cash"
                                        oninput="handleMixedAmountChange()"
                                        class="mixed-amount-input block w-full pl-6 pr-2 py-1.5 text-xs font-mono font-bold text-slate-800 rounded-lg border-slate-200 focus:border-orange-500 focus:ring-orange-500 text-right bg-white">
                                </div>
                            </div>
                        </div>

                        <!-- Bank Tenders -->
                        @foreach($banks ?? [] as $bank)
                        <div class="p-2.5 bg-white rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs hover:border-slate-300 transition-colors">
                            <div class="flex items-center gap-2 min-w-[150px]">
                                <span class="w-6 h-6 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                                    <i class="fas fa-university text-2xs"></i>
                                </span>
                                <div>
                                    <span class="font-bold text-slate-800 block leading-tight">{{ $bank->name }}</span>
                                    <span class="text-3xs text-slate-400 font-mono">{{ $bank->account_number ? 'A/C: ' . $bank->account_number : 'Bank' }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-1 justify-end">
                                <input type="text" placeholder="Slip / Trx #"
                                    id="mixed_bank_ref_{{ $bank->id }}"
                                    class="mixed-ref-input w-28 px-2 py-1.5 text-3xs rounded-lg border-slate-200 focus:border-orange-500 focus:ring-orange-500 bg-white" />
                                <div class="relative w-36">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 text-3xs font-mono">৳</span>
                                    <input type="number" step="any" min="0" placeholder="0.00"
                                        id="mixed_bank_amount_{{ $bank->id }}"
                                        data-method="bank"
                                        data-bank-id="{{ $bank->id }}"
                                        oninput="handleMixedAmountChange()"
                                        class="mixed-amount-input block w-full pl-6 pr-2 py-1.5 text-xs font-mono font-bold text-slate-800 rounded-lg border-slate-200 focus:border-orange-500 focus:ring-orange-500 text-right bg-white">
                                </div>
                            </div>
                        </div>
                        @endforeach

                        <!-- Online Gateways -->
                        @foreach($activeGateways ?? [] as $gateway)
                        <div class="p-2.5 bg-white rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs hover:border-slate-300 transition-colors">
                            <div class="flex items-center gap-2 min-w-[150px]">
                                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                                    <i class="fas fa-mobile-alt text-2xs"></i>
                                </span>
                                <div>
                                    <span class="font-bold text-slate-800 block leading-tight">{{ $gateway->display_name }}</span>
                                    <span class="text-3xs text-slate-400">Gateway</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-1 justify-end">
                                <input type="text" placeholder="Trx ID"
                                    id="mixed_gateway_ref_{{ $gateway->gateway_name }}"
                                    class="mixed-ref-input w-28 px-2 py-1.5 text-3xs rounded-lg border-slate-200 focus:border-orange-500 focus:ring-orange-500 bg-white" />
                                <div class="relative w-36">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 text-3xs font-mono">৳</span>
                                    <input type="number" step="any" min="0" placeholder="0.00"
                                        id="mixed_gateway_amount_{{ $gateway->gateway_name }}"
                                        data-method="{{ $gateway->gateway_name }}"
                                        oninput="handleMixedAmountChange()"
                                        class="mixed-amount-input block w-full pl-6 pr-2 py-1.5 text-xs font-mono font-bold text-slate-800 rounded-lg border-slate-200 focus:border-orange-500 focus:ring-orange-500 text-right bg-white">
                                </div>
                            </div>
                        </div>
                        @endforeach

                        <!-- Customer Wallet / Store Credit -->
                        <div class="p-2.5 bg-white rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs hover:border-slate-300 transition-colors" id="mixedWalletRow">
                            <div class="flex items-center gap-2 min-w-[150px]">
                                <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                                    <i class="fas fa-wallet text-2xs"></i>
                                </span>
                                <div>
                                    <span class="font-bold text-slate-800 block leading-tight">Customer Wallet</span>
                                    <span class="text-3xs text-blue-600 font-mono">Bal: <span id="mixedWalletBalanceLabel">0.00</span> {{ $storeCurrency ?? 'BDT' }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-1 justify-end">
                                <button type="button" onclick="applyMaxWalletToMixed()" class="px-2 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-3xs font-bold transition whitespace-nowrap cursor-pointer">
                                    Max Wallet
                                </button>
                                <div class="relative w-36">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 text-3xs font-mono">৳</span>
                                    <input type="number" step="any" min="0" placeholder="0.00"
                                        id="mixed_wallet_amount"
                                        data-method="store_credit"
                                        oninput="handleMixedAmountChange()"
                                        class="mixed-amount-input block w-full pl-6 pr-2 py-1.5 text-xs font-mono font-bold text-slate-800 rounded-lg border-slate-200 focus:border-orange-500 focus:ring-orange-500 text-right bg-white">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reference & Notes Fields (2-Columns) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label for="paymentReference" class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Reference / Trx ID
                        </label>
                        <input type="text" id="paymentReference" name="reference_number" placeholder="e.g. Bank slip, Trx ID, Check #"
                            class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2">
                    </div>
                    <div>
                        <label for="paymentNotes" class="block text-2xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Remarks / Note
                        </label>
                        <input type="text" id="paymentNotes" name="notes" placeholder="Internal remarks..."
                            class="block w-full rounded-xl border-slate-300 shadow-2xs focus:border-orange-500 focus:ring-orange-500 text-xs py-2">
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closePaymentModal()"
                        class="px-4 py-2.5 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" id="paymentSubmitBtn"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 shadow-xs transition-colors cursor-pointer flex items-center gap-1.5">
                        <i class="fas fa-check"></i> Record &amp; Apply Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endhasPermission

<!-- Toast Notification Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-[10000] flex flex-col space-y-2 max-w-md"></div>

<script>
window.storeCurrency = @json($storeCurrency ?? 'BDT');
window.hideSerialBatchField = {{ ($hideSerialBatchField ?? false) ? 'true' : 'false' }};
window.salesOrderDrawerCash = {{ (float) ($currentDrawerCash ?? 0) }};
window.salesOrderOpenSessionNumber = @json($openCashSession?->session_number ?? 'N/A');
@php
    $banksArray = ($banks ?? collect())->mapWithKeys(function($b) {
        return ['bank_' . $b->id => [
            'id' => $b->id,
            'name' => $b->name,
            'account_number' => $b->account_number ?? '',
            'branch_name' => $b->branch_name ?? '',
            'balance' => (float) $b->opening_balance,
        ]];
    })->toArray();
@endphp
window.salesOrderBanks = @json($banksArray);

let currentCustomerId = null;
let currentWalletBalance = 0;
let currentDueAmount = 0;
let currentOtherInvoiceDue = 0;
let currentOpeningDue = 0;
let currentTotalInvoiceDue = 0;
let soCustomerTotalDue = 0;

// Custom Toast Notification System
function showToast(message, type = 'info', duration = 3000) {
    const toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) return;
    
    const toastId = 'toast-' + Date.now();
    
    const typeConfig = {
        success: {
            bg: 'bg-green-500',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>`
        },
        error: {
            bg: 'bg-red-500',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>`
        },
        warning: {
            bg: 'bg-yellow-500',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>`
        },
        info: {
            bg: 'bg-blue-500',
            icon: `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`
        }
    };
    
    const config = typeConfig[type] || typeConfig.info;
    const toast = document.createElement('div');
    toast.id = toastId;
    toast.className = `${config.bg} text-white px-4 py-3 rounded-lg shadow-xl flex items-center space-x-3 transform transition-all duration-300 ease-in-out opacity-0 translate-x-full`;
    
    toast.innerHTML = `
        <div class="flex-shrink-0">${config.icon}</div>
        <div class="flex-1 text-sm font-medium">${message}</div>
        <button onclick="closeToast('${toastId}')" class="flex-shrink-0 text-white hover:text-gray-200 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    `;
    
    toastContainer.appendChild(toast);
    setTimeout(() => {
        toast.classList.remove('opacity-0', 'translate-x-full');
        toast.classList.add('opacity-100', 'translate-x-0');
    }, 10);
    
    if (duration > 0) {
        setTimeout(() => closeToast(toastId), duration);
    }
    return toastId;
}

function closeToast(toastId) {
    const toast = document.getElementById(toastId);
    if (toast) {
        toast.classList.remove('opacity-100', 'translate-x-0');
        toast.classList.add('opacity-0', 'translate-x-full');
        setTimeout(() => toast.remove(), 300);
    }
}

function showConfirm(message, callback) {
    const confirmId = 'confirm-' + Date.now();
    const overlay = document.createElement('div');
    overlay.id = confirmId + '-overlay';
    overlay.className = 'fixed inset-0 bg-gray-900 bg-opacity-50 z-[9999] flex items-center justify-center';
    
    overlay.innerHTML = `
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 transform transition-all">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Confirm Action</h3>
                <p class="text-sm text-gray-600 mb-6">${message}</p>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeConfirm('${confirmId}', false)" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">Cancel</button>
                    <button type="button" onclick="closeConfirm('${confirmId}', true)" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-md hover:bg-red-700">Confirm</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(overlay);
    window.confirmCallbacks = window.confirmCallbacks || {};
    window.confirmCallbacks[confirmId] = callback;
}

function closeConfirm(confirmId, result) {
    const overlay = document.getElementById(confirmId + '-overlay');
    const callback = window.confirmCallbacks && window.confirmCallbacks[confirmId];
    if (overlay) overlay.remove();
    if (callback) {
        delete window.confirmCallbacks[confirmId];
        callback(result === true || result === 'true');
    }
}

function getSalesOrderPaymentData() {
    const el = document.getElementById('salesOrderPaymentData');
    if (!el) return null;
    try {
        return JSON.parse(el.textContent);
    } catch (e) {
        console.error('Invalid sales order payment data', e);
        return null;
    }
}

function openSalesOrderPaymentModal() {
    const data = getSalesOrderPaymentData();
    if (!data) {
        showToast('Payment data is unavailable for this order.', 'error', 4000);
        return;
    }
    openPaymentModal(
        data.id,
        data.orderNumber,
        data.dueAmount,
        data.totalAmount,
        data.paidAmount,
        data.customerId,
        data.drawerCash,
        data.sessionNumber,
        data.otherInvoiceDue || 0,
        data.openingDue || 0,
        data.customerTotalDue || data.dueAmount,
        (data.storeCreditBalance !== undefined) ? data.storeCreditBalance : null
    );
}

function openPaymentModal(orderId, orderNumber, dueAmount, totalAmount, paidAmount, customerId, drawerCash, sessionNumber, otherInvoiceDue = 0, openingDue = 0, customerTotalDue = null, initialWalletBalance = null) {
    const modal = document.getElementById('paymentModal');
    const orderIdInput = document.getElementById('paymentOrderId');
    const customerIdInput = document.getElementById('paymentCustomerId');
    if (!modal || !orderIdInput) {
        showToast('Payment form is unavailable.', 'error', 4000);
        return;
    }

    currentDueAmount = parseFloat(dueAmount) || 0;
    currentCustomerId = customerId;
    currentOtherInvoiceDue = parseFloat(otherInvoiceDue) || 0;
    currentOpeningDue = parseFloat(openingDue) || 0;
    currentTotalInvoiceDue = currentDueAmount + currentOtherInvoiceDue;
    soCustomerTotalDue = parseFloat(customerTotalDue) || (currentTotalInvoiceDue + currentOpeningDue);

    if (initialWalletBalance !== null && initialWalletBalance !== undefined) {
        currentWalletBalance = parseFloat(initialWalletBalance) || 0;
    }

    if (drawerCash !== undefined) window.salesOrderDrawerCash = parseFloat(drawerCash) || 0;
    if (sessionNumber) window.salesOrderOpenSessionNumber = sessionNumber;

    orderIdInput.value = orderId;
    if (customerIdInput) customerIdInput.value = customerId || '';

    const orderNumEl = document.getElementById('paymentOrderNumber');
    if (orderNumEl) orderNumEl.textContent = '#' + orderNumber;
    const prevOrderNum = document.getElementById('previewOrderNum');
    if (prevOrderNum) prevOrderNum.textContent = orderNumber;

    // Card 1: INVOICE DUE (This Invoice + Other Orders FIFO)
    const totalInvDue = currentDueAmount + currentOtherInvoiceDue;
    const totalInvDueEl = document.getElementById('paymentTotalInvoiceDue');
    if (totalInvDueEl) totalInvDueEl.textContent = totalInvDue.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');

    const dueEl = document.getElementById('paymentDueAmount');
    if (dueEl) dueEl.textContent = currentDueAmount.toFixed(2);

    const otherDueEl = document.getElementById('paymentOtherOrdersDue');
    const cardOther = document.getElementById('modalCardOtherOrders');
    if (otherDueEl && cardOther) {
        otherDueEl.textContent = currentOtherInvoiceDue.toFixed(2);
        if (currentOtherInvoiceDue > 0.005) {
            cardOther.classList.remove('hidden');
        } else {
            cardOther.classList.add('hidden');
        }
    }

    // Card 2: OPENING DUE (Manual balance)
    const openDueEl = document.getElementById('paymentOpeningDue');
    const cardOpen = document.getElementById('modalCardOpeningDue');
    if (openDueEl && cardOpen) {
        openDueEl.textContent = currentOpeningDue.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
        if (currentOpeningDue > 0.005) {
            cardOpen.classList.remove('hidden');
        } else {
            cardOpen.classList.add('hidden');
        }
    }

    // Card 3: TOTAL RECEIVABLE
    const totalRecEl = document.getElementById('paymentCustomerTotalDue');
    if (totalRecEl) totalRecEl.textContent = soCustomerTotalDue.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');

    const maxAmtEl = document.getElementById('paymentMaxAmount');
    if (maxAmtEl) maxAmtEl.textContent = soCustomerTotalDue.toFixed(2);

    const amtInput = document.getElementById('paymentAmount');
    if (amtInput) {
        amtInput.value = currentDueAmount.toFixed(2);
        amtInput.max = soCustomerTotalDue.toFixed(2);
    }

    // Allocation Mode Section
    const allocSection = document.getElementById('paymentAllocationOptionSection');
    const optOpeningLabel = document.getElementById('label_order_target_opening_due');
    if (allocSection) {
        if (!customerId || customerId === 'null' || (currentOpeningDue <= 0.005 && currentOtherInvoiceDue <= 0.005)) {
            allocSection.classList.add('hidden');
        } else {
            allocSection.classList.remove('hidden');
            if (optOpeningLabel) {
                if (currentOpeningDue <= 0.005) {
                    optOpeningLabel.classList.add('hidden');
                } else {
                    optOpeningLabel.classList.remove('hidden');
                }
            }
        }
    }

    // Reset allocation radio to invoice_due
    setAllocationRadio('invoice_due');

    // Reset settlement adjustment controls
    const setContainer = document.getElementById('orderSettlementContainer');
    const setCheckbox = document.getElementById('orderEnableSettlementAdjustment');
    const setInput = document.getElementById('orderSettlementAdjustmentInput');
    const setRow = document.getElementById('orderPreviewSettlementRow');
    if (setCheckbox) setCheckbox.checked = false;
    if (setInput) setInput.value = '0.00';
    if (setContainer) setContainer.classList.add('hidden');
    if (setRow) {
        setRow.style.display = 'none';
        setRow.classList.add('hidden');
    }

    // Reset mixed payment inputs
    document.querySelectorAll('.mixed-amount-input').forEach(i => i.value = '');
    document.querySelectorAll('.mixed-ref-input').forEach(i => i.value = '');
    const mixedWalletLabel = document.getElementById('mixedWalletBalanceLabel');
    if (mixedWalletLabel) mixedWalletLabel.textContent = currentWalletBalance.toFixed(2);

    handlePaymentAmountChange();
    handlePaymentMethodChange();

    if (customerId && customerId !== 'null') {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const fetchWallet = (url) => fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || ''
            }
        });

        fetchWallet(`/api/pos/customers/${customerId}/wallet`)
            .then(response => {
                if (!response.ok) {
                    return fetchWallet(`/pos/customers/${customerId}/wallet`).then(r => r.json());
                }
                return response.json();
            })
            .then(result => {
                if (result.success && result.data) {
                    currentWalletBalance = parseFloat(result.data.store_credit_balance !== undefined ? result.data.store_credit_balance : (result.data.wallet_balance || 0));
                    const mwLabel = document.getElementById('mixedWalletBalanceLabel');
                    if (mwLabel) mwLabel.textContent = currentWalletBalance.toFixed(2);
                    handlePaymentMethodChange();
                }
            })
            .catch(() => {
                // Keep preloaded balance if available
                handlePaymentMethodChange();
            });
    }

    modal.classList.remove('hidden');
    modal.style.display = 'flex';
}

function updatePaymentAllocationMode(mode) {
    setAllocationRadio(mode);

    const maxEl = document.getElementById('paymentMaxAmount');
    const amountInput = document.getElementById('paymentAmount');
    let maxVal = soCustomerTotalDue;

    if (mode === 'opening_due') {
        maxVal = currentOpeningDue;
        if (amountInput) amountInput.value = currentOpeningDue.toFixed(2);
    } else {
        maxVal = soCustomerTotalDue;
        if (amountInput) amountInput.value = currentDueAmount.toFixed(2);
    }

    if (maxEl) maxEl.textContent = maxVal.toFixed(2);
    if (amountInput) amountInput.max = maxVal.toFixed(2);

    const curMethod = document.getElementById('paymentMethod')?.value;
    if (curMethod === 'mixed') {
        const cashInput = document.getElementById('mixed_cash_amount');
        if (cashInput) cashInput.value = maxVal.toFixed(2);
        document.querySelectorAll('.mixed-amount-input').forEach(inp => {
            if (inp !== cashInput) inp.value = '';
        });
        handleMixedAmountChange();
    } else {
        handlePaymentAmountChange();
    }
}

function setAllocationRadio(mode) {
    const radio = document.querySelector(`input[name="allocation_mode"][value="${mode}"]`);
    if (radio) radio.checked = true;

    document.querySelectorAll('.order-target-label').forEach(function(el) {
        el.classList.remove('border-orange-500', 'bg-orange-50/40', 'ring-1', 'ring-orange-500');
        el.classList.add('border-slate-200', 'bg-white');
    });
    const activeLabel = document.getElementById('label_order_target_' + mode);
    if (activeLabel) {
        activeLabel.classList.remove('border-slate-200', 'bg-white');
        activeLabel.classList.add('border-orange-500', 'bg-orange-50/40', 'ring-1', 'ring-orange-500');
    }
}

function toggleOrderSettlementAdjustment(checked) {
    handlePaymentAmountChange();
}

function handlePaymentAmountChange() {
    const amountInput = document.getElementById('paymentAmount');
    const entered = parseFloat(amountInput?.value || 0) || 0;
    const currency = window.storeCurrency || 'BDT';
    const selectedMode = document.querySelector('input[name="allocation_mode"]:checked')?.value || 'invoice_due';

    let thisOrderAlloc = 0;
    let rawThisDue = currentDueAmount;
    let excessToOtherInvoices = 0;
    let excessToOpening = 0;

    if (selectedMode === 'opening_due') {
        excessToOpening = Math.min(entered, currentOpeningDue);
        thisOrderAlloc = 0;
        rawThisDue = currentDueAmount;
        excessToOtherInvoices = 0;
    } else {
        // Priority 1: Settle Current Invoice
        thisOrderAlloc = Math.min(entered, currentDueAmount);
        rawThisDue = Math.max(0, currentDueAmount - thisOrderAlloc);

        // Excess allocation
        const excess = Math.max(0, entered - currentDueAmount);
        excessToOtherInvoices = Math.min(excess, currentOtherInvoiceDue);
        const remainingAfterOtherInvoices = Math.max(0, excess - currentOtherInvoiceDue);
        excessToOpening = Math.min(remainingAfterOtherInvoices, currentOpeningDue);
    }

    // Dynamic Context-Aware Settlement Adjustment Calculation (ERP Standard)
    const setContainer = document.getElementById('orderSettlementContainer');
    const setCheckbox = document.getElementById('orderEnableSettlementAdjustment');
    const setBadge = document.getElementById('orderSettlementBadge');
    const setText = document.getElementById('orderSettlementText');
    const setScope = document.getElementById('orderSettlementScope');
    const setInput = document.getElementById('orderSettlementAdjustmentInput');
    const setRow = document.getElementById('orderPreviewSettlementRow');
    const setVal = document.getElementById('orderPreviewSettlementAdj');

    let underpaymentDiff = 0;
    let settlementScopeText = 'this invoice';

    if (selectedMode === 'opening_due') {
        if (entered > 0 && entered < currentOpeningDue - 0.005) {
            underpaymentDiff = currentOpeningDue - entered;
            settlementScopeText = 'opening due';
        }
    } else {
        if (entered > 0 && entered < currentDueAmount - 0.005) {
            underpaymentDiff = currentDueAmount - entered;
            settlementScopeText = 'this invoice';
        } else if (currentOtherInvoiceDue > 0.005 && entered > currentDueAmount + 0.005 && entered < currentTotalInvoiceDue - 0.005) {
            underpaymentDiff = currentTotalInvoiceDue - entered;
            settlementScopeText = 'all open invoices';
        } else if (entered > currentTotalInvoiceDue + 0.005 && entered < soCustomerTotalDue - 0.005) {
            underpaymentDiff = soCustomerTotalDue - entered;
            settlementScopeText = 'total customer due';
        }
    }

    if (setContainer) {
        if (entered > 0 && underpaymentDiff > 0.005) {
            setContainer.classList.remove('hidden');
            if (setBadge) setBadge.textContent = underpaymentDiff.toFixed(2) + ' ' + currency;
            if (setText) setText.textContent = underpaymentDiff.toFixed(2);
            if (setScope) setScope.textContent = settlementScopeText;
        } else {
            setContainer.classList.add('hidden');
            if (setCheckbox) setCheckbox.checked = false;
        }
    }

    const isSettlementApplied = Boolean(setCheckbox && setCheckbox.checked && underpaymentDiff > 0.005);
    const appliedDiff = isSettlementApplied ? underpaymentDiff : 0.0;
    if (setInput) setInput.value = appliedDiff.toFixed(2);

    if (setRow) {
        if (isSettlementApplied && appliedDiff > 0.005) {
            setRow.style.display = 'flex';
            if (setVal) setVal.textContent = appliedDiff.toFixed(2) + ' ' + currency;
        } else {
            setRow.style.display = 'none';
        }
    }

    // Update Live Preview rows
    const thisOutcomeEl = document.getElementById('previewThisOrderOutcome');
    if (thisOutcomeEl) {
        if (selectedMode === 'opening_due') {
            thisOutcomeEl.innerHTML = `<span class="text-slate-400 font-normal">Skipped</span>`;
        } else if (isSettlementApplied || (thisOrderAlloc >= currentDueAmount && currentDueAmount > 0)) {
            thisOutcomeEl.innerHTML = `<span class="text-emerald-700 font-bold">${thisOrderAlloc.toFixed(2)} ${currency}</span> <span class="text-emerald-600 font-semibold ml-1">✓ Paid</span>`;
        } else if (thisOrderAlloc > 0) {
            thisOutcomeEl.innerHTML = `<span class="text-slate-900 font-bold">${thisOrderAlloc.toFixed(2)} ${currency}</span> <span class="text-slate-400 font-normal ml-1">(${rawThisDue.toFixed(2)} rem)</span>`;
        } else {
            thisOutcomeEl.innerHTML = `<span class="text-rose-600 font-bold">0.00 ${currency}</span>`;
        }
    }

    const excessOrdersRow = document.getElementById('previewExcessOrdersRow');
    const excessOrdersAmt = document.getElementById('previewExcessOrdersAmount');
    if (excessOrdersRow) {
        if (excessToOtherInvoices > 0.005) {
            excessOrdersRow.style.display = 'flex';
            if (excessOrdersAmt) excessOrdersAmt.textContent = excessToOtherInvoices.toFixed(2) + ' ' + currency;
        } else {
            excessOrdersRow.style.display = 'none';
        }
    }

    const excessOpeningRow = document.getElementById('previewExcessOpeningRow');
    const excessOpeningAmt = document.getElementById('previewExcessOpeningAmount');
    if (excessOpeningRow) {
        if (excessToOpening > 0.005) {
            excessOpeningRow.style.display = 'flex';
            if (excessOpeningAmt) excessOpeningAmt.textContent = excessToOpening.toFixed(2) + ' ' + currency;
        } else {
            excessOpeningRow.style.display = 'none';
        }
    }

    const remainingTotal = Math.max(0, soCustomerTotalDue - entered - appliedDiff);
    const remEl = document.getElementById('previewRemainingDue');
    if (remEl) {
        if (remainingTotal <= 0.005) {
            remEl.className = 'font-mono font-bold text-emerald-600 shrink-0 text-right';
            remEl.innerHTML = `0.00 ${currency} <span class="text-emerald-600 font-semibold ml-1">✓</span>`;
        } else {
            remEl.className = 'font-mono font-bold text-rose-600 shrink-0 text-right';
            remEl.textContent = remainingTotal.toFixed(2) + ' ' + currency;
        }
    }

    handlePaymentMethodChange(false);
}

function applyStoreCreditPreset() {
    const selectEl = document.getElementById('paymentMethod');
    if (selectEl) {
        selectEl.value = 'store_credit';
        handlePaymentMethodChange();
    }
}

function handlePaymentMethodChange(updateOptions = true) {
    const methodSelect = document.getElementById('paymentMethod');
    const contextCard = document.getElementById('paymentMethodContextCard');
    const mixedSection = document.getElementById('mixedPaymentSection');
    const amountInput = document.getElementById('paymentAmount');
    if (!methodSelect) return;

    const method = methodSelect.value || 'cash';
    const amount = parseFloat(amountInput?.value || 0) || 0;
    const currency = window.storeCurrency || 'BDT';

    const selectedRadio = document.querySelector('input[name="allocation_mode"]:checked');
    const currentMode = selectedRadio ? selectedRadio.value : 'invoice_due';
    const fullDue = soCustomerTotalDue > 0 ? soCustomerTotalDue : (currentMode === 'opening_due' ? currentOpeningDue : currentDueAmount);
    const maxEl = document.getElementById('paymentMaxAmount');

    if (method === 'store_credit') {
        if (currentWalletBalance <= 0) {
            showToast('No wallet balance available for this customer!', 'warning', 3000);
            methodSelect.value = 'cash';
            handlePaymentMethodChange();
            return;
        }

        const maxCredit = Math.min(fullDue, currentWalletBalance);
        if (maxEl) maxEl.textContent = maxCredit.toFixed(2);
        if (amountInput) {
            amountInput.max = maxCredit.toFixed(2);
            const currentAmt = parseFloat(amountInput.value || 0);
            if (currentAmt > maxCredit || currentAmt <= 0) {
                amountInput.value = maxCredit.toFixed(2);
            }
        }
    } else if (method !== 'mixed') {
        if (maxEl) maxEl.textContent = fullDue.toFixed(2);
        if (amountInput) {
            amountInput.max = fullDue.toFixed(2);
            const currVal = parseFloat(amountInput.value || 0);
            if (currVal <= 0 || (currentWalletBalance > 0 && currVal <= currentWalletBalance && currVal < fullDue)) {
                amountInput.value = (currentMode === 'opening_due' ? currentOpeningDue : currentDueAmount).toFixed(2);
            }
        }
    }

    const mixedWalletLabel = document.getElementById('mixedWalletBalanceLabel');
    if (mixedWalletLabel) {
        mixedWalletLabel.textContent = currentWalletBalance.toFixed(2);
    }

    if (method === 'mixed') {
        if (contextCard) {
            contextCard.style.display = 'none';
            contextCard.classList.add('hidden');
        }
        if (mixedSection) {
            mixedSection.classList.remove('hidden');
            mixedSection.style.display = 'block';
        }
        if (amountInput) {
            amountInput.readOnly = true;
            amountInput.classList.add('bg-slate-100', 'cursor-not-allowed');
            amountInput.title = 'Amount is aggregated from below payment channels.';
        }

        // Auto-seed Cash if all mixed channel inputs are empty or 0
        const mixedInputs = document.querySelectorAll('.mixed-amount-input');
        let anyPositive = false;
        mixedInputs.forEach(inp => {
            if (parseFloat(inp.value || 0) > 0.005) anyPositive = true;
        });

        if (!anyPositive) {
            const selectedMode = document.querySelector('input[name="allocation_mode"]:checked')?.value || 'invoice_due';
            const seedVal = selectedMode === 'opening_due' ? currentOpeningDue : currentDueAmount;
            const cashInput = document.getElementById('mixed_cash_amount');
            if (cashInput && seedVal > 0) {
                cashInput.value = seedVal.toFixed(2);
            }
        }

        handleMixedAmountChange();
        return;
    }

    // Single-method mode: restore UI
    if (mixedSection) {
        mixedSection.classList.add('hidden');
        mixedSection.style.display = 'none';
    }
    if (contextCard) {
        contextCard.classList.remove('hidden');
        contextCard.style.display = 'block';
    }
    if (amountInput) {
        amountInput.readOnly = false;
        amountInput.classList.remove('bg-slate-100', 'cursor-not-allowed');
        amountInput.removeAttribute('title');
    }

    let html = '';

    if (method === 'cash') {
        const drawerCash = parseFloat(window.salesOrderDrawerCash || 0);
        const projectedDrawer = drawerCash + amount;
        html = `
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </span>
                    <div>
                        <span class="font-bold text-slate-800">Cash Payment (Drawer Inflow)</span>
                        <p class="text-3xs text-slate-500">Active Register Session: <strong class="font-mono text-slate-700">${window.salesOrderOpenSessionNumber || 'N/A'}</strong></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-3xs text-slate-500 block uppercase">Current Cash in Drawer</span>
                    <span class="font-mono font-bold text-emerald-700 text-sm">${drawerCash.toFixed(2)} ${currency}</span>
                </div>
            </div>
            ${amount > 0 ? `<p class="mt-2 text-3xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-md px-2 py-1">Payment of ${amount.toFixed(2)} ${currency} will increase drawer cash to <strong>${projectedDrawer.toFixed(2)} ${currency}</strong>.</p>` : ''}
        `;
    } else if (method.startsWith('bank_')) {
        const bankData = window.salesOrderBanks ? window.salesOrderBanks[method] : null;
        const bankName = bankData?.name || 'Selected Bank';
        const bankAcc = bankData?.account_number || '—';
        const bankBal = parseFloat(bankData?.balance || 0);
        html = `
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path></svg>
                    </span>
                    <div>
                        <span class="font-bold text-slate-800">${bankName}</span>
                        <p class="text-3xs text-slate-500">Account: <strong class="font-mono text-slate-700">${bankAcc}</strong></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-3xs text-slate-500 block uppercase">Bank Balance</span>
                    <span class="font-mono font-bold text-purple-700 text-sm">${bankBal.toFixed(2)} ${currency}</span>
                </div>
            </div>
        `;
    } else if (method === 'store_credit') {
        const appliedAmt = parseFloat(amountInput?.value || 0);
        const remainingCredit = Math.max(0, Math.round((currentWalletBalance - appliedAmt + Number.EPSILON) * 100) / 100);
        html = `
            <div class="space-y-1.5">
                <div class="flex items-center justify-between font-medium">
                    <span class="flex items-center gap-1.5 text-slate-800"><i class="fas fa-wallet text-purple-600"></i> Customer Wallet / Store Credit</span>
                    <span class="font-bold font-mono text-purple-700">Available: ${currentWalletBalance.toFixed(2)} ${currency}</span>
                </div>
                <div class="flex items-center justify-between text-3xs text-slate-600 border-t border-slate-200/70 pt-1">
                    <span>Applied to Due: <strong class="font-mono text-slate-800">${appliedAmt.toFixed(2)} ${currency}</strong></span>
                    <span>Remaining Credit: <strong class="font-mono text-slate-800">${remainingCredit.toFixed(2)} ${currency}</strong></span>
                </div>
                <p class="text-3xs text-purple-700 bg-purple-50 border border-purple-200 rounded px-2 py-0.5">
                    <i class="fas fa-info-circle mr-1"></i> Payment is capped to available customer credit. No physical cash required.
                </p>
            </div>
        `;
    } else if (['bkash', 'nagad', 'rocket', 'sslcommerz'].includes(method)) {
        const gatewayName = methodSelect.options[methodSelect.selectedIndex]?.text || method.toUpperCase();
        html = `
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    </span>
                    <div>
                        <span class="font-bold text-slate-800">${gatewayName}</span>
                        <p class="text-3xs text-slate-500">Configured via <strong>Settings &rarr; Local Payment Gateways</strong></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-3xs text-emerald-600 font-bold uppercase block bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Active Gateway</span>
                </div>
            </div>
        `;
    }

    contextCard.innerHTML = html;
    contextCard.style.display = html.trim() ? 'block' : 'none';
}

function handleMixedAmountChange() {
    const inputs = document.querySelectorAll('.mixed-amount-input');
    let total = 0;
    inputs.forEach(input => {
        const val = parseFloat(input.value || 0) || 0;
        if (val > 0) {
            total += val;
        }
    });
    total = Math.round(total * 100) / 100;

    // Check wallet limit
    const walletInput = document.getElementById('mixed_wallet_amount');
    if (walletInput) {
        const wVal = parseFloat(walletInput.value || 0) || 0;
        if (wVal > (currentWalletBalance + 0.005)) {
            walletInput.classList.add('border-rose-500', 'bg-rose-50');
        } else {
            walletInput.classList.remove('border-rose-500', 'bg-rose-50');
        }
    }

    const totalBadge = document.getElementById('mixedTenderTotalBadge');
    if (totalBadge) {
        totalBadge.textContent = total.toFixed(2) + ' ' + (window.storeCurrency || 'BDT');
    }

    const currency = window.storeCurrency || 'BDT';
    const selectedMode = document.querySelector('input[name="allocation_mode"]:checked')?.value || 'invoice_due';
    const targetDue = selectedMode === 'opening_due' ? currentOpeningDue : currentDueAmount;
    const diffBadge = document.getElementById('mixedDifferenceBadge');

    if (diffBadge) {
        const diff = Math.round((total - targetDue) * 100) / 100;
        if (Math.abs(diff) <= 0.005 && targetDue > 0) {
            diffBadge.className = 'text-3xs font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200';
            diffBadge.textContent = '✓ Exact Match';
        } else if (diff > 0.005) {
            diffBadge.className = 'text-3xs font-bold px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200';
            diffBadge.textContent = '+' + diff.toFixed(2) + ' Excess (FIFO)';
        } else if (diff < -0.005) {
            diffBadge.className = 'text-3xs font-bold px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200';
            diffBadge.textContent = diff.toFixed(2) + ' Short';
        } else {
            diffBadge.className = 'text-3xs font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200';
            diffBadge.textContent = '0.00 ' + currency;
        }
    }

    const mainAmountInput = document.getElementById('paymentAmount');
    if (mainAmountInput) {
        mainAmountInput.value = total > 0 ? total.toFixed(2) : '';
    }

    handlePaymentAmountChange();
}

function applyMaxWalletToMixed() {
    if (currentWalletBalance <= 0) {
        showToast('No wallet balance available for this customer!', 'warning', 3000);
        return;
    }
    const walletInput = document.getElementById('mixed_wallet_amount');
    if (!walletInput) return;

    const selectedMode = document.querySelector('input[name="allocation_mode"]:checked')?.value || 'invoice_due';
    const targetDue = selectedMode === 'opening_due' ? currentOpeningDue : soCustomerTotalDue;
    const maxUsable = Math.min(currentWalletBalance, targetDue);

    walletInput.value = maxUsable.toFixed(2);
    handleMixedAmountChange();
    showToast('Applied ' + maxUsable.toFixed(2) + ' ' + (window.storeCurrency || 'BDT') + ' from Customer Wallet', 'info', 2500);
}

function useWalletBalance() {
    if (currentWalletBalance <= 0) {
        showToast('No wallet balance available for this customer!', 'warning', 3000);
        return;
    }
    const walletToUse = Math.min(currentWalletBalance, currentDueAmount);
    document.getElementById('paymentAmount').value = walletToUse.toFixed(2);
    document.getElementById('paymentMethod').value = 'store_credit';
    handlePaymentAmountChange();
    handlePaymentMethodChange();
    showToast('Applied ' + walletToUse.toFixed(2) + ' ' + (window.storeCurrency || 'BDT') + ' from Customer Wallet', 'info', 2500);
}

function closePaymentModal() {
    const modal = document.getElementById('paymentModal');
    const form = document.getElementById('paymentForm');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
    if (form) form.reset();
}

function submitPayment(event) {
    event.preventDefault();

    const formData = new FormData(event.target);
    const orderId = formData.get('order_id');
    const customerId = currentCustomerId;
    const amount = parseFloat(formData.get('amount'));
    const paymentMethod = formData.get('payment_method');
    const selectedMode = formData.get('allocation_mode') || 'invoice_due';
    const settlementAdjustment = parseFloat(formData.get('settlement_adjustment') || 0) || 0;

    let mixedPayments = [];
    if (paymentMethod === 'mixed') {
        const inputs = document.querySelectorAll('.mixed-amount-input');
        inputs.forEach(inp => {
            const val = parseFloat(inp.value || 0) || 0;
            if (val > 0.005) {
                const meth = inp.getAttribute('data-method');
                const bId = inp.getAttribute('data-bank-id');
                let refVal = null;
                if (meth === 'bank') {
                    refVal = document.getElementById('mixed_bank_ref_' + bId)?.value || null;
                } else if (meth === 'cash' || meth === 'store_credit') {
                    refVal = null;
                } else {
                    refVal = document.getElementById('mixed_gateway_ref_' + meth)?.value || null;
                }

                mixedPayments.push({
                    method: meth,
                    bank_id: bId ? parseInt(bId, 10) : null,
                    amount: val,
                    reference: refVal ? refVal.trim() : null
                });
            }
        });

        if (mixedPayments.length === 0) {
            showToast('Please enter an amount for at least one payment channel in Mixed Payment!', 'error', 4000);
            return;
        }

        const walletPay = mixedPayments.find(p => p.method === 'store_credit');
        if (walletPay && walletPay.amount > (currentWalletBalance + 0.005)) {
            showToast('Customer wallet balance is insufficient (' + currentWalletBalance.toFixed(2) + ' available)!', 'error', 4000);
            return;
        }
    }

    if (!amount || amount <= 0) {
        showToast('Please enter a valid payment amount greater than 0!', 'error', 4000);
        return;
    }

    const maxAllowed = (selectedMode === 'opening_due') ? currentOpeningDue : soCustomerTotalDue;
    if (amount > (maxAllowed + 0.005)) {
        showToast('Payment amount cannot exceed maximum receivable (' + maxAllowed.toFixed(2) + ')!', 'error', 4000);
        return;
    }

    if (selectedMode === 'invoice_due' && settlementAdjustment > 0 && (amount + settlementAdjustment) > (currentDueAmount + 0.005)) {
        showToast('Payment amount + settlement adjustment cannot exceed invoice due amount (' + currentDueAmount.toFixed(2) + ')!', 'error', 4000);
        return;
    }

    if (paymentMethod === 'store_credit' && currentWalletBalance < amount) {
        showToast('Customer wallet balance is insufficient (' + currentWalletBalance.toFixed(2) + ' available)!', 'error', 4000);
        return;
    }

    const submitBtn = document.getElementById('paymentSubmitBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<svg class="animate-spin h-4 w-4 text-white mr-1.5 inline-block" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Processing...`;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    if (selectedMode === 'opening_due') {
        // Direct customer opening due payment
        const data = {
            amount: amount,
            payment_method: paymentMethod,
            reference_number: formData.get('reference_number') || null,
            note: formData.get('notes') || null,
            due_type: 'opening_due',
            settlement_adjustment: settlementAdjustment,
            payments: mixedPayments.length > 0 ? mixedPayments : null
        };

        fetch(`/customers/${customerId}/pay-due`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json().then(res => ({ status: response.status, body: res })))
        .then(({ status, body }) => {
            if (status >= 200 && status < 300 && (body.success !== false)) {
                showToast('Opening Due Payment recorded successfully!', 'success', 5000);
                closePaymentModal();
                setTimeout(() => window.location.reload(), 1200);
            } else {
                showToast(body.message || 'Payment failed', 'error', 5000);
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = `<i class="fas fa-check"></i> Record &amp; Apply Payment`;
                }
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Payment submission encountered an error', 'error', 5000);
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<i class="fas fa-check"></i> Record &amp; Apply Payment`;
            }
        });
    } else {
        // Standard sales order payment (settles this invoice 1st, then FIFO to other orders, then opening due)
        const data = {
            amount: amount,
            payment_method: paymentMethod,
            reference_number: formData.get('reference_number') || null,
            notes: formData.get('notes') || null,
            settlement_adjustment: settlementAdjustment,
            payments: mixedPayments.length > 0 ? mixedPayments : null
        };

        fetch(`/sales-orders/${orderId}/make-payment`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(data)
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => Promise.reject(err));
            }
            return response.json();
        })
        .then(result => {
            if (result.success !== false && !result.error) {
                const methodLabel = paymentMethod.replace('_', ' ').toUpperCase();
                let msg = result.message || ('Payment of ' + amount.toFixed(2) + ' ' + (window.storeCurrency || 'BDT') + ' via ' + methodLabel + ' recorded successfully!');
                if (settlementAdjustment > 0 && !result.message) {
                    msg += ' (৳ ' + settlementAdjustment.toFixed(2) + ' settled as Payment Difference)';
                }
                showToast(msg, 'success', 6000);

                const receiptUrl = result.data?.receipt_url || result.data?.order_receipt_url;
                if (receiptUrl) {
                    setTimeout(() => {
                        if (confirm('Payment recorded successfully! Would you like to view/print the payment receipt?')) {
                            window.open(receiptUrl, '_blank');
                        }
                        window.location.reload();
                    }, 500);
                } else {
                    closePaymentModal();
                    setTimeout(() => window.location.reload(), 1200);
                }
            } else {
                showToast('Payment Error: ' + (result.message || result.error || 'Payment failed'), 'error', 5000);
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = `<i class="fas fa-check"></i> Record &amp; Apply Payment`;
                }
            }
        })
        .catch(error => {
            showToast('Payment Error: ' + (error.message || error.error || 'An error occurred. Please try again.'), 'error', 5000);
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<i class="fas fa-check"></i> Record &amp; Apply Payment`;
            }
        });
    }
}

function showVoidModal() {
    const modal = document.getElementById('voidModal');
    if (modal) {
        modal.style.display = 'flex';
        modal.classList.remove('hidden');
    }
}

function hideVoidModal() {
    const modal = document.getElementById('voidModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
        const reasonInput = document.getElementById('void_reason');
        if (reasonInput) reasonInput.value = '';
    }
}

function showEmailModal() {
    const modal = document.getElementById('emailModal');
    if (modal) {
        modal.style.display = 'flex';
        modal.classList.remove('hidden');
    }
}

function hideEmailModal() {
    const modal = document.getElementById('emailModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
    }
}

const boScannedSerialsMap = {};

function openFulfillBackorderModal() {
    const modal = document.getElementById('fulfillBackorderModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
        checkAllBackorderStockInfo();
    }
}

function closeFulfillBackorderModal() {
    const modal = document.getElementById('fulfillBackorderModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
}

function handleBoScannerKey(event, itemId, maxQty) {
    if (event.key === 'Enter') {
        event.preventDefault();
        triggerBoManualAdd(itemId, maxQty);
    }
}

function triggerBoManualAdd(itemId, maxQty) {
    const inputEl = document.getElementById(`boScanInput_${itemId}`);
    if (!inputEl) return;
    const serial = inputEl.value.trim();
    if (!serial) return;
    
    addBoSerial(itemId, serial, maxQty);
    inputEl.value = '';
    inputEl.focus();
}

function addBoSerial(itemId, serial, maxQty) {
    if (!boScannedSerialsMap[itemId]) {
        boScannedSerialsMap[itemId] = new Set();
    }
    const set = boScannedSerialsMap[itemId];
    if (set.has(serial)) {
        showToast(`Serial "${serial}" is already scanned.`, 'warning', 3000);
        return;
    }
    if (set.size >= maxQty) {
        showToast(`Maximum backorder quantity reached (${maxQty}).`, 'warning', 3000);
        return;
    }
    set.add(serial);
    renderBoChips(itemId, maxQty);
}

function removeBoSerial(itemId, serial, maxQty) {
    if (boScannedSerialsMap[itemId]) {
        boScannedSerialsMap[itemId].delete(serial);
        renderBoChips(itemId, maxQty);
    }
}

function renderBoChips(itemId, maxQty) {
    const container = document.getElementById(`boChipsContainer_${itemId}`);
    const emptyPrompt = document.getElementById(`boEmptyPrompt_${itemId}`);
    const countLabel = document.getElementById(`boCountLabel_${itemId}`);
    const qtyInput = document.getElementById(`boDeliverQtyInput_${itemId}`);
    const hiddenInput = document.getElementById(`boSerialsInput_${itemId}`);
    if (!container) return;

    const set = boScannedSerialsMap[itemId] || new Set();
    const serials = Array.from(set);

    container.innerHTML = '';
    if (serials.length === 0) {
        if (emptyPrompt) {
            container.appendChild(emptyPrompt);
            emptyPrompt.classList.remove('hidden');
        }
    } else {
        serials.forEach(sn => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center px-2 py-0.5 rounded-lg text-3xs font-mono font-bold bg-slate-100 text-slate-800 border border-slate-300 gap-1';
            chip.innerHTML = `<span>${sn}</span>
                <button type="button" onclick="removeBoSerial(${itemId}, '${sn.replace(/'/g, "\\'")}', ${maxQty})" class="text-slate-400 hover:text-rose-600 transition-colors ml-0.5 cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>`;
            container.appendChild(chip);
        });
    }

    if (countLabel) countLabel.textContent = serials.length;
    if (qtyInput) qtyInput.value = serials.length;
    if (hiddenInput) hiddenInput.value = serials.join(', ');
}

function boAutoFillStockSerials(itemId, productId, warehouseId, maxQty) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    fetch(`{{ route('sales-orders.available-serials') }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken || '',
        },
        body: JSON.stringify({
            product_id: productId,
            warehouse_id: warehouseId,
            limit: maxQty,
        })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success || !data.data || !Array.isArray(data.data.serials)) {
            showToast('No serials available in stock for this product.', 'warning', 4000);
            return;
        }
        const availSerials = data.data.serials;
        if (availSerials.length === 0) {
            showToast('Stock has 0 available serials for this product.', 'warning', 4000);
            return;
        }

        boScannedSerialsMap[itemId] = new Set();
        availSerials.slice(0, maxQty).forEach(sn => {
            boScannedSerialsMap[itemId].add(sn);
        });
        renderBoChips(itemId, maxQty);
        showToast(`Auto-filled ${boScannedSerialsMap[itemId].size} serials from stock.`, 'success', 3000);
    })
    .catch(err => {
        console.error('Failed to auto-fill serials:', err);
        showToast('Error fetching available serials from warehouse.', 'error', 4000);
    });
}

function checkAllBackorderStockInfo() {
    const warehouseId = {{ $salesOrder->warehouse_id ?? 1 }};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    @foreach($salesOrder->items as $boItem)
        @if(($boItem->backorder_quantity ?? 0) > 0 && ($boItem->product?->has_serial_tracking ?? false))
        fetch(`{{ route('sales-orders.available-serials') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify({
                product_id: {{ $boItem->product_id }},
                warehouse_id: warehouseId,
                limit: 1000,
            })
        })
        .then(r => r.json())
        .then(res => {
            const el = document.getElementById('boStockInfo_{{ $boItem->id }}');
            if (el) {
                const count = res?.data?.serials?.length || 0;
                el.innerHTML = `Warehouse stock: <strong class="font-mono text-emerald-700 font-bold">${count} serials</strong> available`;
            }
        })
        .catch(() => {});
        @endif
    @endforeach
}

function toggleOrderInformation() {
    const body = document.getElementById('orderInfoBody');
    const chevron = document.getElementById('orderInfoChevron');
    const label = document.getElementById('orderInfoToggleLabel');
    if (!body) return;

    const isHidden = body.classList.contains('hidden');
    if (isHidden) {
        body.classList.remove('hidden');
        if (chevron) {
            chevron.classList.add('rotate-180');
        }
        if (label) {
            label.textContent = 'Hide details';
        }
    } else {
        body.classList.add('hidden');
        if (chevron) {
            chevron.classList.remove('rotate-180');
        }
        if (label) {
            label.textContent = 'Show details';
        }
    }
}

// Close modals on outside click
document.getElementById('fulfillBackorderModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeFulfillBackorderModal();
});
document.getElementById('voidModal')?.addEventListener('click', function(e) {
    if (e.target === this) hideVoidModal();
});

document.getElementById('emailModal')?.addEventListener('click', function(e) {
    if (e.target === this) hideEmailModal();
});
document.getElementById('paymentModal')?.addEventListener('click', function(e) {
    if (e.target === this) closePaymentModal();
});

// Show session messages as toasts
@if(session('success'))
    showToast('{{ session('success') }}', 'success', 5000);
@endif

@if(session('error'))
    showToast('{{ session('error') }}', 'error', 5000);
@endif

@if(session('warning'))
    showToast('{{ session('warning') }}', 'warning', 5000);
@endif

@if(session('info'))
    showToast('{{ session('info') }}', 'info', 5000);
@endif
</script>

@if($salesOrder->customer && $salesOrder->customer->id)
    @include('customers.partials._due-payment-scripts', ['customer' => $salesOrder->customer])
@endif
@endsection

