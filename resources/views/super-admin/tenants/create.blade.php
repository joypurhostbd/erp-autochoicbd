@extends('layouts.super-admin')

@section('title', 'Create Tenant')
@section('subtitle', 'Add a new tenant to the system')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Top Navigation Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
        <nav class="flex items-center space-x-2 text-slate-500 font-medium">
            <a href="{{ route('super-admin.dashboard') }}" class="hover:text-slate-900 transition flex items-center gap-1.5">
                <i class="fas fa-home text-slate-400"></i>
                <span>Super Admin</span>
            </a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('super-admin.tenants') }}" class="hover:text-slate-900 transition">Tenants</a>
            <span class="text-slate-300">/</span>
            <span class="font-semibold text-slate-800 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">Create New Instance</span>
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ route('super-admin.tenants') }}" 
               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg font-medium transition shadow-xs">
                <i class="fas fa-arrow-left text-xs text-slate-400"></i>
                <span>Back to Tenants</span>
            </a>
        </div>
    </div>

    <!-- Page Header Banner (Clean Solid Surface, Zero Gradient) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-start sm:items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-[#0F172A] text-white flex items-center justify-center text-lg font-bold shrink-0 shadow-xs" style="background-color: #0F172A; color: #ffffff;">
                <i class="fas fa-plus"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Provision New Tenant Store</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Configure domain, tenant database, isolated cloud storage, and client ownership.</p>
            </div>
        </div>
        <div class="flex items-center gap-2 self-start md:self-auto">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <i class="fas fa-shield-halved text-[10px]"></i> Enterprise Multi-Tenant Ready
            </span>
        </div>
    </div>

    <form method="POST" action="{{ route('super-admin.tenants.store') }}" class="space-y-6">
        @csrf

        <!-- Basic Information Card -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-slate-100">
                <div class="w-9 h-9 bg-[#0F172A] rounded-lg flex items-center justify-center text-white shrink-0 shadow-xs" style="background-color: #0F172A; color: #ffffff;">
                    <i class="fas fa-info-circle text-sm"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Basic Information &amp; Subscription</h2>
                    <p class="text-xs text-slate-500">Tenant identification, public domain resolution, and service plan</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div>
                    <label for="id" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-tag mr-1 text-slate-400"></i>Tenant ID <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="id" id="id" value="{{ old('id') }}" required
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition @error('id') border-rose-500 @enderror"
                        placeholder="e.g., client1, shop2">
                    <p class="mt-1.5 text-xs text-slate-500">
                        <i class="fas fa-info-circle mr-1 text-slate-400"></i>Unique identifier (letters, numbers, underscores only). Used in database naming.
                    </p>
                    @error('id')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="domain" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-globe mr-1 text-slate-400"></i>Domain / Subdomain <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="domain" id="domain" value="{{ old('domain') }}" required
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition @error('domain') border-rose-500 @enderror"
                        placeholder="e.g., newdemo.maccpro.com or newdemo">
                    <p class="mt-1.5 text-xs text-slate-500">
                        <i class="fas fa-info-circle mr-1 text-slate-400"></i>Hostname (e.g. <code class="bg-slate-100 px-1 rounded text-xs">newdemo.maccpro.com</code>) or slug (<code class="bg-slate-100 px-1 rounded text-xs">newdemo</code>).
                    </p>
                    @error('domain')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="lg:col-span-2">
                    <div class="flex items-center justify-between mb-3">
                        <label class="block text-xs font-bold text-slate-800 uppercase tracking-wider">
                            <i class="fas fa-layer-group mr-1 text-slate-400"></i>Subscription Plan
                        </label>
                        <span class="text-[11px] text-slate-500 font-medium">Select via dropdown or click a card below</span>
                    </div>

                    <!-- Plan Selection Dropdown (Solid Styling, Zero Gradient) -->
                    <div class="mb-4">
                        <label for="plan_select" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-list-check mr-1 text-[#F97316]"></i>Select Subscription Plan
                        </label>
                        <div class="relative">
                            <select id="plan_select" onchange="syncPlanSelectToCards(this.value)"
                                class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-[#F97316] sm:text-sm bg-white text-slate-900 py-2.5 px-3 font-medium">
                                <option value="" {{ old('plan') == '' ? 'selected' : '' }}>
                                    No Plan (Custom Limits &amp; Manual Allocation)
                                </option>
                                @foreach($plans as $planModel)
                                    <option value="{{ $planModel->slug }}" {{ old('plan') == $planModel->slug ? 'selected' : '' }}>
                                        {{ $planModel->name }} — {{ number_format($planModel->price, 2) }} BDT/{{ $planModel->billing_period }} ({{ $planModel->modules->count() }} modules{{ $planModel->trial_days > 0 ? ', ' . $planModel->trial_days . 'd trial' : '' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">
                            <i class="fas fa-info-circle mr-1 text-slate-400"></i>You can select from the dropdown above or choose directly from the visual cards below. Both stay synchronized.
                        </p>
                    </div>
                    
                    <!-- Plan Selection Cards -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 mb-4">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="plan" value="" class="peer hidden" onchange="syncPlanCardsToSelect(this.value)" {{ old('plan') == '' ? 'checked' : '' }}>
                            <div class="border border-slate-200 rounded-xl p-4 hover:border-slate-400 peer-checked:border-[#F97316] peer-checked:bg-orange-50/40 transition-all h-full flex flex-col justify-between shadow-xs">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-bold text-sm text-slate-900">No Plan (Custom Limits)</span>
                                    <i class="fas fa-check-circle text-[#F97316] hidden peer-checked:block"></i>
                                </div>
                                <p class="text-xs text-slate-500">Manual allocation of limits &amp; features</p>
                            </div>
                        </label>
                        
                        @foreach($plans as $planModel)
                        <label class="relative cursor-pointer">
                            <input type="radio" name="plan" value="{{ $planModel->slug }}" class="peer hidden" onchange="syncPlanCardsToSelect(this.value)" {{ old('plan') == $planModel->slug ? 'checked' : '' }}>
                            <div class="border border-slate-200 rounded-xl p-4 hover:border-slate-400 peer-checked:border-[#F97316] peer-checked:bg-orange-50/40 transition-all h-full flex flex-col justify-between shadow-xs">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-sm text-slate-900">{{ $planModel->name }}</span>
                                        @if($planModel->trial_days > 0)
                                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 text-[10px] font-semibold rounded">{{ $planModel->trial_days }}d trial</span>
                                        @endif
                                    </div>
                                    <i class="fas fa-check-circle text-[#F97316] hidden peer-checked:block"></i>
                                </div>
                                <div class="text-base font-extrabold text-slate-900 my-1">
                                    {{ number_format($planModel->price, 2) }} <span class="text-xs font-normal text-slate-500">BDT/{{ $planModel->billing_period }}</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                                    <i class="fas fa-cubes text-slate-400 text-[10px]"></i> {{ $planModel->modules->count() }} modules included
                                </p>
                            </div>
                        </label>
                        @endforeach
                    </div>
                    
                    <p class="text-xs text-slate-500 mb-4">
                        <i class="fas fa-info-circle mr-1 text-slate-400"></i>Selecting a plan automatically preconfigures monthly orders, products, and warehouse limits.
                    </p>
                    
                    <!-- Plan Details Preview (Solid Amber surface, zero gradient) -->
                    <div id="planDetails" class="p-4 bg-amber-50 border border-amber-200 rounded-xl hidden shadow-xs">
                        <div class="flex items-start justify-between mb-3 pb-2 border-b border-amber-200/70">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-amber-950 flex items-center gap-1.5">
                                <i class="fas fa-check-circle text-amber-700"></i> Selected Plan Blueprint
                            </h4>
                            <button type="button" onclick="document.getElementById('planDetails').classList.add('hidden')" class="text-amber-800 hover:text-amber-950 cursor-pointer text-xs">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div id="planDetailsContent" class="space-y-3 text-xs text-amber-900">
                            <!-- Content will be populated by JavaScript -->
                        </div>
                    </div>
                </div>

                <div>
                    <label for="contact_email" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-envelope mr-1 text-slate-400"></i>Contact Email
                    </label>
                    <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email') }}"
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition"
                        placeholder="store@domain.com">
                </div>

                <div>
                    <label for="contact_phone" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-phone mr-1 text-slate-400"></i>Contact Phone
                    </label>
                    <input type="text" name="contact_phone" id="contact_phone" value="{{ old('contact_phone') }}"
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition"
                        placeholder="+880 1xxx-xxxxxx">
                </div>

                <div>
                    <label for="trial_ends_at" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-clock mr-1 text-slate-400"></i>Trial Ends At
                    </label>
                    <input type="date" name="trial_ends_at" id="trial_ends_at" value="{{ old('trial_ends_at') }}"
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition">
                </div>

                <div>
                    <label for="subscription_ends_at" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-calendar-alt mr-1 text-slate-400"></i>Subscription Ends At
                    </label>
                    <input type="date" name="subscription_ends_at" id="subscription_ends_at" value="{{ old('subscription_ends_at') }}"
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition">
                </div>
            </div>

            <!-- Status Checkboxes -->
            <div class="mt-6 pt-5 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="flex items-center p-3.5 bg-slate-50 border border-slate-200 rounded-xl hover:bg-slate-100/60 transition">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                        class="h-4 w-4 text-[#F97316] focus:ring-[#F97316] border-slate-300 rounded smooth-transition">
                    <label for="is_active" class="ml-3 flex-1 cursor-pointer">
                        <span class="block text-xs font-bold text-slate-900">Instance Active Status</span>
                        <span class="block text-[11px] text-slate-500">Allow live traffic and tenant login</span>
                    </label>
                    <i class="fas fa-check-circle text-emerald-600"></i>
                </div>

                <div class="flex items-center p-3.5 bg-slate-50 border border-slate-200 rounded-xl hover:bg-slate-100/60 transition">
                    <input type="checkbox" name="is_suspended" id="is_suspended" value="1" {{ old('is_suspended', false) ? 'checked' : '' }}
                        class="h-4 w-4 text-rose-600 focus:ring-rose-500 border-slate-300 rounded smooth-transition">
                    <label for="is_suspended" class="ml-3 flex-1 cursor-pointer">
                        <span class="block text-xs font-bold text-slate-900">Immediate Suspension</span>
                        <span class="block text-[11px] text-slate-500">Block public storefront &amp; staff access</span>
                    </label>
                    <i class="fas fa-ban text-rose-500"></i>
                </div>
            </div>

            <div class="mt-4">
                <label for="suspension_reason" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                    <i class="fas fa-exclamation-triangle mr-1 text-slate-400"></i>Suspension Reason
                </label>
                <input type="text" name="suspension_reason" id="suspension_reason" value="{{ old('suspension_reason') }}"
                    class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition"
                    placeholder="Reason for suspension (if applicable)">
                @error('suspension_reason')
                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-4">
                <label for="notes" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                    <i class="fas fa-sticky-note mr-1 text-slate-400"></i>Internal Administration Notes
                </label>
                <textarea name="notes" id="notes" rows="3"
                    class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition"
                    placeholder="Any internal comments, SLA notes, or contract tags...">{{ old('notes') }}</textarea>
            </div>
        </div>

        <!-- Admin Account & Owner Assignment Card -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-slate-100">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center text-white shrink-0 shadow-xs" style="background-color: #1E293B; color: #ffffff;">
                    <i class="fas fa-user-shield text-sm"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Admin Account &amp; Owner Assignment</h2>
                    <p class="text-xs text-slate-500">Attach store to an existing customer profile or create an administrative credential</p>
                </div>
            </div>

            <!-- Account Type Selector Radio Buttons -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                <label class="relative cursor-pointer">
                    <input type="radio" name="account_type" value="existing" class="peer hidden" onchange="toggleAccountTypeFields()" {{ old('account_type', 'existing') === 'existing' ? 'checked' : '' }}>
                    <div class="border border-slate-200 rounded-xl p-4 hover:border-slate-400 peer-checked:border-[#F97316] peer-checked:bg-orange-50/40 transition-all flex items-center space-x-3 shadow-xs">
                        <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                            <i class="fas fa-users-cog text-sm"></i>
                        </div>
                        <div>
                            <span class="block font-bold text-sm text-slate-900">Existing Customer Profile</span>
                            <span class="block text-xs text-slate-500">Attach store to an existing central customer user</span>
                        </div>
                    </div>
                </label>

                <label class="relative cursor-pointer">
                    <input type="radio" name="account_type" value="new" class="peer hidden" onchange="toggleAccountTypeFields()" {{ old('account_type') === 'new' ? 'checked' : '' }}>
                    <div class="border border-slate-200 rounded-xl p-4 hover:border-slate-400 peer-checked:border-[#F97316] peer-checked:bg-orange-50/40 transition-all flex items-center space-x-3 shadow-xs">
                        <div class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                            <i class="fas fa-user-plus text-sm"></i>
                        </div>
                        <div>
                            <span class="block font-bold text-sm text-slate-900">Create New Customer Profile</span>
                            <span class="block text-xs text-slate-500">Register a new central user account for this store</span>
                        </div>
                    </div>
                </label>
            </div>

            <!-- Existing Customer Account Container -->
            <div id="existingAccountContainer" class="mb-4">
                <label for="existing_user_id" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                    <i class="fas fa-user-check mr-1 text-slate-400"></i>Select Existing Customer Account <span class="text-rose-500">*</span>
                </label>
                <select name="existing_user_id" id="existing_user_id"
                    class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition bg-white">
                    <option value="">-- Choose Existing Central User --</option>
                    @foreach($existingUsers ?? [] as $user)
                        <option value="{{ $user->id }}" {{ old('existing_user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }} ({{ $user->email }}) — ID: #{{ $user->id }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-slate-500">
                    <i class="fas fa-info-circle mr-1 text-slate-400"></i>The new store instance will be linked to this customer account and will instantly show up on the <strong>Tenant Owners</strong> page.
                </p>
                @error('existing_user_id')
                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>
            
            <!-- New Admin Account Credentials Fields -->
            <div id="newAccountContainer" class="grid grid-cols-1 gap-6 lg:grid-cols-2 hidden">
                <div>
                    <label for="admin_name" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-user mr-1 text-slate-400"></i>Admin Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="admin_name" id="admin_name" value="{{ old('admin_name') }}"
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition @error('admin_name') border-rose-500 @enderror"
                        placeholder="Enter admin name">
                    @error('admin_name')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_email" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-envelope mr-1 text-slate-400"></i>Admin Email <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="admin_email" id="admin_email" value="{{ old('admin_email') }}"
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition @error('admin_email') border-rose-500 @enderror"
                        placeholder="Enter admin email">
                    @error('admin_email')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_password" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-lock mr-1 text-slate-400"></i>Admin Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="admin_password" id="admin_password"
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition @error('admin_password') border-rose-500 @enderror"
                        placeholder="Enter password (min 8 characters)"
                        minlength="8">
                    <p class="mt-1.5 text-xs text-slate-500">
                        <i class="fas fa-info-circle mr-1 text-slate-400"></i>Minimum 8 characters required
                    </p>
                    @error('admin_password')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_password_confirmation" class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                        <i class="fas fa-lock mr-1 text-slate-400"></i>Confirm Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="admin_password_confirmation" id="admin_password_confirmation"
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-1 focus:ring-[#F97316] text-sm py-2 px-3 smooth-transition @error('admin_password_confirmation') border-rose-500 @enderror"
                        placeholder="Confirm password"
                        minlength="8">
                    @error('admin_password_confirmation')
                        <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700">
                <div class="flex items-start gap-2.5">
                    <i class="fas fa-info-circle text-slate-500 mt-0.5"></i>
                    <div>
                        <p class="font-bold text-slate-900 mb-0.5">Store Ownership &amp; Authentication Note</p>
                        <p class="text-slate-600">Linking to an existing customer profile associates this new tenant instance directly with their central account. Creating a new admin user automatically issues tenant access credentials.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dedicated Database Configuration (Optional) -->
        <div class="bg-white rounded-xl shadow-xs p-6 border border-slate-200">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center text-white shadow-xs" style="background-color: #047857; color: #ffffff;">
                    <i class="fas fa-database"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Dedicated Database Configuration <span class="text-xs font-normal text-slate-500">(Optional)</span></h2>
                    <p class="text-xs text-slate-500">Connect this tenant to a dedicated or remote PostgreSQL database server</p>
                </div>
            </div>

            <!-- Enable Dedicated DB Checkbox -->
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl mb-6 flex items-center justify-between transition-all">
                <div class="flex items-center space-x-3">
                    <input type="checkbox" name="use_custom_db" id="use_custom_db" value="1" {{ old('use_custom_db') ? 'checked' : '' }}
                        onchange="toggleCustomDbFields()"
                        class="h-5 w-5 text-[#F97316] focus:ring-[#F97316] border-slate-300 rounded smooth-transition">
                    <label for="use_custom_db" class="cursor-pointer">
                        <span class="block text-sm font-bold text-slate-900">Use Dedicated / Custom Database</span>
                        <span class="block text-xs text-slate-500">By default, tenants share the central PostgreSQL database server. Enable this to specify a custom host, port, credentials, and database name.</span>
                    </label>
                </div>
            </div>

            <!-- Custom DB Form Fields Container -->
            <div id="customDbFieldsContainer" class="{{ old('use_custom_db') ? '' : 'hidden' }} space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="db_host" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-server mr-1 text-slate-400"></i>DB Host <span class="text-red-500 custom-db-required hidden">*</span>
                        </label>
                        <input type="text" name="db_host" id="db_host" value="{{ old('db_host', '') }}"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-[#F97316] sm:text-sm text-slate-900 bg-white placeholder:text-slate-400 smooth-transition @error('db_host') border-red-500 @enderror"
                            placeholder="e.g., 127.0.0.1 or db.example.com">
                        <p class="mt-1 text-xs text-slate-500">Database server IP or domain</p>
                        @error('db_host')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="db_port" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-network-wired mr-1 text-slate-400"></i>DB Port <span class="text-red-500 custom-db-required hidden">*</span>
                        </label>
                        <input type="number" name="db_port" id="db_port" value="{{ old('db_port', '5432') }}"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-[#F97316] sm:text-sm text-slate-900 bg-white placeholder:text-slate-400 smooth-transition @error('db_port') border-red-500 @enderror"
                            placeholder="5432">
                        <p class="mt-1 text-xs text-slate-500">PostgreSQL default: 5432</p>
                        @error('db_port')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="db_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-database mr-1 text-slate-400"></i>DB Name <span class="text-red-500 custom-db-required hidden">*</span>
                        </label>
                        <div class="flex space-x-2">
                            <input type="text" name="db_name" id="db_name" value="{{ old('db_name') }}"
                                class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-[#F97316] sm:text-sm text-slate-900 bg-white placeholder:text-slate-400 smooth-transition @error('db_name') border-red-500 @enderror"
                                placeholder="e.g., tenant_client1">
                            <button type="button" onclick="autoFillDbName()" title="Auto-fill from Tenant ID"
                                class="px-3 py-2 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 rounded-lg text-xs font-medium smooth-transition whitespace-nowrap">
                                <i class="fas fa-magic"></i>
                            </button>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Custom database name</p>
                        @error('db_name')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="db_username" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-user-lock mr-1 text-slate-400"></i>DB Username <span class="text-red-500 custom-db-required hidden">*</span>
                        </label>
                        <input type="text" name="db_username" id="db_username" value="{{ old('db_username', '') }}"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-[#F97316] sm:text-sm text-slate-900 bg-white placeholder:text-slate-400 smooth-transition @error('db_username') border-red-500 @enderror"
                            placeholder="e.g., postgres or tenant_user">
                        <p class="mt-1 text-xs text-slate-500">Database user with access permissions</p>
                        @error('db_username')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="db_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-key mr-1 text-slate-400"></i>DB Password
                        </label>
                        <input type="password" name="db_password" id="db_password" value="{{ old('db_password') }}"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-[#F97316] sm:text-sm text-slate-900 bg-white placeholder:text-slate-400 smooth-transition @error('db_password') border-red-500 @enderror"
                            placeholder="Enter DB password">
                        <p class="mt-1 text-xs text-slate-500">Leave blank if no password required</p>
                        @error('db_password')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-end">
                        <button type="button" id="btnTestDbConnection" onclick="testDedicatedDbConnection()"
                            class="w-full inline-flex items-center justify-center space-x-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold smooth-transition shadow-xs">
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

        <!-- Dedicated Server With Database Configuration (VIP / Enterprise) (Optional) -->
        <div class="bg-white rounded-xl shadow-xs p-6 border border-slate-200">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center text-white shadow-xs" style="background-color: #4338CA; color: #ffffff;">
                    <i class="fas fa-server"></i>
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <h2 class="text-lg font-bold text-slate-900">Dedicated Server With Database Configuration <span class="text-xs font-normal text-slate-500">(Optional)</span></h2>
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-purple-100 text-purple-800 border border-purple-200">VIP / Enterprise</span>
                    </div>
                    <p class="text-xs text-slate-500">Deploy an isolated application codebase and dedicated runtime for this tenant via SSH or local VHost</p>
                </div>
            </div>

            <!-- Enable Dedicated Server Checkbox -->
            <div class="p-4 bg-slate-50 border border-purple-200 rounded-xl mb-6 flex items-center justify-between transition-all">
                <div class="flex items-center space-x-3">
                    <input type="checkbox" name="use_dedicated_server" id="use_dedicated_server" value="1" {{ old('use_dedicated_server') ? 'checked' : '' }}
                        onchange="toggleDedicatedServerFields()"
                        class="h-5 w-5 text-purple-600 focus:ring-purple-500 border-slate-300 rounded smooth-transition">
                    <label for="use_dedicated_server" class="cursor-pointer">
                        <span class="block text-sm font-bold text-slate-900">Use Dedicated Server &amp; Isolated Codebase</span>
                        <span class="block text-xs text-slate-500">Isolate this tenant's PHP runtime, codebase, and Git branch. Global SaaS upgrades will never alter this tenant's custom codebase.</span>
                    </label>
                </div>
            </div>

            <!-- Dedicated Server Form Fields Container -->
            <div id="dedicatedServerFieldsContainer" class="{{ old('use_dedicated_server') ? '' : 'hidden' }} space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label for="server_deployment_mode" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-network-wired mr-1 text-slate-400"></i>Deployment Target <span class="text-red-500 dedicated-server-required hidden">*</span>
                        </label>
                        <select name="server_deployment_mode" id="server_deployment_mode" onchange="toggleServerModeFields()"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 sm:text-sm text-slate-900 bg-white">
                            <option value="remote_ssh" {{ old('server_deployment_mode', 'remote_ssh') === 'remote_ssh' ? 'selected' : '' }}>Remote Dedicated VPS (via SSH)</option>
                            <option value="local_vhost" {{ old('server_deployment_mode') === 'local_vhost' ? 'selected' : '' }}>Local Isolated VHost (Same Server, Separate Path)</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Choose physical server isolation model</p>
                    </div>

                    <div>
                        <label for="remote_app_path" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-folder mr-1 text-slate-400"></i>Installation Web Path <span class="text-red-500 dedicated-server-required hidden">*</span>
                        </label>
                        <input type="text" name="remote_app_path" id="remote_app_path" value="{{ old('remote_app_path') }}"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 sm:text-sm text-slate-900 bg-white placeholder:text-slate-400"
                            placeholder="e.g., /home/tenants/client1/public_html">
                        <p class="mt-1 text-xs text-slate-500">Target document root folder</p>
                    </div>
                </div>

                <!-- VIP Tenant Dedicated Git Repository Options & Central Pool Linkage -->
                <div class="p-4 bg-purple-50/60 border border-purple-200/80 rounded-xl space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-purple-950 flex items-center">
                            <i class="fab fa-git-alt text-purple-600 mr-1.5 text-sm"></i>Connect VIP Dedicated Repository
                        </span>
                        <a href="{{ route('super-admin.settings') }}#git" target="_blank" class="text-[11px] text-purple-700 hover:text-purple-900 font-semibold inline-flex items-center">
                            <i class="fas fa-external-link-alt mr-1 text-[10px]"></i>Manage VIP Pool in Git Settings
                        </a>
                    </div>

                    <div>
                        <label for="git_repository_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Select from Available VIP Repositories Pool <span class="text-xs font-normal text-slate-400">(Pre-configured in Settings)</span>
                        </label>
                        <select name="git_repository_id" id="git_repository_id" onchange="handleGitRepoSelection(this)"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 text-xs text-slate-900 bg-white">
                            <option value="">-- No Pooled Repo / Enter Custom URL Below --</option>
                            @if(isset($availableGitRepositories) && $availableGitRepositories->isNotEmpty())
                                @foreach($availableGitRepositories as $repo)
                                    <option value="{{ $repo->id }}"
                                        data-url="{{ $repo->repository_url }}"
                                        data-branch="{{ $repo->branch ?: 'main' }}"
                                        data-has-key="{{ !empty($repo->deploy_key_public) ? '1' : '0' }}"
                                        {{ old('git_repository_id') == $repo->id ? 'selected' : '' }}>
                                        {{ $repo->name ?: $repo->repository_url }} [Branch: {{ $repo->branch ?: 'main' }}] {{ !empty($repo->deploy_key_public) ? '• Deploy Key Ready' : '' }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div id="pooledRepoInfoBanner" class="hidden p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 flex items-start space-x-2">
                        <i class="fas fa-check-circle text-emerald-600 mt-0.5"></i>
                        <div>
                            <span class="font-bold">VIP Repository Connected:</span> <span id="pooledRepoBannerText">Pre-configured SSH Deploy Key from VIP Pool will be linked to this tenant automatically.</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                        <div class="sm:col-span-2">
                            <label for="git_repository_url" class="block text-xs font-semibold text-slate-700 mb-1">Dedicated Git Repository URL (Optional)</label>
                            <input type="text" name="git_repository_url" id="git_repository_url" value="{{ old('git_repository_url') }}"
                                class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 text-xs font-mono text-slate-900 bg-white"
                                placeholder="git@github.com:org/client-repo.git or https://...">
                            <p class="mt-0.5 text-[10px] text-slate-500">Auto-filled from VIP Pool or enter custom repository URL</p>
                        </div>

                        <div>
                            <label for="git_branch" class="block text-xs font-semibold text-slate-700 mb-1">Target Branch</label>
                            <input type="text" name="git_branch" id="git_branch" value="{{ old('git_branch', 'main') }}"
                                class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 text-xs font-mono text-slate-900 bg-white"
                                placeholder="main">
                            <p class="mt-0.5 text-[10px] text-slate-500">Default: main</p>
                        </div>
                    </div>
                </div>

                <!-- SSH Credentials Row (Active for remote_ssh) -->
                <div id="sshConnectionRow" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 pt-4 border-t border-slate-200">
                    <div>
                        <label for="ssh_host" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-globe mr-1 text-slate-400"></i>SSH Host / IP <span class="text-red-500 dedicated-server-required hidden">*</span>
                        </label>
                        <input type="text" name="ssh_host" id="ssh_host" value="{{ old('ssh_host') }}"
                            oninput="syncDedicatedDbWithServer(); debounceLookupServerCredentials();"
                            onblur="lookupSavedServerCredentials()"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 sm:text-sm text-slate-900 bg-white placeholder:text-slate-400"
                            placeholder="e.g., 103.xxx.xxx.xxx">
                        <p class="mt-1 text-xs text-slate-500">Target VPS server IP</p>
                    </div>

                    <div>
                        <label for="ssh_port" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-door-open mr-1 text-slate-400"></i>SSH Port <span class="text-red-500 dedicated-server-required hidden">*</span>
                        </label>
                        <input type="number" name="ssh_port" id="ssh_port" value="{{ old('ssh_port', '22') }}"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 sm:text-sm text-slate-900 bg-white placeholder:text-slate-400"
                            placeholder="22">
                        <p class="mt-1 text-xs text-slate-500">Default SSH port: 22</p>
                    </div>

                    <div>
                        <label for="ssh_username" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-user mr-1 text-slate-400"></i>SSH Username <span class="text-red-500 dedicated-server-required hidden">*</span>
                        </label>
                        <input type="text" name="ssh_username" id="ssh_username" value="{{ old('ssh_username', 'root') }}"
                            oninput="debounceLookupServerCredentials()"
                            onblur="lookupSavedServerCredentials()"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 sm:text-sm text-slate-900 bg-white placeholder:text-slate-400"
                            placeholder="e.g., root, deployer, or site user">
                        <p class="mt-1 text-xs text-slate-500">Sudo or deployment user</p>
                    </div>

                    <div>
                        <label for="ssh_auth_type" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-shield-alt mr-1 text-slate-400"></i>Auth Method
                        </label>
                        <select name="ssh_auth_type" id="ssh_auth_type" onchange="toggleSshAuthType()"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 sm:text-sm text-slate-900 bg-white">
                            <option value="key" {{ old('ssh_auth_type', 'key') === 'key' ? 'selected' : '' }}>Private Key (Recommended)</option>
                            <option value="password" {{ old('ssh_auth_type') === 'password' ? 'selected' : '' }}>Password</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Key-based authentication</p>
                    </div>
                </div>

                <!-- 1-Line Remote VPS Auto-Connect Setup (Active for Private Key Auth) -->
                <div id="sshKeyBootstrapContainer" class="{{ old('ssh_auth_type', 'key') === 'key' ? '' : 'hidden' }} p-4 bg-slate-900 border border-slate-700/80 rounded-xl text-white shadow-xs space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="flex items-center space-x-2.5">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-purple-600/30 text-purple-300 border border-purple-500/40 text-xs font-bold">
                                <i class="fas fa-terminal"></i>
                            </span>
                            <div>
                                <span class="text-xs font-bold text-white tracking-wide">1-Line Remote VPS Auto-Connect Setup</span>
                                <span class="ml-2 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Auto Key Authorization</span>
                            </div>
                        </div>
                        <button type="button" id="btnGenerateBootstrapCmd" onclick="generateSshBootstrapCommand()"
                            class="inline-flex items-center justify-center px-3.5 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-semibold transition-colors shadow-xs">
                            <i class="fas fa-bolt mr-1.5 text-amber-300" id="btnBootstrapIcon"></i>
                            <span id="btnBootstrapText">Generate / Refresh 1-Line Command</span>
                            <i id="btnBootstrapSpinner" class="fas fa-circle-notch fa-spin hidden ml-1.5"></i>
                        </button>
                    </div>

                    <p class="text-xs text-slate-300 leading-relaxed">
                        Generate a secure dedicated SSH keypair from Vault and run the 1-line command in your remote VPS terminal. It creates the SSH directory, authorizes the key with strict permissions, and automatically populates the private key below!
                    </p>

                    <div id="sshBootstrapCommandBox" class="hidden space-y-2">
                        <div class="relative">
                            <pre id="sshBootstrapCommandText" class="p-3 bg-slate-950 rounded-lg text-xs font-mono text-emerald-400 border border-slate-700/60 overflow-x-auto whitespace-pre-wrap break-all select-all"></pre>
                            <button type="button" onclick="copyBootstrapCommand()"
                                class="absolute top-2 right-2 px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white border border-slate-600 rounded text-[11px] font-medium transition-colors flex items-center space-x-1.5 shadow-xs">
                                <i class="fas fa-copy" id="btnCopyBootstrapIcon"></i>
                                <span id="btnCopyBootstrapText">Copy Command</span>
                            </button>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-400 pt-1">
                            <span id="bootstrapKeyFingerprint" class="font-mono text-[11px]">Fingerprint: --</span>
                            <span class="text-emerald-400 font-medium flex items-center text-xs">
                                <i class="fas fa-shield-alt mr-1"></i> Private key auto-loaded into form below
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Credential and Test Connection Bar -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 pt-2">
                    <div class="lg:col-span-2">
                        <label for="ssh_credential" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-key mr-1 text-slate-400"></i><span id="lblSshCredential">SSH Private Key</span> <span class="text-red-500 dedicated-server-required hidden">*</span>
                        </label>
                        <textarea name="ssh_credential" id="ssh_credential" rows="3"
                            oninput="delete this.dataset.autofilled; document.getElementById('sshAutoCredentialMatchBanner')?.classList.add('hidden');"
                            class="block w-full font-mono text-xs rounded-lg border-slate-300 shadow-xs focus:border-purple-600 focus:ring-purple-600 text-slate-900 bg-white placeholder:text-slate-400"
                            placeholder="Paste SSH private key or password here">{{ old('ssh_credential') }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">Credentials are strictly encrypted with AES-256 in central database before storage.</p>
                        
                        <!-- Auto-fill credentials match banner -->
                        <div id="sshAutoCredentialMatchBanner" class="hidden mt-2.5 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex items-start justify-between shadow-xs">
                            <div class="flex items-start space-x-2">
                                <i class="fas fa-magic text-emerald-600 mt-0.5 text-sm"></i>
                                <div>
                                    <strong class="font-semibold text-emerald-950">Matching Server Configuration Detected!</strong>
                                    <p id="sshAutoCredentialMatchText" class="text-emerald-800 text-[11px] mt-0.5">SSH Private Key &amp; Port auto-filled from previously configured tenant.</p>
                                </div>
                            </div>
                            <button type="button" onclick="clearAutoFilledCredentials()" class="text-emerald-700 hover:text-emerald-900 text-xs font-semibold ml-2 underline cursor-pointer">
                                Clear
                            </button>
                        </div>

                        <div id="sshAutoKeyNotice" class="{{ old('ssh_auth_type') === 'password' ? '' : 'hidden' }} mt-2.5 p-3 bg-indigo-50 border border-indigo-200 rounded-lg text-xs text-indigo-900 flex items-start space-x-2.5 shadow-xs">
                            <i class="fas fa-shield-alt text-indigo-600 text-sm mt-0.5"></i>
                            <div>
                                <strong class="font-semibold text-indigo-950">Auto SSH Key Injection Active:</strong>
                                <span class="text-indigo-800">When you connect with password, the system automatically injects Super Admin's secure SSH Key into <code>~/.ssh/authorized_keys</code> (or reuses the existing key if already generated for this user). Future platform access remains permanent even if the server password changes later.</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col justify-end space-y-3">
                        <div class="flex items-center space-x-2">
                            <input type="checkbox" name="bundle_with_dedicated_db" id="bundle_with_dedicated_db" value="1" {{ old('bundle_with_dedicated_db', '1') == '1' ? 'checked' : '' }}
                                onchange="syncDedicatedDbWithServer()"
                                class="h-4 w-4 text-purple-600 rounded border-slate-300 focus:ring-purple-500">
                            <label for="bundle_with_dedicated_db" class="text-xs text-slate-700 font-medium cursor-pointer">
                                Auto-sync with Dedicated DB settings above
                            </label>
                        </div>
                        <div class="flex items-center space-x-2">
                            <input type="checkbox" name="deploy_immediately" id="deploy_immediately" value="1" {{ old('deploy_immediately', '1') === '1' ? 'checked' : '' }}
                                class="h-4 w-4 text-purple-600 rounded border-slate-300 focus:ring-purple-500">
                            <label for="deploy_immediately" class="text-xs text-slate-700 font-medium cursor-pointer">
                                Deploy &amp; setup application immediately on creation
                            </label>
                        </div>
                        <button type="button" id="btnTestServerConnection" onclick="testDedicatedServerConnection()"
                            class="w-full inline-flex items-center justify-center space-x-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold smooth-transition shadow-xs">
                            <i class="fas fa-plug mr-1"></i>
                            <span id="btnTestServerText">Test SSH &amp; Server Environment</span>
                            <i id="btnTestServerSpinner" class="fas fa-circle-notch fa-spin hidden ml-2"></i>
                        </button>
                    </div>
                </div>

                <!-- Test Server Status Box -->
                <div id="serverConnectionStatusBox" class="hidden p-4 rounded-xl text-sm transition-all"></div>
            </div>
        </div>

        <!-- Storage Allocation & Governance -->
        <div class="bg-white rounded-xl shadow-xs p-6 border border-slate-200">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center text-white shadow-xs" style="background-color: #0284C7; color: #ffffff;">
                    <i class="fas fa-hard-drive"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Storage Allocation &amp; Governance</h2>
                    <p class="text-xs text-slate-500">Select storage driver &amp; central cloud destination for tenant file isolation</p>
                </div>
            </div>

            <!-- Select Dropdown Component (Solid Styling, Zero Gradient) -->
            <div class="mb-5">
                <label for="storage_destination_select" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    <i class="fas fa-database mr-1 text-sky-700"></i>Select Storage Destination
                </label>
                <div class="relative">
                    <select id="storage_destination_select" onchange="syncStorageSelectToCards(this.value)"
                        class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-sky-600 focus:ring-sky-600 sm:text-sm bg-white text-slate-900 py-2.5 px-3">
                        <option value="" {{ old('storage_destination_id') == '' ? 'selected' : '' }}>
                            Local NVMe Storage (Default • storage/tenant{id}/app/public)
                        </option>
                        @if(isset($activeStorageDestinations) && count($activeStorageDestinations) > 0)
                            @foreach($activeStorageDestinations as $dest)
                                <option value="{{ $dest->id }}" {{ old('storage_destination_id') == $dest->id ? 'selected' : '' }}>
                                    {{ $dest->name }} ({{ strtoupper($dest->driver) }} • Bucket: {{ $dest->root_path ?: 'maccpro-backups' }})
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <p class="mt-1.5 text-xs text-slate-500">
                    <i class="fas fa-info-circle mr-1"></i>You can select from the dropdown above or choose directly from the visual cards below.
                </p>
            </div>

            <!-- Visual Selection Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 mb-4">
                <!-- Local Server NVMe Storage (Default) -->
                <label class="relative cursor-pointer">
                    <input type="radio" name="storage_destination_id" value="" class="peer hidden" onchange="syncStorageCardsToSelect(this.value)" {{ old('storage_destination_id') == '' ? 'checked' : '' }}>
                    <div class="border border-slate-200 rounded-xl p-4 hover:border-sky-300 peer-checked:border-sky-600 peer-checked:bg-sky-50/60 peer-checked:shadow-xs transition-all h-full flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-bold text-slate-900 flex items-center gap-1.5 text-sm">
                                    <i class="fas fa-hard-drive text-slate-500"></i> Local NVMe Storage
                                </span>
                                <span class="px-2 py-0.5 bg-slate-100 text-slate-700 text-xs rounded font-semibold">Default</span>
                            </div>
                            <p class="text-xs text-slate-600">Standard isolated directory: <code class="bg-slate-100 px-1 rounded text-[11px] font-mono">storage/tenant{id}/app/public</code></p>
                        </div>
                        <div class="mt-3 flex items-center text-[11px] text-slate-500 font-medium">
                            <i class="fas fa-check-circle text-sky-600 mr-1 hidden peer-checked:inline"></i>
                            <span>Zero-latency local filesystem</span>
                        </div>
                    </div>
                </label>

                <!-- Active Central Storage Destinations (Cloudflare R2 / AWS S3) -->
                @if(isset($activeStorageDestinations) && count($activeStorageDestinations) > 0)
                    @foreach($activeStorageDestinations as $dest)
                    <label class="relative cursor-pointer">
                        <input type="radio" name="storage_destination_id" value="{{ $dest->id }}" class="peer hidden" onchange="syncStorageCardsToSelect(this.value)" {{ old('storage_destination_id') == $dest->id ? 'checked' : '' }}>
                        <div class="border border-slate-200 rounded-xl p-4 hover:border-sky-300 peer-checked:border-sky-600 peer-checked:bg-sky-50/60 peer-checked:shadow-xs transition-all h-full flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-bold text-slate-900 flex items-center gap-1.5 text-sm truncate" title="{{ $dest->name }}">
                                        <i class="fas fa-cloud text-sky-600"></i> {{ $dest->name }}
                                    </span>
                                    <span class="px-2 py-0.5 {{ $dest->driver === 'r2' ? 'bg-amber-100 text-amber-800' : 'bg-orange-100 text-orange-800' }} text-[11px] rounded font-semibold uppercase">
                                        {{ strtoupper($dest->driver) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600">Central cloud bucket: <code class="bg-slate-100 px-1 rounded text-[11px] font-mono">{{ $dest->root_path ?: 'maccpro-backups' }}</code></p>
                            </div>
                            <div class="mt-3 flex items-center text-[11px] text-sky-700 font-medium">
                                <i class="fas fa-check-circle text-sky-600 mr-1 hidden peer-checked:inline"></i>
                                <span>Prefix: <code class="text-[10px] font-mono">tenants/{id}/app/public/</code></span>
                            </div>
                        </div>
                    </label>
                    @endforeach
                @endif
            </div>

            <p class="text-xs text-slate-500">
                <i class="fas fa-info-circle mr-1"></i>New tenant uploads will be automatically isolated in this storage destination. You can also run 1-Click Storage Migration anytime later from Tenant Details.
            </p>
            @error('storage_destination_id')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Resource Limits -->
        <div class="bg-white rounded-xl shadow-xs p-6 border border-slate-200">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center text-white shadow-xs" style="background-color: #1E293B; color: #ffffff;">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="flex-1">
                    <h2 class="text-lg font-bold text-slate-900">Resource Limits</h2>
                    <p class="text-xs text-slate-500">Leave blank for unlimited. Limits are automatically set from selected plan.</p>
                </div>
                <button type="button" onclick="resetToPlanDefaults()" class="px-3 py-1.5 text-xs font-semibold text-[#F97316] bg-orange-50 border border-orange-200 rounded-lg hover:bg-orange-100 smooth-transition">
                    <i class="fas fa-sync-alt mr-1"></i>Reset to Plan Defaults
                </button>
            </div>
            
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @php
                    $resourceLimits = $resourceLimits ?? [];
                @endphp
                @foreach([
                    'user_limit' => ['Users Limit', 'fas fa-users', 'blue'],
                    'product_limit' => ['Products Limit', 'fas fa-box', 'emerald'],
                    'outlet_limit' => ['Warehouses Limit', 'fas fa-warehouse', 'amber'],
                    'order_limit' => ['Monthly Orders', 'fas fa-shopping-cart', 'purple'],
                    'storage_limit' => ['Storage (MB)', 'fas fa-hdd', 'slate'],
                ] as $key => $data)
                    <div>
                        <label for="resource_limits_{{ $key }}" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            <i class="{{ $data[1] }} mr-1 text-slate-400"></i>{{ $data[0] }}
                        </label>
                        <input type="number" name="resource_limits[{{ $key }}]" id="resource_limits_{{ $key }}" 
                            value="{{ old("resource_limits.{$key}", $resourceLimits[$key] ?? '') }}"
                            min="0" placeholder="Unlimited"
                            class="block w-full rounded-lg border-slate-300 shadow-xs focus:border-[#F97316] focus:ring-[#F97316] sm:text-sm text-slate-900 bg-white placeholder:text-slate-400 smooth-transition">
                        <p class="mt-1 text-xs text-slate-500" id="plan_limit_{{ $key }}"></p>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Info Box (Solid Enterprise Surface, Zero Gradient) -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 shadow-xs">
            <div class="flex items-start gap-3.5">
                <div class="w-8 h-8 rounded-lg text-white flex items-center justify-center flex-shrink-0 text-sm shadow-xs" style="background-color: #2563EB; color: #ffffff;">
                    <i class="fas fa-info-circle"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900 mb-1.5">
                        What happens when you create a tenant?
                    </h3>
                    <ul class="text-xs text-slate-600 space-y-1.5 list-disc list-inside">
                        <li>A new tenant record is created in the central database</li>
                        <li>A separate database is created and isolated for this tenant</li>
                        <li>All database migrations and initial seeders are run on the new database</li>
                        <li>The designated domain is configured and bound to this tenant</li>
                        <li>An admin user account is provisioned with the specified credentials</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Action Buttons (Solid Brand Primary, Zero Gradient) -->
        <div class="flex items-center justify-end space-x-3 pt-2">
            <a href="{{ route('super-admin.tenants') }}" 
               class="inline-flex items-center space-x-2 px-5 py-2.5 bg-white border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50 smooth-transition shadow-xs">
                <i class="fas fa-times"></i>
                <span>Cancel</span>
            </a>
            <button type="submit"
                    class="inline-flex items-center space-x-2 px-6 py-2.5 bg-[#F97316] hover:bg-[#EA580C] text-white rounded-lg text-sm font-bold smooth-transition shadow-xs">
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
        
        if (input) {
            // Auto-sync input value with selected plan limits
            input.value = (limits[key] !== null && limits[key] !== undefined) ? limits[key] : '';
        }
        
        if (hint) {
            if (limits[key] !== null && limits[key] !== undefined) {
                hint.textContent = `Plan default: ${limits[key].toLocaleString()} (Auto-synced)`;
                hint.classList.remove('hidden');
            } else {
                hint.textContent = 'Plan default: Unlimited';
                hint.classList.remove('hidden');
            }
        }
    });
}

function clearPlanLimits() {
    ['user_limit', 'product_limit', 'outlet_limit', 'order_limit', 'storage_limit'].forEach(key => {
        const input = document.getElementById(`resource_limits_${key}`);
        const hint = document.getElementById(`plan_limit_${key}`);
        if (input) {
            input.value = '';
        }
        if (hint) {
            hint.textContent = 'Plan default: Unlimited (Custom)';
            hint.classList.remove('hidden');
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
    const customDbCheck = document.getElementById('use_custom_db');
    if (!customDbCheck) return;
    const useCustomDb = customDbCheck.checked;
    const container = document.getElementById('customDbFieldsContainer');
    if (!container) return;
    const requiredStars = document.querySelectorAll('.custom-db-required');
    const formFields = container.querySelectorAll('input, select, textarea');
    
    if (useCustomDb) {
        container.classList.remove('hidden');
        requiredStars.forEach(star => star.classList.remove('hidden'));
        formFields.forEach(field => field.disabled = false);
        if (!document.getElementById('db_name').value) {
            autoFillDbName();
        }
    } else {
        container.classList.add('hidden');
        requiredStars.forEach(star => star.classList.add('hidden'));
        formFields.forEach(field => field.disabled = true);
        const statusBox = document.getElementById('dbConnectionStatusBox');
        if (statusBox) statusBox.classList.add('hidden');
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

function toggleDedicatedServerFields() {
    const checkbox = document.getElementById('use_dedicated_server');
    if (!checkbox) return;

    const useDedicated = checkbox.checked;
    const container = document.getElementById('dedicatedServerFieldsContainer');
    if (!container) return;
    const requiredStars = document.querySelectorAll('.dedicated-server-required');
    const formFields = container.querySelectorAll('input, select, textarea');
    
    if (useDedicated) {
        container.classList.remove('hidden');
        requiredStars.forEach(star => star.classList.remove('hidden'));
        formFields.forEach(field => field.disabled = false);
        if (!document.getElementById('remote_app_path').value) {
            autoFillRemotePath();
        }
        toggleServerModeFields();
        syncDedicatedDbWithServer();
        lookupSavedServerCredentials();
    } else {
        container.classList.add('hidden');
        requiredStars.forEach(star => star.classList.add('hidden'));
        formFields.forEach(field => field.disabled = true);
        const statusBox = document.getElementById('serverConnectionStatusBox');
        if (statusBox) statusBox.classList.add('hidden');
    }
}

function handleGitRepoSelection(selectEl) {
    if (!selectEl) return;
    const selectedOption = selectEl.options[selectEl.selectedIndex];
    const repoUrlInput = document.getElementById('git_repository_url');
    const branchInput = document.getElementById('git_branch');
    const banner = document.getElementById('pooledRepoInfoBanner');
    const bannerText = document.getElementById('pooledRepoBannerText');

    if (!selectEl.value || selectEl.value === '') {
        if (banner) banner.classList.add('hidden');
        return;
    }

    const url = selectedOption.getAttribute('data-url') || '';
    const branch = selectedOption.getAttribute('data-branch') || 'main';
    const hasKey = selectedOption.getAttribute('data-has-key') === '1';

    if (url && repoUrlInput) {
        repoUrlInput.value = url;
    }
    if (branch && branchInput) {
        branchInput.value = branch;
    }
    if (banner) {
        banner.classList.remove('hidden');
        if (bannerText) {
            bannerText.textContent = hasKey
                ? 'Pre-configured SSH Deploy Key from VIP Pool is ready and will be linked to this tenant automatically.'
                : 'Selected VIP repository is linked. Deploy key can be generated or managed via Git Settings.';
        }
    }
}

function toggleServerModeFields() {
    const mode = document.getElementById('server_deployment_mode').value;
    const sshRow = document.getElementById('sshConnectionRow');
    if (mode === 'local_vhost') {
        sshRow.classList.add('hidden');
    } else {
        sshRow.classList.remove('hidden');
    }
}

function toggleSshAuthType() {
    const authType = document.getElementById('ssh_auth_type').value;
    const lbl = document.getElementById('lblSshCredential');
    const credInput = document.getElementById('ssh_credential');
    const notice = document.getElementById('sshAutoKeyNotice');
    const bootstrapContainer = document.getElementById('sshKeyBootstrapContainer');
    if (authType === 'password') {
        lbl.textContent = 'SSH Password';
        credInput.placeholder = 'Enter SSH password for initial bootstrap';
        if (notice) notice.classList.remove('hidden');
        if (bootstrapContainer) bootstrapContainer.classList.add('hidden');
    } else {
        lbl.textContent = 'SSH Private Key';
        credInput.placeholder = '-----BEGIN OPENSSH PRIVATE KEY-----\n...\n-----END OPENSSH PRIVATE KEY-----';
        if (notice) notice.classList.add('hidden');
        if (bootstrapContainer) bootstrapContainer.classList.remove('hidden');
    }
}

async function generateSshBootstrapCommand() {
    const username = document.getElementById('ssh_username')?.value.trim() || 'root';
    const btn = document.getElementById('btnGenerateBootstrapCmd');
    const btnText = document.getElementById('btnBootstrapText');
    const spinner = document.getElementById('btnBootstrapSpinner');
    const icon = document.getElementById('btnBootstrapIcon');
    const cmdBox = document.getElementById('sshBootstrapCommandBox');
    const cmdText = document.getElementById('sshBootstrapCommandText');
    const fpText = document.getElementById('bootstrapKeyFingerprint');
    const credInput = document.getElementById('ssh_credential');

    btn.disabled = true;
    btn.classList.add('opacity-75', 'cursor-not-allowed');
    btnText.textContent = 'Generating Command...';
    icon.classList.add('hidden');
    spinner.classList.remove('hidden');

    try {
        const response = await fetch("{{ route('super-admin.tenants.generate-ssh-bootstrap-command') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                ssh_username: username,
                key_type: 'ed25519'
            })
        });

        const data = await response.json();

        if (response.ok && data.success) {
            cmdText.textContent = data.bootstrap_command;
            fpText.textContent = 'Fingerprint: ' + (data.fingerprint || 'ed25519');
            cmdBox.classList.remove('hidden');
            
            if (credInput && data.private_key) {
                credInput.value = data.private_key;
            }
        } else {
            alert(data.message || 'Failed to generate SSH bootstrap command.');
        }
    } catch (err) {
        alert('Network error while generating bootstrap command: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.classList.remove('opacity-75', 'cursor-not-allowed');
        btnText.textContent = 'Generate / Refresh 1-Line Command';
        icon.classList.remove('hidden');
        spinner.classList.add('hidden');
    }
}

function copyBootstrapCommand() {
    const cmdText = document.getElementById('sshBootstrapCommandText')?.textContent;
    if (!cmdText) return;

    navigator.clipboard.writeText(cmdText).then(() => {
        const btnText = document.getElementById('btnCopyBootstrapText');
        const icon = document.getElementById('btnCopyBootstrapIcon');
        if (btnText && icon) {
            btnText.textContent = 'Copied!';
            icon.className = 'fas fa-check text-emerald-400';
            setTimeout(() => {
                btnText.textContent = 'Copy Command';
                icon.className = 'fas fa-copy';
            }, 2500);
        }
    }).catch(err => {
        console.error('Failed to copy: ', err);
    });
}

function autoFillGitBranch() {
    const tenantId = document.getElementById('id').value.trim();
    if (tenantId) {
        const sanitized = tenantId.replace(/[^a-zA-Z0-9_-]/g, '-').toLowerCase();
        document.getElementById('git_branch').value = 'enterprise/' + sanitized;
    }
}

function autoFillRemotePath() {
    const tenantId = document.getElementById('id').value.trim();
    const username = document.getElementById('ssh_username')?.value.trim() || '';
    if (tenantId) {
        const sanitized = tenantId.replace(/[^a-zA-Z0-9_-]/g, '-').toLowerCase();
        if (username && username !== 'root') {
            document.getElementById('remote_app_path').value = '/home/' + username + '/public_html';
        } else {
            document.getElementById('remote_app_path').value = '/var/www/' + sanitized + '/public_html';
        }
    }
}

function syncDedicatedDbWithServer() {
    const dedicatedCheck = document.getElementById('use_dedicated_server');
    if (!dedicatedCheck || !dedicatedCheck.checked) return;

    const bundleEl = document.getElementById('bundle_with_dedicated_db');
    const isBundled = bundleEl && bundleEl.checked;
    if (isBundled) {
        const customDbCheck = document.getElementById('use_custom_db');
        if (customDbCheck && !customDbCheck.checked) {
            customDbCheck.checked = true;
            toggleCustomDbFields();
        }
        const sshHost = document.getElementById('ssh_host')?.value.trim();
        const dbHostInput = document.getElementById('db_host');
        if (sshHost && dbHostInput && (!dbHostInput.value || dbHostInput.value === '127.0.0.1')) {
            dbHostInput.value = sshHost;
        }
        const dbNameInput = document.getElementById('db_name');
        if (dbNameInput && !dbNameInput.value) {
            autoFillDbName();
        }
    }
}

let lookupCredentialsTimer = null;
let lastLookedUpServerKey = '';

function debounceLookupServerCredentials() {
    clearTimeout(lookupCredentialsTimer);
    lookupCredentialsTimer = setTimeout(lookupSavedServerCredentials, 500);
}

async function lookupSavedServerCredentials() {
    const dedicatedCheck = document.getElementById('use_dedicated_server');
    if (!dedicatedCheck || !dedicatedCheck.checked) return;

    const hostInput = document.getElementById('ssh_host');
    const userInput = document.getElementById('ssh_username');
    const credInput = document.getElementById('ssh_credential');
    const authTypeSelect = document.getElementById('ssh_auth_type');
    const portInput = document.getElementById('ssh_port');
    const banner = document.getElementById('sshAutoCredentialMatchBanner');
    const bannerText = document.getElementById('sshAutoCredentialMatchText');

    const host = hostInput ? hostInput.value.trim() : '';
    const username = userInput ? userInput.value.trim() : '';

    if (!host || !username) {
        if (banner) banner.classList.add('hidden');
        return;
    }

    const currentKey = `${username}@${host}`;
    if (lastLookedUpServerKey === currentKey) {
        return;
    }

    try {
        const response = await fetch("{{ route('super-admin.tenants.lookup-server-credentials') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                ssh_host: host,
                ssh_username: username,
            })
        });

        const data = await response.json();
        lastLookedUpServerKey = currentKey;

        if (response.ok && data.found) {
            const isCurrentlyEmpty = !credInput.value || credInput.value.trim() === '';
            const isAutoFilled = credInput.dataset.autofilled === 'true';

            if (isCurrentlyEmpty || isAutoFilled) {
                credInput.value = data.ssh_credential;
                credInput.dataset.autofilled = 'true';

                if (authTypeSelect) {
                    authTypeSelect.value = data.ssh_auth_type || 'key';
                    toggleSshAuthType();
                }

                if (portInput && data.ssh_port && (!portInput.value || portInput.value === '22')) {
                    portInput.value = data.ssh_port;
                }

                if (banner && bannerText) {
                    bannerText.innerHTML = `Saved SSH Private Key auto-filled from tenant <strong>${data.tenant_id}</strong> on <strong>${host}</strong> (Port: <strong>${data.ssh_port}</strong>).`;
                    banner.classList.remove('hidden');
                }
            }
        } else {
            if (banner) banner.classList.add('hidden');
        }
    } catch (err) {
        console.warn('Failed to lookup server credentials:', err);
    }
}

function clearAutoFilledCredentials() {
    const credInput = document.getElementById('ssh_credential');
    const banner = document.getElementById('sshAutoCredentialMatchBanner');
    if (credInput) {
        credInput.value = '';
        delete credInput.dataset.autofilled;
    }
    if (banner) {
        banner.classList.add('hidden');
    }
}

async function testDedicatedServerConnection() {
    const mode = document.getElementById('server_deployment_mode').value;
    const host = document.getElementById('ssh_host').value.trim();
    const port = document.getElementById('ssh_port').value.trim();
    const username = document.getElementById('ssh_username').value.trim();
    const authType = document.getElementById('ssh_auth_type').value;
    const credential = document.getElementById('ssh_credential').value;
    const remotePath = document.getElementById('remote_app_path').value.trim();
    
    const statusBox = document.getElementById('serverConnectionStatusBox');
    const btnText = document.getElementById('btnTestServerText');
    const spinner = document.getElementById('btnTestServerSpinner');
    const btn = document.getElementById('btnTestServerConnection');
    
    if (mode === 'remote_ssh' && (!host || !username)) {
        statusBox.className = 'p-4 rounded-xl text-sm bg-red-50 text-red-800 border border-red-200';
        statusBox.innerHTML = '<i class="fas fa-exclamation-circle mr-2"></i> Please provide SSH Host and SSH Username before testing.';
        statusBox.classList.remove('hidden');
        return;
    }
    
    btn.disabled = true;
    btn.classList.add('opacity-75', 'cursor-not-allowed');
    btnText.textContent = 'Auditing Server...';
    spinner.classList.remove('hidden');
    statusBox.classList.add('hidden');
    
    try {
        const response = await fetch("{{ route('super-admin.tenants.test-server-connection') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                server_deployment_mode: mode,
                ssh_host: host,
                ssh_port: port,
                ssh_username: username,
                ssh_auth_type: authType,
                ssh_credential: credential,
                remote_app_path: remotePath,
            })
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            if (data.upgraded_auth_type === 'key' && data.upgraded_private_key) {
                document.getElementById('ssh_auth_type').value = 'key';
                document.getElementById('ssh_credential').value = data.upgraded_private_key;
                toggleSshAuthType();
            }

            const info = data.server_info || {};
            const keyBadge = data.key_injected ? `
                <div class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold ${data.is_reused ? 'bg-blue-100 text-blue-900 border border-blue-200' : 'bg-purple-100 text-purple-900 border border-purple-200'}">
                    <i class="fas ${data.is_reused ? 'fa-history' : 'fa-key'} mr-1.5 ${data.is_reused ? 'text-blue-600' : 'text-purple-600'}"></i>
                    ${data.is_reused ? 'Existing SSH Key Reused from Vault' : 'New SSH Key Generated & Injected'} 
                    <span class="ml-1.5 font-mono text-[11px] opacity-80">(${data.key_fingerprint || ''})</span>
                </div>
            ` : '';

            const panelBadge = info.hosting_panel ? `
                <div class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-300">
                    <i class="fas fa-server mr-1.5 text-slate-500"></i>Panel: <strong class="ml-1">${info.hosting_panel}</strong>
                </div>
            ` : '';

            const privilegeBadge = info.privilege_label ? `
                <div class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold ${info.is_preconfigured ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-indigo-100 text-indigo-800 border border-indigo-300'}">
                    <i class="fas ${info.is_preconfigured ? 'fa-shield-halved' : 'fa-user-shield'} mr-1.5 ${info.is_preconfigured ? 'text-emerald-600' : 'text-indigo-600'}"></i>${info.privilege_label}
                </div>
            ` : '';

            const preconfigNotice = info.is_preconfigured ? `
                <div class="mt-2.5 p-3 bg-emerald-50/90 border border-emerald-200 rounded-lg text-xs text-emerald-900 flex items-start space-x-2">
                    <i class="fas fa-info-circle text-emerald-600 mt-0.5 text-sm"></i>
                    <div class="space-y-1">
                        <strong class="font-semibold text-emerald-950">Pre-Configured Environment Detected:</strong>
                        <p class="text-emerald-800">${info.privilege_desc || 'VPS is managed by a hosting control panel. Application runs cleanly in user-space without root privilege.'}</p>
                        ${info.suggested_docroot ? `
                            <div class="mt-1 flex items-center space-x-2">
                                <span class="font-mono text-[11px] text-emerald-900">Suggested Document Root: <strong>${info.suggested_docroot}</strong></span>
                                <button type="button" onclick="document.getElementById('remote_app_path').value = '${info.suggested_docroot}'" class="px-2 py-0.5 bg-emerald-200 hover:bg-emerald-300 text-emerald-900 rounded text-[10px] font-semibold transition-colors">Apply</button>
                            </div>
                        ` : ''}
                    </div>
                </div>
            ` : '';

            statusBox.className = 'p-4 rounded-xl text-sm bg-emerald-50 text-emerald-800 border border-emerald-200 flex items-start space-x-3';
            statusBox.innerHTML = `
                <i class="fas fa-check-circle text-emerald-600 text-xl mt-0.5"></i>
                <div class="space-y-2 w-full">
                    <strong class="font-semibold text-emerald-900 text-sm">${data.message}</strong>
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        ${keyBadge}
                        ${panelBadge}
                        ${privilegeBadge}
                    </div>
                    ${preconfigNotice}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 text-xs text-emerald-800">
                        <div><span class="font-semibold">OS:</span> ${info.os || 'Linux'}</div>
                        <div><span class="font-semibold">PHP:</span> ${info.php_version || 'Detected'}</div>
                        <div><span class="font-semibold">Composer:</span> ${info.composer || 'OK'}</div>
                        <div><span class="font-semibold">Write Access:</span> ${info.writable ? '<span class="text-emerald-700 font-bold">Yes</span>' : '<span class="text-amber-700">Check path</span>'}</div>
                    </div>
                </div>
            `;
            statusBox.classList.remove('hidden');
        } else {
            statusBox.className = 'p-4 rounded-xl text-sm bg-red-50 text-red-800 border border-red-200 flex items-start space-x-3';
            statusBox.innerHTML = `
                <i class="fas fa-times-circle text-red-500 text-lg mt-0.5"></i>
                <div>
                    <strong class="font-semibold">Server Probe Failed!</strong>
                    <p class="text-xs text-red-700 mt-1">${data.message || 'Could not establish SSH session with remote host.'}</p>
                </div>
            `;
            statusBox.classList.remove('hidden');
        }
    } catch (err) {
        statusBox.className = 'p-4 rounded-xl text-sm bg-red-50 text-red-800 border border-red-200 flex items-start space-x-3';
        statusBox.innerHTML = `
            <i class="fas fa-times-circle text-red-500 text-lg mt-0.5"></i>
            <div>
                <strong class="font-semibold">Network / Connection Error</strong>
                <p class="text-xs text-red-700 mt-1">${err.message || 'An unexpected error occurred while communicating with the server probe.'}</p>
            </div>
        `;
        statusBox.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        btn.classList.remove('opacity-75', 'cursor-not-allowed');
        btnText.textContent = 'Test SSH & Server Environment';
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
        syncPlanCardsToSelect(planRadios[0].value);
    }
    
    // Initialize custom db fields state
    if (document.getElementById('use_custom_db')) {
        toggleCustomDbFields();
    }

    // Initialize dedicated server fields state
    if (document.getElementById('use_dedicated_server')) {
        toggleDedicatedServerFields();
    }

    // Initialize VIP Git repository if selected
    const gitRepoSelect = document.getElementById('git_repository_id');
    if (gitRepoSelect && gitRepoSelect.value) {
        handleGitRepoSelection(gitRepoSelect);
    }
    
    // Auto populate DB name & installation path when typing Tenant ID
    const idInput = document.getElementById('id');
    if (idInput) {
        idInput.addEventListener('blur', function() {
            const dbNameInput = document.getElementById('db_name');
            if (document.getElementById('use_custom_db').checked && dbNameInput && !dbNameInput.value) {
                autoFillDbName();
            }
            const remotePathInput = document.getElementById('remote_app_path');
            if (document.getElementById('use_dedicated_server')?.checked && remotePathInput && !remotePathInput.value) {
                autoFillRemotePath();
            }
        });
    }
});

// Sync Subscription Plan Select and Radio Cards
function syncPlanSelectToCards(selectedValue) {
    const radio = document.querySelector(`input[name="plan"][value="${selectedValue}"]`);
    if (radio) {
        radio.checked = true;
    }
    updatePlanDetails();
}

function syncPlanCardsToSelect(selectedValue) {
    const select = document.getElementById('plan_select');
    if (select) {
        select.value = selectedValue;
    }
    updatePlanDetails();
}

// Sync Storage Allocation Select and Radio Cards
function syncStorageSelectToCards(selectedValue) {
    const radio = document.querySelector(`input[name="storage_destination_id"][value="${selectedValue}"]`);
    if (radio) {
        radio.checked = true;
    }
}

function syncStorageCardsToSelect(selectedValue) {
    const select = document.getElementById('storage_destination_select');
    if (select) {
        select.value = selectedValue;
    }
}
</script>
@endsection
