@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">System Status</h1>

    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="p-4 border rounded bg-green-50"><p class="text-sm text-gray-600">PHP Version</p><p class="text-lg font-bold">{{ $status['php_version'] }}</p></div>
        <div class="p-4 border rounded bg-blue-50"><p class="text-sm text-gray-600">Laravel</p><p class="text-lg font-bold">{{ $status['laravel_version'] }}</p></div>
        <div class="p-4 border rounded bg-purple-50"><p class="text-sm text-gray-600">Database</p><p class="text-lg font-bold">{{ $status['database'] }}</p></div>
        <div class="p-4 border rounded"><p class="text-sm text-gray-600">Disk Free</p><p class="text-lg font-bold">{{ $status['disk_free_gb'] }} GB / {{ $status['disk_total_gb'] }} GB</p></div>
        <div class="p-4 border rounded"><p class="text-sm text-gray-600">Disk Usage</p><p class="text-lg font-bold">{{ $status['disk_usage_percent'] }}%</p></div>
        <div class="p-4 border rounded"><p class="text-sm text-gray-600">Server Time</p><p class="text-lg font-bold">{{ $status['server_time'] }}</p></div>
    </div>

    <form method="POST" action="{{ route('settings.maintenance.toggle') }}">
        @csrf
        <input type="hidden" name="enable" value="{{ app()->isDownForMaintenance() ? 0 : 1 }}">
        <button type="submit" class="px-6 py-2 rounded {{ app()->isDownForMaintenance() ? 'bg-green-600 text-white' : 'bg-red-600 text-white' }}">
            {{ app()->isDownForMaintenance() ? 'Disable Maintenance Mode' : 'Enable Maintenance Mode' }}
        </button>
    </form>
</div>
@endsection
