@extends('layouts.app')

@section('title', 'Business Loans & Liabilities')

@section('content')
<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Business Loans & Liabilities</h1>
            <p class="text-sm text-gray-600 mt-1">Manage external loans, repayment schedules, interest expenses, and liability balances</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('loans.create') }}" class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                <i class="fas fa-plus mr-2"></i>New Loan
            </a>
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

    <!-- Financial KPI Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Loan Principal</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($kpi['total_principal'] ?? 0, 2) }} <span class="text-sm font-normal text-gray-500">{{ $currency }}</span></p>
                </div>
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center text-xl">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
            </div>
            <p class="text-xs text-gray-500 mt-3"><i class="fas fa-info-circle mr-1"></i>Total principal borrowed across all loans</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Outstanding Liability</p>
                    <p class="text-2xl font-bold text-red-600 mt-1">{{ number_format($kpi['total_outstanding'] ?? 0, 2) }} <span class="text-sm font-normal text-gray-500">{{ $currency }}</span></p>
                </div>
                <div class="w-12 h-12 bg-red-50 text-red-600 rounded-xl flex items-center justify-center text-xl">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
            </div>
            <p class="text-xs text-gray-500 mt-3"><i class="fas fa-clock mr-1"></i>Current unpaid principal & interest due</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Repaid</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($kpi['total_paid'] ?? 0, 2) }} <span class="text-sm font-normal text-gray-500">{{ $currency }}</span></p>
                </div>
                <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl">
                    <i class="fas fa-check-double"></i>
                </div>
            </div>
            <p class="text-xs text-gray-500 mt-3"><i class="fas fa-shield-alt mr-1"></i>Total installments paid to date</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Interest Cost</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($kpi['total_interest'] ?? 0, 2) }} <span class="text-sm font-normal text-gray-500">{{ $currency }}</span></p>
                </div>
                <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-xl">
                    <i class="fas fa-percentage"></i>
                </div>
            </div>
            <p class="text-xs text-gray-500 mt-3"><i class="fas fa-chart-line mr-1"></i>Total interest payable over loan tenures</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
        <form method="GET" action="{{ route('loans.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Search</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Loan # or Lender..." class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                <select name="status" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                    <option value="">All Statuses</option>
                    <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="partially_paid" {{ ($filters['status'] ?? '') === 'partially_paid' ? 'selected' : '' }}>Partially Paid</option>
                    <option value="paid" {{ ($filters['status'] ?? '') === 'paid' ? 'selected' : '' }}>Fully Paid</option>
                    <option value="overdue" {{ ($filters['status'] ?? '') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Lender Type</label>
                <select name="lender_type" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                    <option value="">All Types</option>
                    <option value="bank" {{ ($filters['lender_type'] ?? '') === 'bank' ? 'selected' : '' }}>Bank</option>
                    <option value="nbfi" {{ ($filters['lender_type'] ?? '') === 'nbfi' ? 'selected' : '' }}>NBFI / Financial Inst.</option>
                    <option value="personal" {{ ($filters['lender_type'] ?? '') === 'personal' ? 'selected' : '' }}>Personal</option>
                    <option value="investor" {{ ($filters['lender_type'] ?? '') === 'investor' ? 'selected' : '' }}>Investor</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">From Date</label>
                <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="w-full text-sm border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="w-full px-4 py-2 bg-gray-900 hover:bg-black text-white text-sm font-medium rounded-lg">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                <a href="{{ route('loans.index') }}" class="px-3 py-2 border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm rounded-lg" title="Clear Filters">
                    <i class="fas fa-redo"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Loans Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-gray-50 text-gray-600 font-semibold uppercase text-xs tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4">Loan Details</th>
                        <th class="py-3.5 px-4">Lender</th>
                        <th class="py-3.5 px-4">Disbursed Date</th>
                        <th class="py-3.5 px-4 text-right">Principal</th>
                        <th class="py-3.5 px-4 text-right">Interest Rate</th>
                        <th class="py-3.5 px-4 text-right">Total Payable</th>
                        <th class="py-3.5 px-4 text-right">Outstanding</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($loans as $loan)
                    <tr class="hover:bg-gray-50/80 transition-colors">
                        <td class="py-3.5 px-4">
                            <a href="{{ route('loans.show', $loan->id) }}" class="font-semibold text-orange-600 hover:text-orange-700">
                                {{ $loan->loan_number }}
                            </a>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $loan->total_installments }} {{ ucfirst($loan->repayment_frequency) }} Installments</p>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-gray-900">{{ $loan->lender_name }}</span>
                            <span class="block text-xs text-gray-500 uppercase">{{ $loan->lender_type }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-gray-600 whitespace-nowrap">
                            {{ $loan->disbursed_date ? $loan->disbursed_date->format('d M Y') : '—' }}
                        </td>
                        <td class="py-3.5 px-4 text-right font-medium text-gray-900">
                            {{ number_format($loan->principal_amount, 2) }}
                        </td>
                        <td class="py-3.5 px-4 text-right text-gray-600">
                            {{ number_format($loan->interest_rate, 2) }}% <span class="text-xs text-gray-400">({{ $loan->interest_type }})</span>
                        </td>
                        <td class="py-3.5 px-4 text-right font-medium text-gray-900">
                            {{ number_format($loan->total_payable, 2) }}
                        </td>
                        <td class="py-3.5 px-4 text-right font-semibold {{ $loan->outstanding_balance > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                            {{ number_format($loan->outstanding_balance, 2) }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($loan->status === 'paid')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    <i class="fas fa-check mr-1"></i> Paid
                                </span>
                            @elseif($loan->status === 'partially_paid')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                    <i class="fas fa-spinner mr-1"></i> Partial
                                </span>
                            @elseif($loan->status === 'overdue')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> Overdue
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                    <i class="fas fa-clock mr-1"></i> Active
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <a href="{{ route('loans.show', $loan->id) }}" class="inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-lg text-xs font-medium transition-colors mr-1">
                                <i class="fas fa-eye mr-1"></i> View
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center text-gray-500">
                            <i class="fas fa-folder-open text-4xl text-gray-300 mb-3 block"></i>
                            <p class="text-base font-medium text-gray-900">No loan records found</p>
                            <p class="text-sm text-gray-500 mt-1">Get started by creating your first business loan entry.</p>
                            <a href="{{ route('loans.create') }}" class="inline-flex items-center px-4 py-2 mt-4 bg-orange-600 hover:bg-orange-700 text-white text-sm font-medium rounded-lg">
                                <i class="fas fa-plus mr-2"></i>Create Loan
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($loans->hasPages())
        <div class="px-4 py-3 border-t border-gray-100">
            {{ $loans->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
