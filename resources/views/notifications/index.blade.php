@extends('layouts.app')

@section('title', 'Notification Box')

@section('content')
<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Notification Box</h1>
            <p class="mt-1 text-sm text-gray-500">System alerts from admin (renewal, resources, broadcasts, and more).</p>
        </div>
        <div class="flex items-center gap-2">
            @if(($notifications->total() ?? 0) > 0)
                <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 shadow-sm hover:bg-indigo-100">
                        <i class="fas fa-check-double mr-2"></i> Mark all as read
                    </button>
                </form>
            @endif
            <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i> Dashboard
            </a>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-blue-100 bg-blue-50/60 p-5 shadow-sm">
            <div class="flex items-center gap-2">
                <i class="fas fa-headset text-blue-600"></i>
                <h2 class="text-base font-semibold text-gray-900">Need Support?</h2>
            </div>
            <p class="mt-2 text-sm text-gray-600">Contact super admin directly or submit a support request from here.</p>
            <div class="mt-3 space-y-1 text-sm">
                <p class="text-gray-700">
                    <span class="font-semibold">Email:</span>
                    @if(!empty($supportEmail ?? ''))
                        <a class="text-blue-700 hover:underline" href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
                    @else
                        <span class="text-gray-500">Not configured</span>
                    @endif
                </p>
                <p class="text-gray-700">
                    <span class="font-semibold">Phone:</span>
                    @if(!empty($supportPhone ?? ''))
                        <a class="text-blue-700 hover:underline" href="tel:{{ $supportPhone }}">{{ $supportPhone }}</a>
                    @else
                        <span class="text-gray-500">Not configured</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-2">
                <i class="fas fa-paper-plane text-indigo-600"></i>
                <h2 class="text-base font-semibold text-gray-900">Send Support Request</h2>
            </div>
            <form class="mt-3 space-y-3" method="POST" action="{{ route('support.request.store') }}">
                @csrf
                <div>
                    <label for="support-subject" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Subject</label>
                    <input id="support-subject" type="text" name="subject" value="{{ old('subject') }}" required maxlength="255"
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                           placeholder="Short issue title">
                </div>
                <div>
                    <label for="support-message" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Message</label>
                    <textarea id="support-message" name="message" rows="4" required maxlength="5000"
                              class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                              placeholder="Describe your problem and what you need help with">{{ old('message') }}</textarea>
                </div>
                <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    <i class="fas fa-life-ring mr-2"></i> Send to Super Admin
                </button>
            </form>
        </div>
    </div>

    <div class="mb-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="border-b border-gray-100 bg-gray-50 px-6 py-3">
            <h3 class="text-sm font-semibold text-gray-900">Recent Support Requests</h3>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse(($supportRequests ?? collect()) as $requestItem)
                <div class="px-6 py-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-gray-900">{{ $requestItem->subject }}</p>
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold
                            {{ $requestItem->status === 'open' ? 'bg-amber-100 text-amber-700' : ($requestItem->status === 'replied' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">
                            {{ strtoupper($requestItem->status) }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Requested {{ optional($requestItem->created_at)->diffForHumans() }}</p>
                    @if(!empty($requestItem->admin_reply))
                        <div class="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800 whitespace-pre-line">
                            <span class="font-semibold">Super Admin Reply:</span> {{ $requestItem->admin_reply }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-gray-500">No support requests yet.</div>
            @endforelse
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="border-b border-gray-100 bg-gradient-to-r from-indigo-50 to-blue-50 px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100">
                        <i class="fas fa-bell text-indigo-600"></i>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Tenant Alerts</p>
                        <p class="text-xs text-gray-500">{{ $notifications->total() }} total item(s)</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="divide-y divide-gray-100">
            @forelse($notifications as $notification)
                <a href="{{ route('notifications.open', $notification) }}" class="block px-6 py-4 transition-colors {{ $notification->is_read ? 'hover:bg-gray-50' : 'bg-indigo-50/60 hover:bg-indigo-100/60' }}">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <h3 class="truncate text-sm font-semibold text-gray-900">{{ $notification->title }}</h3>
                                @if(!$notification->is_read)
                                    <span class="inline-flex h-2.5 w-2.5 rounded-full bg-indigo-500"></span>
                                @endif
                            </div>
                            <p class="mt-1 whitespace-pre-line text-sm text-gray-600">{{ $notification->message }}</p>
                            <div class="mt-2 flex items-center gap-3 text-xs text-gray-500">
                                <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 font-medium text-gray-700">{{ $notification->type }}</span>
                                <span><i class="far fa-clock mr-1"></i>{{ optional($notification->created_at)->diffForHumans() }}</span>
                            </div>
                        </div>
                        <i class="fas fa-arrow-right mt-1 text-xs text-gray-400"></i>
                    </div>
                </a>
            @empty
                <div class="px-6 py-12 text-center">
                    <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100">
                        <i class="fas fa-check-circle text-2xl text-emerald-500"></i>
                    </div>
                    <p class="text-sm font-semibold text-gray-900">No active alerts</p>
                    <p class="mt-1 text-xs text-gray-500">New system notifications will appear here.</p>
                </div>
            @endforelse
        </div>

        @if($notifications->hasPages())
            <div class="border-t border-gray-100 bg-gray-50 px-6 py-4">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
