@extends('layouts.super-admin')

@section('title', 'GDPR Compliance')
@section('subtitle', 'Data export and anonymization')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-slate-600 to-slate-700 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold mb-1">Data Export & Deletion (GDPR Compliance)</h1>
                <p class="text-slate-100">Export tenant personal data and anonymize sensitive fields when requested.</p>
            </div>
            <a href="{{ route('super-admin.settings') }}"
               class="px-4 py-2 bg-white text-slate-700 rounded-lg font-semibold hover:bg-slate-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Settings
            </a>
        </div>
    </div>

    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4">
        <p class="text-sm text-slate-800">
            <i class="fas fa-info-circle mr-1"></i>
            <strong>Export:</strong> download tenant profile only or full profile + invoice contact data in JSON.
            <strong class="ml-2">Deletion:</strong> performs GDPR-safe anonymization (PII redaction) and preserves operational records.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg border border-gray-100 p-4">
            <p class="text-xs text-gray-500 uppercase">All Tenants</p>
            <p class="text-2xl font-bold text-gray-900">{{ $summary['total_tenants'] ?? 0 }}</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-100 p-4">
            <p class="text-xs text-gray-500 uppercase">Filtered</p>
            <p class="text-2xl font-bold text-gray-900">{{ $summary['filtered_tenants'] ?? 0 }}</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-100 p-4">
            <p class="text-xs text-gray-500 uppercase">Active</p>
            <p class="text-2xl font-bold text-emerald-700">{{ $summary['active_tenants'] ?? 0 }}</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-100 p-4">
            <p class="text-xs text-gray-500 uppercase">Anonymized</p>
            <p class="text-2xl font-bold text-amber-700">{{ $summary['anonymized_tenants'] ?? 0 }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <form method="GET" action="{{ route('super-admin.settings.gdpr-compliance') }}" class="grid grid-cols-1 md:grid-cols-8 gap-3">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search tenant ID, email, phone, notes"
                   class="md:col-span-3 rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
            <select name="plan" class="rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                <option value="">All Plans</option>
                @foreach($planOptions as $plan)
                    <option value="{{ $plan }}" {{ request('plan') === $plan ? 'selected' : '' }}>{{ ucfirst($plan) }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                <option value="anonymized" {{ request('status') === 'anonymized' ? 'selected' : '' }}>Anonymized</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="w-full px-4 py-2 bg-slate-600 text-white rounded-lg font-semibold hover:bg-slate-700 smooth-transition">
                    <i class="fas fa-search mr-1"></i>Filter
                </button>
                <a href="{{ route('super-admin.settings.gdpr-compliance') }}"
                   class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold hover:bg-gray-200 smooth-transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-lg font-bold text-gray-900">Tenant GDPR Operations</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tenant</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Contact</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Domains</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Data Scope</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($tenants as $tenant)
                        @php
                            $tenantInvoiceStats = $invoiceStats[$tenant->id] ?? null;
                            $isAnonymized = str_contains((string) ($tenant->contact_email ?? ''), '@anonymized.local');
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div class="font-semibold flex items-center gap-2">
                                    {{ $tenant->id }}
                                    @if($isAnonymized)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800">Anonymized</span>
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500">Plan: {{ $tenant->plan ?: '-' }} | {{ $tenant->is_active ? 'Active' : 'Inactive' }}{{ $tenant->is_suspended ? ', Suspended' : '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div>{{ $tenant->contact_email ?: '-' }}</div>
                                <div class="text-xs text-gray-500">{{ $tenant->contact_phone ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 max-w-sm">
                                @if($tenant->domains->isEmpty())
                                    -
                                @else
                                    {{ $tenant->domains->pluck('domain')->implode(', ') }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                <div>Invoices: {{ (int) ($tenantInvoiceStats->total_invoices ?? 0) }}</div>
                                <div>Gross: {{ number_format((float) ($tenantInvoiceStats->gross_amount ?? 0), 2) }}</div>
                                <div>
                                    Last Invoice:
                                    {{ !empty($tenantInvoiceStats->last_invoice_at) ? \Carbon\Carbon::parse($tenantInvoiceStats->last_invoice_at)->format('d M Y') : '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <div class="flex flex-wrap gap-2 items-center">
                                    <a href="{{ route('super-admin.settings.gdpr-compliance.export', [$tenant->id, 'include_invoices' => 1]) }}"
                                       class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-600 text-white text-xs font-semibold hover:bg-slate-700">
                                        <i class="fas fa-download mr-1"></i>Export Full
                                    </a>
                                    <a href="{{ route('super-admin.settings.gdpr-compliance.export', [$tenant->id, 'include_invoices' => 0]) }}"
                                       class="inline-flex items-center px-3 py-1.5 rounded-lg bg-gray-600 text-white text-xs font-semibold hover:bg-gray-700">
                                        <i class="fas fa-file-export mr-1"></i>Profile Only
                                    </a>

                                    <form method="POST" action="{{ route('super-admin.settings.gdpr-compliance.anonymize', $tenant->id) }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="confirm" value="DELETE">
                                        <input type="text" name="confirm_tenant_id" placeholder="Type: {{ $tenant->id }}"
                                               class="rounded-lg border-gray-300 shadow-sm text-xs px-2 py-1 w-40">
                                        <input type="text" name="reason" placeholder="Reason (optional)"
                                               class="rounded-lg border-gray-300 shadow-sm text-xs px-2 py-1 w-44">
                                        <button type="submit"
                                                onclick="return confirm('Anonymize tenant personal data for {{ $tenant->id }}? This cannot be undone.');"
                                                class="inline-flex items-center px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700">
                                            <i class="fas fa-user-slash mr-1"></i>Anonymize
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">No tenants found for current filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-gray-100">
            {{ $tenants->links() }}
        </div>
    </div>
</div>
@endsection

