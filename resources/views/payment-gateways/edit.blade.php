@extends('layouts.app')

@section('title', 'Edit Payment Gateway')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-edit text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Edit Payment Gateway</h1>
                    <p class="text-sm text-gray-600 mt-1">Update payment gateway configuration</p>
                </div>
            </div>
            <a href="{{ route('payment-gateways.show', $gateway->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Cancel
            </a>
        </div>
    </div>

    @if(isset($errors) && $errors->any())
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg animate-slide-in">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-4 flex-1">
                    <div class="flex items-center justify-between">
                        <p class="font-semibold text-red-900 mb-2">Please fix the following errors:</p>
                        <button onclick="document.getElementById('alert-error').classList.add('hidden')" class="text-red-600 hover:text-red-800 transition-colors">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-sm text-red-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form action="{{ route('payment-gateways.update', $gateway->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        
        <!-- Basic Information Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-info-circle text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Basic Information</h2>
                    <p class="text-sm text-gray-600">Gateway selection and basic settings</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-credit-card mr-1 text-gray-400"></i>Gateway
                    </label>
                    <input type="text" value="{{ ucfirst($gateway->gateway_name) }}" disabled
                        class="block w-full rounded-lg border-gray-300 bg-gray-50 shadow-sm sm:text-sm">
                    <p class="mt-1 text-xs text-gray-500">Gateway name cannot be changed</p>
                </div>

                <div>
                    <label for="display_name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Display Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="display_name" id="display_name" value="{{ old('display_name', $gateway->display_name) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('display_name') border-red-500 @enderror">
                    @error('display_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="environment" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-server mr-1 text-gray-400"></i>Environment <span class="text-red-500">*</span>
                    </label>
                    <select name="environment" id="environment" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('environment') border-red-500 @enderror">
                        <option value="sandbox" {{ old('environment', $gateway->environment) == 'sandbox' ? 'selected' : '' }}>Sandbox</option>
                        <option value="production" {{ old('environment', $gateway->environment) == 'production' ? 'selected' : '' }}>Production</option>
                    </select>
                    @error('environment')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center pt-6">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $gateway->is_active) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <span class="ml-2 text-sm text-gray-700">
                            <i class="fas fa-check-circle mr-1 text-green-500"></i> Active
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Gateway Credentials Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-key text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Gateway Credentials</h2>
                    <p class="text-sm text-gray-600">API keys and authentication details</p>
                </div>
            </div>
            
            <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-lg mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-blue-700">
                            <strong>Note:</strong> Leave credential fields empty to keep existing values. Only fill if you want to update them.
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="merchant_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-id-card mr-1 text-gray-400"></i>Merchant ID
                    </label>
                    <input type="text" name="merchant_id" id="merchant_id" value="{{ old('merchant_id', $gateway->merchant_id) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('merchant_id') border-red-500 @enderror">
                    @error('merchant_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="merchant_key" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-key mr-1 text-gray-400"></i>Merchant Key
                    </label>
                    <input type="password" name="merchant_key" id="merchant_key" value=""
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('merchant_key') border-red-500 @enderror"
                        placeholder="{{ $hasKey ? 'Leave empty to keep current value' : 'Enter merchant key' }}">
                    @if($hasKey)
                    <p class="mt-1 text-xs text-gray-500">Currently configured. Leave empty to keep existing value.</p>
                    @endif
                    @error('merchant_key')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="merchant_secret" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-1 text-gray-400"></i>Merchant Secret
                    </label>
                    <input type="password" name="merchant_secret" id="merchant_secret" value=""
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('merchant_secret') border-red-500 @enderror"
                        placeholder="{{ $hasSecret ? 'Leave empty to keep current value' : 'Enter merchant secret' }}">
                    @if($hasSecret)
                    <p class="mt-1 text-xs text-gray-500">Currently configured. Leave empty to keep existing value.</p>
                    @endif
                    @error('merchant_secret')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="store_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-store mr-1 text-gray-400"></i>Store ID
                    </label>
                    <input type="text" name="store_id" id="store_id" value="{{ old('store_id', $gateway->store_id) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('store_id') border-red-500 @enderror">
                    @error('store_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <input type="hidden" name="update_credentials" value="1">
        </div>

        <!-- API URLs Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-link text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">API URLs</h2>
                    <p class="text-sm text-gray-600">Gateway endpoints and callback URLs</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="api_url" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-globe mr-1 text-gray-400"></i>API URL
                    </label>
                    <input type="url" name="api_url" id="api_url" value="{{ old('api_url', $gateway->api_url) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('api_url') border-red-500 @enderror">
                    @error('api_url')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="callback_url" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-undo mr-1 text-gray-400"></i>Callback URL
                    </label>
                    <input type="url" name="callback_url" id="callback_url" value="{{ old('callback_url', $gateway->callback_url) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('callback_url') border-red-500 @enderror">
                    @error('callback_url')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="success_url" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-check-circle mr-1 text-gray-400"></i>Success URL
                    </label>
                    <input type="url" name="success_url" id="success_url" value="{{ old('success_url', $gateway->success_url) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('success_url') border-red-500 @enderror">
                    @error('success_url')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="fail_url" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-times-circle mr-1 text-gray-400"></i>Fail URL
                    </label>
                    <input type="url" name="fail_url" id="fail_url" value="{{ old('fail_url', $gateway->fail_url) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('fail_url') border-red-500 @enderror">
                    @error('fail_url')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="cancel_url" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-ban mr-1 text-gray-400"></i>Cancel URL
                    </label>
                    <input type="url" name="cancel_url" id="cancel_url" value="{{ old('cancel_url', $gateway->cancel_url) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('cancel_url') border-red-500 @enderror">
                    @error('cancel_url')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Commission & Fees Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-dollar-sign text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Commission & Fees</h2>
                    <p class="text-sm text-gray-600">Transaction fees and commission rates</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="commission_rate" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-percent mr-1 text-gray-400"></i>Commission Rate (%)
                    </label>
                    <input type="number" step="0.01" name="commission_rate" id="commission_rate" value="{{ old('commission_rate', $gateway->commission_rate) }}" min="0" max="100"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('commission_rate') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">Percentage commission on each transaction</p>
                    @error('commission_rate')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="fixed_fee" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i>Fixed Fee (BDT)
                    </label>
                    <input type="number" step="0.01" name="fixed_fee" id="fixed_fee" value="{{ old('fixed_fee', $gateway->fixed_fee) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('fixed_fee') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">Fixed fee per transaction</p>
                    @error('fixed_fee')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Description Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-gray-500 to-gray-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-align-left text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Description</h2>
                    <p class="text-sm text-gray-600">Additional notes or instructions</p>
                </div>
            </div>
            
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-comment-alt mr-1 text-gray-400"></i>Description
                </label>
                <textarea name="description" id="description" rows="4"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm smooth-transition @error('description') border-red-500 @enderror"
                    placeholder="Enter any additional notes or instructions...">{{ old('description', $gateway->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-600">
                    <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                    <span>Fill in all required fields marked with <span class="text-red-500">*</span></span>
                </div>
                <div class="flex items-center space-x-3">
                    <a href="{{ route('payment-gateways.show', $gateway->id) }}" 
                       class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        <i class="fas fa-times mr-2"></i> Cancel
                    </a>
                    <button type="submit" 
                            class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 smooth-transition transform hover:scale-[1.02] shadow-md">
                        <i class="fas fa-save mr-2"></i> Update Gateway
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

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
