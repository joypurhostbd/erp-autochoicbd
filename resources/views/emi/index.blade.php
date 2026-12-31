@extends('layouts.app')

@section('title', 'EMI Collection')

@section('content')
<div class="py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center space-x-3.5">
            <div class="flex items-center justify-center w-11 h-11 rounded-xl bg-amber-500 text-white shadow-md shadow-amber-500/20 shrink-0">
                <i class="fas fa-wallet text-lg"></i>
            </div>
            <div>
                <div class="flex items-center space-x-2">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">EMI Collection</h1>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                        Receivables
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Active EMI accounts, receivables tracking, and installment collection</p>
            </div>
        </div>

        <!-- Quick Actions & Navigation -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('emi.plans.index') }}" class="inline-flex items-center justify-center rounded-xl bg-amber-600 hover:bg-amber-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:shadow transition-all cursor-pointer">
                <i class="fas fa-calendar-alt mr-1.5 text-xs"></i>
                <span>Manage EMI Plans</span>
            </a>

            <div class="inline-flex items-center bg-white border border-slate-200 rounded-xl p-0.5 shadow-2xs">
                <a href="{{ route('emi.reports.active') }}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-slate-700 hover:text-amber-700 hover:bg-amber-50/60 rounded-lg transition-colors" title="View Active EMI Report">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                    Active
                </a>
                <a href="{{ route('emi.reports.overdue') }}" class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 rounded-lg transition-colors" title="View Overdue EMI Report">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5 animate-pulse"></span>
                    Overdue
                </a>
                <a href="{{ route('emi.reports.completed') }}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-slate-700 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition-colors" title="View Completed EMI Report">
                    Completed
                </a>
                <a href="{{ route('emi.reports.profit') }}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-slate-700 hover:text-amber-700 hover:bg-amber-50/60 rounded-lg transition-colors" title="View EMI Profit Report">
                    Profit
                </a>
            </div>

            <a href="{{ route('sales-orders.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:text-slate-900 transition-colors">
                <i class="fas fa-file-invoice mr-1.5 text-slate-400"></i>
                <span>Sales Orders</span>
            </a>
        </div>
    </div>

    @php
        $totalRemaining = $totalRemaining ?? $orders->sum('emi_remaining_balance');
    @endphp

    <!-- Stats KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        <!-- Card 1: Active Accounts -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4.5 shadow-2xs hover:shadow-xs transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center space-x-1.5 text-xs font-medium text-slate-500">
                        <span>Active EMI Accounts</span>
                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700">Live</span>
                    </div>
                    <p class="text-2xl font-bold font-mono text-slate-900 mt-1.5">{{ number_format($orders->total()) }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Orders with pending installments</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-slate-600 shrink-0">
                    <i class="fas fa-users text-lg"></i>
                </div>
            </div>
        </div>

        <!-- Card 2: Total Remaining Balance -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4.5 shadow-2xs hover:shadow-xs transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center space-x-1.5 text-xs font-medium text-slate-500">
                        <span>Total Outstanding Receivables</span>
                    </div>
                    <div class="flex items-baseline space-x-1.5 mt-1.5">
                        <span class="text-xs font-bold text-amber-700">{{ $storeCurrency ?? 'BDT' }}</span>
                        <span class="text-2xl font-bold font-mono text-amber-700 tracking-tight">{{ number_format($totalRemaining, 2) }}</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5">Total uncollected installment capital</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 flex items-center justify-center text-amber-600 shrink-0">
                    <i class="fas fa-coins text-lg"></i>
                </div>
            </div>
        </div>

        <!-- Card 3: Portfolio Health & Quick Reports -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4.5 shadow-2xs hover:shadow-xs transition-shadow sm:col-span-2 lg:col-span-1">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-slate-500">Portfolio Reports & Health</span>
                <i class="fas fa-chart-pie text-slate-400 text-xs"></i>
            </div>
            <div class="grid grid-cols-3 gap-2 mt-1">
                <a href="{{ route('emi.reports.overdue') }}" class="flex flex-col p-2 bg-rose-50/60 hover:bg-rose-100/60 border border-rose-200/60 rounded-xl transition-colors text-center">
                    <span class="text-[10px] uppercase font-bold text-rose-700">Overdue</span>
                    <span class="text-xs font-semibold text-rose-900 mt-0.5 flex items-center justify-center">
                        View <i class="fas fa-chevron-right ml-1 text-[9px]"></i>
                    </span>
                </a>
                <a href="{{ route('emi.reports.active') }}" class="flex flex-col p-2 bg-emerald-50/60 hover:bg-emerald-100/60 border border-emerald-200/60 rounded-xl transition-colors text-center">
                    <span class="text-[10px] uppercase font-bold text-emerald-700">Active</span>
                    <span class="text-xs font-semibold text-emerald-900 mt-0.5 flex items-center justify-center">
                        Report <i class="fas fa-chevron-right ml-1 text-[9px]"></i>
                    </span>
                </a>
                <a href="{{ route('emi.reports.profit') }}" class="flex flex-col p-2 bg-amber-50/60 hover:bg-amber-100/60 border border-amber-200/60 rounded-xl transition-colors text-center">
                    <span class="text-[10px] uppercase font-bold text-amber-700">Profit</span>
                    <span class="text-xs font-semibold text-amber-900 mt-0.5 flex items-center justify-center">
                        Analysis <i class="fas fa-chevron-right ml-1 text-[9px]"></i>
                    </span>
                </a>
            </div>
        </div>
    </div>

    <!-- Search & Filter Console -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-3.5 mb-6">
        <form method="GET" action="{{ route('emi.index') }}" class="flex flex-col md:flex-row items-stretch md:items-center gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fas fa-search text-xs"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    placeholder="Search by order #, customer name, or phone number..." 
                    class="block w-full pl-9 pr-4 py-2 bg-slate-50/60 hover:bg-white focus:bg-white border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all shadow-2xs">
            </div>

            <div class="w-full md:w-56">
                <select name="emi_plan_id" class="block w-full py-2 px-3 bg-slate-50/60 hover:bg-white focus:bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all shadow-2xs">
                    <option value="">All EMI Plans</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" {{ request('emi_plan_id') == $plan->id ? 'selected' : '' }}>
                            {{ $plan->display_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="submit" class="flex-1 md:flex-none px-4 py-2 bg-amber-600 hover:bg-amber-700 active:scale-95 text-white rounded-xl text-xs font-semibold shadow-2xs hover:shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fas fa-filter text-[10px]"></i>
                    <span>Filter</span>
                </button>
                @if(request()->hasAny(['search', 'emi_plan_id', 'customer_id']))
                    <a href="{{ route('emi.index') }}" class="px-3.5 py-2 border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900 rounded-xl text-xs font-medium transition-colors shadow-2xs">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Active Orders Matrix -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        @if($orders->isEmpty())
            <div class="py-16 px-4 text-center">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-50 flex items-center justify-center mb-4 text-amber-600 shadow-2xs">
                    <i class="fas fa-wallet text-2xl"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">No Active EMI Orders Found</h3>
                <p class="text-xs text-slate-500 max-w-sm mx-auto mb-6">
                    @if(request()->hasAny(['search', 'emi_plan_id']))
                        No installment records match your current search filters. Try clearing your search parameters.
                    @else
                        There are currently no active EMI orders with remaining receivables in the system.
                    @endif
                </p>
                <div class="flex items-center justify-center gap-2">
                    @if(request()->hasAny(['search', 'emi_plan_id']))
                        <a href="{{ route('emi.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 transition-colors">
                            Clear Filters
                        </a>
                    @endif
                    <a href="{{ route('sales-orders.index') }}" class="inline-flex items-center rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-amber-700 transition-colors">
                        <i class="fas fa-file-invoice mr-1.5 text-xs"></i>
                        View Sales Orders
                    </a>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 text-[11px] uppercase tracking-wider font-semibold">
                            <th scope="col" class="px-5 py-3 text-left">Order & Customer</th>
                            <th scope="col" class="px-4 py-3 text-left">EMI Plan</th>
                            <th scope="col" class="px-4 py-3 text-right">Total Order</th>
                            <th scope="col" class="px-4 py-3 text-right">Paid Amount</th>
                            <th scope="col" class="px-4 py-3 text-right">Remaining Due</th>
                            <th scope="col" class="px-4 py-3 text-left">Next Due</th>
                            <th scope="col" class="px-5 py-3 text-left">Installment Timeline & Pay</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($orders as $order)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <!-- Order & Customer -->
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center space-x-2.5">
                                        <div class="w-8 h-8 rounded-lg bg-amber-100/70 text-amber-800 flex items-center justify-center font-bold text-xs shrink-0">
                                            {{ strtoupper(substr($order->customer->name ?? 'W', 0, 1)) }}
                                        </div>
                                        <div>
                                            <a href="{{ route('sales-orders.show', $order->id) }}" class="font-bold text-amber-700 hover:text-amber-800 hover:underline flex items-center space-x-1">
                                                <span>{{ $order->order_number }}</span>
                                                <i class="fas fa-arrow-up-right-from-square text-[9px] text-amber-500"></i>
                                            </a>
                                            <div class="text-slate-800 font-medium text-xs mt-0.5">{{ $order->customer->name ?? 'Walk-in Customer' }}</div>
                                            @if($order->customer && $order->customer->phone)
                                                <div class="text-[11px] text-slate-400 font-mono">{{ $order->customer->phone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- EMI Plan -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $order->emiPlan->display_name ?? '—' }}
                                    </span>
                                </td>

                                <!-- Total -->
                                <td class="px-4 py-3.5 text-right font-mono font-medium text-slate-700 whitespace-nowrap">
                                    {{ number_format($order->total_amount, 2) }} <span class="text-[10px] text-slate-400">{{ $storeCurrency ?? 'BDT' }}</span>
                                </td>

                                <!-- Paid -->
                                <td class="px-4 py-3.5 text-right font-mono font-semibold text-emerald-700 whitespace-nowrap">
                                    {{ number_format($order->paid_amount, 2) }} <span class="text-[10px] text-slate-400">{{ $storeCurrency ?? 'BDT' }}</span>
                                </td>

                                <!-- Remaining Due -->
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <span class="font-mono font-bold text-amber-700">
                                        {{ number_format($order->emi_remaining_balance, 2) }}
                                    </span>
                                    <span class="text-[10px] text-amber-600">{{ $storeCurrency ?? 'BDT' }}</span>
                                </td>

                                <!-- Next Due -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($order->emi_next_due_date)
                                        @if($order->emi_next_due_date->isPast())
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                                                {{ $order->emi_next_due_date->format('M d, Y') }} (Overdue)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-xs font-medium">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span>
                                                {{ $order->emi_next_due_date->format('M d, Y') }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <!-- Installment Timeline & Actions -->
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1.5 max-w-md">
                                        @foreach($order->emiInstallments as $inst)
                                            @if($inst->status === \App\Modules\Sales\Models\EmiInstallment::STATUS_PAID)
                                                <a href="{{ route('emi.print-receipt', $inst->id) }}" target="_blank" title="View/Print Money Receipt"
                                                    class="inline-flex items-center rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 px-2 py-1 text-xs font-semibold transition-all shadow-2xs cursor-pointer">
                                                    <span>#{{ $inst->installment_number }}</span>
                                                    <i class="fas fa-check ml-1 text-emerald-600 text-[10px]"></i>
                                                </a>
                                            @elseif($inst->status === \App\Modules\Sales\Models\EmiInstallment::STATUS_PARTIALLY_PAID)
                                                <button type="button" 
                                                    onclick="openPayModal({{ $order->id }}, {{ $inst->id }}, '{{ $inst->due_date ? $inst->due_date->format('Y-m-d') : '' }}', {{ $inst->remainingAmount() }}, '{{ $inst->amount }}', '{{ $inst->paid_amount }}')" 
                                                    class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-semibold bg-indigo-50 text-indigo-800 hover:bg-indigo-100 border border-indigo-200 transition-all shadow-2xs cursor-pointer"
                                                    title="Partially Paid: {{ number_format($inst->paid_amount, 2) }} / {{ number_format($inst->amount, 2) }}">
                                                    <span>#{{ $inst->installment_number }} Part (Due: {{ number_format($inst->remainingAmount(), 0) }})</span>
                                                </button>
                                            @else
                                                <button type="button" 
                                                    onclick="openPayModal({{ $order->id }}, {{ $inst->id }}, '{{ $inst->due_date ? $inst->due_date->format('Y-m-d') : '' }}', {{ $inst->remainingAmount() }}, '{{ $inst->amount }}', '0.00')" 
                                                    class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-semibold transition-all shadow-2xs cursor-pointer {{ $inst->due_date && $inst->due_date->isPast() ? 'bg-rose-50 text-rose-800 hover:bg-rose-100 border border-rose-200' : 'bg-amber-50 text-amber-900 hover:bg-amber-100 border border-amber-200' }}">
                                                    <span>#{{ $inst->installment_number }} {{ $inst->due_date ? $inst->due_date->format('M d') : '' }}</span>
                                                    <span class="ml-1 font-mono text-[11px] opacity-80">({{ number_format($inst->remainingAmount(), 0) }})</span>
                                                </button>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 bg-slate-50/60 border-t border-slate-100">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Pay Installment Modal --}}
<div id="payEmiModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-slate-200 transition-all">
            <!-- Modal Header -->
            <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-amber-500 text-white flex items-center justify-center text-sm shadow-xs">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Pay EMI Installment</h3>
                        <p class="text-[11px] text-slate-500">Record customer installment payment</p>
                    </div>
                </div>
                <button type="button" onclick="closePayModal()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Modal Form -->
            <form id="payEmiForm" class="p-5">
                <input type="hidden" id="pay_order_id" name="order_id">
                <input type="hidden" id="pay_installment_id" name="installment_id">

                <!-- Installment Financial Context Box -->
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/80 mb-4 space-y-1.5 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Due Date:</span>
                        <span id="pay_due_date" class="font-semibold text-slate-900 font-mono"></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Installment Total:</span>
                        <span id="pay_total_display" class="font-mono font-medium text-slate-800"></span>
                    </div>
                    <div class="flex justify-between text-amber-900 font-bold pt-1.5 border-t border-slate-200/80">
                        <span>Remaining Due:</span>
                        <span class="font-mono"><span id="pay_amount_display"></span> {{ $storeCurrency ?? 'BDT' }}</span>
                    </div>
                </div>

                <div class="space-y-3.5">
                    <!-- Amount to Pay -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-slate-800">Amount to Pay</label>
                            <button type="button" onclick="document.getElementById('pay_amount').value = document.getElementById('pay_amount').max;" 
                                class="text-[11px] font-semibold text-amber-700 hover:text-amber-800 hover:underline cursor-pointer">
                                Pay Full Due
                            </button>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 font-bold text-xs">
                                {{ $storeCurrency ?? 'BDT' }}
                            </div>
                            <input type="number" id="pay_amount" name="amount" step="0.01" min="0.01" required 
                                class="block w-full pl-12 pr-3 py-2 bg-slate-50/60 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-sm font-mono font-bold text-slate-900 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all shadow-2xs text-right">
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div>
                        <label class="block text-xs font-bold text-slate-800 mb-1">Payment Method</label>
                        <select id="pay_method" name="payment_method" required class="block w-full px-3 py-2 bg-slate-50/60 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all shadow-2xs">
                            <option value="cash">Cash (নগদ টাকা)</option>
                            <option value="bkash">bKash (বিকাশ)</option>
                            <option value="nagad">Nagad (নগদ)</option>
                            <option value="rocket">Rocket (রকেট)</option>
                            <option value="card">Debit / Credit Card</option>
                            @foreach($banks as $bank)
                                <option value="bank_{{ $bank->id }}">{{ $bank->name }} (Bank)</option>
                            @endforeach
                            <option value="sslcommerz">SSLCommerz</option>
                        </select>
                    </div>

                    <!-- Reference Number -->
                    <div>
                        <label class="block text-xs font-bold text-slate-800 mb-1">Reference / TrxID (optional)</label>
                        <input type="text" id="pay_ref" name="reference_number" class="block w-full px-3 py-2 bg-slate-50/60 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all shadow-2xs" placeholder="e.g. bKash TrxID, Bank Cheque #">
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closePayModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex items-center px-4.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 active:scale-95 text-white text-xs font-semibold shadow-2xs hover:shadow-xs transition-all cursor-pointer">
                        <i class="fas fa-check mr-1.5 text-xs"></i>
                        <span>Record Payment</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Receipt Success Modal --}}
<div id="receiptSuccessModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl max-w-sm w-full p-6 text-center border border-slate-200">
            <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center text-xl mb-3.5 shadow-2xs">
                <i class="fas fa-check"></i>
            </div>
            <h3 class="text-base font-bold text-slate-900 mb-1">Payment Successful!</h3>
            <p class="text-xs text-slate-500 mb-5" id="receiptSuccessMessage">EMI installment payment recorded & General Ledger updated.</p>
            <div class="flex flex-col gap-2">
                <a id="receiptPrintLink" href="#" target="_blank" class="w-full py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-xl text-xs shadow-2xs transition-colors flex items-center justify-center gap-1.5">
                    <i class="fas fa-print"></i>
                    <span>Print Money Receipt</span>
                </a>
                <button type="button" onclick="window.location.reload()" class="w-full py-2.5 border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold rounded-xl text-xs transition-colors cursor-pointer">
                    Close & Refresh
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openPayModal(orderId, installmentId, dueDate, remainingAmount, totalAmount, paidAmount) {
    const rem = parseFloat(remainingAmount || 0);
    const tot = parseFloat(totalAmount || 0);
    const paid = parseFloat(paidAmount || 0);

    document.getElementById('pay_order_id').value = orderId;
    document.getElementById('pay_installment_id').value = installmentId;
    document.getElementById('pay_due_date').textContent = dueDate || '—';
    document.getElementById('pay_total_display').textContent = tot.toFixed(2) + ' (Paid: ' + paid.toFixed(2) + ')';
    document.getElementById('pay_amount_display').textContent = rem.toFixed(2);
    document.getElementById('pay_amount').value = rem.toFixed(2);
    document.getElementById('pay_amount').max = rem.toFixed(2);
    document.getElementById('payEmiModal').classList.remove('hidden');
}

function closePayModal() {
    document.getElementById('payEmiModal').classList.add('hidden');
}

document.getElementById('payEmiForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const orderId = document.getElementById('pay_order_id').value;
    const installmentId = document.getElementById('pay_installment_id').value;
    const form = this;
    const submitBtn = form.querySelector('button[type="submit"]');
    submitBtn.disabled = true;

    try {
        const payUrl = '{{ route("emi.pay-installment", ["orderId" => "__O__", "installmentId" => "__I__"]) }}'
            .replace('__O__', orderId).replace('__I__', installmentId);
        const res = await fetch(payUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                amount: parseFloat(document.getElementById('pay_amount').value),
                payment_method: document.getElementById('pay_method').value,
                reference_number: document.getElementById('pay_ref').value || null
            })
        });
        const data = await res.json().catch(() => ({}));
        if (data.success) {
            closePayModal();
            if (data.data && data.data.receipt_url) {
                document.getElementById('receiptPrintLink').href = data.data.receipt_url;
                document.getElementById('receiptSuccessMessage').textContent = data.message;
                document.getElementById('receiptSuccessModal').classList.remove('hidden');
            } else {
                window.location.reload();
            }
        } else {
            alert(data.message || 'Failed to record payment.');
            submitBtn.disabled = false;
        }
    } catch (err) {
        alert('Network error.');
        submitBtn.disabled = false;
    }
});
</script>
@endsection
