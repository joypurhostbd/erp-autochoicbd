@extends('layouts.app')

@section('title', 'Create Capital Amount')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Create Capital Amount</h1>
                <p class="text-sm text-gray-600 mt-1">Record a new capital investment</p>
            </div>
            <a href="{{ route('capital-amounts.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>Back to List
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg flex items-center justify-between">
            <span><i class="fas fa-exclamation-circle text-red-500 mr-2"></i>{{ session('error') }}</span>
            <button type="button" onclick="this.closest('div').remove()" class="text-red-600 hover:text-red-800"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form -->
    <form action="{{ route('capital-amounts.store') }}" method="POST" class="bg-white rounded-lg shadow-sm p-6">
        @csrf

        <div class="space-y-6">
            <!-- Basic Information -->
            <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Capital Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="capital_title" class="block text-sm font-medium text-gray-700 mb-2">
                            Capital Title <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="capital_title" id="capital_title" value="{{ old('capital_title') }}" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('capital_title') border-red-500 @enderror"
                            placeholder="Enter capital title">
                        @error('capital_title')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="capital_date" class="block text-sm font-medium text-gray-700 mb-2">
                            Datetime <span class="text-red-500">*</span>
                        </label>
                        <input type="datetime-local" name="capital_date" id="capital_date" value="{{ old('capital_date', date('Y-m-d\TH:i')) }}" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('capital_date') border-red-500 @enderror">
                        @error('capital_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Warehouse
                        </label>
                        <select name="warehouse_id" id="warehouse_id"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('warehouse_id') border-red-500 @enderror">
                            <option value="">Select Warehouse</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ (string) old('warehouse_id', $defaultWarehouseId ?? '') === (string) $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }} {{ $warehouse->code ? '(' . $warehouse->code . ')' : '' }} {{ $warehouse->is_default ? '(Default)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('warehouse_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="user_id" class="block text-sm font-medium text-gray-700 mb-2">
                            User
                        </label>
                        <select name="user_id" id="user_id"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('user_id') border-red-500 @enderror">
                            <option value="">Select User</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ old('user_id', auth()->id()) == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }} {{ $user->email ? '(' . $user->email . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('user_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">
                            Amount ({{ $currency ?? 'BDT' }}) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" name="amount" id="amount" value="{{ old('amount') }}" min="0.01" required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('amount') border-red-500 @enderror"
                            placeholder="0.00">
                        @error('amount')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Deposit Destination -->
            <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Deposit Destination</h2>
                <div class="space-y-4">
                    <div class="flex items-center space-x-6">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" name="deposit_type" value="cash" {{ old('deposit_type') !== 'bank' ? 'checked' : '' }} onchange="toggleDepositBank()"
                                class="form-radio h-4 w-4 text-orange-600 border-gray-300 focus:ring-orange-500">
                            <span class="ml-2 text-sm font-medium text-gray-700">
                                <i class="fas fa-money-bill-wave text-emerald-600 mr-1"></i> Store Cash on Hand 
                                <span class="text-xs text-gray-500 font-normal">(Balance: {{ number_format($storeCashBalance ?? 0, 2) }} {{ $currency ?? 'BDT' }})</span>
                            </span>
                        </label>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" name="deposit_type" value="bank" {{ old('deposit_type') === 'bank' ? 'checked' : '' }} onchange="toggleDepositBank()"
                                class="form-radio h-4 w-4 text-orange-600 border-gray-300 focus:ring-orange-500">
                            <span class="ml-2 text-sm font-medium text-gray-700">
                                <i class="fas fa-university text-blue-600 mr-1"></i> Bank Account
                            </span>
                        </label>
                    </div>
                    @error('deposit_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <div id="depositBankSection" class="{{ old('deposit_type') === 'bank' ? '' : 'hidden' }}">
                        <label for="deposit_bank_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Bank Account <span class="text-red-500">*</span>
                        </label>
                        <select name="deposit_bank_id" id="deposit_bank_id"
                            class="block w-full md:w-1/2 rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('deposit_bank_id') border-red-500 @enderror">
                            <option value="">Select Bank Account</option>
                            @foreach($banks as $bank)
                                <option value="{{ $bank->id }}" {{ old('deposit_bank_id') == $bank->id ? 'selected' : '' }}>
                                    {{ $bank->name }} ({{ $bank->account_number ?? 'N/A' }})
                                </option>
                            @endforeach
                        </select>
                        @error('deposit_bank_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Details -->
            <div>
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Additional Information</h2>
                <div>
                    <label for="details" class="block text-sm font-medium text-gray-700 mb-2">
                        Details
                    </label>
                    <textarea name="details" id="details" rows="4"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('details') border-red-500 @enderror"
                        placeholder="Enter capital details">{{ old('details') }}</textarea>
                    @error('details')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
                <a href="{{ route('capital-amounts.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                    <i class="fas fa-save mr-2"></i>Create Capital Amount
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function toggleDepositBank() {
    const depositType = document.querySelector('input[name="deposit_type"]:checked').value;
    const bankSection = document.getElementById('depositBankSection');
    if (depositType === 'bank') {
        bankSection.classList.remove('hidden');
    } else {
        bankSection.classList.add('hidden');
    }
}
</script>
@endsection
