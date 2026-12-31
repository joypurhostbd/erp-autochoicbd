@extends('layouts.app')

@section('title', 'Customer Details — ' . $customer->name)

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl bg-orange-50 text-orange-600 border border-orange-100 flex items-center justify-center shrink-0 shadow-2xs font-bold text-lg">
                <i class="fas fa-user"></i>
            </div>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">{{ $customer->name }}</h1>
                    @if($customer->customer_group)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold
                            @if($customer->customer_group === 'vip') bg-purple-50 text-purple-800 border border-purple-200
                            @elseif($customer->customer_group === 'wholesale') bg-blue-50 text-blue-800 border border-blue-200
                            @else bg-slate-100 text-slate-800 border border-slate-200
                            @endif">
                            {{ ucfirst($customer->customer_group) }}
                        </span>
                    @endif
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold border
                        {{ $customer->is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' }}">
                        <i class="fas {{ $customer->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1 text-3xs"></i>
                        {{ $customer->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1 flex items-center gap-2 flex-wrap">
                    <span><strong class="text-slate-600">ID:</strong> #{{ $customer->id }}</span>
                    @if($customer->phone)
                        <span>•</span>
                        <a href="tel:{{ $customer->phone }}" class="text-slate-700 hover:text-orange-600 transition-colors flex items-center gap-1">
                            <i class="fas fa-phone text-3xs text-slate-400"></i>{{ $customer->phone }}
                        </a>
                    @endif
                    @if($customer->email)
                        <span>•</span>
                        <a href="mailto:{{ $customer->email }}" class="text-slate-700 hover:text-orange-600 transition-colors flex items-center gap-1">
                            <i class="fas fa-envelope text-3xs text-slate-400"></i>{{ $customer->email }}
                        </a>
                    @endif
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
            @php
                $headerTotalDue = (float) ($calcTotalDue ?? ($financialSummary['total_due'] ?? 0));
            @endphp
            @if($headerTotalDue > 0 && auth()->user()?->hasPermission('customers.edit'))
            <button type="button" onclick="openDueAmountPaymentModal('smart_all')" 
                class="inline-flex flex-shrink-0 items-center justify-center rounded-xl bg-orange-600 px-4 py-2 text-xs sm:text-sm font-bold text-white shadow-sm hover:bg-orange-700 transition-colors whitespace-nowrap cursor-pointer"
                title="Collect due payment: settles unpaid invoices & opening balance">
                <i class="fas fa-hand-holding-dollar mr-2 text-base"></i>
                Collect Due ({{ number_format($headerTotalDue, 2) }} {{ $storeCurrency ?? 'BDT' }})
            </button>
            @endif
            <a href="{{ route('customers.edit', $customer->id) }}" class="inline-flex items-center px-3.5 py-2 border border-slate-200 rounded-xl shadow-2xs text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors">
                <i class="fas fa-edit mr-1.5 text-slate-500"></i> Edit
            </a>
            <a href="{{ route('customers.loyalty-history', $customer->id) }}" class="inline-flex items-center px-3.5 py-2 border border-purple-200 rounded-xl shadow-2xs text-xs font-semibold text-purple-800 bg-purple-50 hover:bg-purple-100 transition-colors">
                <i class="fas fa-star mr-1.5 text-purple-600"></i> Loyalty History
            </a>
            <a href="{{ route('customers.index') }}" class="inline-flex items-center px-3.5 py-2 border border-slate-200 rounded-xl shadow-2xs text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors">
                <i class="fas fa-arrow-left mr-1.5 text-slate-500"></i> Back to Customers
            </a>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3.5 rounded-xl shadow-2xs flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2.5">
                <i class="fas fa-check-circle text-emerald-600 text-base"></i>
                <div>
                    <p class="text-xs sm:text-sm font-semibold">{{ session('success') }}</p>
                    @if(session('receipt_data'))
                        <p class="text-2xs text-emerald-700 mt-0.5">
                            Collected: <strong>{{ number_format(session('receipt_data')['amount'] ?? 0, 2) }} BDT</strong> &bull; Receipt #{{ session('receipt_data')['receipt_number'] ?? '' }}
                        </p>
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-2">
                @if(session('receipt_url'))
                    <a href="{{ session('receipt_url') }}" target="_blank" class="inline-flex items-center px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-lg shadow-xs transition-colors">
                        <i class="fas fa-print mr-1.5"></i> Print Money Receipt
                    </a>
                @endif
                <button onclick="document.getElementById('alert-success').remove()" class="text-emerald-600 hover:text-emerald-800 p-1">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-xl shadow-2xs flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <i class="fas fa-exclamation-circle text-rose-600 text-base"></i>
                <p class="text-xs sm:text-sm font-medium">{{ session('error') }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').remove()" class="text-rose-600 hover:text-rose-800 p-1">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    <!-- Tabs Navigation (Flat ERP Style) -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-1.5 overflow-x-auto">
        <nav class="flex items-center gap-1.5 min-w-max" id="customerTabs">
            <button type="button" onclick="switchTab('overview')" data-tab="overview"
                class="tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors bg-slate-900 text-white shadow-2xs cursor-pointer">
                <i class="fas fa-info-circle text-xs"></i> Overview
            </button>
            <button type="button" onclick="switchTab('ledger')" data-tab="ledger"
                class="tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">
                <i class="fas fa-book text-xs"></i> Financial Ledger
            </button>
            <button type="button" onclick="switchTab('orders')" data-tab="orders"
                class="tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">
                <i class="fas fa-shopping-cart text-xs"></i> Sales Orders
            </button>
            <button type="button" onclick="switchTab('payments')" data-tab="payments"
                class="tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">
                <i class="fas fa-money-bill-wave text-xs"></i> Payment Settlements
            </button>
            <button type="button" onclick="switchTab('returns')" data-tab="returns"
                class="tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">
                <i class="fas fa-undo text-xs"></i> Returns &amp; Refunds
            </button>
            <button type="button" onclick="switchTab('communication')" data-tab="communication"
                class="tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer">
                <i class="fas fa-comments text-xs"></i> Communications &amp; Logs
            </button>
        </nav>
    </div>

    <!-- Tab Contents -->
    <div id="tab-overview" class="tab-content">
        @include('customers.partials.overview')
    </div>

    <div id="tab-ledger" class="tab-content hidden" data-url="{{ route('customers.ledger', $customer->id) }}">
        <div class="flex items-center justify-center py-16 text-slate-400">
            <i class="fas fa-spinner fa-spin text-2xl mr-2"></i> Loading ledger records...
        </div>
    </div>

    <div id="tab-orders" class="tab-content hidden">
        @include('customers.partials.orders')
    </div>

    <div id="tab-payments" class="tab-content hidden">
        @include('customers.partials.payments')
    </div>

    <div id="tab-returns" class="tab-content hidden">
        @include('customers.partials.returns')
    </div>

    <div id="tab-communication" class="tab-content hidden">
        @include('customers.partials.communication')
    </div>
</div>

<!-- Toast Notification Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-[10000] flex flex-col space-y-2 max-w-md pointer-events-none"></div>

<script>
function switchTab(tabName) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('bg-slate-900', 'text-white', 'shadow-2xs');
        btn.classList.add('text-slate-600', 'hover:bg-slate-100', 'hover:text-slate-900');
    });

    const activeBtn = document.querySelector(`[data-tab="${tabName}"]`);
    if (activeBtn) {
        activeBtn.classList.remove('text-slate-600', 'hover:bg-slate-100', 'hover:text-slate-900');
        activeBtn.classList.add('bg-slate-900', 'text-white', 'shadow-2xs');
    }

    const tabContent = document.getElementById('tab-' + tabName);
    if (tabContent) {
        tabContent.classList.remove('hidden');
        if (tabContent.dataset.url && !tabContent.dataset.loaded) {
            fetch(tabContent.dataset.url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.text())
            .then(html => {
                tabContent.innerHTML = html;
                tabContent.dataset.loaded = 'true';
            })
            .catch(err => {
                tabContent.innerHTML = '<div class="p-6 text-center text-rose-600 text-xs">Failed to load content. Please try again.</div>';
            });
        }
    }
}
</script>
@endsection
