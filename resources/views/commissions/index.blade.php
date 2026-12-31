@extends('layouts.app')

@section('title', 'Employee Commissions & Incentives')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8" x-data="commissionsHub()">
    <!-- Header & Action Row -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500 to-orange-500 flex items-center justify-center text-white shadow-sm shadow-orange-500/30">
                    <i class="fas fa-hand-holding-usd text-lg"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Employee Commissions & Incentives</h1>
                    <p class="text-xs sm:text-sm text-gray-500">Sales commissions, hybrid splits, and customer acquisition incentives.</p>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('commissions.export', request()->query()) }}" class="inline-flex items-center px-3.5 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl shadow-xs hover:bg-gray-50 transition-colors">
                <i class="fas fa-file-csv text-green-600 mr-2"></i>Export CSV
            </a>
            <a href="{{ route('marketing.commission-settings.index') }}" class="inline-flex items-center px-3.5 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl shadow-xs hover:bg-gray-50 transition-colors">
                <i class="fas fa-cog text-gray-500 mr-2"></i>Policy Settings
            </a>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if(session('success'))
        <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-900 px-4 py-3.5 rounded-r-xl shadow-xs flex items-center justify-between">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-emerald-500 text-lg mr-3"></i>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.closest('div').remove()" class="text-emerald-500 hover:text-emerald-700 p-1">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 bg-rose-50 border-l-4 border-rose-500 text-rose-900 px-4 py-3.5 rounded-r-xl shadow-xs flex items-center justify-between">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-rose-500 text-lg mr-3"></i>
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.closest('div').remove()" class="text-rose-500 hover:text-rose-700 p-1">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Portfolio KPI Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 sm:gap-4 mb-6">
        <!-- Pending Payout -->
        <div class="bg-gradient-to-br from-amber-50 to-orange-50/50 rounded-2xl border border-amber-200/80 p-4 shadow-xs">
            <div class="flex items-center justify-between text-amber-800 mb-1">
                <span class="text-xs font-semibold uppercase tracking-wider">Pending Payout</span>
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <p class="text-xl sm:text-2xl font-black text-amber-950">{{ number_format($pendingTotal ?? 0, 2) }} <span class="text-xs font-medium text-amber-800">BDT</span></p>
            <div class="mt-2 flex items-center gap-1.5 text-[11px] text-amber-700">
                <span>Sale: {{ number_format($pendingSale ?? 0, 0) }}</span>
                <span>•</span>
                <span>Acq: {{ number_format($pendingCustomerAdded ?? 0, 0) }}</span>
            </div>
        </div>

        <!-- Paid To Date -->
        <div class="bg-gradient-to-br from-emerald-50 to-teal-50/50 rounded-2xl border border-emerald-200/80 p-4 shadow-xs">
            <div class="flex items-center justify-between text-emerald-800 mb-1">
                <span class="text-xs font-semibold uppercase tracking-wider">Disbursed</span>
                <i class="fas fa-check-double text-emerald-600 text-xs"></i>
            </div>
            <p class="text-xl sm:text-2xl font-black text-emerald-950">{{ number_format($paidTotal ?? 0, 2) }} <span class="text-xs font-medium text-emerald-800">BDT</span></p>
            <p class="mt-2 text-[11px] text-emerald-700">Posted in accounting ledger</p>
        </div>

        <!-- Sales Commission Share -->
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50/50 rounded-2xl border border-blue-200/80 p-4 shadow-xs">
            <div class="flex items-center justify-between text-blue-800 mb-1">
                <span class="text-xs font-semibold uppercase tracking-wider">Sales Incentives</span>
                <i class="fas fa-shopping-bag text-blue-600 text-xs"></i>
            </div>
            <p class="text-xl sm:text-2xl font-black text-blue-950">{{ number_format($pendingSale ?? 0, 2) }} <span class="text-xs font-medium text-blue-800">BDT</span></p>
            <p class="mt-2 text-[11px] text-blue-700">Unsettled sales commissions</p>
        </div>

        <!-- Referral Incentives -->
        <div class="bg-gradient-to-br from-purple-50 to-pink-50/50 rounded-2xl border border-purple-200/80 p-4 shadow-xs">
            <div class="flex items-center justify-between text-purple-800 mb-1">
                <span class="text-xs font-semibold uppercase tracking-wider">Acquisition Bonuses</span>
                <i class="fas fa-user-plus text-purple-600 text-xs"></i>
            </div>
            <p class="text-xl sm:text-2xl font-black text-purple-950">{{ number_format($pendingCustomerAdded ?? 0, 2) }} <span class="text-xs font-medium text-purple-800">BDT</span></p>
            <p class="mt-2 text-[11px] text-purple-700">Customer onboarding incentives</p>
        </div>

        <!-- Cancelled / Disputed -->
        <div class="bg-gradient-to-br from-slate-50 to-gray-100 rounded-2xl border border-slate-200 p-4 shadow-xs col-span-2 sm:col-span-1">
            <div class="flex items-center justify-between text-slate-700 mb-1">
                <span class="text-xs font-semibold uppercase tracking-wider">Cancelled / Void</span>
                <i class="fas fa-ban text-slate-500 text-xs"></i>
            </div>
            <p class="text-xl sm:text-2xl font-black text-slate-800">{{ number_format($cancelledTotal ?? 0, 2) }} <span class="text-xs font-medium text-slate-600">BDT</span></p>
            <p class="mt-2 text-[11px] text-slate-600">Reversed on order cancellation</p>
        </div>
    </div>

    <!-- Active Filter Summary Banner (if filtered) -->
    @if($hasFilters && $filteredMetrics)
    <div class="mb-6 bg-gradient-to-r from-orange-50 via-amber-50 to-white border border-orange-200/90 rounded-2xl p-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-orange-500 text-white text-xs">
                <i class="fas fa-filter"></i>
            </span>
            <div>
                <p class="text-sm font-semibold text-gray-900">
                    Filtered Scope: <span class="text-orange-600">{{ number_format($filteredMetrics['total_count']) }} record(s)</span>
                    — Total: <span class="font-bold text-gray-900">{{ number_format($filteredMetrics['total_amount'], 2) }} BDT</span>
                </p>
                <p class="text-xs text-gray-500">
                    Pending in filter: <strong class="text-amber-700">{{ number_format($filteredMetrics['pending_amount'], 2) }} BDT</strong> |
                    Paid in filter: <strong class="text-emerald-700">{{ number_format($filteredMetrics['paid_amount'], 2) }} BDT</strong>
                </p>
            </div>
        </div>
        <a href="{{ route('commissions.index') }}" class="inline-flex items-center text-xs font-semibold text-orange-600 hover:text-orange-800 bg-white px-3 py-1.5 rounded-lg border border-orange-200 hover:bg-orange-50 transition-colors">
            Reset Filters <i class="fas fa-times ml-1.5 text-[10px]"></i>
        </a>
    </div>
    @endif

    <!-- Navigation Tabs -->
    <div class="flex items-center justify-between border-b border-gray-200 mb-6">
        <nav class="-mb-px flex space-x-6" aria-label="Tabs">
            <button type="button"
                    @click="activeTab = 'transactions'"
                    :class="activeTab === 'transactions' ? 'border-orange-500 text-orange-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium'"
                    class="whitespace-nowrap py-3 px-1 border-b-2 text-sm flex items-center gap-2 transition-all">
                <i class="fas fa-list-alt text-base"></i>
                All Commissions (Ledger)
                <span class="ml-1 px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700 font-semibold">{{ $commissions->total() }}</span>
            </button>
            <button type="button"
                    @click="activeTab = 'staff_summary'"
                    :class="activeTab === 'staff_summary' ? 'border-orange-500 text-orange-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium'"
                    class="whitespace-nowrap py-3 px-1 border-b-2 text-sm flex items-center gap-2 transition-all">
                <i class="fas fa-users text-base"></i>
                Staff Summary & Payroll Rollup
                <span class="ml-1 px-2 py-0.5 text-xs rounded-full bg-orange-100 text-orange-800 font-semibold">{{ count($staffSummary) }}</span>
            </button>
        </nav>
    </div>

    <!-- TAB 1: All Commissions (Detailed Ledger) -->
    <div x-show="activeTab === 'transactions'" x-cloak>
        <!-- Filter & Search Controls -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200/90 p-5 mb-6">
            <form method="GET" action="{{ route('commissions.index') }}" id="commission-filter-form">
                <!-- Search row -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                    <div class="sm:col-span-2">
                        <label for="search" class="block text-xs font-semibold uppercase text-gray-600 mb-1">Search Keywords</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                <i class="fas fa-search text-xs"></i>
                            </span>
                            <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Search order #, customer name/phone, employee, notes..."
                                   class="block w-full pl-9 pr-4 py-2 text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                        </div>
                    </div>

                    <div>
                        <label for="employee_id" class="block text-xs font-semibold uppercase text-gray-600 mb-1">Staff Member</label>
                        <select name="employee_id" id="employee_id" class="block w-full py-2 text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                            <option value="">All Employees</option>
                            @foreach($employees ?? [] as $emp)
                                <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                                    {{ $emp->full_name }} ({{ $emp->employee_id }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-semibold uppercase text-gray-600 mb-1">Payout Status</label>
                        <select name="status" id="status" class="block w-full py-2 text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                            <option value="">All Statuses</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            <option value="reversed" {{ request('status') === 'reversed' ? 'selected' : '' }}>Reversed</option>
                        </select>
                    </div>
                </div>

                <!-- Secondary Filter Row -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                    <div>
                        <label for="type" class="block text-xs font-semibold uppercase text-gray-600 mb-1">Commission Type</label>
                        <select name="type" id="type" class="block w-full py-2 text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                            <option value="">All Types</option>
                            <option value="sale" {{ request('type') === 'sale' ? 'selected' : '' }}>Sales Commission</option>
                            <option value="customer_added" {{ request('type') === 'customer_added' ? 'selected' : '' }}>Customer Acquisition Bonus</option>
                        </select>
                    </div>

                    <div>
                        <label for="maturity" class="block text-xs font-semibold uppercase text-gray-600 mb-1">Holding Period Maturity</label>
                        <select name="maturity" id="maturity" class="block w-full py-2 text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                            <option value="">All Maturity States</option>
                            <option value="matured" {{ request('maturity') === 'matured' ? 'selected' : '' }}>Eligible for Payout (Matured)</option>
                            <option value="holding" {{ request('maturity') === 'holding' ? 'selected' : '' }}>Under Holding Period (Return Window)</option>
                        </select>
                    </div>

                    <div>
                        <label for="payment_method" class="block text-xs font-semibold uppercase text-gray-600 mb-1">Payment Channel</label>
                        <select name="payment_method" id="payment_method" class="block w-full py-2 text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                            <option value="">All Methods</option>
                            <option value="cash" {{ request('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="card" {{ request('payment_method') === 'card' ? 'selected' : '' }}>Card</option>
                            <option value="bkash" {{ request('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                            <option value="nagad" {{ request('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                            <option value="rocket" {{ request('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                            @foreach($banks ?? [] as $bank)
                                <option value="bank_{{ $bank->id }}" {{ request('payment_method') === 'bank_' . $bank->id ? 'selected' : '' }}>
                                    Bank: {{ $bank->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="from" class="block text-xs font-semibold uppercase text-gray-600 mb-1">From</label>
                            <input type="date" name="from" id="from" value="{{ request('from') }}" class="block w-full py-2 text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                        </div>
                        <div>
                            <label for="to" class="block text-xs font-semibold uppercase text-gray-600 mb-1">To</label>
                            <input type="date" name="to" id="to" value="{{ request('to') }}" class="block w-full py-2 text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                        </div>
                    </div>
                </div>

                <!-- Quick Date Presets and Submit -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-gray-100">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs text-gray-500 mr-1">Quick Date:</span>
                        <a href="{{ route('commissions.index', array_merge(request()->except(['from', 'to', 'date_preset', 'page']), ['date_preset' => 'today'])) }}"
                           class="px-2.5 py-1 text-xs rounded-lg font-medium {{ request('date_preset') === 'today' ? 'bg-orange-500 text-white font-semibold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">Today</a>
                        <a href="{{ route('commissions.index', array_merge(request()->except(['from', 'to', 'date_preset', 'page']), ['date_preset' => 'this_week'])) }}"
                           class="px-2.5 py-1 text-xs rounded-lg font-medium {{ request('date_preset') === 'this_week' ? 'bg-orange-500 text-white font-semibold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">This Week</a>
                        <a href="{{ route('commissions.index', array_merge(request()->except(['from', 'to', 'date_preset', 'page']), ['date_preset' => 'this_month'])) }}"
                           class="px-2.5 py-1 text-xs rounded-lg font-medium {{ request('date_preset') === 'this_month' ? 'bg-orange-500 text-white font-semibold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">This Month</a>
                        <a href="{{ route('commissions.index', array_merge(request()->except(['from', 'to', 'date_preset', 'page']), ['date_preset' => 'last_month'])) }}"
                           class="px-2.5 py-1 text-xs rounded-lg font-medium {{ request('date_preset') === 'last_month' ? 'bg-orange-500 text-white font-semibold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">Last Month</a>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="px-4 py-2 bg-gradient-to-r from-orange-500 to-amber-600 text-white text-sm font-semibold rounded-xl hover:from-orange-600 hover:to-amber-700 shadow-xs transition-all">
                            <i class="fas fa-filter text-xs mr-1.5"></i>Apply Filter
                        </button>
                        <a href="{{ route('commissions.index') }}" class="px-3.5 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-xl hover:bg-gray-200 transition-colors">
                            Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Floating Multi-Selection Batch Action Bar -->
        <div x-show="selectedCount > 0"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-4"
             class="sticky top-20 z-30 mb-6 bg-gray-900/95 backdrop-blur-md text-white rounded-2xl p-4 shadow-xl border border-gray-700 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-orange-500 text-white font-bold text-sm" x-text="selectedCount"></span>
                <div>
                    <p class="text-sm font-semibold">
                        <span x-text="selectedCount"></span> commissions selected for mass payout
                    </p>
                    <p class="text-xs text-gray-400">
                        Total Payout Amount: <strong class="text-amber-400" x-text="formatCurrency(selectedTotalAmount)"></strong> BDT
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" @click="openBulkPayModal()" class="px-4 py-2 bg-gradient-to-r from-emerald-500 to-teal-600 text-white text-sm font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-700 shadow-sm transition-all flex items-center gap-1.5">
                    <i class="fas fa-money-check-alt text-xs"></i> Disburse Selected Payout
                </button>
                <button type="button" @click="deselectAll()" class="px-3 py-2 bg-gray-800 text-gray-300 text-sm font-medium rounded-xl hover:bg-gray-700 hover:text-white transition-colors">
                    Deselect All
                </button>
            </div>
        </div>

        <!-- Main Commissions Data Table -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200/90 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50/90">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3.5 text-center">
                                <input type="checkbox"
                                       @change="toggleSelectAll($event)"
                                       :checked="isAllSelected()"
                                       title="Select all pending on this page"
                                       class="rounded-md border-gray-300 text-orange-600 focus:ring-orange-500 h-4 w-4">
                            </th>
                            <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Date</th>
                            <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Type</th>
                            <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Staff Member</th>
                            <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Order / Customer</th>
                            <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Order BDT</th>
                            <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Rate %</th>
                            <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Commission</th>
                            <th scope="col" class="px-4 py-3.5 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Status & Holding</th>
                            <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($commissions as $c)
                        @php
                            $isPending = ($c->status === \App\Modules\Hr\Models\EmployeeCommission::STATUS_PENDING);
                            $isMatured = $c->isMatured($holdingDays);
                            $remainingDays = $c->holdingDaysRemaining($holdingDays);
                        @endphp
                        <tr class="hover:bg-gray-50/80 transition-colors {{ $isPending ? '' : 'opacity-90' }}">
                            <!-- Checkbox -->
                            <td class="px-4 py-3.5 text-center">
                                @if($isPending)
                                <input type="checkbox"
                                       value="{{ $c->id }}"
                                       data-amount="{{ $c->amount }}"
                                       @change="toggleSelectCommission({{ $c->id }}, {{ $c->amount }})"
                                       :checked="isSelected({{ $c->id }})"
                                       class="commission-row-checkbox rounded-md border-gray-300 text-orange-600 focus:ring-orange-500 h-4 w-4">
                                @else
                                <span class="text-gray-300 text-xs">•</span>
                                @endif
                            </td>

                            <!-- Date -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="text-sm font-semibold text-gray-900">{{ $c->created_at->format('M d, Y') }}</span>
                                <span class="block text-[11px] text-gray-500">{{ $c->created_at->format('h:i A') }}</span>
                            </td>

                            <!-- Type -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if(($c->type ?? 'sale') === 'customer_added')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-purple-100 text-purple-800 border border-purple-200">
                                        <i class="fas fa-user-plus text-[10px] mr-1.5"></i>Acquisition
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-blue-100 text-blue-800 border border-blue-200">
                                        <i class="fas fa-shopping-cart text-[10px] mr-1.5"></i>Sale
                                    </span>
                                @endif
                            </td>

                            <!-- Staff -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="h-8 w-8 rounded-full bg-gradient-to-tr from-gray-200 to-gray-300 text-gray-700 flex items-center justify-center font-bold text-xs mr-2.5">
                                        {{ substr($c->employee->first_name ?? 'S', 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900 leading-tight">{{ $c->employee->full_name ?? '—' }}</p>
                                        <p class="text-xs text-gray-500">{{ $c->employee->position ?? $c->employee->employee_id }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Order / Customer -->
                            <td class="px-4 py-3.5">
                                @if($c->salesOrder)
                                    <a href="{{ route('sales-orders.show', $c->sales_order_id) }}" class="text-sm font-semibold text-orange-600 hover:text-orange-800 hover:underline inline-flex items-center gap-1">
                                        {{ $c->salesOrder->order_number ?? '#' . $c->sales_order_id }}
                                        <i class="fas fa-external-link-alt text-[10px]"></i>
                                    </a>
                                @else
                                    <span class="text-xs text-gray-500">Customer Referral</span>
                                @endif
                                <div class="text-xs text-gray-600 mt-0.5">
                                    {{ $c->customer->name ?? '—' }}
                                    @if(!empty($c->customer?->phone))
                                        <span class="text-gray-400">({{ $c->customer->phone }})</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Order Amount -->
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <span class="text-sm font-medium text-gray-900">
                                    {{ ($c->order_amount ?? 0) > 0 ? number_format($c->order_amount, 2) : '—' }}
                                </span>
                            </td>

                            <!-- Rate % -->
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <span class="text-xs font-semibold text-gray-600">
                                    {{ ($c->commission_rate ?? 0) > 0 ? number_format($c->commission_rate, 2) . '%' : 'Fixed' }}
                                </span>
                            </td>

                            <!-- Commission Amount -->
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <span class="text-sm font-bold text-gray-900">
                                    {{ number_format($c->amount, 2) }} <span class="text-xs font-normal text-gray-500">BDT</span>
                                </span>
                            </td>

                            <!-- Status & Holding Badge -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="flex flex-col gap-1 items-start">
                                    <!-- Status Pill -->
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                        @if($c->status === 'pending') bg-amber-100 text-amber-800
                                        @elseif($c->status === 'paid') bg-emerald-100 text-emerald-800
                                        @elseif($c->status === 'cancelled') bg-rose-100 text-rose-800
                                        @else bg-gray-100 text-gray-800 @endif">
                                        <span class="w-1.5 h-1.5 rounded-full mr-1.5
                                            @if($c->status === 'pending') bg-amber-500
                                            @elseif($c->status === 'paid') bg-emerald-500
                                            @elseif($c->status === 'cancelled') bg-rose-500
                                            @else bg-gray-500 @endif"></span>
                                        {{ ucfirst($c->status) }}
                                    </span>

                                    <!-- Holding maturity indicator (for pending sales) -->
                                    @if($isPending && ($c->type ?? 'sale') === 'sale' && $holdingDays > 0)
                                        @if($isMatured)
                                            <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200" title="Passed {{ $holdingDays }} days holding period">
                                                <i class="fas fa-check text-[9px] mr-1"></i>Eligible Payout
                                            </span>
                                        @else
                                            <span class="text-[10px] font-medium text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200" title="Under return window holding period">
                                                <i class="fas fa-hourglass-half text-[9px] mr-1"></i>Holding ({{ $remainingDays }}d left)
                                            </span>
                                        @endif
                                    @endif

                                    <!-- Paid details -->
                                    @if($c->status === 'paid')
                                        <div class="text-[11px] text-gray-500">
                                            <span>{{ $c->paid_at ? $c->paid_at->format('M d, Y') : 'Paid' }}</span>
                                            @if($c->payment_method)
                                                <span>• {{ ucfirst(str_replace('_', ' ', $c->payment_method)) }}</span>
                                            @endif
                                            @if($c->payment_reference)
                                                <span class="block text-gray-400 font-mono text-[10px]">Ref: {{ $c->payment_reference }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <!-- Row Action Buttons -->
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($isPending)
                                        <button type="button"
                                                @click="openSinglePayModal({{ json_encode([
                                                    'id' => $c->id,
                                                    'amount' => number_format((float) $c->amount, 2),
                                                    'employee_name' => $c->employee->full_name ?? 'Employee',
                                                    'order_info' => $c->salesOrder?->order_number ?? ($c->sales_order_id ? '#' . $c->sales_order_id : 'Customer Referral'),
                                                    'action' => route('commissions.mark-paid', $c->id),
                                                    'is_matured' => $isMatured,
                                                    'remaining_days' => $remainingDays
                                                ]) }})"
                                                class="px-2.5 py-1 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg border border-emerald-200 transition-colors">
                                            Pay
                                        </button>
                                        <button type="button"
                                                @click="openCancelModal({{ json_encode([
                                                    'id' => $c->id,
                                                    'amount' => number_format((float) $c->amount, 2),
                                                    'employee_name' => $c->employee->full_name ?? 'Employee',
                                                    'action' => route('commissions.cancel', $c->id)
                                                ]) }})"
                                                class="px-2 py-1 text-xs font-medium text-rose-600 hover:text-rose-800 hover:bg-rose-50 rounded-lg transition-colors"
                                                title="Cancel/Dispute Commission">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    @endif

                                    <!-- Details Inspector Button -->
                                    <button type="button"
                                            @click="openDetailsModal({{ json_encode([
                                                'id' => $c->id,
                                                'date' => $c->created_at ? $c->created_at->format('M d, Y h:i A') : '—',
                                                'type' => $c->type,
                                                'employee_name' => $c->employee->full_name ?? '—',
                                                'employee_id' => $c->employee->employee_id ?? '—',
                                                'order_number' => $c->salesOrder?->order_number ?? ($c->sales_order_id ? '#' . $c->sales_order_id : '—'),
                                                'customer_name' => $c->customer->name ?? '—',
                                                'customer_phone' => $c->customer->phone ?? '—',
                                                'order_amount' => number_format((float) $c->order_amount, 2),
                                                'commission_rate' => number_format((float) $c->commission_rate, 2),
                                                'amount' => number_format((float) $c->amount, 2),
                                                'status' => $c->status,
                                                'is_matured' => $isMatured,
                                                'remaining_days' => $remainingDays,
                                                'payment_method' => $c->payment_method ? ucfirst(str_replace('_', ' ', $c->payment_method)) : null,
                                                'payment_bank' => $c->paymentBank?->name ?? null,
                                                'payment_reference' => $c->payment_reference ?? null,
                                                'paid_at' => $c->paid_at ? $c->paid_at->format('M d, Y h:i A') : null,
                                                'paid_by' => $c->paidByUser?->name ?? null,
                                                'cancelled_at' => $c->cancelled_at ? $c->cancelled_at->format('M d, Y h:i A') : null,
                                                'cancelled_by' => $c->cancelledByUser?->name ?? null,
                                                'cancellation_reason' => $c->cancellation_reason ?? null,
                                                'notes' => $c->notes ?? null,
                                                'voucher_ref' => 'COMM-' . $c->id
                                            ]) }})"
                                            class="px-2 py-1 text-xs text-gray-500 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition-colors"
                                            title="View Breakdown & Details">
                                        <i class="fas fa-info-circle"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="px-4 py-12 text-center text-gray-500">
                                <div class="max-w-md mx-auto">
                                    <div class="w-12 h-12 rounded-full bg-orange-100 text-orange-500 mx-auto flex items-center justify-center text-xl mb-3">
                                        <i class="fas fa-receipt"></i>
                                    </div>
                                    <h3 class="text-base font-semibold text-gray-900 mb-1">No commissions found</h3>
                                    <p class="text-xs text-gray-500 mb-4">No commissions matched your current filters. Clear filters or check back after sales orders are completed.</p>
                                    @if($hasFilters)
                                        <a href="{{ route('commissions.index') }}" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-orange-600 bg-orange-50 hover:bg-orange-100 rounded-xl transition-colors">
                                            Clear All Filters
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($commissions->hasPages())
            <div class="px-4 py-3.5 border-t border-gray-200 bg-gray-50/50">
                {{ $commissions->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- TAB 2: Staff Summary & Payroll Rollup -->
    <div x-show="activeTab === 'staff_summary'" x-cloak>
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200/90 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Staff Payout Rollup (Payroll Summary)</h3>
                    <p class="text-xs text-gray-500">Aggregated commission incentives per staff member with one-click full settlement.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-700 uppercase">Staff Member</th>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-gray-700 uppercase">Employee ID / Position</th>
                            <th class="px-5 py-3.5 text-center text-xs font-semibold text-gray-700 uppercase">Total Orders</th>
                            <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-700 uppercase">Lifetime Earned</th>
                            <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-700 uppercase">Already Disbursed</th>
                            <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-700 uppercase">Pending Due</th>
                            <th class="px-5 py-3.5 text-right text-xs font-semibold text-gray-700 uppercase">Payroll Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($staffSummary as $staff)
                        @php
                            $pendingAmt = (float) ($staff->pending_amount ?? 0);
                            $pendingCount = (int) ($staff->pending_commissions_count ?? 0);
                            $paidAmt = (float) ($staff->paid_amount ?? 0);
                            $lifetimeTotal = (float) ($staff->total_amount ?? 0);
                        @endphp
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="h-9 w-9 rounded-xl bg-orange-100 text-orange-700 font-bold text-sm flex items-center justify-center mr-3">
                                        {{ substr($staff->first_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">{{ $staff->full_name }}</p>
                                        <p class="text-xs text-gray-500">{{ $staff->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="text-xs font-mono bg-gray-100 text-gray-700 px-2 py-0.5 rounded">{{ $staff->employee_id }}</span>
                                <span class="block text-xs text-gray-500 mt-0.5">{{ $staff->position ?? 'Staff' }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">
                                    {{ $staff->total_commissions_count }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <span class="text-sm font-semibold text-gray-900">{{ number_format($lifetimeTotal, 2) }} BDT</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <span class="text-sm font-medium text-emerald-700">{{ number_format($paidAmt, 2) }} BDT</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                @if($pendingAmt > 0)
                                    <span class="text-sm font-bold text-amber-700">{{ number_format($pendingAmt, 2) }} BDT</span>
                                    <span class="block text-[11px] text-amber-600">({{ $pendingCount }} pending)</span>
                                @else
                                    <span class="text-xs text-emerald-600 font-medium inline-flex items-center gap-1">
                                        <i class="fas fa-check-circle text-[10px]"></i> Settled
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('commissions.index', ['employee_id' => $staff->id]) }}" class="px-3 py-1.5 text-xs font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                                        View Log
                                    </a>
                                    @if($pendingAmt > 0)
                                        <button type="button"
                                                @click="openEmployeeDisburseModal({{ json_encode([
                                                    'employee_id' => $staff->id,
                                                    'employee_name' => $staff->full_name,
                                                    'pending_amount' => number_format($pendingAmt, 2),
                                                    'pending_count' => $pendingCount,
                                                    'action' => route('commissions.disburse-employee', $staff->id)
                                                ]) }})"
                                                class="px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-xs transition-all">
                                            Disburse All Pending
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500 text-sm">
                                No staff commission records recorded yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL 1: Single Commission Payout -->
    <div x-show="singlePayModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-cloak>
        <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <i class="fas fa-hand-holding-usd text-sm"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">Mark Commission as Paid</h3>
                </div>
                <button type="button" @click="singlePayModal.open = false" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <!-- Recipient & Order info preview -->
            <div class="bg-gray-50 rounded-xl p-3.5 mb-4 border border-gray-200/80 text-xs space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-gray-500">Staff Member:</span>
                    <strong class="text-gray-900" x-text="singlePayModal.data.employee_name"></strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Reference Order:</span>
                    <span class="text-gray-900 font-medium" x-text="singlePayModal.data.order_info"></span>
                </div>
                <div class="flex justify-between items-center pt-1 border-t border-gray-200">
                    <span class="text-gray-500">Payout Amount:</span>
                    <span class="text-base font-black text-emerald-700"><span x-text="singlePayModal.data.amount"></span> BDT</span>
                </div>
            </div>

            <!-- Premature holding warning if not matured -->
            <template x-if="singlePayModal.data.is_matured === false">
                <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-3 text-xs flex items-start gap-2">
                    <i class="fas fa-exclamation-triangle text-amber-500 text-sm mt-0.5"></i>
                    <div>
                        <strong class="font-semibold">Holding Period In Progress:</strong>
                        <span>This commission still has <span x-text="singlePayModal.data.remaining_days"></span> day(s) remaining in the customer return window. Payout will bypass the holding buffer.</span>
                    </div>
                </div>
            </template>

            <form :action="singlePayModal.data.action" method="POST">
                @csrf
                <div class="space-y-4 mb-5">
                    <div>
                        <label for="single_pay_method" class="block text-xs font-semibold uppercase text-gray-700 mb-1">
                            Payment Method <span class="text-red-500">*</span>
                        </label>
                        <select name="payment_method" id="single_pay_method" required class="block w-full text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                            <option value="">Select Payment Method</option>
                            <option value="cash">Cash in Hand</option>
                            <option value="card">Credit / Debit Card</option>
                            <option value="bkash">bKash Mobile Wallet</option>
                            <option value="nagad">Nagad Mobile Wallet</option>
                            <option value="rocket">Rocket</option>
                            <option value="sslcommerz">SSLCommerz</option>
                            @foreach($banks ?? [] as $bank)
                                <option value="bank_{{ $bank->id }}">Bank: {{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="single_pay_ref" class="block text-xs font-semibold uppercase text-gray-700 mb-1">
                            Payment Reference / TrxID <span class="text-gray-400 font-normal">(Optional)</span>
                        </label>
                        <input type="text" name="payment_reference" id="single_pay_ref" placeholder="e.g. TrxID 9K284J, Cheque #0192"
                               class="block w-full text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" @click="singlePayModal.open = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-xs transition-all">
                        Confirm Payout & Post Voucher
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: Bulk Commission Batch Payout -->
    <div x-show="bulkPayModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-cloak>
        <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <i class="fas fa-layer-group text-sm"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">Batch Commission Payout</h3>
                </div>
                <button type="button" @click="bulkPayModal.open = false" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <div class="bg-gray-50 rounded-xl p-4 mb-4 border border-gray-200/80 text-xs space-y-2">
                <div class="flex justify-between">
                    <span class="text-gray-500">Selected Commissions:</span>
                    <strong class="text-gray-900" x-text="selectedCount + ' items'"></strong>
                </div>
                <div class="flex justify-between items-center pt-1 border-t border-gray-200">
                    <span class="text-gray-500">Total Aggregate Amount:</span>
                    <span class="text-base font-black text-emerald-700"><span x-text="formatCurrency(selectedTotalAmount)"></span> BDT</span>
                </div>
            </div>

            <form action="{{ route('commissions.mark-paid-multiple') }}" method="POST">
                @csrf
                <template x-for="id in Array.from(selectedIds)" :key="id">
                    <input type="hidden" name="commission_ids[]" :value="id">
                </template>

                <div class="space-y-4 mb-5">
                    <div>
                        <label for="bulk_pay_method" class="block text-xs font-semibold uppercase text-gray-700 mb-1">
                            Disbursement Channel <span class="text-red-500">*</span>
                        </label>
                        <select name="payment_method" id="bulk_pay_method" required class="block w-full text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                            <option value="">Select Channel</option>
                            <option value="cash">Cash in Hand</option>
                            <option value="card">Card</option>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="rocket">Rocket</option>
                            @foreach($banks ?? [] as $bank)
                                <option value="bank_{{ $bank->id }}">Bank: {{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="bulk_pay_ref" class="block text-xs font-semibold uppercase text-gray-700 mb-1">
                            Payment Batch Reference <span class="text-gray-400 font-normal">(Optional)</span>
                        </label>
                        <input type="text" name="payment_reference" id="bulk_pay_ref" placeholder="e.g. Batch payroll #2026-09"
                               class="block w-full text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" @click="bulkPayModal.open = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-xs transition-all">
                        Execute Batch Disbursement
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: Employee Full Settlement Payout -->
    <div x-show="empDisburseModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-cloak>
        <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center">
                        <i class="fas fa-user-check text-sm"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">Staff Settlement Payout</h3>
                </div>
                <button type="button" @click="empDisburseModal.open = false" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <div class="bg-gray-50 rounded-xl p-4 mb-4 border border-gray-200/80 text-xs space-y-2">
                <div class="flex justify-between">
                    <span class="text-gray-500">Employee:</span>
                    <strong class="text-gray-900" x-text="empDisburseModal.data.employee_name"></strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Pending Commissions:</span>
                    <span class="text-gray-900 font-medium" x-text="empDisburseModal.data.pending_count + ' items'"></span>
                </div>
                <div class="flex justify-between items-center pt-1 border-t border-gray-200">
                    <span class="text-gray-500">Total Settlement:</span>
                    <span class="text-base font-black text-emerald-700"><span x-text="empDisburseModal.data.pending_amount"></span> BDT</span>
                </div>
            </div>

            <form :action="empDisburseModal.data.action" method="POST">
                @csrf
                <div class="space-y-4 mb-5">
                    <div>
                        <label for="emp_pay_method" class="block text-xs font-semibold uppercase text-gray-700 mb-1">
                            Disbursement Channel <span class="text-red-500">*</span>
                        </label>
                        <select name="payment_method" id="emp_pay_method" required class="block w-full text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                            <option value="">Select Channel</option>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            @foreach($banks ?? [] as $bank)
                                <option value="bank_{{ $bank->id }}">Bank: {{ $bank->name }}{{ $bank->account_number ? ' (' . $bank->account_number . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="emp_pay_ref" class="block text-xs font-semibold uppercase text-gray-700 mb-1">
                            Reference / TrxID <span class="text-gray-400 font-normal">(Optional)</span>
                        </label>
                        <input type="text" name="payment_reference" id="emp_pay_ref" placeholder="e.g. Monthly Settlement Ref"
                               class="block w-full text-sm rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-2xs">
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="only_matured" id="only_matured" value="1" class="rounded border-gray-300 text-orange-600 focus:ring-orange-500 h-4 w-4">
                        <label for="only_matured" class="text-xs text-gray-700">Only disburse matured items (past holding period)</label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" @click="empDisburseModal.open = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-xs transition-all">
                        Disburse All
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 4: Cancel Commission -->
    <div x-show="cancelModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-cloak>
        <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center">
                        <i class="fas fa-ban text-sm"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">Cancel Commission</h3>
                </div>
                <button type="button" @click="cancelModal.open = false" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <p class="text-xs text-gray-600 mb-4">
                Are you sure you want to cancel Commission #<span x-text="cancelModal.data.id"></span> (<strong x-text="cancelModal.data.amount + ' BDT'"></strong> for <span x-text="cancelModal.data.employee_name"></span>)?
            </p>

            <form :action="cancelModal.data.action" method="POST">
                @csrf
                <div class="mb-4">
                    <label for="cancellation_reason" class="block text-xs font-semibold uppercase text-gray-700 mb-1">
                        Cancellation Reason <span class="text-red-500">*</span>
                    </label>
                    <textarea name="cancellation_reason" id="cancellation_reason" rows="3" required placeholder="Specify why this commission is being cancelled (e.g. Return dispute, customer order cancelled)..."
                              class="block w-full text-sm rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-2xs"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" @click="cancelModal.open = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-colors">
                        Close
                    </button>
                    <button type="submit" class="px-5 py-2 text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs transition-colors">
                        Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 5: Detailed Commission Inspector -->
    <div x-show="detailsModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-cloak>
        <div class="relative bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-100">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center">
                        <i class="fas fa-file-invoice text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Commission Record #<span x-text="detailsModal.data.id"></span></h3>
                        <p class="text-xs text-gray-500" x-text="detailsModal.data.date"></p>
                    </div>
                </div>
                <button type="button" @click="detailsModal.open = false" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <div class="space-y-3.5 text-xs text-gray-700">
                <!-- Breakdown Grid -->
                <div class="grid grid-cols-2 gap-2.5 bg-gray-50 p-3.5 rounded-xl border border-gray-200/80">
                    <div>
                        <span class="text-gray-500 block">Recipient Staff:</span>
                        <strong class="text-gray-900" x-text="detailsModal.data.employee_name"></strong>
                        <span class="text-gray-400 block" x-text="'(' + detailsModal.data.employee_id + ')'"></span>
                    </div>
                    <div>
                        <span class="text-gray-500 block">Commission Type:</span>
                        <strong class="text-gray-900 capitalize" x-text="detailsModal.data.type"></strong>
                    </div>
                    <div>
                        <span class="text-gray-500 block">Sales Order:</span>
                        <span class="font-semibold text-orange-600" x-text="detailsModal.data.order_number"></span>
                    </div>
                    <div>
                        <span class="text-gray-500 block">Customer:</span>
                        <span class="font-medium text-gray-900" x-text="detailsModal.data.customer_name"></span>
                    </div>
                    <div>
                        <span class="text-gray-500 block">Order Calculation Base:</span>
                        <span class="font-mono text-gray-900" x-text="detailsModal.data.order_amount + ' BDT'"></span>
                    </div>
                    <div>
                        <span class="text-gray-500 block">Commission Rate:</span>
                        <span class="font-mono text-gray-900" x-text="detailsModal.data.commission_rate + '%'"></span>
                    </div>
                </div>

                <!-- Incentive Amount Highlight -->
                <div class="flex items-center justify-between p-3.5 rounded-xl bg-orange-50/80 border border-orange-200">
                    <span class="text-sm font-semibold text-orange-950">Net Commission Amount:</span>
                    <span class="text-lg font-black text-orange-600"><span x-text="detailsModal.data.amount"></span> BDT</span>
                </div>

                <!-- Audit and Ledger Info -->
                <div class="border border-gray-200/80 rounded-xl p-3.5 space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Status:</span>
                        <strong class="uppercase text-gray-900" x-text="detailsModal.data.status"></strong>
                    </div>
                    <template x-if="detailsModal.data.paid_at">
                        <div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Paid At:</span>
                                <span class="text-gray-900" x-text="detailsModal.data.paid_at"></span>
                            </div>
                            <div class="flex justify-between mt-1">
                                <span class="text-gray-500">Payment Channel:</span>
                                <span class="text-gray-900 font-medium" x-text="detailsModal.data.payment_method"></span>
                            </div>
                            <div class="flex justify-between mt-1">
                                <span class="text-gray-500">Payment Reference:</span>
                                <span class="text-gray-900 font-mono" x-text="detailsModal.data.payment_reference || '—'"></span>
                            </div>
                            <div class="flex justify-between mt-1">
                                <span class="text-gray-500">Accounting Voucher:</span>
                                <span class="text-orange-600 font-mono font-semibold" x-text="detailsModal.data.voucher_ref"></span>
                            </div>
                        </div>
                    </template>
                    <template x-if="detailsModal.data.cancellation_reason">
                        <div class="pt-2 border-t border-gray-100 text-rose-700">
                            <span class="font-semibold block">Cancellation Reason:</span>
                            <span x-text="detailsModal.data.cancellation_reason"></span>
                        </div>
                    </template>
                    <template x-if="detailsModal.data.notes">
                        <div class="pt-2 border-t border-gray-100 text-gray-600">
                            <span class="font-semibold block text-gray-500">Calculation Notes:</span>
                            <span x-text="detailsModal.data.notes"></span>
                        </div>
                    </template>
                </div>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="button" @click="detailsModal.open = false" class="px-4 py-2 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                    Close Details
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function commissionsHub() {
    return {
        activeTab: 'transactions',
        selectedIds: new Set(),
        selectedTotalAmount: 0,
        selectedCount: 0,

        singlePayModal: {
            open: false,
            data: {}
        },
        bulkPayModal: {
            open: false
        },
        empDisburseModal: {
            open: false,
            data: {}
        },
        cancelModal: {
            open: false,
            data: {}
        },
        detailsModal: {
            open: false,
            data: {}
        },

        isSelected(id) {
            return this.selectedIds.has(Number(id));
        },

        toggleSelectCommission(id, amount) {
            const numId = Number(id);
            const numAmount = parseFloat(amount) || 0;

            if (this.selectedIds.has(numId)) {
                this.selectedIds.delete(numId);
                this.selectedTotalAmount = Math.max(0, this.selectedTotalAmount - numAmount);
            } else {
                this.selectedIds.add(numId);
                this.selectedTotalAmount += numAmount;
            }
            this.selectedCount = this.selectedIds.size;
        },

        toggleSelectAll(e) {
            const checkboxes = document.querySelectorAll('.commission-row-checkbox');
            if (e.target.checked) {
                checkboxes.forEach(cb => {
                    const id = Number(cb.value);
                    const amount = parseFloat(cb.getAttribute('data-amount')) || 0;
                    if (!this.selectedIds.has(id)) {
                        this.selectedIds.add(id);
                        this.selectedTotalAmount += amount;
                    }
                });
            } else {
                this.deselectAll();
            }
            this.selectedCount = this.selectedIds.size;
        },

        deselectAll() {
            this.selectedIds.clear();
            this.selectedTotalAmount = 0;
            this.selectedCount = 0;
            const checkboxes = document.querySelectorAll('.commission-row-checkbox');
            checkboxes.forEach(cb => cb.checked = false);
        },

        isAllSelected() {
            const checkboxes = document.querySelectorAll('.commission-row-checkbox');
            return checkboxes.length > 0 && Array.from(checkboxes).every(cb => this.selectedIds.has(Number(cb.value)));
        },

        openSinglePayModal(data) {
            this.singlePayModal.data = data;
            this.singlePayModal.open = true;
        },

        openBulkPayModal() {
            if (this.selectedCount === 0) return;
            this.bulkPayModal.open = true;
        },

        openEmployeeDisburseModal(data) {
            this.empDisburseModal.data = data;
            this.empDisburseModal.open = true;
        },

        openCancelModal(data) {
            this.cancelModal.data = data;
            this.cancelModal.open = true;
        },

        openDetailsModal(data) {
            this.detailsModal.data = data;
            this.detailsModal.open = true;
        },

        formatCurrency(val) {
            return (parseFloat(val) || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    };
}
</script>
@endsection
