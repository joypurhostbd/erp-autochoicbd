@extends('layouts.super-admin')

@section('title', 'Audit Logs')
@section('subtitle', 'Track who did what and when')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold mb-1">Audit Logs</h1>
                <p class="text-orange-100">Track super-admin actions across the system.</p>
            </div>
            <a href="{{ route('super-admin.settings') }}"
               class="px-4 py-2 bg-white text-orange-700 rounded-lg font-semibold hover:bg-orange-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Settings
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <form method="GET" action="{{ route('super-admin.settings.audit-logs') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search action, route, URL, user"
                   class="md:col-span-2 rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">

            <select name="method" class="rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                <option value="">Any Method</option>
                @foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method)
                    <option value="{{ $method }}" {{ request('method') === $method ? 'selected' : '' }}>{{ $method }}</option>
                @endforeach
            </select>

            <select name="status_code" class="rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                <option value="">Any Status</option>
                @foreach ([200, 201, 204, 400, 401, 403, 404, 422, 500] as $code)
                    <option value="{{ $code }}" {{ (string) request('status_code') === (string) $code ? 'selected' : '' }}>{{ $code }}</option>
                @endforeach
            </select>

            <div class="md:col-span-1 flex gap-2">
                <button type="submit" class="w-full px-4 py-2 bg-orange-500 text-white rounded-lg font-semibold hover:bg-orange-600 smooth-transition">
                    <i class="fas fa-search mr-1"></i>Filter
                </button>
                <a href="{{ route('super-admin.settings.audit-logs') }}"
                   class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold hover:bg-gray-200 smooth-transition">
                    Reset
                </a>
            </div>

            <input type="date"
                   name="date_from"
                   value="{{ request('date_from') }}"
                   class="rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">

            <input type="date"
                   name="date_to"
                   value="{{ request('date_to') }}"
                   class="rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-bold text-gray-900">Recent Activity</h2>
            <span class="text-sm text-gray-500">Showing {{ $auditLogs->total() }} log entries</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">When</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Who</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Action</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Method</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($auditLogs as $log)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">
                                {{ optional($log->created_at)->format('d M Y, h:i A') }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div class="font-medium">{{ $log->user_name ?? 'System' }}</div>
                                <div class="text-xs text-gray-500">{{ $log->user_email ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ ucwords($log->action) }}</td>
                            <td class="px-4 py-3 text-sm">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold bg-blue-100 text-blue-700">
                                    {{ $log->method }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                @php
                                    $status = $log->status_code ?? 0;
                                    $statusClass = $status >= 400
                                        ? 'bg-red-100 text-red-700'
                                        : 'bg-green-100 text-green-700';
                                @endphp
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold {{ $statusClass }}">
                                    {{ $status ?: '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 max-w-md">
                                <div class="truncate">{{ $log->route_name ?? '-' }}</div>
                                <div class="truncate">{{ $log->url }}</div>
                                <div class="truncate">IP: {{ $log->ip_address ?? '-' }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">
                                No audit logs found for the current filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-gray-100">
            {{ $auditLogs->links() }}
        </div>
    </div>
</div>
@endsection

