@extends('layouts.app')

@section('title', 'Profit Audit — ' . $product->name)

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Breadcrumbs & Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-emerald-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <a href="{{ route('reports.single-product-profit', request()->only(['period', 'date_from', 'date_to', 'warehouse_id'])) }}" class="hover:text-emerald-600 font-medium">Single Product Profit</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold truncate max-w-[200px]">{{ $product->name }}</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-coins text-emerald-600 mr-3"></i>
                {{ $product->name }}
            </h1>
            <p class="text-sm text-gray-600 mt-1">
                Sale-by-sale transaction ledger and profit margins · SKU: <span class="font-mono font-bold">{{ $product->sku ?? 'No SKU' }}</span>
                · Cost Price: <span class="font-semibold">{{ number_format($product->cost_price, 2) }} {{ $currency }}</span>
                · Selling Price: <span class="font-semibold">{{ number_format($product->selling_price, 2) }} {{ $currency }}</span>
            </p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = request()->all();
            @endphp
            <a href="{{ route('reports.single-product-profit.show.export-csv', array_merge(['product' => $product->id], $currentParams)) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('reports.single-product-profit.show.export-pdf', array_merge(['product' => $product->id], $currentParams)) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            @unless($pinVerified ?? false)
                <button type="button" onclick="showPinModal()" class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                    <i class="fas fa-lock mr-2"></i>Unlock Profit
                </button>
            @endunless
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('reports.single-product-profit.show', $product) }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <!-- Time Period -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Time Period</label>
                    <select name="period" id="period" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="daily" {{ $period === 'daily' ? 'selected' : '' }}>Today</option>
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>This Week</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>This Month</option>
                        <option value="yearly" {{ $period === 'yearly' ? 'selected' : '' }}>This Year</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <!-- Warehouse / Branch -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Warehouse / Branch</label>
                    <select name="warehouse_id" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string)$warehouseId === (string)$wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Date Range Custom -->
                <div id="dateFromContainer" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                </div>
                <div id="dateToContainer" style="{{ $period === 'custom' ? '' : 'display: none;' }}">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                </div>

                <!-- Buttons -->
                <div class="flex items-end space-x-2">
                    <a href="{{ route('reports.single-product-profit.show', $product) }}" class="w-1/2 py-2 text-center border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 transition-all">Reset</a>
                    <button type="submit" class="w-1/2 py-2 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 shadow-sm text-sm font-semibold transition-all">
                        Apply
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Product Summary KPI Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <!-- Total Profit -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Total Realized Profit</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalProfit, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-emerald-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-emerald-100 mt-1.5 font-semibold">
                        @if($pinVerified ?? false)
                            <i class="fas fa-percentage mr-1"></i>{{ number_format($profitMargin, 1) }}% profit margin
                        @else
                            <i class="fas fa-percentage mr-1"></i>****% margin
                        @endif
                    </p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-coins text-2xl text-emerald-100"></i>
                </div>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Total Sales Revenue</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalRevenue, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-blue-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-blue-100 mt-1.5 opacity-90"><i class="fas fa-receipt mr-1"></i>{{ number_format($summary->sale_count ?? 0) }} sale transactions</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-wallet text-2xl text-blue-100"></i>
                </div>
            </div>
        </div>

        <!-- Volume Sold -->
        <div class="bg-gradient-to-br from-violet-600 to-purple-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-violet-100 mb-1">Total Volume Sold</p>
                    <p class="text-2xl font-extrabold">{{ number_format($summary->total_quantity_sold ?? 0, 2) }} <span class="text-xs font-normal">units</span></p>
                    <p class="text-xs text-violet-100 mt-1.5 opacity-90"><i class="fas fa-cubes mr-1"></i>In {{ $summary->sale_count ?? 0 }} orders</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-boxes text-2xl text-violet-100"></i>
                </div>
            </div>
        </div>

        <!-- Total COGS -->
        <div class="bg-gradient-to-br from-rose-600 to-red-700 rounded-2xl p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-100 mb-1">Total Product Cost (COGS)</p>
                    <p class="text-2xl font-extrabold">
                        @if($pinVerified ?? false)
                            {{ number_format($totalCogs, 2) }} <span class="text-xs font-normal">{{ $currency }}</span>
                        @else
                            <span class="blur-sm select-none">******</span>
                            <button type="button" onclick="showPinModal()" class="ml-1.5 text-rose-200 hover:text-white text-xs">
                                <i class="fas fa-lock"></i>
                            </button>
                        @endif
                    </p>
                    <p class="text-xs text-rose-100 mt-1.5 opacity-90"><i class="fas fa-calculator mr-1"></i>Avg profit: {{ number_format((float)($summary->avg_profit_per_sale ?? 0), 2) }} {{ $currency }}</p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-sm shadow-inner">
                    <i class="fas fa-balance-scale text-2xl text-rose-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Sale Lines Table Container -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Sale-by-Sale Transaction Ledger</h2>
                <p class="text-xs text-gray-500">Every single invoice and item line where this product was sold</p>
            </div>
            <div class="text-xs font-semibold text-gray-500">
                Showing {{ $saleLines->firstItem() ?? 0 }} - {{ $saleLines->lastItem() ?? 0 }} of {{ $saleLines->total() }} sales
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Date</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Invoice #</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Customer</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Warehouse</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Qty</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Unit Price</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Unit Cost</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Revenue</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">COGS</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Profit</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Margin</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($saleLines as $line)
                        @php
                            $lineMargin = $line->line_revenue > 0 ? (($line->line_profit / $line->line_revenue) * 100) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-600 font-mono">
                                {{ \Carbon\Carbon::parse($line->order_date)->format('M d, Y') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-sm font-bold text-blue-600">
                                <a href="{{ route('sales-orders.show', $line->order_id) }}">{{ $line->order_number }}</a>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-800">
                                {{ $line->customer_name ?? 'Walk-in Customer' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                                {{ $line->warehouse_name ?? 'Default' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-900">
                                {{ number_format($line->quantity, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                {{ number_format($line->unit_price, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-rose-600">
                                @if($pinVerified ?? false)
                                    {{ number_format($line->unit_cost, 2) }}
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-blue-600">
                                {{ number_format($line->line_revenue, 2) }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-rose-600 font-medium">
                                @if($pinVerified ?? false)
                                    {{ number_format($line->line_cogs, 2) }}
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold {{ $line->line_profit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                @if($pinVerified ?? false)
                                    {{ number_format($line->line_profit, 2) }}
                                @else
                                    <span class="blur-sm select-none">******</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold">
                                @if($pinVerified ?? false)
                                    <span class="{{ $lineMargin >= 30 ? 'text-emerald-600' : ($lineMargin >= 15 ? 'text-blue-600' : 'text-amber-600') }}">
                                        {{ number_format($lineMargin, 1) }}%
                                    </span>
                                @else
                                    <span class="blur-sm select-none">****</span>%
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-12 text-center text-gray-500">
                                <div class="w-16 h-16 mx-auto mb-3 bg-emerald-50 rounded-full flex items-center justify-center text-emerald-400">
                                    <i class="fas fa-receipt text-2xl"></i>
                                </div>
                                <p class="text-base font-semibold text-gray-700">No Sales Recorded</p>
                                <p class="text-xs text-gray-500 mt-1">No completed transactions found for this product in the selected period.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($saleLines->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $saleLines->links() }}
        </div>
        @endif
    </div>
</div>

@include('reports.partials.manager-pin')

<script>
document.getElementById('period')?.addEventListener('change', function() {
    const custom = this.value === 'custom';
    const df = document.getElementById('dateFromContainer');
    const dt = document.getElementById('dateToContainer');
    if (df) df.style.display = custom ? 'block' : 'none';
    if (dt) dt.style.display = custom ? 'block' : 'none';
});
</script>
@endsection
