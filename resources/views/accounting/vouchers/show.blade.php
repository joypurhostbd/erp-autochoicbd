@php
    $hideLayoutAlerts = true;
    $currency = $currency ?? (\App\Models\Setting::getValue('currency', 'BDT'));
    $typeColors = [
        'payment' => ['from-rose-500', 'to-rose-600', 'bg-rose-100', 'text-rose-600'],
        'receipt' => ['from-emerald-500', 'to-emerald-600', 'bg-emerald-100', 'text-emerald-600'],
        'journal' => ['from-purple-500', 'to-purple-600', 'bg-purple-100', 'text-purple-600'],
        'contra' => ['from-blue-500', 'to-blue-600', 'bg-blue-100', 'text-blue-600'],
    ];
    $colors = $typeColors[$voucher->voucher_type] ?? ['from-orange-500', 'to-orange-600', 'bg-orange-100', 'text-orange-600'];
@endphp
@extends('layouts.app')

@section('title', 'Voucher #' . $voucher->voucher_number)

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <a href="{{ route('vouchers.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-xl shadow-sm text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 smooth-transition w-fit">
            <i class="fas fa-arrow-left mr-2"></i>Back to Vouchers
        </a>
        <div class="flex items-center space-x-2">
            <button type="button" onclick="window.print()" class="inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-gray-700 text-sm font-semibold rounded-xl hover:bg-gray-50 shadow-sm transition-all">
                <i class="fas fa-print mr-2 text-gray-500"></i> Print Voucher
            </button>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-emerald-50 to-emerald-100 border-l-4 border-emerald-500 text-emerald-800 px-6 py-4 rounded-xl shadow-md flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-emerald-500 text-lg"></i>
                <p class="font-semibold">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-emerald-600 hover:text-emerald-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-rose-50 to-rose-100 border-l-4 border-rose-500 text-rose-800 px-6 py-4 rounded-xl shadow-md flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3 text-rose-500 text-lg"></i>
                <p class="font-semibold">{{ session('error') }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').remove()" class="text-rose-600 hover:text-rose-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Voucher Information Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6 card-hover smooth-transition">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6 pb-6 border-b border-gray-100">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r {{ $colors[0] }} {{ $colors[1] }} rounded-2xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-file-invoice text-white text-2xl"></i>
                </div>
                <div>
                    <div class="flex items-center space-x-3">
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900">Voucher #{{ $voucher->voucher_number }}</h1>
                        @php
                            $statusConfig = [
                                'posted' => ['bg' => 'bg-emerald-100 text-emerald-800', 'icon' => 'fa-check-circle'],
                                'draft' => ['bg' => 'bg-amber-100 text-amber-800', 'icon' => 'fa-edit'],
                                'reversed' => ['bg' => 'bg-purple-100 text-purple-800', 'icon' => 'fa-undo'],
                                'cancelled' => ['bg' => 'bg-rose-100 text-rose-800', 'icon' => 'fa-times-circle'],
                            ];
                            $status = $statusConfig[$voucher->status] ?? ['bg' => 'bg-gray-100 text-gray-800', 'icon' => 'fa-question'];
                        @endphp
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $status['bg'] }}">
                            <i class="fas {{ $status['icon'] }} mr-1.5"></i>{{ ucfirst($voucher->status) }}
                        </span>
                    </div>
                    <p class="text-sm text-gray-600 mt-1 capitalize font-medium">{{ $voucher->voucher_type }} Voucher</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($voucher->status == 'draft')
                    <form action="{{ route('vouchers.post', $voucher) }}" method="POST" class="inline" onsubmit="return showPostConfirm(event)">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-5 py-2.5 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white rounded-xl hover:from-emerald-600 hover:to-emerald-700 text-sm font-semibold shadow-sm transition-all">
                            <i class="fas fa-check mr-2"></i>Post Voucher
                        </button>
                    </form>
                @endif
                @if($voucher->status == 'posted')
                    <form action="{{ route('vouchers.cancel', $voucher) }}" method="POST" class="inline" onsubmit="return showCancelConfirm(event)">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-5 py-2.5 bg-gradient-to-r from-rose-500 to-rose-600 text-white rounded-xl hover:from-rose-600 hover:to-rose-700 text-sm font-semibold shadow-sm transition-all">
                            <i class="fas fa-undo mr-2"></i>Reverse / Cancel
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">
                    <i class="fas fa-calendar mr-1 text-gray-400"></i>Voucher Date
                </label>
                <p class="text-base font-bold text-gray-900">{{ \Carbon\Carbon::parse($voucher->voucher_date)->format('F d, Y') }}</p>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">
                    <i class="fas fa-coins mr-1 text-gray-400"></i>Total Amount
                </label>
                <p class="text-xl font-extrabold text-gray-900">{{ number_format($voucher->total_amount, 2) }} <span class="text-xs font-semibold text-orange-600">{{ $currency }}</span></p>
            </div>
            @if($voucher->reference_number)
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">
                        <i class="fas fa-hashtag mr-1 text-gray-400"></i>Reference Number
                    </label>
                    <p class="text-base font-bold text-gray-900 font-mono">{{ $voucher->reference_number }}</p>
                </div>
            @endif
            @if($voucher->payment_mode)
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">
                        <i class="fas fa-credit-card mr-1 text-gray-400"></i>Payment Mode
                    </label>
                    <p class="text-base font-bold text-gray-900 capitalize">{{ $voucher->payment_mode }}</p>
                </div>
            @endif
            @if($voucher->createdBy)
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">
                        <i class="fas fa-user mr-1 text-gray-400"></i>Created By
                    </label>
                    <p class="text-sm font-semibold text-gray-900">{{ $voucher->createdBy->name }}</p>
                    <p class="text-[11px] text-gray-500">{{ $voucher->created_at?->format('M d, Y h:i A') }}</p>
                </div>
            @endif
            @if($voucher->postedBy)
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">
                        <i class="fas fa-user-check mr-1 text-gray-400"></i>Posted By
                    </label>
                    <p class="text-sm font-semibold text-gray-900">{{ $voucher->postedBy->name }}</p>
                    <p class="text-[11px] text-gray-500">{{ $voucher->posted_at?->format('M d, Y h:i A') }}</p>
                </div>
            @endif
            @if($voucher->reversedBy)
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">
                        <i class="fas fa-undo mr-1 text-purple-500"></i>Reversed By
                    </label>
                    <p class="text-sm font-semibold text-purple-900">{{ $voucher->reversedBy->name }}</p>
                    <p class="text-[11px] text-purple-600">{{ $voucher->reversed_at?->format('M d, Y h:i A') }}</p>
                </div>
            @endif
            @if($voucher->reversal_of)
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">
                        <i class="fas fa-link mr-1 text-purple-500"></i>Reversal Target
                    </label>
                    <p class="text-sm font-mono font-bold text-purple-600">Reversal of #{{ $voucher->reversal_of }}</p>
                </div>
            @endif
        </div>

        @if($voucher->narration)
            <div class="mt-6 pt-6 border-t border-gray-100">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">
                    <i class="fas fa-align-left mr-1 text-gray-400"></i>Narration
                </label>
                <p class="text-sm text-gray-800 bg-slate-50 p-3 rounded-xl border border-slate-100">{{ $voucher->narration }}</p>
            </div>
        @endif
    </div>

    <!-- Voucher Entries Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 card-hover smooth-transition">
        <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-100">
            <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-md">
                <i class="fas fa-list text-white text-base"></i>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900">Voucher Journal Entries</h2>
                <p class="text-xs text-gray-500">Balanced debit and credit breakdown in <span class="font-semibold text-gray-800">{{ $currency }}</span></p>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Ledger Account
                        </th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Sub-Ledger
                        </th>
                        <th class="px-6 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Type
                        </th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-900 uppercase tracking-wider">
                            Amount ({{ $currency }})
                        </th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Line Narration
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @php
                        $totalDebit = 0;
                        $totalCredit = 0;
                    @endphp
                    @foreach($voucher->entries as $entry)
                        @php
                            if ($entry->entry_type === 'debit') {
                                $totalDebit += (float) $entry->amount;
                            } else {
                                $totalCredit += (float) $entry->amount;
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/70 smooth-transition">
                            <td class="px-6 py-4">
                                <a href="{{ route('accounting.ledger.show', $entry->ledger_account_id) }}" class="text-sm font-bold text-gray-900 hover:text-orange-600 transition-colors">
                                    {{ $entry->ledgerAccount->name }}
                                </a>
                                <div class="text-xs text-gray-400 font-mono">{{ $entry->ledgerAccount->code }}</div>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-600">
                                {{ $entry->subLedger->name ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ 
                                    $entry->entry_type === 'debit' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800'
                                }}">
                                    <i class="fas {{ $entry->entry_type === 'debit' ? 'fa-arrow-up' : 'fa-arrow-down' }} mr-1"></i>
                                    {{ ucfirst($entry->entry_type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right text-sm font-extrabold text-gray-900">
                                {{ number_format($entry->amount, 2) }}
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-600">
                                {{ $entry->narration ?? '-' }}
                            </td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50 font-bold border-t-2 border-slate-300">
                        <td colspan="3" class="px-6 py-4 text-right text-xs font-bold uppercase tracking-wider text-gray-700">Total (Debit / Credit)</td>
                        <td class="px-6 py-4 text-right">
                            <span class="text-rose-600 font-extrabold">{{ number_format($totalDebit, 2) }}</span>
                            <span class="text-gray-400 mx-1.5">/</span>
                            <span class="text-emerald-600 font-extrabold">{{ number_format($totalCredit, 2) }}</span>
                            <span class="text-xs text-gray-500 font-normal ml-1">{{ $currency }}</span>
                        </td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    @if($voucher->notes)
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mt-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-3">
                <div class="w-10 h-10 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-sticky-note text-white text-base"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900">Additional Notes</h3>
                </div>
            </div>
            <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ $voucher->notes }}</p>
        </div>
    @endif
</div>

<!-- Post Confirmation Modal -->
<div id="postConfirmModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Post Voucher</h3>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-6">
                Are you sure you want to post this voucher? This will update ledger balances and cannot be easily undone.
            </p>
            <form id="postForm" method="POST">
                @csrf
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closePostConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-green-600 border border-transparent rounded-lg hover:bg-green-700 transition-colors">
                        <i class="fas fa-check mr-2"></i> Post Voucher
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cancel Confirmation Modal -->
<div id="cancelConfirmModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Cancel Voucher</h3>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-6">
                Are you sure you want to cancel this voucher? This will reverse all transactions and cannot be undone.
            </p>
            <form id="cancelForm" method="POST">
                @csrf
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeCancelConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-times mr-2"></i> Cancel Voucher
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showPostConfirm(event) {
    event.preventDefault();
    const form = event.target.closest('form');
    const modal = document.getElementById('postConfirmModal');
    const postForm = document.getElementById('postForm');
    
    postForm.action = form.action;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    return false;
}

function closePostConfirm() {
    const modal = document.getElementById('postConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function showCancelConfirm(event) {
    event.preventDefault();
    const form = event.target.closest('form');
    const modal = document.getElementById('cancelConfirmModal');
    const cancelForm = document.getElementById('cancelForm');
    
    cancelForm.action = form.action;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    return false;
}

function closeCancelConfirm() {
    const modal = document.getElementById('cancelConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

// Close modals when clicking outside
document.getElementById('postConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closePostConfirm();
    }
});

document.getElementById('cancelConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeCancelConfirm();
    }
});

// Close modals on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePostConfirm();
        closeCancelConfirm();
    }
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
