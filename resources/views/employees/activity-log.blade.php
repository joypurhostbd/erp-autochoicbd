@extends('layouts.app')

@section('title', 'Activity Log - ' . $employee->full_name)

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('employees.index') }}" class="hover:text-orange-600 transition-colors font-medium">
            <i class="fas fa-arrow-left mr-1"></i> Employees
        </a>
        <span class="text-gray-300">/</span>
        <a href="{{ route('employees.show', $employee->id) }}" class="hover:text-orange-600 transition-colors font-medium">{{ $employee->full_name }}</a>
        <span class="text-gray-300">/</span>
        <span class="text-gray-900 font-medium">Activity log</span>
    </nav>

    {{-- Page header --}}
    <div class="sm:flex sm:items-center sm:justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Activity log</h1>
            <p class="mt-1.5 text-sm text-gray-500">Shifts, clock in/out, and other recorded activities for <span class="font-medium text-gray-700">{{ $employee->full_name }}</span></p>
        </div>
        <div class="mt-4 sm:mt-0">
            <a href="{{ route('employees.show', $employee->id) }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2 transition-colors">
                <i class="fas fa-user"></i> View employee
            </a>
        </div>
    </div>

    {{-- Activity table card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr class="bg-gray-50/80">
                        <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date & time</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Action</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Description</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($logs as $log)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 tabular-nums">
                            <span class="font-medium text-gray-900">{{ $log->created_at->format('M d, Y') }}</span>
                            <span class="text-gray-400 mx-1">·</span>
                            <span>{{ $log->created_at->format('H:i') }}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @php
                                $actionStyles = [
                                    'shift_start' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'shift_end' => 'bg-gray-100 text-gray-800 border-gray-200',
                                    'clock_in' => 'bg-blue-50 text-blue-800 border-blue-200',
                                    'clock_out' => 'bg-orange-50 text-orange-800 border-orange-200',
                                    'employee_created' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'employee_updated' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                                ];
                                $actionIcons = [
                                    'shift_start' => 'fa-play',
                                    'shift_end' => 'fa-stop',
                                    'clock_in' => 'fa-sign-in-alt',
                                    'clock_out' => 'fa-sign-out-alt',
                                    'employee_created' => 'fa-user-plus',
                                    'employee_updated' => 'fa-user-edit',
                                ];
                                $style = $actionStyles[$log->action] ?? 'bg-gray-50 text-gray-800 border-gray-200';
                                $icon = $actionIcons[$log->action] ?? 'fa-circle';
                            @endphp
                            <span class="inline-flex items-center gap-2 rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $style }}">
                                <i class="fas {{ $icon }} text-[10px]"></i>
                                {{ str_replace('_', ' ', ucfirst($log->action)) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-700 max-w-md">{{ $log->description ?? '—' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $log->user->name ?? 'System' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center gap-3 text-gray-400">
                                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100">
                                    <i class="fas fa-history text-2xl text-gray-400"></i>
                                </span>
                                <p class="text-sm font-medium text-gray-500">No activity recorded yet.</p>
                                <p class="text-xs text-gray-400 max-w-sm">Shifts, clock in/out, and profile changes will appear here.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/30">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
