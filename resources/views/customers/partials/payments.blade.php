@php
    $fin = $financialSummary ?? $customer->getFinancialSummary();
    $customerService = app(\App\Modules\Crm\Services\CustomerService::class);
    $paymentTransactions = $paymentTransactions ?? $customerService->getCustomerPaymentTransactions($customer);
    $moneyReceipts = $moneyReceipts ?? $customerService->getCustomerMoneyReceipts($customer);
    $totalMoneyIn = $totalMoneyIn ?? (float) $paymentTransactions->where('direction', 'in')->where('status', 'completed')->sum('amount');
    $totalMoneyOut = $totalMoneyOut ?? (float) $paymentTransactions->where('direction', 'out')->where('status', 'completed')->sum('amount');
    $netBalance = $totalMoneyIn - $totalMoneyOut;

    // Grouping by method for method breakdown
    $methodBreakdown = [];
    foreach ($paymentTransactions as $tx) {
        if ($tx->status !== 'completed') {
            continue;
        }
        $mKey = strtolower($tx->payment_method ?? 'cash');
        if (str_starts_with($mKey, 'bank')) {
            $mKey = 'bank';
        }
        if (!isset($methodBreakdown[$mKey])) {
            $methodBreakdown[$mKey] = [
                'label' => $tx->payment_method_label,
                'key' => $mKey,
                'in' => 0.0,
                'out' => 0.0,
                'count' => 0,
            ];
        }
        if ($tx->direction === 'in') {
            $methodBreakdown[$mKey]['in'] += (float) $tx->amount;
        } else {
            $methodBreakdown[$mKey]['out'] += (float) $tx->amount;
        }
        $methodBreakdown[$mKey]['count']++;
    }
@endphp

