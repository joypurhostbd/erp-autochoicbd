@php
    $hideLayoutAlerts = true;
    $currency = $currency ?? (\App\Models\Setting::getValue('currency', 'BDT'));
    $typeColors = [
        'payment' => ['from-rose-500', 'to-rose-600', 'bg-rose-100', 'text-rose-600'],
        'receipt' => ['from-emerald-500', 'to-emerald-600', 'bg-emerald-100', 'text-emerald-600'],
        'journal' => ['from-purple-500', 'to-purple-600', 'bg-purple-100', 'text-purple-600'],
        'contra' => ['from-blue-500', 'to-blue-600', 'bg-blue-100', 'text-blue-600'],
    ];
    $colors = $typeColors[$type] ?? ['from-orange-500', 'to-orange-600', 'bg-orange-100', 'text-orange-600'];
@endphp
@extends('layouts.app')

@section('title', 'Create ' . ucfirst($type) . ' Voucher')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r {{ $colors[0] }} {{ $colors[1] }} rounded-2xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-file-invoice text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900">Create {{ ucfirst($type) }} Voucher</h1>
                    <p class="text-sm text-gray-600 mt-1">Record a new {{ $type }} transaction in <span class="font-semibold text-gray-800">{{ $currency }}</span></p>
                </div>
            </div>
            <a href="{{ route('vouchers.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Vouchers
            </a>
        </div>
    </div>

    <!-- Voucher Type Switcher -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <label class="text-sm font-bold text-gray-700">
                <i class="fas fa-exchange-alt mr-2 text-gray-400"></i>Voucher Type:
            </label>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('vouchers.create', ['type' => 'journal']) }}" 
                   class="px-4 py-2 text-sm font-semibold rounded-xl transition-all {{ $type == 'journal' ? 'bg-gradient-to-r from-purple-500 to-purple-600 text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    <i class="fas fa-book mr-1"></i> Journal
                </a>
                <a href="{{ route('vouchers.create', ['type' => 'payment']) }}" 
                   class="px-4 py-2 text-sm font-semibold rounded-xl transition-all {{ $type == 'payment' ? 'bg-gradient-to-r from-rose-500 to-rose-600 text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    <i class="fas fa-arrow-up mr-1"></i> Payment
                </a>
                <a href="{{ route('vouchers.create', ['type' => 'receipt']) }}" 
                   class="px-4 py-2 text-sm font-semibold rounded-xl transition-all {{ $type == 'receipt' ? 'bg-gradient-to-r from-emerald-500 to-emerald-600 text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    <i class="fas fa-arrow-down mr-1"></i> Receipt
                </a>
                <a href="{{ route('vouchers.create', ['type' => 'contra']) }}" 
                   class="px-4 py-2 text-sm font-semibold rounded-xl transition-all {{ $type == 'contra' ? 'bg-gradient-to-r from-blue-500 to-blue-600 text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    <i class="fas fa-sync mr-1"></i> Contra
                </a>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-xl shadow-md animate-slide-in">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-4 flex-1">
                    <div class="flex items-center justify-between">
                        <p class="font-semibold text-red-900 mb-2">Please fix the following errors:</p>
                        <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="text-red-600 hover:text-red-800 transition-colors">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-sm text-red-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form action="{{ route('vouchers.store') }}" method="POST" id="voucherForm" class="space-y-6">
        @csrf

        <input type="hidden" name="voucher_type" value="{{ $type }}">

        <!-- Basic Information Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-100">
                <div class="w-10 h-10 bg-gradient-to-r {{ $colors[0] }} {{ $colors[1] }} rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-info-circle text-white text-base"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Basic Information</h2>
                    <p class="text-xs text-gray-500">Voucher date and reference details</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="voucher_date" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-calendar mr-1 text-gray-400"></i>Voucher Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="voucher_date" id="voucher_date" value="{{ old('voucher_date', date('Y-m-d')) }}" required
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('voucher_date') border-red-500 @enderror">
                    @error('voucher_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="reference_number" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-hashtag mr-1 text-gray-400"></i>Reference Number
                    </label>
                    <input type="text" name="reference_number" id="reference_number" value="{{ old('reference_number') }}"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('reference_number') border-red-500 @enderror"
                        placeholder="Optional reference number">
                    @error('reference_number')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Payment Details Card (for Payment/Receipt) -->
        @if(in_array($type, ['payment', 'receipt']))
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-100">
                <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-money-check-alt text-white text-base"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Payment Details</h2>
                    <p class="text-xs text-gray-500">Payment mode and account information</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="payment_mode" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-credit-card mr-1 text-gray-400"></i>Payment Mode
                    </label>
                    <select name="payment_mode" id="payment_mode"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('payment_mode') border-red-500 @enderror"
                        onchange="togglePaymentAccounts()">
                        <option value="cash" {{ old('payment_mode', 'cash') == 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bank" {{ old('payment_mode') == 'bank' ? 'selected' : '' }}>Bank</option>
                        <option value="cheque" {{ old('payment_mode') == 'cheque' ? 'selected' : '' }}>Cheque</option>
                        <option value="online" {{ old('payment_mode') == 'online' ? 'selected' : '' }}>Online</option>
                        <option value="other" {{ old('payment_mode') == 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('payment_mode')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @if($type == 'payment')
                    <div id="cash_account_container" style="display: {{ !in_array(old('payment_mode', 'cash'), ['bank', 'cheque', 'online']) ? 'block' : 'none' }};">
                        <label for="cash_account_id" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-wallet mr-1 text-gray-400"></i>Cash Account
                        </label>
                        <select name="cash_account_id" id="cash_account_id"
                            class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('cash_account_id') border-red-500 @enderror">
                            <option value="">Select Cash Account</option>
                            @foreach($cashAccounts as $account)
                                <option value="{{ $account->id }}" {{ old('cash_account_id') == $account->id ? 'selected' : '' }}>
                                    {{ $account->code }} - {{ $account->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('cash_account_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div id="bank_account_container" style="display: {{ ($type == 'receipt' || ($type == 'payment' && in_array(old('payment_mode'), ['bank', 'cheque', 'online']))) ? 'block' : 'none' }};">
                    <label for="bank_account_id" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-university mr-1 text-gray-400"></i>Bank Account
                    </label>
                    <select name="bank_account_id" id="bank_account_id"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('bank_account_id') border-red-500 @enderror">
                        <option value="">Select Bank Account</option>
                        @foreach($bankAccounts as $account)
                            <option value="{{ $account->id }}" {{ old('bank_account_id') == $account->id ? 'selected' : '' }}>
                                {{ $account->code }} - {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('bank_account_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
        @endif

        <!-- Narration Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-4">
                <div class="w-10 h-10 bg-gradient-to-r from-gray-500 to-gray-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-align-left text-white text-base"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Narration</h2>
                    <p class="text-xs text-gray-500">Voucher description</p>
                </div>
            </div>
            <div>
                <textarea name="narration" id="narration" rows="3"
                    class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('narration') border-red-500 @enderror"
                    placeholder="Enter voucher description">{{ old('narration') }}</textarea>
                @error('narration')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Voucher Entries Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-100">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-r from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-list text-white text-base"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Voucher Entries</h2>
                        <p class="text-xs text-gray-500">Add balanced debit and credit entries</p>
                    </div>
                </div>
                <button type="button" onclick="addEntry()" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white rounded-xl hover:from-emerald-600 hover:to-emerald-700 text-sm font-semibold shadow-sm transition-all">
                    <i class="fas fa-plus mr-2"></i> Add Entry
                </button>
            </div>

            <div id="entries_container" class="space-y-4">
                <!-- Entries will be added here dynamically -->
            </div>

            <!-- Totals Summary -->
            <div class="mt-6 p-6 bg-gradient-to-r from-slate-50 to-slate-100 rounded-2xl border border-slate-200">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="text-center">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                            <i class="fas fa-arrow-up mr-1 text-rose-500"></i>Total Debit
                        </label>
                        <p class="text-2xl sm:text-3xl font-extrabold text-rose-600">
                            <span id="total_debit">0.00</span> <span class="text-xs font-normal text-gray-500">{{ $currency }}</span>
                        </p>
                    </div>
                    <div class="text-center">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                            <i class="fas fa-arrow-down mr-1 text-emerald-500"></i>Total Credit
                        </label>
                        <p class="text-2xl sm:text-3xl font-extrabold text-emerald-600">
                            <span id="total_credit">0.00</span> <span class="text-xs font-normal text-gray-500">{{ $currency }}</span>
                        </p>
                    </div>
                    <div class="text-center">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                            <i class="fas fa-balance-scale mr-1"></i>Difference
                        </label>
                        <p class="text-2xl sm:text-3xl font-extrabold text-gray-600">
                            <span id="difference">0.00</span> <span class="text-xs font-normal text-gray-500">{{ $currency }}</span>
                        </p>
                    </div>
                </div>
                <div id="balance_warning" class="mt-4 p-4 bg-rose-50 border-l-4 border-rose-500 rounded-xl hidden">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle text-rose-500 mr-3 text-lg"></i>
                        <p class="text-sm font-semibold text-rose-800">Debit and Credit totals must match before submitting!</p>
                    </div>
                </div>
                <div id="balance_success" class="mt-4 p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-xl hidden">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-emerald-500 mr-3 text-lg"></i>
                        <p class="text-sm font-semibold text-emerald-800">Voucher is balanced and ready to submit!</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notes Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-4">
                <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-sticky-note text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Additional Notes</h2>
                    <p class="text-sm text-gray-600">Any additional information</p>
                </div>
            </div>
            <div>
                <textarea name="notes" id="notes" rows="3"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('notes') border-red-500 @enderror"
                    placeholder="Enter any additional notes (optional)">{{ old('notes') }}</textarea>
                @error('notes')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-600">
                    <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                    <span>Ensure all entries are balanced before submitting</span>
                </div>
                <div class="flex items-center space-x-3">
                    <a href="{{ route('vouchers.index') }}" 
                       class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        <i class="fas fa-times mr-2"></i> Cancel
                    </a>
                    <button type="submit" 
                            class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r {{ $colors[0] }} {{ $colors[1] }} hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.02]">
                        <i class="fas fa-save mr-2"></i> Create Voucher
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let entryCount = 0;

function addEntry() {
    entryCount++;
    const container = document.getElementById('entries_container');
    const entryHtml = `
        <div class="entry-row border-2 border-gray-200 rounded-xl p-4 bg-gradient-to-r from-white to-gray-50 hover:border-orange-300 smooth-transition" data-entry-index="${entryCount}">
            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-book mr-1 text-gray-400"></i>Ledger Account <span class="text-red-500">*</span>
                        </label>
                        <select name="entries[${entryCount}][ledger_account_id]" required
                            class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm entry-ledger"
                            onchange="updateSubLedgers(this, ${entryCount})">
                            <option value="">Select Account</option>
                            @php
                                $groupedAccounts = $ledgerAccounts->groupBy(fn($a) => $a->accountGroup->name ?? ucfirst($a->type ?? 'General Accounts'));
                            @endphp
                            @foreach($groupedAccounts as $groupName => $accountsInGroup)
                                <optgroup label="{{ $groupName }}">
                                    @foreach($accountsInGroup as $account)
                                        <option value="{{ $account->id }}" data-control="{{ $account->is_control_account ? '1' : '0' }}">{{ $account->code }} - {{ $account->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-exchange-alt mr-1 text-gray-400"></i>Entry Type <span class="text-red-500">*</span>
                        </label>
                        <select name="entries[${entryCount}][entry_type]" required
                            class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm entry-type">
                            <option value="debit">Debit</option>
                            <option value="credit">Credit</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-coins mr-1 text-gray-400"></i>Amount ({{ $currency }}) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="entries[${entryCount}][amount]" step="0.01" min="0.01" required
                            class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm entry-amount"
                            placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-comment mr-1 text-gray-400"></i>Narration
                        </label>
                        <input type="text" name="entries[${entryCount}][narration]"
                            class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                            placeholder="Optional line narration">
                    </div>
                    <div class="flex items-end">
                        <button type="button" onclick="removeEntry(this)" class="w-full px-4 py-2 bg-rose-600 text-white rounded-xl hover:bg-rose-700 transition-colors text-sm font-semibold">
                            <i class="fas fa-trash mr-1"></i> Remove
                        </button>
                    </div>
                </div>
                <div id="sub_ledger_${entryCount}" style="display: none;">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-link mr-1 text-gray-400"></i>Sub-Ledger
                    </label>
                    <select name="entries[${entryCount}][sub_ledger_id]"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">None</option>
                    </select>
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', entryHtml);
    updateTotals();
}

function removeEntry(button) {
    button.closest('.entry-row').remove();
    updateTotals();
}

function updateTotals() {
    let totalDebit = 0;
    let totalCredit = 0;

    document.querySelectorAll('.entry-row').forEach(row => {
        const entryType = row.querySelector('.entry-type').value;
        const amount = parseFloat(row.querySelector('.entry-amount').value) || 0;
        
        if (entryType === 'debit') {
            totalDebit += amount;
        } else {
            totalCredit += amount;
        }
    });

    document.getElementById('total_debit').textContent = totalDebit.toFixed(2);
    document.getElementById('total_credit').textContent = totalCredit.toFixed(2);
    
    const difference = Math.abs(totalDebit - totalCredit);
    document.getElementById('difference').textContent = difference.toFixed(2);
    
    const warning = document.getElementById('balance_warning');
    const success = document.getElementById('balance_success');
    
    if (difference > 0.01) {
        warning.classList.remove('hidden');
        success.classList.add('hidden');
        document.getElementById('difference').classList.remove('text-green-600');
        document.getElementById('difference').classList.add('text-red-600');
    } else {
        warning.classList.add('hidden');
        success.classList.remove('hidden');
        document.getElementById('difference').classList.remove('text-red-600');
        document.getElementById('difference').classList.add('text-green-600');
    }
}

function updateSubLedgers(select, entryIndex) {
    const ledgerId = select.value;
    const isControl = select.options[select.selectedIndex]?.dataset.control === '1';
    const subLedgerDiv = document.getElementById(`sub_ledger_${entryIndex}`);
    if (!subLedgerDiv) return;
    
    const subLedgerSelect = subLedgerDiv.querySelector('select');
    
    if (isControl && ledgerId) {
        subLedgerDiv.style.display = 'block';
        // Load sub-ledgers via AJAX
        fetch(`/sub-ledgers?ledger_account_id=${ledgerId}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(response => response.json())
            .then(data => {
                subLedgerSelect.innerHTML = '<option value="">None</option>';
                if (Array.isArray(data)) {
                    data.forEach(subLedger => {
                        const option = document.createElement('option');
                        option.value = subLedger.id;
                        option.textContent = subLedger.name;
                        subLedgerSelect.appendChild(option);
                    });
                }
            })
            .catch(() => {
                subLedgerSelect.innerHTML = '<option value="">None</option>';
            });
    } else {
        subLedgerDiv.style.display = 'none';
        subLedgerSelect.value = '';
    }
}

function togglePaymentAccounts() {
    const paymentMode = document.getElementById('payment_mode')?.value;
    const bankAccountContainer = document.getElementById('bank_account_container');
    const cashAccountContainer = document.getElementById('cash_account_container');
    
    @if($type == 'payment')
    if (paymentMode === 'bank' || paymentMode === 'cheque' || paymentMode === 'online') {
        if (bankAccountContainer) bankAccountContainer.style.display = 'block';
        if (cashAccountContainer) cashAccountContainer.style.display = 'none';
    } else {
        if (bankAccountContainer) bankAccountContainer.style.display = 'none';
        if (cashAccountContainer) cashAccountContainer.style.display = 'block';
    }
    @elseif($type == 'receipt')
    // For receipts, bank account is always shown
    if (bankAccountContainer) bankAccountContainer.style.display = 'block';
    @endif
}

// Add event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Add initial entries
    addEntry();
    addEntry();

    // Initialize payment account visibility
    togglePaymentAccounts();

    // Add listeners for dynamic updates
    document.getElementById('entries_container').addEventListener('input', function(e) {
        if (e.target.classList.contains('entry-amount') || e.target.classList.contains('entry-type')) {
            updateTotals();
        }
    });

    // Form validation
    document.getElementById('voucherForm').addEventListener('submit', function(e) {
        const difference = parseFloat(document.getElementById('difference').textContent);
        if (difference > 0.01) {
            e.preventDefault();
            alert('Debit and Credit totals must match before submitting!');
            return false;
        }
    });
});
</script>

<style>
.smooth-transition {
    transition: all 0.3s ease-in-out;
}
.card-hover:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.08);
}

@keyframes slideIn {
    from {
        transform: translateX(-100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.animate-slide-in {
    animation: slideIn 0.3s ease-out;
}
</style>
@endsection
