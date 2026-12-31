@extends('layouts.super-admin')

@section('title', 'Create Tenant')
@section('subtitle', 'Add a new tenant to the system')

@section('content')
<div class="space-y-6">
    <!-- Back Button -->
    <div>
        <a href="{{ route('super-admin.tenants') }}" class="inline-flex items-center space-x-2 text-sm font-medium text-gray-600 hover:text-gray-900 smooth-transition">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Tenants</span>
        </a>
    </div>

    <form method="POST" action="{{ route('super-admin.tenants.store') }}" class="space-y-6">
        @csrf

        <!-- Basic Information -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-blue-400 to-blue-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-info-circle text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Basic Information</h2>
                    <p class="text-sm text-gray-500">Tenant identification and configuration details</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div>
                    <label for="id" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Tenant ID <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="id" id="id" value="{{ old('id') }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('id') border-red-500 @enderror"
                        placeholder="e.g., client1, shop2">
                    <p class="mt-2 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>Unique identifier (letters, numbers, underscores only). Used in database name.
                    </p>
                    @error('id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="domain" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-globe mr-1 text-gray-400"></i>Domain <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="domain" id="domain" value="{{ old('domain') }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('domain') border-red-500 @enderror"
                        placeholder="e.g., newdemo.maccpro.com or newdemo">
                    <p class="mt-2 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>Use the full hostname (e.g. <code class="bg-gray-100 px-1 rounded text-xs">newdemo.maccpro.com</code>) or just the subdomain slug (<code class="bg-gray-100 px-1 rounded text-xs">newdemo</code>). Do not include <code class="bg-gray-100 px-1 rounded text-xs">https://</code>. DNS must point to this server.
                    </p>
                    @error('domain')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-tag mr-1 text-gray-400"></i>Subscription Plan
                    </label>
                    
                    <!-- Plan Selection Cards -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 mb-4">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="plan" value="" class="peer hidden" onchange="updatePlanDetails()" {{ old('plan') == '' ? 'checked' : '' }}>
                            <div class="border-2 border-gray-200 rounded-lg p-4 hover:border-orange-300 peer-checked:border-orange-500 peer-checked:bg-orange-50 transition-all">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-semibold text-gray-900">No Plan</span>
                                    <i class="fas fa-check-circle text-orange-500 hidden peer-checked:block"></i>
                                </div>
                                <p class="text-xs text-gray-600">Custom limits</p>
                            </div>
                        </label>
                        
                        @foreach($plans as $planModel)
                        <label class="relative cursor-pointer">
                            <input type="radio" name="plan" value="{{ $planModel->slug }}" class="peer hidden" onchange="updatePlanDetails()" {{ old('plan') == $planModel->slug ? 'checked' : '' }}>
                            <div class="border-2 border-gray-200 rounded-lg p-4 hover:border-orange-300 peer-checked:border-orange-500 peer-checked:bg-orange-50 transition-all">
                                <div class="flex items-center justify-between mb-2">
                                    <div>
                                        <span class="font-semibold text-gray-900">{{ $planModel->name }}</span>
                                        @if($planModel->trial_days > 0)
                                        <span class="ml-2 px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded">{{ $planModel->trial_days }}d trial</span>
                                        @endif
                                    </div>
                                    <i class="fas fa-check-circle text-orange-500 hidden peer-checked:block"></i>
                                </div>
                                <div class="text-lg font-bold text-gray-900">
                                    {{ number_format($planModel->price, 2) }} <span class="text-sm font-normal text-gray-600">BDT/{{ $planModel->billing_period }}</span>
                                </div>
                                <p class="text-xs text-gray-600 mt-1">{{ $planModel->modules->count() }} modules included</p>
                            </div>
                        </label>
                        @endforeach
                    </div>
                    
                    <p class="text-xs text-gray-500 mb-4">
                        <i class="fas fa-info-circle mr-1"></i>Select a plan to automatically set resource limits, trial period, and available modules.
                    </p>
                    
                    <!-- Plan Details Preview -->
                    <div id="planDetails" class="p-4 bg-gradient-to-r from-orange-50 to-orange-100 border-2 border-orange-300 rounded-lg hidden">
                        <div class="flex items-start justify-between mb-3">
                            <h4 class="text-sm font-semibold text-orange-900 flex items-center">
                                <i class="fas fa-info-circle mr-2"></i>Selected Plan Details
                            </h4>
                            <button type="button" onclick="document.getElementById('planDetails').classList.add('hidden')" class="text-orange-600 hover:text-orange-800">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div id="planDetailsContent" class="space-y-3 text-sm text-orange-900">
                            <!-- Content will be populated by JavaScript -->
                        </div>
                    </div>
                </div>

                <div>
                    <label for="contact_email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-1 text-gray-400"></i>Contact Email
                    </label>
                    <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>

                <div>
                    <label for="contact_phone" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-phone mr-1 text-gray-400"></i>Contact Phone
                    </label>
                    <input type="text" name="contact_phone" id="contact_phone" value="{{ old('contact_phone') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>

                <div>
                    <label for="trial_ends_at" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-clock mr-1 text-gray-400"></i>Trial Ends At
                    </label>
                    <input type="date" name="trial_ends_at" id="trial_ends_at" value="{{ old('trial_ends_at') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>

                <div>
                    <label for="subscription_ends_at" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i>Subscription Ends At
                    </label>
                    <input type="date" name="subscription_ends_at" id="subscription_ends_at" value="{{ old('subscription_ends_at') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                </div>
            </div>

            <!-- Status Checkboxes -->
            <div class="mt-6 space-y-4">
                <div class="flex items-center p-4 bg-gray-50 rounded-lg">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                        class="h-5 w-5 text-orange-600 focus:ring-orange-500 border-gray-300 rounded smooth-transition">
                    <label for="is_active" class="ml-3 flex-1">
                        <span class="block text-sm font-medium text-gray-900">Active</span>
                        <span class="block text-xs text-gray-500">Tenant can access the system</span>
                    </label>
                    <i class="fas fa-check-circle text-green-500"></i>
                </div>

                <div class="flex items-center p-4 bg-gray-50 rounded-lg">
                    <input type="checkbox" name="is_suspended" id="is_suspended" value="1" {{ old('is_suspended', false) ? 'checked' : '' }}
                        class="h-5 w-5 text-red-600 focus:ring-red-500 border-gray-300 rounded smooth-transition">
                    <label for="is_suspended" class="ml-3 flex-1">
                        <span class="block text-sm font-medium text-gray-900">Suspended</span>
                        <span class="block text-xs text-gray-500">Block access to the system</span>
                    </label>
                    <i class="fas fa-ban text-red-500"></i>
                </div>
            </div>

            <div class="mt-4">
                <label for="suspension_reason" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-exclamation-triangle mr-1 text-gray-400"></i>Suspension Reason
                </label>
                <input type="text" name="suspension_reason" id="suspension_reason" value="{{ old('suspension_reason') }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition"
                    placeholder="Reason for suspension (if applicable)">
                @error('suspension_reason')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6">
                <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-sticky-note mr-1 text-gray-400"></i>Notes
                </label>
                <textarea name="notes" id="notes" rows="4"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">{{ old('notes') }}</textarea>
            </div>
        </div>

        <!-- Admin Account -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-green-400 to-green-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user-shield text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Admin Account & Owner Assignment</h2>
                    <p class="text-sm text-gray-500">Assign store ownership to an existing customer profile or create a new user</p>
                </div>
            </div>

            <!-- Account Type Selector Radio Buttons -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                <label class="relative cursor-pointer">
                    <input type="radio" name="account_type" value="existing" class="peer hidden" onchange="toggleAccountTypeFields()" {{ old('account_type', 'existing') === 'existing' ? 'checked' : '' }}>
                    <div class="border-2 border-gray-200 rounded-xl p-4 hover:border-orange-300 peer-checked:border-orange-500 peer-checked:bg-orange-50/50 transition-all flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <div>
                            <span class="block font-semibold text-sm text-gray-900">Existing Customer Profile</span>
                            <span class="block text-xs text-gray-500">Attach store to an existing central customer user</span>
                        </div>
                    </div>
                </label>

                <label class="relative cursor-pointer">
                    <input type="radio" name="account_type" value="new" class="peer hidden" onchange="toggleAccountTypeFields()" {{ old('account_type') === 'new' ? 'checked' : '' }}>
                    <div class="border-2 border-gray-200 rounded-xl p-4 hover:border-orange-300 peer-checked:border-orange-500 peer-checked:bg-orange-50/50 transition-all flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-lg bg-green-100 text-green-700 flex items-center justify-center font-bold text-xs">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div>
                            <span class="block font-semibold text-sm text-gray-900">Create New Customer Profile</span>
                            <span class="block text-xs text-gray-500">Register a new central user account for this store</span>
                        </div>
                    </div>
                </label>
            </div>

            <!-- Existing Customer Account Container -->
            <div id="existingAccountContainer" class="mb-6">
                <label for="existing_user_id" class="block text-sm font-semibold text-gray-700 mb-2">
                    <i class="fas fa-user-check mr-1 text-purple-500"></i>Select Existing Customer Account <span class="text-red-500">*</span>
                </label>
                <select name="existing_user_id" id="existing_user_id"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                    <option value="">-- Choose Existing Central User --</option>
                    @foreach($existingUsers ?? [] as $user)
                        <option value="{{ $user->id }}" {{ old('existing_user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }} ({{ $user->email }}) — ID: #{{ $user->id }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-2 text-xs text-gray-500">
                    <i class="fas fa-info-circle mr-1"></i>The new store instance will be linked to this customer account and will instantly show up on the <strong>Tenant Owners</strong> page.
                </p>
                @error('existing_user_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            
            <!-- New Admin Account Credentials Fields -->
            <div id="newAccountContainer" class="grid grid-cols-1 gap-6 lg:grid-cols-2 hidden">
                <div>
                    <label for="admin_name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-1 text-gray-400"></i>Admin Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="admin_name" id="admin_name" value="{{ old('admin_name') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('admin_name') border-red-500 @enderror"
                        placeholder="Enter admin name">
                    @error('admin_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-1 text-gray-400"></i>Admin Email <span class="text-red-500">*</span>
                    </label>
                    <input type="email" name="admin_email" id="admin_email" value="{{ old('admin_email') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('admin_email') border-red-500 @enderror"
                        placeholder="Enter admin email">
                    @error('admin_email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-1 text-gray-400"></i>Admin Password <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="admin_password" id="admin_password"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('admin_password') border-red-500 @enderror"
                        placeholder="Enter password (min 8 characters)"
                        minlength="8">
                    <p class="mt-2 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>Minimum 8 characters required
                    </p>
                    @error('admin_password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-1 text-gray-400"></i>Confirm Password <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="admin_password_confirmation" id="admin_password_confirmation"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('admin_password_confirmation') border-red-500 @enderror"
                        placeholder="Confirm password"
                        minlength="8">
                    @error('admin_password_confirmation')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            <div class="mt-4 p-4 bg-blue-50 border-l-4 border-blue-500 rounded-lg">
                <div class="flex">
                    <i class="fas fa-info-circle text-blue-500 mt-0.5 mr-3"></i>
                    <div class="text-sm text-blue-800">
                        <p class="font-medium mb-1">Store Ownership & Admin Credentials</p>
                        <ul class="list-disc list-inside space-y-1 text-xs">
                            <li>Linking to an existing customer profile associates this new tenant instance directly with their central account.</li>
                            <li>Creating a new admin user registers a central account and sets up immediate login access for the tenant.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dedicated Database Configuration (Optional) -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-emerald-500 to-teal-600 rounded-lg flex items-center justify-center shadow-md">
                    <i class="fas fa-database text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Dedicated Database Configuration <span class="text-xs font-normal text-gray-500">(Optional)</span></h2>
                    <p class="text-sm text-gray-500">Connect this tenant to a dedicated or remote PostgreSQL database server</p>
                </div>
            </div>

            <!-- Enable Dedicated DB Checkbox -->
            <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl mb-6 flex items-center justify-between transition-all">
                <div class="flex items-center space-x-3">
                    <input type="checkbox" name="use_custom_db" id="use_custom_db" value="1" {{ old('use_custom_db') ? 'checked' : '' }}
                        onchange="toggleCustomDbFields()"
                        class="h-5 w-5 text-orange-600 focus:ring-orange-500 border-gray-300 rounded smooth-transition">
                    <label for="use_custom_db" class="cursor-pointer">
                        <span class="block text-sm font-semibold text-gray-900">Use Dedicated / Custom Database</span>
                        <span class="block text-xs text-gray-500">By default, tenants share the central PostgreSQL database server. Enable this to specify a custom host, port, credentials, and database name.</span>
                    </label>
                </div>
            </div>

            <!-- Custom DB Form Fields Container -->
            <div id="customDbFieldsContainer" class="{{ old('use_custom_db') ? '' : 'hidden' }} space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="db_host" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-server mr-1 text-gray-400"></i>DB Host <span class="text-red-500 custom-db-required hidden">*</span>
                        </label>
                        <input type="text" name="db_host" id="db_host" value="{{ old('db_host', '127.0.0.1') }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_host') border-red-500 @enderror"
                            placeholder="e.g., 127.0.0.1 or db.example.com">
                        <p class="mt-1 text-xs text-gray-500">Database server IP or domain</p>
                        @error('db_host')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="db_port" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-network-wired mr-1 text-gray-400"></i>DB Port <span class="text-red-500 custom-db-required hidden">*</span>
                        </label>
                        <input type="number" name="db_port" id="db_port" value="{{ old('db_port', '5432') }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_port') border-red-500 @enderror"
                            placeholder="5432">
                        <p class="mt-1 text-xs text-gray-500">PostgreSQL default: 5432</p>
                        @error('db_port')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="db_name" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-database mr-1 text-gray-400"></i>DB Name <span class="text-red-500 custom-db-required hidden">*</span>
                        </label>
                        <div class="flex space-x-2">
                            <input type="text" name="db_name" id="db_name" value="{{ old('db_name') }}"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_name') border-red-500 @enderror"
                                placeholder="e.g., tenant_client1">
                            <button type="button" onclick="autoFillDbName()" title="Auto-fill from Tenant ID"
                                class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-lg text-xs font-medium smooth-transition whitespace-nowrap">
                                <i class="fas fa-magic"></i>
                            </button>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Custom database name</p>
                        @error('db_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="db_username" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user-lock mr-1 text-gray-400"></i>DB Username <span class="text-red-500 custom-db-required hidden">*</span>
                        </label>
                        <input type="text" name="db_username" id="db_username" value="{{ old('db_username', 'postgres') }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_username') border-red-500 @enderror"
                            placeholder="e.g., postgres or tenant_user">
                        <p class="mt-1 text-xs text-gray-500">Database user with access permissions</p>
                        @error('db_username')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="db_password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-key mr-1 text-gray-400"></i>DB Password
                        </label>
                        <input type="password" name="db_password" id="db_password" value="{{ old('db_password') }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition @error('db_password') border-red-500 @enderror"
                            placeholder="Enter DB password">
                        <p class="mt-1 text-xs text-gray-500">Leave blank if no password required</p>
                        @error('db_password')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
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

        <!-- Resource Limits -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-purple-400 to-purple-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chart-bar text-white"></i>
                </div>
                <div class="flex-1">
                    <h2 class="text-lg font-semibold text-gray-900">Resource Limits</h2>
                    <p class="text-sm text-gray-500">Leave blank for unlimited. Limits are automatically set from selected plan.</p>
                </div>
                <button type="button" onclick="resetToPlanDefaults()" class="px-3 py-1.5 text-xs font-medium text-orange-600 bg-orange-50 rounded-lg hover:bg-orange-100">
                    <i class="fas fa-sync-alt mr-1"></i>Reset to Plan Defaults
                </button>
            </div>
            
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @php
                    $resourceLimits = $resourceLimits ?? [];
                @endphp
                @foreach([
                    'user_limit' => ['Users Limit', 'fas fa-users', 'blue'],
                    'product_limit' => ['Products Limit', 'fas fa-box', 'green'],
                    'outlet_limit' => ['Warehouses Limit', 'fas fa-warehouse', 'orange'],
                    'order_limit' => ['Monthly Orders', 'fas fa-shopping-cart', 'purple'],
                    'storage_limit' => ['Storage (MB)', 'fas fa-hdd', 'gray'],
                ] as $key => $data)
                    <div>
                        <label for="resource_limits_{{ $key }}" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="{{ $data[1] }} mr-1 text-{{ $data[2] }}-400"></i>{{ $data[0] }}
                        </label>
                        <input type="number" name="resource_limits[{{ $key }}]" id="resource_limits_{{ $key }}" 
                            value="{{ old("resource_limits.{$key}", $resourceLimits[$key] ?? '') }}"
                            min="0" placeholder="Unlimited"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm smooth-transition">
                        <p class="mt-1 text-xs text-gray-400" id="plan_limit_{{ $key }}"></p>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Info Box -->
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-l-4 border-blue-500 rounded-lg p-6">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-semibold text-blue-900 mb-2">
                        What happens when you create a tenant?
                    </h3>
                    <ul class="text-sm text-blue-800 space-y-1 list-disc list-inside">
                        <li>A new tenant record is created in the central database</li>
                        <li>A separate database is created for this tenant</li>
                        <li>All migrations are run on the new database</li>
                        <li>The domain is assigned to this tenant</li>
                        <li>An admin user account is created with the provided credentials</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('super-admin.tenants') }}" 
               class="inline-flex items-center space-x-2 px-6 py-3 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 smooth-transition shadow-sm">
                <i class="fas fa-times"></i>
                <span>Cancel</span>
            </a>
            <button type="submit"
                    class="inline-flex items-center space-x-2 px-6 py-3 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg text-sm font-medium hover:from-orange-600 hover:to-orange-700 smooth-transition shadow-lg">
                <i class="fas fa-plus-circle"></i>
                <span>Create Tenant</span>
            </button>
        </div>
    </form>
</div>

<script>
let planData = {};
@foreach($plans as $planModel)
planData['{{ $planModel->slug }}'] = {
    name: '{{ $planModel->name }}',
    price: {{ $planModel->price }},
    billing: '{{ $planModel->billing_period }}',
    trial: {{ $planModel->trial_days }},
    maxUsers: {{ $planModel->max_users ?? 'null' }},
    maxProducts: {{ $planModel->max_products ?? 'null' }},
    maxWarehouses: {{ $planModel->max_warehouses ?? 'null' }},
    maxOrders: {{ $planModel->max_orders_per_month ?? 'null' }},
    storage: {{ $planModel->storage_limit_mb ?? 'null' }},
    modules: {!! json_encode($planModel->modules->pluck('name')->toArray()) !!}
};
@endforeach

function updatePlanDetails() {
    const planRadios = document.querySelectorAll('input[name="plan"]:checked');
    const selectedPlan = planRadios.length > 0 ? planRadios[0].value : '';
    const planDetailsDiv = document.getElementById('planDetails');
    const planDetailsContent = document.getElementById('planDetailsContent');
    
    if (!selectedPlan || !planData[selectedPlan]) {
        planDetailsDiv.classList.add('hidden');
        clearPlanLimits();
        // Clear trial date if no plan selected
        if (!selectedPlan) {
            document.getElementById('trial_ends_at').value = '';
        }
        return;
    }
    
    const plan = planData[selectedPlan];
    planDetailsDiv.classList.remove('hidden');
    
    // Build plan details HTML
    let html = `<div class="grid grid-cols-2 gap-3 text-xs mb-3">`;
    html += `<div class="flex items-center"><i class="fas fa-money-bill-wave mr-2 text-orange-600"></i><strong>Price:</strong> ${plan.price.toFixed(2)} BDT/${plan.billing}</div>`;
    if (plan.trial > 0) {
        html += `<div class="flex items-center"><i class="fas fa-clock mr-2 text-orange-600"></i><strong>Trial:</strong> ${plan.trial} days</div>`;
    }
    html += `<div class="flex items-center"><i class="fas fa-users mr-2 text-orange-600"></i><strong>Max Users:</strong> ${plan.maxUsers ? plan.maxUsers.toLocaleString() : 'Unlimited'}</div>`;
    html += `<div class="flex items-center"><i class="fas fa-box mr-2 text-orange-600"></i><strong>Max Products:</strong> ${plan.maxProducts ? plan.maxProducts.toLocaleString() : 'Unlimited'}</div>`;
    html += `<div class="flex items-center"><i class="fas fa-warehouse mr-2 text-orange-600"></i><strong>Max Warehouses:</strong> ${plan.maxWarehouses ? plan.maxWarehouses.toLocaleString() : 'Unlimited'}</div>`;
    html += `<div class="flex items-center"><i class="fas fa-shopping-cart mr-2 text-orange-600"></i><strong>Max Orders/Month:</strong> ${plan.maxOrders ? plan.maxOrders.toLocaleString() : 'Unlimited'}</div>`;
    if (plan.storage) {
        html += `<div class="flex items-center"><i class="fas fa-hdd mr-2 text-orange-600"></i><strong>Storage:</strong> ${plan.storage.toLocaleString()} MB</div>`;
    }
    html += `</div>`;
    
    if (plan.modules && plan.modules.length > 0) {
        html += `<div class="pt-3 border-t border-orange-300">`;
        html += `<div class="flex items-center mb-2"><i class="fas fa-puzzle-piece mr-2 text-orange-600"></i><strong class="text-xs">Available Modules (${plan.modules.length}):</strong></div>`;
        html += `<div class="flex flex-wrap gap-2">`;
        plan.modules.forEach(module => {
            html += `<span class="px-2 py-1 bg-white border border-orange-200 text-orange-700 rounded text-xs font-medium">${module}</span>`;
        });
        html += `</div></div>`;
    }
    
    planDetailsContent.innerHTML = html;
    
    // Update resource limit fields
    updateResourceLimits(plan);
    
    // Update trial date if not manually set
    if (plan.trial > 0 && !document.getElementById('trial_ends_at').value) {
        const trialDate = new Date();
        trialDate.setDate(trialDate.getDate() + plan.trial);
        document.getElementById('trial_ends_at').value = trialDate.toISOString().split('T')[0];
    }
}

function updateResourceLimits(plan) {
    const limits = {
        'user_limit': plan.maxUsers,
        'product_limit': plan.maxProducts,
        'outlet_limit': plan.maxWarehouses,
        'order_limit': plan.maxOrders,
        'storage_limit': plan.storage
    };
    
    Object.keys(limits).forEach(key => {
        const input = document.getElementById(`resource_limits_${key}`);
        const hint = document.getElementById(`plan_limit_${key}`);
        
        if (limits[key] !== null && limits[key] !== undefined) {
            if (!input.value || input.value === '') {
                input.value = limits[key];
            }
            hint.textContent = `Plan default: ${limits[key].toLocaleString()}`;
            hint.classList.remove('hidden');
        } else {
            hint.textContent = 'Plan default: Unlimited';
            hint.classList.remove('hidden');
        }
    });
}

function clearPlanLimits() {
    ['user_limit', 'product_limit', 'outlet_limit', 'order_limit', 'storage_limit'].forEach(key => {
        const hint = document.getElementById(`plan_limit_${key}`);
        if (hint) {
            hint.textContent = '';
            hint.classList.add('hidden');
        }
    });
}

function resetToPlanDefaults() {
    const planRadios = document.querySelectorAll('input[name="plan"]:checked');
    const selectedPlan = planRadios.length > 0 ? planRadios[0].value : '';
    
    if (!selectedPlan || !planData[selectedPlan]) {
        alert('Please select a plan first');
        return;
    }
    
    const plan = planData[selectedPlan];
    updateResourceLimits(plan);
}

// Dedicated Database Management JS
function toggleCustomDbFields() {
    const useCustomDb = document.getElementById('use_custom_db').checked;
    const container = document.getElementById('customDbFieldsContainer');
    const requiredStars = document.querySelectorAll('.custom-db-required');
    
    if (useCustomDb) {
        container.classList.remove('hidden');
        requiredStars.forEach(star => star.classList.remove('hidden'));
        if (!document.getElementById('db_name').value) {
            autoFillDbName();
        }
    } else {
        container.classList.add('hidden');
        requiredStars.forEach(star => star.classList.add('hidden'));
        document.getElementById('dbConnectionStatusBox').classList.add('hidden');
    }
}

function autoFillDbName() {
    const tenantId = document.getElementById('id').value.trim();
    if (tenantId) {
        const sanitized = tenantId.replace(/[^a-zA-Z0-9_]/g, '_').toLowerCase();
        document.getElementById('db_name').value = 'tenant_' + sanitized;
    }
}

async function testDedicatedDbConnection() {
    const host = document.getElementById('db_host').value.trim();
    const port = document.getElementById('db_port').value.trim();
    const dbName = document.getElementById('db_name').value.trim();
    const username = document.getElementById('db_username').value.trim();
    const password = document.getElementById('db_password').value;
    
    const statusBox = document.getElementById('dbConnectionStatusBox');
    const btnText = document.getElementById('btnTestDbText');
    const spinner = document.getElementById('btnTestDbSpinner');
    const btn = document.getElementById('btnTestDbConnection');
    
    if (!host || !port || !dbName || !username) {
        statusBox.className = 'p-4 rounded-xl text-sm bg-red-50 text-red-800 border border-red-200';
        statusBox.innerHTML = '<i class="fas fa-exclamation-circle mr-2"></i> Please provide DB Host, Port, DB Name and Username before testing.';
        statusBox.classList.remove('hidden');
        return;
    }
    
    // Set Loading State
    btn.disabled = true;
    btn.classList.add('opacity-75', 'cursor-not-allowed');
    btnText.textContent = 'Testing...';
    spinner.classList.remove('hidden');
    statusBox.classList.add('hidden');
    
    try {
        const response = await fetch("{{ route('super-admin.tenants.test-db-connection') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                db_host: host,
                db_port: port,
                db_name: dbName,
                db_username: username,
                db_password: password
            })
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            statusBox.className = 'p-4 rounded-xl text-sm bg-green-50 text-green-800 border border-green-200 flex items-start space-x-3';
            statusBox.innerHTML = `
                <i class="fas fa-check-circle text-green-500 text-lg mt-0.5"></i>
                <div>
                    <strong class="font-semibold">Connection Successful!</strong>
                    <p class="text-xs text-green-700 mt-1">${data.message}</p>
                </div>
            `;
            statusBox.classList.remove('hidden');
        } else {
            statusBox.className = 'p-4 rounded-xl text-sm bg-red-50 text-red-800 border border-red-200 flex items-start space-x-3';
            statusBox.innerHTML = `
                <i class="fas fa-times-circle text-red-500 text-lg mt-0.5"></i>
                <div>
                    <strong class="font-semibold">Connection Failed!</strong>
                    <p class="text-xs text-red-700 mt-1">${data.message || 'Could not connect to database server.'}</p>
                </div>
            `;
            statusBox.classList.remove('hidden');
        }
    } catch (err) {
        statusBox.className = 'p-4 rounded-xl text-sm bg-red-50 text-red-800 border border-red-200 flex items-start space-x-3';
        statusBox.innerHTML = `
            <i class="fas fa-times-circle text-red-500 text-lg mt-0.5"></i>
            <div>
                <strong class="font-semibold">Network / Server Error</strong>
                <p class="text-xs text-red-700 mt-1">${err.message || 'An unexpected error occurred while testing connection.'}</p>
            </div>
        `;
        statusBox.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        btn.classList.remove('opacity-75', 'cursor-not-allowed');
        btnText.textContent = 'Test Connection';
        spinner.classList.add('hidden');
    }
}

function toggleAccountTypeFields() {
    const isExisting = document.querySelector('input[name="account_type"]:checked')?.value === 'existing';
    const existingContainer = document.getElementById('existingAccountContainer');
    const newContainer = document.getElementById('newAccountContainer');
    const adminName = document.getElementById('admin_name');
    const adminEmail = document.getElementById('admin_email');
    const adminPassword = document.getElementById('admin_password');
    const adminPasswordConfirm = document.getElementById('admin_password_confirmation');
    const existingUserId = document.getElementById('existing_user_id');

    if (!existingContainer || !newContainer) return;

    if (isExisting) {
        existingContainer.classList.remove('hidden');
        newContainer.classList.add('hidden');
        if (adminName) adminName.removeAttribute('required');
        if (adminEmail) adminEmail.removeAttribute('required');
        if (adminPassword) adminPassword.removeAttribute('required');
        if (adminPasswordConfirm) adminPasswordConfirm.removeAttribute('required');
        if (existingUserId) existingUserId.setAttribute('required', 'required');
    } else {
        existingContainer.classList.add('hidden');
        newContainer.classList.remove('hidden');
        if (adminName) adminName.setAttribute('required', 'required');
        if (adminEmail) adminEmail.setAttribute('required', 'required');
        if (adminPassword) adminPassword.setAttribute('required', 'required');
        if (adminPasswordConfirm) adminPasswordConfirm.setAttribute('required', 'required');
        if (existingUserId) existingUserId.removeAttribute('required');
    }
}

// Add event listeners to all plan radio buttons
document.addEventListener('DOMContentLoaded', function() {
    toggleAccountTypeFields();

    // Listen for changes on all plan radio buttons
    document.querySelectorAll('input[name="plan"]').forEach(radio => {
        radio.addEventListener('change', updatePlanDetails);
    });
    
    // Initialize if a plan is already selected
    const planRadios = document.querySelectorAll('input[name="plan"]:checked');
    if (planRadios.length > 0 && planRadios[0].value) {
        updatePlanDetails();
    }
    
    // Initialize custom db fields state
    if (document.getElementById('use_custom_db').checked) {
        toggleCustomDbFields();
    }
    
    // Auto populate DB name when typing Tenant ID if custom DB enabled and db_name is empty
    const idInput = document.getElementById('id');
    if (idInput) {
        idInput.addEventListener('blur', function() {
            const dbNameInput = document.getElementById('db_name');
            if (document.getElementById('use_custom_db').checked && dbNameInput && !dbNameInput.value) {
                autoFillDbName();
            }
        });
    }
});
</script>
@endsection
