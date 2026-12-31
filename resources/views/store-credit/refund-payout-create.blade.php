@extends('layouts.app')

@section('title', 'Mark Refund as Paid - ' . $customer->name)

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-2xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('store-credit.index', $customer) }}" class="text-orange-600 hover:text-orange-700 inline-flex items-center">
            <i class="fas fa-arrow-left mr-2"></i> Back to Store Credit
        </a>
        <span class="mx-2 text-gray-400">|</span>
        <a href="{{ route('customers.show', $customer) }}" class="text-gray-600 hover:text-gray-900 inline-flex items-center">
            <i class="fas fa-user mr-2"></i> {{ $customer->name }}
        </a>
    </div>

    @if(session('error'))
        <div class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow flex items-center justify-between">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                <p class="font-medium">{{ session('error') }}</p>
            </div>
            <button type="button" onclick="this.closest('div').remove()" class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-teal-500 to-teal-600">
            <h1 class="text-2xl font-bold text-white">Mark Refund as Paid</h1>
            <p class="text-teal-100 mt-1">{{ $customer->name }} — Record payout or adjustment to reduce refund owed</p>
        </div>

        <form action="{{ route('store-credit.refund-payout.store', $customer) }}" method="POST" class="p-6">
            @csrf

            <div class="space-y-6">
                <div class="bg-teal-50 border border-teal-200 rounded-lg p-4">
                    <div class="text-xs font-semibold text-teal-600 uppercase tracking-wider mb-1">Refund owed (before this payout)</div>
                    <div class="text-2xl font-bold text-teal-900">{{ number_format($refundOwed, 2) }} BDT</div>
                    <p class="mt-1 text-xs text-teal-600">From refunded orders. Record payouts to reduce this amount.</p>
                </div>

                @if($refundOwed < 0.01)
                    <p class="text-sm text-gray-600">There is no refund amount owed for this customer. You don’t need to record a payout.</p>
                    <a href="{{ route('store-credit.index', $customer) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">Back to Store Credit</a>
                @else
                    <div>
                        <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">
                            Amount <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" name="amount" id="amount" value="{{ old('amount', number_format($refundOwed, 2, '.', '')) }}" step="0.01" min="0.01" max="{{ number_format($refundOwed, 2, '.', '') }}" required
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm @error('amount') border-red-300 @enderror">
                            <span class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-gray-500 text-sm">BDT</span>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Max: {{ number_format($refundOwed, 2) }} BDT</p>
                        @error('amount')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                            Type <span class="text-red-500">*</span>
                        </label>
                        <select name="type" id="type" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm @error('type') border-red-300 @enderror">
                            <option value="payout" {{ old('type', 'payout') === 'payout' ? 'selected' : '' }}>Payout (e.g. cash, bank transfer)</option>
                            <option value="adjustment" {{ old('type') === 'adjustment' ? 'selected' : '' }}>Adjustment (correct refund amount)</option>
                        </select>
                        @error('type')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reference" class="block text-sm font-medium text-gray-700 mb-2">Reference (optional)</label>
                        <input type="text" name="reference" id="reference" value="{{ old('reference') }}" maxlength="255"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm @error('reference') border-red-300 @enderror"
                            placeholder="e.g. Cash, Check #123, Bank transfer">
                        @error('reference')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">Notes (optional)</label>
                        <textarea name="notes" id="notes" rows="3"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm @error('notes') border-red-300 @enderror"
                            placeholder="Any notes about this payout...">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                        <a href="{{ route('store-credit.index', $customer) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">Cancel</a>
                        <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-teal-500 to-teal-600 hover:from-teal-600 hover:to-teal-700">
                            <i class="fas fa-check mr-2"></i> Record Payout
                        </button>
                    </div>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
