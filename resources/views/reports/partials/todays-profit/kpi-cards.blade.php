@php
    $currency = \App\Models\Setting::getValue('currency', 'BDT');
    $summary = $report->summary ?? null;
    $s = $summary ? $summary->toArray() : [
        'total_sales' => 0,
        'total_cost' => 0,
        'gross_profit' => 0,
        'total_discount' => 0,
        'coupon_discount' => 0,
        'round_off' => 0,
        'net_profit' => 0,
        'total_orders' => 0,
        'sold_quantity' => 0,
        'profit_margin' => 0,
    ];
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6" id="todays-profit-kpi-cards">
    <!-- Card 1: Total Sales -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-soft relative overflow-hidden group hover:border-emerald-300 transition-all">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Sales</span>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i class="fas fa-coins text-sm"></i>
            </span>
        </div>
        <div class="mt-3 text-2xl font-bold text-gray-900 tabular-nums">
            @include('reports.partials.todays-profit.amount', ['amount' => $s['total_sales'], 'pinVerified' => $pinVerified])
        </div>
        <p class="text-xs text-gray-500 mt-1">Final Sales Amount</p>
    </div>

    <!-- Card 2: Total Cost -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-soft relative overflow-hidden group hover:border-blue-300 transition-all">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Cost</span>
            <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fas fa-shopping-cart text-sm"></i>
            </span>
        </div>
        <div class="mt-3 text-2xl font-bold text-gray-900 tabular-nums">
            @include('reports.partials.todays-profit.amount', ['amount' => $s['total_cost'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-blue-500 hover:text-blue-700'])
        </div>
        <p class="text-xs text-gray-500 mt-1">Actual Product Cost</p>
    </div>

    <!-- Card 3: Gross Profit -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-soft relative overflow-hidden group hover:border-purple-300 transition-all">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Gross Profit</span>
            <span class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <i class="fas fa-chart-bar text-sm"></i>
            </span>
        </div>
        <div class="mt-3 text-2xl font-bold text-purple-700 tabular-nums">
            @include('reports.partials.todays-profit.amount', ['amount' => $s['gross_profit'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-purple-500 hover:text-purple-700'])
        </div>
        <p class="text-xs text-gray-500 mt-1">Net Sales - Product Cost</p>
    </div>

    <!-- Card 4: Total Discount -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-soft relative overflow-hidden group hover:border-amber-300 transition-all">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Discount</span>
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <i class="fas fa-percent text-sm"></i>
            </span>
        </div>
        <div class="mt-3 text-2xl font-bold text-amber-700 tabular-nums">
            @include('reports.partials.todays-profit.amount', ['amount' => $s['total_discount'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-amber-500 hover:text-amber-700'])
        </div>
        <p class="text-xs text-gray-500 mt-1">Item & Order Discounts</p>
    </div>

    <!-- Card 5: Coupon Discount -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-soft relative overflow-hidden group hover:border-rose-300 transition-all">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Coupon Discount</span>
            <span class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <i class="fas fa-ticket-alt text-sm"></i>
            </span>
        </div>
        <div class="mt-3 text-2xl font-bold text-rose-700 tabular-nums">
            @include('reports.partials.todays-profit.amount', ['amount' => $s['coupon_discount'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-rose-500 hover:text-rose-700'])
        </div>
        <p class="text-xs text-gray-500 mt-1">Order Coupons Applied</p>
    </div>

    <!-- Card 6: Round Off -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-soft relative overflow-hidden group hover:border-indigo-300 transition-all">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Round Off</span>
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i class="fas fa-calculator text-sm"></i>
            </span>
        </div>
        <div class="mt-3 text-2xl font-bold text-indigo-700 tabular-nums">
            @include('reports.partials.todays-profit.amount', ['amount' => $s['round_off'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-indigo-500 hover:text-indigo-700'])
        </div>
        <p class="text-xs text-gray-500 mt-1">Accounting Adjustment</p>
    </div>

    <!-- Card 7: Net Profit -->
    <div class="bg-gradient-to-br from-emerald-600 to-teal-700 text-white rounded-2xl p-4 shadow-soft relative overflow-hidden col-span-1 sm:col-span-2 lg:col-span-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-emerald-100">Net Profit</span>
            <span class="w-10 h-10 rounded-xl bg-white/20 text-white flex items-center justify-center">
                <i class="fas fa-chart-line text-sm"></i>
            </span>
        </div>
        <div class="mt-3 text-2xl font-bold text-white tabular-nums">
            @include('reports.partials.todays-profit.amount', ['amount' => $s['net_profit'], 'pinVerified' => $pinVerified, 'buttonClass' => 'text-emerald-200 hover:text-white'])
        </div>
        <div class="mt-2 flex items-center justify-between text-xs text-emerald-100 font-medium">
            <span>Profit Margin:</span>
            <span class="bg-white/20 px-1.5 py-0.5 rounded font-bold" id="kpi-margin-value">{{ number_format($s['profit_margin'], 1) }}%</span>
        </div>
    </div>

    <!-- Card 8: Total Orders -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-soft relative overflow-hidden group hover:border-sky-300 transition-all">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Orders</span>
            <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <i class="fas fa-receipt text-sm"></i>
            </span>
        </div>
        <div class="mt-3 text-2xl font-bold text-gray-900 tabular-nums">
            {{ number_format($s['total_orders']) }}
        </div>
        <p class="text-xs text-gray-500 mt-1">Completed Sales Count</p>
    </div>

    <!-- Card 9: Items Sold -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-soft relative overflow-hidden group hover:border-cyan-300 transition-all">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Sold Quantity</span>
            <span class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                <i class="fas fa-boxes text-sm"></i>
            </span>
        </div>
        <div class="mt-3 text-2xl font-bold text-gray-900 tabular-nums">
            {{ number_format($s['sold_quantity'], 2) }}
        </div>
        <p class="text-xs text-gray-500 mt-1">Total Sold Quantity</p>
    </div>
</div>
