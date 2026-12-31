@extends('layouts.app')

@section('title', 'Reminder History - ' . $purchaseOrder->po_number)

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Reminder History</h1>
            <p class="text-sm text-gray-500 mt-1">Purchase Order #{{ $purchaseOrder->po_number }} - {{ $purchaseOrder->supplier->name ?? 'N/A' }}</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('purchase-orders.show', $purchaseOrder->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to PO
            </a>
            <a href="{{ route('purchase-orders.reminders') }}" class="inline-flex items-center px-4 py-2 border border-orange-300 rounded-lg shadow-sm text-sm font-medium text-orange-700 bg-orange-50 hover:bg-orange-100 smooth-transition">
                <i class="fas fa-bell mr-2"></i> All Reminders
            </a>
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

    <!-- PO Information Card -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 card-hover smooth-transition">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">PO Number</p>
                <p class="mt-1 text-lg font-semibold text-gray-900 font-mono">{{ $purchaseOrder->po_number }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier</p>
                <p class="mt-1 text-lg font-semibold text-gray-900">{{ $purchaseOrder->supplier->name ?? 'N/A' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Status</p>
                @php
                    $statusColors = [
                        'draft' => 'bg-gray-100 text-gray-800',
                        'pending' => 'bg-yellow-100 text-yellow-800',
                        'approved' => 'bg-blue-100 text-blue-800',
                        'partially_received' => 'bg-purple-100 text-purple-800',
                        'received' => 'bg-green-100 text-green-800',
                        'cancelled' => 'bg-red-100 text-red-800',
                    ];
                    $colorClass = $statusColors[$purchaseOrder->status] ?? 'bg-gray-100 text-gray-800';
                @endphp
                <span class="mt-1 inline-block px-3 py-1 text-sm font-semibold rounded-full {{ $colorClass }}">
                    {{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }}
                </span>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</p>
                <p class="mt-1 text-lg font-semibold text-gray-900">{{ number_format($purchaseOrder->total_amount, 2) }} BDT</p>
            </div>
        </div>
    </div>

    <!-- Reminders Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Reminder History</h2>
            <p class="text-sm text-gray-500 mt-1">All reminders sent for this purchase order</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Sent</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Days Pending</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($reminders as $reminder)
                    <tr class="hover:bg-gray-50 smooth-transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">
                                {{ $reminder->sent_at ? $reminder->sent_at->format('Y-m-d H:i:s') : 'N/A' }}
                            </div>
                            @if($reminder->sent_at)
                                <div class="text-xs text-gray-500">{{ $reminder->sent_at->diffForHumans() }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @php
                                $reason = $reminder->reminder_reason ?? 'delivery';
                                $reasonLabels = ['delivery' => 'Delivery', 'due' => 'Payment Due', 'renewal' => 'Renewal'];
                                $reasonClass = $reason === 'delivery' ? 'bg-blue-100 text-blue-800' : ($reason === 'due' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800');
                            @endphp
                            <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded {{ $reasonClass }}">
                                {{ $reasonLabels[$reason] ?? ucfirst($reason) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-900 max-w-md">{{ $reminder->message }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-500">{{ $reminder->days_pending }} days</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($reminder->is_sent)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-1"></i> Sent
                                </span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                    <i class="fas fa-clock mr-1"></i> Pending
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-500">{{ $reminder->notes ?? '-' }}</div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center py-8">
                                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                                </svg>
                                <p class="text-lg text-gray-600 font-semibold mb-2">No Reminders Found</p>
                                <p class="text-sm text-gray-500">No reminders have been sent for this purchase order yet.</p>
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
        {{ $reminders->links() }}
    </div>
</div>

<script>
    // Auto-dismiss alerts
    document.addEventListener('DOMContentLoaded', function() {
        const successAlert = document.getElementById('alert-success');
        if (successAlert) {
            setTimeout(() => {
                successAlert.classList.add('hidden');
            }, 5000);
        }
    });
</script>
@endsection
