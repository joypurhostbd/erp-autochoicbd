@extends('layouts.app')

@section('title', 'Adjust Store Credit - ' . $customer->name)

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <a href="{{ route('store-credit.index', $customer) }}" class="text-gray-600 hover:text-gray-800">
                    <i class="fas fa-arrow-left text-xl"></i>
                </a>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Adjust Store Credit</h1>
                    <p class="text-sm text-gray-600 mt-1">
                        <a href="{{ route('customers.show', $customer->id) }}" class="text-blue-600 hover:text-blue-800">
                            <i class="fas fa-user mr-1"></i>{{ $customer->name }}
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-green-600 hover:text-green-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                <p class="font-medium">{{ session('error') }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').remove()" class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Customer Info Card -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-4 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-wallet text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Current Balance</h2>
                        <p class="text-xs text-gray-600">Store Credit</p>
                    </div>
                </div>
                <div class="text-center">
                    <div class="text-4xl font-bold text-orange-600 mb-2">
                        {{ number_format($customer->store_credit_balance, 2) }} <span class="text-lg text-gray-500">BDT</span>
                    </div>
                    <p class="text-xs text-gray-500">Available for use</p>
                </div>
            </div>
        </div>

        <!-- Adjustment Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-adjust text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Balance Adjustment</h2>
                        <p class="text-sm text-gray-600">Set new store credit balance</p>
                    </div>
                </div>

                <form action="{{ route('store-credit.update', $customer) }}" method="POST" id="adjustForm">
                    @csrf
                    @method('PUT')

                    <div class="space-y-6">
                        <!-- New Balance -->
                        <div>
                            <label for="new_balance" class="block text-sm font-medium text-gray-700 mb-2">
                                New Balance <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="number" 
                                    name="new_balance" 
                                    id="new_balance" 
                                    value="{{ old('new_balance', $customer->store_credit_balance) }}" 
                                    step="0.01" 
                                    min="0" 
                                    required
                                    class="block w-full pr-4 rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('new_balance') border-red-300 @enderror"
                                    placeholder="0.00">
                            </div>
                            <p class="mt-2 text-xs text-gray-500">
                                <i class="fas fa-info-circle mr-1"></i>
                                The difference from current balance will be recorded as an adjustment transaction
                            </p>
                            @error('new_balance')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Adjustment Preview -->
                        <div id="adjustmentPreview" class="hidden bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-blue-200 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm font-medium text-gray-700 mb-1">Adjustment Preview</div>
                                    <div class="text-lg font-semibold">
                                        <span id="adjustmentAmount" class="text-gray-900"></span>
                                        <span id="adjustmentType" class="ml-2"></span>
                                    </div>
                                </div>
                                <div id="adjustmentIcon" class="text-3xl"></div>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div>
                            <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                                Adjustment Reason <span class="text-red-500">*</span>
                            </label>
                            <textarea 
                                name="notes" 
                                id="notes" 
                                rows="4" 
                                required
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('notes') border-red-300 @enderror"
                                placeholder="Explain the reason for this adjustment (e.g., Manual correction, Refund, Compensation, etc.)...">{{ old('notes') }}</textarea>
                            <p class="mt-2 text-xs text-gray-500">
                                <i class="fas fa-exclamation-circle mr-1"></i>
                                Required: Please provide a detailed reason for this balance adjustment
                            </p>
                            @error('notes')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Warning -->
                        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-lg">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-exclamation-triangle text-yellow-400 text-xl"></i>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-semibold text-yellow-800 mb-1">Important Notice</h3>
                                    <p class="text-sm text-yellow-700">
                                        This action will create an adjustment transaction in the customer's store credit history. 
                                        Make sure the new balance is correct before submitting.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
                            <a href="{{ route('store-credit.index', $customer) }}" 
                                class="inline-flex items-center px-5 py-2.5 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                                <i class="fas fa-times mr-2"></i> Cancel
                            </a>
                            <button type="submit" 
                                class="inline-flex items-center px-5 py-2.5 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 transition-colors">
                                <i class="fas fa-adjust mr-2"></i> Adjust Balance
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const currentBalance = parseFloat({{ $customer->store_credit_balance }});
    const newBalanceInput = document.getElementById('new_balance');
    const preview = document.getElementById('adjustmentPreview');
    const adjustmentAmount = document.getElementById('adjustmentAmount');
    const adjustmentType = document.getElementById('adjustmentType');
    const adjustmentIcon = document.getElementById('adjustmentIcon');

    function updatePreview() {
        const newBalance = parseFloat(newBalanceInput.value) || 0;
        const difference = newBalance - currentBalance;

        if (Math.abs(difference) > 0.01) {
            preview.classList.remove('hidden');
            const absDifference = Math.abs(difference);
            adjustmentAmount.textContent = number_format(absDifference, 2) + ' BDT';
            
            if (difference > 0) {
                adjustmentType.textContent = 'will be added';
                adjustmentType.className = 'ml-2 text-green-600 font-semibold';
                adjustmentIcon.innerHTML = '<i class="fas fa-arrow-up text-green-500"></i>';
                preview.className = 'bg-gradient-to-r from-green-50 to-emerald-50 border-2 border-green-200 rounded-xl p-5 shadow-sm';
            } else {
                adjustmentType.textContent = 'will be deducted';
                adjustmentType.className = 'ml-2 text-red-600 font-semibold';
                adjustmentIcon.innerHTML = '<i class="fas fa-arrow-down text-red-500"></i>';
                preview.className = 'bg-gradient-to-r from-red-50 to-rose-50 border-2 border-red-200 rounded-xl p-5 shadow-sm';
            }
        } else {
            preview.classList.add('hidden');
        }
    }

    function number_format(number, decimals) {
        return parseFloat(number).toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }

    newBalanceInput.addEventListener('input', updatePreview);
    newBalanceInput.addEventListener('change', updatePreview);
    
    // Initial preview if old value exists
    if (newBalanceInput.value && parseFloat(newBalanceInput.value) !== currentBalance) {
        updatePreview();
    }
});
</script>

<style>
.animate-slide-in {
    animation: slideIn 0.3s ease-out;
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
</style>
@endsection









