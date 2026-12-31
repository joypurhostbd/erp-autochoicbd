@extends('layouts.client')

@section('title', 'My Store Fleet — Stores & Outlets')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">My Stores &amp; Outlets</h1>
            <p class="text-xs text-slate-500 mt-0.5">Manage subscribed stores, launch POS/ERP workspaces, and view plan lifecycles.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('client.dashboard') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 px-3.5 py-2 text-xs font-semibold shadow-2xs transition-colors">
                <i class="fas fa-arrow-left mr-1.5"></i> Back to Overview
            </a>
        </div>
    </div>

    <!-- Stores Fleet Grid / Table -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($tenants as $tenant)
        @php
            $primaryDomain = $tenant->domains->first()?->domain ?? ($tenant->id . '.local');
            $planRecord = $tenant->plan ? $available_plans->firstWhere('slug', $tenant->plan) : null;
        @endphp
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-5 hover:border-slate-300 transition-colors flex flex-col justify-between">
            <div>
                <!-- Card Top: Store ID & Status -->
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 flex items-center justify-center font-bold text-sm shrink-0">
                            <i class="fas fa-store"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 leading-tight">
                                {{ $tenant->admin_name ?: ucfirst($tenant->id) }}
                            </h3>
                            <span class="text-2xs text-slate-400 font-mono">Store ID: {{ $tenant->id }}</span>
                        </div>
                    </div>

                    <!-- Status Pill -->
                    <div>
                        @if($tenant->is_suspended)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                Suspended
                            </span>
                        @elseif($tenant->isOnTrial())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                Free Trial
                            </span>
                        @elseif($tenant->is_active)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Active
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                Inactive
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Domain link -->
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 mb-4 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-slate-500 text-2xs font-semibold">
                        <span>Access Domain:</span>
                        <a href="http://{{ $primaryDomain }}" target="_blank" class="font-mono text-orange-700 hover:underline flex items-center">
                            {{ $primaryDomain }} <i class="fas fa-external-link-alt text-3xs ml-1"></i>
                        </a>
                    </div>
                    <div class="flex items-center justify-between text-slate-500 text-2xs font-semibold pt-1 border-t border-slate-200/60">
                        <span>Subscription Plan:</span>
                        <span class="font-bold text-slate-900 font-mono">
                            {{ $planRecord->name ?? ucfirst($tenant->plan ?? 'Custom') }}
                            @if($planRecord)
                                (৳ {{ number_format((float) $planRecord->price, 2) }}/mo)
                            @endif
                        </span>
                    </div>
                    @if($tenant->subscription_ends_at)
                    <div class="flex items-center justify-between text-slate-500 text-2xs font-semibold">
                        <span>Renewal Date:</span>
                        <span class="font-bold text-slate-700">{{ $tenant->subscription_ends_at->format('M d, Y') }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Card Bottom Actions -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                <a href="{{ route('client.stores.upgrade', $tenant->id) }}" 
                   class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 transition-colors">
                    <i class="fas fa-arrows-up-down mr-1.5 text-slate-500"></i> Plan Details
                </a>
                <a href="{{ route('client.stores.sso', $tenant->id) }}" 
                   target="_blank"
                   class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors">
                    <i class="fas fa-arrow-up-right-from-square mr-1.5"></i> Launch Store
                </a>
            </div>
        </div>
        @empty
        <div class="col-span-full bg-white rounded-xl border border-slate-200 p-12 text-center text-slate-400">
            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-store-slash text-xl"></i>
            </div>
            <p class="text-sm font-bold text-slate-700">No Stores Linked to Account</p>
            <p class="text-xs text-slate-500 mt-1">Contact your administrator or create a new store subscription.</p>
        </div>
        @endforelse
    </div>
</div>
@endsection
