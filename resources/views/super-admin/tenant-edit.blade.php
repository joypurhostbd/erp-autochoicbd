@extends('layouts.super-admin')

@section('title', 'Edit Tenant')
@section('subtitle', $tenant->id)

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-building text-3xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold">Edit Tenant</h1>
                    <p class="text-orange-100 mt-1">Tenant ID: <span class="font-mono font-semibold">{{ $tenant->id }}</span></p>
                </div>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" 
                   class="inline-flex items-center space-x-2 px-4 py-2 bg-white bg-opacity-20 hover:bg-opacity-30 rounded-lg text-sm font-medium backdrop-blur-sm transition-all">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Details</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Status Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 {{ $tenant->is_active && !$tenant->is_suspended ? 'border-green-500' : 'border-red-500' }}">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600 uppercase">Status</p>
                    <p class="text-lg font-bold text-gray-900 mt-1">
                        @if($tenant->is_suspended)
                            <span class="text-red-600">Suspended</span>
                        @elseif($tenant->is_active)
                            <span class="text-green-600">Active</span>
                        @else
                            <span class="text-gray-600">Inactive</span>
                        @endif
                    </p>
                </div>
                <div class="w-12 h-12 {{ $tenant->is_active && !$tenant->is_suspended ? 'bg-green-100' : 'bg-red-100' }} rounded-lg flex items-center justify-center">
                    <i class="fas fa-{{ $tenant->is_active && !$tenant->is_suspended ? 'check-circle' : 'ban' }} text-{{ $tenant->is_active && !$tenant->is_suspended ? 'green' : 'red' }}-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600 uppercase">Plan</p>
                    <p class="text-lg font-bold text-gray-900 mt-1">
                        @if($tenant->plan !== null && $tenant->plan !== '')
                            @php
                                $currentPlan = $plans->firstWhere('slug', $tenant->plan);
                            @endphp
                            {{ $currentPlan ? $currentPlan->name : ucfirst($tenant->plan) }}
                        @else
                            <span class="text-gray-400">No Plan</span>
                        @endif
                    </p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-tag text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600 uppercase">Domains</p>
                    <p class="text-lg font-bold text-gray-900 mt-1">{{ $tenant->domains->count() }}</p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-globe text-purple-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-indigo-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-600 uppercase">Created</p>
                    <p class="text-lg font-bold text-gray-900 mt-1">{{ $tenant->created_at->format('M Y') }}</p>
                </div>
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-calendar text-indigo-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 p-4 rounded-lg shadow-lg">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-3 text-xl"></i>
                    <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="text-green-600 hover:text-green-800">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 p-4 rounded-lg shadow-lg">
            <div class="flex items-start justify-between">
                <div class="flex items-start flex-1">
                    <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3 text-xl"></i>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-red-800 mb-2">Please correct the following errors:</p>
                        <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="text-red-600 hover:text-red-800 ml-3">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('super-admin.tenants.update', $tenant->id) }}" class="space-y-6" id="tenantEditForm">
        @csrf
        @method('PUT')

        <!-- Basic Information -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-blue-400 to-blue-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-info-circle text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Basic Information</h2>
                    <p class="text-sm text-gray-500">Update tenant settings and configuration</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div>
                    <label for="plan" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Subscription Plan <span class="text-red-500">*</span>
                    </label>
                    <select name="plan" id="plan" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('plan') border-red-500 @enderror">
                        <option value="">No Plan</option>
                        @foreach($plans as $planOption)
                            <option value="{{ $planOption->slug }}" {{ old('plan', $tenant->plan) == $planOption->slug ? 'selected' : '' }}>
                                {{ $planOption->name }} 
                                @if($planOption->price > 0)
                                    - ${{ number_format($planOption->price, 2) }}/{{ $planOption->billing_period }}
                                @else
                                    (Free)
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('plan')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @if($tenant->plan !== null && $tenant->plan !== '')
                        @php
                            $currentPlan = $plans->firstWhere('slug', $tenant->plan);
                        @endphp
                        @if($currentPlan)
                            <div class="mt-2 p-3 bg-blue-50 rounded-lg border border-blue-200">
                                <p class="text-xs font-medium text-blue-900 mb-2">
                                    <i class="fas fa-info-circle mr-1"></i>Plan Information
                                </p>
                                <div class="space-y-1 text-xs text-blue-700">
                                    <p><strong>Modules:</strong> {{ $currentPlan->modules->count() }} included</p>
                                    @if($currentPlan->price > 0)
                                        <p><strong>Price:</strong> ${{ number_format($currentPlan->price, 2) }}/{{ $currentPlan->billing_period }}</p>
                                    @else
                                        <p><strong>Price:</strong> Free</p>
                                    @endif
                                    @if($currentPlan->trial_days > 0)
                                        <p><strong>Trial:</strong> {{ $currentPlan->trial_days }} days</p>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endif
                </div>

                <div>
                    <label for="contact_email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-1 text-gray-400"></i>Contact Email
                    </label>
                    <input type="email" name="contact_email" id="contact_email" 
                        value="{{ old('contact_email', $tenant->contact_email) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('contact_email') border-red-500 @enderror"
                        placeholder="contact@example.com">
                    @error('contact_email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="contact_phone" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-phone mr-1 text-gray-400"></i>Contact Phone
                    </label>
                    <input type="text" name="contact_phone" id="contact_phone" 
                        value="{{ old('contact_phone', $tenant->contact_phone) }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('contact_phone') border-red-500 @enderror"
                        placeholder="+1 (555) 123-4567">
                    @error('contact_phone')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="trial_ends_at" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-clock mr-1 text-gray-400"></i>Trial Ends At
                    </label>
                    <input type="datetime-local" name="trial_ends_at" id="trial_ends_at" 
                        value="{{ old('trial_ends_at', $tenant->trial_ends_at ? $tenant->trial_ends_at->format('Y-m-d\TH:i') : '') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('trial_ends_at') border-red-500 @enderror">
                    @error('trial_ends_at')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @if($tenant->trial_ends_at)
                        <p class="mt-1 text-xs text-gray-500">
                            @if($tenant->trial_ends_at->isFuture())
                                <span class="text-green-600"><i class="fas fa-check-circle mr-1"></i>Trial active until {{ $tenant->trial_ends_at->format('M d, Y') }}</span>
                            @else
                                <span class="text-red-600"><i class="fas fa-times-circle mr-1"></i>Trial expired on {{ $tenant->trial_ends_at->format('M d, Y') }}</span>
                            @endif
                        </p>
                    @endif
                </div>

                <div>
                    <label for="subscription_ends_at" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>Subscription Ends At
                    </label>
                    <input type="datetime-local" name="subscription_ends_at" id="subscription_ends_at" 
                        value="{{ old('subscription_ends_at', $tenant->subscription_ends_at ? $tenant->subscription_ends_at->format('Y-m-d\TH:i') : '') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('subscription_ends_at') border-red-500 @enderror">
                    @error('subscription_ends_at')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @if($tenant->subscription_ends_at)
                        <p class="mt-1 text-xs text-gray-500">
                            @if($tenant->subscription_ends_at->isFuture())
                                <span class="text-green-600"><i class="fas fa-check-circle mr-1"></i>Active until {{ $tenant->subscription_ends_at->format('M d, Y') }}</span>
                            @else
                                <span class="text-red-600"><i class="fas fa-times-circle mr-1"></i>Expired on {{ $tenant->subscription_ends_at->format('M d, Y') }}</span>
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            <!-- Status Checkboxes -->
            <div class="mt-6 space-y-4">
                <div class="flex items-center p-4 {{ $tenant->is_active ? 'bg-green-50 border-green-200' : 'bg-gray-50 border-gray-200' }} rounded-lg border-2 hover:shadow-md smooth-transition">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $tenant->is_active) ? 'checked' : '' }}
                        class="h-5 w-5 text-green-600 focus:ring-green-500 border-gray-300 rounded smooth-transition">
                    <label for="is_active" class="ml-3 flex-1 cursor-pointer">
                        <div class="flex items-center">
                            <span class="block text-sm font-semibold text-gray-900">Active</span>
                            @if($tenant->is_active)
                                <span class="ml-2 px-2 py-0.5 bg-green-100 text-green-700 text-xs font-bold rounded">Enabled</span>
                            @else
                                <span class="ml-2 px-2 py-0.5 bg-gray-100 text-gray-700 text-xs font-bold rounded">Disabled</span>
                            @endif
                        </div>
                        <span class="block text-xs text-gray-500 mt-1">Tenant can access the system</span>
                    </label>
                    <i class="fas fa-{{ $tenant->is_active ? 'check-circle' : 'times-circle' }} text-{{ $tenant->is_active ? 'green' : 'gray' }}-500 text-xl"></i>
                </div>

                <div class="flex items-center p-4 {{ $tenant->is_suspended ? 'bg-red-50 border-red-200' : 'bg-gray-50 border-gray-200' }} rounded-lg border-2 hover:shadow-md smooth-transition">
                    <input type="checkbox" name="is_suspended" id="is_suspended" value="1" {{ old('is_suspended', $tenant->is_suspended) ? 'checked' : '' }}
                        class="h-5 w-5 text-red-600 focus:ring-red-500 border-gray-300 rounded smooth-transition">
                    <label for="is_suspended" class="ml-3 flex-1 cursor-pointer">
                        <div class="flex items-center">
                            <span class="block text-sm font-semibold text-gray-900">Suspended</span>
                            @if($tenant->is_suspended)
                                <span class="ml-2 px-2 py-0.5 bg-red-100 text-red-700 text-xs font-bold rounded">Suspended</span>
                            @else
                                <span class="ml-2 px-2 py-0.5 bg-gray-100 text-gray-700 text-xs font-bold rounded">Not Suspended</span>
                            @endif
                        </div>
                        <span class="block text-xs text-gray-500 mt-1">Block access to the system</span>
                    </label>
                    <i class="fas fa-{{ $tenant->is_suspended ? 'ban' : 'check-circle' }} text-{{ $tenant->is_suspended ? 'red' : 'gray' }}-500 text-xl"></i>
                </div>
            </div>

            <div class="mt-6">
                <label for="suspension_reason" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-exclamation-triangle mr-1 text-gray-400"></i>Suspension Reason
                </label>
                <textarea name="suspension_reason" id="suspension_reason" rows="3"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('suspension_reason') border-red-500 @enderror"
                    placeholder="Enter reason for suspension (if applicable)">{{ old('suspension_reason', $tenant->suspension_reason) }}</textarea>
                @error('suspension_reason')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-500">
                    <i class="fas fa-info-circle mr-1"></i>This field is only required if the tenant is suspended.
                </p>
            </div>

            <div class="mt-6">
                <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-sticky-note mr-1 text-gray-400"></i>Notes
                </label>
                <textarea name="notes" id="notes" rows="4"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('notes') border-red-500 @enderror"
                    placeholder="Add any additional notes about this tenant...">{{ old('notes', $tenant->notes) }}</textarea>
                @error('notes')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Admin Profile Management -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-green-400 to-green-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user-shield text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Admin Profile</h2>
                    <p class="text-sm text-gray-500">Manage tenant admin user account</p>
                </div>
            </div>
            
            @if($adminUser)
                <div class="mb-6 p-4 bg-gradient-to-r from-green-50 to-blue-50 rounded-lg border border-green-200">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 bg-gradient-to-r from-green-400 to-green-500 rounded-full flex items-center justify-center text-white font-semibold text-lg">
                            {{ strtoupper(substr($adminUser->name ?? 'A', 0, 1)) }}
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-gray-900">{{ $adminUser->name ?? 'Admin User' }}</p>
                            <p class="text-xs text-gray-600">{{ $adminUser->email ?? 'N/A' }}</p>
                        </div>
                        <div class="text-xs text-gray-400 bg-white px-3 py-1 rounded-full border border-gray-200">
                            <i class="fas fa-info-circle mr-1"></i>Current Profile
                        </div>
                    </div>
                </div>
            @else
                <div class="mb-6 p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg">
                    <div class="flex items-start">
                        <i class="fas fa-exclamation-triangle text-yellow-500 mt-0.5 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-yellow-900">Admin User Not Found</p>
                            <p class="text-xs text-yellow-700 mt-1">Admin user might not exist in tenant database. You can create or update it below.</p>
                        </div>
                    </div>
                </div>
            @endif
            
            @error('admin_profile')
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                    <div class="flex items-start">
                        <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-red-900">Update Error</p>
                            <p class="text-xs text-red-700 mt-1">{{ $message }}</p>
                        </div>
                    </div>
                </div>
            @enderror
            
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div>
                    <label for="admin_name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-1 text-gray-400"></i>Admin Name
                    </label>
                    @php
                        $currentName = old('admin_name', $adminUser->name ?? ($tenant->data['admin_name'] ?? ''));
                    @endphp
                    @if($currentName)
                        <div class="mb-2 px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs text-gray-600">
                            <span class="font-medium text-gray-500">Current:</span> <span class="font-semibold text-gray-900">{{ $currentName }}</span>
                        </div>
                    @endif
                    <input type="text" name="admin_name" id="admin_name" 
                        value="{{ $currentName }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('admin_name') border-red-500 @enderror"
                        placeholder="Enter admin name">
                    @error('admin_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-1 text-gray-400"></i>Admin Email
                    </label>
                    @php
                        $currentEmail = old('admin_email', $adminUser->email ?? ($tenant->data['admin_email'] ?? ''));
                    @endphp
                    @if($currentEmail)
                        <div class="mb-2 px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs text-gray-600">
                            <span class="font-medium text-gray-500">Current:</span> <span class="font-semibold text-gray-900">{{ $currentEmail }}</span>
                        </div>
                    @endif
                    <input type="email" name="admin_email" id="admin_email" 
                        value="{{ $currentEmail }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('admin_email') border-red-500 @enderror"
                        placeholder="admin@example.com">
                    @error('admin_email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-1 text-gray-400"></i>New Password
                    </label>
                    <div class="mb-2 px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs text-gray-600">
                        <span class="font-medium text-gray-500">Current Password:</span> <span class="font-semibold text-gray-900">••••••••</span> <span class="text-gray-400">(hidden for security)</span>
                    </div>
                    <input type="password" name="admin_password" id="admin_password" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('admin_password') border-red-500 @enderror"
                        placeholder="Enter new password (optional)"
                        autocomplete="new-password">
                    <p class="mt-2 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>Optional. Leave blank to keep current password. If provided, minimum 8 characters required.
                    </p>
                    @error('admin_password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-1 text-gray-400"></i>Confirm New Password
                    </label>
                    <input type="password" name="admin_password_confirmation" id="admin_password_confirmation" 
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('admin_password_confirmation') border-red-500 @enderror"
                        placeholder="Confirm new password (if password provided)"
                        autocomplete="new-password">
                    @error('admin_password_confirmation')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            <div class="mt-4 p-4 bg-blue-50 border-l-4 border-blue-500 rounded-lg">
                <div class="flex">
                    <i class="fas fa-info-circle text-blue-500 mt-0.5 mr-3"></i>
                    <div class="text-sm text-blue-800">
                        <p class="font-medium mb-1">Profile Update Information</p>
                        <ul class="list-disc list-inside space-y-1 text-xs">
                            <li>Only fill the fields you want to update</li>
                            <li>Leave password fields blank to keep the current password</li>
                            <li>Changes will be applied to the tenant admin user account</li>
                        </ul>
                    </div>
                </div>
        <!-- Dedicated / Custom Database Configuration -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-emerald-400 to-emerald-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-database text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Database Connection Configuration</h2>
                    <p class="text-sm text-gray-500">Configure PostgreSQL host, credentials, and custom database settings for this tenant</p>
                </div>
            </div>

            <!-- Custom DB Toggle Checkbox -->
            <div class="mb-6 p-4 rounded-xl border border-gray-200 bg-gray-50/50">
                <div class="flex items-start space-x-3">
                    <div class="flex items-center h-5">
                        <input type="checkbox" name="use_custom_db" id="use_custom_db" value="1"
                            {{ old('use_custom_db', $tenant->use_custom_db || $tenant->getAttribute('tenancy_db_host')) ? 'checked' : '' }}
                            onchange="toggleCustomDbFields()"
                            class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                    </div>
                    <label for="use_custom_db" class="cursor-pointer">
                        <span class="block text-sm font-semibold text-gray-900">Use Dedicated / Custom Database Host</span>
                        <span class="block text-xs text-gray-500">By default, tenants share the central PostgreSQL database server. Enable this to specify a custom host, port, credentials, or remote database server.</span>
                    </label>
                </div>
            </div>

            <!-- Custom DB Form Fields Container -->
            <div id="customDbFieldsContainer" class="{{ old('use_custom_db', $tenant->use_custom_db || $tenant->getAttribute('tenancy_db_host')) ? '' : 'hidden' }} space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="db_host" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-server mr-1 text-gray-400"></i>DB Host
                        </label>
                        <input type="text" name="db_host" id="db_host" 
                            value="{{ old('db_host', $tenant->getAttribute('tenancy_db_host') ?? '127.0.0.1') }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_host') border-red-500 @enderror"
                            placeholder="e.g., 127.0.0.1 or 15.235.167.110">
                        <p class="mt-1 text-xs text-gray-500">Database server IP or domain</p>
                    </div>

                    <div>
                        <label for="db_port" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-network-wired mr-1 text-gray-400"></i>DB Port
                        </label>
                        <input type="number" name="db_port" id="db_port" 
                            value="{{ old('db_port', $tenant->getAttribute('tenancy_db_port') ?? 5432) }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_port') border-red-500 @enderror"
                            placeholder="5432">
                        <p class="mt-1 text-xs text-gray-500">PostgreSQL default: 5432</p>
                    </div>

                    <div>
                        <label for="db_name" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-database mr-1 text-gray-400"></i>DB Name
                        </label>
                        <input type="text" name="db_name" id="db_name" 
                            value="{{ old('db_name', $tenant->getAttribute('tenancy_db_name') ?? $tenant->getDatabaseName()) }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_name') border-red-500 @enderror"
                            placeholder="e.g., tenant_{{ $tenant->id }}">
                        <p class="mt-1 text-xs text-gray-500">Tenant database name</p>
                    </div>

                    <div>
                        <label for="db_username" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user-lock mr-1 text-gray-400"></i>DB Username
                        </label>
                        <input type="text" name="db_username" id="db_username" 
                            value="{{ old('db_username', $tenant->getAttribute('tenancy_db_username') ?? 'postgres') }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_username') border-red-500 @enderror"
                            placeholder="e.g., postgres">
                        <p class="mt-1 text-xs text-gray-500">Database user with access permissions</p>
                    </div>

                    <div>
                        <label for="db_password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-key mr-1 text-gray-400"></i>DB Password
                        </label>
                        <input type="password" name="db_password" id="db_password" 
                            value="{{ old('db_password', $tenant->getAttribute('tenancy_db_password')) }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_password') border-red-500 @enderror"
                            placeholder="Enter new DB password">
                        <p class="mt-1 text-xs text-gray-500">Database authentication password</p>
                    </div>

                    <div class="flex items-end">
                        <button type="button" id="btnTestDbConnection" onclick="testDedicatedDbConnection()"
                            class="w-full inline-flex items-center justify-center space-x-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium smooth-transition shadow-sm">
                            <i class="fas fa-plug mr-1"></i>
                            <span id="btnTestDbText">Test Connection</span>
                            <i id="btnTestDbSpinner" class="fas fa-circle-notch fa-spin hidden ml-2"></i>
                        </button>
                    </div>
                </div>

                <!-- Test Connection Status Box -->
                <div id="dbConnectionStatusBox" class="hidden p-4 rounded-xl text-sm transition-all"></div>
            </div>
        </div>

        <!-- Domain Management -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-indigo-400 to-indigo-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-globe text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Domain Configuration</h2>
                    <p class="text-sm text-gray-500">Manage tenant domains and access URLs</p>
                </div>
            </div>
            
            <div class="mb-6">
                <label for="primary_domain" class="block text-sm font-medium text-gray-700 mb-2">
                    Primary domain
                </label>
                <input type="text" name="primary_domain" id="primary_domain"
                       value="{{ old('primary_domain', $tenant->domains->first()?->domain) }}"
                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                       placeholder="e.g., newdemo.maccpro.com">
                <p class="mt-2 text-xs text-gray-500">Must match the hostname tenants use in the browser. Save to update the domain record.</p>
                @error('primary_domain')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-4">
                @foreach($tenant->domains as $domain)
                    <div class="flex items-center justify-between p-4 bg-gradient-to-r from-indigo-50 to-blue-50 rounded-lg border border-indigo-200 hover:shadow-md smooth-transition">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-r from-indigo-400 to-indigo-500 rounded-lg flex items-center justify-center">
                                <i class="fas fa-link text-white text-sm"></i>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $domain->domain }}</p>
                                <p class="text-xs text-gray-500">Created: {{ $domain->created_at->format('M d, Y H:i') }}</p>
                            </div>
                        </div>
                        <div>
                            <a href="http://{{ $domain->domain }}:8000" target="_blank" 
                               class="inline-flex items-center space-x-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 smooth-transition shadow-sm">
                                <i class="fas fa-external-link-alt"></i>
                                <span>Visit</span>
                            </a>
                        </div>
                    </div>
                @endforeach
                
                @if($tenant->domains->isEmpty())
                    <div class="p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-triangle text-yellow-500 mt-0.5 mr-3"></i>
                            <div>
                                <p class="text-sm font-medium text-yellow-900">No Domains Configured</p>
                                <p class="text-xs text-yellow-700 mt-1">This tenant has no domains. Access to the tenant system may be limited.</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Resource Limits -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-purple-400 to-purple-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chart-bar text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Resource Limits</h2>
                    <p class="text-sm text-gray-500">Leave blank for unlimited. Default limits applied based on plan.</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach([
                    'user_limit' => ['Users Limit', 'fas fa-users', 'blue', 'Maximum number of users'],
                    'product_limit' => ['Products Limit', 'fas fa-box', 'green', 'Maximum number of products'],
                    'outlet_limit' => ['Warehouses Limit', 'fas fa-warehouse', 'orange', 'Maximum number of warehouses'],
                    'order_limit' => ['Monthly Orders', 'fas fa-shopping-cart', 'purple', 'Maximum orders per month'],
                    'storage_limit' => ['Storage (MB)', 'fas fa-hdd', 'gray', 'Storage limit in megabytes'],
                ] as $key => $data)
                    <div>
                        <label for="resource_limits_{{ $key }}" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="{{ $data[1] }} mr-1 text-{{ $data[2] }}-400"></i>{{ $data[0] }}
                        </label>
                        <input type="number" name="resource_limits[{{ $key }}]" id="resource_limits_{{ $key }}" 
                            value="{{ old("resource_limits.{$key}", $resourceLimits[$key] ?? '') }}"
                            min="0" step="1" placeholder="Unlimited"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error("resource_limits.{$key}") border-red-500 @enderror">
                        <p class="mt-1 text-xs text-gray-500">{{ $data[3] }}</p>
                        @error("resource_limits.{$key}")
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>
            
            <div class="mt-6 p-4 bg-purple-50 border-l-4 border-purple-500 rounded-lg">
                <div class="flex">
                    <i class="fas fa-info-circle text-purple-500 mt-0.5 mr-3"></i>
                    <div class="text-sm text-purple-800">
                        <p class="font-medium mb-1">Resource Limits Information</p>
                        <ul class="list-disc list-inside space-y-1 text-xs">
                            <li>Leave fields blank to set unlimited resources</li>
                            <li>Default limits are automatically applied based on the selected plan</li>
                            <li>Custom limits override plan defaults</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-between bg-white rounded-xl shadow-lg p-6 border-t-4 border-orange-500">
            <div class="text-sm text-gray-600">
                <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                <span>Fields marked with <span class="text-red-500">*</span> are required</span>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" 
                   class="inline-flex items-center space-x-2 px-6 py-3 bg-white border-2 border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 hover:border-gray-400 smooth-transition shadow-sm">
                    <i class="fas fa-times"></i>
                    <span>Cancel</span>
                </a>
                <button type="submit" 
                        class="inline-flex items-center space-x-2 px-6 py-3 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg text-sm font-medium hover:from-orange-600 hover:to-orange-700 smooth-transition shadow-lg transform hover:scale-105">
                    <i class="fas fa-save"></i>
                    <span>Update Tenant</span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function toggleCustomDbFields() {
    const isChecked = document.getElementById('use_custom_db').checked;
    const container = document.getElementById('customDbFieldsContainer');
    if (isChecked) {
        container.classList.remove('hidden');
    } else {
        container.classList.add('hidden');
    }
}

function testDedicatedDbConnection() {
    const btn = document.getElementById('btnTestDbConnection');
    const btnText = document.getElementById('btnTestDbText');
    const spinner = document.getElementById('btnTestDbSpinner');
    const statusBox = document.getElementById('dbConnectionStatusBox');

    const dbHost = document.getElementById('db_host').value;
    const dbPort = document.getElementById('db_port').value;
    const dbName = document.getElementById('db_name').value;
    const dbUsername = document.getElementById('db_username').value;
    const dbPassword = document.getElementById('db_password').value;

    btn.disabled = true;
    btnText.textContent = 'Testing...';
    spinner.classList.remove('hidden');
    statusBox.classList.add('hidden');

    fetch("{{ route('super-admin.tenants.test-db-connection') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            db_host: dbHost,
            db_port: dbPort,
            db_name: dbName,
            db_username: dbUsername,
            db_password: dbPassword
        })
    })
    .then(response => response.json())
    .then(data => {
        statusBox.classList.remove('hidden');
        if (data.success) {
            statusBox.className = 'p-4 rounded-xl text-sm bg-emerald-50 border border-emerald-200 text-emerald-800';
            statusBox.innerHTML = '<div class="flex items-center"><i class="fas fa-check-circle text-emerald-500 mr-2 text-lg"></i><span>' + data.message + '</span></div>';
        } else {
            statusBox.className = 'p-4 rounded-xl text-sm bg-red-50 border border-red-200 text-red-800';
            statusBox.innerHTML = '<div class="flex items-center"><i class="fas fa-exclamation-circle text-red-500 mr-2 text-lg"></i><span>' + data.message + '</span></div>';
        }
    })
    .catch(error => {
        statusBox.classList.remove('hidden');
        statusBox.className = 'p-4 rounded-xl text-sm bg-red-50 border border-red-200 text-red-800';
        statusBox.innerHTML = '<div class="flex items-center"><i class="fas fa-exclamation-triangle text-red-500 mr-2 text-lg"></i><span>Failed to test connection: ' + error.message + '</span></div>';
    })
    .finally(() => {
        btn.disabled = false;
        btnText.textContent = 'Test Connection';
        spinner.classList.add('hidden');
    });
}

// Form validation and confirmation
document.getElementById('tenantEditForm').addEventListener('submit', function(e) {
    const password = document.getElementById('admin_password').value;
    const passwordConfirm = document.getElementById('admin_password_confirmation').value;
    
    if (password && password !== passwordConfirm) {
        e.preventDefault();
        alert('Password confirmation does not match. Please try again.');
        return false;
    }
    
    if (password && password.length < 8) {
        e.preventDefault();
        alert('Password must be at least 8 characters long.');
        return false;
    }
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';
    }
});
</script>
@endsection
