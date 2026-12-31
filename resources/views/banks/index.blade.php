@extends('layouts.app')

@section('title', 'Bank Management')

@section('content')
@php($hideLayoutAlerts = true)
<div class="min-h-screen bg-slate-50/60">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-sm text-slate-500 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('cash-register.index') }}" class="hover:text-orange-600 transition-colors font-medium">
                <i class="fas fa-arrow-left mr-1"></i> Cash Register
            </a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <span class="text-slate-700 font-medium">Bank Management</span>
        </nav>

        {{-- Success / error --}}
        @if(session('success'))
            <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 px-4 py-3 rounded-r-lg flex items-center justify-between">
                <span><i class="fas fa-check-circle text-emerald-500 mr-2"></i>{{ session('success') }}</span>
                <button type="button" onclick="this.closest('div').remove()" class="text-emerald-600 hover:text-emerald-800"><i class="fas fa-times"></i></button>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg flex items-center justify-between">
                <span><i class="fas fa-exclamation-circle text-red-500 mr-2"></i>{{ session('error') }}</span>
                <button type="button" onclick="this.closest('div').remove()" class="text-red-600 hover:text-red-800"><i class="fas fa-times"></i></button>
            </div>
        @endif
        @if($errors->any())
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg">
                <ul class="list-disc list-inside text-sm">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Page header --}}
        <header class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-6 mb-8">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900 tracking-tight">Bank Management</h1>
                <p class="mt-1 text-sm text-slate-500 max-w-xl">Manage bank accounts and view transaction volume by bank. Active banks appear as payment options in POS.</p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                @if(($banksForTransfer ?? collect())->count() >= 1)
                <button type="button" onclick="document.getElementById('fund-transfer-modal').classList.remove('hidden')" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors">
                    <i class="fas fa-exchange-alt text-slate-600"></i> Fund transfer
                </button>
                @endif
                <a href="{{ route('banks.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors">
                    <i class="fas fa-plus text-xs"></i> Add bank
                </a>
            </div>
        </header>

        {{-- Stats --}}
        @if(($totalBanks ?? 0) > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-xl border border-slate-200/80 px-5 py-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Active Banks</p>
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Total: {{ $totalBanks }}</span>
                </div>
                <p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $activeBanksCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-slate-400">Available in POS tender</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/80 px-5 py-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Bank Balance</p>
                    <span class="text-xs font-medium text-slate-400">{{ $storeCurrency ?? 'BDT' }}</span>
                </div>
                <p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums font-mono">{{ number_format($totalBankBalance ?? 0, 2) }}</p>
                <p class="mt-1 text-xs text-slate-400">Across all active banks</p>
            </div>
            <div class="bg-white rounded-xl border border-amber-200/80 bg-gradient-to-br from-white to-amber-50/30 px-5 py-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-amber-800 uppercase tracking-wider">Cash in Hand / Till</p>
                    @if(($cashSource ?? '') === 'session' && !empty($openCashSession))
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-emerald-700" title="Active Session: {{ $openCashSession->session_number }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Live Till
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                            Store Cash
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-2xl font-semibold text-amber-900 tabular-nums font-mono">{{ number_format($openSessionAvailableCash ?? 0, 2) }}</p>
                <p class="mt-1 text-xs text-amber-700/80">
                    @if(($cashSource ?? '') === 'session' && !empty($openCashSession))
                        Session {{ $openCashSession->session_number }}
                    @else
                        Store cash on hand
                    @endif
                </p>
            </div>
            <div class="bg-white rounded-xl border border-emerald-200/80 bg-gradient-to-br from-white to-emerald-50/30 px-5 py-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-emerald-800 uppercase tracking-wider">Total Liquidity</p>
                    <span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-800 px-2 py-0.5 text-[10px] font-bold">Bank + Cash</span>
                </div>
                <p class="mt-1 text-2xl font-bold text-emerald-700 tabular-nums font-mono">{{ number_format($totalLiquidFunds ?? 0, 2) }}</p>
                <p class="mt-1 text-xs text-emerald-600/80">Combined liquid capital</p>
            </div>
        </div>
        @endif

        {{-- Fund transfer records --}}
        <section class="mb-8" aria-labelledby="fund-transfer-records-heading">
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 id="fund-transfer-records-heading" class="text-base font-semibold text-slate-900 flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-100 text-orange-700">
                            <i class="fas fa-exchange-alt text-sm"></i>
                        </span>
                        Fund transfer records
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">Latest transfers (Cash↔Bank and Bank→Bank).</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full" role="table">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-100">
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Date</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">From</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">To</th>
                                <th scope="col" class="px-6 py-3.5 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Amount ({{ $storeCurrency ?? 'BDT' }})</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Reference</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentTransfers ?? [] as $t)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $t['at'] ? \Illuminate\Support\Carbon::parse($t['at'])->format('M j, Y H:i') : '—' }}</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-900">{{ $t['from'] ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-900">{{ $t['to'] ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-right font-semibold text-slate-900 tabular-nums font-mono">{{ number_format((float)($t['amount'] ?? 0), 2) }}</td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $t['reference'] ?: '—' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">No transfers yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- Transaction by bank report --}}
        <section class="mb-8" aria-labelledby="transaction-by-bank-heading">
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 id="transaction-by-bank-heading" class="text-base font-semibold text-slate-900 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                                        <i class="fas fa-chart-pie text-sm"></i>
                                    </span>
                                    Transaction volume by bank
                                </h2>
                                <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-blue-700/10">Sales Turnover (Period)</span>
                            </div>
                            <p class="mt-1 text-xs sm:text-sm text-slate-500">Customer payments collected through POS/Orders during this period. (Turnover volume, distinct from ledger balances).</p>
                        </div>
                        <form id="banks-transaction-filter" class="flex flex-wrap gap-2 items-center">
                            <input type="search" name="search" value="{{ request('search', '') }}" placeholder="Bank name or code…" aria-label="Search" class="h-9 rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500/30 w-[160px] sm:w-[180px] px-3">
                            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" aria-label="From date" class="h-9 rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500/30 w-[130px] px-3">
                            <span class="text-slate-400 text-sm">–</span>
                            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" aria-label="To date" class="h-9 rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500/30 w-[130px] px-3">
                            <button type="submit" class="h-9 rounded-lg bg-slate-900 text-white px-4 text-sm font-medium hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 transition-colors">
                                Apply
                            </button>
                        </form>
                    </div>
                </div>
                <div id="banks-transaction-content">
                    <div id="banks-transaction-table-wrap" class="overflow-x-auto {{ (count($transactionSummary ?? []) > 0 || ($cashCount ?? 0) > 0) ? '' : 'hidden' }}">
                        <table class="min-w-full" role="table">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-100">
                                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Bank</th>
                                    <th scope="col" class="px-6 py-3.5 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Transactions</th>
                                    <th scope="col" class="px-6 py-3.5 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Total ({{ $storeCurrency ?? 'BDT' }})</th>
                                </tr>
                            </thead>
                            <tbody id="banks-transaction-tbody" class="divide-y divide-slate-100">
                                @foreach($transactionSummary ?? [] as $row)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-6 py-4 text-sm font-medium text-slate-900">{{ $row['bank_name'] }}</td>
                                    <td class="px-6 py-4 text-sm text-right text-slate-600 tabular-nums font-mono">{{ number_format($row['count']) }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-semibold text-slate-900 tabular-nums font-mono">{{ number_format($row['total'], 2) }}</td>
                                </tr>
                                @endforeach
                                @if(($cashCount ?? 0) > 0 || ($cashTotal ?? 0) > 0)
                                <tr class="hover:bg-slate-50/50 transition-colors bg-amber-50/50">
                                    <td class="px-6 py-4 text-sm font-medium text-slate-900">Cash</td>
                                    <td class="px-6 py-4 text-sm text-right text-slate-600 tabular-nums font-mono">{{ number_format($cashCount ?? 0) }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-semibold text-slate-900 tabular-nums font-mono">{{ number_format($cashTotal ?? 0, 2) }}</td>
                                </tr>
                                @endif
                            </tbody>
                            <tfoot id="banks-transaction-tfoot">
                                <tr class="bg-slate-50 border-t border-slate-200">
                                    <td class="px-6 py-3.5 text-sm font-semibold text-slate-900">Total</td>
                                    <td class="px-6 py-3.5 text-right text-sm font-semibold text-slate-900 tabular-nums font-mono" id="banks-transaction-total-count">{{ number_format((collect($transactionSummary ?? [])->sum('count')) + ($cashCount ?? 0)) }}</td>
                                    <td class="px-6 py-3.5 text-right text-sm font-bold text-slate-900 tabular-nums font-mono" id="banks-transaction-total-amount">{{ number_format(($grandTotalByBank ?? 0) + ($cashTotal ?? 0), 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div id="banks-transaction-empty" class="px-6 py-14 text-center {{ (count($transactionSummary ?? []) > 0 || ($cashCount ?? 0) > 0) ? 'hidden' : '' }}">
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 mb-4">
                            <i class="fas fa-receipt text-xl"></i>
                        </span>
                        <p class="text-sm text-slate-500">No transactions in this period.</p>
                        <p class="mt-1 text-xs text-slate-400">Transactions appear when customers pay via bank or cash in the POS tender.</p>
                    </div>
                </div>
                <div id="banks-transaction-loading" class="hidden px-6 py-12 text-center">
                    <span class="inline-flex h-10 w-10 animate-spin items-center justify-center rounded-full border-2 border-slate-300 border-t-orange-500 text-slate-500"></span>
                    <p class="mt-3 text-sm text-slate-500">Loading…</p>
                </div>
            </div>
        </section>

        {{-- Banks list --}}
        <section aria-labelledby="banks-list-heading">
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h2 id="banks-list-heading" class="text-base font-semibold text-slate-900">Banks</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Bank accounts used for POS and reporting. Search to filter the list.</p>
                        </div>
                        <input type="search" id="banks-list-search" placeholder="Search banks…" aria-label="Search banks" class="h-9 rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500/30 w-full sm:w-[200px] px-3">
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full" role="table">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-100">
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Bank</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Branch</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Account</th>
                                <th scope="col" class="px-6 py-3.5 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Balance ({{ $storeCurrency ?? 'BDT' }})</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3.5 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="banks-list-tbody" class="divide-y divide-slate-100">
                            @forelse($banks as $bank)
                            <tr class="bank-row hover:bg-slate-50/50 transition-colors" data-bank-name="{{ strtolower($bank->name) }}" data-bank-code="{{ strtolower($bank->code ?? '') }}">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                                            <i class="fas fa-university text-sm"></i>
                                        </span>
                                        <div>
                                            <a href="{{ route('banks.show', $bank) }}" class="text-sm font-medium text-slate-900 hover:text-orange-600 transition-colors">{{ $bank->name }}</a>
                                            @if($bank->code)
                                                <span class="block text-xs text-slate-500">{{ $bank->code }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $bank->branch_name ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-slate-600">
                                    @if($bank->account_number || $bank->account_holder_name)
                                        <span class="font-medium text-slate-900">{{ $bank->account_holder_name ?? '—' }}</span>
                                        @if($bank->account_number)
                                            <span class="block text-xs text-slate-500 font-mono">{{ $bank->account_number }}</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-right font-semibold text-slate-900 tabular-nums font-mono">{{ number_format((float) $bank->opening_balance, 2) }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ $bank->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        @if($bank->is_active)
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        @endif
                                        {{ $bank->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('banks.show', $bank) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                                            <i class="fas fa-eye text-[10px]"></i> View
                                        </a>
                                        <a href="{{ route('banks.edit', $bank) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                                            <i class="fas fa-pen text-[10px]"></i> Edit
                                        </a>
                                        <form action="{{ route('banks.destroy', $bank) }}" method="POST" class="inline" onsubmit="return confirm('Delete this bank? It will no longer appear in POS.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50/80 px-2.5 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100 transition-colors">
                                                <i class="fas fa-trash-alt text-[10px]"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <span class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400 mb-4">
                                        <i class="fas fa-university text-2xl"></i>
                                    </span>
                                    <p class="text-sm font-medium text-slate-700">No banks yet</p>
                                    <p class="mt-1 text-sm text-slate-500 max-w-sm mx-auto">Add bank accounts to use them as payment methods in the POS tender.</p>
                                    <a href="{{ route('banks.create') }}" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-orange-700 transition-colors">
                                        <i class="fas fa-plus"></i> Add bank
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($banks->hasPages())
                <div class="px-6 py-3 border-t border-slate-100 bg-slate-50/50">{{ $banks->links() }}</div>
                @endif
            </div>
        </section>
    </div>
</div>

{{-- Fund transfer (Bank → Bank) modal --}}
<div id="fund-transfer-modal" class="fixed inset-0 bg-slate-600/50 overflow-y-auto h-full w-full z-50 hidden" aria-modal="true">
    <div class="relative top-10 mx-auto p-0 border-0 w-full max-w-md shadow-xl rounded-xl bg-white overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-exchange-alt text-orange-500"></i> Fund transfer
                </h2>
                <button type="button" onclick="document.getElementById('fund-transfer-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 p-1">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <p class="mt-1 text-sm text-slate-500">Transfer between cash and banks, or between banks. Balances are updated immediately.</p>
        </div>
        <form action="{{ route('banks.store-fund-transfer') }}" method="POST" class="p-6 space-y-4" id="fund-transfer-form">
            @csrf
            <div>
                <label for="fund_transfer_from_bank_id" class="block text-sm font-medium text-slate-700 mb-1">From <span class="text-red-500">*</span></label>
                <select name="from_bank_id" id="fund_transfer_from_bank_id" required class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500 sm:text-sm">
                    <option value="cash" {{ old('from_bank_id') == 'cash' ? 'selected' : '' }}>Cash</option>
                    @foreach($banksForTransfer ?? [] as $b)
                        <option value="{{ $b->id }}" data-balance="{{ number_format((float)$b->opening_balance, 2, '.', '') }}" {{ old('from_bank_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}{{ $b->account_number ? ' (' . $b->account_number . ')' : '' }} — {{ number_format((float) $b->opening_balance, 2) }} {{ $storeCurrency ?? 'BDT' }}</option>
                    @endforeach
                </select>
                <p id="fund-transfer-from-balance" class="mt-1 text-xs text-slate-500 hidden">Available: <span class="font-medium tabular-nums"></span> {{ $storeCurrency ?? 'BDT' }}</p>
            </div>
            <div>
                <label for="fund_transfer_to_bank_id" class="block text-sm font-medium text-slate-700 mb-1">To <span class="text-red-500">*</span></label>
                <select name="to_bank_id" id="fund_transfer_to_bank_id" required class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500 sm:text-sm">
                    <option value="cash" {{ old('to_bank_id') == 'cash' ? 'selected' : '' }}>Cash</option>
                    @foreach($banksForTransfer ?? [] as $b)
                        <option value="{{ $b->id }}" {{ old('to_bank_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}{{ $b->account_number ? ' (' . $b->account_number . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            @if(($warehouses ?? collect())->count() > 1)
            <div>
                <label for="fund_transfer_warehouse_id" class="block text-sm font-medium text-slate-700 mb-1">Till / Warehouse</label>
                <select name="warehouse_id" id="fund_transfer_warehouse_id" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500 sm:text-sm">
                    @foreach($warehouses ?? [] as $w)
                        <option value="{{ $w->id }}" {{ ($defaultWarehouseId ?? null) == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                    @endforeach
                </select>
                <p class="mt-0.5 text-xs text-slate-500">Used for Cash↔Bank transfers (which till)</p>
            </div>
            @else
            <input type="hidden" name="warehouse_id" value="{{ $defaultWarehouseId ?? '' }}">
            @endif
            <div>
                <label for="fund_transfer_amount" class="block text-sm font-medium text-slate-700 mb-1">Amount ({{ $storeCurrency ?? 'BDT' }}) <span class="text-red-500">*</span></label>
                <input type="number" name="amount" id="fund_transfer_amount" value="{{ old('amount') }}" step="0.01" min="0.01" required class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500 sm:text-sm" placeholder="0.00">
            </div>
            <div>
                <label for="fund_transfer_date" class="block text-sm font-medium text-slate-700 mb-1">Transfer date & time <span class="text-red-500">*</span></label>
                <input type="datetime-local" name="transferred_at" id="fund_transfer_date" value="{{ old('transferred_at', date('Y-m-d\TH:i')) }}" required class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500 sm:text-sm">
            </div>
            <div>
                <label for="fund_transfer_reference" class="block text-sm font-medium text-slate-700 mb-1">Reference (optional)</label>
                <input type="text" name="reference_number" id="fund_transfer_reference" value="{{ old('reference_number') }}" maxlength="100" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500 sm:text-sm" placeholder="e.g. CHQ-123">
            </div>
            <div>
                <label for="fund_transfer_notes" class="block text-sm font-medium text-slate-700 mb-1">Notes (optional)</label>
                <textarea name="notes" id="fund_transfer_notes" rows="2" maxlength="1000" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500 sm:text-sm" placeholder="Internal note">{{ old('notes') }}</textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('fund-transfer-modal').classList.add('hidden')" class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-orange-600 rounded-lg hover:bg-orange-700">Transfer</button>
            </div>
        </form>
    </div>
</div>
<script>
(function() {
    var fromSelect = document.getElementById('fund_transfer_from_bank_id');
    var balanceEl = document.getElementById('fund-transfer-from-balance');
    var warehouseSelect = document.getElementById('fund_transfer_warehouse_id');
    if (fromSelect && balanceEl) {
        var balanceSpan = balanceEl.querySelector('span');

        function getWarehouseId() {
            if (warehouseSelect) return warehouseSelect.value || '';
            // fallback hidden input (if present)
            var hidden = document.querySelector('#fund-transfer-form input[name="warehouse_id"]');
            return hidden ? (hidden.value || '') : '';
        }

        function setBalanceText(txt) {
            if (!balanceSpan) return;
            balanceSpan.textContent = txt;
        }

        function showBalance(show) {
            balanceEl.classList.toggle('hidden', !show);
        }

        function fetchAvailable() {
            var fromVal = fromSelect.value;
            if (!fromVal) {
                showBalance(false);
                return;
            }

            // Optimistic immediate UI (avoid stale values)
            showBalance(true);
            setBalanceText('…');

            var url = '{{ route("banks.available-balance") }}';
            var params = new URLSearchParams();

            if (fromVal === 'cash') {
                params.set('source', 'cash');
                var wh = getWarehouseId();
                if (wh) params.set('warehouse_id', wh);
            } else {
                params.set('source', 'bank');
                params.set('bank_id', fromVal);
            }

            fetch(url + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function(r) {
                    if (!r.ok) throw new Error('bad_response');
                    return r.json();
                })
                .then(function(data) {
                    var available = data && typeof data.available !== 'undefined' ? data.available : null;
                    if (available === null) {
                        setBalanceText('—');
                        return;
                    }
                    setBalanceText(parseFloat(available).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                })
                .catch(function() {
                    setBalanceText('—');
                });
        }

        var toSelect = document.getElementById('fund_transfer_to_bank_id');

        function syncDestinationOptions() {
            if (!fromSelect || !toSelect) return;
            var fromVal = fromSelect.value;
            var toOptions = toSelect.options;
            for (var i = 0; i < toOptions.length; i++) {
                var opt = toOptions[i];
                if (opt.value === fromVal) {
                    opt.disabled = true;
                    opt.hidden = true;
                } else {
                    opt.disabled = false;
                    opt.hidden = false;
                }
            }
            if (toSelect.value === fromVal) {
                for (var j = 0; j < toOptions.length; j++) {
                    if (!toOptions[j].disabled) {
                        toSelect.value = toOptions[j].value;
                        break;
                    }
                }
            }
        }

        fromSelect.addEventListener('change', function() {
            syncDestinationOptions();
            fetchAvailable();
        });
        if (warehouseSelect) warehouseSelect.addEventListener('change', function() {
            if (fromSelect.value === 'cash') fetchAvailable();
        });
        syncDestinationOptions();
        fetchAvailable();
    }
})();
@if(session('open_modal') || $errors->any())
document.addEventListener('DOMContentLoaded', function() {
    var key = '{{ session("open_modal", "fund-transfer") }}';
    var modalId = key.replace(/_/g, '-') + '-modal';
    var m = document.getElementById(modalId);
    if (m) m.classList.remove('hidden');
});
@endif
</script>

<script>
(function() {
    const transactionContent = document.getElementById('banks-transaction-content');
    const transactionTableWrap = document.getElementById('banks-transaction-table-wrap');
    const transactionTbody = document.getElementById('banks-transaction-tbody');
    const transactionTfoot = document.getElementById('banks-transaction-tfoot');
    const transactionEmpty = document.getElementById('banks-transaction-empty');
    const transactionLoading = document.getElementById('banks-transaction-loading');
    const filterForm = document.getElementById('banks-transaction-filter');

    function showTransactionLoading(show) {
        if (transactionContent) transactionContent.classList.toggle('hidden', show);
        if (transactionLoading) transactionLoading.classList.toggle('hidden', !show);
    }

    function renderTransactionSummary(data) {
        const summary = data.transaction_summary || [];
        const grandTotalByBank = data.grand_total ?? 0;
        const totalCountByBank = data.total_count ?? 0;
        const cashTotal = data.cash_total ?? 0;
        const cashCount = data.cash_count ?? 0;
        const hasData = summary.length > 0 || cashCount > 0 || cashTotal > 0;
        const totalCount = totalCountByBank + cashCount;
        const grandTotal = grandTotalByBank + cashTotal;

        if (!hasData) {
            if (transactionTableWrap) transactionTableWrap.classList.add('hidden');
            if (transactionEmpty) transactionEmpty.classList.remove('hidden');
        } else {
            if (transactionTableWrap) transactionTableWrap.classList.remove('hidden');
            if (transactionEmpty) transactionEmpty.classList.add('hidden');
            if (transactionTbody) {
                var rows = summary.map(function(row) {
                    var totalFormatted = parseFloat(row.total).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    var countFormatted = parseInt(row.count, 10).toLocaleString();
                    return '<tr class="hover:bg-slate-50/50 transition-colors"><td class="px-6 py-4 text-sm font-medium text-slate-900">' + escapeHtml(row.bank_name) + '</td><td class="px-6 py-4 text-sm text-right text-slate-600 tabular-nums font-mono">' + countFormatted + '</td><td class="px-6 py-4 text-sm text-right font-semibold text-slate-900 tabular-nums font-mono">' + totalFormatted + '</td></tr>';
                });
                if (cashCount > 0 || cashTotal > 0) {
                    var cashTotalFormatted = parseFloat(cashTotal).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    var cashCountFormatted = parseInt(cashCount, 10).toLocaleString();
                    rows.push('<tr class="hover:bg-slate-50/50 transition-colors bg-amber-50/50"><td class="px-6 py-4 text-sm font-medium text-slate-900">Cash</td><td class="px-6 py-4 text-sm text-right text-slate-600 tabular-nums font-mono">' + cashCountFormatted + '</td><td class="px-6 py-4 text-sm text-right font-semibold text-slate-900 tabular-nums font-mono">' + cashTotalFormatted + '</td></tr>');
                }
                transactionTbody.innerHTML = rows.join('');
            }
            if (transactionTfoot) {
                var footCells = transactionTfoot.querySelectorAll('td');
                if (footCells.length >= 3) {
                    footCells[1].textContent = totalCount.toLocaleString();
                    footCells[2].textContent = grandTotal.toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            }
        }
    }

    function escapeHtml(s) {
        const div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }

    function fetchTransactionSummary() {
        const form = filterForm;
        if (!form) return;
        const url = '{{ route("banks.transaction-summary") }}';
        const params = new URLSearchParams(new FormData(form));
        showTransactionLoading(true);
        fetch(url + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                renderTransactionSummary(data);
                showTransactionLoading(false);
            })
            .catch(function() {
                showTransactionLoading(false);
                if (transactionContent) transactionContent.classList.remove('hidden');
            });
    }

    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            fetchTransactionSummary();
        });
    }

    // Debounced search for transaction filter (optional: trigger on search input change)
    const searchInput = filterForm && filterForm.querySelector('input[name="search"]');
    if (searchInput) {
        let searchDebounce;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(fetchTransactionSummary, 350);
        });
    }

    // Banks list: client-side filter by name/code
    const banksListSearch = document.getElementById('banks-list-search');
    const bankRows = document.querySelectorAll('.bank-row');
    if (banksListSearch && bankRows.length) {
        banksListSearch.addEventListener('input', function() {
            const q = (this.value || '').toLowerCase().trim();
            bankRows.forEach(function(tr) {
                const name = (tr.getAttribute('data-bank-name') || '');
                const code = (tr.getAttribute('data-bank-code') || '');
                const show = !q || name.indexOf(q) !== -1 || code.indexOf(q) !== -1;
                tr.style.display = show ? '' : 'none';
            });
        });
    }
})();
</script>
@endsection
