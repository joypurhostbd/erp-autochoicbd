@extends('layouts.app')

@section('title', 'General Ledger Statement')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('account-groups.index') }}" class="hover:text-blue-600 font-medium">Accounting</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <a href="{{ route('accounting.reports.index') }}" class="hover:text-blue-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">General Ledger</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-book text-orange-600 mr-3"></i>
                General Ledger Statement
            </h1>
            <p class="text-sm text-gray-600 mt-1">Detailed transaction ledger and running balances for individual chart of accounts.</p>
        </div>
        <div class="flex items-center space-x-3">
            @if(isset($ledgerAccount) && $ledgerAccount)
                @php
                    $currentParams = [
                        'ledger_account_id' => $ledgerAccount->id,
                        'date_from' => $date_from,
                        'date_to' => $date_to,
                    ];
                @endphp
                <a href="{{ route('accounting.reports.ledger-statement.export-csv', $currentParams) }}"
                   class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                    <i class="fas fa-file-csv mr-2"></i>Export CSV
                </a>
                <a href="{{ route('accounting.reports.ledger-statement.export-pdf', $currentParams) }}"
                   class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
            @endif
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-print mr-2"></i>Print
            </button>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('accounting.ledger') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <!-- Ledger Account -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Select Ledger Account *</label>
                    <select name="ledger_account_id" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                        <option value="">-- Choose Account --</option>
                        @php
                            $groupedAccounts = $ledgerAccounts->groupBy(function($item) {
                                return $item->accountGroup ? $item->accountGroup->name . ' (' . ucfirst($item->accountGroup->type) . ')' : ucfirst($item->type);
                            });
                            $selectedAccountId = (string) request('ledger_account_id', isset($ledgerAccount) && $ledgerAccount ? $ledgerAccount->id : '');
                        @endphp
                        @foreach($groupedAccounts as $groupName => $accs)
                            <optgroup label="{{ $groupName }}">
                                @foreach($accs as $acc)
                                    <option value="{{ $acc->id }}" {{ $selectedAccountId === (string)$acc->id ? 'selected' : '' }}>
                                        {{ $acc->code ? "[{$acc->code}] " : '' }}{{ $acc->name }} ({{ ucfirst($acc->type) }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <!-- Date From -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">From Date *</label>
                    <input type="date" name="date_from" value="{{ $date_from }}" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                </div>

                <!-- Date To -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">To Date *</label>
                    <input type="date" name="date_to" value="{{ $date_to }}" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                </div>
            </div>

            <!-- Presets & Submit -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-gray-100">
                <div class="flex flex-wrap items-center gap-1.5 text-xs text-gray-600">
                    <span class="font-bold uppercase tracking-wider text-gray-400 mr-1">Period:</span>
                    @php
                        $activeAccId = request('ledger_account_id', isset($ledgerAccount) && $ledgerAccount ? $ledgerAccount->id : null);
                    @endphp
                    <a href="{{ route('accounting.ledger', ['ledger_account_id' => $activeAccId, 'date_from' => now()->toDateString(), 'date_to' => now()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Today</a>
                    <a href="{{ route('accounting.ledger', ['ledger_account_id' => $activeAccId, 'date_from' => now()->startOfWeek()->toDateString(), 'date_to' => now()->endOfWeek()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">This Week</a>
                    <a href="{{ route('accounting.ledger', ['ledger_account_id' => $activeAccId, 'date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">This Month</a>
                    <a href="{{ route('accounting.ledger', ['ledger_account_id' => $activeAccId, 'date_from' => now()->subMonth()->startOfMonth()->toDateString(), 'date_to' => now()->subMonth()->endOfMonth()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Last Month</a>
                    <a href="{{ route('accounting.ledger', ['ledger_account_id' => $activeAccId, 'date_from' => now()->startOfQuarter()->toDateString(), 'date_to' => now()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">This Quarter</a>
                    <a href="{{ route('accounting.ledger', ['ledger_account_id' => $activeAccId, 'date_from' => now()->startOfYear()->toDateString(), 'date_to' => now()->toDateString()]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">This Year</a>
                </div>
                <div class="flex items-center space-x-2">
                    <button type="submit" class="px-6 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all">
                        <i class="fas fa-sync-alt mr-1.5"></i>Generate Statement
                    </button>
                </div>
            </div>
        </form>
    </div>

    @if(isset($ledgerAccount) && $ledgerAccount)
        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <div class="bg-gradient-to-br from-slate-700 to-slate-800 rounded-2xl p-5 text-white shadow-md">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-300 mb-1">Opening Balance</p>
                <p class="text-2xl font-extrabold">{{ number_format($openingBalance, 2) }}</p>
                <p class="text-xs text-slate-300 mt-1 opacity-90">Before {{ \Carbon\Carbon::parse($date_from)->format('M d, Y') }}</p>
            </div>
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 rounded-2xl p-5 text-white shadow-md">
                <p class="text-xs font-bold uppercase tracking-wider text-blue-100 mb-1">Total Debits</p>
                <p class="text-2xl font-extrabold">{{ number_format($totalDebits ?? 0, 2) }}</p>
                <p class="text-xs text-blue-100 mt-1 opacity-90">Inflow / Charges</p>
            </div>
            <div class="bg-gradient-to-br from-indigo-600 to-purple-700 rounded-2xl p-5 text-white shadow-md">
                <p class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-1">Total Credits</p>
                <p class="text-2xl font-extrabold">{{ number_format($totalCredits ?? 0, 2) }}</p>
                <p class="text-xs text-purple-100 mt-1 opacity-90">Outflow / Credits</p>
            </div>
            <div class="bg-gradient-to-br from-amber-600 to-orange-700 rounded-2xl p-5 text-white shadow-md">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-100 mb-1">Net Movement</p>
                <p class="text-2xl font-extrabold">{{ number_format($netMovement ?? 0, 2) }}</p>
                <p class="text-xs text-amber-100 mt-1 opacity-90">During Period</p>
            </div>
            <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-100 mb-1">Closing Balance</p>
                <p class="text-2xl font-extrabold">{{ number_format($closingBalance, 2) }} <span class="text-xs font-normal">{{ $currency ?? 'BDT' }}</span></p>
                <p class="text-xs text-emerald-100 mt-1 opacity-90">As of {{ \Carbon\Carbon::parse($date_to)->format('M d, Y') }}</p>
            </div>
        </div>

        <!-- Ledger Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $ledgerAccount->name }}</h2>
                    <p class="text-xs text-gray-500 font-mono">{{ $ledgerAccount->code ?? 'No Code' }} | Group: {{ $ledgerAccount->accountGroup->name ?? 'General' }} | Nature: {{ strtoupper($ledgerAccount->balance_type) }} Balance | Type: {{ ucfirst($ledgerAccount->type) }}</p>
                </div>
                <div class="text-xs font-semibold text-gray-500">
                    Period: {{ \Carbon\Carbon::parse($date_from)->format('M d, Y') }} - {{ \Carbon\Carbon::parse($date_to)->format('M d, Y') }}
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Date</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Voucher #</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Narration & Entity</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-blue-700 uppercase tracking-wider">Debit ({{ $currency ?? 'BDT' }})</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-purple-700 uppercase tracking-wider">Credit ({{ $currency ?? 'BDT' }})</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-900 uppercase tracking-wider">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        <tr class="bg-slate-50/60 font-semibold">
                            <td class="px-5 py-3.5 text-xs text-gray-600">{{ \Carbon\Carbon::parse($date_from)->format('M d, Y') }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500 italic">OPENING</td>
                            <td class="px-5 py-3.5 text-xs text-gray-700 font-bold">Opening Balance Brought Forward</td>
                            <td class="px-5 py-3.5 text-right text-xs text-gray-400">-</td>
                            <td class="px-5 py-3.5 text-right text-xs text-gray-400">-</td>
                            <td class="px-5 py-3.5 text-right text-sm font-extrabold text-gray-900">{{ number_format($openingBalance, 2) }}</td>
                        </tr>
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-gray-700 font-medium">
                                    {{ \Carbon\Carbon::parse($tx->transaction_date)->format('M d, Y') }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($tx->voucher)
                                        <a href="{{ route('vouchers.show', $tx->voucher_id) }}" class="font-mono font-bold text-orange-600 hover:text-orange-800 text-xs hover:underline">
                                            {{ $tx->voucher->voucher_number }}
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400 font-mono">TX-{{ $tx->id }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-800">
                                    <div>{{ $tx->narration ?: 'Ledger entry' }}</div>
                                    @if($tx->subLedger)
                                        <div class="text-[11px] text-gray-500 font-medium mt-0.5">
                                            <i class="fas fa-tag mr-1 text-gray-400"></i>{{ $tx->subLedger->name }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-semibold text-blue-600">
                                    {{ $tx->entry_type === 'debit' ? number_format($tx->amount, 2) : '-' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-semibold text-purple-600">
                                    {{ $tx->entry_type === 'credit' ? number_format($tx->amount, 2) : '-' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-extrabold text-gray-900">
                                    {{ number_format($tx->running_balance, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-inbox text-gray-300 text-3xl mb-2 block"></i>
                                    No ledger transactions recorded in this date range.
                                </td>
                            </tr>
                        @endforelse
                        <tr class="bg-slate-100/80 font-bold border-t-2 border-slate-300">
                            <td colspan="3" class="px-5 py-4 text-right text-sm text-gray-900">Period Total & Closing Balance:</td>
                            <td class="px-5 py-4 text-right text-sm text-blue-700">{{ number_format($totalDebits ?? 0, 2) }}</td>
                            <td class="px-5 py-4 text-right text-sm text-purple-700">{{ number_format($totalCredits ?? 0, 2) }}</td>
                            <td class="px-5 py-4 text-right text-base text-emerald-700">{{ number_format($closingBalance, 2) }} {{ $currency ?? 'BDT' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- Account Quick Selection Grid when no account selected -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-orange-50 rounded-2xl flex items-center justify-center text-orange-600 shadow-sm">
                    <i class="fas fa-book-open text-3xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-1">Select an Account to View Ledger Statement</h3>
                <p class="text-sm text-gray-500 max-w-lg mx-auto mb-6">Choose any ledger account from the dropdown above or click on any account below to view its complete transaction history and running balances.</p>
            </div>

            <!-- Quick Account Grid -->
            <div>
                <h4 class="text-sm font-bold text-gray-700 uppercase tracking-wider mb-4">Chart of Accounts — Quick Access</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    @foreach($ledgerAccounts as $acc)
                        <a href="{{ route('accounting.ledger', ['ledger_account_id' => $acc->id, 'date_from' => $date_from, 'date_to' => $date_to]) }}"
                           class="group bg-white rounded-2xl border border-gray-100 p-4 shadow-sm hover:shadow-md hover:border-orange-200 transition-all">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-lg {{ $acc->type === 'asset' ? 'bg-blue-50 text-blue-700' : ($acc->type === 'liability' ? 'bg-purple-50 text-purple-700' : ($acc->type === 'income' ? 'bg-emerald-50 text-emerald-700' : ($acc->type === 'expense' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700'))) }}">
                                    {{ $acc->code ?? 'N/A' }}
                                </span>
                                <span class="text-[11px] font-semibold uppercase text-gray-400">
                                    {{ $acc->type }}
                                </span>
                            </div>
                            <h5 class="font-bold text-gray-900 group-hover:text-orange-600 transition-colors text-sm mb-1 line-clamp-1">
                                {{ $acc->name }}
                            </h5>
                            <p class="text-xs text-gray-500 mb-3 line-clamp-1">
                                {{ $acc->accountGroup->name ?? 'General Group' }}
                            </p>
                            <div class="flex items-center justify-between pt-2 border-t border-gray-50 text-xs">
                                <span class="text-gray-400 font-medium">Balance:</span>
                                <span class="font-bold text-gray-900">
                                    {{ number_format($acc->current_balance ?? 0, 2) }} {{ $currency ?? 'BDT' }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