<div class="space-y-6">
    <!-- Executive Cash Flow & Financial Intelligence Grid -->
    <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 rounded-2xl shadow-xl text-white p-6 relative overflow-hidden border border-slate-700">
        <div class="absolute top-0 right-0 -mt-8 -mr-8 w-48 h-48 bg-orange-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 -mb-8 -ml-8 w-48 h-48 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-700/80 mb-6">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-orange-500/20 border border-orange-500/30 rounded-xl flex items-center justify-center text-orange-400 shadow-xs">
                    <i class="fas fa-chart-line text-lg"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-white flex items-center gap-2">
                        Cash Flow & Financial Intelligence
                    </h2>
                    <p class="text-xs text-slate-400">Reconciled real-time metrics across purchases, payments, returns, and dues</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="switchTab('ledger')" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-600 text-xs font-semibold text-slate-200 rounded-lg transition-colors flex items-center gap-1.5">
                    <i class="fas fa-book text-orange-400"></i> Full Ledger
                </button>
            </div>
        </div>

        <!-- Metrics Cards Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <!-- 1. Total Cash Inflow -->
            <div class="p-3.5 bg-slate-800/80 border border-slate-700/70 rounded-xl">
                <span class="text-[11px] font-medium text-slate-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Total Cash Inflow
                </span>
                <div class="text-lg font-bold text-emerald-400 mt-1">
                    {{ number_format($fin['total_inflow'], 2) }} <span class="text-[10px] font-normal text-slate-400">BDT</span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1 flex items-center gap-1">
                    <i class="fas fa-arrow-down text-emerald-400 text-[9px]"></i> Payments received
                </p>
            </div>

            <!-- 2. Gross Purchases / Invoiced -->
            <div class="p-3.5 bg-slate-800/80 border border-slate-700/70 rounded-xl">
                <span class="text-[11px] font-medium text-slate-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-blue-400"></span> Gross Invoiced
                </span>
                <div class="text-lg font-bold text-white mt-1">
                    {{ number_format($fin['total_invoiced'], 2) }} <span class="text-[10px] font-normal text-slate-400">BDT</span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">
                    {{ $fin['total_orders'] }} completed {{ $fin['total_orders'] === 1 ? 'order' : 'orders' }}
                </p>
            </div>

            <!-- 3. Returns & Adjustments -->
            <div class="p-3.5 bg-slate-800/80 border border-slate-700/70 rounded-xl">
                <span class="text-[11px] font-medium text-slate-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span> Returns & Claims
                </span>
                <div class="text-lg font-bold text-amber-400 mt-1">
                    {{ number_format($fin['total_returns'], 2) }} <span class="text-[10px] font-normal text-slate-400">BDT</span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">
                    {{ $fin['returns_count'] }} return {{ $fin['returns_count'] === 1 ? 'voucher' : 'vouchers' }}
                </p>
            </div>

            <!-- 4. Net Cash Retained -->
            <div class="p-3.5 bg-slate-800/80 border border-slate-700/70 rounded-xl">
                <span class="text-[11px] font-medium text-slate-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-indigo-400"></span> Net Retained Cash
                </span>
                <div class="text-lg font-bold text-indigo-300 mt-1">
                    {{ number_format($fin['net_cash_flow'], 2) }} <span class="text-[10px] font-normal text-slate-400">BDT</span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">
                    Inflows &minus; Cash refunds
                </p>
            </div>
        </div>

        <!-- Secondary Financial Status Bar -->
        <div class="mt-4 pt-3.5 border-t border-slate-700/80 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="flex items-center justify-between p-2.5 bg-slate-900/60 rounded-lg border border-slate-800">
                <span class="text-slate-400 font-medium">Outstanding Due:</span>
                <div class="flex items-center gap-2">
                    <span class="font-bold {{ $fin['total_due'] > 0 ? 'text-rose-400' : 'text-slate-300' }}">
                        {{ number_format($fin['total_due'], 2) }} BDT
                    </span>
                    @if($fin['total_due'] > 0 && auth()->user()?->hasPermission('customers.edit'))
                        <button type="button" onclick="openDueAmountPaymentModal('smart_all')" class="px-2.5 py-1 bg-orange-500/20 hover:bg-orange-500/30 text-orange-300 border border-orange-500/40 rounded-lg text-2xs font-bold transition-colors">
                            <i class="fas fa-hand-holding-dollar mr-1"></i>Collect Due
                        </button>
                    @endif
                </div>
            </div>
            <div class="flex items-center justify-between p-2.5 bg-slate-900/60 rounded-lg border border-slate-800">
                <span class="text-slate-400 font-medium">Store Credit Balance:</span>
                <span class="font-bold text-emerald-400">
                    {{ number_format($fin['store_credit_balance'], 2) }} BDT
                </span>
            </div>
            <div class="flex items-center justify-between p-2.5 bg-slate-900/60 rounded-lg border border-slate-800">
                <span class="text-slate-400 font-medium">Spendable Funds:</span>
                <span class="font-bold text-purple-300">
                    {{ number_format($fin['spendable_balance'], 2) }} BDT
                </span>
            </div>
        </div>
    </div>
    <!-- Payments Header -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-emerald-500 to-green-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-money-bill-wave text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Payment & Transaction History</h2>
                    <p class="text-sm text-gray-600">Complete summary of Money IN & Money OUT for {{ $customer->name }}</p>
                </div>
            </div>
            <div class="text-right">
                <span class="text-xs text-gray-500 block">Total Transactions</span>
                <span class="text-lg font-bold text-gray-800">{{ number_format($paymentTransactions->count()) }}</span>
            </div>
        </div>

        <!-- 1. Top Summary Cards (Money IN vs Money OUT) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Total Money IN -->
            <div class="p-4 rounded-xl bg-gradient-to-br from-green-50 to-emerald-100/60 border border-green-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-green-700 mb-1">Money IN</p>
                    <p class="text-2xl font-bold text-green-800">{{ number_format($fin['total_inflow'], 2) }} <span class="text-xs font-medium">BDT</span></p>
                    <p class="text-[11px] text-green-600 mt-1"><i class="fas fa-check-circle mr-1"></i> Received Payments</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-green-500/10 text-green-600 flex items-center justify-center text-xl font-bold">
                    <i class="fas fa-arrow-down"></i>
                </div>
            </div>

            <!-- Total Money OUT -->
            <div class="p-4 rounded-xl bg-gradient-to-br from-red-50 to-rose-100/60 border border-red-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-red-700 mb-1">Money OUT</p>
                    <p class="text-2xl font-bold text-red-800">{{ number_format($fin['total_outflow'], 2) }} <span class="text-xs font-medium">BDT</span></p>
                    <p class="text-[11px] text-red-600 mt-1"><i class="fas fa-undo mr-1"></i> Cash / Bank Refunds</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-red-500/10 text-red-600 flex items-center justify-center text-xl font-bold">
                    <i class="fas fa-arrow-up"></i>
                </div>
            </div>

            <!-- Net Balance -->
            <div class="p-4 rounded-xl bg-gradient-to-br from-blue-50 to-indigo-100/60 border border-blue-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-blue-700 mb-1">Net Cash Flow</p>
                    <p class="text-2xl font-bold {{ $fin['net_cash_flow'] >= 0 ? 'text-blue-800' : 'text-rose-700' }}">
                        {{ number_format($fin['net_cash_flow'], 2) }} <span class="text-xs font-medium">BDT</span>
                    </p>
                    <p class="text-[11px] text-blue-600 mt-1">Total IN minus OUT</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-blue-500/10 text-blue-600 flex items-center justify-center text-xl font-bold">
                    <i class="fas fa-scale-balanced"></i>
                </div>
            </div>

            <!-- Current Due Balance -->
            <div class="p-4 rounded-xl bg-gradient-to-br from-amber-50 to-yellow-100/60 border border-amber-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-amber-700 mb-1">Current Due</p>
                    <p class="text-2xl font-bold {{ $fin['total_due'] > 0 ? 'text-rose-700' : 'text-amber-800' }}">
                        {{ number_format($fin['total_due'], 2) }} <span class="text-xs font-medium">BDT</span>
                    </p>
                    <p class="text-[11px] text-amber-600 mt-1">Total Outstanding Due</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-amber-500/10 text-amber-600 flex items-center justify-center text-xl font-bold">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
            </div>
        </div>

        <!-- 2. Payment Method Breakdown -->
        @if(count($methodBreakdown) > 0)
        <div class="mb-6 bg-gray-50/80 rounded-xl p-4 border border-gray-200">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-3 flex items-center gap-2">
                <i class="fas fa-wallet text-indigo-500"></i> Payment Methods Breakdown
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($methodBreakdown as $m)
                @php
                    $mName = strtolower($m['key']);
                    $iconClass = 'fa-exchange-alt text-gray-500';
                    $bgBadge = 'bg-gray-100 text-gray-700';

                    if (str_contains($mName, 'cash')) {
                        $iconClass = 'fa-money-bill-alt text-emerald-600';
                        $bgBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    } elseif (str_contains($mName, 'bkash')) {
                        $iconClass = 'fa-mobile-alt text-pink-600';
                        $bgBadge = 'bg-pink-50 text-pink-700 border-pink-200';
                    } elseif (str_contains($mName, 'nagad')) {
                        $iconClass = 'fa-mobile-alt text-orange-600';
                        $bgBadge = 'bg-orange-50 text-orange-700 border-orange-200';
                    } elseif (str_contains($mName, 'rocket')) {
                        $iconClass = 'fa-mobile-alt text-purple-600';
                        $bgBadge = 'bg-purple-50 text-purple-700 border-purple-200';
                    } elseif (str_contains($mName, 'bank')) {
                        $iconClass = 'fa-university text-blue-600';
                        $bgBadge = 'bg-blue-50 text-blue-700 border-blue-200';
                    } elseif (str_contains($mName, 'card')) {
                        $iconClass = 'fa-credit-card text-indigo-600';
                        $bgBadge = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                    } elseif (str_contains($mName, 'store_credit')) {
                        $iconClass = 'fa-coins text-amber-600';
                        $bgBadge = 'bg-amber-50 text-amber-700 border-amber-200';
                    }
                @endphp
                <div class="bg-white rounded-lg p-3 border border-gray-200 shadow-2xs flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold border {{ $bgBadge }}">
                            <i class="fas {{ $iconClass }} mr-1.5"></i> {{ $m['label'] }}
                        </span>
                        <span class="text-[11px] font-medium text-gray-400">{{ $m['count'] }} tx</span>
                    </div>
                    <div class="space-y-0.5 text-xs">
                        <div class="flex justify-between items-center text-green-700 font-medium">
                            <span>IN:</span>
                            <span>{{ number_format($m['in'], 2) }} BDT</span>
                        </div>
                        @if($m['out'] > 0)
                        <div class="flex justify-between items-center text-red-600 font-medium">
                            <span>OUT:</span>
                            <span>{{ number_format($m['out'], 2) }} BDT</span>
                        </div>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Due Payment Money Receipts (বকেয়া আদায়ের মানি রিসিট সমূহ) -->
        @if(isset($moneyReceipts) && $moneyReceipts->isNotEmpty())
        <div class="mb-6 bg-white rounded-xl p-5 border border-emerald-200 shadow-2xs">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-emerald-100">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center text-sm shadow-2xs">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                            Due Payment Money Receipts
                            <span class="px-2 py-0.5 rounded-full text-2xs font-extrabold bg-emerald-100 text-emerald-800">{{ $moneyReceipts->count() }}</span>
                        </h3>
                        <p class="text-xs text-slate-500">Official collected money receipts for customer due payments (Print / Download anytime)</p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase tracking-wider">
                        <tr>
                            <th class="py-2.5 pl-4 pr-3 text-left">Date & Time</th>
                            <th class="px-3 py-2.5 text-left">Receipt #</th>
                            <th class="px-3 py-2.5 text-left">Payment Method</th>
                            <th class="px-3 py-2.5 text-left">Settled Invoices</th>
                            <th class="px-3 py-2.5 text-right">Collected Amount</th>
                            <th class="px-3 py-2.5 text-right pr-4">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($moneyReceipts as $mr)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-2.5 pl-4 pr-3 text-slate-600 whitespace-nowrap font-medium">
                                {{ $mr->date instanceof \Carbon\Carbon ? $mr->date->format('d M, Y - h:i A') : \Carbon\Carbon::parse($mr->date)->format('d M, Y - h:i A') }}
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap font-mono font-bold text-slate-700">
                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-800 text-2xs">
                                    {{ $mr->receipt_number }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-2xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fas fa-money-bill-wave mr-1 text-emerald-500"></i> {{ $mr->payment_method_label }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($mr->settled_orders as $ord)
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-2xs font-mono font-semibold">
                                            {{ $ord }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap font-mono font-extrabold text-emerald-600 text-sm">
                                {{ number_format($mr->amount, 2) }} <span class="text-2xs font-bold text-emerald-500">BDT</span>
                                @if(isset($mr->settlement_adjustment) && $mr->settlement_adjustment > 0)
                                    <span class="block text-3xs font-semibold text-amber-700 font-mono" title="Payment Difference Settled">
                                        + {{ number_format($mr->settlement_adjustment, 2) }} Settled
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap pr-4">
                                <a href="{{ $mr->receipt_url }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-2xs font-bold shadow-2xs transition-colors">
                                    <i class="fas fa-print text-emerald-400"></i> Print Money Receipt
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- 3. Filter Bar -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4 pt-2 border-t border-gray-100">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <label class="text-xs font-semibold text-gray-500 block mb-1">Direction Filter</label>
                    <select id="paymentDirectionFilter" onchange="applyPaymentFilters()" class="rounded-lg border-gray-300 shadow-2xs focus:border-green-500 focus:ring-green-500 text-sm py-1.5 px-3">
                        <option value="">All Transactions</option>
                        <option value="in">Money IN (Received)</option>
                        <option value="out">Money OUT (Refunds Paid)</option>
                        <option value="credit">Store Credit</option>
                        <option value="adjustment">Adjustments</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500 block mb-1">Payment Method</label>
                    <select id="paymentMethodFilter" onchange="applyPaymentFilters()" class="rounded-lg border-gray-300 shadow-2xs focus:border-green-500 focus:ring-green-500 text-sm py-1.5 px-3">
                        <option value="">All Methods</option>
                        @foreach($methodBreakdown as $mKey => $mVal)
                            <option value="{{ $mKey }}">{{ $mVal['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="w-full sm:w-64">
                <label class="text-xs font-semibold text-gray-500 block mb-1">Search Transactions</label>
                <div class="relative">
                    <input type="text" id="paymentSearchInput" onkeyup="applyPaymentFilters()" placeholder="Search Ref, Note, User..."
                        class="w-full rounded-lg border-gray-300 shadow-2xs focus:border-green-500 focus:ring-green-500 text-sm py-1.5 pl-8 pr-3">
                    <i class="fas fa-search absolute left-2.5 top-2.5 text-gray-400 text-xs"></i>
                </div>
            </div>
        </div>

        <!-- 4. Transactions List Table -->
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3 pl-4 pr-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider sm:pl-6">Date & Time</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Ref / Order #</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Type</th>
                        <th scope="col" class="px-3 py-3 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">Direction</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Payment Method</th>
                        <th scope="col" class="px-3 py-3 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Amount</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Note / Ref</th>
                        <th scope="col" class="px-3 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Processed By</th>
                        <th scope="col" class="px-3 py-3 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Receipt</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse($paymentTransactions as $transaction)
                    @php
                        $mKey = strtolower($transaction->payment_method ?? 'cash');
                        if (str_starts_with($mKey, 'bank')) {
                            $mKey = 'bank';
                        }
                        $methodIcon = 'fa-exchange-alt text-gray-400';
                        if (str_contains($mKey, 'cash')) {
                            $methodIcon = 'fa-money-bill-alt text-emerald-600';
                        } elseif (str_contains($mKey, 'bkash')) {
                            $methodIcon = 'fa-mobile-alt text-pink-600';
                        } elseif (str_contains($mKey, 'nagad')) {
                            $methodIcon = 'fa-mobile-alt text-orange-600';
                        } elseif (str_contains($mKey, 'rocket')) {
                            $methodIcon = 'fa-mobile-alt text-purple-600';
                        } elseif (str_contains($mKey, 'bank')) {
                            $methodIcon = 'fa-university text-blue-600';
                        } elseif (str_contains($mKey, 'card')) {
                            $methodIcon = 'fa-credit-card text-indigo-600';
                        } elseif (str_contains($mKey, 'store_credit')) {
                            $methodIcon = 'fa-coins text-amber-600';
                        }
                    @endphp
                    <tr class="hover:bg-gray-50/80 transition-colors payment-row"
                        data-direction="{{ $transaction->direction }}"
                        data-method="{{ $mKey }}"
                        data-search="{{ strtolower($transaction->reference . ' ' . $transaction->type . ' ' . $transaction->note . ' ' . $transaction->creator . ' ' . $transaction->payment_method_label) }}">
                        
                        <td class="whitespace-nowrap py-3 pl-4 pr-3 text-xs text-gray-600 sm:pl-6">
                            {{ \Carbon\Carbon::parse($transaction->date)->format('M d, Y') }}
                            <span class="text-gray-400 text-[11px] block">{{ \Carbon\Carbon::parse($transaction->date)->format('h:i A') }}</span>
                        </td>

                        <td class="whitespace-nowrap px-3 py-3 text-xs font-semibold text-gray-900">
                            {{ $transaction->reference }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-3 text-xs">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">
                                {{ $transaction->type }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-3 py-3 text-xs text-center">
                            @if($transaction->direction === 'in')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800">
                                    <i class="fas fa-arrow-down mr-1"></i> IN
                                </span>
                            @elseif($transaction->direction === 'out')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-800">
                                    <i class="fas fa-arrow-up mr-1"></i> OUT
                                </span>
                            @elseif($transaction->direction === 'credit')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                    <i class="fas fa-coins mr-1"></i> CREDIT
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                                    <i class="fas fa-sliders-h mr-1"></i> ADJUST
                                </span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-3 py-3 text-xs">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-50 border border-gray-200 text-gray-700">
                                <i class="fas {{ $methodIcon }} mr-1.5"></i>
                                {{ $transaction->payment_method_label }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-3 py-3 text-xs text-right font-bold {{ $transaction->direction === 'in' ? 'text-green-600' : ($transaction->direction === 'out' ? 'text-red-600' : ($transaction->direction === 'credit' ? 'text-amber-600' : 'text-slate-600')) }}">
                            {{ $transaction->direction === 'in' ? '+' : ($transaction->direction === 'out' ? '-' : '') }}{{ number_format($transaction->amount, 2) }} BDT
                        </td>

                        <td class="px-3 py-3 text-xs text-gray-600 max-w-xs truncate" title="{{ $transaction->note }}">
                            {{ $transaction->note ?: '-' }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-3 text-xs text-gray-500">
                            <i class="fas fa-user-circle mr-1 text-gray-400"></i> {{ $transaction->creator }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-3 text-xs text-right">
                            @if(!empty($transaction->receipt_url))
                                <a href="{{ $transaction->receipt_url }}" target="_blank" class="inline-flex items-center px-2.5 py-1 text-2xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 hover:text-slate-900 rounded-lg border border-slate-200 shadow-2xs transition-colors" title="Print Receipt / Voucher">
                                    <i class="fas fa-print mr-1 text-slate-500"></i> Receipt
                                </a>
                            @else
                                <span class="text-slate-300 text-2xs">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-sm text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center text-gray-400 mb-3">
                                    <i class="fas fa-money-bill-wave text-2xl"></i>
                                </div>
                                <p class="font-semibold text-gray-700">No payment transactions found</p>
                                <p class="text-xs text-gray-400 mt-1">There are no completed payments, return refunds, or due transactions for this customer yet.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function applyPaymentFilters() {
    var dir = document.getElementById('paymentDirectionFilter').value.toLowerCase();
    var method = document.getElementById('paymentMethodFilter').value.toLowerCase();
    var search = document.getElementById('paymentSearchInput').value.toLowerCase().trim();

    document.querySelectorAll('.payment-row').forEach(function(row) {
        var rowDir = (row.dataset.direction || '').toLowerCase();
        var rowMethod = (row.dataset.method || '').toLowerCase();
        var rowSearch = (row.dataset.search || '').toLowerCase();

        var matchDir = !dir || rowDir === dir;
        var matchMethod = !method || rowMethod === method;
        var matchSearch = !search || rowSearch.indexOf(search) !== -1;

        if (matchDir && matchMethod && matchSearch) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>
