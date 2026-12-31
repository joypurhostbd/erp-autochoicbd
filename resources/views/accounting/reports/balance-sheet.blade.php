@extends('layouts.app')

@section('title', 'Balance Sheet')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Balance Sheet</h1>
            <p class="text-sm text-gray-600 mt-1">Statement of Financial Position as of {{ \Carbon\Carbon::parse($date)->format('F d, Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-3 mt-4 md:mt-0">
            <form method="GET" class="flex items-center space-x-2">
                <input type="date" name="date" value="{{ $date }}" class="rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-sync-alt mr-1"></i> Update
                </button>
            </form>
            <button onclick="window.print()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i>Print
            </button>
        </div>
    </div>

    <!-- Balance Sheet Content -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden print:shadow-none">
        <!-- Report Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4 print:bg-white print:border-b-2 print:border-gray-300">
            <h2 class="text-xl font-bold text-white print:text-gray-900 text-center">Balance Sheet</h2>
            <p class="text-blue-100 print:text-gray-600 text-sm text-center">As of {{ \Carbon\Carbon::parse($date)->format('F d, Y') }}</p>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Assets Column -->
                <div>
                    <div class="border-b-2 border-blue-500 pb-2 mb-4">
                        <h3 class="text-lg font-bold text-blue-700 flex items-center">
                            <i class="fas fa-landmark mr-2"></i> ASSETS
                        </h3>
                    </div>

                    <!-- Assets from Ledger Accounts -->
                    @if($hasAccountingModule && $assetsFromLedger > 0)
                        <div class="mb-4 bg-blue-50 rounded-lg p-3 border-l-4 border-blue-500">
                            <h4 class="text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-book text-blue-600 mr-2"></i>
                                Assets from Ledger Accounts
                            </h4>
                            @forelse($assetGroups as $group)
                                <div class="mb-3">
                                    <h5 class="text-xs font-semibold text-gray-600 mb-2 pl-2 border-l-2 border-blue-400">
                                        {{ $group['name'] }}
                                    </h5>
                                    <table class="min-w-full">
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach($group['accounts'] as $item)
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-3 py-1.5 text-sm text-gray-700 pl-6">
                                                        {{ $item['account']->name }}
                                                        @if($item['account']->code)
                                                            <span class="text-xs text-gray-400">({{ $item['account']->code }})</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-1.5 text-sm text-right font-medium {{ $item['balance'] >= 0 ? 'text-gray-900' : 'text-red-600' }}">
                                                        {{ number_format($item['balance'], 2) }} {{ $currency }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                            <tr class="bg-blue-100">
                                                <td class="px-3 py-1.5 text-xs font-semibold text-blue-700 pl-6">
                                                    Total {{ $group['name'] }}
                                                </td>
                                                <td class="px-3 py-1.5 text-xs text-right font-bold text-blue-700">
                                                    {{ number_format($group['total'], 2) }} {{ $currency }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @empty
                                <p class="text-gray-500 text-sm text-center py-2">No asset accounts with balance</p>
                            @endforelse
                            <div class="mt-2 pt-2 border-t-2 border-blue-400">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-bold text-gray-900">Subtotal - Assets from Ledger</span>
                                    <span class="text-xs font-bold text-blue-700">
                                        {{ number_format($assetsFromLedger, 2) }} {{ $currency }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Direct Transaction Assets -->
                    @if(!$hasAccountingModule)
                    <div class="mb-4 bg-blue-50 rounded-lg p-3 border-l-4 border-blue-500">
                        <h4 class="text-sm font-semibold text-gray-700 mb-2 flex items-center">
                            <i class="fas fa-shopping-bag text-blue-600 mr-2"></i>
                            Assets from Direct Transactions
                        </h4>
                        <table class="min-w-full">
                            <tbody class="divide-y divide-gray-100">
                                @if($inventoryValue > 0)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 py-2 text-sm text-gray-700 pl-4">
                                            <div class="flex items-center">
                                                <span class="font-medium">Inventory</span>
                                                <span class="ml-2 text-xs text-gray-500">(from products stock)</span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-sm text-right font-medium text-gray-900">
                                            {{ number_format($inventoryValue, 2) }} {{ $currency }}
                                        </td>
                                    </tr>
                                @endif
                                @if($accountsReceivable > 0)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 py-2 text-sm text-gray-700 pl-4">
                                            <div class="flex items-center">
                                                <span class="font-medium">Accounts Receivable</span>
                                                <span class="ml-2 text-xs text-gray-500">(from sales orders due)</span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-sm text-right font-medium text-gray-900">
                                            {{ number_format($accountsReceivable, 2) }} {{ $currency }}
                                        </td>
                                    </tr>
                                @endif
                                @if($cashFromSales > 0)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 py-2 text-sm text-gray-700 pl-4">
                                            <div class="flex items-center">
                                                <span class="font-medium">Cash from Sales</span>
                                                <span class="ml-2 text-xs text-gray-500">(from completed sales orders)</span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-sm text-right font-medium text-gray-900">
                                            {{ number_format($cashFromSales, 2) }} {{ $currency }}
                                        </td>
                                    </tr>
                                @endif
                                @if($hasAccountsModule && isset($expensesByBalanceSheetType['asset']) && $expensesByBalanceSheetType['asset']->count() > 0)
                                    @foreach($expensesByBalanceSheetType['asset'] as $categoryData)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 py-2 text-sm text-gray-700 pl-4">
                                                <div class="flex items-center">
                                                    <span class="font-medium">{{ $categoryData['category'] }} (Expenses)</span>
                                                    @if($categoryData['description'])
                                                        <span class="ml-2 text-xs text-gray-400" title="{{ $categoryData['description'] }}">
                                                            <i class="fas fa-info-circle"></i>
                                                        </span>
                                                    @endif
                                                    <span class="ml-2 text-xs text-gray-500">({{ $categoryData['count'] }} {{ $categoryData['count'] == 1 ? 'expense' : 'expenses' }})</span>
                                                </div>
                                            </td>
                                            <td class="px-3 py-2 text-sm text-right font-medium text-gray-900">
                                                {{ number_format($categoryData['total'], 2) }} {{ $currency }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                                <tr class="bg-blue-100">
                                    <td class="px-3 py-2 text-xs font-semibold text-blue-700 pl-4">
                                        Subtotal - Direct Transaction Assets
                                    </td>
                                    <td class="px-3 py-2 text-xs text-right font-bold text-blue-700">
                                        {{ number_format($inventoryValue + $accountsReceivable + $cashFromSales + ($expensesAsAssets ?? 0), 2) }} {{ $currency }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    @endif

                    <!-- Total Assets -->
                    @if(($hasAccountingModule && count($assetGroups) > 0) || $inventoryValue > 0 || $accountsReceivable > 0 || $cashFromSales > 0 || ($hasAccountsModule && $expensesAsAssets > 0))
                        <div class="mt-4 border-t-4 border-blue-600 pt-3">
                            <div class="bg-blue-50 p-4 rounded-lg">
                                @if($hasAccountingModule)
                                    <div class="flex justify-between items-center mb-2">
                                        <span class="text-sm font-medium text-gray-700">Assets from Ledger Accounts:</span>
                                        <span class="text-sm font-medium text-gray-900">{{ number_format($assetsFromLedger, 2) }} {{ $currency }}</span>
                                    </div>
                                @else
                                    <div class="flex justify-between items-center mb-2">
                                        <span class="text-sm font-medium text-gray-700">Inventory + Receivable + Cash from Sales:</span>
                                        <span class="text-sm font-medium text-gray-900">{{ number_format($inventoryValue + $accountsReceivable + $cashFromSales, 2) }} {{ $currency }}</span>
                                    </div>
                                    @if($hasAccountsModule && ($expensesAsAssets ?? 0) > 0)
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-sm font-medium text-gray-700">Expenses (Asset type):</span>
                                            <span class="text-sm font-medium text-gray-900">{{ number_format($expensesAsAssets ?? 0, 2) }} {{ $currency }}</span>
                                        </div>
                                    @endif
                                @endif
                                <div class="flex justify-between items-center pt-2 border-t-2 border-blue-400">
                                    <span class="text-xl font-bold text-blue-800">TOTAL ASSETS</span>
                                    <span class="text-xl font-bold text-blue-800">{{ number_format($totalAssets, 2) }} {{ $currency }}</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Liabilities & Equity Column -->
                <div>
                    <!-- Liabilities Section -->
                    <div class="border-b-2 border-red-500 pb-2 mb-4">
                        <h3 class="text-lg font-bold text-red-700 flex items-center">
                            <i class="fas fa-hand-holding-usd mr-2"></i> LIABILITIES
                        </h3>
                    </div>

                    <!-- Liabilities from Ledger Accounts -->
                    @if($hasAccountingModule && $liabilitiesFromLedger > 0)
                        <div class="mb-4 bg-red-50 rounded-lg p-3 border-l-4 border-red-500">
                            <h4 class="text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-book text-red-600 mr-2"></i>
                                Liabilities from Ledger Accounts
                            </h4>
                            @forelse($liabilityGroups as $group)
                                <div class="mb-3">
                                    <h5 class="text-xs font-semibold text-gray-600 mb-2 pl-2 border-l-2 border-red-400">
                                        {{ $group['name'] }}
                                    </h5>
                                    <table class="min-w-full">
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach($group['accounts'] as $item)
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-3 py-1.5 text-sm text-gray-700 pl-6">
                                                        {{ $item['account']->name }}
                                                        @if($item['account']->code)
                                                            <span class="text-xs text-gray-400">({{ $item['account']->code }})</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-1.5 text-sm text-right font-medium {{ $item['balance'] >= 0 ? 'text-gray-900' : 'text-red-600' }}">
                                                        {{ number_format($item['balance'], 2) }} {{ $currency }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                            <tr class="bg-red-100">
                                                <td class="px-3 py-1.5 text-xs font-semibold text-red-700 pl-6">
                                                    Total {{ $group['name'] }}
                                                </td>
                                                <td class="px-3 py-1.5 text-xs text-right font-bold text-red-700">
                                                    {{ number_format($group['total'], 2) }} {{ $currency }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @empty
                                <p class="text-gray-500 text-sm text-center py-2">No liability accounts with balance</p>
                            @endforelse
                            <div class="mt-2 pt-2 border-t-2 border-red-400">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-bold text-gray-900">Subtotal - Liabilities from Ledger</span>
                                    <span class="text-xs font-bold text-red-700">
                                        {{ number_format($liabilitiesFromLedger, 2) }} {{ $currency }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Direct Transaction Liabilities -->
                    @if(!$hasAccountingModule && ($accountsPayable > 0 || ($hasAccountsModule && $expensesAsLiabilities > 0)))
                        <div class="mb-4 bg-red-50 rounded-lg p-3 border-l-4 border-red-500">
                            <h4 class="text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-shopping-cart text-red-600 mr-2"></i>
                                Liabilities from Direct Transactions
                            </h4>
                            <table class="min-w-full">
                                <tbody class="divide-y divide-gray-100">
                                    @if($accountsPayable > 0)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 py-2 text-sm text-gray-700 pl-4">
                                                <div class="flex items-center">
                                                    <span class="font-medium">Accounts Payable</span>
                                                    <span class="ml-2 text-xs text-gray-500">(from purchase orders due)</span>
                                                </div>
                                            </td>
                                            <td class="px-3 py-2 text-sm text-right font-medium text-gray-900">
                                                {{ number_format($accountsPayable, 2) }} {{ $currency }}
                                            </td>
                                        </tr>
                                    @endif
                                    @if($hasAccountsModule && isset($expensesByBalanceSheetType['liability']) && $expensesByBalanceSheetType['liability']->count() > 0)
                                        @foreach($expensesByBalanceSheetType['liability'] as $categoryData)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2 text-sm text-gray-700 pl-4">
                                                    <div class="flex items-center">
                                                        <span class="font-medium">{{ $categoryData['category'] }} (Expenses)</span>
                                                        @if($categoryData['description'])
                                                            <span class="ml-2 text-xs text-gray-400" title="{{ $categoryData['description'] }}">
                                                                <i class="fas fa-info-circle"></i>
                                                            </span>
                                                        @endif
                                                        <span class="ml-2 text-xs text-gray-500">({{ $categoryData['count'] }} {{ $categoryData['count'] == 1 ? 'expense' : 'expenses' }})</span>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-2 text-sm text-right font-medium text-gray-900">
                                                    {{ number_format($categoryData['total'], 2) }} {{ $currency }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                    <tr class="bg-red-100 font-semibold">
                                        <td class="px-3 py-2 text-xs font-semibold text-red-700 pl-4">
                                            Subtotal - Direct Transaction Liabilities
                                        </td>
                                    <td class="px-3 py-2 text-xs text-right font-bold text-red-700">
                                        {{ number_format($accountsPayable + ($expensesAsLiabilities ?? 0), 2) }} {{ $currency }}
                                    </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <!-- Total Liabilities -->
                    @if(($hasAccountingModule && count($liabilityGroups) > 0) || $accountsPayable > 0 || ($hasAccountsModule && $expensesAsLiabilities > 0))
                        <div class="mt-4 border-t-4 border-red-600 pt-3 mb-6">
                            <div class="bg-red-50 p-4 rounded-lg">
                                @if($hasAccountingModule)
                                    <div class="flex justify-between items-center mb-2">
                                        <span class="text-sm font-medium text-gray-700">Liabilities from Ledger Accounts:</span>
                                        <span class="text-sm font-medium text-gray-900">{{ number_format($liabilitiesFromLedger, 2) }} {{ $currency }}</span>
                                    </div>
                                @else
                                    @if($accountsPayable > 0)
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-sm font-medium text-gray-700">Accounts Payable:</span>
                                            <span class="text-sm font-medium text-gray-900">{{ number_format($accountsPayable, 2) }} {{ $currency }}</span>
                                        </div>
                                    @endif
                                    @if($hasAccountsModule && $expensesAsLiabilities > 0)
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-sm font-medium text-gray-700">Accrued Expenses (Liability type):</span>
                                            <span class="text-sm font-medium text-gray-900">{{ number_format($expensesAsLiabilities, 2) }} {{ $currency }}</span>
                                        </div>
                                    @endif
                                @endif
                                <div class="flex justify-between items-center pt-2 border-t-2 border-red-400">
                                    <span class="text-xl font-bold text-red-800">TOTAL LIABILITIES</span>
                                    <span class="text-xl font-bold text-red-800">{{ number_format($totalLiabilities, 2) }} {{ $currency }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Equity Section -->
                    <div class="border-b-2 border-green-500 pb-2 mb-4 mt-8">
                        <h3 class="text-lg font-bold text-green-700 flex items-center">
                            <i class="fas fa-chart-pie mr-2"></i> EQUITY
                        </h3>
                    </div>

                    <!-- Equity from Ledger Accounts -->
                    @if($hasAccountingModule && ($equityFromLedger > 0 || $retainedEarnings != 0))
                        <div class="mb-4 bg-green-50 rounded-lg p-3 border-l-4 border-green-500">
                            <h4 class="text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-book text-green-600 mr-2"></i>
                                Equity from Ledger Accounts
                            </h4>
                            @forelse($equityGroups as $group)
                                <div class="mb-3">
                                    <h5 class="text-xs font-semibold text-gray-600 mb-2 pl-2 border-l-2 border-green-400">
                                        {{ $group['name'] }}
                                    </h5>
                                    <table class="min-w-full">
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach($group['accounts'] as $item)
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-3 py-1.5 text-sm text-gray-700 pl-6">
                                                        {{ $item['account']->name }}
                                                        @if($item['account']->code)
                                                             <span class="text-xs text-gray-400">({{ $item['account']->code }})</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-1.5 text-sm text-right font-medium {{ $item['balance'] >= 0 ? 'text-gray-900' : 'text-red-600' }}">
                                                        {{ number_format($item['balance'], 2) }} {{ $currency }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                            <tr class="bg-green-100">
                                                <td class="px-3 py-1.5 text-xs font-semibold text-green-700 pl-6">
                                                    Total {{ $group['name'] }}
                                                </td>
                                                <td class="px-3 py-1.5 text-xs text-right font-bold text-green-700">
                                                    {{ number_format($group['total'], 2) }} {{ $currency }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @empty
                                @if($equityFromLedger == 0)
                                    <p class="text-gray-500 text-sm text-center py-2">No equity accounts with balance</p>
                                @endif
                            @endforelse
                            @if(isset($retainedEarnings) && ($retainedEarnings != 0 || ($ledgerIncome ?? 0) > 0 || ($ledgerExpense ?? 0) > 0))
                                <div class="mb-3 bg-white rounded-lg border border-green-200 overflow-hidden shadow-sm">
                                    <div class="px-3 py-2 bg-green-50/80 border-b border-green-100 flex items-center justify-between">
                                        <h5 class="text-xs font-bold text-gray-700 flex items-center">
                                            <i class="fas fa-coins text-green-600 mr-1.5"></i> Retained Earnings (Profit / Loss for Period)
                                        </h5>
                                        <span class="text-xs font-bold {{ $retainedEarnings >= 0 ? 'text-green-700' : 'text-red-700' }}">
                                            {{ number_format($retainedEarnings, 2) }} {{ $currency }}
                                        </span>
                                    </div>
                                    <table class="min-w-full text-xs">
                                        <tbody class="divide-y divide-gray-100">
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-1.5 text-gray-600 pl-6">
                                                    Total Operating Revenue / Income:
                                                </td>
                                                <td class="px-3 py-1.5 text-right font-medium text-green-600">
                                                    +{{ number_format($ledgerIncome ?? 0, 2) }} {{ $currency }}
                                                </td>
                                            </tr>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-1.5 text-gray-600 pl-6">
                                                    Less: Total Business Expenses (COGS &amp; Operating Expenses):
                                                </td>
                                                <td class="px-3 py-1.5 text-right font-medium text-red-600">
                                                    -{{ number_format($ledgerExpense ?? 0, 2) }} {{ $currency }}
                                                </td>
                                            </tr>
                                            <tr class="bg-gray-50/80 font-bold border-t border-gray-200">
                                                <td class="px-3 py-1.5 text-gray-800 pl-6">
                                                    Net Profit / (Loss) Transferred to Equity:
                                                </td>
                                                <td class="px-3 py-1.5 text-right {{ $retainedEarnings >= 0 ? 'text-green-700' : 'text-red-700' }}">
                                                    {{ number_format($retainedEarnings, 2) }} {{ $currency }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <div class="px-3 py-1.5 bg-gray-50 text-[11px] text-gray-500 border-t border-gray-100">
                                        <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                                        <strong>ERP Principle (IFRS IAS 1):</strong> Operating expenses reduce Net Profit in the P&amp;L statement, flowing into Balance Sheet Equity via Retained Earnings while cash/bank assets decrease by the same amount.
                                    </div>
                                </div>
                            @endif
                            <div class="mt-2 pt-2 border-t-2 border-green-400">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-bold text-gray-900">Subtotal - Total Equity</span>
                                    <span class="text-xs font-bold text-green-700">
                                        {{ number_format($totalEquity, 2) }} {{ $currency }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Direct Transaction Equity -->
                    @if(!$hasAccountingModule)
                    <div class="mb-4 bg-green-50 rounded-lg p-3 border-l-4 border-green-500">
                        <h4 class="text-sm font-semibold text-gray-700 mb-2 flex items-center">
                            <i class="fas fa-coins text-green-600 mr-2"></i>
                            Equity from Direct Transactions
                        </h4>
                        <table class="min-w-full">
                            <tbody class="divide-y divide-gray-100">
                                @if($capitalAmounts > 0)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 py-2 text-sm text-gray-700 pl-4">
                                            <div class="flex items-center">
                                                <span class="font-medium">Capital Investments</span>
                                                <span class="ml-2 text-xs text-gray-500">(from capital amounts)</span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-sm text-right font-medium text-gray-900">
                                            {{ number_format($capitalAmounts, 2) }} {{ $currency }}
                                        </td>
                                    </tr>
                                @endif
                                @if($hasAccountsModule && isset($expensesByBalanceSheetType['equity']) && $expensesByBalanceSheetType['equity']->count() > 0)
                                    @foreach($expensesByBalanceSheetType['equity'] as $categoryData)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 py-2 text-sm text-gray-700 pl-4">
                                                <div class="flex items-center">
                                                    <span class="font-medium">{{ $categoryData['category'] }} (Expenses)</span>
                                                    @if($categoryData['description'])
                                                        <span class="ml-2 text-xs text-gray-400" title="{{ $categoryData['description'] }}">
                                                            <i class="fas fa-info-circle"></i>
                                                        </span>
                                                    @endif
                                                    <span class="ml-2 text-xs text-gray-500">({{ $categoryData['count'] }} {{ $categoryData['count'] == 1 ? 'expense' : 'expenses' }})</span>
                                                </div>
                                            </td>
                                            <td class="px-3 py-2 text-sm text-right font-medium text-gray-900">
                                                {{ number_format($categoryData['total'], 2) }} {{ $currency }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                                <tr class="bg-green-100">
                                    <td class="px-3 py-2 text-xs font-semibold text-green-700 pl-4">
                                        Subtotal - Direct Transaction Equity
                                    </td>
                                    <td class="px-3 py-2 text-xs text-right font-bold text-green-700">
                                        {{ number_format($totalEquity, 2) }} {{ $currency }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    @endif

                    <!-- Total Equity -->
                    <div class="mt-4 border-t-4 border-green-600 pt-3">
                        <div class="bg-green-50 p-4 rounded-lg">
                                @if($hasAccountingModule)
                                    <div class="flex justify-between items-center mb-2">
                                        <span class="text-sm font-medium text-gray-700">Equity from Ledger Accounts:</span>
                                        <span class="text-sm font-medium text-gray-900">{{ number_format($equityFromLedger, 2) }} {{ $currency }}</span>
                                    </div>
                                    @if($retainedEarnings != 0)
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-sm font-medium text-gray-700">Retained Earnings (Net Profit):</span>
                                            <span class="text-sm font-medium {{ $retainedEarnings >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ number_format($retainedEarnings, 2) }} {{ $currency }}</span>
                                        </div>
                                    @endif
                                @else
                                    <div class="flex justify-between items-center mb-2">
                                        <span class="text-sm font-medium text-gray-700">Capital Investments:</span>
                                        <span class="text-sm font-medium text-gray-900">{{ number_format($capitalAmounts, 2) }} {{ $currency }}</span>
                                    </div>
                                    @if($hasAccountsModule && $expensesAsEquity > 0)
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-sm font-medium text-gray-700">Expenses (Equity type):</span>
                                            <span class="text-sm font-medium text-gray-900">{{ number_format($expensesAsEquity, 2) }} {{ $currency }}</span>
                                        </div>
                                    @endif
                                @endif
                            <div class="flex justify-between items-center pt-2 border-t-2 border-green-400">
                                <span class="text-xl font-bold text-green-800">TOTAL EQUITY</span>
                                <span class="text-xl font-bold text-green-800">{{ number_format($totalEquity, 2) }} {{ $currency }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Liabilities + Equity -->
                    <div class="mt-6 border-t-4 border-purple-600 pt-3">
                        <div class="bg-purple-50 p-4 rounded-lg">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-700">Total Liabilities:</span>
                                <span class="text-sm font-medium text-gray-900">{{ number_format($totalLiabilities, 2) }} {{ $currency }}</span>
                            </div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-700">Total Equity:</span>
                                <span class="text-sm font-medium text-gray-900">{{ number_format($totalEquity, 2) }} {{ $currency }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t-2 border-purple-400">
                                <span class="text-xl font-bold text-purple-800">TOTAL LIABILITIES + EQUITY</span>
                                <span class="text-xl font-bold text-purple-800">{{ number_format($totalLiabilitiesAndEquity, 2) }} {{ $currency }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Balance Check Section -->
            <div class="mt-8 border-t-2 border-gray-300 pt-6">
                <h4 class="text-lg font-semibold text-gray-700 mb-4 text-center">
                    <i class="fas fa-balance-scale mr-2"></i> Balance Sheet Verification
                </h4>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div class="bg-blue-50 rounded-lg p-4">
                        <p class="text-sm text-blue-600 font-medium mb-2">Total Assets</p>
                        <p class="text-xl font-bold text-blue-800 mb-1">{{ number_format($totalAssets, 2) }} {{ $currency }}</p>
                        <div class="text-xs text-gray-600 mt-2 space-y-1">
                            @if($hasAccountingModule)
                            <div>General Ledger: {{ number_format($assetsFromLedger, 2) }}</div>
                            @else
                            <div>Direct Operations: {{ number_format($inventoryValue + $accountsReceivable + $cashFromSales + ($expensesAsAssets ?? 0), 2) }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center justify-center">
                        <span class="text-2xl font-bold text-gray-400">=</span>
                    </div>
                    <div class="bg-purple-50 rounded-lg p-4">
                        <p class="text-sm text-purple-600 font-medium mb-2">Liabilities + Equity</p>
                        <p class="text-xl font-bold text-purple-800 mb-1">{{ number_format($totalLiabilitiesAndEquity, 2) }} {{ $currency }}</p>
                        <div class="text-xs text-gray-600 mt-2 space-y-1">
                            <div>Liabilities: {{ number_format($totalLiabilities, 2) }}</div>
                            <div>Equity: {{ number_format($totalEquity, 2) }}</div>
                        </div>
                    </div>
                </div>

                @if($isBalanced)
                    <div class="p-4 bg-green-50 border-l-4 border-green-500 rounded-r-lg">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-500 text-xl mr-3"></i>
                            <div>
                                <p class="text-green-800 font-semibold">Balance Sheet is Balanced</p>
                                <p class="text-green-600 text-sm">Assets equal Liabilities plus Equity (Accounting Equation verified)</p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-red-500 text-xl mr-3"></i>
                            <div>
                                <p class="text-red-800 font-semibold">Balance Sheet is NOT Balanced</p>
                                <p class="text-red-600 text-sm">
                                    Difference: <strong>{{ number_format($difference, 2) }}</strong> - Please review your transactions and journal entries.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Summary Cards -->
            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-4 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-100 text-sm">Total Assets</p>
                            <p class="text-2xl font-bold">{{ number_format($totalAssets, 2) }}</p>
                        </div>
                        <i class="fas fa-landmark text-3xl text-blue-200"></i>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl p-4 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-red-100 text-sm">Total Liabilities</p>
                            <p class="text-2xl font-bold">{{ number_format($totalLiabilities, 2) }}</p>
                        </div>
                        <i class="fas fa-hand-holding-usd text-3xl text-red-200"></i>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-4 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm">Total Equity</p>
                            <p class="text-2xl font-bold">{{ number_format($totalEquity, 2) }}</p>
                        </div>
                        <i class="fas fa-chart-pie text-3xl text-green-200"></i>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl p-4 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-100 text-sm">Total Liabilities + Equity</p>
                            <p class="text-2xl font-bold">{{ number_format($totalLiabilitiesAndEquity, 2) }}</p>
                        </div>
                        <i class="fas fa-balance-scale text-3xl text-purple-200"></i>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-{{ $retainedEarnings >= 0 ? 'emerald' : 'orange' }}-500 to-{{ $retainedEarnings >= 0 ? 'emerald' : 'orange' }}-600 rounded-xl p-4 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-{{ $retainedEarnings >= 0 ? 'emerald' : 'orange' }}-100 text-sm">Retained {{ $retainedEarnings >= 0 ? 'Earnings' : 'Deficit' }}</p>
                            <p class="text-2xl font-bold">{{ number_format(abs($retainedEarnings), 2) }}</p>
                        </div>
                        <i class="fas fa-{{ $retainedEarnings >= 0 ? 'arrow-up' : 'arrow-down' }} text-3xl text-{{ $retainedEarnings >= 0 ? 'emerald' : 'orange' }}-200"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    @media print {
        .no-print { display: none !important; }
        body { font-size: 12px; }
        .print\:shadow-none { box-shadow: none !important; }
        .print\:bg-white { background-color: white !important; }
        .print\:border-b-2 { border-bottom-width: 2px !important; }
        .print\:border-gray-300 { border-color: #d1d5db !important; }
        .print\:text-gray-900 { color: #111827 !important; }
        .print\:text-gray-600 { color: #4b5563 !important; }
    }
</style>
@endpush
@endsection
