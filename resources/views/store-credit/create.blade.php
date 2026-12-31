@extends('layouts.app')

@section('title', 'Add Store Credit - ' . $customer->name)

@php
    $hideLayoutAlerts = true;
    $customerService = app(\App\Modules\Crm\Services\CustomerService::class);
    $walletSummary = $customer->getWalletSummary();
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
        <div class="px-6 py-5 bg-gradient-to-r from-orange-500 to-orange-600">
            <h1 class="text-2xl font-bold text-white">Add Store Credit</h1>
            <p class="text-orange-100 mt-1">{{ $customer->name }}</p>
        </div>

        <form action="{{ route('store-credit.store', $customer) }}" method="POST" class="p-6">
            @csrf

            <div class="space-y-6">
                <!-- Wallet context -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                        <div class="text-xs font-semibold text-orange-600 uppercase tracking-wider mb-1">Store Credit Balance</div>
                        <div class="text-xl font-bold text-orange-900">{{ number_format($customer->store_credit_balance, 2) }} BDT</div>
                    </div>
                    @if(($walletSummary['refund_owed'] ?? 0) > 0)
                    <div class="bg-teal-50 border border-teal-200 rounded-lg p-4">
                        <div class="text-xs font-semibold text-teal-600 uppercase tracking-wider mb-1">Refund to Receive</div>
                        <div class="text-xl font-bold text-teal-900">{{ number_format($walletSummary['refund_owed'], 2) }} BDT</div>
                    </div>
                    @endif
                </div>

                <!-- Amount -->
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">
                        Amount to add <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" name="amount" id="amount" value="{{ old('amount') }}" step="0.01" min="0.01" required
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('amount') border-red-300 @enderror"
                            placeholder="0.00">
                        <span class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-gray-500 text-sm">BDT</span>
                    </div>
                    @error('amount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Expiration Date -->
                <div>
                    <label for="expires_at" class="block text-sm font-medium text-gray-700 mb-2">
                        Expiration date (optional)
                    </label>
                    <input type="date" name="expires_at" id="expires_at" value="{{ old('expires_at') }}"
                        min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('expires_at') border-red-300 @enderror">
                    <p class="mt-1 text-xs text-gray-500">Leave empty for no expiration</p>
                    @error('expires_at')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notes -->
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        Notes (optional)
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('notes') border-red-300 @enderror"
                        placeholder="e.g. Refund credit, goodwill, promotion...">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Form Actions -->
                <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                    <a href="{{ route('store-credit.index', $customer) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                        <i class="fas fa-plus mr-2"></i> Add Credit
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
