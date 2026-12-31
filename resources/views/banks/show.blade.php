@extends('layouts.app')

@section('title', $bank->name . ' – Bank')

@section('content')
<div class="min-h-screen bg-slate-50/60">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-sm text-slate-500 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('cash-register.index') }}" class="hover:text-orange-600 transition-colors font-medium">
                <i class="fas fa-arrow-left mr-1"></i> Cash Register
            </a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <a href="{{ route('banks.index') }}" class="hover:text-orange-600 transition-colors font-medium">Banks</a>
            <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            <span class="text-slate-700 font-medium">{{ $bank->name }}</span>
        </nav>

        {{-- Header --}}
        <header class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-8">
            <div class="flex items-start gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <i class="fas fa-university text-xl"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-semibold text-slate-900 tracking-tight">{{ $bank->name }}</h1>
                    @if($bank->code)
                        <p class="mt-0.5 text-sm text-slate-500">{{ $bank->code }}</p>
                    @endif
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium mt-2 {{ $bank->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                        @if($bank->is_active)
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        @endif
                        {{ $bank->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('banks.edit', $bank) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                    <i class="fas fa-pen text-xs"></i> Edit
                </a>
                <a href="{{ route('banks.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 text-white px-4 py-2.5 text-sm font-medium hover:bg-slate-800 transition-colors">
                    <i class="fas fa-list text-xs"></i> All banks
                </a>
            </div>
        </header>

        {{-- Bank details card --}}
        <section class="mb-8" aria-labelledby="bank-details-heading">
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 id="bank-details-heading" class="text-base font-semibold text-slate-900">Details</h2>
                </div>
                <div class="px-6 py-5">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        @if($bank->branch_name)
                            <div>
                                <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Branch</dt>
                                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $bank->branch_name }}</dd>
                            </div>
                        @endif
                        @if($bank->account_holder_name)
                            <div>
                                <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Account holder</dt>
                                <dd class="mt-1 text-sm font-medium text-slate-900">{{ $bank->account_holder_name }}</dd>
                            </div>
                        @endif
                        @if($bank->account_number)
                            <div>
                                <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Account number</dt>
                                <dd class="mt-1 text-sm font-mono text-slate-900">{{ $bank->account_number }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Current balance</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900 tabular-nums font-mono">{{ number_format((float) $bank->opening_balance, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        @if($bank->notes)
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium text-slate-500 uppercase tracking-wider">Notes</dt>
                                <dd class="mt-1 text-sm text-slate-600">{{ $bank->notes }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>
        </section>

        {{-- Summary stats (updated by AJAX) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            <div class="bg-white rounded-xl border border-emerald-200/80 px-5 py-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Current balance</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-700 tabular-nums font-mono">{{ number_format((float) $bank->opening_balance, 2) }} <span class="text-slate-500 font-normal text-lg">{{ $storeCurrency ?? 'BDT' }}</span></p>
                <p class="mt-1 text-xs text-slate-500">Available for withdrawals and supplier payments</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/80 px-5 py-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total transacted (period)</p>
                <p id="bank-stats-total" class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums font-mono">{{ number_format($totalAmount, 2) }} <span class="text-slate-500 font-normal text-lg">{{ $storeCurrency ?? 'BDT' }}</span></p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/80 px-5 py-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Transactions</p>
                <p id="bank-stats-count" class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ number_format($transactionCount) }}</p>
            </div>
        </div>

        {{-- Transactions list --}}
        <section aria-labelledby="transactions-heading">
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h2 id="transactions-heading" class="text-base font-semibold text-slate-900 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                                    <i class="fas fa-exchange-alt text-sm"></i>
                                </span>
                                Transactions
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">Search by order or reference. Filter by date. Results update without reload.</p>
                        </div>
                        <form id="bank-transactions-filter" class="flex flex-wrap gap-2 items-center">
                            <input type="search" name="search" value="{{ request('search', '') }}" placeholder="Order or reference…" aria-label="Search" class="h-9 rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500/30 w-[160px] sm:w-[180px] px-3">
                            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" aria-label="From date" class="h-9 rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500/30 w-[130px] px-3">
                            <span class="text-slate-400 text-sm">–</span>
                            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" aria-label="To date" class="h-9 rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-1 focus:ring-orange-500/30 w-[130px] px-3">
                            <button type="submit" class="h-9 rounded-lg bg-slate-900 text-white px-4 text-sm font-medium hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 transition-colors">
                                Apply
                            </button>
                        </form>
                    </div>
                </div>
                <div id="bank-transactions-table-wrap" class="{{ $payments->isEmpty() ? 'hidden' : '' }}">
                    <div class="overflow-x-auto">
                        <table class="min-w-full" role="table">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-100">
                                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Date</th>
                                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Order</th>
                                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Reference</th>
                                    <th scope="col" class="px-6 py-3.5 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Amount ({{ $storeCurrency ?? 'BDT' }})</th>
                                </tr>
                            </thead>
                            <tbody id="bank-transactions-tbody" class="divide-y divide-slate-100">
                                @foreach($payments as $payment)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-6 py-4 text-sm text-slate-600">{{ $payment->paid_at ? $payment->paid_at->format('M j, Y H:i') : '—' }}</td>
                                    <td class="px-6 py-4">
                                        @if($payment->salesOrder)
                                            <a href="{{ route('sales-orders.show', $payment->salesOrder) }}" class="text-sm font-medium text-orange-600 hover:text-orange-700 font-mono">{{ $payment->salesOrder->order_number }}</a>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-600 font-mono">{{ $payment->reference_number ?? $payment->payment_number ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-semibold text-slate-900 tabular-nums font-mono">{{ number_format($payment->amount, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div id="bank-transactions-pagination" class="px-6 py-3 border-t border-slate-100 bg-slate-50/50">{{ $payments->links() }}</div>
                </div>
                <div id="bank-transactions-empty" class="px-6 py-14 text-center {{ $payments->isNotEmpty() ? 'hidden' : '' }}">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 mb-4">
                        <i class="fas fa-receipt text-xl"></i>
                    </span>
                    <p class="text-sm text-slate-500">No transactions in this period.</p>
                    <p class="mt-1 text-xs text-slate-400">Transactions appear when sales are paid via this bank in POS.</p>
                </div>
                <div id="bank-transactions-loading" class="hidden px-6 py-12 text-center">
                    <span class="inline-flex h-10 w-10 animate-spin items-center justify-center rounded-full border-2 border-slate-300 border-t-orange-500 text-slate-500"></span>
                    <p class="mt-3 text-sm text-slate-500">Loading…</p>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
(function () {
    const storeCurrency = @json($storeCurrency ?? 'BDT');
    const transactionsUrl = @json(route('banks.transactions', $bank));
    const form = document.getElementById('bank-transactions-filter');
    const searchInput = form && form.querySelector('input[name="search"]');
    const tbody = document.getElementById('bank-transactions-tbody');
    const paginationEl = document.getElementById('bank-transactions-pagination');
    const tableWrap = document.getElementById('bank-transactions-table-wrap');
    const emptyEl = document.getElementById('bank-transactions-empty');
    const loadingEl = document.getElementById('bank-transactions-loading');
    const statsTotal = document.getElementById('bank-stats-total');
    const statsCount = document.getElementById('bank-stats-count');

    function buildParams(page) {
        const data = new FormData(form);
        const params = new URLSearchParams();
        if (data.get('search')) params.set('search', data.get('search'));
        if (data.get('date_from')) params.set('date_from', data.get('date_from'));
        if (data.get('date_to')) params.set('date_to', data.get('date_to'));
        if (page) params.set('page', page);
        return params.toString();
    }

    function setLoading(show) {
        if (loadingEl) loadingEl.classList.toggle('hidden', !show);
        if (show) {
            if (tableWrap) tableWrap.classList.add('hidden');
            if (emptyEl) emptyEl.classList.add('hidden');
        }
    }

    function renderTable(data) {
        const payments = data.payments || [];
        const pagination = data.pagination || {};

        if (statsTotal) statsTotal.innerHTML = (Number(data.total_amount).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 })) + ' <span class="text-slate-500 font-normal text-lg">' + storeCurrency + '</span>';
        if (statsCount) statsCount.textContent = Number(data.transaction_count).toLocaleString();

        if (payments.length === 0) {
            if (tableWrap) tableWrap.classList.add('hidden');
            if (emptyEl) emptyEl.classList.remove('hidden');
            if (tbody) tbody.innerHTML = '';
        } else {
            if (tableWrap) tableWrap.classList.remove('hidden');
            if (emptyEl) emptyEl.classList.add('hidden');
            if (tbody) {
                tbody.innerHTML = payments.map(function (p) {
                    const orderCell = p.order_url
                        ? '<a href="' + escapeHtml(p.order_url) + '" class="text-sm font-medium text-orange-600 hover:text-orange-700 font-mono">' + escapeHtml(p.order_number) + '</a>'
                        : '<span class="text-slate-400">—</span>';
                    return '<tr class="hover:bg-slate-50/50 transition-colors">' +
                        '<td class="px-6 py-4 text-sm text-slate-600">' + escapeHtml(p.paid_at) + '</td>' +
                        '<td class="px-6 py-4">' + orderCell + '</td>' +
                        '<td class="px-6 py-4 text-sm text-slate-600 font-mono">' + escapeHtml(p.reference) + '</td>' +
                        '<td class="px-6 py-4 text-sm text-right font-semibold text-slate-900 tabular-nums font-mono">' + escapeHtml(p.amount) + '</td>' +
                        '</tr>';
                }).join('');
            }
        }

        var paginationHtml = '';
        if (pagination.last_page > 1) {
            var parts = [];
            if (pagination.prev_url) parts.push('<a href="#" data-page="' + (pagination.current_page - 1) + '" class="bank-transactions-page rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Previous</a>');
            parts.push('<span class="text-sm text-slate-600">Page ' + pagination.current_page + ' of ' + pagination.last_page + '</span>');
            if (pagination.next_url) parts.push('<a href="#" data-page="' + (pagination.current_page + 1) + '" class="bank-transactions-page rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Next</a>');
            paginationHtml = '<div class="flex flex-wrap items-center gap-2">' + parts.join('') + '</div>';
        }
        if (paginationEl) paginationEl.innerHTML = paginationHtml;

        var pageLinks = document.querySelectorAll('.bank-transactions-page');
        pageLinks.forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                loadTransactions(parseInt(a.getAttribute('data-page'), 10));
            });
        });
    }

    function escapeHtml(s) {
        if (s == null) return '';
        var div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }

    function loadTransactions(page) {
        setLoading(true);
        var url = transactionsUrl + (buildParams(page) ? '?' + buildParams(page) : '');
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                renderTable(data);
            })
            .catch(function () {
                if (tableWrap) tableWrap.classList.remove('hidden');
                if (emptyEl) emptyEl.classList.add('hidden');
            })
            .finally(function () {
                setLoading(false);
            });
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            loadTransactions(1);
        });
    }

    if (searchInput) {
        var searchDebounce;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(function () { loadTransactions(1); }, 350);
        });
    }
})();
</script>
@endsection
