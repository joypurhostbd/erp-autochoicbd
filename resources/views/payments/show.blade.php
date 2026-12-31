@extends('layouts.app')

@section('title', 'Payment Details - ' . $payment_number)

@section('content')
<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 pb-4 border-b border-gray-200 gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('payments.index') }}" class="w-10 h-10 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl flex items-center justify-center transition">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div>
                    <div class="flex items-center space-x-2.5">
                        <h1 class="text-2xl font-black text-gray-900 font-mono">{{ $payment_number }}</h1>
                        @if($transaction_type === 'customer')
                            <span class="px-2.5 py-0.5 text-xs font-bold bg-emerald-100 text-emerald-800 rounded-full border border-emerald-200">
                                <i class="fas fa-arrow-down-left mr-1"></i> Customer Inflow
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 text-xs font-bold bg-rose-100 text-rose-800 rounded-full border border-rose-200">
                                <i class="fas fa-arrow-up-right mr-1"></i> Supplier Outflow
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">Payment transaction log & detailed audit records</p>
                </div>
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('payments.receipt', $id) }}" 
               target="_blank"
               class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-xl shadow-sm text-xs font-bold text-gray-700 hover:bg-gray-50 transition">
                <i class="fas fa-print mr-1.5 text-gray-500"></i> Print Voucher
            </a>
            <a href="{{ route('payments.index') }}" 
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl shadow-sm text-xs font-bold transition">
                <i class="fas fa-list mr-1.5"></i> All Transactions
            </a>
        </div>
    </div>

    <!-- Main Grid Content -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Payment Information & Highlights (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Payment Core Summary Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100">
                    <h2 class="text-base font-bold text-gray-900 flex items-center">
                        <i class="fas fa-receipt text-emerald-600 mr-2"></i> Payment Information
                    </h2>
                    @php
                        $statusBadge = match($status) {
                            'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'pending', 'processing' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'failed', 'cancelled' => 'bg-rose-100 text-rose-800 border-rose-200',
                            default => 'bg-gray-100 text-gray-800 border-gray-200',
                        };
                    @endphp
                    <span class="px-3 py-1 text-xs font-bold rounded-full border {{ $statusBadge }}">
                        {{ ucfirst($status) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-100">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">Transaction Amount</span>
                        <div class="text-3xl font-black {{ $transaction_type === 'customer' ? 'text-emerald-700' : 'text-rose-700' }} mt-1">
                            ৳ {{ number_format($amount, 2) }}
                        </div>
                        <span class="text-[11px] text-gray-500 font-medium mt-1 block">
                            {{ $transaction_type === 'customer' ? 'Received from Customer' : 'Paid to Supplier' }}
                        </span>
                    </div>

                    <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-100">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">Payment Channel</span>
                        <div class="text-lg font-bold text-gray-900 mt-1 capitalize flex items-center">
                            <i class="fas fa-credit-card mr-2 text-emerald-600"></i>
                            {{ str_replace('_', ' ', $payment_method) }}
                        </div>
                        @if($bank_name)
                            <span class="text-xs text-indigo-700 font-semibold block mt-0.5">Bank: {{ $bank_name }}</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6 text-sm">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 block">Payment Number</span>
                        <span class="font-mono font-bold text-gray-900">{{ $payment_number }}</span>
                    </div>

                    <div>
                        <span class="text-xs font-semibold text-gray-500 block">Payment Date & Time</span>
                        <span class="font-semibold text-gray-900">
                            {{ $paid_at ? \Carbon\Carbon::parse($paid_at)->format('F d, Y - h:i A') : 'N/A' }}
                        </span>
                    </div>

                    <div>
                        <span class="text-xs font-semibold text-gray-500 block">Transaction ID / Reference</span>
                        <span class="font-mono text-gray-800 bg-gray-100 px-2 py-0.5 rounded text-xs border border-gray-200">
                            {{ $transaction_id ?? $reference_number ?? 'N/A' }}
                        </span>
                    </div>

                    <div>
                        <span class="text-xs font-semibold text-gray-500 block">Warehouse</span>
                        <span class="font-semibold text-gray-900">{{ $warehouse_name ?? 'Default' }}</span>
                    </div>
                </div>

                @if($notes)
                <div class="mt-6 pt-4 border-t border-gray-100">
                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-1">Notes / Remarks</span>
                    <p class="text-xs text-gray-700 bg-amber-50/60 p-3 rounded-xl border border-amber-200/60">
                        {{ $notes }}
                    </p>
                </div>
                @endif
            </div>

            <!-- Ordered Items / Invoice Summary if available -->
            @if($items && count($items) > 0)
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                    <h3 class="text-sm font-bold text-gray-900 flex items-center">
                        <i class="fas fa-boxes-stacked text-emerald-600 mr-2"></i> Associated Order Items
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-5 py-3 font-bold text-gray-600 uppercase">Item</th>
                                <th class="px-5 py-3 font-bold text-gray-600 uppercase text-center">Qty</th>
                                <th class="px-5 py-3 font-bold text-gray-600 uppercase text-right">Unit Price</th>
                                <th class="px-5 py-3 font-bold text-gray-600 uppercase text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($items as $item)
                            <tr>
                                <td class="px-5 py-3 font-medium text-gray-900">
                                    {{ $item->product->name ?? 'Product' }}
                                    @if(isset($item->product->sku))
                                        <span class="text-[10px] text-gray-400 block font-mono">SKU: {{ $item->product->sku }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-center text-gray-700 font-semibold">{{ $item->quantity }}</td>
                                <td class="px-5 py-3 text-right text-gray-700">৳ {{ number_format($item->unit_price ?? 0, 2) }}</td>
                                <td class="px-5 py-3 text-right font-bold text-gray-900">৳ {{ number_format($item->total_amount ?? ($item->quantity * ($item->unit_price ?? 0)), 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>

        <!-- Right: Party Information & Order Financials (1 Col) -->
        <div class="space-y-6">
            <!-- Party Profile Card (Customer / Supplier) -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center space-x-3 pb-4 mb-4 border-b border-gray-100">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white {{ $transaction_type === 'customer' ? 'bg-emerald-600' : 'bg-rose-600' }}">
                        <i class="{{ $transaction_type === 'customer' ? 'fas fa-user' : 'fas fa-building' }}"></i>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">{{ $party_type }} Information</span>
                        <h3 class="text-sm font-bold text-gray-900">{{ $party_name }}</h3>
                    </div>
                </div>

                <div class="space-y-3 text-xs">
                    @if($party_phone)
                    <div class="flex items-center text-gray-600">
                        <i class="fas fa-phone w-5 text-gray-400"></i>
                        <span class="font-mono">{{ $party_phone }}</span>
                    </div>
                    @endif

                    @if($party_email)
                    <div class="flex items-center text-gray-600">
                        <i class="fas fa-envelope w-5 text-gray-400"></i>
                        <span>{{ $party_email }}</span>
                    </div>
                    @endif

                    @if($party_address)
                    <div class="flex items-start text-gray-600">
                        <i class="fas fa-location-dot w-5 text-gray-400 mt-0.5"></i>
                        <span>{{ $party_address }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Order Financial Breakdown Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-bold text-gray-900 pb-3 mb-3 border-b border-gray-100 flex items-center justify-between">
                    <span><i class="fas fa-file-invoice text-emerald-600 mr-2"></i> Order Link</span>
                    @if($order_url)
                        <a href="{{ $order_url }}" class="text-xs text-indigo-600 hover:underline font-bold">
                            View Order <i class="fas fa-external-link-alt text-[10px]"></i>
                        </a>
                    @endif
                </h3>

                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-gray-50">
                        <span class="text-gray-500">Order Number:</span>
                        <span class="font-bold font-mono text-gray-900">{{ $order_number ?? 'Direct' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-gray-50">
                        <span class="text-gray-500">Order Total:</span>
                        <span class="font-bold text-gray-900">৳ {{ number_format($order_total, 2) }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-gray-50">
                        <span class="text-gray-500">Total Paid Amount:</span>
                        <span class="font-bold text-emerald-700">৳ {{ number_format($order_paid, 2) }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-gray-500">Remaining Due:</span>
                        <span class="font-bold {{ $order_due > 0 ? 'text-rose-700' : 'text-gray-700' }}">৳ {{ number_format($order_due, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
