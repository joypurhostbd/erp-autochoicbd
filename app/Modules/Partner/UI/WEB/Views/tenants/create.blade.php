@extends('partner::layouts.partner')

@section('title', 'Provision New Store')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('partner.tenants.index') }}" class="hover:underline">Customer Stores</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-semibold">Provision Store</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Provision New Customer Store</h1>
        </div>
        <a href="{{ route('partner.tenants.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors">
            &larr; Back to Stores
        </a>
    </div>

    <!-- Pre-Flight Feasibility Banner -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base font-bold shrink-0">
                <i class="fas fa-cubes"></i>
            </div>
            <div>
                <span class="text-xs text-slate-500 font-medium block">Available Tenant Quota</span>
                <span class="text-base font-black {{ $quotaRemaining > 0 ? 'text-slate-900' : 'text-rose-600' }}">
                    {{ $quotaRemaining }} store(s) available
                </span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base font-bold shrink-0">
                <i class="fas fa-wallet"></i>
            </div>
            <div>
                <span class="text-xs text-slate-500 font-medium block">Available Purchasing Power</span>
                <span class="text-base font-black text-slate-900">
                    ৳{{ number_format($purchasingPower, 2) }}
                </span>
                <span class="text-[11px] text-slate-400 block font-normal">(Wholesale fee: ৳{{ number_format($wholesaleCost, 2) }})</span>
            </div>
        </div>
    </div>

    @if($quotaRemaining <= 0)
        <div class="bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-2xl text-xs flex items-center gap-3">
            <i class="fas fa-exclamation-triangle text-amber-600 text-lg shrink-0"></i>
            <div>
                <span class="font-bold block">Quota Limit Reached</span>
                <span>You have reached your maximum allocated store quota. Please contact platform administration to increase your quota before provisioning new stores.</span>
            </div>
        </div>
    @endif

    <!-- Provisioning Form Card -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-2xs">
        <form method="POST" action="{{ route('partner.tenants.store') }}" class="space-y-6">
            @csrf

            <!-- Section 1: Store & Domain Identifiers -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-store text-blue-500 text-xs"></i> Store Identification
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tenant_id" class="block text-xs font-bold text-slate-700 mb-1">
                            Store ID (Subdomain slug) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="tenant_id" name="tenant_id" value="{{ old('tenant_id') }}" required
                            placeholder="e.g. rahimtraders"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 font-mono placeholder-slate-400 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                        <p class="text-[11px] text-slate-400 mt-1">Alphanumeric lowercase &amp; hyphens only.</p>
                    </div>

                    <div>
                        <label for="domain" class="block text-xs font-bold text-slate-700 mb-1">
                            Full Domain / FQDN <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="domain" name="domain" value="{{ old('domain') }}" required
                            placeholder="e.g. rahimtraders.maccpro.com"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 font-mono placeholder-slate-400 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                        <p class="text-[11px] text-slate-400 mt-1">Host domain that customers will use to log into this ERP instance.</p>
                    </div>
                </div>
            </div>

            <!-- Section 2: Retail Package -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-box-open text-purple-500 text-xs"></i> Retail Package Assignment
                </h3>

                <div>
                    <label for="partner_package_id" class="block text-xs font-bold text-slate-700 mb-1">
                        Package Plan <span class="text-rose-500">*</span>
                    </label>
                    <select id="partner_package_id" name="partner_package_id" required
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                        <option value="">Select an assembled package...</option>
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ old('partner_package_id') == $pkg->id ? 'selected' : '' }}>
                                {{ $pkg->name }} &mdash; ৳{{ number_format($pkg->retail_price, 2) }} / {{ $pkg->billing_period }} 
                                (Max: {{ $pkg->max_users ?? 'Unlimited' }} Users, {{ $pkg->max_products ?? 'Unlimited' }} Products)
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Section 3: Initial Administrator Credentials -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-user-shield text-emerald-500 text-xs"></i> Store Owner / Admin Credentials
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="admin_name" class="block text-xs font-bold text-slate-700 mb-1">
                            Admin Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="admin_name" name="admin_name" value="{{ old('admin_name', 'Store Owner') }}" required
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="admin_email" class="block text-xs font-bold text-slate-700 mb-1">
                            Admin Email <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" id="admin_email" name="admin_email" value="{{ old('admin_email') }}" required
                            placeholder="owner@clientbusiness.com"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="admin_password" class="block text-xs font-bold text-slate-700 mb-1">
                            Initial Password <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" id="admin_password" name="admin_password" required minlength="8"
                            placeholder="••••••••"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>
                </div>
            </div>

            <!-- Section 4: Optional Metadata -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-info-circle text-slate-400 text-xs"></i> Optional Information
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="contact_phone" class="block text-xs font-bold text-slate-700 mb-1">Customer Phone Number</label>
                        <input type="text" id="contact_phone" name="contact_phone" value="{{ old('contact_phone') }}"
                            placeholder="e.g. +8801700000000"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-bold text-slate-700 mb-1">Internal Notes</label>
                        <input type="text" id="notes" name="notes" value="{{ old('notes') }}"
                            placeholder="e.g. Onboarded via Dhaka Tech Expo"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>
                </div>
            </div>

            <!-- Submit Button Area -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <p class="text-xs text-slate-500">
                    Upon submission, <strong>৳{{ number_format($wholesaleCost, 2) }}</strong> wholesale fee will be reserved from your wallet.
                </p>

                <button type="submit"
                    class="px-6 py-2.5 rounded-xl text-white font-bold text-xs shadow-xs hover:brightness-110 active:brightness-95 transition-all flex items-center gap-2 cursor-pointer"
                    style="background-color: var(--partner-primary)">
                    <i class="fas fa-rocket"></i>
                    <span>Provision Store Instance</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
