@extends('layouts.app')

@section('title', 'Cash Flow Statement')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('accounting.reports.index') }}" class="hover:text-blue-600 font-medium">Accounting Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Cash Flow Statement</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-money-bill-wave text-emerald-600 mr-3"></i>
                Cash Flow Statement
            </h1>
            <p class="text-sm text-gray-600 mt-1">Inflows and outflows categorized into Operating, Investing, and Financing activities.</p>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $currentParams = ['date_from' => $dateFrom, 'date_to' => $dateTo];
            @endphp
            <a href="{{ route('accounting.reports.cash-flow.export-csv', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-csv mr-2"></i>Export CSV
            </a>
            <a href="{{ route('accounting.reports.cash-flow.export-pdf', $currentParams) }}"
               class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-print mr-2"></i>Print
            </button>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('accounting.reports.cash-flow') }}" class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                </div>
                <div class="pt-5">
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all">
                        <i class="fas fa-filter mr-1.5"></i>Apply Filter
                    </button>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 text-xs text-gray-600 pt-5">
                <span class="font-bold uppercase tracking-wider text-gray-400 mr-1">Presets:</span>
                <a href="{{ route('accounting.reports.cash-flow', ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">This Month</a>
                <a href="{{ route('accounting.reports.cash-flow', ['date_from' => now()->subMonth()->startOfMonth()->toDateString(), 'date_to' => now()->subMonth()->endOfMonth()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Last Month</a>
                <a href="{{ route('accounting.reports.cash-flow', ['date_from' => now()->startOfYear()->toDateString(), 'date_to' => now()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">This Year</a>
            </div>
        </form>
    </div>

    <!-- Executive KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <!-- Opening Cash -->
        <div class="bg-gradient-to-br from-slate-700 to-slate-800 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-300 mb-1">Opening Cash & Bank</p>
            <p class="text-2xl font-extrabold">{{ number_format($openingCash ?? 0, 2) }}</p>
            <p class="text-xs text-slate-300 mt-1 opacity-90">As of {{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }}</p>
        </div>

        <!-- Operating Net -->
        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Net Operating Cash</p>
            <p class="text-2xl font-extrabold">{{ number_format($operatingActivities['total'], 2) }}</p>
            <p class="text-xs text-blue-100 mt-1 opacity-90">Core Business Operations</p>
        </div>

        <!-- Net Cash Movement -->
        <div class="bg-gradient-to-br from-amber-600 to-orange-700 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Net Cash Movement</p>
            <p class="text-2xl font-extrabold">{{ number_format($netCashFlow, 2) }}</p>
            <p class="text-xs text-amber-100 mt-1 opacity-90">All 3 Cash Activities</p>
        </div>

        <!-- Closing Cash -->
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Closing Cash & Bank</p>
            <p class="text-2xl font-extrabold">{{ number_format($closingCash ?? ($openingCash + $netCashFlow), 2) }} <span class="text-xs font-normal">{{ $currency ?? 'BDT' }}</span></p>
            <p class="text-xs text-emerald-100 mt-1 opacity-90">As of {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</p>
        </div>
    </div>

    <!-- Statement Details Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6 p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4 border-b border-gray-100 pb-3">Cash Flow Activities Breakdown</h2>

        <!-- Operating Activities -->
        <div class="mb-6">
            <div class="bg-blue-50/70 p-3 rounded-xl mb-3 flex items-center justify-between">
                <h3 class="text-sm font-bold text-blue-900 uppercase tracking-wider flex items-center">
                    <i class="fas fa-briefcase mr-2 text-blue-600"></i>1. Cash Flows from Operating Activities
                </h3>
                <span class="text-sm font-extrabold text-blue-900">{{ number_format($operatingActivities['total'], 2) }} {{ $currency ?? 'BDT' }}</span>
            </div>
            <table class="min-w-full divide-y divide-gray-100">
                <tbody class="divide-y divide-gray-100 text-sm">
                    <tr>
                        <td class="py-2.5 text-gray-700 pl-4">Cash Inflows (Sales Receipts & Operating Revenues)</td>
                        <td class="py-2.5 text-right font-semibold text-emerald-600 pr-4">+ {{ number_format($operatingActivities['inflows'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-gray-700 pl-4">Cash Outflows (Supplier Payments & Operating Expenses)</td>
                        <td class="py-2.5 text-right font-semibold text-rose-600 pr-4">- {{ number_format($operatingActivities['outflows'], 2) }}</td>
                    </tr>
                    <tr class="bg-slate-50 font-bold">
                        <td class="py-2.5 text-gray-900 pl-4">Net Cash from Operating Activities</td>
                        <td class="py-2.5 text-right pr-4 {{ $operatingActivities['total'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ number_format($operatingActivities['total'], 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Investing Activities -->
        <div class="mb-6">
            <div class="bg-purple-50/70 p-3 rounded-xl mb-3 flex items-center justify-between">
                <h3 class="text-sm font-bold text-purple-900 uppercase tracking-wider flex items-center">
                    <i class="fas fa-industry mr-2 text-purple-600"></i>2. Cash Flows from Investing Activities
                </h3>
                <span class="text-sm font-extrabold text-purple-900">{{ number_format($investingActivities['total'], 2) }} {{ $currency ?? 'BDT' }}</span>
            </div>
            <table class="min-w-full divide-y divide-gray-100">
                <tbody class="divide-y divide-gray-100 text-sm">
                    <tr>
                        <td class="py-2.5 text-gray-700 pl-4">Proceeds from Sale of Fixed Assets / Equipment</td>
                        <td class="py-2.5 text-right font-semibold text-emerald-600 pr-4">+ {{ number_format($investingActivities['inflows'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-gray-700 pl-4">Purchase of Property, Plant & Equipment</td>
                        <td class="py-2.5 text-right font-semibold text-rose-600 pr-4">- {{ number_format($investingActivities['outflows'], 2) }}</td>
                    </tr>
                    <tr class="bg-slate-50 font-bold">
                        <td class="py-2.5 text-gray-900 pl-4">Net Cash from Investing Activities</td>
                        <td class="py-2.5 text-right pr-4 {{ $investingActivities['total'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ number_format($investingActivities['total'], 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Financing Activities -->
        <div class="mb-6">
            <div class="bg-amber-50/70 p-3 rounded-xl mb-3 flex items-center justify-between">
                <h3 class="text-sm font-bold text-amber-900 uppercase tracking-wider flex items-center">
                    <i class="fas fa-hand-holding-usd mr-2 text-amber-600"></i>3. Cash Flows from Financing Activities
                </h3>
                <span class="text-sm font-extrabold text-amber-900">{{ number_format($financingActivities['total'], 2) }} {{ $currency ?? 'BDT' }}</span>
            </div>
            <table class="min-w-full divide-y divide-gray-100">
                <tbody class="divide-y divide-gray-100 text-sm">
                    <tr>
                        <td class="py-2.5 text-gray-700 pl-4">Capital Injections, Shareholder Equity & Loan Borrowings</td>
                        <td class="py-2.5 text-right font-semibold text-emerald-600 pr-4">+ {{ number_format($financingActivities['inflows'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-gray-700 pl-4">Owner Drawings, Loan Repayments & Dividends</td>
                        <td class="py-2.5 text-right font-semibold text-rose-600 pr-4">- {{ number_format($financingActivities['outflows'], 2) }}</td>
                    </tr>
                    <tr class="bg-slate-50 font-bold">
                        <td class="py-2.5 text-gray-900 pl-4">Net Cash from Financing Activities</td>
                        <td class="py-2.5 text-right pr-4 {{ $financingActivities['total'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ number_format($financingActivities['total'], 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Reconciliation Table -->
        <div class="border-t-2 border-slate-300 pt-4">
            <table class="min-w-full text-sm">
                <tbody>
                    <tr>
                        <td class="py-2 text-gray-600 pl-4">Cash & Cash Equivalents at Beginning of Period</td>
                        <td class="py-2 text-right font-bold text-gray-900 pr-4">{{ number_format($openingCash ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                    </tr>
                    <tr>
                        <td class="py-2 text-gray-600 pl-4">Net Increase / (Decrease) in Cash</td>
                        <td class="py-2 text-right font-bold pr-4 {{ $netCashFlow >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ number_format($netCashFlow, 2) }} {{ $currency ?? 'BDT' }}</td>
                    </tr>
                    <tr class="bg-slate-100 text-base font-extrabold">
                        <td class="py-3 text-gray-900 pl-4">Cash & Cash Equivalents at End of Period</td>
                        <td class="py-3 text-right text-emerald-700 pr-4">{{ number_format($closingCash ?? ($openingCash + $netCashFlow), 2) }} {{ $currency ?? 'BDT' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
