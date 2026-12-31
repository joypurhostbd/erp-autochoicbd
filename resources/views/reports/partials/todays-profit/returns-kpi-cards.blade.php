@php
    $currency = \App\Models\Setting::getValue('currency', 'BDT');
    $summary = $report->summary ?? null;
    $s = $summary ? $summary->toArray() : [
        'sales_returns' => 0,
        'return_quantity' => 0,
        'cogs_reversed' => 0,
        'refunded_paid' => 0,
        'store_credit' => 0,
        'return_profit_impact' => 0,
    ];
@endphp

<div class="mb-6">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center">
            <i class="fas fa-undo-alt text-rose-500 mr-2"></i> Returns & Refunds Summary Today
        </h2>
        <span class="text-xs text-gray-500 font-medium">Accounting & Settlement Breakdown</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4" id="todays-profit-returns-kpi-cards">
        <!-- Card 1: Sales Returns -->
        <div class="bg-white rounded-2xl border border-rose-200/80 p-4 shadow-soft relative overflow-hidden group hover:border-rose-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-700">Sales Returns</span>
                <span class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i class="fas fa-undo text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-xl font-bold text-rose-900 tabular-nums">
                @include('reports.partials.todays-profit.amount', ['amount' => $s['sales_returns'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-rose-600 hover:text-rose-800'])
            </div>
            <p class="text-[11px] text-gray-500 mt-1">Total Net Return Value</p>
        </div>

        <!-- Card 2: Return Qty -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-4 shadow-soft relative overflow-hidden group hover:border-amber-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Return Qty</span>
                <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fas fa-box-open text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900 tabular-nums">
                {{ number_format($s['return_quantity'], 2) }}
            </div>
            <p class="text-[11px] text-gray-500 mt-1">Returned Items Count</p>
        </div>

        <!-- Card 3: COGS Reversed -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-4 shadow-soft relative overflow-hidden group hover:border-emerald-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700">COGS Reversed</span>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fas fa-level-up-alt text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-xl font-bold text-emerald-700 tabular-nums">
                @include('reports.partials.todays-profit.amount', ['amount' => $s['cogs_reversed'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-emerald-600 hover:text-emerald-800'])
            </div>
            <p class="text-[11px] text-gray-500 mt-1">Cost Added to Stock</p>
        </div>

        <!-- Card 4: Refunded Paid -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-4 shadow-soft relative overflow-hidden group hover:border-blue-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-blue-700">Refunded Paid</span>
                <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fas fa-hand-holding-usd text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-xl font-bold text-blue-800 tabular-nums">
                @include('reports.partials.todays-profit.amount', ['amount' => $s['refunded_paid'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-blue-600 hover:text-blue-800'])
            </div>
            <p class="text-[11px] text-gray-500 mt-1">Cash/Bank Paid Out</p>
        </div>

        <!-- Card 5: Store Credit -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-4 shadow-soft relative overflow-hidden group hover:border-purple-300 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-purple-700">Store Credit</span>
                <span class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i class="fas fa-wallet text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-xl font-bold text-purple-800 tabular-nums">
                @include('reports.partials.todays-profit.amount', ['amount' => $s['store_credit'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-purple-600 hover:text-purple-800'])
            </div>
            <p class="text-[11px] text-gray-500 mt-1">Customer Credit Issued</p>
        </div>

        <!-- Card 6: Return Profit Impact -->
        <div class="bg-white rounded-2xl border {{ $s['return_profit_impact'] < 0 ? 'border-rose-300 bg-rose-50/20' : 'border-emerald-300 bg-emerald-50/20' }} p-4 shadow-soft relative overflow-hidden group transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider {{ $s['return_profit_impact'] < 0 ? 'text-rose-700' : 'text-emerald-700' }}">Profit Impact</span>
                <span class="w-10 h-10 rounded-xl {{ $s['return_profit_impact'] < 0 ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600' }} flex items-center justify-center">
                    <i class="fas {{ $s['return_profit_impact'] < 0 ? 'fa-arrow-down' : 'fa-arrow-up' }} text-sm"></i>
                </span>
            </div>
            <div class="mt-3 text-xl font-black {{ $s['return_profit_impact'] < 0 ? 'text-rose-700' : 'text-emerald-700' }} tabular-nums">
                @include('reports.partials.todays-profit.amount', ['amount' => $s['return_profit_impact'], 'pinVerified' => $pinVerified, 'buttonClass' => $s['return_profit_impact'] < 0 ? 'text-rose-700 hover:text-rose-900' : 'text-emerald-700 hover:text-emerald-900'])
            </div>
            <p class="text-[11px] text-gray-600 font-medium mt-1">- Sales Ret. + COGS Rev.</p>
        </div>
    </div>
</div>
