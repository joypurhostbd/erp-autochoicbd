@extends('layouts.super-admin')

@section('title', 'Reseller Support Sessions Audit')

@section('content')
<div class="p-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('superadmin.partners.index') }}" class="hover:underline">Reseller Partners</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-semibold">Support Audit</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Reseller Support Sessions Audit</h1>
            <p class="text-xs text-slate-500 mt-1">Platform-wide surveillance, access logs, and central kill-switch for reseller staff impersonation into client stores.</p>
        </div>
        <a href="{{ route('superadmin.partners.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors">
            &larr; Back to Partners
        </a>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('superadmin.partners.support-sessions') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <input type="text" name="tenant_id" value="{{ request('tenant_id') }}" placeholder="Filter by store ID (e.g. shop-1)..."
                       class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden">
            </div>
            <div>
                <select name="status" class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                    <option value="revoked" {{ request('status') === 'revoked' ? 'selected' : '' }}>Revoked</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition-colors">Filter</button>
                @if(request()->hasAny(['tenant_id', 'status']))
                    <a href="{{ route('superadmin.partners.support-sessions') }}" class="px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Sessions Audit Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-5">Session ID</th>
                        <th class="py-3.5 px-4">Partner Organization</th>
                        <th class="py-3.5 px-4">Support Agent</th>
                        <th class="py-3.5 px-4">Target Store</th>
                        <th class="py-3.5 px-4">Purpose / Ticket</th>
                        <th class="py-3.5 px-4">Started / Expires</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Kill Switch</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sessions as $sess)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-5 font-mono text-[11px] text-slate-900 font-bold">
                                {{ substr($sess->session_token_id, 0, 16) }}...
                            </td>
                            <td class="py-3.5 px-4">
                                @if($sess->partner)
                                    <a href="{{ route('superadmin.partners.show', $sess->partner->id) }}" class="font-bold text-slate-900 hover:underline">
                                        {{ $sess->partner->name }}
                                    </a>
                                @else
                                    <span class="text-slate-400">Partner #{{ $sess->partner_id }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div>{{ $sess->partnerUser?->name ?: 'Staff ID: ' . $sess->partner_user_id }}</div>
                                <span class="text-[11px] text-slate-400">{{ $sess->partnerUser?->email }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                {{ $sess->tenant_id }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 max-w-xs truncate" title="{{ $sess->purpose }}">
                                <div>{{ $sess->purpose }}</div>
                                @if($sess->support_ticket_id)
                                    <span class="text-[10px] text-purple-600 font-bold">#{{ $sess->support_ticket_id }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-[11px] text-slate-500">
                                <div>{{ $sess->started_at ? $sess->started_at->format('M d, H:i') : 'N/A' }}</div>
                                <span class="text-slate-400">Exp: {{ $sess->expires_at ? $sess->expires_at->format('M d, H:i') : 'N/A' }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($sess->status->value === 'active')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> Active
                                    </span>
                                @elseif($sess->status->value === 'revoked')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span> Revoked
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 capitalize">
                                        {{ $sess->status->value }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                @if($sess->status->value === 'active')
                                    <form method="POST" action="{{ route('superadmin.partners.support-sessions.revoke', $sess->session_token_id) }}" onsubmit="return confirm('Kill this support session immediately?');">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 transition-colors cursor-pointer shadow-2xs">
                                            Kill Session
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <i class="fas fa-headset text-3xl mb-3 block text-slate-300"></i>
                                <span class="text-sm font-semibold">No support sessions recorded.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sessions->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $sessions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
