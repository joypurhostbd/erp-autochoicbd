@extends('layouts.app')

@section('title', 'Manager PIN Override Logs')

@section('content')
<div class="max-w-7xl mx-auto">
    {{-- Page Header --}}
    <div class="mb-6">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-amber-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-history text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Manager PIN Override Logs</h1>
                    <p class="text-sm text-gray-600 mt-1">View all PIN override actions and audit trail</p>
                </div>
            </div>
            <a href="{{ route('settings.manager-pin') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border-2 border-gray-200 bg-white text-gray-700 font-semibold hover:border-orange-400 hover:bg-orange-50 hover:text-orange-700 transition-all duration-200 shadow-sm">
                <i class="fas fa-arrow-left text-orange-500"></i>
                <span>Back to Settings</span>
            </a>
        </div>
    </div>

    {{-- Filters Card --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-slate-50 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-filter text-orange-500"></i>
                Filter Logs
            </h2>
            <p class="text-sm text-gray-500 mt-1">Narrow down results by action type or date range</p>
        </div>
        <div class="p-6">
            <form method="GET" action="{{ route('settings.manager-pin.logs') }}" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label for="action_type" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-tag text-gray-400 mr-1"></i> Action Type
                        </label>
                        <select name="action_type" id="action_type" class="block w-full rounded-lg border-2 border-gray-200 px-4 py-2.5 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors sm:text-sm">
                            <option value="">All Actions</option>
                            @foreach($actionTypes as $key => $label)
                                <option value="{{ $key }}" {{ request('action_type') == $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-calendar-alt text-gray-400 mr-1"></i> Date From
                        </label>
                        <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}"
                            class="block w-full rounded-lg border-2 border-gray-200 px-4 py-2.5 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors sm:text-sm">
                    </div>
                    <div>
                        <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-calendar-check text-gray-400 mr-1"></i> Date To
                        </label>
                        <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}"
                            class="block w-full rounded-lg border-2 border-gray-200 px-4 py-2.5 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors sm:text-sm">
                    </div>
                    <div class="flex items-end gap-2">
                        <a href="{{ route('settings.manager-pin.logs') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border-2 border-gray-200 text-gray-700 font-medium hover:bg-gray-50 transition-colors text-sm">
                            <i class="fas fa-times"></i>
                            Clear
                        </a>
                        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 shadow-md hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-search"></i>
                            Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Logs Table Card --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 bg-gradient-to-r from-amber-50 to-orange-50 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-list-alt text-amber-500"></i>
                Override History
                @if($overrides->total() > 0)
                    <span class="text-sm font-normal text-gray-500">({{ $overrides->total() }} {{ Str::plural('record', $overrides->total()) }})</span>
                @endif
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-4 pl-6 pr-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <i class="fas fa-clock mr-1 text-gray-400"></i>Date/Time
                        </th>
                        <th scope="col" class="px-4 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Action</th>
                        <th scope="col" class="px-4 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Reference</th>
                        <th scope="col" class="px-4 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">User</th>
                        <th scope="col" class="px-4 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Manager</th>
                        <th scope="col" class="px-4 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">PIN</th>
                        <th scope="col" class="px-4 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Reason</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($overrides as $override)
                    <tr class="hover:bg-orange-50/30 transition-colors">
                        <td class="whitespace-nowrap py-4 pl-6 pr-3 text-sm text-gray-600">
                            <span class="font-medium">{{ $override->created_at->format('M d, Y') }}</span>
                            <br>
                            <span class="text-gray-500">{{ $override->created_at->format('H:i:s') }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            @php
                                $actionColors = [
                                    'discount' => 'bg-amber-100 text-amber-800',
                                    'refund' => 'bg-rose-100 text-rose-800',
                                    'delete_item' => 'bg-red-100 text-red-800',
                                    'price_change' => 'bg-blue-100 text-blue-800',
                                    'force_checkout' => 'bg-emerald-100 text-emerald-800',
                                    'override_limit' => 'bg-purple-100 text-purple-800',
                                    'view_dashboard' => 'bg-indigo-100 text-indigo-800',
                                    'view_income' => 'bg-teal-100 text-teal-800',
                                    'view_sales_orders' => 'bg-cyan-100 text-cyan-800',
                                    'view_pdf' => 'bg-violet-100 text-violet-800',
                                    'other' => 'bg-gray-100 text-gray-800',
                                ];
                                $color = $actionColors[$override->action_type] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-semibold {{ $color }}">
                                {{ $actionTypes[$override->action_type] ?? ucfirst(str_replace('_', ' ', $override->action_type)) }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                            @if($override->reference_type && $override->reference_id)
                                <span class="font-mono">{{ class_basename($override->reference_type) }} #{{ $override->reference_id }}</span>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                            {{ optional($override->user)->name ?? ($override->user_id ?: 'System') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                            {{ optional($override->manager)->name ?? ($override->manager_id ?: 'N/A') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-sm font-mono text-gray-600">
                            {{ $override->pin_used ? '****' . $override->pin_used : '—' }}
                        </td>
                        <td class="px-4 py-4 text-sm text-gray-600 max-w-xs">
                            <span class="block truncate max-w-[200px]" title="{{ $override->reason ?? '' }}">{{ $override->reason ?? '—' }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center justify-center text-gray-400">
                                <i class="fas fa-inbox text-5xl mb-3 text-gray-300"></i>
                                <p class="text-base font-medium text-gray-500">No PIN override logs found</p>
                                <p class="text-sm text-gray-400 mt-1">Logs will appear here when managers authorize restricted actions</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($overrides->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
            {{ $overrides->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
