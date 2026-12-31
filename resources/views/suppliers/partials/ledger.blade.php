<div class="space-y-6">
    <!-- Ledger Header & Filters -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-book text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Transaction Ledger</h2>
                    <p class="text-sm text-gray-600">Complete financial history for {{ $supplier->name }}</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('suppliers.statement', array_merge(['supplier' => $supplier->id, 'format' => 'pdf'], request()->only(['date_from', 'date_to']))) }}"
                   class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-file-pdf mr-2 text-red-500"></i>PDF
                </a>
                <a href="{{ route('suppliers.statement', array_merge(['supplier' => $supplier->id, 'format' => 'csv'], request()->only(['date_from', 'date_to']))) }}"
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
                    <button type="button" onclick="setLedgerPreset('all')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? 'all') === 'all' ? 'bg-orange-50 border-orange-300 text-orange-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">All Time</button>
                    <button type="button" onclick="setLedgerPreset('this_month')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? '') === 'this_month' ? 'bg-orange-50 border-orange-300 text-orange-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">This Month</button>
                    <button type="button" onclick="setLedgerPreset('last_30')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? '') === 'last_30' ? 'bg-orange-50 border-orange-300 text-orange-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">Last 30 Days</button>
                    <button type="button" onclick="setLedgerPreset('last_90')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? '') === 'last_90' ? 'bg-orange-50 border-orange-300 text-orange-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">Last 90 Days</button>
                    <button type="button" onclick="setLedgerPreset('last_365')" class="ledger-preset-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ ($preset ?? '') === 'last_365' ? 'bg-orange-50 border-orange-300 text-orange-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">Last Year</button>
                </div>
            </div>
            <div>
                <label for="ledgerDateFrom" class="block text-xs font-medium text-gray-500 mb-1">From</label>
                <input type="date" id="ledgerDateFrom" name="date_from" value="{{ $dateFrom ?? '' }}" class="rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
            </div>
            <div>
                <label for="ledgerDateTo" class="block text-xs font-medium text-gray-500 mb-1">To</label>
                <input type="date" id="ledgerDateTo" name="date_to" value="{{ $dateTo ?? '' }}" class="rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
            </div>
            <input type="hidden" id="ledgerPreset" name="preset" value="{{ $preset ?? 'all' }}">
            <button type="submit" class="px-4 py-2 bg-orange-600 text-white text-sm font-medium rounded-lg hover:bg-orange-700">Apply</button>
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
    <div id="ledgerTableContainer" class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        @include('suppliers.partials.ledger-table')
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
        btn.classList.remove('bg-orange-50', 'border-orange-300', 'text-orange-700');
        btn.classList.add('border-gray-300', 'text-gray-600');
    });
    event.target.classList.remove('border-gray-300', 'text-gray-600');
    event.target.classList.add('bg-orange-50', 'border-orange-300', 'text-orange-700');
}
</script>
