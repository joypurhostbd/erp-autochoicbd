@extends('layouts.super-admin')

@section('title', 'IP & Session Logs')
@section('subtitle', 'IP tracking and session events')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold mb-1">IP Tracking & Session Logs</h1>
                <p class="text-indigo-100">Track login/logout and session-related events.</p>
            </div>
            <a href="{{ route('super-admin.settings') }}"
               class="px-4 py-2 bg-white text-indigo-700 rounded-lg font-semibold hover:bg-indigo-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Settings
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <form method="GET" action="{{ route('super-admin.settings.ip-session-logs') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search IP, action, user"
                   class="md:col-span-3 rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <div class="flex gap-2">
                <button type="submit" class="w-full px-4 py-2 bg-indigo-500 text-white rounded-lg font-semibold hover:bg-indigo-600 smooth-transition">
                    <i class="fas fa-search mr-1"></i>Filter
                </button>
                <a href="{{ route('super-admin.settings.ip-session-logs') }}"
                   class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold hover:bg-gray-200 smooth-transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-lg font-bold text-gray-900">Recent Security Sessions</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">When</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Who</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Session Event</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">IP Address</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Device / Browser</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($ipSessionLogs as $log)
                        @php
                            $eventAction = (string) ($log->action ?? '');
                            $eventRoute = (string) ($log->route_name ?? '');
                            $eventLabel = 'Session Activity';
                            $eventClass = 'bg-gray-100 text-gray-700';
                            if (str_contains($eventAction, 'login.failed')) {
                                $eventLabel = 'Login Failed';
                                $eventClass = 'bg-red-100 text-red-700';
                            } elseif (str_contains($eventAction, 'login') || str_contains($eventRoute, 'login')) {
                                $eventLabel = 'Login Success';
                                $eventClass = 'bg-green-100 text-green-700';
                            } elseif (str_contains($eventAction, 'logout') || str_contains($eventRoute, 'logout')) {
                                $eventLabel = 'Logout';
                                $eventClass = 'bg-yellow-100 text-yellow-700';
                            } elseif (str_contains($eventRoute, 'verify-master-password') || str_contains($eventRoute, 'tenants.access.post')) {
                                $eventLabel = 'Session Verification';
                                $eventClass = 'bg-blue-100 text-blue-700';
                            }
                            $rawAgent = (string) ($log->user_agent ?? '');
                            $agent = $rawAgent !== '' ? (strlen($rawAgent) > 80 ? substr($rawAgent, 0, 80) . '...' : $rawAgent) : '-';
                            $status = (int) ($log->status_code ?? 0);
                            $statusClass = $status >= 400 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700';
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">{{ optional($log->created_at)->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div class="font-medium">{{ $log->user_name ?? 'Unknown User' }}</div>
                                <div class="text-xs text-gray-500">{{ $log->user_email ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold {{ $eventClass }}">{{ $eventLabel }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $log->ip_address ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600 max-w-xs truncate" title="{{ $log->user_agent }}">{{ $agent }}</td>
                            <td class="px-4 py-3 text-sm">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold {{ $statusClass }}">{{ $status ?: '-' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">No IP/session logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($ipSessionLogs, 'links'))
            <div class="px-5 py-4 border-t border-gray-100">
                {{ $ipSessionLogs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

