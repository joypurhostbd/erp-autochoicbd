@extends('layouts.app')

@section('title', 'Store Credit - ' . $customer->name)

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <a href="{{ route('customers.show', $customer) }}" class="text-orange-600 hover:text-orange-700 mb-4 inline-block">
            <i class="fas fa-arrow-left mr-2"></i> Back to Customer
        </a>
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Store Credit</h1>
                <p class="text-sm text-gray-500 mt-1">{{ $customer->name }}</p>
            </div>
            <div class="flex items-center space-x-3">
                <div class="bg-gradient-to-r from-orange-50 to-orange-100 border border-orange-200 rounded-lg px-6 py-3">
                    <div class="text-xs text-orange-600 uppercase tracking-wider font-semibold">Current Balance</div>
                    <div class="text-2xl font-bold text-orange-900 mt-1">{{ number_format($customer->store_credit_balance, 2) }} BDT</div>
                </div>
                @hasPermission('customers.edit')
                <a href="{{ route('store-credit.create', $customer) }}" class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-base font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                    <i class="fas fa-plus mr-2"></i> Add Credit
                </a>
                <a href="{{ route('store-credit.edit', $customer) }}" class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-base font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <i class="fas fa-adjust mr-2"></i> Adjust Balance
                </a>
                @if(isset($refundOwed) && $refundOwed > 0)
                <a href="{{ route('store-credit.refund-payout.create', $customer) }}" class="inline-flex items-center px-6 py-3 border border-teal-300 rounded-lg shadow-sm text-base font-medium text-teal-700 bg-teal-50 hover:bg-teal-100">
                    <i class="fas fa-check-double mr-2"></i> Mark Refund as Paid
                </a>
                @endif
                @endhasPermission
            </div>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-green-900">{{ session('success') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-success').classList.add('hidden')" class="ml-4 text-green-600 hover:text-green-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <p class="font-semibold text-red-900">{{ session('error') }}</p>
                </div>
            </div>
            <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="ml-4 text-red-600 hover:text-red-800 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Transactions Table -->
    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Balance Before</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Balance After</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reference</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created By</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($transactions as $transaction)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $transaction->created_at->format('M d, Y H:i') }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($transaction->type === 'credit')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                    <i class="fas fa-plus-circle mr-1"></i> Credit
                                </span>
                            @elseif($transaction->type === 'debit')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                    <i class="fas fa-minus-circle mr-1"></i> Debit
                                </span>
                            @elseif($transaction->type === 'expiration')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                    <i class="fas fa-clock mr-1"></i> Expired
                                </span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                    <i class="fas fa-adjust mr-1"></i> Adjustment
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium {{ $transaction->type === 'credit' ? 'text-green-600' : 'text-red-600' }}">
                            {{ $transaction->type === 'credit' ? '+' : '-' }}{{ number_format($transaction->amount, 2) }} BDT
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500">
                            {{ number_format($transaction->balance_before, 2) }} BDT
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-900">
                            {{ number_format($transaction->balance_after, 2) }} BDT
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            @if($transaction->reference)
                                <a href="{{ route('sales-orders.show', $transaction->reference_id) }}" class="text-orange-600 hover:text-orange-700">
                                    {{ class_basename($transaction->reference_type) }} #{{ $transaction->reference_id }}
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ $transaction->notes ? \Str::limit($transaction->notes, 50) : '-' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $transaction->creator->name ?? 'System' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">
                            No transactions found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $transactions->links() }}
        </div>
    </div>
</div>

<style>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const successAlert = document.getElementById('alert-success');
    if (successAlert) {
        setTimeout(function() {
            successAlert.style.transition = 'all 0.3s ease-out';
            successAlert.style.transform = 'translateX(-100%)';
            successAlert.style.opacity = '0';
            setTimeout(function() {
                successAlert.classList.add('hidden');
            }, 300);
        }, 5000);
    }
});
</script>
@endsection

