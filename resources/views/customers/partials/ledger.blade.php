<div class="space-y-6">
    <!-- Ledger Header & Filters -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-book text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Transaction Ledger</h2>
                    <p class="text-sm text-gray-600">Complete financial history for {{ $customer->name }}</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('customers.statement', array_merge(['customer' => $customer->id, 'format' => 'pdf'], request()->only(['date_from', 'date_to']))) }}"
                   class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-file-pdf mr-2 text-red-500"></i>PDF
                </a>
                <a href="{{ route('customers.statement', array_merge(['customer' => $customer->id, 'format' => 'csv'], request()->only(['date_from', 'date_to']))) }}"
                   class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-file-csv mr-2 text-green-500"></i>CSV
                </a>
            </div>
        </div>

        <!-- Date Filter -->
        <form id="ledgerFilterForm" class="flex flex-wrap items-end gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Preset</label>
                <div class="flex gap-1">
                    <button type="button" onclick="setLedgerPreset('all')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? 'all') === 'all' ? 'bg-blue-50 border-blue-300 text-blue-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">All Time</button>
                    <button type="button" onclick="setLedgerPreset('this_month')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? '') === 'this_month' ? 'bg-blue-50 border-blue-300 text-blue-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">This Month</button>
                    <button type="button" onclick="setLedgerPreset('last_30')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? '') === 'last_30' ? 'bg-blue-50 border-blue-300 text-blue-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">Last 30 Days</button>
                    <button type="button" onclick="setLedgerPreset('last_90')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? '') === 'last_90' ? 'bg-blue-50 border-blue-300 text-blue-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">Last 90 Days</button>
                    <button type="button" onclick="setLedgerPreset('last_365')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? '') === 'last_365' ? 'bg-blue-50 border-blue-300 text-blue-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">Last Year</button>
                </div>
            </div>
            <div>
                <label for="ledgerDateFrom" class="block text-xs font-medium text-gray-500 mb-1">From</label>
                <input type="date" id="ledgerDateFrom" name="date_from" value="{{ $dateFrom ?? '' }}" class="rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
            </div>
            <div>
                <label for="ledgerDateTo" class="block text-xs font-medium text-gray-500 mb-1">To</label>
                <input type="date" id="ledgerDateTo" name="date_to" value="{{ $dateTo ?? '' }}" class="rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
            </div>
            <input type="hidden" id="ledgerPreset" name="preset" value="{{ $preset ?? 'all' }}">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700">Apply</button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow border border-gray-100 p-4 text-center">
            <p class="text-xs font-medium text-gray-500 mb-1">Opening Balance</p>
            <p class="text-xl font-bold text-gray-900">{{ number_format($openingBalance, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow border border-gray-100 p-4 text-center">
            <p class="text-xs font-medium text-gray-500 mb-1">Total Debits</p>
            <p class="text-xl font-bold text-red-600">{{ number_format($totalDebits, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow border border-gray-100 p-4 text-center">
            <p class="text-xs font-medium text-gray-500 mb-1">Total Credits</p>
            <p class="text-xl font-bold text-green-600">{{ number_format($totalCredits, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow border border-gray-100 p-4 text-center">
            <p class="text-xs font-medium text-gray-500 mb-1">Closing Balance</p>
            <p class="text-xl font-bold {{ $closingBalance >= 0 ? 'text-gray-900' : 'text-red-600' }}">{{ number_format($closingBalance, 2) }}</p>
        </div>
    </div>

    <!-- Ledger Table -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Date</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Type</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Reference</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Description</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Debit</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Credit</th>
                        <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse($transactions as $index => $transaction)
                    <tr class="hover:bg-gray-50 {{ $index === 0 ? 'bg-blue-50' : '' }}">
                        <td class="whitespace-nowrap py-3 pl-4 pr-3 text-sm text-gray-500 sm:pl-6">
                            {{ $transaction->date instanceof \Carbon\Carbon ? $transaction->date->format('M d, Y') : $transaction->date }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                @if($transaction->type === 'Sale') bg-indigo-100 text-indigo-800
                                @elseif($transaction->type === 'Due Added') bg-red-100 text-red-800
                                @elseif($transaction->type === 'Due Payment') bg-green-100 text-green-800
                                @elseif($transaction->type === 'Store Credit') bg-teal-100 text-teal-800
                                @elseif($transaction->type === 'Store Debit') bg-orange-100 text-orange-800
                                @elseif($transaction->type === 'Refund Payout') bg-purple-100 text-purple-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ $transaction->type }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-500 font-mono">
                            {{ $transaction->reference }}
                            @if(isset($transaction->receipt_url) && $transaction->receipt_url)
                                <div class="mt-1">
                                    <a href="{{ $transaction->receipt_url }}" target="_blank" class="inline-flex items-center px-2 py-0.5 text-2xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 hover:text-slate-900 rounded border border-slate-200 shadow-2xs transition-colors" title="Print Receipt">
                                        <i class="fas fa-print mr-1 text-slate-500"></i> Receipt
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-sm text-gray-700 max-w-xs truncate" title="{{ $transaction->description }}">{{ $transaction->description }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm text-right {{ $transaction->debit > 0 ? 'text-red-600 font-medium' : 'text-gray-400' }}">
                            {{ $transaction->debit > 0 ? number_format($transaction->debit, 2) : '-' }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm text-right {{ $transaction->credit > 0 ? 'text-green-600 font-medium' : 'text-gray-400' }}">
                            {{ $transaction->credit > 0 ? number_format($transaction->credit, 2) : '-' }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-sm text-right font-semibold {{ $transaction->running_balance >= 0 ? 'text-gray-900' : 'text-red-600' }}">
                            {{ number_format($transaction->running_balance, 2) }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-sm text-gray-500">
                            <i class="fas fa-inbox text-3xl text-gray-300 mb-3 block"></i>
                            No transactions found for the selected period.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($transactions->count() > 1)
                <tfoot class="bg-gray-50 border-t-2 border-gray-300">
                    <tr>
                        <td colspan="4" class="py-3 pl-4 pr-3 text-sm font-bold text-gray-900 sm:pl-6 text-right">Totals</td>
                        <td class="px-3 py-3 text-sm text-right font-bold text-red-600">{{ number_format($totalDebits, 2) }}</td>
                        <td class="px-3 py-3 text-sm text-right font-bold text-green-600">{{ number_format($totalCredits, 2) }}</td>
                        <td class="px-3 py-3 text-sm text-right font-bold {{ $closingBalance >= 0 ? 'text-gray-900' : 'text-red-600' }}">{{ number_format($closingBalance, 2) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

<script>
function setLedgerPreset(preset) {
    document.getElementById('ledgerPreset').value = preset;
    if (preset !== 'all') {
        var now = new Date();
        var to = now.toISOString().split('T')[0];
        var from;
        if (preset === 'this_month') { from = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[0]; }
        else if (preset === 'last_30') { from = new Date(now.getTime() - 30 * 86400000).toISOString().split('T')[0]; }
        else if (preset === 'last_90') { from = new Date(now.getTime() - 90 * 86400000).toISOString().split('T')[0]; }
        else if (preset === 'last_365') { from = new Date(now.getTime() - 365 * 86400000).toISOString().split('T')[0]; }
        document.getElementById('ledgerDateFrom').value = from || '';
        document.getElementById('ledgerDateTo').value = to;
    } else {
        document.getElementById('ledgerDateFrom').value = '';
        document.getElementById('ledgerDateTo').value = '';
    }
    document.querySelectorAll('.ledger-preset-btn').forEach(function(btn) {
        btn.classList.remove('bg-blue-50', 'border-blue-300', 'text-blue-700');
        btn.classList.add('border-gray-300', 'text-gray-600');
    });
    event.target.classList.remove('border-gray-300', 'text-gray-600');
    event.target.classList.add('bg-blue-50', 'border-blue-300', 'text-blue-700');
}
</script>
