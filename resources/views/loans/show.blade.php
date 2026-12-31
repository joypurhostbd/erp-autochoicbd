@extends('layouts.app')

@section('title', 'Loan Details — ' . $loan->loan_number)

@section('content')
<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-3xl font-bold text-gray-900">{{ $loan->loan_number }}</h1>
                @if($loan->status === 'paid')
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                        <i class="fas fa-check mr-1.5"></i> Fully Paid
                    </span>
                @elseif($loan->status === 'partially_paid')
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                        <i class="fas fa-spinner mr-1.5"></i> Partially Paid
                    </span>
                @elseif($loan->status === 'overdue')
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                        <i class="fas fa-exclamation-triangle mr-1.5"></i> Overdue
                    </span>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                        <i class="fas fa-clock mr-1.5"></i> Active
                    </span>
                @endif
            </div>
            <p class="text-sm text-gray-600 mt-1">Lender: <span class="font-semibold text-gray-900">{{ $loan->lender_name }}</span> ({{ ucfirst($loan->lender_type) }}) &bull; Disbursed on {{ $loan->disbursed_date ? $loan->disbursed_date->format('d M Y') : '—' }}</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('loans.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>Back to Loans
            </a>
            @if($loan->outstanding_balance > 0)
            <button type="button" onclick="openRepaymentModal()" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                <i class="fas fa-hand-holding-usd mr-2"></i> Record Repayment
            </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 px-4 py-3 rounded-r-lg flex items-center justify-between shadow-sm">
            <span><i class="fas fa-check-circle text-emerald-500 mr-2"></i>{{ session('success') }}</span>
            <button type="button" onclick="this.closest('div').remove()" class="text-emerald-600 hover:text-emerald-800"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg flex items-center justify-between shadow-sm">
            <span><i class="fas fa-exclamation-circle text-red-500 mr-2"></i>{{ session('error') }}</span>
            <button type="button" onclick="this.closest('div').remove()" class="text-red-600 hover:text-red-800"><i class="fas fa-times"></i></button>
        </div>
    @endif

    <!-- Financial Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Principal Borrowed</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($loan->principal_amount, 2) }} <span class="text-sm font-normal text-gray-500">{{ $currency }}</span></p>
            <p class="text-xs text-gray-500 mt-2">Rate: {{ number_format($loan->interest_rate, 2) }}% ({{ $loan->interest_type }})</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Payable (P + I)</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($loan->total_payable, 2) }} <span class="text-sm font-normal text-gray-500">{{ $currency }}</span></p>
            <p class="text-xs text-amber-600 font-medium mt-2">Interest Portion: {{ number_format($loan->total_interest, 2) }} {{ $currency }}</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Paid to Date</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($loan->total_paid, 2) }} <span class="text-sm font-normal text-gray-500">{{ $currency }}</span></p>
            <p class="text-xs text-gray-500 mt-2">{{ $loan->payments->count() }} Payments Recorded</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Current Outstanding</p>
            <p class="text-2xl font-bold {{ $loan->outstanding_balance > 0 ? 'text-red-600' : 'text-emerald-600' }} mt-1">
                {{ number_format($loan->outstanding_balance, 2) }} <span class="text-sm font-normal text-gray-500">{{ $currency }}</span>
            </p>
            <p class="text-xs text-gray-500 mt-2">Maturity: {{ $loan->maturity_date ? $loan->maturity_date->format('d M Y') : '—' }}</p>
        </div>
    </div>

    <!-- Loan Metadata Info -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
        <h2 class="text-base font-semibold text-gray-900 mb-4 pb-2 border-b border-gray-100 flex items-center gap-2">
            <i class="fas fa-info-circle text-orange-500"></i> Loan & Accounting Details
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
            <div>
                <p class="text-xs text-gray-500">Fund Inflow Destination</p>
                <p class="font-medium text-gray-900 mt-0.5">
                    @if($loan->deposit_type === 'bank' && $loan->depositBank)
                        <i class="fas fa-university text-blue-500 mr-1"></i> {{ $loan->depositBank->name }} ({{ $loan->depositBank->account_number }})
                    @else
                        <i class="fas fa-money-bill text-emerald-500 mr-1"></i> Store Cash on Hand
                    @endif
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Repayment Plan</p>
                <p class="font-medium text-gray-900 mt-0.5">
                    {{ $loan->total_installments }} Installments &bull; {{ ucfirst($loan->repayment_frequency) }}
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Linked Accounting Voucher</p>
                <p class="font-medium text-gray-900 mt-0.5">
                    @if($loan->voucher)
                        <span class="inline-flex items-center px-2 py-0.5 bg-gray-100 text-gray-800 rounded font-mono text-xs">
                            <i class="fas fa-receipt mr-1 text-gray-500"></i> {{ $loan->voucher->voucher_number }} (Posted)
                        </span>
                    @else
                        <span class="text-gray-400">No voucher attached</span>
                    @endif
                </p>
            </div>
            @if($loan->notes)
            <div class="md:col-span-3">
                <p class="text-xs text-gray-500">Notes</p>
                <p class="text-gray-700 mt-0.5 italic">{{ $loan->notes }}</p>
            </div>
            @endif
        </div>
    </div>

    <!-- Amortization / Installment Schedule -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-calendar-alt text-orange-500"></i> Amortization & Installment Schedule
            </h2>
            <span class="text-xs font-medium text-gray-500">{{ $loan->installments->count() }} Total Installments</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-gray-50 text-gray-600 font-semibold uppercase text-xs tracking-wider">
                    <tr>
                        <th class="py-3 px-4">#</th>
                        <th class="py-3 px-4">Due Date</th>
                        <th class="py-3 px-4 text-right">Principal</th>
                        <th class="py-3 px-4 text-right">Interest</th>
                        <th class="py-3 px-4 text-right">Total Installment</th>
                        <th class="py-3 px-4 text-right">Paid</th>
                        <th class="py-3 px-4 text-right">Due</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($loan->installments as $inst)
                    <tr class="hover:bg-gray-50/70 transition-colors {{ $inst->status === 'paid' ? 'bg-emerald-50/30' : '' }}">
                        <td class="py-3 px-4 font-semibold text-gray-900">
                            {{ $inst->installment_number }}
                        </td>
                        <td class="py-3 px-4 text-gray-600 whitespace-nowrap">
                            {{ $inst->due_date ? $inst->due_date->format('d M Y') : '—' }}
                        </td>
                        <td class="py-3 px-4 text-right text-gray-900 font-medium">
                            {{ number_format($inst->principal_portion, 2) }}
                        </td>
                        <td class="py-3 px-4 text-right text-amber-600 font-medium">
                            {{ number_format($inst->interest_portion, 2) }}
                        </td>
                        <td class="py-3 px-4 text-right font-bold text-gray-900">
                            {{ number_format($inst->total_installment, 2) }}
                        </td>
                        <td class="py-3 px-4 text-right text-emerald-600 font-medium">
                            {{ number_format($inst->paid_amount, 2) }}
                        </td>
                        <td class="py-3 px-4 text-right font-semibold {{ $inst->due_amount > 0 ? 'text-red-600' : 'text-gray-400' }}">
                            {{ number_format($inst->due_amount, 2) }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($inst->status === 'paid')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    Paid
                                </span>
                            @elseif($inst->status === 'partially_paid')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">
                                    Partial
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-700">
                                    Pending
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            @if($inst->due_amount > 0)
                                <button type="button" onclick="payInstallment({{ $inst->id }}, {{ $inst->principal_portion }}, {{ $inst->interest_portion }}, {{ $inst->due_amount }})" class="inline-flex items-center px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold rounded border border-emerald-200">
                                    <i class="fas fa-check mr-1"></i> Pay
                                </button>
                            @else
                                <span class="text-xs text-gray-400"><i class="fas fa-check text-emerald-500"></i> Settled</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-6 text-center text-gray-500">No installments generated.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Repayment History Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-history text-orange-500"></i> Repayment & Transaction History
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-gray-50 text-gray-600 font-semibold uppercase text-xs tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Payment #</th>
                        <th class="py-3 px-4">Payment Date</th>
                        <th class="py-3 px-4 text-right">Principal Paid</th>
                        <th class="py-3 px-4 text-right">Interest Paid</th>
                        <th class="py-3 px-4 text-right">Total Paid</th>
                        <th class="py-3 px-4">Payment Method</th>
                        <th class="py-3 px-4">Voucher</th>
                        <th class="py-3 px-4">Processed By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($loan->payments as $pmt)
                    <tr class="hover:bg-gray-50/70 transition-colors">
                        <td class="py-3 px-4 font-mono font-medium text-gray-900">
                            {{ $pmt->payment_number }}
                        </td>
                        <td class="py-3 px-4 text-gray-600 whitespace-nowrap">
                            {{ $pmt->payment_date ? $pmt->payment_date->format('d M Y') : '—' }}
                        </td>
                        <td class="py-3 px-4 text-right text-gray-900 font-medium">
                            {{ number_format($pmt->principal_paid, 2) }}
                        </td>
                        <td class="py-3 px-4 text-right text-amber-600 font-medium">
                            {{ number_format($pmt->interest_paid, 2) }}
                        </td>
                        <td class="py-3 px-4 text-right font-bold text-emerald-600">
                            {{ number_format($pmt->total_paid, 2) }}
                        </td>
                        <td class="py-3 px-4 capitalize">
                            @if($pmt->payment_method === 'bank' && $pmt->bank)
                                <span class="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded font-medium"><i class="fas fa-university mr-1"></i> {{ $pmt->bank->name }}</span>
                            @else
                                <span class="text-xs bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded font-medium"><i class="fas fa-money-bill mr-1"></i> Cash</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($pmt->voucher)
                                <span class="font-mono text-xs text-gray-700 bg-gray-100 px-2 py-0.5 rounded">{{ $pmt->voucher->voucher_number }}</span>
                            @else
                                <span class="text-xs text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-xs text-gray-600">
                            {{ $pmt->creator?->name ?? 'System' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-6 text-center text-gray-500">No repayment payments recorded yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Repayment Modal -->
<div id="repaymentModal" class="fixed inset-0 z-50 overflow-y-auto hidden bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-6 relative">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <i class="fas fa-hand-holding-usd text-emerald-600"></i> Record Loan Repayment
            </h3>
            <button type="button" onclick="closeRepaymentModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form action="{{ route('loans.repay', $loan->id) }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="loan_installment_id" id="modal_installment_id" value="">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="principal_paid" class="block text-xs font-semibold text-gray-700 mb-1">Principal Paid ({{ $currency }}) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="principal_paid" id="modal_principal_paid" required class="w-full text-sm border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label for="interest_paid" class="block text-xs font-semibold text-gray-700 mb-1">Interest Paid ({{ $currency }}) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="interest_paid" id="modal_interest_paid" required class="w-full text-sm border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="payment_date" class="block text-xs font-semibold text-gray-700 mb-1">Payment Date <span class="text-red-500">*</span></label>
                    <input type="date" name="payment_date" id="modal_payment_date" value="{{ date('Y-m-d') }}" required class="w-full text-sm border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label for="payment_method" class="block text-xs font-semibold text-gray-700 mb-1">Payment Method <span class="text-red-500">*</span></label>
                    <select name="payment_method" id="modal_payment_method" onchange="toggleModalBankSelect()" class="w-full text-sm border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="cash">Store Cash</option>
                        <option value="bank">Bank Account</option>
                    </select>
                </div>
            </div>

            <div id="modalBankContainer" class="hidden">
                <label for="modal_bank_id" class="block text-xs font-semibold text-gray-700 mb-1">Select Bank Account <span class="text-red-500">*</span></label>
                <select name="bank_id" id="modal_bank_id" class="w-full text-sm border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">Select Bank...</option>
                    @foreach($banks as $b)
                        <option value="{{ $b->id }}">{{ $b->name }} (Bal: {{ number_format($b->opening_balance, 2) }} {{ $currency }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="notes" class="block text-xs font-semibold text-gray-700 mb-1">Payment Notes</label>
                <input type="text" name="notes" placeholder="e.g. 1st installment paid via cheque" class="w-full text-sm border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeRepaymentModal()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm">
                    <i class="fas fa-check-circle mr-1.5"></i> Confirm & Post Voucher
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openRepaymentModal() {
    document.getElementById('modal_installment_id').value = '';
    document.getElementById('modal_principal_paid').value = '';
    document.getElementById('modal_interest_paid').value = '';
    document.getElementById('repaymentModal').classList.remove('hidden');
}

function payInstallment(id, principal, interest, totalDue) {
    document.getElementById('modal_installment_id').value = id;
    document.getElementById('modal_principal_paid').value = principal.toFixed(2);
    document.getElementById('modal_interest_paid').value = interest.toFixed(2);
    document.getElementById('repaymentModal').classList.remove('hidden');
}

function closeRepaymentModal() {
    document.getElementById('repaymentModal').classList.add('hidden');
}

function toggleModalBankSelect() {
    const isBank = document.getElementById('modal_payment_method').value === 'bank';
    const container = document.getElementById('modalBankContainer');
    const select = document.getElementById('modal_bank_id');
    container.classList.toggle('hidden', !isBank);
    if (select) select.required = isBank;
}
</script>
@endsection
