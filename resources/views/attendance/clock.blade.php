@extends('layouts.app')

@section('title', 'Clock In / Out')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 max-w-xl mx-auto">
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
        <a href="{{ route('attendance.index') }}" class="hover:text-orange-600 transition-colors font-medium">
            <i class="fas fa-arrow-left mr-1"></i> Timesheet
        </a>
        <span class="text-gray-300">/</span>
        <span class="text-gray-900 font-medium">Clock In / Out</span>
    </nav>

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Clock In / Out</h1>
        <p class="mt-1.5 text-sm text-gray-500">Record your attendance for today. Select your name and action.</p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden">
        <form action="{{ route('attendance.store-clock') }}" method="POST" class="p-6 space-y-6">
            @csrf

            <div>
                <label for="employee_id" class="block text-sm font-semibold text-gray-700 mb-2">Employee</label>
                <select id="employee_id" name="employee_id" required
                    class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors sm:text-sm py-2.5 px-4 bg-gray-50/50">
                    <option value="">Select employee</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ $linkedEmployee && $linkedEmployee->id == $e->id ? 'selected' : '' }}>{{ $e->full_name }} ({{ $e->employee_id }})</option>
                    @endforeach
                </select>
            </div>

            @php $action = old('action', 'clock_in'); @endphp
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">Action</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="relative flex cursor-pointer rounded-xl border-2 p-4 transition-all {{ $action === 'clock_in' ? 'border-emerald-500 bg-emerald-50/80 ring-2 ring-emerald-500/20' : 'border-gray-200 hover:border-gray-300' }} focus-within:ring-2 focus-within:ring-orange-500/20">
                        <input type="radio" name="action" value="clock_in" class="sr-only" {{ $action === 'clock_in' ? 'checked' : '' }}>
                        <span class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                                <i class="fas fa-sign-in-alt"></i>
                            </span>
                            <span class="text-sm font-semibold text-gray-900">Clock In</span>
                        </span>
                    </label>
                    <label class="relative flex cursor-pointer rounded-xl border-2 p-4 transition-all {{ $action === 'clock_out' ? 'border-orange-500 bg-orange-50/80 ring-2 ring-orange-500/20' : 'border-gray-200 hover:border-gray-300' }} focus-within:ring-2 focus-within:ring-orange-500/20">
                        <input type="radio" name="action" value="clock_out" class="sr-only" {{ $action === 'clock_out' ? 'checked' : '' }}>
                        <span class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-orange-100 text-orange-600">
                                <i class="fas fa-sign-out-alt"></i>
                            </span>
                            <span class="text-sm font-semibold text-gray-900">Clock Out</span>
                        </span>
                    </label>
                </div>
            </div>

            <div>
                <label for="notes" class="block text-sm font-semibold text-gray-700 mb-2">Notes <span class="font-normal text-gray-400">(optional)</span></label>
                <input type="text" name="notes" id="notes" value="{{ old('notes') }}"
                    class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors sm:text-sm py-2.5 px-4"
                    placeholder="e.g. Late arrival, early leave">
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-colors">
                    <i class="fas fa-clock text-sm"></i> Submit
                </button>
                <a href="{{ route('attendance.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
