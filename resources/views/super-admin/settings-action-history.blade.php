@extends('layouts.super-admin')

@section('title', 'Action History')
@section('subtitle', 'Create, update, delete activity')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-teal-500 to-teal-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold mb-1">Action History</h1>
                <p class="text-teal-100">Track create, update, and delete actions.</p>
            </div>
            <a href="{{ route('super-admin.settings') }}"
               class="px-4 py-2 bg-white text-teal-700 rounded-lg font-semibold hover:bg-teal-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Settings
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <form method="GET" action="{{ route('super-admin.settings.action-history') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search action, route, URL, user"
                   class="md:col-span-3 rounded-lg border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
            <div class="flex gap-2">
                <button type="submit" class="w-full px-4 py-2 bg-teal-500 text-white rounded-lg font-semibold hover:bg-teal-600 smooth-transition">
                    <i class="fas fa-search mr-1"></i>Filter
                </button>
                <a href="{{ route('super-admin.settings.action-history') }}"
                   class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold hover:bg-gray-200 smooth-transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-bold text-gray-900">Recent Create / Update / Delete</h2>
            <span class="text-sm text-gray-500">History entries</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">When</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Who</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Action</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Route</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($actionHistories as $history)
                        @php
                            $routeName = (string) ($history->route_name ?? '');
                            $isDelete = $history->method === 'DELETE' || str_contains($routeName, '.destroy') || str_contains($routeName, '.delete');
                            $isUpdate = in_array($history->method, ['PUT', 'PATCH'], true) || str_contains($routeName, '.update');
                            $actionType = $isDelete ? 'Delete' : ($isUpdate ? 'Update' : 'Create');
                            $actionClass = $isDelete
                                ? 'bg-red-100 text-red-700'
                                : ($isUpdate ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700');
                            $status = (int) ($history->status_code ?? 0);
                            $statusClass = $status >= 400 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700';
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">{{ optional($history->created_at)->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <div class="font-medium">{{ $history->user_name ?? 'System' }}</div>
                                <div class="text-xs text-gray-500">{{ $history->user_email ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold {{ $actionClass }}">{{ $actionType }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $history->route_name ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold {{ $statusClass }}">{{ $status ?: '-' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">No create/update/delete history found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($actionHistories, 'links'))
            <div class="px-5 py-4 border-t border-gray-100">
                {{ $actionHistories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

