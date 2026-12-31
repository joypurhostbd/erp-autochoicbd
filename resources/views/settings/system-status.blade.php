@extends('layouts.app')

@section('title', 'System Status')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <div class="flex items-center space-x-4">
            <a href="{{ route('settings.index') }}" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left text-xl"></i>
            </a>
            <div class="w-14 h-14 bg-gradient-to-r from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-server text-white text-2xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">System Status</h1>
                <p class="text-sm text-gray-600 mt-1">Uptime, maintenance mode, and service health</p>
            </div>
        </div>
    </div>

    {{-- Overall status --}}
    <div class="mb-8">
        @if($status === 'operational')
            <div class="bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl p-6 flex items-center gap-4">
                <div class="w-14 h-14 bg-emerald-500 rounded-full flex items-center justify-center">
                    <i class="fas fa-check text-white text-2xl"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-emerald-900">All Systems Operational</h2>
                    <p class="text-emerald-700">All services are running normally.</p>
                </div>
            </div>
        @else
            <div class="bg-amber-50 border-l-4 border-amber-500 rounded-r-xl p-6 flex items-center gap-4">
                <div class="w-14 h-14 bg-amber-500 rounded-full flex items-center justify-center">
                    <i class="fas fa-tools text-white text-2xl"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-amber-900">Maintenance Mode Active</h2>
                    <p class="text-amber-800">
                        @if($maintenanceData['message'] ?? null)
                            {{ $maintenanceData['message'] }}
                        @else
                            The application is currently under maintenance. Please try again later.
                        @endif
                    </p>
                    @if($maintenanceData['retry'] ?? null)
                        <p class="text-sm text-amber-700 mt-1">Retry after: {{ \Carbon\Carbon::createFromTimestamp($maintenanceData['retry'])->format('M d, Y H:i') }}</p>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Service status cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-database text-slate-500"></i>
                    Database
                </h3>
                @if($dbStatus === 'connected')
                    <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-emerald-100 text-emerald-800">Connected</span>
                @else
                    <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">Error</span>
                @endif
            </div>
            @if($dbError)
                <p class="text-sm text-red-600 mt-1">{{ Str::limit($dbError, 80) }}</p>
            @else
                <p class="text-sm text-gray-500">Database connection is healthy.</p>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-memory text-slate-500"></i>
                    Cache
                </h3>
                @if($cacheStatus === 'ok')
                    <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-emerald-100 text-emerald-800">OK</span>
                @else
                    <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-amber-100 text-amber-800">{{ $cacheStatus === 'error' ? 'Error' : 'Unknown' }}</span>
                @endif
            </div>
            <p class="text-sm text-gray-500">Cache driver is {{ $cacheStatus === 'ok' ? 'working' : 'not responding' }}.</p>
        </div>

        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-wrench text-slate-500"></i>
                    Maintenance
                </h3>
                @if($maintenanceMode)
                    <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-amber-100 text-amber-800">Active</span>
                @else
                    <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-emerald-100 text-emerald-800">Inactive</span>
                @endif
            </div>
            <p class="text-sm text-gray-500">
                @if($maintenanceMode)
                    Application is in maintenance mode. Use <code class="text-xs bg-gray-100 px-1 rounded">php artisan up</code> to restore.
                @else
                    Application is running normally. Use <code class="text-xs bg-gray-100 px-1 rounded">php artisan down</code> to enable maintenance.
                @endif
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-clock text-slate-500"></i>
                    Server Time
                </h3>
            </div>
            <p class="text-lg font-mono text-gray-800">{{ $serverTime }}</p>
        </div>
    </div>

    {{-- System info --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-4 flex items-center gap-2">
            <i class="fas fa-info-circle text-slate-500"></i>
            System Information
        </h3>
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <dt class="text-xs font-medium text-gray-500 uppercase">PHP Version</dt>
                <dd class="mt-1 text-sm font-mono text-gray-900">{{ $phpVersion }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500 uppercase">Laravel Version</dt>
                <dd class="mt-1 text-sm font-mono text-gray-900">{{ $laravelVersion }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500 uppercase">Memory (current)</dt>
                <dd class="mt-1 text-sm font-mono text-gray-900">{{ $memoryUsage }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500 uppercase">Environment</dt>
                <dd class="mt-1 text-sm font-mono text-gray-900">{{ app()->environment() }}</dd>
            </div>
        </dl>
    </div>

    <div class="mt-6">
        <a href="{{ route('settings.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 text-sm font-medium hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i> Back to Settings
        </a>
    </div>
</div>
@endsection
