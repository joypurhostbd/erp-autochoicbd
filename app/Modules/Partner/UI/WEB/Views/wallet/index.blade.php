@extends('partner::layouts.partner')

@section('title', 'Wholesale Wallet & Billing')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Wholesale Wallet &amp; Billing</h1>
            <p class="text-xs text-slate-500 mt-1">Immutable prepaid credit ledger and wholesale transaction history.</p>
        </div>
    </div>

    <!-- Balance & Purchasing Power Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Prepaid Balance</span>
            <div class="mt-2 flex items-baseline gap-1">
                <span class="text-xs font-bold text-slate-400">৳</span>
                <span class="text-3xl font-black text-slate-900">{{ number_format($cachedBalance, 2) }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Account: <span class="font-mono text-slate-700 font-bold">{{ $billingAccount->account_number ?? 'WLT-N/A' }}</span></p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Credit Limit</span>
            <div class="mt-2 flex items-baseline gap-1">
                <span class="text-xs font-bold text-slate-400">৳</span>
                <span class="text-3xl font-black text-slate-700">{{ number_format($creditLimit, 2) }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Platform approved credit line</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Purchasing Power</span>
            <div class="mt-2 flex items-baseline gap-1">
                <span class="text-xs font-bold text-emerald-500">৳</span>
                <span class="text-3xl font-black text-emerald-600">{{ number_format($availableBalance, 2) }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Balance + Credit Limit</p>
        </div>
    </div>

    <!-- Top-Up Form Card -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs">
        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
            <i class="fas fa-plus-circle text-emerald-500 text-xs"></i> Top-up Prepaid Wallet Balance
        </h3>

        <form method="POST" action="{{ route('partner.wallet.deposit') }}" class="flex flex-wrap items-end gap-4">
            @csrf

            <div class="flex-1 min-w-[180px]">
                <label for="amount" class="block text-xs font-bold text-slate-700 mb-1">Deposit Amount (৳) <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="10" id="amount" name="amount" required placeholder="e.g. 5000.00"
                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 font-bold focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
            </div>

            <div class="flex-1 min-w-[180px]">
                <label for="reference_id" class="block text-xs font-bold text-slate-700 mb-1">Bank / TrxID Reference</label>
                <input type="text" id="reference_id" name="reference_id" placeholder="e.g. BKASH-90231892"
                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
            </div>

            <div class="flex-1 min-w-[220px]">
                <label for="description" class="block text-xs font-bold text-slate-700 mb-1">Description / Notes</label>
                <input type="text" id="description" name="description" placeholder="e.g. Wholesale advance deposit"
                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
            </div>

            <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 shadow-xs transition-colors cursor-pointer self-end">
                <i class="fas fa-arrow-down mr-1"></i> Add Funds
            </button>
        </form>
    </div>

    <!-- Filter & Ledger Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fas fa-list-check text-slate-400 text-xs"></i> Transaction Ledger (Audit Trail)
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-5">Transaction #</th>
                        <th class="py-3.5 px-4">Type</th>
                        <th class="py-3.5 px-4">Direction</th>
                        <th class="py-3.5 px-4">Amount</th>
                        <th class="py-3.5 px-4">Balance Before</th>
                        <th class="py-3.5 px-4">Balance After</th>
                        <th class="py-3.5 px-4">Reference</th>
                        <th class="py-3.5 px-5 text-right">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-5 font-mono font-bold text-slate-900">{{ $tx->transaction_number }}</td>
                            <td class="py-3.5 px-4 font-medium capitalize">{{ str_replace('_', ' ', $tx->type->value ?? $tx->type) }}</td>
                            <td class="py-3.5 px-4">
                                @if(($tx->direction->value ?? $tx->direction) === 'credit')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Credit</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Debit</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-bold {{ ($tx->direction->value ?? $tx->direction) === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ ($tx->direction->value ?? $tx->direction) === 'credit' ? '+' : '-' }}৳{{ number_format($tx->amount, 2) }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-500">৳{{ number_format($tx->balance_before, 2) }}</td>
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-800">৳{{ number_format($tx->balance_after, 2) }}</td>
                            <td class="py-3.5 px-4 text-slate-500 font-mono text-[11px]">{{ $tx->reference_id ?? 'N/A' }}</td>
                            <td class="py-3.5 px-5 text-right text-slate-400 text-[11px]">{{ $tx->created_at->format('M d, Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <i class="fas fa-receipt text-3xl mb-3 block text-slate-300"></i>
                                <span class="text-sm font-semibold">No transactions recorded in this wallet.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
