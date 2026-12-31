@extends('layouts.client')

@section('title', 'Client Overview — Fleet Management')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Client Hub Overview</h1>
            <p class="text-xs text-slate-500 mt-0.5">Manage your stores, subscriptions, online renewals, and 1-click access.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('client.stores.index') }}" class="inline-flex items-center justify-center rounded-xl bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 text-xs font-bold shadow-xs transition-colors">
                <i class="fas fa-store mr-1.5"></i> View All Stores ({{ $total_stores }})
            </a>
        </div>
    </div>

    <!-- KPI Summary Cards (Flat Enterprise Theme) -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- 1. Total Stores Fleet -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">My Store Fleet</p>
                    <p class="text-2xl font-bold text-slate-900 font-mono">{{ $total_stores }} <span class="text-xs font-medium text-slate-500">Stores</span></p>
                </div>
                <div class="w-11 h-11 bg-orange-50 text-orange-700 rounded-xl border border-orange-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-store text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span class="inline-flex items-center text-emerald-700 font-semibold">
                    <i class="fas fa-circle-check mr-1"></i> {{ $active_stores }} Active
                </span>
                @if($trial_stores > 0)
                    <span class="inline-flex items-center text-amber-700 font-semibold">
                        <i class="fas fa-clock mr-1"></i> {{ $trial_stores }} Trial
                    </span>
                @endif
                @if($suspendedStores = $suspended_stores > 0)
                    <span class="inline-flex items-center text-rose-700 font-semibold">
                        <i class="fas fa-triangle-exclamation mr-1"></i> {{ $suspended_stores }} Suspended
                    </span>
                @endif
            </div>
        </div>

        <!-- 2. Monthly Commitment -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Monthly Subscription</p>
                    <p class="text-2xl font-bold text-slate-900 font-mono">৳ {{ number_format($monthly_billing_total, 2) }}</p>
                </div>
                <div class="w-11 h-11 bg-blue-50 text-blue-700 rounded-xl border border-blue-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-calendar-check text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>Active Plan Total</span>
                <span class="font-semibold text-slate-700">Auto-recurring</span>
            </div>
        </div>

        <!-- 3. Unpaid Invoices -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Pending Invoices</p>
                    <p class="text-2xl font-bold {{ $unpaid_invoices_count > 0 ? 'text-rose-700' : 'text-emerald-700' }} font-mono">
                        ৳ {{ number_format($unpaid_invoices_amount, 2) }}
                    </p>
                </div>
                <div class="w-11 h-11 {{ $unpaid_invoices_count > 0 ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }} rounded-xl border flex items-center justify-center shrink-0">
                    <i class="fas {{ $unpaid_invoices_count > 0 ? 'fa-file-invoice-dollar' : 'fa-check' }} text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span>{{ $unpaid_invoices_count }} invoice(s) due</span>
                <span class="font-semibold {{ $unpaid_invoices_count > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                    {{ $unpaid_invoices_count > 0 ? 'Payment Required' : 'All Settled' }}
                </span>
            </div>
        </div>

        <!-- 4. Security & Access -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Access Protocol</p>
                    <p class="text-2xl font-bold text-slate-900 font-mono">1-Click SSO</p>
                </div>
                <div class="w-11 h-11 bg-purple-50 text-purple-700 rounded-xl border border-purple-200 flex items-center justify-center shrink-0">
                    <i class="fas fa-key text-base"></i>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-2xs text-slate-500">
                <span class="text-emerald-700 font-semibold">● Ephemeral HMAC Token</span>
                <span>Encrypted</span>
            </div>
        </div>
    </div>

    <!-- My Stores & Outlets Fleet Section -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-700 border border-orange-200 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-store"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">My Stores &amp; Outlets</h3>
                    <p class="text-xs text-slate-500">Launch directly into your store workspaces or manage plan subscriptions</p>
                </div>
            </div>
            <a href="{{ route('client.stores.index') }}" class="text-xs font-bold text-orange-700 hover:text-orange-800 hover:underline">
                View All <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>

        @if($tenants->isEmpty())
            <div class="px-6 py-12 text-center text-slate-400">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-store-slash text-xl"></i>
                </div>
                <p class="text-sm font-bold text-slate-700">No Stores Linked Yet</p>
                <p class="text-xs text-slate-500 mt-1">Contact your administrator or create a new store subscription.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Store ID &amp; Name</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Domain URL</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Current Plan</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider">Status &amp; Renewal</th>
                            <th class="px-5 py-3.5 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100">
                        @foreach($tenants as $tenant)
                        @php
                            $primaryDomain = $tenant->domains->first()?->domain ?? ($tenant->id . '.local');
                            $planRecord = $tenant->plan ? $available_plans->firstWhere('slug', $tenant->plan) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <!-- Store ID & Name -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center font-bold text-xs shrink-0">
                                        <i class="fas fa-shop"></i>
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-900">
                                            {{ $tenant->admin_name ?: ucfirst($tenant->id) }}
                                        </div>
                                        <div class="text-2xs text-slate-500 font-mono">
                                            ID: {{ $tenant->id }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Domain URL -->
                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                <a href="http://{{ $primaryDomain }}" target="_blank" class="font-mono text-orange-700 hover:text-orange-800 hover:underline flex items-center">
                                    <i class="fas fa-external-link-alt text-3xs mr-1 text-slate-400"></i>
                                    {{ $primaryDomain }}
                                </a>
                            </td>

                            <!-- Plan -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-2xs font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                    <i class="fas fa-crown text-amber-500 mr-1 text-3xs"></i>
                                    {{ $planRecord->name ?? ucfirst($tenant->plan ?? 'Standard') }}
                                </span>
                                @if($planRecord)
                                    <span class="text-2xs text-slate-500 block mt-0.5 font-mono">৳ {{ number_format((float) $planRecord->price, 2) }}/mo</span>
                                @endif
                            </td>

                            <!-- Status & Renewal -->
                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                @if($tenant->is_suspended)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        ● Suspended
                                    </span>
                                @elseif($tenant->isOnTrial())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        ● Free Trial (Ends {{ $tenant->trial_ends_at?->format('M d, Y') }})
                                    </span>
                                @elseif($tenant->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        ● Active (Renews {{ $tenant->subscription_ends_at?->format('M d, Y') ?? 'Auto' }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        ○ Inactive
                                    </span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="px-5 py-4 whitespace-nowrap text-right space-x-1.5">
                                <a href="{{ route('client.stores.upgrade', $tenant->id) }}" 
                                   class="inline-flex items-center px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold border border-slate-200 transition-colors"
                                   title="Change Subscription Plan">
                                    <i class="fas fa-arrows-up-down mr-1 text-slate-500"></i> Plan
                                </a>
                                <a href="{{ route('client.stores.sso', $tenant->id) }}" 
                                   target="_blank"
                                   class="inline-flex items-center px-3 py-1.5 bg-orange-600 hover:bg-orange-700 text-white rounded-lg text-xs font-bold shadow-2xs transition-colors"
                                   title="1-Click Launch into Store Workspace">
                                    <i class="fas fa-arrow-up-right-from-square mr-1.5"></i> Launch Store
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Recent Invoices & Billing History Section -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Recent Invoices &amp; Subscriptions</h3>
                    <p class="text-xs text-slate-500">Subscription bills and transaction receipts</p>
                </div>
            </div>
        </div>

        @if($recent_invoices->isEmpty())
            <div class="px-6 py-8 text-center text-slate-400 text-xs">
                No invoices recorded for this account.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Invoice #</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Store / Plan</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider">Date</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-right">Amount</th>
                            <th class="px-5 py-3 text-2xs font-bold text-slate-600 uppercase tracking-wider text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($recent_invoices as $inv)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="px-5 py-3 font-mono font-bold text-slate-900">
                                #INV-{{ str_pad((string) $inv->id, 5, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="font-bold text-slate-900 block">{{ $inv->tenant_name ?: ($inv->tenant_id ?: 'Central Subscription') }}</span>
                                <span class="text-2xs text-slate-400 block">{{ $inv->plan_name ?: $inv->plan_slug }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $inv->invoice_date ? \Carbon\Carbon::parse($inv->invoice_date)->format('M d, Y') : $inv->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-bold text-slate-900">
                                ৳ {{ number_format((float) $inv->total_amount, 2) }}
                            </td>
                            <td class="px-5 py-3 text-center">
                                @if($inv->status === 'paid')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Paid
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        {{ ucfirst($inv->status ?? 'Unpaid') }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
