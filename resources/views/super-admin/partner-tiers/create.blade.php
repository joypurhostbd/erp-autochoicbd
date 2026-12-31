@extends('layouts.super-admin')

@section('title', 'Add Commercial Tier')

@section('content')
<div class="p-6 max-w-4xl mx-auto space-y-6" x-data="{
    name: '{{ old('name', '') }}',
    badgeColor: '{{ old('badge_color', 'blue') }}',
    defaultQuota: {{ old('default_max_tenants_quota', 10) }},
    discount: {{ old('min_wholesale_discount_percent', 0) }},
    getBadgeClasses() {
        const map = {
            'blue': 'bg-blue-50 text-blue-700 border-blue-200',
            'amber': 'bg-amber-50 text-amber-700 border-amber-200',
            'purple': 'bg-purple-50 text-purple-700 border-purple-200',
            'emerald': 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rose': 'bg-rose-50 text-rose-700 border-rose-200',
            'indigo': 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'cyan': 'bg-cyan-50 text-cyan-700 border-cyan-200',
            'slate': 'bg-slate-100 text-slate-800 border-slate-200'
        };
        return map[this.badgeColor] || map['slate'];
    }
}">
    <!-- Breadcrumb & Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('superadmin.partners.index') }}" class="hover:underline">Reseller Partners</a>
                <span>/</span>
                <a href="{{ route('superadmin.partner-tiers.index') }}" class="hover:underline">Commercial Tiers</a>
                <span>/</span>
                <span class="text-slate-700 font-semibold">Create</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Create Commercial Tier</h1>
            <p class="text-xs text-slate-500 mt-1">Define a new partner commercial level with default store quotas and margin guidelines.</p>
        </div>
        <a href="{{ route('superadmin.partner-tiers.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors">
            Cancel
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
            <div class="font-bold mb-1">Please correct the following errors:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Live Preview Card -->
    <div class="bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-2xl p-6 shadow-md">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Live Tier Card Preview</div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border shadow-2xs"
                      :class="getBadgeClasses()">
                    <i class="fas fa-award mr-1.5"></i>
                    <span x-text="name ? name : 'Tier Name Preview'"></span>
                </span>
                <span class="text-xs text-slate-300">
                    Quota: <strong class="text-white" x-text="defaultQuota"></strong> Stores
                </span>
            </div>
            <div class="text-xs text-slate-300">
                Wholesale Baseline Discount: <strong class="text-emerald-400" x-text="discount + '%'"></strong>
            </div>
        </div>
    </div>

    <!-- Create Form -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-2xs">
        <form method="POST" action="{{ route('superadmin.partner-tiers.store') }}" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 mb-1">Tier Display Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="name" name="name" x-model="name" required
                           placeholder="e.g. Diamond Partner, Enterprise Premier"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                </div>

                <div>
                    <label for="slug" class="block text-xs font-bold text-slate-700 mb-1">Machine Identifier Slug <span class="text-slate-400 font-normal">(optional, auto-generated)</span></label>
                    <input type="text" id="slug" name="slug" value="{{ old('slug') }}"
                           placeholder="e.g. diamond, enterprise-premier"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 font-mono focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                </div>

                <div>
                    <label for="default_max_tenants_quota" class="block text-xs font-bold text-slate-700 mb-1">Default Customer Stores Quota <span class="text-rose-500">*</span></label>
                    <input type="number" id="default_max_tenants_quota" name="default_max_tenants_quota" x-model.number="defaultQuota" min="1" max="100000" required
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    <span class="text-[11px] text-slate-400">Pre-filled automatically when onboarding a partner to this tier.</span>
                </div>

                <div>
                    <label for="min_wholesale_discount_percent" class="block text-xs font-bold text-slate-700 mb-1">Baseline Wholesale Discount (%) <span class="text-rose-500">*</span></label>
                    <input type="number" id="min_wholesale_discount_percent" name="min_wholesale_discount_percent" x-model.number="discount" min="0" max="100" required
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    <span class="text-[11px] text-slate-400">Standard wholesale margin benefit recommended for this tier.</span>
                </div>

                <div>
                    <label for="badge_color" class="block text-xs font-bold text-slate-700 mb-1">UI Badge Theme Color <span class="text-rose-500">*</span></label>
                    <select id="badge_color" name="badge_color" x-model="badgeColor" required
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                        <option value="slate">Slate (Default / Neutral)</option>
                        <option value="blue">Blue (Standard Tech)</option>
                        <option value="amber">Amber / Gold (High Value)</option>
                        <option value="purple">Purple / Platinum (Premier)</option>
                        <option value="emerald">Emerald (Growth / Eco)</option>
                        <option value="rose">Rose (Exclusive)</option>
                        <option value="indigo">Indigo (Enterprise)</option>
                        <option value="cyan">Cyan (Cloud Focus)</option>
                    </select>
                </div>

                <div>
                    <label for="sort_order" class="block text-xs font-bold text-slate-700 mb-1">Display Sort Order</label>
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', 50) }}" min="0" max="999"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">
                    <span class="text-[11px] text-slate-400">Order in dropdowns (lower numbers appear first).</span>
                </div>

                <div class="sm:col-span-2">
                    <label for="description" class="block text-xs font-bold text-slate-700 mb-1">Tier Qualifications & Description</label>
                    <textarea id="description" name="description" rows="3"
                              placeholder="Describe eligibility criteria, SLAs, or perks for this reseller commercial level..."
                              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-orange-500 focus:bg-white transition-colors">{{ old('description') }}</textarea>
                </div>

                <div class="sm:col-span-2 flex items-center gap-3 pt-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}
                           class="w-4 h-4 text-orange-600 rounded-sm border-slate-300 focus:ring-orange-500">
                    <label for="is_active" class="text-xs font-bold text-slate-700">
                        Enable this tier immediately for partner onboarding and tier upgrades
                    </label>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('superadmin.partner-tiers.index') }}" class="px-4 py-2.5 text-xs font-semibold text-slate-600 hover:text-slate-900">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-500 active:bg-orange-700 transition-all shadow-xs">
                    Save Commercial Tier
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
