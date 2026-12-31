@extends('layouts.app')

@section('title', 'Journal Vouchers')

@php
    $hideLayoutAlerts = true;
    $currency = $currency ?? (\App\Models\Setting::getValue('currency', 'BDT'));
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('account-groups.index') }}" class="hover:text-blue-600 font-medium">Accounting</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Vouchers</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-file-invoice text-orange-600 mr-3"></i>
                Journal & Accounting Vouchers
            </h1>
            <p class="text-sm text-gray-600 mt-1">Manage double-entry journal vouchers, receipts, payments, and contra entries.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('vouchers.create', ['type' => 'journal']) }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-purple-600 to-indigo-600 text-white text-sm font-semibold rounded-xl hover:from-purple-700 hover:to-indigo-700 shadow-sm transition-all">
                <i class="fas fa-exchange-alt mr-2"></i>+ Journal
            </a>
            <a href="{{ route('vouchers.create', ['type' => 'payment']) }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-rose-500 to-rose-600 text-white text-sm font-semibold rounded-xl hover:from-rose-600 hover:to-rose-700 shadow-sm transition-all">
                <i class="fas fa-arrow-up mr-2"></i>+ Payment
            </a>
            <a href="{{ route('vouchers.create', ['type' => 'receipt']) }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white text-sm font-semibold rounded-xl hover:from-emerald-600 hover:to-emerald-700 shadow-sm transition-all">
                <i class="fas fa-arrow-down mr-2"></i>+ Receipt
            </a>
            <a href="{{ route('vouchers.create', ['type' => 'contra']) }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-blue-500 to-blue-600 text-white text-sm font-semibold rounded-xl hover:from-blue-600 hover:to-blue-700 shadow-sm transition-all">
                <i class="fas fa-sync mr-2"></i>+ Contra
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 border-l-4 border-l-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Total Vouchers</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ $stats['total'] }}</p>
                </div>
                <div class="w-10 h-10 bg-blue-50 rounded-xl flex items-center justify-center text-blue-600">
                    <i class="fas fa-file-invoice text-lg"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 border-l-4 border-l-amber-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Draft</p>
                    <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $stats['draft'] }}</p>
                </div>
                <div class="w-10 h-10 bg-amber-50 rounded-xl flex items-center justify-center text-amber-600">
                    <i class="fas fa-edit text-lg"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 border-l-4 border-l-emerald-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Posted</p>
                    <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $stats['posted'] }}</p>
                </div>
                <div class="w-10 h-10 bg-emerald-50 rounded-xl flex items-center justify-center text-emerald-600">
                    <i class="fas fa-check-circle text-lg"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 border-l-4 border-l-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Reversed</p>
                    <p class="text-2xl font-extrabold text-purple-600 mt-1">{{ $stats['reversed'] ?? 0 }}</p>
                </div>
                <div class="w-10 h-10 bg-purple-50 rounded-xl flex items-center justify-center text-purple-600">
                    <i class="fas fa-undo text-lg"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 border-l-4 border-l-indigo-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">This Month</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ $stats['this_month'] }}</p>
                </div>
                <div class="w-10 h-10 bg-indigo-50 rounded-xl flex items-center justify-center text-indigo-600">
                    <i class="fas fa-calendar-alt text-lg"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 border-l-4 border-l-orange-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Posted Amount</p>
                    <p class="text-xl font-extrabold text-gray-900 mt-1">{{ number_format($stats['total_amount'], 2) }}</p>
                    <span class="text-[11px] font-semibold text-orange-600">{{ $currency }}</span>
                </div>
                <div class="w-10 h-10 bg-orange-50 rounded-xl flex items-center justify-center text-orange-600 font-bold text-xs">
                    {{ $currency }}
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-6">
        <form method="GET" action="{{ route('vouchers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-4 items-end">
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search voucher #, ref, narration..." class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Type</label>
                <select name="voucher_type" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                    <option value="">All Types</option>
                    <option value="payment" {{ request('voucher_type') == 'payment' ? 'selected' : '' }}>Payment</option>
                    <option value="receipt" {{ request('voucher_type') == 'receipt' ? 'selected' : '' }}>Receipt</option>
                    <option value="journal" {{ request('voucher_type') == 'journal' ? 'selected' : '' }}>Journal</option>
                    <option value="contra" {{ request('voucher_type') == 'contra' ? 'selected' : '' }}>Contra</option>
                </select>
            </div>
            
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Status</label>
                <select name="status" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                    <option value="">All Statuses</option>
                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="posted" {{ request('status') == 'posted' ? 'selected' : '' }}>Posted</option>
                    <option value="reversed" {{ request('status') == 'reversed' ? 'selected' : '' }}>Reversed</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">From Date</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
            </div>
            
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">To Date</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
            </div>
            
            <div class="md:col-span-6 flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-gray-100">
                <div class="flex flex-wrap items-center gap-1.5 text-xs text-gray-600">
                    <span class="font-bold uppercase tracking-wider text-gray-400 mr-1">Period:</span>
                    <a href="{{ route('vouchers.index', array_merge(request()->except(['date_from', 'date_to']), ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()])) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Today</a>
                    <a href="{{ route('vouchers.index', array_merge(request()->except(['date_from', 'date_to']), ['date_from' => now()->startOfWeek()->toDateString(), 'date_to' => now()->endOfWeek()->toDateString()])) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">This Week</a>
                    <a href="{{ route('vouchers.index', array_merge(request()->except(['date_from', 'date_to']), ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString()])) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">This Month</a>
                    <a href="{{ route('vouchers.index', array_merge(request()->except(['date_from', 'date_to']), ['date_from' => now()->subMonth()->startOfMonth()->toDateString(), 'date_to' => now()->subMonth()->endOfMonth()->toDateString()])) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">Last Month</a>
                    <a href="{{ route('vouchers.index', array_merge(request()->except(['date_from', 'date_to']), ['date_from' => now()->startOfYear()->toDateString(), 'date_to' => now()->toDateString()])) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium">This Year</a>
                </div>
                <div class="flex items-center space-x-2">
                    <a href="{{ route('vouchers.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-semibold rounded-xl hover:bg-gray-200 transition-colors">
                        <i class="fas fa-redo mr-1.5"></i>Reset
                    </a>
                    <button type="submit" class="px-6 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-xl shadow-sm transition-all">
                        <i class="fas fa-filter mr-1.5"></i>Filter Vouchers
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Vouchers Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Voucher #</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Narration / Reference</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-900 uppercase tracking-wider">Amount ({{ $currency }})</th>
                        <th class="px-6 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($vouchers as $voucher)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('vouchers.show', $voucher) }}" class="font-mono font-bold text-sm text-orange-600 hover:text-orange-800 hover:underline">
                                    {{ $voucher->voucher_number }}
                                </a>
                                @if($voucher->reversal_of)
                                    <div class="text-[11px] text-purple-600 font-mono mt-0.5">
                                        <i class="fas fa-undo text-[10px] mr-1"></i>Reversal of #{{ $voucher->reversal_of }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $typeConfig = [
                                        'payment' => ['bg' => 'bg-rose-50 text-rose-700 border-rose-200', 'icon' => 'fa-arrow-up'],
                                        'receipt' => ['bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => 'fa-arrow-down'],
                                        'journal' => ['bg' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => 'fa-exchange-alt'],
                                        'contra' => ['bg' => 'bg-blue-50 text-blue-700 border-blue-200', 'icon' => 'fa-sync'],
                                    ];
                                    $config = $typeConfig[$voucher->voucher_type] ?? ['bg' => 'bg-gray-50 text-gray-700 border-gray-200', 'icon' => 'fa-file'];
                                @endphp
                                <span class="px-3 py-1 text-xs font-bold rounded-full border {{ $config['bg'] }} capitalize inline-flex items-center">
                                    <i class="fas {{ $config['icon'] }} mr-1.5"></i>{{ $voucher->voucher_type }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-700 font-medium">
                                {{ \Carbon\Carbon::parse($voucher->voucher_date)->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-600 max-w-xs">
                                <div class="font-medium text-gray-900 truncate">{{ $voucher->narration ?: 'No narration' }}</div>
                                @if($voucher->reference_number)
                                    <div class="text-[11px] text-gray-400 font-mono mt-0.5">Ref: {{ $voucher->reference_number }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-extrabold text-gray-900">
                                {{ number_format($voucher->total_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @php
                                    $statusConfig = [
                                        'posted' => ['bg' => 'bg-emerald-100 text-emerald-800', 'icon' => 'fa-check-circle'],
                                        'draft' => ['bg' => 'bg-amber-100 text-amber-800', 'icon' => 'fa-edit'],
                                        'reversed' => ['bg' => 'bg-purple-100 text-purple-800', 'icon' => 'fa-undo'],
                                        'cancelled' => ['bg' => 'bg-rose-100 text-rose-800', 'icon' => 'fa-times-circle'],
                                    ];
                                    $status = $statusConfig[$voucher->status] ?? ['bg' => 'bg-gray-100 text-gray-800', 'icon' => 'fa-question'];
                                @endphp
                                <span class="px-2.5 py-1 text-xs font-bold rounded-full {{ $status['bg'] }} inline-flex items-center">
                                    <i class="fas {{ $status['icon'] }} mr-1"></i>{{ ucfirst($voucher->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('vouchers.show', $voucher) }}" class="px-3 py-2 text-xs font-semibold bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition-colors" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if($voucher->status == 'draft')
                                        <form action="{{ route('vouchers.post', $voucher) }}" method="POST" class="inline" onsubmit="return showPostConfirm(event, '{{ $voucher->voucher_number }}')">
                                            @csrf
                                            <button type="submit" class="px-3 py-2 text-xs font-semibold bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 transition-colors" title="Post Voucher">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="w-16 h-16 mb-4 bg-orange-50 rounded-2xl flex items-center justify-center text-orange-600 shadow-sm">
                                        <i class="fas fa-file-invoice text-3xl"></i>
                                    </div>
                                    <h3 class="text-lg font-bold text-gray-900 mb-1">No Vouchers Found</h3>
                                    <p class="text-sm text-gray-500 mb-6">Create your first accounting voucher or adjust your filter parameters.</p>
                                    <div class="flex flex-wrap items-center justify-center gap-3">
                                        <a href="{{ route('vouchers.create', ['type' => 'journal']) }}" class="inline-flex items-center px-4 py-2.5 bg-purple-600 text-white text-sm font-semibold rounded-xl hover:bg-purple-700 transition-colors">
                                            <i class="fas fa-plus mr-2"></i>Create Journal
                                        </a>
                                        <a href="{{ route('vouchers.create', ['type' => 'payment']) }}" class="inline-flex items-center px-4 py-2.5 bg-rose-600 text-white text-sm font-semibold rounded-xl hover:bg-rose-700 transition-colors">
                                            <i class="fas fa-plus mr-2"></i>Create Payment
                                        </a>
                                        <a href="{{ route('vouchers.create', ['type' => 'receipt']) }}" class="inline-flex items-center px-4 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl hover:bg-emerald-700 transition-colors">
                                            <i class="fas fa-plus mr-2"></i>Create Receipt
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $vouchers->appends(request()->query())->links() }}
    </div>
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
                    <p class="text-sm text-gray-500" id="postVoucherNumber"></p>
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

<script>
function showPostConfirm(event, voucherNumber) {
    event.preventDefault();
    const form = event.target.closest('form');
    const modal = document.getElementById('postConfirmModal');
    const postForm = document.getElementById('postForm');
    const voucherNumberEl = document.getElementById('postVoucherNumber');
    
    postForm.action = form.action;
    if (voucherNumberEl) {
        voucherNumberEl.textContent = 'Voucher #' + voucherNumber;
    }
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

// Close modal when clicking outside
document.getElementById('postConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closePostConfirm();
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePostConfirm();
    }
});
</script>
@endsection
