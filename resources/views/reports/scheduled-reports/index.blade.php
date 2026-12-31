@extends('layouts.app')

@section('title', 'Scheduled Email Reports')

@section('content')
<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('reports.index') }}" class="hover:text-teal-600 font-medium">Reports</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-800 font-semibold">Scheduled Reports</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-gray-900 flex items-center">
                <i class="fas fa-paper-plane text-teal-600 mr-3"></i>
                Automated Scheduled Reports
            </h1>
            <p class="text-sm text-gray-600 mt-1">Configure automated recurring executive PDF/HTML report delivery via email.</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('reports.scheduled-reports.create') }}" class="inline-flex items-center px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition-all">
                <i class="fas fa-plus mr-2"></i>Create New Schedule
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 px-5 py-4 rounded-xl flex items-center shadow-sm">
            <i class="fas fa-check-circle text-emerald-500 mr-3 text-lg"></i>
            <p class="font-medium text-sm">{{ session('success') }}</p>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 bg-rose-50 border-l-4 border-rose-500 text-rose-800 px-5 py-4 rounded-xl flex items-center shadow-sm">
            <i class="fas fa-exclamation-circle text-rose-500 mr-3 text-lg"></i>
            <p class="font-medium text-sm">{{ session('error') }}</p>
        </div>
    @endif

    <!-- Schedules Table -->
    @if($schedules->isEmpty())
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-16 text-center">
            <div class="w-16 h-16 mx-auto mb-4 bg-teal-50 rounded-2xl flex items-center justify-center text-teal-600">
                <i class="fas fa-calendar-alt text-3xl"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-1">No Active Scheduled Reports</h3>
            <p class="text-sm text-gray-500 max-w-md mx-auto mb-6">Create automated schedules to receive key business reports (Sales, COGS, Stock Ageing, Purchases) straight to your inbox daily, weekly, or monthly.</p>
            <a href="{{ route('reports.scheduled-reports.create') }}" class="inline-flex items-center px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold rounded-xl shadow-sm">
                <i class="fas fa-plus mr-2"></i>Create Schedule Now
            </a>
        </div>
    @else
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-lg font-bold text-gray-900">Active Schedules</h2>
                <div class="text-xs font-semibold text-gray-500">{{ $schedules->count() }} total schedules</div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Schedule Name</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Report Type</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Cadence / Time</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Recipients</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Last Sent</th>
                            <th class="px-5 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @foreach($schedules as $s)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-sm">{{ $s->name }}</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-teal-50 text-teal-800 border border-teal-200">
                                    {{ \App\Modules\Reports\Models\ScheduledReport::reportTypes()[$s->report_type] ?? $s->report_type }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-700 font-medium">
                                <div class="font-bold">{{ ucfirst($s->frequency) }} @ {{ is_string($s->send_time) ? $s->send_time : \Carbon\Carbon::parse($s->send_time)->format('H:i') }}</div>
                                @if($s->frequency === 'weekly' && $s->day_of_week !== null)
                                    <div class="text-[11px] text-gray-500">{{ ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'][$s->day_of_week] ?? '' }}</div>
                                @elseif($s->frequency === 'monthly' && $s->day_of_month)
                                    <div class="text-[11px] text-gray-500">Day {{ $s->day_of_month }} of month</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-gray-600">
                                {{ count($s->recipients) }} recipient(s)
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-500">
                                {{ $s->last_sent_at ? $s->last_sent_at->diffForHumans() : 'Never' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                @if($s->is_active)
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Active</span>
                                @else
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-600">Paused</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <form action="{{ route('reports.scheduled-reports.send-now', $s) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 bg-teal-50 hover:bg-teal-100 text-teal-700 text-xs font-bold rounded-lg border border-teal-200">
                                        <i class="fas fa-paper-plane mr-1"></i>Send Now
                                    </button>
                                </form>
                                <a href="{{ route('reports.scheduled-reports.edit', $s) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg">
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </a>
                                <form action="{{ route('reports.scheduled-reports.destroy', $s) }}" method="POST" class="inline" onsubmit="return confirm('Delete this schedule?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-lg">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
