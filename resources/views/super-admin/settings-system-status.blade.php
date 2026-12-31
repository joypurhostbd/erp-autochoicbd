@extends('layouts.super-admin')

@section('title', 'System Status')
@section('subtitle', 'Uptime, maintenance mode, and service health')

@section('content')
<div class="space-y-6" id="system-status-root" data-snapshot-url="{{ route('super-admin.settings.system-status.snapshot') }}">
    <div class="bg-gradient-to-r from-indigo-600 to-violet-600 rounded-2xl shadow-lg p-6 text-white">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                    <i class="fas fa-server text-xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold">System Status</h1>
                    <p class="text-indigo-100 text-sm">Monitor core health and control maintenance mode.</p>
                </div>
            </div>
            <a href="{{ route('super-admin.settings') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-white text-indigo-700 font-semibold hover:bg-indigo-50">
                <i class="fas fa-arrow-left mr-2"></i>Back to Settings
            </a>
        </div>
    </div>

    <div id="status-banner-operational" class="bg-emerald-50 border border-emerald-200 rounded-xl p-5 {{ $status === 'operational' ? '' : 'hidden' }}">
        <div class="flex items-center gap-3">
            <i class="fas fa-circle-check text-emerald-600 text-xl"></i>
            <div>
                <p class="font-bold text-emerald-900">System Operational</p>
                <p class="text-sm text-emerald-700">All services are running normally.</p>
            </div>
        </div>
    </div>
    <div id="status-banner-maintenance" class="bg-amber-50 border border-amber-200 rounded-xl p-5 {{ $status === 'maintenance' ? '' : 'hidden' }}">
        <div class="flex items-center gap-3">
            <i class="fas fa-triangle-exclamation text-amber-600 text-xl"></i>
            <div>
                <p class="font-bold text-amber-900">Maintenance Mode Active</p>
                <p id="maintenance-banner-message" class="text-sm text-amber-700">{{ $maintenanceData['message'] ?? 'The application is currently under maintenance.' }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Database</p>
            <p id="status-db" class="mt-2 text-lg font-bold {{ $dbStatus === 'connected' ? 'text-emerald-700' : 'text-red-700' }}">
                {{ $dbStatus === 'connected' ? 'Connected' : 'Error' }}
            </p>
            @if($dbError)
                <p id="status-db-error" class="text-xs text-red-600 mt-1">{{ \Illuminate\Support\Str::limit($dbError, 80) }}</p>
            @else
                <p id="status-db-error" class="text-xs text-red-600 mt-1 hidden"></p>
            @endif
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Cache</p>
            <p id="status-cache" class="mt-2 text-lg font-bold {{ $cacheStatus === 'ok' ? 'text-emerald-700' : 'text-amber-700' }}">
                {{ strtoupper($cacheStatus) }}
            </p>
            <p class="text-xs text-gray-500 mt-1">Driver health check result.</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Server Time</p>
            <p id="status-server-time" class="mt-2 text-sm font-mono text-gray-900">{{ $serverTime }}</p>
            <p class="text-xs text-gray-500 mt-1">Current application timezone clock.</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Runtime</p>
            <p id="status-runtime-main" class="mt-2 text-sm font-mono text-gray-900">PHP {{ $phpVersion }}</p>
            <p id="status-runtime-sub" class="text-xs text-gray-500 mt-1">Laravel {{ $laravelVersion }} | Memory {{ $memoryUsage }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h3 class="text-lg font-bold text-gray-900 mb-4">
            <i class="fas fa-tools text-indigo-600 mr-2"></i>Maintenance Controls
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <form method="POST" action="{{ route('super-admin.settings.system-status.maintenance') }}" class="rounded-xl border border-amber-200 bg-amber-50 p-4 space-y-3">
                @csrf
                <input type="hidden" name="mode" value="down">
                <p class="font-semibold text-amber-900"><i class="fas fa-lock mr-1.5 text-amber-600"></i>Enable Maintenance Mode</p>
                <div>
                    <label class="block text-xs font-semibold text-amber-800 mb-1">Message (optional)</label>
                    <input type="text" name="message" maxlength="255" class="w-full rounded-lg border-amber-200 focus:border-amber-400 focus:ring-amber-400 text-sm" placeholder="System maintenance in progress">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-amber-800 mb-1">Retry seconds</label>
                    <input type="number" name="retry" min="10" max="600" value="60" class="w-full rounded-lg border-amber-200 focus:border-amber-400 focus:ring-amber-400 text-sm">
                </div>
                <button type="submit" class="inline-flex items-center px-4 py-2 rounded-lg bg-amber-600 text-white font-semibold hover:bg-amber-700 text-sm smooth-transition shadow-sm">
                    <i class="fas fa-lock mr-2"></i>Enable Maintenance
                </button>
            </form>

            <form method="POST" action="{{ route('super-admin.settings.system-status.maintenance') }}" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 space-y-3 flex flex-col justify-between">
                @csrf
                <input type="hidden" name="mode" value="up">
                <div>
                    <p class="font-semibold text-emerald-900"><i class="fas fa-lock-open mr-1.5 text-emerald-600"></i>Disable Maintenance Mode</p>
                    <p class="text-xs text-emerald-700 mt-2">Bring application back online and make it accessible to all tenants and users immediately.</p>
                </div>
                <button type="submit" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700 text-sm smooth-transition shadow-sm mt-4">
                    <i class="fas fa-circle-check mr-2"></i>Disable &amp; Go Online
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        const root = document.getElementById('system-status-root');
        if (!root) return;

        const snapshotUrl = root.getAttribute('data-snapshot-url');
        if (!snapshotUrl) return;

        const el = {
            operational: document.getElementById('status-banner-operational'),
            maintenance: document.getElementById('status-banner-maintenance'),
            maintenanceMessage: document.getElementById('maintenance-banner-message'),
            db: document.getElementById('status-db'),
            dbError: document.getElementById('status-db-error'),
            cache: document.getElementById('status-cache'),
            serverTime: document.getElementById('status-server-time'),
            runtimeMain: document.getElementById('status-runtime-main'),
            runtimeSub: document.getElementById('status-runtime-sub'),
        };

        const setStatusClass = (node, ok, okClass, badClass) => {
            if (!node) return;
            node.classList.remove(okClass, badClass);
            node.classList.add(ok ? okClass : badClass);
        };

        const applySnapshot = (data) => {
            const isMaintenance = data.status === 'maintenance';
            if (el.operational) el.operational.classList.toggle('hidden', isMaintenance);
            if (el.maintenance) el.maintenance.classList.toggle('hidden', !isMaintenance);
            if (isMaintenance && el.maintenanceMessage) {
                el.maintenanceMessage.textContent = (data.maintenanceData && data.maintenanceData.message)
                    ? data.maintenanceData.message
                    : 'The application is currently under maintenance.';
            }

            if (el.db) {
                const dbOk = data.dbStatus === 'connected';
                el.db.textContent = dbOk ? 'Connected' : 'Error';
                setStatusClass(el.db, dbOk, 'text-emerald-700', 'text-red-700');
            }

            if (el.dbError) {
                if (data.dbError) {
                    el.dbError.classList.remove('hidden');
                    el.dbError.textContent = data.dbError;
                } else {
                    el.dbError.classList.add('hidden');
                    el.dbError.textContent = '';
                }
            }

            if (el.cache) {
                const cacheOk = data.cacheStatus === 'ok';
                el.cache.textContent = String(data.cacheStatus || 'unknown').toUpperCase();
                setStatusClass(el.cache, cacheOk, 'text-emerald-700', 'text-amber-700');
            }

            if (el.serverTime && data.serverTime) el.serverTime.textContent = data.serverTime;
            if (el.runtimeMain && data.phpVersion) el.runtimeMain.textContent = `PHP ${data.phpVersion}`;
            if (el.runtimeSub) {
                const lv = data.laravelVersion || '-';
                const mem = data.memoryUsage || '-';
                el.runtimeSub.textContent = `Laravel ${lv} | Memory ${mem}`;
            }
        };

        let running = false;
        const refresh = async () => {
            if (running) return;
            running = true;
            try {
                const res = await fetch(snapshotUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) return;
                const data = await res.json();
                applySnapshot(data);
            } catch (_) {
                // Keep current values on transient network issues.
            } finally {
                running = false;
            }
        };

        refresh();
        setInterval(refresh, 10000);
    })();
</script>
@endsection

