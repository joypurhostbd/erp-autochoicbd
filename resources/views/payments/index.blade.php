@extends('layouts.app')

@section('title', 'Payment & Transaction Hub')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 pb-4 border-b border-gray-200">
        <div>
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-tr from-emerald-600 to-teal-500 rounded-xl flex items-center justify-center shadow-lg text-white">
                    <i class="fas fa-money-bill-transfer text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight flex items-center">
                        Payment & Transaction Hub
                        <span class="ml-3 px-3 py-0.5 text-xs font-semibold bg-emerald-100 text-emerald-800 rounded-full border border-emerald-200">
                            A to Z History
                        </span>
                    </h1>
                    <p class="text-sm text-gray-500 mt-0.5">Comprehensive real-time customer and supplier payment transaction history, reconciliation & logs</p>
                </div>
            </div>
        </div>

        <div class="mt-4 md:mt-0 flex flex-wrap items-center gap-2">
            <a href="{{ route('payments.export', request()->query()) }}" 
               class="inline-flex items-center px-4 py-2.5 bg-white border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 hover:bg-gray-50 hover:text-emerald-600 transition duration-150">
                <i class="fas fa-file-csv mr-2 text-emerald-600"></i> Export CSV
            </a>
            <button onclick="window.print()" 
                    class="inline-flex items-center px-4 py-2.5 bg-white border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 hover:bg-gray-50 transition duration-150">
                <i class="fas fa-print mr-2 text-gray-500"></i> Print List
            </button>
            <a href="{{ route('payments.index') }}" 
               class="inline-flex items-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 border border-transparent rounded-xl shadow-sm text-sm font-semibold text-white transition duration-150">
                <i class="fas fa-sync-alt mr-2"></i> Refresh
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-xl shadow-sm flex items-center justify-between">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-emerald-500 text-xl mr-3"></i>
                <p class="font-medium text-sm">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-emerald-600 hover:text-emerald-900">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-rose-50 border-l-4 border-rose-500 text-rose-800 p-4 rounded-xl shadow-sm flex items-center justify-between">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-rose-500 text-xl mr-3"></i>
                <p class="font-medium text-sm">{{ session('error') }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').remove()" class="text-rose-600 hover:text-rose-900">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Financial KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Inflow / Customer Received -->
        <div class="relative overflow-hidden bg-gradient-to-br from-emerald-500 to-teal-700 rounded-2xl p-5 text-white shadow-lg shadow-emerald-500/10">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-100 mb-1 flex items-center">
                        <i class="fas fa-arrow-down-left mr-1.5"></i> Total Received (Inflow)
                    </p>
                    <h3 class="text-2xl font-black tracking-tight">৳ {{ number_format($summary['total_inflow'], 2) }}</h3>
                    <p class="text-xs text-emerald-100 mt-2 flex items-center">
                        <span class="bg-white/20 px-2 py-0.5 rounded-full font-medium mr-1.5">{{ $summary['customer_count'] }} transactions</span>
                        Customer collections
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/15 rounded-2xl flex items-center justify-center backdrop-blur-md">
                    <i class="fas fa-hand-holding-dollar text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Outflow / Supplier Paid -->
        <div class="relative overflow-hidden bg-gradient-to-br from-rose-500 to-red-700 rounded-2xl p-5 text-white shadow-lg shadow-rose-500/10">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-rose-100 mb-1 flex items-center">
                        <i class="fas fa-arrow-up-right mr-1.5"></i> Total Paid (Outflow)
                    </p>
                    <h3 class="text-2xl font-black tracking-tight">৳ {{ number_format($summary['total_outflow'], 2) }}</h3>
                    <p class="text-xs text-rose-100 mt-2 flex items-center">
                        <span class="bg-white/20 px-2 py-0.5 rounded-full font-medium mr-1.5">{{ $summary['supplier_count'] }} transactions</span>
                        Supplier payments
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/15 rounded-2xl flex items-center justify-center backdrop-blur-md">
                    <i class="fas fa-receipt text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Net Payment Flow -->
        <div class="relative overflow-hidden bg-gradient-to-br from-indigo-600 to-blue-700 rounded-2xl p-5 text-white shadow-lg shadow-indigo-500/10">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-100 mb-1 flex items-center">
                        <i class="fas fa-scale-balanced mr-1.5"></i> Net Payment Flow
                    </p>
                    <h3 class="text-2xl font-black tracking-tight {{ $summary['net_cash_flow'] >= 0 ? '' : 'text-amber-200' }}">
                        ৳ {{ number_format($summary['net_cash_flow'], 2) }}
                    </h3>
                    <p class="text-xs text-indigo-100 mt-2 flex items-center">
                        <span class="bg-white/20 px-2 py-0.5 rounded-full font-medium mr-1.5">{{ $summary['completed_count'] }} Completed</span>
                        @if($summary['pending_count'] > 0)
                            <span class="bg-amber-400/30 text-amber-200 px-1.5 py-0.5 rounded-full font-semibold">{{ $summary['pending_count'] }} Pending</span>
                        @endif
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/15 rounded-2xl flex items-center justify-center backdrop-blur-md">
                    <i class="fas fa-wallet text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Today's Transactions Overview -->
        <div class="relative overflow-hidden bg-gradient-to-br from-purple-600 to-violet-800 rounded-2xl p-5 text-white shadow-lg shadow-purple-500/10">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-purple-100 mb-1 flex items-center">
                        <i class="fas fa-calendar-day mr-1.5"></i> Today's Activity
                    </p>
                    <div class="flex items-baseline space-x-2">
                        <span class="text-xs text-purple-200">In:</span>
                        <span class="text-sm font-bold text-emerald-300">৳{{ number_format($summary['today_inflow'], 2) }}</span>
                    </div>
                    <div class="flex items-baseline space-x-2 mt-0.5">
                        <span class="text-xs text-purple-200">Out:</span>
                        <span class="text-sm font-bold text-rose-300">৳{{ number_format($summary['today_outflow'], 2) }}</span>
                    </div>
                    <p class="text-xs text-purple-200 mt-1.5">
                        {{ $summary['today_transactions_count'] }} activity log(s) today
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/15 rounded-2xl flex items-center justify-center backdrop-blur-md">
                    <i class="fas fa-chart-line text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Method Breakdown Pills -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 mb-6">
        <div class="flex items-center justify-between mb-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 flex items-center">
                <i class="fas fa-pie-chart mr-1.5 text-emerald-600"></i> Payment Channel Distribution
            </h4>
            <span class="text-xs text-gray-400">Total <strong>{{ $summary['total_count'] }}</strong> transactions</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
            <!-- Cash -->
            <div class="bg-emerald-50/70 border border-emerald-100 rounded-xl p-3 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-emerald-800 flex items-center">
                        <i class="fas fa-money-bill mr-1.5 text-emerald-600"></i> Cash
                    </span>
                    <p class="text-sm font-bold text-gray-900 mt-1">৳ {{ number_format($summary['method_breakdown']['cash']['amount'], 2) }}</p>
                    <span class="text-[11px] text-emerald-700 font-medium">{{ $summary['method_breakdown']['cash']['count'] }} txns</span>
                </div>
            </div>

            <!-- Card -->
            <div class="bg-blue-50/70 border border-blue-100 rounded-xl p-3 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-blue-800 flex items-center">
                        <i class="fas fa-credit-card mr-1.5 text-blue-600"></i> Card / POS
                    </span>
                    <p class="text-sm font-bold text-gray-900 mt-1">৳ {{ number_format($summary['method_breakdown']['card']['amount'], 2) }}</p>
                    <span class="text-[11px] text-blue-700 font-medium">{{ $summary['method_breakdown']['card']['count'] }} txns</span>
                </div>
            </div>

            <!-- Mobile Banking -->
            <div class="bg-purple-50/70 border border-purple-100 rounded-xl p-3 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-purple-800 flex items-center">
                        <i class="fas fa-mobile-screen-button mr-1.5 text-purple-600"></i> Mobile Banking
                    </span>
                    <p class="text-sm font-bold text-gray-900 mt-1">৳ {{ number_format($summary['method_breakdown']['mobile']['amount'], 2) }}</p>
                    <span class="text-[11px] text-purple-700 font-medium">bKash/Nagad/Rocket ({{ $summary['method_breakdown']['mobile']['count'] }})</span>
                </div>
            </div>

            <!-- Bank Transfer -->
            <div class="bg-indigo-50/70 border border-indigo-100 rounded-xl p-3 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-indigo-800 flex items-center">
                        <i class="fas fa-building-columns mr-1.5 text-indigo-600"></i> Bank Transfer
                    </span>
                    <p class="text-sm font-bold text-gray-900 mt-1">৳ {{ number_format($summary['method_breakdown']['bank']['amount'], 2) }}</p>
                    <span class="text-[11px] text-indigo-700 font-medium">{{ $summary['method_breakdown']['bank']['count'] }} txns</span>
                </div>
            </div>

            <!-- Online Gateways -->
            <div class="bg-amber-50/70 border border-amber-100 rounded-xl p-3 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-amber-800 flex items-center">
                        <i class="fas fa-globe mr-1.5 text-amber-600"></i> Online Gateway
                    </span>
                    <p class="text-sm font-bold text-gray-900 mt-1">৳ {{ number_format($summary['method_breakdown']['online']['amount'], 2) }}</p>
                    <span class="text-[11px] text-amber-700 font-medium">{{ $summary['method_breakdown']['online']['count'] }} txns</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 mb-6">
        <!-- Tab Navigation for Transaction Scope -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100 mb-5">
            <div class="inline-flex p-1 bg-gray-100 rounded-xl">
                <a href="{{ route('payments.index', array_merge(request()->except('party_type', 'page'), ['party_type' => 'all'])) }}"
                   class="px-4 py-2 text-xs sm:text-sm font-bold rounded-lg transition {{ ($filter->partyType === 'all') ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                    <i class="fas fa-layer-group mr-1.5 text-emerald-600"></i> All Transactions
                    <span class="ml-1.5 px-2 py-0.5 text-[10px] rounded-full {{ ($filter->partyType === 'all') ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' }}">
                        {{ $summary['total_count'] }}
                    </span>
                </a>
                <a href="{{ route('payments.index', array_merge(request()->except('party_type', 'page'), ['party_type' => 'customer'])) }}"
                   class="px-4 py-2 text-xs sm:text-sm font-bold rounded-lg transition {{ ($filter->partyType === 'customer') ? 'bg-white text-emerald-700 shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                    <i class="fas fa-arrow-down-left mr-1.5 text-emerald-600"></i> Customer Inflows
                    <span class="ml-1.5 px-2 py-0.5 text-[10px] rounded-full {{ ($filter->partyType === 'customer') ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' }}">
                        {{ $summary['customer_count'] }}
                    </span>
                </a>
                <a href="{{ route('payments.index', array_merge(request()->except('party_type', 'page'), ['party_type' => 'supplier'])) }}"
                   class="px-4 py-2 text-xs sm:text-sm font-bold rounded-lg transition {{ ($filter->partyType === 'supplier') ? 'bg-white text-rose-700 shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                    <i class="fas fa-arrow-up-right mr-1.5 text-rose-600"></i> Supplier Outflows
                    <span class="ml-1.5 px-2 py-0.5 text-[10px] rounded-full {{ ($filter->partyType === 'supplier') ? 'bg-rose-100 text-rose-800' : 'bg-gray-200 text-gray-700' }}">
                        {{ $summary['supplier_count'] }}
                    </span>
                </a>
            </div>

            <!-- Quick Date Presets -->
            <div class="flex items-center space-x-1 text-xs">
                <span class="text-gray-400 mr-1 hidden sm:inline">Quick Dates:</span>
                <a href="{{ route('payments.index', array_merge(request()->except('date_from', 'date_to', 'page'), ['date_from' => date('Y-m-d'), 'date_to' => date('Y-m-d')])) }}"
                   class="px-2.5 py-1 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-600 {{ request('date_from') === date('Y-m-d') && request('date_to') === date('Y-m-d') ? 'bg-emerald-50 border-emerald-300 text-emerald-800 font-bold' : '' }}">
                    Today
                </a>
                <a href="{{ route('payments.index', array_merge(request()->except('date_from', 'date_to', 'page'), ['date_from' => date('Y-m-01'), 'date_to' => date('Y-m-t')])) }}"
                   class="px-2.5 py-1 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-600 {{ request('date_from') === date('Y-m-01') ? 'bg-emerald-50 border-emerald-300 text-emerald-800 font-bold' : '' }}">
                    This Month
                </a>
                <a href="{{ route('payments.index', array_merge(request()->except('date_from', 'date_to', 'page'))) }}"
                   class="px-2.5 py-1 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-600 {{ !request('date_from') && !request('date_to') ? 'bg-gray-100 font-bold' : '' }}">
                    All Time
                </a>
            </div>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('payments.index') }}" class="space-y-4">
            <input type="hidden" name="party_type" value="{{ $filter->partyType }}">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <!-- Search Input -->
                <div class="lg:col-span-2">
                    <label for="search" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-search mr-1 text-emerald-600"></i> Search Transaction
                    </label>
                    <div class="relative rounded-xl shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-magnifying-glass"></i>
                        </div>
                        <input type="text" 
                               name="search" 
                               id="search" 
                               value="{{ request('search') }}" 
                               placeholder="Payment #, Order #, Party name, phone, trx id..." 
                               class="block w-full pl-10 pr-10 py-2.5 text-sm rounded-xl border border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 transition duration-150">
                        @if(request('search'))
                            <a href="{{ route('payments.index', request()->except('search', 'page')) }}" 
                               class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                                <i class="fas fa-times-circle"></i>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Payment Method Filter -->
                <div>
                    <label for="payment_method" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-credit-card mr-1 text-emerald-600"></i> Method
                    </label>
                    <select name="payment_method" id="payment_method" 
                            class="block w-full py-2.5 px-3 text-sm rounded-xl border border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 transition duration-150">
                        <option value="">All Payment Methods</option>
                        @foreach($paymentMethods as $val => $label)
                            <option value="{{ $val }}" {{ request('payment_method') === $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Filter -->
                <div>
                    <label for="status" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-circle-check mr-1 text-emerald-600"></i> Status
                    </label>
                    <select name="status" id="status" 
                            class="block w-full py-2.5 px-3 text-sm rounded-xl border border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 transition duration-150">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $stKey => $stLabel)
                            <option value="{{ $stKey }}" {{ request('status') === $stKey ? 'selected' : '' }}>
                                {{ $stLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Date Range -->
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="date_from" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                            From
                        </label>
                        <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" 
                               class="block w-full py-2.5 px-2 text-xs rounded-xl border border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 transition duration-150">
                    </div>
                    <div>
                        <label for="date_to" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                            To
                        </label>
                        <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" 
                               class="block w-full py-2.5 px-2 text-xs rounded-xl border border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 transition duration-150">
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                <div class="flex items-center space-x-2 text-xs text-gray-500">
                    @if(request()->hasAny(['search', 'payment_method', 'status', 'date_from', 'date_to', 'party_type']))
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <i class="fas fa-filter mr-1"></i> Active Filters Applied
                        </span>
                    @endif
                </div>

                <div class="flex items-center space-x-2">
                    <a href="{{ route('payments.index') }}" 
                       class="px-4 py-2 border border-gray-300 text-xs font-semibold text-gray-700 rounded-xl hover:bg-gray-50 transition duration-150">
                        <i class="fas fa-rotate-left mr-1"></i> Reset
                    </a>
                    <button type="submit" 
                            class="px-5 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-xs font-bold text-white rounded-xl shadow-sm transition duration-150">
                        <i class="fas fa-filter mr-1"></i> Apply Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Payment Transactions Table Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center">
                    <i class="fas fa-list-check text-emerald-600 mr-2"></i> Payment Records List
                    <span class="ml-2.5 px-2.5 py-0.5 text-xs font-bold bg-gray-200 text-gray-800 rounded-full">
                        {{ $transactions->total() }} Records
                    </span>
                </h3>
            </div>
            <div class="text-xs text-gray-500">
                Showing {{ $transactions->firstItem() ?? 0 }} to {{ $transactions->lastItem() ?? 0 }} of {{ $transactions->total() }} results
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Flow / Type
                        </th>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Payment #
                        </th>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Order / PO #
                        </th>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Party (Customer / Supplier)
                        </th>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Channel / Method
                        </th>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider text-right">
                            Amount (BDT)
                        </th>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Trx / Ref ID
                        </th>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider text-center">
                            Status
                        </th>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Date & Time
                        </th>
                        <th scope="col" class="px-5 py-3.5 text-xs font-bold text-gray-600 uppercase tracking-wider text-right">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($transactions as $t)
                    @php
                        $isCustomer = $t->type === 'customer';
                        $rowBorder = $isCustomer ? 'border-l-4 border-emerald-500' : 'border-l-4 border-rose-500';
                        $rowHover = $isCustomer ? 'hover:bg-emerald-50/30' : 'hover:bg-rose-50/30';
                    @endphp
                    <tr class="transition duration-150 {{ $rowBorder }} {{ $rowHover }}">
                        <!-- Flow / Type Badge -->
                        <td class="px-5 py-4 whitespace-nowrap">
                            @if($isCustomer)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    <i class="fas fa-arrow-down-left mr-1 text-emerald-600"></i> Inflow
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                    <i class="fas fa-arrow-up-right mr-1 text-rose-600"></i> Outflow
                                </span>
                            @endif
                        </td>

                        <!-- Payment # -->
                        <td class="px-5 py-4 whitespace-nowrap">
                            <a href="{{ route('payments.show', $t->id) }}" 
                               class="font-mono font-bold text-xs sm:text-sm text-gray-900 hover:text-emerald-600 flex items-center transition">
                                <i class="fas fa-receipt text-gray-400 mr-1.5"></i>
                                {{ $t->paymentNumber }}
                            </a>
                            <span class="text-[10px] text-gray-400 font-medium block">ID: #{{ $t->rawId }}</span>
                        </td>

                        <!-- Order / PO # -->
                        <td class="px-5 py-4 whitespace-nowrap">
                            @if($t->orderUrl)
                                <a href="{{ $t->orderUrl }}" class="inline-flex items-center font-medium text-xs text-indigo-600 hover:text-indigo-800 hover:underline">
                                    <i class="{{ $isCustomer ? 'fas fa-shopping-cart' : 'fas fa-truck' }} mr-1 text-gray-400"></i>
                                    {{ $t->orderNumber }}
                                </a>
                            @else
                                <span class="text-xs text-gray-400 italic">Direct / N/A</span>
                            @endif
                        </td>

                        <!-- Party (Customer / Supplier) -->
                        <td class="px-5 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-2.5">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ $isCustomer ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    <i class="{{ $isCustomer ? 'fas fa-user' : 'fas fa-building' }} text-[11px]"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-gray-900">
                                        @if($t->partyUrl)
                                            <a href="{{ $t->partyUrl }}" class="hover:underline hover:text-emerald-700">
                                                {{ $t->partyName }}
                                            </a>
                                        @else
                                            {{ $t->partyName }}
                                        @endif
                                    </div>
                                    @if($t->partyPhone)
                                        <div class="text-[11px] text-gray-500 font-mono flex items-center">
                                            <i class="fas fa-phone text-[9px] mr-1 text-gray-400"></i> {{ $t->partyPhone }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <!-- Payment Method -->
                        <td class="px-5 py-4 whitespace-nowrap">
                            @php
                                $methodLower = strtolower($t->paymentMethod);
                                $badgeStyle = match(true) {
                                    $methodLower === 'cash' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    $methodLower === 'card' => 'bg-blue-50 text-blue-800 border-blue-200',
                                    in_array($methodLower, ['bkash', 'nagad', 'rocket']) => 'bg-purple-50 text-purple-800 border-purple-200',
                                    in_array($methodLower, ['bank', 'bank_transfer', 'cheque']) => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                                    default => 'bg-gray-50 text-gray-800 border-gray-200',
                                };
                                $methodIcon = match(true) {
                                    $methodLower === 'cash' => 'fa-money-bill-wave',
                                    $methodLower === 'card' => 'fa-credit-card',
                                    in_array($methodLower, ['bkash', 'nagad', 'rocket']) => 'fa-mobile-screen',
                                    in_array($methodLower, ['bank', 'bank_transfer']) => 'fa-building-columns',
                                    $methodLower === 'cheque' => 'fa-money-check',
                                    default => 'fa-wallet',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border {{ $badgeStyle }}">
                                <i class="fas {{ $methodIcon }} mr-1.5 text-xs"></i>
                                {{ $t->paymentMethodLabel }}
                            </span>
                            @if($t->bankName)
                                <span class="block text-[10px] text-gray-500 font-medium mt-0.5">{{ $t->bankName }}</span>
                            @endif
                        </td>

                        <!-- Amount -->
                        <td class="px-5 py-4 whitespace-nowrap text-right">
                            <div class="text-sm font-black {{ $isCustomer ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $isCustomer ? '+' : '-' }} ৳ {{ number_format($t->amount, 2) }}
                            </div>
                        </td>

                        <!-- Transaction / Reference ID -->
                        <td class="px-5 py-4 whitespace-nowrap">
                            @if($t->transactionId || $t->referenceNumber)
                                <span class="font-mono text-xs text-gray-700 bg-gray-100 px-2 py-0.5 rounded border border-gray-200">
                                    {{ $t->transactionId ?? $t->referenceNumber }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400 italic">—</span>
                            @endif
                        </td>

                        <!-- Status -->
                        <td class="px-5 py-4 whitespace-nowrap text-center">
                            @php
                                $statusStyle = match($t->status) {
                                    'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                    'pending', 'processing' => 'bg-amber-100 text-amber-800 border-amber-200',
                                    'failed', 'cancelled' => 'bg-rose-100 text-rose-800 border-rose-200',
                                    'refunded' => 'bg-orange-100 text-orange-800 border-orange-200',
                                    default => 'bg-gray-100 text-gray-800 border-gray-200',
                                };
                                $statusIcon = match($t->status) {
                                    'completed' => 'fa-circle-check',
                                    'pending', 'processing' => 'fa-clock',
                                    'failed', 'cancelled' => 'fa-circle-xmark',
                                    'refunded' => 'fa-rotate-left',
                                    default => 'fa-circle-info',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $statusStyle }}">
                                <i class="fas {{ $statusIcon }} mr-1 text-[10px]"></i>
                                {{ $t->statusLabel }}
                            </span>
                        </td>

                        <!-- Date & Time -->
                        <td class="px-5 py-4 whitespace-nowrap">
                            @if($t->paidAt)
                                <div class="text-xs font-semibold text-gray-900">
                                    {{ $t->paidAt->format('M d, Y') }}
                                </div>
                                <div class="text-[10px] text-gray-500">
                                    {{ $t->paidAt->format('h:i A') }}
                                </div>
                            @else
                                <span class="text-xs text-gray-400 italic">N/A</span>
                            @endif
                        </td>

                        <!-- Actions -->
                        <td class="px-5 py-4 whitespace-nowrap text-right space-x-1.5">
                            <a href="{{ route('payments.show', $t->id) }}" 
                               class="inline-flex items-center px-2.5 py-1.5 bg-gray-100 hover:bg-emerald-100 text-gray-700 hover:text-emerald-800 rounded-lg text-xs font-bold transition"
                               title="View Transaction Details">
                                <i class="fas fa-eye mr-1"></i> View
                            </a>
                            <a href="{{ route('payments.receipt', $t->id) }}" 
                               target="_blank"
                               class="inline-flex items-center px-2.5 py-1.5 bg-gray-100 hover:bg-indigo-100 text-gray-700 hover:text-indigo-800 rounded-lg text-xs font-bold transition"
                               title="Print Receipt Voucher">
                                <i class="fas fa-print mr-1"></i> Voucher
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-16 text-center">
                            <div class="max-w-md mx-auto flex flex-col items-center justify-center">
                                <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center text-emerald-600 mb-4 shadow-sm border border-emerald-100">
                                    <i class="fas fa-receipt text-3xl"></i>
                                </div>
                                <h3 class="text-lg font-bold text-gray-900 mb-1">No Payment Transactions Found</h3>
                                <p class="text-xs text-gray-500 mb-6 text-center">
                                    There are no payment records matching your current filter criteria or no transactions recorded yet.
                                </p>
                                <div class="flex space-x-3">
                                    <a href="{{ route('payments.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition">
                                        <i class="fas fa-times-circle mr-1"></i> Clear Filters
                                    </a>
                                    <a href="{{ route('pos.index') }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition">
                                        <i class="fas fa-cash-register mr-1"></i> Open POS
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($transactions->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex items-center justify-between">
            <div class="text-xs text-gray-600">
                Page <strong>{{ $transactions->currentPage() }}</strong> of <strong>{{ $transactions->lastPage() }}</strong>
            </div>
            <div>
                {{ $transactions->links() }}
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
