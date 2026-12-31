@extends('partner::layouts.partner')

@section('title', 'Store: ' . $tenant->id)

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('partner.tenants.index') }}" class="hover:underline">Customer Stores</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-semibold">{{ $tenant->id }}</span>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">{{ $tenant->id }}</h1>
                @if($tenant->is_suspended)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 uppercase tracking-wider">
                        Suspended
                    </span>
                @elseif($tenant->is_active)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase tracking-wider">
                        Active
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 uppercase tracking-wider">
                        Inactive
                    </span>
                @endif
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-wrap items-center gap-2.5">
            <!-- 1-Click Support Launch -->
            <form method="POST" action="{{ route('partner.tenants.support', $tenant->id) }}" target="_blank">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold text-amber-900 bg-amber-400 hover:bg-amber-300 shadow-2xs transition-all cursor-pointer">
                    <i class="fas fa-headset"></i>
                    <span>Launch 1-Click Support</span>
                </button>
            </form>

            @if($tenant->is_suspended)
                <form method="POST" action="{{ route('partner.tenants.activate', $tenant->id) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow-2xs transition-all cursor-pointer">
                        <i class="fas fa-play"></i>
                        <span>Activate Store</span>
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('partner.tenants.suspend', $tenant->id) }}" onsubmit="return confirm('Are you sure you want to suspend this client store?');">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-500 text-white shadow-2xs transition-all cursor-pointer">
                        <i class="fas fa-pause"></i>
                        <span>Suspend Store</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Overview Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Details Column -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Store Configuration Card -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-circle-info text-blue-500 text-xs"></i> Store Profile
                </h3>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Store Subdomain / ID</dt>
                        <dd class="font-bold text-slate-900 font-mono text-sm mt-0.5">{{ $tenant->id }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Current Plan Package</dt>
                        <dd class="font-bold text-purple-700 text-sm mt-0.5">
                            {{ $currentPackage->name ?? $tenant->plan ?? 'Standard' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Store Administrator</dt>
                        <dd class="font-medium text-slate-800 mt-0.5">{{ $tenant->admin_name ?? 'Store Admin' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Administrator Email</dt>
                        <dd class="font-mono text-slate-800 mt-0.5">{{ $tenant->admin_email }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Customer Phone</dt>
                        <dd class="font-mono text-slate-800 mt-0.5">{{ $tenant->contact_phone ?? 'None' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Created Date</dt>
                        <dd class="text-slate-800 mt-0.5">{{ $tenant->created_at ? $tenant->created_at->format('M d, Y H:i') : 'N/A' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Resource Entitlements Card -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-sliders text-emerald-500 text-xs"></i> Effective Resource Limits
                </h3>

                @php
                    $limits = $tenant->resource_limits ?? [];
                @endphp
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Max Users</span>
                        <span class="text-lg font-black text-slate-900 mt-1 block">
                            {{ $limits['max_users'] ?? $currentPackage?->max_users ?? 'Unlimited' }}
                        </span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Max Products</span>
                        <span class="text-lg font-black text-slate-900 mt-1 block">
                            {{ $limits['max_products'] ?? $currentPackage?->max_products ?? 'Unlimited' }}
                        </span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Max Warehouses</span>
                        <span class="text-lg font-black text-slate-900 mt-1 block">
                            {{ $limits['max_warehouses'] ?? $currentPackage?->max_warehouses ?? 'Unlimited' }}
                        </span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Monthly Orders</span>
                        <span class="text-lg font-black text-slate-900 mt-1 block">
                            {{ $limits['max_orders_per_month'] ?? $currentPackage?->max_orders_per_month ?? 'Unlimited' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Domains Card -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-globe text-cyan-500 text-xs"></i> Store Domains
                </h3>

                <ul class="divide-y divide-slate-100 text-xs">
                    @forelse($tenant->domains as $d)
                        <li class="py-2.5 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-link text-slate-400 text-xs"></i>
                                <span class="font-mono font-bold text-slate-800">{{ $d->domain }}</span>
                            </div>
                            <a href="https://{{ $d->domain }}" target="_blank" class="text-blue-600 hover:underline font-semibold flex items-center gap-1">
                                <span>Visit Store</span>
                                <i class="fas fa-arrow-up-right-from-square text-[10px]"></i>
                            </a>
                        </li>
                    @empty
                        <li class="py-4 text-center text-slate-400">No domains associated.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <!-- Sidebar Actions Column -->
        <div class="space-y-6">
            <!-- Change Package Card -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-arrow-up-right-dots text-purple-500 text-xs"></i> Change Package
                </h3>

                <form method="POST" action="{{ route('partner.tenants.change-package', $tenant->id) }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="partner_package_id" class="block text-xs font-bold text-slate-700 mb-1">Select New Package</label>
                        <select id="partner_package_id" name="partner_package_id" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                            @foreach($packages as $pkg)
                                <option value="{{ $pkg->id }}" {{ $tenant->partner_package_id == $pkg->id ? 'selected' : '' }}>
                                    {{ $pkg->name }} (৳{{ number_format($pkg->retail_price, 0) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-bold text-slate-700 mb-1">Reason / Notes</label>
                        <input type="text" id="notes" name="notes" placeholder="e.g. Upgraded to Retail Pro"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <button type="submit" class="w-full py-2 px-4 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-700 text-white transition-colors cursor-pointer">
                        Update Store Package
                    </button>
                </form>
            </div>

            <!-- Support Troubleshooting Card -->
            <div class="bg-amber-50/70 border border-amber-200/80 rounded-2xl p-6 shadow-2xs space-y-3 text-xs">
                <div class="flex items-center gap-2 text-amber-900 font-bold">
                    <i class="fas fa-shield-halved text-amber-600"></i>
                    <span>Secure Support Mode</span>
                </div>
                <p class="text-amber-800 leading-relaxed">
                    Launching support gives your staff a 30-minute time-limited operational troubleshooting session inside this store. Sensitive financial ledgers and manager PINs remain strictly protected.
                </p>
                <form method="POST" action="{{ route('partner.tenants.support', $tenant->id) }}" target="_blank" class="pt-2">
                    @csrf
                    <input type="hidden" name="purpose" value="Investigating customer support ticket">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-400 text-slate-950 transition-colors shadow-xs cursor-pointer flex items-center justify-center gap-2">
                        <i class="fas fa-headset"></i>
                        <span>Start Support Session</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
