@extends('layouts.app')

@section('title', 'Record New Business Loan')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Record Business Loan</h1>
            <p class="text-sm text-gray-600 mt-1">Disburse external funding, create liability ledger accounts, and generate amortization schedules</p>
        </div>
        <a href="{{ route('loans.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i>Back to Loans
        </a>
    </div>

    @if(session('error'))
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg flex items-center justify-between shadow-sm">
            <span><i class="fas fa-exclamation-circle text-red-500 mr-2"></i>{{ session('error') }}</span>
            <button type="button" onclick="this.closest('div').remove()" class="text-red-600 hover:text-red-800"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg shadow-sm">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form -->
    <form action="{{ route('loans.store') }}" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        @csrf

        <!-- 1. Lender Information -->
        <div>
            <h2 class="text-lg font-semibold text-gray-900 mb-4 pb-2 border-b border-gray-100 flex items-center gap-2">
                <i class="fas fa-university text-orange-500"></i> Lender Information
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="lender_name" class="block text-sm font-medium text-gray-700 mb-1">
                        Lender / Bank Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="lender_name" id="lender_name" value="{{ old('lender_name') }}" required placeholder="e.g. BRAC Bank, City Bank, Rahim Ahmed" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div>
                    <label for="lender_type" class="block text-sm font-medium text-gray-700 mb-1">
                        Lender Type <span class="text-red-500">*</span>
                    </label>
                    <select name="lender_type" id="lender_type" required class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                        <option value="bank" {{ old('lender_type') === 'bank' ? 'selected' : '' }}>Commercial Bank</option>
                        <option value="nbfi" {{ old('lender_type') === 'nbfi' ? 'selected' : '' }}>Financial Institution / NBFI</option>
                        <option value="personal" {{ old('lender_type') === 'personal' ? 'selected' : '' }}>Personal / Director Loan</option>
                        <option value="investor" {{ old('lender_type') === 'investor' ? 'selected' : '' }}>Investor</option>
                        <option value="other" {{ old('lender_type') === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- 2. Loan & Terms -->
        <div>
            <h2 class="text-lg font-semibold text-gray-900 mb-4 pb-2 border-b border-gray-100 flex items-center gap-2">
                <i class="fas fa-file-contract text-orange-500"></i> Loan Terms & Calculation
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label for="principal_amount" class="block text-sm font-medium text-gray-700 mb-1">
                        Principal Amount ({{ $currency }}) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="1" name="principal_amount" id="principal_amount" value="{{ old('principal_amount') }}" required placeholder="100000.00" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div>
                    <label for="interest_rate" class="block text-sm font-medium text-gray-700 mb-1">
                        Annual Interest Rate (%) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" max="100" name="interest_rate" id="interest_rate" value="{{ old('interest_rate', '0') }}" required placeholder="12.00" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div>
                    <label for="interest_type" class="block text-sm font-medium text-gray-700 mb-1">
                        Interest Method <span class="text-red-500">*</span>
                    </label>
                    <select name="interest_type" id="interest_type" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                        <option value="flat" {{ old('interest_type') === 'flat' ? 'selected' : '' }}>Flat Rate</option>
                        <option value="reducing" {{ old('interest_type') === 'reducing' ? 'selected' : '' }}>Reducing Balance</option>
                        <option value="fixed" {{ old('interest_type') === 'fixed' ? 'selected' : '' }}>Fixed Total</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-4">
                <div>
                    <label for="disbursed_date" class="block text-sm font-medium text-gray-700 mb-1">
                        Disbursal Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="disbursed_date" id="disbursed_date" value="{{ old('disbursed_date', date('Y-m-d')) }}" required class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div>
                    <label for="repayment_frequency" class="block text-sm font-medium text-gray-700 mb-1">
                        Payment Frequency <span class="text-red-500">*</span>
                    </label>
                    <select name="repayment_frequency" id="repayment_frequency" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                        <option value="monthly" {{ old('repayment_frequency') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="quarterly" {{ old('repayment_frequency') === 'quarterly' ? 'selected' : '' }}>Quarterly</option>
                        <option value="yearly" {{ old('repayment_frequency') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="one_time" {{ old('repayment_frequency') === 'one_time' ? 'selected' : '' }}>One Time / Bullet</option>
                    </select>
                </div>

                <div>
                    <label for="total_installments" class="block text-sm font-medium text-gray-700 mb-1">
                        Total Installments <span class="text-red-500">*</span>
                    </label>
                    <input type="number" min="1" max="360" name="total_installments" id="total_installments" value="{{ old('total_installments', '12') }}" required class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                </div>
            </div>
        </div>

        <!-- Real-time Live Amortization Summary Card -->
        <div class="bg-orange-50/70 border border-orange-200/80 rounded-xl p-5">
            <h3 class="text-sm font-semibold text-orange-950 uppercase tracking-wider mb-3 flex items-center gap-2">
                <i class="fas fa-calculator text-orange-600"></i> Estimated Repayment Summary
            </h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
                <div class="bg-white p-3 rounded-lg border border-orange-100 shadow-2xs">
                    <p class="text-xs text-gray-500 font-medium">Principal</p>
                    <p id="previewPrincipal" class="text-lg font-bold text-gray-900 mt-0.5">0.00 {{ $currency }}</p>
                </div>
                <div class="bg-white p-3 rounded-lg border border-orange-100 shadow-2xs">
                    <p class="text-xs text-gray-500 font-medium">Total Interest</p>
                    <p id="previewInterest" class="text-lg font-bold text-amber-600 mt-0.5">0.00 {{ $currency }}</p>
                </div>
                <div class="bg-white p-3 rounded-lg border border-orange-100 shadow-2xs">
                    <p class="text-xs text-gray-500 font-medium">Total Payable</p>
                    <p id="previewTotalPayable" class="text-lg font-bold text-red-600 mt-0.5">0.00 {{ $currency }}</p>
                </div>
                <div class="bg-white p-3 rounded-lg border border-orange-100 shadow-2xs">
                    <p class="text-xs text-gray-500 font-medium">Est. Installment</p>
                    <p id="previewInstallment" class="text-lg font-bold text-emerald-600 mt-0.5">0.00 {{ $currency }}</p>
                </div>
            </div>
        </div>

        <!-- 3. Fund Inflow Destination -->
        <div>
            <h2 class="text-lg font-semibold text-gray-900 mb-4 pb-2 border-b border-gray-100 flex items-center gap-2">
                <i class="fas fa-money-bill-wave text-orange-500"></i> Fund Inflow Destination
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Deposit Destination <span class="text-red-500">*</span></label>
                    <div class="flex items-center space-x-6">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" name="deposit_type" value="bank" {{ old('deposit_type', 'bank') === 'bank' ? 'checked' : '' }} onchange="toggleBankSelect()" class="text-orange-600 focus:ring-orange-500">
                            <span class="ml-2 text-sm text-gray-700 font-medium"><i class="fas fa-university text-gray-500 mr-1"></i> Bank Account</span>
                        </label>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" name="deposit_type" value="cash" {{ old('deposit_type') === 'cash' ? 'checked' : '' }} onchange="toggleBankSelect()" class="text-orange-600 focus:ring-orange-500">
                            <span class="ml-2 text-sm text-gray-700 font-medium"><i class="fas fa-money-bill text-gray-500 mr-1"></i> Store Cash on Hand</span>
                        </label>
                    </div>
                </div>

                <div id="bankSelectContainer">
                    <label for="deposit_bank_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Select Bank Account <span class="text-red-500">*</span>
                    </label>
                    <select name="deposit_bank_id" id="deposit_bank_id" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                        <option value="">Choose Bank...</option>
                        @foreach($banks as $bank)
                            <option value="{{ $bank->id }}" {{ old('deposit_bank_id') == $bank->id ? 'selected' : '' }}>
                                {{ $bank->name }} ({{ $bank->account_number }}) — Bal: {{ number_format($bank->opening_balance, 2) }} {{ $currency }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                <div>
                    <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-1">Warehouse Context</label>
                    <select name="warehouse_id" id="warehouse_id" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                        <option value="">Default Warehouse</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes / Description</label>
                    <input type="text" name="notes" id="notes" value="{{ old('notes') }}" placeholder="e.g. Working capital loan, 1 year term" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
            <a href="{{ route('loans.index') }}" class="px-5 py-2.5 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
            <button type="submit" class="px-6 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-lg shadow-sm">
                <i class="fas fa-check-circle mr-2"></i> Disburse & Record Loan
            </button>
        </div>
    </form>
</div>

<script>
function toggleBankSelect() {
    const isBank = document.querySelector('input[name="deposit_type"]:checked')?.value === 'bank';
    const container = document.getElementById('bankSelectContainer');
    const bankSelect = document.getElementById('deposit_bank_id');
    if (container) {
        container.style.display = isBank ? 'block' : 'none';
        if (bankSelect) bankSelect.required = isBank;
    }
}

function calculatePreview() {
    const principal = parseFloat(document.getElementById('principal_amount')?.value) || 0;
    const rate = parseFloat(document.getElementById('interest_rate')?.value) || 0;
    const installments = parseInt(document.getElementById('total_installments')?.value) || 1;
    const freq = document.getElementById('repayment_frequency')?.value || 'monthly';
    const currency = '{{ $currency }}';

    let years = installments / 12;
    if (freq === 'quarterly') years = (installments * 3) / 12;
    if (freq === 'yearly') years = installments;
    if (freq === 'one_time') years = 1;

    const totalInterest = principal * (rate / 100) * years;
    const totalPayable = principal + totalInterest;
    const installmentAmount = totalPayable / installments;

    document.getElementById('previewPrincipal').textContent = principal.toFixed(2) + ' ' + currency;
    document.getElementById('previewInterest').textContent = totalInterest.toFixed(2) + ' ' + currency;
    document.getElementById('previewTotalPayable').textContent = totalPayable.toFixed(2) + ' ' + currency;
    document.getElementById('previewInstallment').textContent = installmentAmount.toFixed(2) + ' ' + currency;
}

document.addEventListener('DOMContentLoaded', () => {
    toggleBankSelect();
    calculatePreview();

    ['principal_amount', 'interest_rate', 'total_installments', 'repayment_frequency'].forEach(id => {
        document.getElementById(id)?.addEventListener('input', calculatePreview);
        document.getElementById(id)?.addEventListener('change', calculatePreview);
    });
});
</script>
@endsection
