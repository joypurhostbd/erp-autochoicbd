@extends('layouts.app')

@section('title', 'Attendance & Timesheet')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    {{-- Page header --}}
    <div class="sm:flex sm:items-center sm:justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Attendance & Timesheet</h1>
            <p class="mt-1.5 text-sm text-gray-500">View and filter clock in/out records by employee and date range.</p>
        </div>
        @hasPermission('attendance.clock')
        <div class="mt-4 sm:mt-0">
            <a href="{{ route('attendance.clock') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors">
                <i class="fas fa-clock"></i> Clock In / Out
            </a>
        </div>
        @endhasPermission
    </div>

    {{-- Filters card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-5 mb-6">
        <form method="GET" action="{{ route('attendance.index') }}" class="flex flex-wrap gap-4 items-end">
            <div class="min-w-[140px]">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Employee</label>
                <select name="employee_id" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2 px-3 text-sm">
                    <option value="">All employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>{{ $e->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[140px]">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Status</label>
                <select name="status" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2 px-3 text-sm">
                    <option value="">All statuses</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>Present</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>Late</option>
                    <option value="half_day" {{ request('status') === 'half_day' ? 'selected' : '' }}>Half Day</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>Absent</option>
                    <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>Leave</option>
                </select>
            </div>
            <div class="min-w-[140px]">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">From</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2 px-3 text-sm">
            </div>
            <div class="min-w-[140px]">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">To</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 py-2 px-3 text-sm">
            </div>
            <button type="submit" class="rounded-xl bg-gray-900 text-white px-4 py-2 text-sm font-medium hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors">
                Apply filters
            </button>
        </form>
    </div>

    {{-- Timesheet summary --}}
    @if(isset($timesheetTotals) && $timesheetTotals->sum() > 0)
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-5 mb-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
            <i class="fas fa-chart-pie text-gray-400"></i>
            Summary <span class="font-normal text-gray-500">({{ $dateFrom }} – {{ $dateTo }})</span>
        </h3>
        <div class="flex flex-wrap gap-3">
            @foreach($timesheetTotals as $empId => $totalMins)
                @if($totalMins > 0)
                    @php $emp = $employees->firstWhere('id', $empId); @endphp
                    <span class="inline-flex items-center gap-2 rounded-xl bg-gray-50 border border-gray-100 px-4 py-2.5 text-sm font-medium text-gray-800">
                        <span class="h-2 w-2 rounded-full bg-orange-500"></span>
                        {{ $emp ? $emp->full_name : 'Employee #'.$empId }}: <span class="tabular-nums font-semibold text-gray-900">{{ (int)($totalMins / 60) }}h {{ $totalMins % 60 }}m</span>
                    </span>
                @endif
            @endforeach
        </div>
    </div>
    @endif

    {{-- Timesheet table --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr class="bg-gray-50/80">
                        <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Employee</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Clock in</th>
                        <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Clock out</th>
                        <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Break</th>
                        <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                        <th scope="col" class="px-6 py-3.5 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        @hasPermission('attendance.manage')
                        <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                        @endhasPermission
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($attendances as $a)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $a->employee->full_name ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $a->date->format('M d, Y') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 tabular-nums">{{ $a->clock_in ? \Carbon\Carbon::parse($a->clock_in)->format('H:i') : '—' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 tabular-nums">{{ $a->clock_out ? \Carbon\Carbon::parse($a->clock_out)->format('H:i') : '—' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-600">{{ $a->break_minutes ?? 0 }} <span class="text-gray-400">min</span></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-gray-900 tabular-nums">
                            @if($a->total_minutes !== null)
                                @php $m = $a->total_minutes; @endphp
                                {{ (int)($m / 60) }}h {{ $m % 60 }}m
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            @php
                                $status = $a->status ?? 'present';
                                $badgeClasses = match($status) {
                                    'present' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
                                    'late' => 'bg-amber-50 text-amber-700 border-amber-200/60',
                                    'half_day' => 'bg-blue-50 text-blue-700 border-blue-200/60',
                                    'absent' => 'bg-rose-50 text-rose-700 border-rose-200/60',
                                    'leave' => 'bg-purple-50 text-purple-700 border-purple-200/60',
                                    default => 'bg-gray-50 text-gray-700 border-gray-200/60',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $badgeClasses }}">
                                {{ ucfirst(str_replace('_', ' ', $status)) }}
                            </span>
                        </td>
                        @hasPermission('attendance.manage')
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                            <a href="{{ route('attendance.edit', $a) }}?{{ http_build_query(request()->only(['date_from', 'date_to', 'employee_id', 'status', 'page'])) }}" class="inline-flex items-center gap-1.5 text-orange-600 hover:text-orange-700 font-medium">
                                <i class="fas fa-pen text-xs"></i> Edit
                            </a>
                        </td>
                        @endhasPermission
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->hasPermission('attendance.manage') ? 8 : 7 }}" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center gap-2 text-gray-400">
                                <i class="fas fa-calendar-times text-4xl"></i>
                                <p class="text-sm font-medium text-gray-500">No attendance records in this range.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/30">{{ $attendances->links() }}</div>
    </div>
</div>
@endsection
