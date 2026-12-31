@extends('layouts.app')

@section('title', 'Income Statement (Profit & Loss)')

@push('styles')
<style>
    @media print {
        .no-print {
            display: none !important;
        }
        body {
            background-color: #ffffff !important;
            color: #000000 !important;
        }
        .print-shadow-none {
            box-shadow: none !important;
            border: 1px solid #e5e7eb !important;
        }
        .print-break {
            page-break-after: always;
        }
    }
</style>
@endpush

@section('content')
<div class="container mx-auto px-4 py-6 max-w-7xl">
    <!-- Breadcrumbs & Navigation -->
    <div class="mb-4 no-print flex items-center justify-between">
        <nav class="flex text-sm text-gray-600 space-x-2">
            <a href="{{ route('accounting.reports.index') }}" class="hover:text-blue-600 flex items-center">
                <i class="fas fa-arrow-left mr-1.5 text-xs"></i>
                Accounting Reports
            </a>
            <span>/</span>
            <span class="text-gray-900 font-medium">Income Statement</span>
        </nav>
        <div class="flex items-center space-x-2">
            <a href="{{ route('accounting.reports.income-statement.pdf', ['date_from' => $dateFrom, 'date_to' => $dateTo]) }}" 
               class="inline-flex items-center px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-sm font-medium transition shadow-sm">
                <i class="fas fa-file-pdf mr-1.5"></i> Export PDF
            </a>
            <a href="{{ route('accounting.reports.income-statement', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'format' => 'csv']) }}" 
               class="inline-flex items-center px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition shadow-sm">
                <i class="fas fa-file-csv mr-1.5"></i> Export CSV
            </a>
            <button onclick="window.print()" class="inline-flex items-center px-3 py-1.5 bg-gray-700 hover:bg-gray-800 text-white rounded-lg text-sm font-medium transition shadow-sm">
                <i class="fas fa-print mr-1.5"></i> Print
            </button>
        </div>
    </div>

    <!-- Header & Filter Form -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-6 no-print">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 flex items-center">
                    <span class="p-2 rounded-lg bg-emerald-100 text-emerald-700 mr-3">
                        <i class="fas fa-chart-line"></i>
                    </span>
                    Income Statement (Profit & Loss)
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    Financial performance statement showing revenues, costs, operating expenses, and net profit
                </p>
            </div>

            <!-- Date Range Form -->
            <form method="GET" action="{{ route('accounting.reports.income-statement') }}" class="flex flex-wrap items-center gap-3">
                <div class="flex items-center space-x-2">
                    <div>
                        <label for="date_from" class="block text-xs font-semibold text-gray-600 mb-1">From Date</label>
                        <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" 
                            class="rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm px-3 py-2">
                    </div>
                    <div>
                        <label for="date_to" class="block text-xs font-semibold text-gray-600 mb-1">To Date</label>
                        <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" 
                            class="rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm px-3 py-2">
                    </div>
                </div>
                <div class="pt-5">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition font-medium text-sm shadow-sm">
                        <i class="fas fa-filter mr-1.5"></i> Apply
                    </button>
                </div>
            </form>
        </div>

        <!-- Quick Period Presets -->
        <div class="mt-4 pt-4 border-t border-gray-100 flex flex-wrap items-center gap-2 text-xs">
            <span class="text-gray-500 font-semibold uppercase tracking-wider mr-1">Quick Presets:</span>
            <a href="{{ route('accounting.reports.income-statement', ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()]) }}" 
               class="px-2.5 py-1 rounded bg-gray-100 hover:bg-gray-200 text-gray-700 transition font-medium">
                Today
            </a>
            <a href="{{ route('accounting.reports.income-statement', ['date_from' => now()->startOfWeek()->toDateString(), 'date_to' => now()->toDateString()]) }}" 
               class="px-2.5 py-1 rounded bg-gray-100 hover:bg-gray-200 text-gray-700 transition font-medium">
                This Week
            </a>
            <a href="{{ route('accounting.reports.income-statement', ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString()]) }}" 
               class="px-2.5 py-1 rounded bg-gray-100 hover:bg-gray-200 text-gray-700 transition font-medium">
                This Month
            </a>
            <a href="{{ route('accounting.reports.income-statement', ['date_from' => now()->subMonth()->startOfMonth()->toDateString(), 'date_to' => now()->subMonth()->endOfMonth()->toDateString()]) }}" 
               class="px-2.5 py-1 rounded bg-gray-100 hover:bg-gray-200 text-gray-700 transition font-medium">
                Last Month
            </a>
            <a href="{{ route('accounting.reports.income-statement', ['date_from' => now()->startOfQuarter()->toDateString(), 'date_to' => now()->toDateString()]) }}" 
               class="px-2.5 py-1 rounded bg-gray-100 hover:bg-gray-200 text-gray-700 transition font-medium">
                This Quarter
            </a>
            <a href="{{ route('accounting.reports.income-statement', ['date_from' => now()->startOfYear()->toDateString(), 'date_to' => now()->toDateString()]) }}" 
               class="px-2.5 py-1 rounded bg-gray-100 hover:bg-gray-200 text-gray-700 transition font-medium">
                This Year
            </a>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6 no-print">
        <!-- Revenue Card -->
        <div class="bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl shadow-md p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-100">Total Revenue</p>
                    <p class="text-2xl font-bold mt-1.5">{{ number_format($totalRevenue, 2) }} {{ $currency ?? 'BDT' }}</p>
                    <p class="text-xs mt-1 text-emerald-100">{{ ($hasAccountingModule ?? true) ? 'General Ledger Inflows' : 'Direct Sales Revenue' }}</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <i class="fas fa-arrow-trend-up text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- COGS Card -->
        <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl shadow-md p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-amber-100">Total COGS</p>
                    <p class="text-2xl font-bold mt-1.5">{{ number_format($totalCogs, 2) }} {{ $currency ?? 'BDT' }}</p>
                    <p class="text-xs mt-1 text-amber-100">Cost of Goods Sold</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <i class="fas fa-boxes-stacked text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Gross Profit Card -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-md p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-blue-100">Gross Profit</p>
                    <p class="text-2xl font-bold mt-1.5">{{ number_format($grossProfit, 2) }} {{ $currency ?? 'BDT' }}</p>
                    <p class="text-xs mt-1 text-blue-100">Margin: <span class="font-bold">{{ number_format($grossProfitMargin, 2) }}%</span></p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <i class="fas fa-scale-balanced text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Net Profit Card -->
        <div class="bg-gradient-to-br {{ $netProfit >= 0 ? 'from-green-600 to-teal-700' : 'from-rose-600 to-red-700' }} rounded-xl shadow-md p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider opacity-90">Net Profit / (Loss)</p>
                    <p class="text-2xl font-bold mt-1.5">{{ number_format($netProfit, 2) }} {{ $currency ?? 'BDT' }}</p>
                    <p class="text-xs mt-1 opacity-90">Margin: <span class="font-bold">{{ number_format($netProfitMargin, 2) }}%</span></p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <i class="fas {{ $netProfit >= 0 ? 'fa-circle-check' : 'fa-triangle-exclamation' }} text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Income Statement Sheet -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden print-shadow-none">
        <!-- Statement Report Header -->
        <div class="p-6 text-center border-b border-gray-200 bg-gray-50 print:bg-white">
            <h2 class="text-2xl font-bold text-gray-900 uppercase tracking-wide">Income Statement</h2>
            <p class="text-sm text-gray-600 font-medium mt-1">
                Statement of Profit & Loss for the period
            </p>
            <p class="text-sm font-semibold text-emerald-700 mt-1">
                {{ \Carbon\Carbon::parse($dateFrom)->format('F d, Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('F d, Y') }}
            </p>
            <p class="text-xs text-gray-400 mt-2">Generated on {{ now()->format('F d, Y h:i A') }}</p>
        </div>

        <div class="p-6 md:p-8 space-y-8">
            <!-- 1. REVENUE SECTION -->
            <div>
                <div class="flex items-center justify-between pb-3 border-b-2 border-emerald-500 mb-4">
                    <h3 class="text-lg font-bold text-gray-900 flex items-center">
                        <span class="w-7 h-7 rounded bg-emerald-100 text-emerald-700 flex items-center justify-center mr-2.5 text-sm">
                            <i class="fas fa-plus"></i>
                        </span>
                        1. Revenue & Incomes
                    </h3>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-full border border-emerald-200">
                        Inflows
                    </span>
                </div>

                <!-- Ledger Revenue Accounts -->
                @if($revenueFromLedger > 0 && $revenue->count() > 0)
                    <div class="mb-4 bg-emerald-50/50 rounded-lg p-4 border border-emerald-200">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-900 mb-3 flex items-center">
                            <i class="fas fa-book-bookmark text-emerald-600 mr-2"></i>
                            Revenue from Ledger Accounts
                        </h4>

                        @if($revenueByGroup->count() > 1)
                            @foreach($revenueByGroup as $group)
                                <div class="mb-4 last:mb-0">
                                    <div class="bg-emerald-100/60 px-3 py-1.5 rounded text-xs font-bold text-emerald-900 mb-2">
                                        {{ $group['name'] }}
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <tbody class="divide-y divide-gray-100">
                                                @foreach($group['accounts'] as $item)
                                                    <tr class="hover:bg-emerald-50/80 transition-colors">
                                                        <td class="py-2 px-3 text-sm text-gray-800">
                                                            <span class="font-medium">{{ $item['account']->name }}</span>
                                                            @if($item['account']->code)
                                                                <span class="ml-2 text-xs text-gray-500 font-mono">({{ $item['account']->code }})</span>
                                                            @endif
                                                        </td>
                                                        <td class="py-2 px-3 text-right text-sm font-semibold text-gray-900 font-mono">
                                                            {{ number_format($item['amount'], 2) }} {{ $currency ?? 'BDT' }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                <tr class="bg-emerald-100/40 font-semibold text-xs">
                                                    <td class="py-2 px-3 text-emerald-900 font-bold">Subtotal {{ $group['name'] }}</td>
                                                    <td class="py-2 px-3 text-right text-emerald-800 font-mono font-bold">
                                                        {{ number_format($group['total'], 2) }} {{ $currency ?? 'BDT' }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach($revenue as $item)
                                            <tr class="hover:bg-emerald-50/80 transition-colors">
                                                <td class="py-2 px-3 text-sm text-gray-800">
                                                    <span class="font-medium">{{ $item['account']->name }}</span>
                                                    @if($item['account']->code)
                                                        <span class="ml-2 text-xs text-gray-500 font-mono">({{ $item['account']->code }})</span>
                                                    @endif
                                                </td>
                                                <td class="py-2 px-3 text-right text-sm font-semibold text-gray-900 font-mono">
                                                    {{ number_format($item['amount'], 2) }} {{ $currency ?? 'BDT' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <div class="mt-3 pt-3 border-t border-emerald-300 flex justify-between items-center text-sm font-bold text-emerald-950">
                            <span>Subtotal — Ledger Revenue</span>
                            <span class="font-mono text-emerald-700">{{ number_format($revenueFromLedger, 2) }} {{ $currency ?? 'BDT' }}</span>
                        </div>
                    </div>
                @endif

                <!-- Direct Sales Orders Revenue (Fallback or Reconciliation View) -->
                @if($salesRevenue > 0)
                    <div class="mb-4 bg-blue-50/50 rounded-lg p-4 border border-blue-200">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-blue-900 flex items-center">
                                <i class="fas fa-cart-shopping text-blue-600 mr-2"></i>
                                {{ ($hasAccountingModule ?? true) ? 'Sales Orders Reconciliation (Direct POS & Invoices)' : 'Sales Orders Revenue (Direct)' }}
                            </h4>
                            @if($hasAccountingModule ?? true)
                                <span class="text-[11px] px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-medium">Reconciled to Ledger</span>
                            @endif
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-100">
                                <tbody>
                                    <tr class="hover:bg-blue-50/80">
                                        <td class="py-2 px-3 text-sm text-gray-800 font-medium">
                                            Completed Sales Orders Gross Total
                                        </td>
                                        <td class="py-2 px-3 text-right text-sm font-semibold text-gray-900 font-mono">
                                            {{ number_format($salesRevenue, 2) }} {{ $currency ?? 'BDT' }}
                                        </td>
                                    </tr>
                                    @if($salesByType->count() > 0)
                                        @foreach($salesByType as $type)
                                            <tr class="hover:bg-blue-50/60 text-xs text-gray-600">
                                                <td class="py-1.5 px-3 pl-6">
                                                    <span>• {{ ucfirst($type->order_type) }} Sales</span>
                                                    <span class="text-gray-400">({{ $type->count }} orders)</span>
                                                </td>
                                                <td class="py-1.5 px-3 text-right font-mono font-medium">
                                                    {{ number_format($type->total, 2) }} {{ $currency ?? 'BDT' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3 pt-3 border-t border-blue-300 flex justify-between items-center text-sm font-bold text-blue-950">
                            <span>Subtotal — Sales Orders Total</span>
                            <span class="font-mono text-blue-700">{{ number_format($salesRevenue, 2) }} {{ $currency ?? 'BDT' }}</span>
                        </div>
                    </div>
                @endif

                @if($totalRevenue == 0)
                    <div class="text-center py-6 text-gray-400 text-sm bg-gray-50 rounded-lg border border-dashed border-gray-200">
                        <i class="fas fa-inbox text-3xl mb-2 text-gray-300"></i>
                        <p>No revenue recorded for the selected date range.</p>
                    </div>
                @endif

                <!-- Total Revenue Subtotal Box -->
                <div class="bg-emerald-100/70 p-4 rounded-lg flex justify-between items-center border border-emerald-300">
                    <span class="text-base font-bold text-emerald-950 uppercase tracking-wide">Total Revenue</span>
                    <span class="text-xl font-extrabold text-emerald-700 font-mono">{{ number_format($totalRevenue, 2) }} {{ $currency ?? 'BDT' }}</span>
                </div>
            </div>

            <!-- 2. COGS SECTION -->
            <div>
                <div class="flex items-center justify-between pb-3 border-b-2 border-amber-500 mb-4">
                    <h3 class="text-lg font-bold text-gray-900 flex items-center">
                        <span class="w-7 h-7 rounded bg-amber-100 text-amber-700 flex items-center justify-center mr-2.5 text-sm">
                            <i class="fas fa-minus"></i>
                        </span>
                        2. Cost of Goods Sold (COGS)
                    </h3>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-amber-50 text-amber-700 rounded-full border border-amber-200">
                        Direct Costs
                    </span>
                </div>

                <!-- Ledger COGS Accounts -->
                @if($cogsFromLedger > 0 && $cogs->count() > 0)
                    <div class="mb-4 bg-amber-50/50 rounded-lg p-4 border border-amber-200">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-amber-900 mb-3 flex items-center">
                            <i class="fas fa-boxes-packing text-amber-600 mr-2"></i>
                            COGS from Ledger Accounts
                        </h4>

                        @if($cogsByGroup->count() > 1)
                            @foreach($cogsByGroup as $group)
                                <div class="mb-4 last:mb-0">
                                    <div class="bg-amber-100/60 px-3 py-1.5 rounded text-xs font-bold text-amber-900 mb-2">
                                        {{ $group['name'] }}
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <tbody class="divide-y divide-gray-100">
                                                @foreach($group['accounts'] as $item)
                                                    <tr class="hover:bg-amber-50/80 transition-colors">
                                                        <td class="py-2 px-3 text-sm text-gray-800">
                                                            <span class="font-medium">{{ $item['account']->name }}</span>
                                                            @if($item['account']->code)
                                                                <span class="ml-2 text-xs text-gray-500 font-mono">({{ $item['account']->code }})</span>
                                                            @endif
                                                        </td>
                                                        <td class="py-2 px-3 text-right text-sm font-semibold text-gray-900 font-mono">
                                                            {{ number_format($item['amount'], 2) }} {{ $currency ?? 'BDT' }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                <tr class="bg-amber-100/40 font-semibold text-xs">
                                                    <td class="py-2 px-3 text-amber-900 font-bold">Subtotal {{ $group['name'] }}</td>
                                                    <td class="py-2 px-3 text-right text-amber-800 font-mono font-bold">
                                                        {{ number_format($group['total'], 2) }} {{ $currency ?? 'BDT' }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach($cogs as $item)
                                            <tr class="hover:bg-amber-50/80 transition-colors">
                                                <td class="py-2 px-3 text-sm text-gray-800">
                                                    <span class="font-medium">{{ $item['account']->name }}</span>
                                                    @if($item['account']->code)
                                                        <span class="ml-2 text-xs text-gray-500 font-mono">({{ $item['account']->code }})</span>
                                                    @endif
                                                </td>
                                                <td class="py-2 px-3 text-right text-sm font-semibold text-gray-900 font-mono">
                                                    {{ number_format($item['amount'], 2) }} {{ $currency ?? 'BDT' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <div class="mt-3 pt-3 border-t border-amber-300 flex justify-between items-center text-sm font-bold text-amber-950">
                            <span>Subtotal — Ledger COGS</span>
                            <span class="font-mono text-amber-700">{{ number_format($cogsFromLedger, 2) }} {{ $currency ?? 'BDT' }}</span>
                        </div>
                    </div>
                @endif

                <!-- Direct Purchase / Sales COGS Auxiliary -->
                @if(!($hasAccountingModule ?? true) || ($cogsFromLedger == 0 && ($purchaseCosts > 0 || $salesCogs > 0)))
                    @if($purchaseCosts > 0)
                        <div class="mb-4 bg-orange-50/50 rounded-lg p-4 border border-orange-200 flex justify-between items-center">
                            <span class="text-sm font-medium text-orange-900 flex items-center">
                                <i class="fas fa-truck-ramp-box text-orange-600 mr-2"></i>
                                Purchase Orders Direct Costs
                            </span>
                            <span class="text-sm font-bold text-orange-700 font-mono">{{ number_format($purchaseCosts, 2) }} {{ $currency ?? 'BDT' }}</span>
                        </div>
                    @endif

                    @if($salesCogs > 0)
                        <div class="mb-4 bg-amber-50/50 rounded-lg p-4 border border-amber-200 flex justify-between items-center">
                            <span class="text-sm font-medium text-amber-900 flex items-center">
                                <i class="fas fa-box text-amber-600 mr-2"></i>
                                Cost of Sold Items (Product Acquisition Cost)
                            </span>
                            <span class="text-sm font-bold text-amber-700 font-mono">{{ number_format($salesCogs, 2) }} {{ $currency ?? 'BDT' }}</span>
                        </div>
                    @endif
                @endif

                @if($totalCogs == 0)
                    <div class="text-center py-6 text-gray-400 text-sm bg-gray-50 rounded-lg border border-dashed border-gray-200">
                        <i class="fas fa-inbox text-3xl mb-2 text-gray-300"></i>
                        <p>No COGS entries found for the selected date range.</p>
                    </div>
                @endif

                <!-- Total COGS Subtotal Box -->
                <div class="bg-amber-100/70 p-4 rounded-lg flex justify-between items-center border border-amber-300">
                    <span class="text-base font-bold text-amber-950 uppercase tracking-wide">Total Cost of Goods Sold (COGS)</span>
                    <span class="text-xl font-extrabold text-amber-700 font-mono">{{ number_format($totalCogs, 2) }} {{ $currency ?? 'BDT' }}</span>
                </div>
            </div>

            <!-- 3. GROSS PROFIT BANNER -->
            <div class="bg-blue-50 border-2 border-blue-300 rounded-xl p-5 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <span class="text-lg font-bold text-blue-950 uppercase tracking-wider">Gross Profit</span>
                        <p class="text-xs text-blue-700 mt-0.5">Calculated as: Total Revenue - Total COGS</p>
                    </div>
                    <div class="text-right">
                        <span class="text-2xl font-black {{ $grossProfit >= 0 ? 'text-blue-700' : 'text-rose-600' }} font-mono">
                            {{ number_format($grossProfit, 2) }} {{ $currency ?? 'BDT' }}
                        </span>
                        <p class="text-xs font-semibold text-blue-800 mt-0.5">Gross Margin: {{ number_format($grossProfitMargin, 2) }}%</p>
                    </div>
                </div>
            </div>

            <!-- 4. OPERATING EXPENSES SECTION -->
            <div>
                <div class="flex items-center justify-between pb-3 border-b-2 border-rose-500 mb-4">
                    <h3 class="text-lg font-bold text-gray-900 flex items-center">
                        <span class="w-7 h-7 rounded bg-rose-100 text-rose-700 flex items-center justify-center mr-2.5 text-sm">
                            <i class="fas fa-arrow-down"></i>
                        </span>
                        3. Operating & Administrative Expenses
                    </h3>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-rose-50 text-rose-700 rounded-full border border-rose-200">
                        Overheads
                    </span>
                </div>

                @if($totalExpenses > 0 && $expenses->count() > 0)
                    <div class="mb-4 bg-rose-50/50 rounded-lg p-4 border border-rose-200">
                        @if($expensesByGroup->count() > 1)
                            @foreach($expensesByGroup as $group)
                                <div class="mb-4 last:mb-0">
                                    <div class="bg-rose-100/60 px-3 py-1.5 rounded text-xs font-bold text-rose-900 mb-2">
                                        {{ $group['name'] }}
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <tbody class="divide-y divide-gray-100">
                                                @foreach($group['accounts'] as $item)
                                                    <tr class="hover:bg-rose-50/80 transition-colors">
                                                        <td class="py-2 px-3 text-sm text-gray-800">
                                                            <span class="font-medium">{{ $item['account']->name }}</span>
                                                            @if($item['account']->code)
                                                                <span class="ml-2 text-xs text-gray-500 font-mono">({{ $item['account']->code }})</span>
                                                            @endif
                                                        </td>
                                                        <td class="py-2 px-3 text-right text-sm font-semibold text-gray-900 font-mono">
                                                            {{ number_format($item['amount'], 2) }} {{ $currency ?? 'BDT' }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                <tr class="bg-rose-100/40 font-semibold text-xs">
                                                    <td class="py-2 px-3 text-rose-900 font-bold">Subtotal {{ $group['name'] }}</td>
                                                    <td class="py-2 px-3 text-right text-rose-800 font-mono font-bold">
                                                        {{ number_format($group['total'], 2) }} {{ $currency ?? 'BDT' }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach($expenses as $item)
                                            <tr class="hover:bg-rose-50/80 transition-colors">
                                                <td class="py-2 px-3 text-sm text-gray-800">
                                                    <span class="font-medium">{{ $item['account']->name }}</span>
                                                    @if($item['account']->code)
                                                        <span class="ml-2 text-xs text-gray-500 font-mono">({{ $item['account']->code }})</span>
                                                    @endif
                                                </td>
                                                <td class="py-2 px-3 text-right text-sm font-semibold text-gray-900 font-mono">
                                                    {{ number_format($item['amount'], 2) }} {{ $currency ?? 'BDT' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="text-center py-6 text-gray-400 text-sm bg-gray-50 rounded-lg border border-dashed border-gray-200">
                        <i class="fas fa-inbox text-3xl mb-2 text-gray-300"></i>
                        <p>No operating expenses recorded for the selected date range.</p>
                    </div>
                @endif

                <!-- Total Expenses Subtotal Box -->
                <div class="bg-rose-100/70 p-4 rounded-lg flex justify-between items-center border border-rose-300">
                    <span class="text-base font-bold text-rose-950 uppercase tracking-wide">Total Operating Expenses</span>
                    <span class="text-xl font-extrabold text-rose-700 font-mono">{{ number_format($totalExpenses, 2) }} {{ $currency ?? 'BDT' }}</span>
                </div>
            </div>

            <!-- 5. FINAL NET PROFIT / (LOSS) BANNER -->
            <div class="border-t-2 border-gray-300 pt-6">
                <div class="rounded-xl p-6 shadow-md border-2 {{ $netProfit >= 0 ? 'bg-gradient-to-r from-emerald-50 to-teal-50 border-emerald-400' : 'bg-gradient-to-r from-rose-50 to-red-50 border-rose-400' }}">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="p-2 rounded-full {{ $netProfit >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    <i class="fas {{ $netProfit >= 0 ? 'fa-check-double' : 'fa-triangle-exclamation' }} text-lg"></i>
                                </span>
                                <h3 class="text-2xl font-black text-gray-900 uppercase tracking-wide">
                                    {{ $netProfit >= 0 ? 'Net Profit' : 'Net Loss' }}
                                </h3>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 pl-10">Calculated as: Gross Profit - Total Operating Expenses</p>
                        </div>
                        <div class="text-right">
                            <span class="text-3xl font-black {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }} font-mono">
                                {{ number_format($netProfit, 2) }} {{ $currency ?? 'BDT' }}
                            </span>
                            <p class="text-sm font-bold text-gray-700 mt-1">
                                Net Profit Margin: <span class="{{ $netProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ number_format($netProfitMargin, 2) }}%</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statement Footer (Print signature block) -->
        <div class="p-6 bg-gray-50 border-t border-gray-200 text-xs text-gray-500 flex flex-col md:flex-row justify-between items-center gap-4">
            <div>
                <span>This financial report is generated automatically by MaccPro ERP.</span>
            </div>
            <div class="flex space-x-8 print:flex">
                <div class="text-center pt-8 border-t border-gray-400 min-w-[140px]">
                    <span class="text-gray-700 font-semibold">Prepared By</span>
                </div>
                <div class="text-center pt-8 border-t border-gray-400 min-w-[140px]">
                    <span class="text-gray-700 font-semibold">Approved By</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

