@extends('layouts.app')

@section('title', 'Edit Scheduled Report')

@section('content')
<div class="max-w-2xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 bg-gradient-to-r from-teal-500 to-cyan-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-calendar-alt text-white text-2xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Edit scheduled report</h1>
                <p class="text-sm text-gray-600 mt-1">Update schedule and recipients</p>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $timeVal = $scheduledReport->send_time;
        if ($timeVal instanceof \Carbon\Carbon) {
            $timeVal = $timeVal->format('H:i');
        } elseif (is_string($timeVal) && strlen($timeVal) > 5) {
            $timeVal = substr($timeVal, 0, 5);
        }
    @endphp

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <form action="{{ route('reports.scheduled-reports.update', $scheduledReport) }}" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Schedule name <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="name" value="{{ old('name', $scheduledReport->name) }}" required
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
            </div>
            <div>
                <label for="report_type" class="block text-sm font-medium text-gray-700 mb-1">Report <span class="text-red-500">*</span></label>
                <select name="report_type" id="report_type" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    @foreach(\App\Models\ScheduledReport::reportTypes() as $value => $label)
                        <option value="{{ $value }}" {{ old('report_type', $scheduledReport->report_type) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="frequency" class="block text-sm font-medium text-gray-700 mb-1">Frequency <span class="text-red-500">*</span></label>
                <select name="frequency" id="frequency" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    @foreach(\App\Models\ScheduledReport::frequencies() as $value => $label)
                        <option value="{{ $value }}" {{ old('frequency', $scheduledReport->frequency) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="send_time" class="block text-sm font-medium text-gray-700 mb-1">Send at (time) <span class="text-red-500">*</span></label>
                <input type="time" name="send_time" id="send_time" value="{{ old('send_time', $timeVal) }}" required
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
            </div>
            <div id="day_of_week_wrap" class="hidden">
                <label for="day_of_week" class="block text-sm font-medium text-gray-700 mb-1">Day of week</label>
                <select name="day_of_week" id="day_of_week" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    @foreach([0=>'Sunday',1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday'] as $v => $l)
                        <option value="{{ $v }}" {{ (int)old('day_of_week', $scheduledReport->day_of_week ?? 1) === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div id="day_of_month_wrap" class="hidden">
                <label for="day_of_month" class="block text-sm font-medium text-gray-700 mb-1">Day of month (1-28)</label>
                <input type="number" name="day_of_month" id="day_of_month" min="1" max="28" value="{{ old('day_of_month', $scheduledReport->day_of_month ?? 1) }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
            </div>
            <div>
                <label for="recipients" class="block text-sm font-medium text-gray-700 mb-1">Recipients (email addresses) <span class="text-red-500">*</span></label>
                <textarea name="recipients" id="recipients" rows="3" required
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">{{ old('recipients', implode(', ', $scheduledReport->recipients ?? [])) }}</textarea>
            </div>
            <div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $scheduledReport->is_active) ? 'checked' : '' }}
                        class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                    <span class="text-sm font-medium text-gray-700">Active</span>
                </label>
            </div>
            <div class="flex gap-3 pt-4">
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-teal-600 hover:bg-teal-700">
                    <i class="fas fa-save mr-1"></i> Save changes
                </button>
                <a href="{{ route('reports.scheduled-reports.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('frequency').addEventListener('change', function() {
    var wrapWeek = document.getElementById('day_of_week_wrap');
    var wrapMonth = document.getElementById('day_of_month_wrap');
    wrapWeek.classList.add('hidden');
    wrapMonth.classList.add('hidden');
    if (this.value === 'weekly') wrapWeek.classList.remove('hidden');
    if (this.value === 'monthly') wrapMonth.classList.remove('hidden');
});
document.getElementById('frequency').dispatchEvent(new Event('change'));
</script>
@endsection
