@extends('layouts.super-admin')

@section('title', 'Support Requests')
@section('subtitle', 'Tenant support inbox and replies')

@section('content')
<div class="space-y-6">
    @php
        $pageItems = $supportRequests->getCollection();
        $openCount = $pageItems->where('status', 'open')->count();
        $repliedCount = $pageItems->where('status', 'replied')->count();
        $closedCount = $pageItems->where('status', 'closed')->count();
    @endphp

    <div class="rounded-2xl bg-gradient-to-r from-indigo-600 via-violet-600 to-purple-600 p-6 text-white shadow-lg">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl md:text-3xl font-bold">Support Requests Inbox</h2>
                <p class="mt-1 text-sm text-indigo-100">Track tenant issues, send replies, and update ticket status in one place.</p>
            </div>
            <a href="{{ route('super-admin.settings.notifications-communication') }}"
               class="inline-flex items-center rounded-lg border border-white/40 bg-white/10 px-4 py-2 text-sm font-semibold text-white hover:bg-white/20">
                <i class="fas fa-bell mr-2"></i>Notifications Center
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="rounded-xl border border-indigo-100 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Current Page Tickets</p>
            <p class="mt-2 text-2xl font-bold text-indigo-700">{{ $pageItems->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Total all pages: {{ $supportRequests->total() }}</p>
        </div>
        <div class="rounded-xl border border-amber-100 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Open</p>
            <p class="mt-2 text-2xl font-bold text-amber-700">{{ $openCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Needs action</p>
        </div>
        <div class="rounded-xl border border-emerald-100 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Replied</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">{{ $repliedCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Waiting tenant response</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Closed</p>
            <p class="mt-2 text-2xl font-bold text-slate-700">{{ $closedCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Resolved tickets</p>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/80">
            <h3 class="text-sm font-semibold text-gray-900">Incoming Requests</h3>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($supportRequests as $item)
                <div class="p-5 hover:bg-gray-50/60 transition-colors">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-base font-semibold text-gray-900 truncate">{{ $item->subject }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px]">
                                <span class="inline-flex items-center rounded-md bg-indigo-100 px-2 py-1 font-semibold text-indigo-700">
                                    Tenant: {{ $item->tenant_id }}
                                </span>
                                @if(!empty($item->requester_email))
                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-1 font-medium text-gray-700">
                                        {{ $item->requester_email }}
                                    </span>
                                @endif
                                <span class="text-gray-500">Created {{ optional($item->created_at)->diffForHumans() }}</span>
                                @if($item->replied_at)
                                    <span class="text-gray-500">| Replied {{ optional($item->replied_at)->diffForHumans() }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold
                            {{ $item->status === 'open' ? 'bg-amber-100 text-amber-800' : ($item->status === 'replied' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700') }}">
                            {{ strtoupper($item->status) }}
                        </span>
                    </div>

                    <div class="mt-3 rounded-lg bg-gray-50 px-3 py-2.5 text-sm text-gray-700 whitespace-pre-line border border-gray-100">{{ $item->message }}</div>

                    @if(!empty($item->admin_reply))
                        <div class="mt-3 rounded-lg bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800 whitespace-pre-line border border-emerald-100">
                            <span class="font-semibold">Previous reply:</span> {{ $item->admin_reply }}
                        </div>
                    @endif

                    <form class="mt-4 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-3" method="POST" action="{{ route('super-admin.support-requests.reply', $item) }}">
                        @csrf
                        <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Reply to tenant</label>
                        <textarea name="admin_reply" rows="3" required maxlength="5000"
                                  class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                  placeholder="Write your support reply..."></textarea>
                        <div class="flex flex-wrap items-center gap-2">
                            <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="replied">Mark as Replied</option>
                                <option value="closed">Mark as Closed</option>
                            </select>
                            <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                <i class="fas fa-reply mr-2"></i> Send Reply
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="p-12 text-center">
                    <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100">
                        <i class="fas fa-circle-check text-2xl text-emerald-500"></i>
                    </div>
                    <p class="text-sm font-semibold text-gray-900">No support requests found.</p>
                    <p class="mt-1 text-xs text-gray-500">New tenant tickets will appear here automatically.</p>
                </div>
            @endforelse
        </div>
        @if($supportRequests->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/80">
                {{ $supportRequests->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

