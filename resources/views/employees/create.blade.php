@extends('layouts.app')

@section('title', 'Create Employee')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Create Employee</h1>
            <p class="text-sm text-gray-500 mt-1">Add a new employee to your system</p>
        </div>
        <a href="{{ route('employees.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Employees
        </a>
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

    <form action="{{ route('employees.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        
        <!-- Basic Information -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-orange-400 to-orange-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Basic Information</h2>
                    <p class="text-sm text-gray-500">Employee ID, name, and contact details</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="employee_id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-id-card mr-1 text-gray-400"></i>Employee ID <span class="text-xs font-normal text-gray-400">(Optional - auto-generated if empty)</span>
                    </label>
                    <input type="text" name="employee_id" id="employee_id" value="{{ old('employee_id') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition font-mono @error('employee_id') border-red-500 @enderror"
                        placeholder="e.g., EMP-{{ date('Ymd') }}-XXXX">
                    @error('employee_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-1 text-gray-400"></i>First Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="first_name" id="first_name" value="{{ old('first_name') }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('first_name') border-red-500 @enderror"
                        placeholder="Enter first name">
                    @error('first_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-1 text-gray-400"></i>Last Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="last_name" id="last_name" value="{{ old('last_name') }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('last_name') border-red-500 @enderror"
                        placeholder="Enter last name">
                    @error('last_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-1 text-gray-400"></i>Email
                    </label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('email') border-red-500 @enderror"
                        placeholder="employee@example.com">
                    @error('email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-phone mr-1 text-gray-400"></i>Phone
                    </label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('phone') border-red-500 @enderror"
                        placeholder="+8801234567890">
                    @error('phone')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="birth_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar mr-1 text-gray-400"></i>Date of Birth
                    </label>
                    <input type="date" name="birth_date" id="birth_date" value="{{ old('birth_date') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('birth_date') border-red-500 @enderror">
                    @error('birth_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="gender" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-venus-mars mr-1 text-gray-400"></i>Gender
                    </label>
                    <select name="gender" id="gender"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('gender') border-red-500 @enderror">
                        <option value="">Select Gender</option>
                        <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>Female</option>
                        <option value="other" {{ old('gender') == 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('gender')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="photo" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-image mr-1 text-gray-400"></i>Photo
                    </label>
                    <input type="file" name="photo" id="photo" accept="image/*"
                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 smooth-transition @error('photo') border-red-500 @enderror">
                    <p class="mt-1 text-xs text-gray-500">Upload employee photo (optional, max 2MB)</p>
                    @error('photo')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Employment Details -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-blue-400 to-blue-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-briefcase text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Employment Details</h2>
                    <p class="text-sm text-gray-500">Position, department, and employment information</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="position" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user-tie mr-1 text-gray-400"></i>Position / Role
                    </label>
                    <div class="flex gap-2">
                        <input type="text" name="position" id="position" value="{{ old('position') }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('position') border-red-500 @enderror"
                            placeholder="e.g., Sales Manager, Cashier">
                        @if(isset($roles) && $roles->count() > 0)
                            <select id="role_position_picker" onchange="document.getElementById('position').value = this.options[this.selectedIndex].text.trim(); if(document.getElementById('user_role_id')) document.getElementById('user_role_id').value = this.value;"
                                class="rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-xs text-gray-600 bg-gray-50 max-w-[140px]">
                                <option value="">Pick Role...</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-gray-500">You can type a custom title or choose an existing Role to auto-populate.</p>
                    @error('position')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="department" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-building mr-1 text-gray-400"></i>Department
                    </label>
                    <input type="text" name="department" id="department" value="{{ old('department') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('department') border-red-500 @enderror"
                        placeholder="e.g., Sales, IT, HR">
                    @error('department')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="hire_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-check mr-1 text-gray-400"></i>Hire Date
                    </label>
                    <input type="date" name="hire_date" id="hire_date" value="{{ old('hire_date') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('hire_date') border-red-500 @enderror">
                    @error('hire_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="employment_type" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-clock mr-1 text-gray-400"></i>Employment Type <span class="text-red-500">*</span>
                    </label>
                    <select name="employment_type" id="employment_type" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('employment_type') border-red-500 @enderror">
                        @foreach(\App\Modules\Hr\Models\Employee::getEmploymentTypes() as $key => $label)
                            <option value="{{ $key }}" {{ old('employment_type', 'full-time') == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('employment_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="salary" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i>Salary (BDT)
                    </label>
                    <input type="number" step="0.01" name="salary" id="salary" value="{{ old('salary') }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('salary') border-red-500 @enderror"
                        placeholder="0.00">
                    @error('salary')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-info-circle mr-1 text-gray-400"></i>Status <span class="text-red-500">*</span>
                    </label>
                    <select name="status" id="status" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('status') border-red-500 @enderror">
                        @foreach(\App\Modules\Hr\Models\Employee::getStatuses() as $key => $label)
                            <option value="{{ $key }}" {{ old('status', 'active') == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Address Information -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-green-400 to-green-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-map-marker-alt text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Address Information</h2>
                    <p class="text-sm text-gray-500">Contact address and location</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="address" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-map-marked-alt mr-1 text-gray-400"></i>Address
                    </label>
                    <textarea name="address" id="address" rows="2"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('address') border-red-500 @enderror"
                        placeholder="Enter full address">{{ old('address') }}</textarea>
                    @error('address')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="city" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-city mr-1 text-gray-400"></i>City
                    </label>
                    <input type="text" name="city" id="city" value="{{ old('city') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('city') border-red-500 @enderror"
                        placeholder="City name">
                    @error('city')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="state" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-map mr-1 text-gray-400"></i>State/Province
                    </label>
                    <input type="text" name="state" id="state" value="{{ old('state') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('state') border-red-500 @enderror"
                        placeholder="State/Province">
                    @error('state')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="zip_code" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-mail-bulk mr-1 text-gray-400"></i>Zip Code
                    </label>
                    <input type="text" name="zip_code" id="zip_code" value="{{ old('zip_code') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('zip_code') border-red-500 @enderror"
                        placeholder="Zip/Postal code">
                    @error('zip_code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="country" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-globe mr-1 text-gray-400"></i>Country
                    </label>
                    <input type="text" name="country" id="country" value="{{ old('country') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('country') border-red-500 @enderror"
                        placeholder="Country name">
                    @error('country')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Emergency Contact -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-purple-400 to-purple-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-phone-alt text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Emergency Contact</h2>
                    <p class="text-sm text-gray-500">Emergency contact information</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="emergency_contact_name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-1 text-gray-400"></i>Contact Name
                    </label>
                    <input type="text" name="emergency_contact_name" id="emergency_contact_name" value="{{ old('emergency_contact_name') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('emergency_contact_name') border-red-500 @enderror"
                        placeholder="Contact person name">
                    @error('emergency_contact_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="emergency_contact_phone" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-phone mr-1 text-gray-400"></i>Contact Phone
                    </label>
                    <input type="text" name="emergency_contact_phone" id="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('emergency_contact_phone') border-red-500 @enderror"
                        placeholder="+8801234567890">
                    @error('emergency_contact_phone')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="emergency_contact_relationship" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-users mr-1 text-gray-400"></i>Relationship
                    </label>
                    <input type="text" name="emergency_contact_relationship" id="emergency_contact_relationship" value="{{ old('emergency_contact_relationship') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('emergency_contact_relationship') border-red-500 @enderror"
                        placeholder="e.g., Spouse, Parent, Sibling">
                    @error('emergency_contact_relationship')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Additional Information -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-indigo-400 to-indigo-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-sticky-note text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Additional Information</h2>
                    <p class="text-sm text-gray-500">Notes and termination details</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="termination_date" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-times mr-1 text-gray-400"></i>Termination Date
                    </label>
                    <input type="date" name="termination_date" id="termination_date" value="{{ old('termination_date') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('termination_date') border-red-500 @enderror">
                    @error('termination_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="termination_reason" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-comment-alt mr-1 text-gray-400"></i>Termination Reason
                    </label>
                    <input type="text" name="termination_reason" id="termination_reason" value="{{ old('termination_reason') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('termination_reason') border-red-500 @enderror"
                        placeholder="Reason for termination">
                    @error('termination_reason')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-sticky-note mr-1 text-gray-400"></i>Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('notes') border-red-500 @enderror"
                        placeholder="Additional notes (optional)">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- System User & Login Access -->
        <div class="bg-white rounded-xl shadow-lg p-6 card-hover smooth-transition border-2 border-orange-100" 
             x-data="{ 
                accountMode: '{{ old('create_user') == '1' ? 'new' : (old('user_id') ? 'existing' : 'none') }}'
             }">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-amber-500 rounded-lg flex items-center justify-center text-white shadow-sm">
                        <i class="fas fa-user-shield text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">System User & Login Access</h2>
                        <p class="text-sm text-gray-500">Associate an ERP login user account with this employee</p>
                    </div>
                </div>

                <!-- Account Mode Selector -->
                <div class="inline-flex rounded-lg bg-gray-100 p-1">
                    <button type="button" @click="accountMode = 'none'" :class="accountMode === 'none' ? 'bg-white shadow-xs text-gray-900 font-semibold' : 'text-gray-600 hover:text-gray-900'" class="px-3 py-1.5 text-xs rounded-md transition-all">
                        No Login
                    </button>
                    <button type="button" @click="accountMode = 'existing'" :class="accountMode === 'existing' ? 'bg-white shadow-xs text-orange-600 font-semibold' : 'text-gray-600 hover:text-gray-900'" class="px-3 py-1.5 text-xs rounded-md transition-all">
                        Link Existing User
                    </button>
                    <button type="button" @click="accountMode = 'new'" :class="accountMode === 'new' ? 'bg-white shadow-xs text-orange-600 font-semibold' : 'text-gray-600 hover:text-gray-900'" class="px-3 py-1.5 text-xs rounded-md transition-all">
                        Create New User
                    </button>
                </div>
            </div>

            <!-- Hidden Input driving create_user flag -->
            <input type="hidden" name="create_user" :value="accountMode === 'new' ? '1' : '0'">

            <!-- 1. Link Existing User Section -->
            <div x-show="accountMode === 'existing'" class="pt-4 border-t border-gray-100 space-y-4" style="{{ old('user_id') ? '' : 'display: none;' }}">
                <div class="bg-amber-50 border-l-4 border-amber-400 p-3 rounded text-xs text-amber-800 flex items-center">
                    <i class="fas fa-link mr-2 text-base"></i>
                    <span>Select an existing system user to link with this employee profile.</span>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="user_id" class="block text-xs font-medium text-gray-700 mb-1">
                            Existing User Account <span class="text-red-500">*</span>
                        </label>
                        <select name="user_id" id="user_id" :disabled="accountMode !== 'existing'"
                            onchange="const opt = this.options[this.selectedIndex]; if(opt.value && !document.getElementById('email').value) { document.getElementById('email').value = opt.getAttribute('data-email') || ''; }"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="">Select User...</option>
                            @if(isset($users))
                                @foreach($users as $existingUser)
                                    <option value="{{ $existingUser->id }}" data-email="{{ $existingUser->email }}" {{ old('user_id') == $existingUser->id ? 'selected' : '' }}>
                                        {{ $existingUser->name }} ({{ $existingUser->email }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        @error('user_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="existing_user_role_id" class="block text-xs font-medium text-gray-700 mb-1">
                            Assign Additional Role (Optional)
                        </label>
                        <select name="role_id" id="existing_user_role_id" :disabled="accountMode !== 'existing'"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="">Retain Current Roles (or select new)</option>
                            @if(isset($roles))
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>
            </div>

            <!-- 2. Create New User Section -->
            <div x-show="accountMode === 'new'" class="pt-4 border-t border-gray-100 space-y-4" style="{{ old('create_user') == '1' ? '' : 'display: none;' }}">
                <div class="bg-blue-50 border-l-4 border-blue-400 p-3 rounded text-xs text-blue-700 flex items-center">
                    <i class="fas fa-info-circle mr-2 text-base"></i>
                    <span>The user will log in using the Employee Email entered in Basic Information.</span>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="user_password" class="block text-xs font-medium text-gray-700 mb-1">
                            Login Password <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="user_password" id="user_password" :disabled="accountMode !== 'new'"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                            placeholder="Min 8 characters">
                        @error('user_password')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="user_password_confirmation" class="block text-xs font-medium text-gray-700 mb-1">
                            Confirm Password <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="user_password_confirmation" id="user_password_confirmation" :disabled="accountMode !== 'new'"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                            placeholder="Retype password">
                    </div>
                    <div>
                        <label for="user_role_id" class="block text-xs font-medium text-gray-700 mb-1">
                            Assigned System Role
                        </label>
                        <select name="role_id" id="user_role_id" :disabled="accountMode !== 'new'" onchange="if(this.selectedIndex > 0 && !document.getElementById('position').value) { document.getElementById('position').value = this.options[this.selectedIndex].text.trim(); }"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="">Select Role (or match position)</option>
                            @if(isset($roles))
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <p class="mt-0.5 text-[11px] text-gray-500">Automatically syncs with employment position.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('employees.index') }}" 
               class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
            <button type="submit" 
                    class="inline-flex items-center px-6 py-3 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition transform hover:scale-[1.02]">
                <i class="fas fa-save mr-2"></i> Create Employee
            </button>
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

