@extends('layouts.app')

@section('title', 'Edit Attendance')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 max-w-2xl mx-auto">
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('attendance.index', request()->only(['date_from', 'date_to', 'employee_id', 'page'])) }}" class="hover:text-orange-600 transition-colors font-medium">
            <i class="fas fa-arrow-left mr-1"></i> Timesheet
        </a>
        <span class="text-gray-300">/</span>
        <span class="text-gray-900 font-medium">Edit record</span>
    </nav>

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Edit Attendance</h1>
        <p class="mt-1.5 text-sm text-gray-500 flex items-center gap-2">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-gray-100 text-gray-700 font-medium">{{ $attendance->employee->full_name ?? 'Employee' }}</span>
            <span>{{ $attendance->date->format('l, F j, Y') }}</span>
        </p>
    </div>

    @if(session('success'))
        <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 px-4 py-3.5 flex items-center gap-3 shadow-sm">
            <i class="fas fa-check-circle text-emerald-500 text-lg"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 rounded-xl bg-red-50 border border-red-200/80 text-red-800 px-4 py-3.5 shadow-sm">
            <p class="font-semibold text-red-900 mb-2 flex items-center gap-2"><i class="fas fa-exclamation-circle"></i> Please fix the following:</p>
            <ul class="list-disc list-inside text-sm space-y-1">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
        <form action="{{ route('attendance.update', $attendance) }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PATCH')
            <input type="hidden" name="back" value="{{ route('attendance.index', request()->only(['date_from', 'date_to', 'employee_id', 'page'])) }}">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="clock_in" class="block text-sm font-semibold text-gray-700 mb-2">Clock In Time</label>
                    <input type="time" step="1" id="clock_in" name="clock_in" 
                        value="{{ old('clock_in', $attendance->clock_in ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i:s') : '') }}"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors sm:text-sm py-2.5 px-4">
                    <p class="mt-1 text-xs text-gray-400">Leave blank if employee did not clock in.</p>
                </div>

                <div>
                    <label for="clock_out" class="block text-sm font-semibold text-gray-700 mb-2">Clock Out Time</label>
                    <input type="time" step="1" id="clock_out" name="clock_out" 
                        value="{{ old('clock_out', $attendance->clock_out ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i:s') : '') }}"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors sm:text-sm py-2.5 px-4">
                    <p class="mt-1 text-xs text-gray-400">Leave blank if employee is currently active.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="status" class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                    <select id="status" name="status" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors sm:text-sm py-2.5 px-4">
                        <option value="present" {{ old('status', $attendance->status ?? 'present') === 'present' ? 'selected' : '' }}>Present</option>
                        <option value="late" {{ old('status', $attendance->status ?? 'present') === 'late' ? 'selected' : '' }}>Late</option>
                        <option value="half_day" {{ old('status', $attendance->status ?? 'present') === 'half_day' ? 'selected' : '' }}>Half Day</option>
                        <option value="absent" {{ old('status', $attendance->status ?? 'present') === 'absent' ? 'selected' : '' }}>Absent</option>
                        <option value="leave" {{ old('status', $attendance->status ?? 'present') === 'leave' ? 'selected' : '' }}>Leave</option>
                    </select>
                </div>

                <div>
                    <label for="break_minutes" class="block text-sm font-semibold text-gray-700 mb-2">Break (minutes)</label>
                    <input type="number" id="break_minutes" name="break_minutes" value="{{ old('break_minutes', $attendance->break_minutes ?? 0) }}" min="0" max="480"
                        class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors sm:text-sm py-2.5 px-4">
                </div>
            </div>

            <div>
                <label for="notes" class="block text-sm font-semibold text-gray-700 mb-2">Notes</label>
                <textarea id="notes" name="notes" rows="3"
                    class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors sm:text-sm py-2.5 px-4 resize-none"
                    placeholder="Optional notes for this record">{{ old('notes', $attendance->notes) }}</textarea>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors">
                    <i class="fas fa-save text-sm"></i> Save changes
                </button>
                <a href="{{ route('attendance.index', request()->only(['date_from', 'date_to', 'employee_id', 'page'])) }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
