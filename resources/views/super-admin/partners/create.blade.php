@extends('layouts.super-admin')

@section('title', 'Onboard Reseller Partner')

@section('content')
<div class="p-6 max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('superadmin.partners.index') }}" class="hover:underline">Reseller Partners</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-semibold">New Partner Onboarding</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Onboard New Reseller Partner</h1>
            <p class="text-xs text-slate-500 mt-1">Atomically provision commercial partner organization, wholesale contract envelope, prepaid wallet, and owner account.</p>
        </div>
        <a href="{{ route('superadmin.partners.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors">
            &larr; Back to Partners
        </a>
    </div>

    <!-- Onboarding Form -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-2xs">
        <form method="POST" action="{{ route('superadmin.partners.store') }}" class="space-y-8">
            @csrf

            <!-- Section 1: Partner Organization Profile -->
            <div x-data="{
                selectedTier: '{{ old('tier', (is_object($tiers->first()) ? ($tiers->first()->slug ?? ($tiers->first()->value ?? 'standard')) : 'standard')) }}',
                tierQuotas: {
                    @foreach($tiers as $t)
                        '{{ is_object($t) ? ($t->slug ?? ($t->value ?? '')) : (string) $t }}': {{ is_object($t) ? ($t->default_max_tenants_quota ?? 10) : 10 }},
                    @endforeach
                },
                quota: {{ old('max_tenants_quota', (is_object($tiers->first()) ? ($tiers->first()->default_max_tenants_quota ?? 10) : 10)) }},
                onTierChange(tierVal) {
                    if (this.tierQuotas[tierVal]) {
                        this.quota = this.tierQuotas[tierVal];
                    }
                }
            }">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-building text-orange-500 text-xs"></i> 1. Organization Profile
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-bold text-slate-700 mb-1">Partner Organization Name <span class="text-rose-500">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required
                               placeholder="e.g. Apex Cloud Solutions"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="slug" class="block text-xs font-bold text-slate-700 mb-1">Identifier Slug <span class="text-slate-400 font-normal">(leave blank for auto)</span></label>
                        <input type="text" id="slug" name="slug" value="{{ old('slug') }}"
                               placeholder="e.g. apex-cloud"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 font-mono focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="tier" class="block text-xs font-bold text-slate-700 mb-1">Partner Commercial Tier <span class="text-rose-500">*</span></label>
                        <select id="tier" name="tier" x-model="selectedTier" @change="onTierChange($event.target.value)" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                            @foreach($tiers as $tier)
                                @php
                                    $tierVal = is_object($tier) ? ($tier->slug ?? ($tier->value ?? '')) : (string) $tier;
                                    $tierName = is_object($tier) ? ($tier->name ?? (method_exists($tier, 'label') ? $tier->label() : ucfirst($tierVal))) : ucfirst($tierVal);
                                    $tierQuota = is_object($tier) ? ($tier->default_max_tenants_quota ?? 10) : 10;
                                @endphp
                                <option value="{{ $tierVal }}" {{ old('tier') === $tierVal ? 'selected' : '' }}>{{ $tierName }} (Quota: {{ $tierQuota }} stores)</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="contact_name" class="block text-xs font-bold text-slate-700 mb-1">Primary Contact Name</label>
                        <input type="text" id="contact_name" name="contact_name" value="{{ old('contact_name') }}"
                               placeholder="e.g. Tariq Rahman"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="contact_email" class="block text-xs font-bold text-slate-700 mb-1">Contact Email Address <span class="text-rose-500">*</span></label>
                        <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email') }}" required
                               placeholder="contact@apexcloud.com"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="contact_phone" class="block text-xs font-bold text-slate-700 mb-1">Contact Phone</label>
                        <input type="text" id="contact_phone" name="contact_phone" value="{{ old('contact_phone') }}"
                               placeholder="e.g. +8801700000000"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="notes" class="block text-xs font-bold text-slate-700 mb-1">Internal Notes</label>
                        <input type="text" id="notes" name="notes" value="{{ old('notes') }}"
                               placeholder="Special onboarding terms or enterprise notes..."
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="max_tenants_quota" class="block text-xs font-bold text-slate-700 mb-1">Max Customer Stores Quota <span class="text-rose-500">*</span></label>
                        <input type="number" id="max_tenants_quota" name="max_tenants_quota" x-model.number="quota" min="1" max="10000" required
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>
                </div>
            </div>

            <!-- Section 2: Initial Partner Owner Account -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-user-shield text-blue-500 text-xs"></i> 2. Initial Owner Account Credentials
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="owner_name" class="block text-xs font-bold text-slate-700 mb-1">Owner Full Name <span class="text-rose-500">*</span></label>
                        <input type="text" id="owner_name" name="owner_name" value="{{ old('owner_name') }}" required
                               placeholder="e.g. Tariq Rahman"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="owner_email" class="block text-xs font-bold text-slate-700 mb-1">Owner Login Email <span class="text-rose-500">*</span></label>
                        <input type="email" id="owner_email" name="owner_email" value="{{ old('owner_email') }}" required
                               placeholder="owner@partner.com"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="owner_password" class="block text-xs font-bold text-slate-700 mb-1">Initial Password <span class="text-rose-500">*</span></label>
                        <input type="password" id="owner_password" name="owner_password" required minlength="8"
                               placeholder="Minimum 8 characters"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>
                </div>
            </div>

            <!-- Section 3: Wholesale Contract Envelope -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-file-contract text-purple-500 text-xs"></i> 3. Wholesale Contract Envelope
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div class="sm:col-span-2">
                        <label for="platform_plan_id" class="block text-xs font-bold text-slate-700 mb-1">Base Platform Plan Template <span class="text-rose-500">*</span></label>
                        <select id="platform_plan_id" name="platform_plan_id" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" {{ old('platform_plan_id') == $plan->id ? 'selected' : '' }}>
                                    {{ $plan->name }} &mdash; ৳{{ number_format((float) $plan->price, 2) }} ({{ $plan->modules->count() }} modules)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="wholesale_price" class="block text-xs font-bold text-slate-700 mb-1">Wholesale Rate (৳) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" id="wholesale_price" name="wholesale_price" value="{{ old('wholesale_price', '900.00') }}" required min="0"
                               placeholder="900.00"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                        <p class="text-[10px] text-slate-400 mt-1">Platform cost charged to reseller per store.</p>
                    </div>

                    <div>
                        <label for="minimum_retail_price" class="block text-xs font-bold text-slate-700 mb-1">Min Retail Floor (৳) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" id="minimum_retail_price" name="minimum_retail_price" value="{{ old('minimum_retail_price', '1200.00') }}" required min="0"
                               placeholder="1200.00"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                        <p class="text-[10px] text-slate-400 mt-1">Price protection floor.</p>
                    </div>

                    <div>
                        <label for="maximum_retail_discount_percent" class="block text-xs font-bold text-slate-700 mb-1">Max Retail Discount (%)</label>
                        <input type="number" id="maximum_retail_discount_percent" name="maximum_retail_discount_percent" value="{{ old('maximum_retail_discount_percent', 20) }}" min="0" max="100" required
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="billing_frequency" class="block text-xs font-bold text-slate-700 mb-1">Billing Frequency</label>
                        <select id="billing_frequency" name="billing_frequency" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                            <option value="monthly" {{ old('billing_frequency') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                            <option value="yearly" {{ old('billing_frequency') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-2">Licensed Platform Modules</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
                            @foreach($modules as $mod)
                                <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                                    <input type="checkbox" name="allowed_modules[]" value="{{ $mod->slug }}" checked class="rounded text-orange-600 focus:ring-orange-500">
                                    <span class="capitalize">{{ $mod->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 4: Initial Financials & Wallet -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-wallet text-emerald-500 text-xs"></i> 4. Initial Financials & Overdraft Credit
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="initial_credit_balance" class="block text-xs font-bold text-slate-700 mb-1">Initial Prepaid Deposit (৳)</label>
                        <input type="number" step="0.01" id="initial_credit_balance" name="initial_credit_balance" value="{{ old('initial_credit_balance', '0.00') }}" min="0"
                               placeholder="0.00"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                        <p class="text-[10px] text-slate-400 mt-1">Funds pre-loaded into partner's wholesale wallet.</p>
                    </div>

                    <div>
                        <label for="credit_limit" class="block text-xs font-bold text-slate-700 mb-1">Overdraft Credit Limit (৳)</label>
                        <input type="number" step="0.01" id="credit_limit" name="credit_limit" value="{{ old('credit_limit', '0.00') }}" min="0"
                               placeholder="0.00"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                        <p class="text-[10px] text-slate-400 mt-1">Allowable negative balance buffer for renewals.</p>
                    </div>
                </div>
            </div>

            <!-- Submit Section -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('superadmin.partners.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-500 active:bg-orange-700 transition-all shadow-xs flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-check"></i>
                    <span>Onboard & Provision Partner</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
