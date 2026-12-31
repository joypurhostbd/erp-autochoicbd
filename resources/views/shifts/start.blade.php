@extends('layouts.app')

@section('title', 'Start Shift')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 max-w-lg">
    <div class="mb-6">
        <a href="{{ route('shifts.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700"><i class="fas fa-arrow-left mr-1"></i> Back to Shifts</a>
        <h1 class="text-2xl font-semibold text-gray-900 mt-2">Start Shift</h1>
        <p class="mt-1 text-sm text-gray-600">Record shift start and opening cash float.</p>
    </div>

    @if(session('error'))
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3">{{ session('error') }}</div>
    @endif

    <form action="{{ route('shifts.store-start') }}" method="POST" class="bg-white shadow-sm border border-gray-200 rounded-lg p-6">
        @csrf
        <div class="space-y-4">
            <div>
                <label for="employee_id" class="block text-sm font-medium text-gray-700">Employee *</label>
                <select id="employee_id" name="employee_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    <option value="">Select employee</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" {{ $linkedEmployee && $linkedEmployee->id == $e->id ? 'selected' : '' }}>{{ $e->full_name }} ({{ $e->employee_id }})</option>
                    @endforeach
                </select>
                @error('employee_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cash_float_open" class="block text-sm font-medium text-gray-700">Opening cash float (BDT) *</label>
                <input type="number" step="0.01" min="0" name="cash_float_open" id="cash_float_open" value="{{ old('cash_float_open', '0') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                @error('cash_float_open')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="notes" class="block text-sm font-medium text-gray-700">Notes (optional)</label>
                <textarea name="notes" id="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="mt-6 flex gap-3">
            <button type="submit" class="inline-flex justify-center rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700">Start shift</button>
            <a href="{{ route('shifts.index') }}" class="inline-flex justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">Cancel</a>
        </div>
    </form>
</div>
@endsection
