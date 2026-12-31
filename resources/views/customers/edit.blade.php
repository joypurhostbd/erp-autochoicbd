@extends('layouts.app')

@section('title', 'Edit Customer')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-edit text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Edit Customer</h1>
                    <p class="text-sm text-gray-600 mt-1">Update customer information</p>
                </div>
            </div>
            <a href="{{ route('customers.show', $customer->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Cancel
            </a>
        </div>
    </div>

    @if($errors->any())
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

    <form action="{{ route('customers.update', $customer->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        
        <!-- Basic Information Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-user text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Basic Information</h2>
                    <p class="text-sm text-gray-600">Customer name and contact details</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-1 text-gray-400"></i>Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name', $customer->name) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('name') border-red-500 @enderror"
                        placeholder="Enter customer name">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="business_name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-building mr-1 text-gray-400"></i>Business Name
                    </label>
                    <input type="text" name="business_name" id="business_name" value="{{ old('business_name', $customer->business_name ?? '') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('business_name') border-red-500 @enderror"
                        placeholder="Company or business name (optional)">
                    @error('business_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-1 text-gray-400"></i>Email
                    </label>
                    <input type="email" name="email" id="email" value="{{ old('email', $customer->email) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('email') border-red-500 @enderror"
                        placeholder="customer@example.com">
                    @error('email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-phone mr-1 text-gray-400"></i>Phone <span class="text-red-500 font-bold">*</span>
                    </label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone', $customer->phone) }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('phone') border-red-500 @enderror"
                        placeholder="01XXXXXXXXX">
                    @error('phone')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="assigned_employee_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user-tie mr-1 text-gray-400"></i>Assigned Staff / Employee
                    </label>
                    <select name="assigned_employee_id" id="assigned_employee_id"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('assigned_employee_id') border-red-500 @enderror"
                        {{ (!($canAssignAnyStaff ?? true)) ? 'readonly tabindex="-1"' : '' }}>
                        <option value="">— Select employee —</option>
                        @foreach($employees ?? [] as $employee)
                        <option value="{{ $employee->id }}" {{ (string) old('assigned_employee_id', $customer->assigned_employee_id) === (string) $employee->id ? 'selected' : '' }}>
                            {{ $employee->full_name }}{{ $employee->position ? ' (' . $employee->position . ')' : '' }}
                            @if(isset($defaultEmployeeId) && $defaultEmployeeId == $employee->id) — (You) @endif
                        </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">
                        @if(!($canAssignAnyStaff ?? true))
                            You can only manage your own assigned customer profile.
                        @else
                            Assign or reassign to any active employee in your system.
                        @endif
                    </p>
                    @error('assigned_employee_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Personal Information Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-id-card text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Personal Information</h2>
                    <p class="text-sm text-gray-600">Additional personal details</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="date_of_birth" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar mr-1 text-gray-400"></i>Date of Birth
                    </label>
                    <input type="date" name="date_of_birth" id="date_of_birth" value="{{ old('date_of_birth', $customer->date_of_birth?->format('Y-m-d')) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('date_of_birth') border-red-500 @enderror">
                    @error('date_of_birth')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="gender" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-venus-mars mr-1 text-gray-400"></i>Gender
                    </label>
                    <select name="gender" id="gender"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('gender') border-red-500 @enderror">
                        <option value="">Select Gender</option>
                        <option value="male" {{ old('gender', $customer->gender) == 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ old('gender', $customer->gender) == 'female' ? 'selected' : '' }}>Female</option>
                        <option value="other" {{ old('gender', $customer->gender) == 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('gender')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Address Information Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-map-marker-alt text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Address Information</h2>
                    <p class="text-sm text-gray-600">Customer address and location</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="address" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-home mr-1 text-gray-400"></i>Address
                    </label>
                    <input type="text" name="address" id="address" value="{{ old('address', $customer->address) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('address') border-red-500 @enderror"
                        placeholder="Street address">
                    @error('address')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="city" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-city mr-1 text-gray-400"></i>City
                    </label>
                    <input type="text" name="city" id="city" value="{{ old('city', $customer->city) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('city') border-red-500 @enderror"
                        placeholder="City">
                    @error('city')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="state" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-map mr-1 text-gray-400"></i>State/Province
                    </label>
                    <input type="text" name="state" id="state" value="{{ old('state', $customer->state) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('state') border-red-500 @enderror"
                        placeholder="State or Province">
                    @error('state')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="zip_code" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-mail-bulk mr-1 text-gray-400"></i>Zip/Postal Code
                    </label>
                    <input type="text" name="zip_code" id="zip_code" value="{{ old('zip_code', $customer->zip_code) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('zip_code') border-red-500 @enderror"
                        placeholder="Zip code">
                    @error('zip_code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="country" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-globe mr-1 text-gray-400"></i>Country
                    </label>
                    <input type="text" name="country" id="country" value="{{ old('country', $customer->country) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('country') border-red-500 @enderror"
                        placeholder="Country">
                    @error('country')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Financial Information Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-amber-500 to-amber-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-wallet text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Financial Information</h2>
                    <p class="text-sm text-gray-600">Store credit and due amount</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="store_credit_balance" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-gift mr-1 text-gray-400"></i>Store Credit Balance (BDT)
                    </label>
                    <input type="number" name="store_credit_balance" id="store_credit_balance" value="{{ old('store_credit_balance', $customer->store_credit_balance ?? 0) }}" step="0.01" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('store_credit_balance') border-red-500 @enderror"
                        placeholder="0.00">
                    <p class="mt-1 text-xs text-gray-500">Current store credit balance for this customer</p>
                    @error('store_credit_balance')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-file-invoice-dollar mr-1 text-gray-400"></i>Current due amount (BDT)
                    </label>
                    <p class="text-lg font-semibold text-gray-900">{{ number_format((float) ($customer->due_balance ?? 0), 2) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Amount the customer owes; add more below to track</p>
                </div>

                <div class="md:col-span-2 border-t border-gray-200 pt-4 mt-2">
                    <p class="text-sm font-medium text-gray-700 mb-2">Add to due amount</p>
                    <div class="flex flex-wrap gap-4 items-end">
                        <div class="flex-1 min-w-[120px]">
                            <label for="add_due_amount" class="block text-xs text-gray-500 mb-1">Amount (BDT)</label>
                            <input type="number" name="add_due_amount" id="add_due_amount" value="{{ old('add_due_amount') }}" step="0.01" min="0"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                placeholder="0.00">
                        </div>
                        <div class="flex-1 min-w-[180px]">
                            <label for="add_due_note" class="block text-xs text-gray-500 mb-1">Note (optional)</label>
                            <input type="text" name="add_due_note" id="add_due_note" value="{{ old('add_due_note') }}"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                placeholder="e.g. Credit sale, Order #123">
                        </div>
                    </div>
                    @error('add_due_amount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Additional Information Card -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                <div class="w-12 h-12 bg-gradient-to-r from-gray-500 to-gray-600 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-sticky-note text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Additional Information</h2>
                    <p class="text-sm text-gray-600">Notes and status</p>
                </div>
            </div>
            
            <div class="space-y-6">
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-comment-alt mr-1 text-gray-400"></i>Notes
                    </label>
                    <textarea name="notes" id="notes" rows="4"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm smooth-transition @error('notes') border-red-500 @enderror"
                        placeholder="Enter any additional notes about this customer...">{{ old('notes', $customer->notes) }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $customer->is_active) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-700">
                            <i class="fas fa-check-circle mr-1 text-green-500"></i> Active
                        </span>
                    </label>
                </div>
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
                    <a href="{{ route('customers.show', $customer->id) }}" 
                       class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                        <i class="fas fa-times mr-2"></i> Cancel
                    </a>
                    <button type="submit" 
                            class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 smooth-transition transform hover:scale-[1.02] shadow-md">
                        <i class="fas fa-save mr-2"></i> Update Customer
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
