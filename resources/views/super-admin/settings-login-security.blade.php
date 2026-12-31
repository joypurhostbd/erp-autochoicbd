@extends('layouts.super-admin')

@section('title', 'Login Security')
@section('subtitle', 'Login notifications and failed attempts')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-slate-600 to-slate-700 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold mb-1">Login Notifications & Failed Attempt Logs</h1>
                <p class="text-slate-100">Manage security alerts and monitor super-admin login activity.</p>
            </div>
            <a href="{{ route('super-admin.settings') }}"
               class="px-4 py-2 bg-white text-slate-700 rounded-lg font-semibold hover:bg-slate-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Settings
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <h2 class="text-lg font-bold text-gray-900 mb-3">
            <i class="fas fa-bell text-slate-600 mr-2"></i>Login Notifications (Email &amp; SMS)
        </h2>
        <form method="POST" action="{{ route('super-admin.settings.login-security.update') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Send email on successful super-admin login</label>
                    <select name="SUPER_ADMIN_LOGIN_NOTIFY_EMAIL" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                        <option value="true" {{ ($loginNotifyEnabled ?? false) ? 'selected' : '' }}>Enabled</option>
                        <option value="false" {{ !($loginNotifyEnabled ?? false) ? 'selected' : '' }}>Disabled</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Sent to the logged-in super-admin email.</p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Send email on failed super-admin login</label>
                    <select name="SUPER_ADMIN_FAILED_LOGIN_NOTIFY_EMAIL" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                        <option value="true" {{ ($failedLoginNotifyEnabled ?? false) ? 'selected' : '' }}>Enabled</option>
                        <option value="false" {{ !($failedLoginNotifyEnabled ?? false) ? 'selected' : '' }}>Disabled</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Only when the attempted email matches a super-admin account.</p>
                </div>
            </div>
            <div class="border-t border-gray-200 pt-4">
                <p class="text-sm font-semibold text-gray-700 mb-2"><i class="fas fa-sms text-slate-600 mr-1"></i>SMS alerts</p>
                <p class="text-xs text-gray-500 mb-3">SMS is sent only if Super Admin SMS is configured in <a href="{{ route('super-admin.settings') }}" class="text-slate-600 underline">Settings → SMS</a> and the phone number below is set.</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Phone number for SMS</label>
                        <input type="text" name="SUPER_ADMIN_NOTIFY_PHONE" value="{{ old('SUPER_ADMIN_NOTIFY_PHONE', $notifyPhone ?? '') }}"
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500"
                               placeholder="e.g. 8809617611040">
                        <p class="text-xs text-gray-500 mt-1">Digits only; include country code.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">SMS on successful login</label>
                        <select name="SUPER_ADMIN_LOGIN_NOTIFY_SMS" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="true" {{ ($loginNotifySmsEnabled ?? false) ? 'selected' : '' }}>Enabled</option>
                            <option value="false" {{ !($loginNotifySmsEnabled ?? false) ? 'selected' : '' }}>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">SMS on failed login</label>
                        <select name="SUPER_ADMIN_FAILED_LOGIN_NOTIFY_SMS" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="true" {{ ($failedLoginNotifySmsEnabled ?? false) ? 'selected' : '' }}>Enabled</option>
                            <option value="false" {{ !($failedLoginNotifySmsEnabled ?? false) ? 'selected' : '' }}>Disabled</option>
                        </select>
                    </div>
                </div>
            </div>
            <button type="submit" class="px-4 py-2 bg-slate-600 text-white rounded-lg font-semibold hover:bg-slate-700 smooth-transition">
                <i class="fas fa-save mr-1"></i>Save
            </button>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <form method="GET" action="{{ route('super-admin.settings.login-security') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <select name="status" class="rounded-lg border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500">
                <option value="">All Status</option>
                <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
            </select>
            <div class="md:col-span-3 flex gap-2">
                <button type="submit" class="px-4 py-2 bg-slate-600 text-white rounded-lg font-semibold hover:bg-slate-700 smooth-transition">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
                <a href="{{ route('super-admin.settings.login-security') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold hover:bg-gray-200 smooth-transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-lg font-bold text-gray-900">Login Activity Logs</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">When</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">User</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Result</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">IP</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($logs as $log)
                        @php
                            $isFailed = str_contains((string) $log->action, 'failed') || (int) ($log->status_code ?? 0) >= 400;
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">{{ optional($log->created_at)->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div class="font-medium">{{ $log->user_name ?? 'Unknown' }}</div>
                                <div class="text-xs text-gray-500">{{ $log->user_email ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold {{ $isFailed ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                                    {{ $isFailed ? 'Failed' : 'Success' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $log->ip_address ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                <div>{{ $log->action ?? '-' }}</div>
                                <div class="truncate max-w-md">{{ $log->route_name ?? '-' }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">No login activity found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($logs, 'links'))
            <div class="px-5 py-4 border-t border-gray-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

