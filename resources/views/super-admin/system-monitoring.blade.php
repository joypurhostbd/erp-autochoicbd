@extends('layouts.super-admin')

@section('title', 'System Monitoring')
@section('subtitle', 'Real-time Server, Database, Multi-Tenant & Remote DB Diagnostics')

@section('content')
<div class="space-y-6" id="system-monitoring-root" 
     data-snapshot-url="{{ route('super-admin.system-monitoring.snapshot') }}"
     data-ping-url="{{ route('super-admin.system-monitoring.ping-tenant-db') }}"
     data-queue-data-url="{{ route('super-admin.system-monitoring.queue-data') }}"
     data-process-pending-url="{{ route('super-admin.system-monitoring.process-pending-jobs') }}"
     data-purge-pending-url="{{ route('super-admin.system-monitoring.purge-pending-jobs') }}"
     data-failed-jobs-url="{{ route('super-admin.system-monitoring.failed-jobs') }}"
     data-flush-failed-jobs-url="{{ route('super-admin.system-monitoring.flush-failed-jobs') }}"
     data-csrf-token="{{ csrf_token() }}">
     
    <!-- Top Header Banner -->
    <div class="bg-gradient-to-r from-orange-600 via-orange-500 to-amber-600 rounded-2xl shadow-lg p-6 text-white">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-white/20 backdrop-blur-md rounded-2xl flex items-center justify-center shadow-inner">
                    <i class="fas fa-heartbeat text-2xl text-white"></i>
                </div>
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl font-bold tracking-tight">System & Multi-Tenant Monitoring</h1>
                        <span id="badge-overall" class="px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider {{ $metrics['overall_status']['badge_class'] }}">
                            {{ $metrics['overall_status']['label'] }}
                        </span>
                    </div>
                    <p class="text-orange-100 text-sm mt-1">Live metrics, server resources, PostgreSQL health, and remote tenant database monitoring.</p>
                </div>
            </div>
            
            <div class="flex items-center flex-wrap gap-3">
                <button id="btn-manual-refresh" type="button" class="inline-flex items-center px-4 py-2 rounded-xl bg-white/20 hover:bg-white/30 backdrop-blur-md text-white font-medium text-sm transition shadow-sm">
                    <i class="fas fa-sync-alt mr-2" id="icon-refresh"></i>
                    <span>Refresh Now</span>
                </button>

                <form method="POST" action="{{ route('super-admin.system-monitoring.clear-cache') }}" onsubmit="return confirm('Clear application and route caches now?');">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-4 py-2 rounded-xl bg-white text-orange-600 hover:bg-orange-50 font-semibold text-sm transition shadow-sm">
                        <i class="fas fa-broom mr-2"></i>Clear Cache
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Status Alert Bar -->
    <div id="alert-overall" class="border rounded-2xl p-4 transition-all {{ $metrics['overall_status']['bg_class'] }} {{ $metrics['overall_status']['border_class'] }}">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ $metrics['overall_status']['status'] === 'healthy' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600' }}">
                    <i class="fas {{ $metrics['overall_status']['status'] === 'healthy' ? 'fa-check-circle' : 'fa-exclamation-triangle' }}"></i>
                </div>
                <div>
                    <h3 id="text-overall-label" class="font-semibold text-gray-900">{{ $metrics['overall_status']['label'] }}</h3>
                    <p id="text-overall-msg" class="text-sm text-gray-600">{{ $metrics['overall_status']['message'] }}</p>
                </div>
            </div>
            <div class="text-xs text-gray-500 font-mono">
                Last checked: <span id="text-last-checked">{{ $metrics['timestamp'] }}</span>
            </div>
        </div>
    </div>

    <!-- 5 Primary KPI Resource Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 items-stretch">
        <!-- Card 1: CPU Usage & Cores -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between h-full min-h-[175px]">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">CPU Usage & Load</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-50 text-amber-700 text-xs font-bold border border-amber-100">
                        <i class="fas fa-microchip text-[11px]"></i>
                        <span id="badge-cpu-cores">{{ $metrics['cpu']['cores'] }} Cores</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span id="val-cpu-percent" class="text-2xl font-extrabold text-gray-900">{{ $metrics['cpu']['usage_percent'] }}%</span>
                    <span class="text-xs text-gray-500">/ <span id="val-cpu-cores" class="font-semibold text-gray-700">{{ $metrics['cpu']['cores'] }} Cores</span></span>
                </div>
                <!-- Progress Bar -->
                <div class="mt-3">
                    <div class="flex justify-between text-xs text-gray-500 mb-1">
                        <span>Load (1m): <span id="val-cpu-load" class="font-semibold text-gray-700">{{ $metrics['cpu']['load_1min'] }}</span></span>
                        <span id="val-cpu-core-count" class="font-semibold text-gray-600">{{ $metrics['cpu']['cores'] }} Cores</span>
                    </div>
                    <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div id="bar-cpu-percent" class="h-full {{ $metrics['cpu']['usage_percent'] > 85 ? 'bg-red-500' : 'bg-gradient-to-r from-amber-400 to-orange-500' }} rounded-full transition-all duration-500" style="width: {{ $metrics['cpu']['usage_percent'] }}%"></div>
                    </div>
                </div>
            </div>
            <p class="text-[11px] text-gray-500 mt-3 pt-2 border-t border-gray-100 truncate" title="{{ $metrics['cpu']['model'] ?? $metrics['cpu']['architecture'] }}">
                <span id="val-cpu-model" class="font-medium text-gray-700">{{ $metrics['cpu']['model'] ?? $metrics['cpu']['architecture'] }}</span>
            </p>
        </div>

        <!-- Card 2: RAM / Memory Usage -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between h-full min-h-[175px]">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">PHP Memory (RAM)</span>
                    <span class="p-2 rounded-lg bg-orange-50 text-orange-600"><i class="fas fa-memory text-sm"></i></span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span id="val-mem-current" class="text-2xl font-extrabold text-gray-900">{{ $metrics['memory']['current'] }}</span>
                    <span id="val-mem-limit" class="text-xs text-gray-500">/ {{ $metrics['memory']['limit'] }}</span>
                </div>
                <!-- Progress Bar -->
                <div class="mt-3">
                    <div class="flex justify-between text-xs text-gray-500 mb-1">
                        <span>Usage</span>
                        <span id="val-mem-percent" class="font-semibold">{{ $metrics['memory']['percent_used'] }}%</span>
                    </div>
                    <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div id="bar-mem-percent" class="h-full bg-gradient-to-r from-orange-400 to-orange-600 rounded-full transition-all duration-500" style="width: {{ $metrics['memory']['percent_used'] }}%"></div>
                    </div>
                </div>
            </div>
            <p class="text-[11px] text-gray-500 mt-3 pt-2 border-t border-gray-100">Peak allocation: <span id="val-mem-peak" class="font-medium text-gray-700">{{ $metrics['memory']['peak'] }}</span></p>
        </div>

        <!-- Card 3: Disk Storage -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between h-full min-h-[175px]">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Disk Storage</span>
                    <span class="p-2 rounded-lg bg-indigo-50 text-indigo-600"><i class="fas fa-hard-drive text-sm"></i></span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span id="val-disk-used" class="text-2xl font-extrabold text-gray-900">{{ $metrics['disk']['used'] }}</span>
                    <span id="val-disk-total" class="text-xs text-gray-500">/ {{ $metrics['disk']['total'] }}</span>
                </div>
                <!-- Progress Bar -->
                <div class="mt-3">
                    <div class="flex justify-between text-xs text-gray-500 mb-1">
                        <span>Free: <span id="val-disk-free" class="font-medium text-gray-700">{{ $metrics['disk']['free'] }}</span></span>
                        <span id="val-disk-percent" class="font-semibold">{{ $metrics['disk']['percent_used'] }}%</span>
                    </div>
                    <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div id="bar-disk-percent" class="h-full {{ $metrics['disk']['percent_used'] > 85 ? 'bg-red-500' : 'bg-gradient-to-r from-indigo-400 to-indigo-600' }} rounded-full transition-all duration-500" style="width: {{ $metrics['disk']['percent_used'] }}%"></div>
                    </div>
                </div>
            </div>
            <p class="text-[11px] text-gray-500 mt-3 pt-2 border-t border-gray-100 truncate" title="{{ $metrics['disk']['path'] }}">Root: <span class="font-mono text-gray-700">{{ $metrics['disk']['path'] }}</span></p>
        </div>

        <!-- Card 4: Central PostgreSQL Database -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between h-full min-h-[175px]">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Central PostgreSQL</span>
                    <span class="p-2 rounded-lg {{ $metrics['database']['connected'] ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}"><i class="fas fa-database text-sm"></i></span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span id="val-db-status" class="text-2xl font-extrabold {{ $metrics['database']['connected'] ? 'text-emerald-600' : 'text-red-600' }}">
                        {{ $metrics['database']['connected'] ? 'Online' : 'Offline' }}
                    </span>
                    <span id="val-db-latency" class="text-xs font-mono text-gray-600">({{ $metrics['database']['latency_ms'] }} ms)</span>
                </div>
                <div class="mt-3 space-y-1.5 text-xs text-gray-600">
                    <div class="flex justify-between">
                        <span>Active Connections:</span>
                        <span id="val-db-conns" class="font-semibold text-gray-800">{{ $metrics['database']['active_connections'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Database Size:</span>
                        <span id="val-db-size" class="font-semibold text-gray-800">{{ $metrics['database']['size'] }}</span>
                    </div>
                </div>
            </div>
            <p class="text-[11px] text-gray-500 mt-3 pt-2 border-t border-gray-100 truncate font-mono">DB: {{ $metrics['database']['database'] }}</p>
        </div>

        <!-- Card 5: Tenant DBs & Remote Hosts Overview -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between h-full min-h-[175px]">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Tenant Databases</span>
                    <span class="p-2 rounded-lg bg-teal-50 text-teal-600"><i class="fas fa-server text-sm"></i></span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span id="val-tdb-total" class="text-2xl font-extrabold text-gray-900">{{ $metrics['tenant_databases']['total_dbs'] }}</span>
                    <span class="text-xs text-gray-500">Databases</span>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-1 text-center">
                    <div class="rounded-lg bg-emerald-50 py-1 px-0.5">
                        <span id="val-tdb-online" class="block text-xs font-bold text-emerald-700">{{ $metrics['tenant_databases']['online_count'] }}</span>
                        <span class="text-[9px] text-emerald-600">Online</span>
                    </div>
                    <div class="rounded-lg bg-blue-50 py-1 px-0.5">
                        <span id="val-tdb-remote" class="block text-xs font-bold text-blue-700">{{ $metrics['tenant_databases']['remote_count'] }}</span>
                        <span class="text-[9px] text-blue-600">Remote</span>
                    </div>
                    <div class="rounded-lg bg-purple-50 py-1 px-0.5">
                        <span id="val-tdb-size" class="block text-xs font-bold text-purple-700 truncate">{{ $metrics['tenant_databases']['total_size'] }}</span>
                        <span class="text-[9px] text-purple-600">Size</span>
                    </div>
                </div>
            </div>
            <p class="text-[11px] text-gray-500 mt-3 pt-2 border-t border-gray-100">Avg Latency: <span id="val-tdb-avglat" class="font-semibold text-gray-700">{{ $metrics['tenant_databases']['avg_latency_ms'] }} ms</span></p>
        </div>
    </div>

    <!-- DEDICATED SECTION: Multi-Tenant & Remote Databases Live Monitor -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shadow-sm">
                    <i class="fas fa-network-wired text-lg"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Tenant & Remote Database Infrastructure</h2>
                    <p class="text-xs text-gray-500">Live reachability, PostgreSQL host latency, connection pool, tables & data volume per tenant</p>
                </div>
            </div>

            <!-- Search & Filters -->
            <div class="flex items-center gap-3">
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="filter-tenant-input" placeholder="Search tenant, domain, host..." class="pl-8 pr-3 py-1.5 text-xs rounded-xl border-gray-200 focus:border-orange-500 focus:ring-orange-500 w-60">
                </div>
                <span class="text-xs font-semibold px-3 py-1.5 rounded-xl bg-teal-50 text-teal-700 border border-teal-100">
                    <i class="fas fa-database mr-1"></i>
                    <span id="count-tenants-badge">{{ count($metrics['tenant_databases']['tenants']) }} DBs</span>
                </span>
            </div>
        </div>

        <!-- Tenant DBs Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600" id="table-tenant-dbs">
                <thead class="bg-gray-50/80 text-gray-700 uppercase font-semibold text-[11px] border-b border-gray-200 tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4">Tenant & Domain</th>
                        <th class="py-3.5 px-4">Database Host & Port</th>
                        <th class="py-3.5 px-4">Database Name</th>
                        <th class="py-3.5 px-4">Status & Latency</th>
                        <th class="py-3.5 px-4">Size & Conns</th>
                        <th class="py-3.5 px-4">Schema & Tables</th>
                        <th class="py-3.5 px-4">Data Volume</th>
                        <th class="py-3.5 px-4 text-center min-w-[200px]">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" id="tbody-tenant-dbs">
                    @forelse($metrics['tenant_databases']['tenants'] as $t)
                        <tr class="hover:bg-gray-50/80 transition-colors tenant-row" data-search="{{ strtolower($t['tenant_id'] . ' ' . $t['domain'] . ' ' . $t['host'] . ' ' . $t['database']) }}">
                            <!-- Tenant & Domain -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-orange-400 to-orange-500 text-white font-bold flex items-center justify-center text-xs shrink-0 shadow-sm">
                                        {{ strtoupper(substr($t['domain'], 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('super-admin.tenants.show', $t['tenant_id']) }}" class="font-semibold text-gray-900 hover:text-orange-600 transition truncate block" title="{{ $t['tenant_id'] }}">
                                            {{ $t['domain'] }}
                                        </a>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] font-mono text-gray-400 truncate max-w-[120px]">{{ $t['tenant_id'] }}</span>
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-semibold bg-gray-100 text-gray-600 uppercase">{{ $t['plan'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Database Host & Port -->
                            <td class="py-3 px-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5">
                                        @if($t['is_remote'])
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-700 border border-blue-200">
                                                <i class="fas fa-globe text-[9px] mr-1"></i>Remote Host
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-600">
                                                <i class="fas fa-server text-[9px] mr-1"></i>Local Host
                                            </span>
                                        @endif
                                    </div>
                                    <p class="font-mono text-[11px] text-gray-800 font-semibold">{{ $t['host'] }}:{{ $t['port'] }}</p>
                                </div>
                            </td>

                            <!-- Database Name -->
                            <td class="py-3 px-4">
                                <span class="font-mono font-semibold text-gray-900 bg-gray-100/80 px-2 py-1 rounded-md text-[11px] border border-gray-200/60 block truncate max-w-[160px]" title="{{ $t['database'] }}">
                                    {{ $t['database'] }}
                                </span>
                            </td>

                            <!-- Status & Latency -->
                            <td class="py-3 px-4" id="cell-status-{{ $t['tenant_id'] }}">
                                @if($t['connected'])
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>Online
                                        </span>
                                        <p class="text-[11px] font-mono text-emerald-700 font-semibold">{{ $t['latency_ms'] }} ms</p>
                                    </div>
                                @else
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800" title="{{ $t['error'] }}">
                                            <i class="fas fa-times-circle mr-1 text-red-500"></i>Unreachable
                                        </span>
                                        <p class="text-[10px] text-red-600 truncate max-w-[130px]" title="{{ $t['error'] }}">{{ $t['error'] }}</p>
                                    </div>
                                @endif
                            </td>

                            <!-- Size & Conns -->
                            <td class="py-3 px-4">
                                <div class="space-y-0.5">
                                    <p class="font-semibold text-gray-900">{{ $t['size'] }}</p>
                                    <p class="text-[10px] text-gray-500">Active Conns: <span class="font-semibold text-gray-700">{{ $t['active_connections'] }}</span></p>
                                </div>
                            </td>

                            <!-- Schema & Tables -->
                            <td class="py-3 px-4">
                                <div class="space-y-0.5">
                                    <p class="font-semibold text-gray-800">{{ $t['tables_count'] }} tables</p>
                                    <p class="text-[10px] text-gray-500">{{ $t['migrations_count'] }} migrations applied</p>
                                </div>
                            </td>

                            <!-- Data Volume -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2 text-[11px]">
                                    <span class="px-1.5 py-0.5 rounded bg-orange-50 text-orange-700 font-semibold" title="Users">
                                        <i class="fas fa-users text-[9px] mr-1"></i>{{ $t['users_count'] }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold" title="Products">
                                        <i class="fas fa-box text-[9px] mr-1"></i>{{ $t['products_count'] }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 font-semibold" title="Sales Orders">
                                        <i class="fas fa-shopping-cart text-[9px] mr-1"></i>{{ $t['orders_count'] }}
                                    </span>
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" 
                                            class="btn-ping-db inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-amber-50 text-amber-700 hover:bg-amber-100 hover:text-amber-800 border border-amber-200/80 transition-all shadow-2xs"
                                            data-tenant-id="{{ $t['tenant_id'] }}" 
                                            title="Ping & Test Connection">
                                        <i class="fas fa-bolt text-[10px] text-amber-500"></i>
                                        <span class="btn-ping-label">Ping</span>
                                    </button>
                                    <a href="{{ route('super-admin.tenants.show', $t['tenant_id']) }}" 
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-orange-50 hover:text-orange-600 hover:border-orange-200/80 border border-slate-200/80 transition-all shadow-2xs" 
                                       title="Tenant Details">
                                        <i class="fas fa-eye text-[10px] text-slate-500"></i>
                                        <span>View</span>
                                    </a>
                                    <a href="{{ route('super-admin.tenants.access', $t['tenant_id']) }}" 
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-teal-50 text-teal-700 hover:bg-teal-100 hover:text-teal-800 border border-teal-200/80 transition-all shadow-2xs" 
                                       title="Access Tenant Console">
                                        <i class="fas fa-key text-[10px] text-teal-500"></i>
                                        <span>Console</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-gray-400">
                                <i class="fas fa-database text-3xl mb-2 block text-gray-300"></i>
                                No tenant databases registered yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Dynamic Pagination Footer (10 items per page - No page reload) -->
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex flex-wrap items-center justify-between gap-4">
            <div class="text-xs text-gray-500 font-medium">
                Showing <span id="pag-start" class="font-bold text-gray-800">1</span> to 
                <span id="pag-end" class="font-bold text-gray-800">10</span> of 
                <span id="pag-total" class="font-bold text-gray-800">{{ count($metrics['tenant_databases']['tenants']) }}</span> tenant databases
            </div>

            <div class="flex items-center space-x-1" id="pagination-controls">
                <!-- Pagination buttons generated dynamically by JavaScript -->
            </div>
        </div>
    </div>

    <!-- 2 Column Details: Server & Database Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Server & Environment Card -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center">
                        <i class="fas fa-server"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Host & Environment</h3>
                        <p class="text-xs text-gray-500">Server platform specifications</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-gray-100 text-gray-700">
                    {{ $metrics['server']['app_env'] }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-y-3 gap-x-4 text-xs">
                <div>
                    <span class="text-gray-500 block">Operating System</span>
                    <span id="srv-os" class="font-semibold text-gray-800">{{ $metrics['server']['os'] }}</span>
                </div>
                <div>
                    <span class="text-gray-500 block">Hostname</span>
                    <span id="srv-host" class="font-mono font-semibold text-gray-800">{{ $metrics['server']['hostname'] }}</span>
                </div>
                <div>
                    <span class="text-gray-500 block">Server IP</span>
                    <span id="srv-ip" class="font-mono font-semibold text-gray-800">{{ $metrics['server']['server_ip'] }}</span>
                </div>
                <div>
                    <span class="text-gray-500 block">PHP Version</span>
                    <span id="srv-php" class="font-mono font-semibold text-gray-800">{{ $metrics['server']['php_version'] }} ({{ $metrics['php_environment']['sapi'] }})</span>
                </div>
                <div>
                    <span class="text-gray-500 block">Laravel Framework</span>
                    <span id="srv-laravel" class="font-mono font-semibold text-gray-800">v{{ $metrics['server']['laravel_version'] }}</span>
                </div>
                <div>
                    <span class="text-gray-500 block">Timezone</span>
                    <span id="srv-tz" class="font-semibold text-gray-800">{{ $metrics['server']['timezone'] }}</span>
                </div>
                <div>
                    <span class="text-gray-500 block">Max Execution Time</span>
                    <span class="font-mono text-gray-800">{{ $metrics['php_environment']['max_execution_time'] }}</span>
                </div>
                <div>
                    <span class="text-gray-500 block">Upload Max Filesize</span>
                    <span class="font-mono text-gray-800">{{ $metrics['php_environment']['upload_max_filesize'] }} (Post: {{ $metrics['php_environment']['post_max_size'] }})</span>
                </div>
                <div>
                    <span class="text-gray-500 block">CPU Processor</span>
                    <span id="srv-cpu-model" class="font-semibold text-gray-800 truncate block" title="{{ $metrics['cpu']['model'] ?? 'N/A' }}">{{ $metrics['cpu']['model'] ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="text-gray-500 block">CPU Cores & Arch</span>
                    <span id="srv-cpu-cores" class="font-mono font-semibold text-gray-800">{{ $metrics['cpu']['cores'] }} Cores ({{ $metrics['cpu']['architecture'] }})</span>
                </div>
                <div>
                    <span class="text-gray-500 block">CPU Load Avg</span>
                    <span id="srv-cpu-load" class="font-mono text-gray-800">1m: {{ $metrics['cpu']['load_1min'] }} | 5m: {{ $metrics['cpu']['load_5min'] }} | 15m: {{ $metrics['cpu']['load_15min'] }}</span>
                </div>
                <div>
                    <span class="text-gray-500 block">OPcache</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold {{ $metrics['php_environment']['opcache_enabled'] ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                        {{ $metrics['php_environment']['opcache_enabled'] ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Database & Driver Matrix Card -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Central PostgreSQL & Drivers</h3>
                        <p class="text-xs text-gray-500">Central PostgreSQL, Cache, and Queue connection states</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-indigo-50 text-indigo-700">
                    {{ strtoupper($metrics['database']['driver']) }}
                </span>
            </div>

            <div class="space-y-3 text-xs">
                <div class="flex items-center justify-between p-3 rounded-xl bg-gray-50">
                    <div class="flex items-center gap-2.5">
                        <i class="fas fa-database text-indigo-500"></i>
                        <div>
                            <p class="font-semibold text-gray-800">Central PostgreSQL Engine</p>
                            <p class="text-[11px] text-gray-500 font-mono">{{ $metrics['database']['host'] }}:{{ $metrics['database']['port'] }} / {{ $metrics['database']['database'] }}</p>
                        </div>
                    </div>
                    <span id="db-health-badge" class="px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $metrics['database']['connected'] ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                        {{ $metrics['database']['connected'] ? 'Operational' : 'Failed' }}
                    </span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-gray-50">
                    <div class="flex items-center gap-2.5">
                        <i class="fas fa-bolt text-amber-500"></i>
                        <div>
                            <p class="font-semibold text-gray-800">Application Cache</p>
                            <p class="text-[11px] text-gray-500">Driver: <span class="font-mono text-gray-700">{{ $metrics['cache']['driver'] }}</span> (Latency: {{ $metrics['cache']['latency_ms'] }}ms)</p>
                        </div>
                    </div>
                    <span id="cache-health-badge" class="px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $metrics['cache']['working'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $metrics['cache']['working'] ? 'Operational' : 'Degraded' }}
                    </span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-gray-50 hover:bg-teal-50/60 hover:border-teal-200 border border-transparent transition cursor-pointer group shadow-2xs" onclick="openQueueModal()" title="Click to view and manage background queue jobs">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-teal-100/80 text-teal-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <i class="fas fa-tasks text-sm"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <p class="font-semibold text-gray-800 group-hover:text-teal-700 transition-colors">Queue & Background Jobs</p>
                                <span class="text-[10px] font-semibold text-teal-600 bg-teal-50 px-1.5 py-0.5 rounded border border-teal-200/60 flex items-center gap-1">
                                    <i class="fas fa-sliders-h text-[9px]"></i> Manage
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-500">Driver: <span id="val-queue-driver" class="font-mono text-gray-700 font-semibold">{{ $metrics['queue']['driver'] }}</span> | Pending: <span id="val-queue-pending" class="font-semibold text-gray-700">{{ $metrics['queue']['pending_jobs'] }}</span> | Failed: <span id="val-queue-failed" class="font-semibold {{ $metrics['queue']['failed_jobs'] > 0 ? 'text-amber-600' : 'text-gray-700' }}">{{ $metrics['queue']['failed_jobs'] }}</span></p>
                        </div>
                    </div>
                    <span id="badge-queue-status" class="px-2.5 py-1 rounded-full text-[11px] font-semibold flex items-center gap-1.5 {{ $metrics['queue']['failed_jobs'] > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                        <i class="fas {{ $metrics['queue']['failed_jobs'] > 0 ? 'fa-exclamation-circle text-amber-500' : 'fa-check-circle text-emerald-500' }}"></i>
                        <span>{{ $metrics['queue']['failed_jobs'] > 0 ? $metrics['queue']['failed_jobs'] . ' Failed Jobs' : 'Healthy' }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- 2 Column Details: Storage Permissions & PHP Extension Matrix -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Storage Write Permissions Card -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fas fa-folder-tree"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Storage & Write Permissions</h3>
                        <p class="text-xs text-gray-500">Critical file paths access check</p>
                    </div>
                </div>
            </div>

            <div class="space-y-2.5 text-xs">
                @foreach($metrics['storage_permissions'] as $key => $dir)
                    <div class="flex items-center justify-between p-2.5 rounded-lg border border-gray-100 bg-gray-50/50">
                        <div class="truncate mr-3">
                            <p class="font-semibold text-gray-800 font-mono text-[11px] truncate" title="{{ $dir['path'] }}">{{ $dir['path'] }}</p>
                            <p class="text-[10px] text-gray-500">Permissions: {{ $dir['permissions'] }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider shrink-0 {{ $dir['writable'] ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                            {{ $dir['writable'] ? 'Writable' : 'Read Only' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Required PHP Extensions Matrix -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                        <i class="fas fa-puzzle-piece"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">PHP Extensions Diagnostics</h3>
                        <p class="text-xs text-gray-500">Core extensions required for ERP operations</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                @foreach($metrics['extensions'] as $extName => $extData)
                    <div class="p-2 rounded-xl border border-gray-100 {{ $extData['loaded'] ? 'bg-emerald-50/40 border-emerald-100' : ($extData['required'] ? 'bg-red-50/40 border-red-100' : 'bg-gray-50 border-gray-100') }}">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-mono font-semibold text-gray-800">{{ $extName }}</span>
                            <i class="fas {{ $extData['loaded'] ? 'fa-check-circle text-emerald-500' : 'fa-times-circle text-red-500' }}"></i>
                        </div>
                        <p class="text-[10px] text-gray-500 truncate" title="{{ $extData['label'] }}">{{ $extData['label'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- QUEUE & BACKGROUND JOBS MANAGEMENT MODAL -->
    <div id="queue-management-modal" style="display: none;" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" onclick="if(event.target === this) closeQueueModal()">
        <div class="bg-white rounded-3xl border border-gray-100 shadow-2xl max-w-4xl w-full max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in duration-150 my-auto" onclick="event.stopPropagation()">
            <!-- Modal Header -->
            <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-gray-50 via-white to-gray-50 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shadow-sm">
                        <i class="fas fa-tasks text-lg"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-gray-900 text-base">Queue & Background Jobs</h3>
                            <span id="modal-queue-driver-chip" class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-700 uppercase">
                                {{ strtoupper($metrics['queue']['driver']) }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500">Inspect pending and failed background jobs, trigger workers, view error stack traces, retry or purge queue items</p>
                    </div>
                </div>
                <button type="button" id="btn-close-queue-modal-top" onclick="closeQueueModal()" class="w-9 h-9 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-500 hover:text-gray-700 flex items-center justify-center transition cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Modal Tab Navigation & Action Bar -->
            <div class="px-6 py-3 bg-gray-50/80 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <!-- Tabs -->
                <div class="flex items-center gap-2">
                    <button type="button" onclick="switchQueueTab('pending')" id="tab-btn-pending" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-teal-600 text-white shadow-2xs">
                        <i class="fas fa-inbox text-[11px]"></i>
                        <span>Pending Jobs</span>
                        <span id="badge-tab-pending" class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-white/20 text-white">{{ $metrics['queue']['pending_jobs'] }}</span>
                    </button>
                    <button type="button" onclick="switchQueueTab('failed')" id="tab-btn-failed" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-gray-100 text-gray-700 hover:bg-gray-200 shadow-2xs">
                        <i class="fas fa-exclamation-triangle text-[11px] text-amber-500"></i>
                        <span>Failed Jobs</span>
                        <span id="badge-tab-failed" class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-gray-200 text-gray-700">{{ $metrics['queue']['failed_jobs'] }}</span>
                    </button>
                </div>

                <!-- Actions for Pending Tab -->
                <div id="actions-tab-pending" class="flex items-center gap-2">
                    <button type="button" onclick="fetchQueueData()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 transition shadow-2xs">
                        <i id="btn-refresh-pending-icon" class="fas fa-sync-alt text-[10px] text-gray-500"></i>
                        <span>Refresh</span>
                    </button>
                    <button type="button" id="btn-process-pending" onclick="processPendingBatch()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 transition shadow-2xs">
                        <i class="fas fa-play text-[10px] text-teal-600"></i>
                        <span>Process Batch</span>
                    </button>
                    <button type="button" id="btn-purge-pending" onclick="purgePendingQueue()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 transition shadow-2xs">
                        <i class="fas fa-trash-alt text-[10px] text-amber-600"></i>
                        <span>Purge Pending</span>
                    </button>
                </div>

                <!-- Actions for Failed Tab (hidden by default) -->
                <div id="actions-tab-failed" class="hidden flex items-center gap-2">
                    <button type="button" onclick="fetchQueueData()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 transition shadow-2xs">
                        <i id="btn-refresh-failed-icon" class="fas fa-sync-alt text-[10px] text-gray-500"></i>
                        <span>Refresh</span>
                    </button>
                    <button type="button" id="btn-flush-all-jobs" onclick="flushAllFailedJobs()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-red-50 hover:bg-red-100 text-red-700 border border-red-200/80 transition shadow-2xs">
                        <i class="fas fa-trash-alt text-[10px] text-red-500"></i>
                        <span>Flush All Failed Jobs</span>
                    </button>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto flex-1 max-h-[60vh] space-y-4">
                <!-- Alert Banner -->
                <div id="modal-toast" class="hidden p-3 rounded-xl text-xs font-medium transition flex items-center justify-between">
                    <span id="modal-toast-msg"></span>
                    <button type="button" onclick="document.getElementById('modal-toast').classList.add('hidden')" class="text-xs ml-2 opacity-70 hover:opacity-100"><i class="fas fa-times"></i></button>
                </div>

                <!-- Loading State -->
                <div id="queue-jobs-loading" class="py-12 text-center hidden">
                    <i class="fas fa-spinner fa-spin text-2xl text-teal-500 mb-2"></i>
                    <p class="text-xs text-gray-500">Loading queue data from server...</p>
                </div>

                <!-- PANEL 1: PENDING JOBS -->
                <div id="panel-queue-pending">
                    <!-- Empty State -->
                    <div id="pending-jobs-empty" class="py-12 text-center hidden">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-teal-50 text-teal-500 flex items-center justify-center mb-3 shadow-inner">
                            <i class="fas fa-check-double text-2xl"></i>
                        </div>
                        <h4 class="text-sm font-bold text-gray-900">No Pending Background Jobs</h4>
                        <p class="text-xs text-gray-500 mt-1 max-w-md mx-auto">All queued jobs have been processed. The background queues are currently clear.</p>
                    </div>

                    <!-- Pending Jobs Table -->
                    <div id="pending-jobs-table-wrap" class="hidden">
                        <div class="overflow-x-auto rounded-2xl border border-gray-200 shadow-2xs">
                            <table class="w-full text-left text-xs text-gray-600">
                                <thead class="bg-gray-50/90 text-gray-700 uppercase font-semibold text-[10px] border-b border-gray-200 tracking-wider">
                                    <tr>
                                        <th class="py-3 px-4">Job Info</th>
                                        <th class="py-3 px-4">Queue</th>
                                        <th class="py-3 px-4">Dispatched At</th>
                                        <th class="py-3 px-4 text-center">Attempts</th>
                                        <th class="py-3 px-4 text-center min-w-[120px]">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100" id="pending-jobs-tbody">
                                    <!-- Populated dynamically by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- PANEL 2: FAILED JOBS -->
                <div id="panel-queue-failed" class="hidden">
                    <!-- Empty State (Healthy) -->
                    <div id="failed-jobs-empty" class="py-12 text-center hidden">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center mb-3 shadow-inner">
                            <i class="fas fa-check-circle text-2xl"></i>
                        </div>
                        <h4 class="text-sm font-bold text-gray-900">No Failed Background Jobs</h4>
                        <p class="text-xs text-gray-500 mt-1 max-w-md mx-auto">All background queues are healthy and running without exceptions. No failed jobs recorded in central database.</p>
                    </div>

                    <!-- Failed Jobs Table -->
                    <div id="failed-jobs-table-wrap" class="hidden">
                        <div class="overflow-x-auto rounded-2xl border border-gray-200 shadow-2xs">
                            <table class="w-full text-left text-xs text-gray-600">
                                <thead class="bg-gray-50/90 text-gray-700 uppercase font-semibold text-[10px] border-b border-gray-200 tracking-wider">
                                    <tr>
                                        <th class="py-3 px-4">Job Info</th>
                                        <th class="py-3 px-4">Queue / Conn</th>
                                        <th class="py-3 px-4">Failed At</th>
                                        <th class="py-3 px-4">Exception Reason</th>
                                        <th class="py-3 px-4 text-center min-w-[140px]">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100" id="failed-jobs-tbody">
                                    <!-- Populated dynamically by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex flex-wrap items-center justify-between gap-3 text-xs text-gray-500">
                <span class="flex items-center gap-1.5">
                    <i class="fas fa-shield-alt text-teal-500 text-xs"></i>
                    <span>Safe Queue Operations: Clearing failed job logs or purging queues does not alter tenant financial data.</span>
                </span>
                <button type="button" id="btn-close-queue-modal-bottom" onclick="closeQueueModal()" class="px-4 py-2 rounded-xl bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold text-xs transition shadow-2xs cursor-pointer">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('system-monitoring-root');
        if (!root) return;

        const snapshotUrl = root.getAttribute('data-snapshot-url');
        const pingUrl = root.getAttribute('data-ping-url');
        const queueDataUrl = root.getAttribute('data-queue-data-url');
        const processPendingUrl = root.getAttribute('data-process-pending-url');
        const purgePendingUrl = root.getAttribute('data-purge-pending-url');
        const failedJobsUrl = root.getAttribute('data-failed-jobs-url');
        const flushJobsUrl = root.getAttribute('data-flush-failed-jobs-url');
        const csrfToken = root.getAttribute('data-csrf-token');

        const refreshBtn = document.getElementById('btn-manual-refresh');
        const refreshIcon = document.getElementById('icon-refresh');
        const searchInput = document.getElementById('filter-tenant-input');

        let isFetching = false;
        let currentPage = 1;
        const pageSize = 10;
        let activeTab = 'pending';

        // Pagination & Search Engine
        function getFilteredRows() {
            const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
            const allRows = Array.from(document.querySelectorAll('.tenant-row'));
            if (!query) return allRows;
            return allRows.filter(row => {
                const searchData = row.getAttribute('data-search') || '';
                return searchData.includes(query);
            });
        }

        function renderPagination() {
            const allRows = Array.from(document.querySelectorAll('.tenant-row'));
            const filtered = getFilteredRows();
            const total = filtered.length;
            const totalPages = Math.max(1, Math.ceil(total / pageSize));

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            const startIndex = (currentPage - 1) * pageSize;
            const endIndex = Math.min(startIndex + pageSize, total);

            // Hide all rows first
            allRows.forEach(r => r.style.display = 'none');

            // Show current slice
            for (let i = startIndex; i < endIndex; i++) {
                if (filtered[i]) {
                    filtered[i].style.display = '';
                }
            }

            // Update footer labels
            const pagStart = document.getElementById('pag-start');
            const pagEnd = document.getElementById('pag-end');
            const pagTotal = document.getElementById('pag-total');

            if (pagStart) pagStart.textContent = total > 0 ? (startIndex + 1) : 0;
            if (pagEnd) pagEnd.textContent = endIndex;
            if (pagTotal) pagTotal.textContent = total;

            // Render pagination buttons
            const container = document.getElementById('pagination-controls');
            if (!container) return;
            container.innerHTML = '';

            if (totalPages <= 1 && total <= pageSize) {
                // If only 1 page, render single disabled or simple indicator
                container.innerHTML = `
                    <span class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-orange-600 text-white shadow-sm">1</span>
                `;
                return;
            }

            // Previous Button
            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = `px-2.5 py-1.5 rounded-lg text-xs font-medium border transition ${
                currentPage === 1 
                    ? 'border-gray-200 text-gray-300 cursor-not-allowed bg-gray-50' 
                    : 'border-gray-300 text-gray-700 hover:bg-orange-50 hover:text-orange-600 bg-white shadow-sm'
            }`;
            prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
            prevBtn.disabled = (currentPage === 1);
            prevBtn.addEventListener('click', (e) => {
                e.preventDefault();
                if (currentPage > 1) {
                    currentPage--;
                    renderPagination();
                }
            });
            container.appendChild(prevBtn);

            // Numbered Page Buttons
            let startPage = Math.max(1, currentPage - 2);
            let endPage = Math.min(totalPages, startPage + 4);
            if (endPage - startPage < 4) {
                startPage = Math.max(1, endPage - 4);
            }

            for (let p = startPage; p <= endPage; p++) {
                const pageBtn = document.createElement('button');
                pageBtn.type = 'button';
                const isCurrent = (p === currentPage);
                pageBtn.className = `px-3 py-1.5 rounded-lg text-xs font-semibold transition ${
                    isCurrent 
                        ? 'bg-gradient-to-r from-orange-500 to-orange-600 text-white shadow-sm' 
                        : 'border border-gray-200 text-gray-700 hover:bg-orange-50 hover:text-orange-600 bg-white'
                }`;
                pageBtn.textContent = p;
                pageBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    currentPage = p;
                    renderPagination();
                });
                container.appendChild(pageBtn);
            }

            // Next Button
            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = `px-2.5 py-1.5 rounded-lg text-xs font-medium border transition ${
                currentPage === totalPages 
                    ? 'border-gray-200 text-gray-300 cursor-not-allowed bg-gray-50' 
                    : 'border-gray-300 text-gray-700 hover:bg-orange-50 hover:text-orange-600 bg-white shadow-sm'
            }`;
            nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
            nextBtn.disabled = (currentPage === totalPages);
            nextBtn.addEventListener('click', (e) => {
                e.preventDefault();
                if (currentPage < totalPages) {
                    currentPage++;
                    renderPagination();
                }
            });
            container.appendChild(nextBtn);
        }

        // Initialize pagination on load
        renderPagination();

        // Search Filter for Tenant DBs with Pagination
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                currentPage = 1;
                renderPagination();
            });
        }

        // Ping single tenant DB
        document.querySelectorAll('.btn-ping-db').forEach(btn => {
            btn.addEventListener('click', async function() {
                const tenantId = this.getAttribute('data-tenant-id');
                if (!tenantId || !pingUrl) return;

                const icon = this.querySelector('i');
                const label = this.querySelector('.btn-ping-label');

                if (icon) {
                    icon.classList.remove('fa-bolt', 'text-amber-500');
                    icon.classList.add('fa-spinner', 'fa-spin');
                }
                if (label) {
                    label.textContent = 'Testing...';
                }

                try {
                    const res = await fetch(pingUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ tenant_id: tenantId })
                    });

                    const json = await res.json();
                    const statusCell = document.getElementById('cell-status-' + tenantId);

                    if (json.success && json.data) {
                        if (statusCell) {
                            statusCell.innerHTML = `
                                <div class="space-y-0.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>Online
                                    </span>
                                    <p class="text-[11px] font-mono text-emerald-700 font-semibold">${json.data.latency_ms} ms</p>
                                </div>
                            `;
                        }
                    } else {
                        if (statusCell) {
                            statusCell.innerHTML = `
                                <div class="space-y-0.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800" title="${json.message || 'Error'}">
                                        <i class="fas fa-times-circle mr-1 text-red-500"></i>Unreachable
                                    </span>
                                    <p class="text-[10px] text-red-600 truncate max-w-[130px]" title="${json.message || 'Error'}">${json.message || 'Error'}</p>
                                </div>
                            `;
                        }
                    }
                } catch (err) {
                    console.error('Ping error:', err);
                } finally {
                    if (icon) {
                        icon.classList.remove('fa-spinner', 'fa-spin');
                        icon.classList.add('fa-bolt', 'text-amber-500');
                    }
                    if (label) {
                        label.textContent = 'Ping';
                    }
                }
            });
        });

        // Live Poll Metrics
        async function fetchMetrics() {
            if (isFetching || !snapshotUrl) return;
            isFetching = true;
            if (refreshIcon) refreshIcon.classList.add('fa-spin');

            try {
                const response = await fetch(snapshotUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                });

                if (!response.ok) return;

                const data = await response.json();
                updateUI(data);
            } catch (err) {
                console.error('Monitoring snapshot error:', err);
            } finally {
                isFetching = false;
                if (refreshIcon) refreshIcon.classList.remove('fa-spin');
            }
        }

        function updateUI(data) {
            if (!data) return;

            // Timestamp
            const tsEl = document.getElementById('text-last-checked');
            if (tsEl && data.timestamp) tsEl.textContent = data.timestamp;

            // Overall Status
            if (data.overall_status) {
                const badgeOverall = document.getElementById('badge-overall');
                if (badgeOverall) {
                    badgeOverall.className = 'px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider ' + data.overall_status.badge_class;
                    badgeOverall.textContent = data.overall_status.label;
                }

                const lbl = document.getElementById('text-overall-label');
                if (lbl) lbl.textContent = data.overall_status.label;

                const msg = document.getElementById('text-overall-msg');
                if (msg) msg.textContent = data.overall_status.message;
            }

            // CPU
            if (data.cpu) {
                const cpuPct = document.getElementById('val-cpu-percent');
                if (cpuPct) cpuPct.textContent = data.cpu.usage_percent + '%';

                const cpuCores = document.getElementById('val-cpu-cores');
                if (cpuCores) cpuCores.textContent = data.cpu.cores + ' Cores';

                const badgeCores = document.getElementById('badge-cpu-cores');
                if (badgeCores) badgeCores.textContent = data.cpu.cores + ' Cores';

                const coreCountEl = document.getElementById('val-cpu-core-count');
                if (coreCountEl) coreCountEl.textContent = data.cpu.cores + ' Cores';

                const cpuLoad = document.getElementById('val-cpu-load');
                if (cpuLoad) cpuLoad.textContent = data.cpu.load_1min;

                const cpuBar = document.getElementById('bar-cpu-percent');
                if (cpuBar) {
                    cpuBar.style.width = data.cpu.usage_percent + '%';
                    if (data.cpu.usage_percent > 85) {
                        cpuBar.className = 'h-full bg-red-500 rounded-full transition-all duration-500';
                    } else {
                        cpuBar.className = 'h-full bg-gradient-to-r from-amber-400 to-orange-500 rounded-full transition-all duration-500';
                    }
                }

                const cpuModel = document.getElementById('val-cpu-model');
                if (cpuModel && (data.cpu.model || data.cpu.architecture)) {
                    const modelText = data.cpu.model || data.cpu.architecture;
                    cpuModel.textContent = modelText;
                    if (cpuModel.parentElement) cpuModel.parentElement.title = modelText;
                }

                const srvCpuModel = document.getElementById('srv-cpu-model');
                if (srvCpuModel && data.cpu.model) {
                    srvCpuModel.textContent = data.cpu.model;
                    srvCpuModel.title = data.cpu.model;
                }

                const srvCpuCores = document.getElementById('srv-cpu-cores');
                if (srvCpuCores) srvCpuCores.textContent = data.cpu.cores + ' Cores (' + data.cpu.architecture + ')';

                const srvCpuLoad = document.getElementById('srv-cpu-load');
                if (srvCpuLoad) srvCpuLoad.textContent = '1m: ' + data.cpu.load_1min + ' | 5m: ' + data.cpu.load_5min + ' | 15m: ' + data.cpu.load_15min;
            }

            // Memory
            if (data.memory) {
                const cur = document.getElementById('val-mem-current');
                if (cur) cur.textContent = data.memory.current;

                const lim = document.getElementById('val-mem-limit');
                if (lim) lim.textContent = '/ ' + data.memory.limit;

                const pct = document.getElementById('val-mem-percent');
                if (pct) pct.textContent = data.memory.percent_used + '%';

                const bar = document.getElementById('bar-mem-percent');
                if (bar) bar.style.width = data.memory.percent_used + '%';

                const peak = document.getElementById('val-mem-peak');
                if (peak) peak.textContent = data.memory.peak;
            }

            // Disk
            if (data.disk) {
                const used = document.getElementById('val-disk-used');
                if (used) used.textContent = data.disk.used;

                const tot = document.getElementById('val-disk-total');
                if (tot) tot.textContent = '/ ' + data.disk.total;

                const free = document.getElementById('val-disk-free');
                if (free) free.textContent = data.disk.free;

                const dpct = document.getElementById('val-disk-percent');
                if (dpct) dpct.textContent = data.disk.percent_used + '%';

                const dbar = document.getElementById('bar-disk-percent');
                if (dbar) dbar.style.width = data.disk.percent_used + '%';
            }

            // Central Database
            if (data.database) {
                const dbStatus = document.getElementById('val-db-status');
                if (dbStatus) {
                    dbStatus.textContent = data.database.connected ? 'Online' : 'Offline';
                    dbStatus.className = 'text-2xl font-extrabold ' + (data.database.connected ? 'text-emerald-600' : 'text-red-600');
                }

                const dbLat = document.getElementById('val-db-latency');
                if (dbLat) dbLat.textContent = '(' + data.database.latency_ms + ' ms)';

                const dbConns = document.getElementById('val-db-conns');
                if (dbConns) dbConns.textContent = data.database.active_connections;

                const dbSize = document.getElementById('val-db-size');
                if (dbSize) dbSize.textContent = data.database.size;
            }

            // Queue & Background jobs
            if (data.queue) {
                const qDriver = document.getElementById('val-queue-driver');
                if (qDriver) qDriver.textContent = data.queue.driver;

                const qPending = document.getElementById('val-queue-pending');
                if (qPending) qPending.textContent = data.queue.pending_jobs;

                const qFailed = document.getElementById('val-queue-failed');
                if (qFailed) {
                    qFailed.textContent = data.queue.failed_jobs;
                    qFailed.className = 'font-semibold ' + (data.queue.failed_jobs > 0 ? 'text-amber-600' : 'text-gray-700');
                }

                const qBadge = document.getElementById('badge-queue-status');
                if (qBadge) {
                    if (data.queue.failed_jobs > 0) {
                        qBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-semibold flex items-center gap-1.5 bg-amber-100 text-amber-800';
                        qBadge.innerHTML = `<i class="fas fa-exclamation-circle text-amber-500"></i><span>${data.queue.failed_jobs} Failed Jobs</span>`;
                    } else {
                        qBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-semibold flex items-center gap-1.5 bg-emerald-100 text-emerald-800';
                        qBadge.innerHTML = `<i class="fas fa-check-circle text-emerald-500"></i><span>Healthy</span>`;
                    }
                }

                const bPending = document.getElementById('badge-tab-pending');
                if (bPending) bPending.textContent = data.queue.pending_jobs;

                const bFailed = document.getElementById('badge-tab-failed');
                if (bFailed) bFailed.textContent = data.queue.failed_jobs;
            }

            // Tenant DBs KPI
            if (data.tenant_databases) {
                const tTot = document.getElementById('val-tdb-total');
                if (tTot) tTot.textContent = data.tenant_databases.total_dbs;

                const tOn = document.getElementById('val-tdb-online');
                if (tOn) tOn.textContent = data.tenant_databases.online_count;

                const tRem = document.getElementById('val-tdb-remote');
                if (tRem) tRem.textContent = data.tenant_databases.remote_count;

                const tSz = document.getElementById('val-tdb-size');
                if (tSz) tSz.textContent = data.tenant_databases.total_size;

                const tLat = document.getElementById('val-tdb-avglat');
                if (tLat) tLat.textContent = data.tenant_databases.avg_latency_ms + ' ms';

                const badgeCnt = document.getElementById('count-tenants-badge');
                if (badgeCnt && data.tenant_databases.tenants) {
                    badgeCnt.textContent = data.tenant_databases.tenants.length + ' DBs';
                }

                if (Array.isArray(data.tenant_databases.tenants)) {
                    data.tenant_databases.tenants.forEach(t => {
                        const cell = document.getElementById('cell-status-' + t.tenant_id);
                        if (cell) {
                            if (t.connected) {
                                cell.innerHTML = `
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>Online
                                        </span>
                                        <p class="text-[11px] font-mono text-emerald-700 font-semibold">${t.latency_ms} ms</p>
                                    </div>
                                `;
                            } else {
                                cell.innerHTML = `
                                    <div class="space-y-0.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800" title="${t.error || ''}">
                                            <i class="fas fa-times-circle mr-1 text-red-500"></i>Unreachable
                                        </span>
                                        <p class="text-[10px] text-red-600 truncate max-w-[130px]" title="${t.error || ''}">${t.error || 'Error'}</p>
                                    </div>
                                `;
                            }
                        }
                    });
                }
            }
        }

        if (refreshBtn) {
            refreshBtn.addEventListener('click', fetchMetrics);
        }

        setInterval(fetchMetrics, 10000);

        // ── QUEUE MANAGEMENT JAVASCRIPT HANDLERS ──
        function showToast(msg, isSuccess = true) {
            const toast = document.getElementById('modal-toast');
            const toastMsg = document.getElementById('modal-toast-msg');
            if (!toast || !toastMsg) return;

            toastMsg.textContent = msg;
            toast.className = `p-3 rounded-xl text-xs font-medium transition flex items-center justify-between shadow-2xs ${
                isSuccess ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-800'
            }`;
            toast.classList.remove('hidden');

            setTimeout(() => {
                toast.classList.add('hidden');
            }, 5000);
        }

        window.openQueueModal = function() {
            const m = document.getElementById('queue-management-modal');
            if (m) {
                m.style.display = 'flex';
                m.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                fetchQueueData();
            }
        };

        window.closeQueueModal = function() {
            const m = document.getElementById('queue-management-modal');
            if (m) {
                m.style.display = 'none';
                m.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        };

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' || e.key === 'Esc') {
                window.closeQueueModal();
            }
        });

        window.switchQueueTab = function(tab) {
            activeTab = tab;
            const btnPending = document.getElementById('tab-btn-pending');
            const btnFailed = document.getElementById('tab-btn-failed');
            const actionsPending = document.getElementById('actions-tab-pending');
            const actionsFailed = document.getElementById('actions-tab-failed');
            const panelPending = document.getElementById('panel-queue-pending');
            const panelFailed = document.getElementById('panel-queue-failed');

            if (tab === 'pending') {
                if (btnPending) btnPending.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-teal-600 text-white shadow-2xs';
                if (btnFailed) btnFailed.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-gray-100 text-gray-700 hover:bg-gray-200 shadow-2xs';
                if (actionsPending) actionsPending.classList.remove('hidden');
                if (actionsFailed) actionsFailed.classList.add('hidden');
                if (panelPending) panelPending.classList.remove('hidden');
                if (panelFailed) panelFailed.classList.add('hidden');
            } else {
                if (btnFailed) btnFailed.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-teal-600 text-white shadow-2xs';
                if (btnPending) btnPending.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-2 bg-gray-100 text-gray-700 hover:bg-gray-200 shadow-2xs';
                if (actionsFailed) actionsFailed.classList.remove('hidden');
                if (actionsPending) actionsPending.classList.add('hidden');
                if (panelFailed) panelFailed.classList.remove('hidden');
                if (panelPending) panelPending.classList.add('hidden');
            }
        };

        window.toggleJobTrace = function(id) {
            const traceEl = document.getElementById('trace-' + id);
            if (traceEl) {
                traceEl.classList.toggle('hidden');
            }
        };

        window.fetchQueueData = async function() {
            const loadingEl = document.getElementById('queue-jobs-loading');
            const pendingEmpty = document.getElementById('pending-jobs-empty');
            const pendingTableWrap = document.getElementById('pending-jobs-table-wrap');
            const pendingTbody = document.getElementById('pending-jobs-tbody');

            const failedEmpty = document.getElementById('failed-jobs-empty');
            const failedTableWrap = document.getElementById('failed-jobs-table-wrap');
            const failedTbody = document.getElementById('failed-jobs-tbody');

            const iconPending = document.getElementById('btn-refresh-pending-icon');
            const iconFailed = document.getElementById('btn-refresh-failed-icon');

            if (iconPending) iconPending.classList.add('fa-spin');
            if (iconFailed) iconFailed.classList.add('fa-spin');
            if (loadingEl) loadingEl.classList.remove('hidden');

            try {
                const res = await fetch(queueDataUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    cache: 'no-store'
                });

                const json = await res.json();
                if (json.success) {
                    const pendingJobs = json.pending_jobs || [];
                    const failedJobs = json.failed_jobs || [];

                    // Update Tab Badges
                    const badgePending = document.getElementById('badge-tab-pending');
                    if (badgePending) badgePending.textContent = pendingJobs.length;

                    const badgeFailed = document.getElementById('badge-tab-failed');
                    if (badgeFailed) badgeFailed.textContent = failedJobs.length;

                    // Render Pending Table
                    if (pendingJobs.length === 0) {
                        if (pendingEmpty) pendingEmpty.classList.remove('hidden');
                        if (pendingTableWrap) pendingTableWrap.classList.add('hidden');
                    } else {
                        if (pendingEmpty) pendingEmpty.classList.add('hidden');
                        if (pendingTableWrap) pendingTableWrap.classList.remove('hidden');

                        if (pendingTbody) {
                            pendingTbody.innerHTML = pendingJobs.map(j => `
                                <tr class="hover:bg-gray-50/80 transition-colors">
                                    <td class="py-3 px-4">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-gray-900 font-mono text-[11px]">#${escapeHtml(j.id)}</span>
                                                <span class="font-semibold text-gray-800">${escapeHtml(j.job_name)}</span>
                                                ${j.tenant_id ? `<span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-teal-50 text-teal-700 border border-teal-200">Tenant: ${escapeHtml(j.tenant_id)}</span>` : ''}
                                            </div>
                                            <p class="text-[10px] text-gray-400 font-mono truncate max-w-xs" title="${escapeHtml(j.job_full_class)}">${escapeHtml(j.job_full_class)}</p>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-semibold font-mono text-[10px]">${escapeHtml(j.queue)}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="font-mono text-[11px] text-gray-600 block">${escapeHtml(j.created_at)}</span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold font-mono ${j.attempts > 0 ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600'}">${j.attempts}</span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button type="button" onclick="processPendingBatch('${escapeHtml(j.queue)}')" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 transition shadow-2xs cursor-pointer" title="Process queue batch">
                                            <i class="fas fa-play text-[9px]"></i> Process
                                        </button>
                                    </td>
                                </tr>
                            `).join('');
                        }
                    }

                    // Render Failed Table
                    if (failedJobs.length === 0) {
                        if (failedEmpty) failedEmpty.classList.remove('hidden');
                        if (failedTableWrap) failedTableWrap.classList.add('hidden');
                    } else {
                        if (failedEmpty) failedEmpty.classList.add('hidden');
                        if (failedTableWrap) failedTableWrap.classList.remove('hidden');

                        if (failedTbody) {
                            failedTbody.innerHTML = failedJobs.map(j => `
                                <tr class="hover:bg-gray-50/80 transition-colors" id="job-row-${j.id}">
                                    <td class="py-3 px-4">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-gray-900 font-mono text-[11px]">#${j.id}</span>
                                                <span class="font-semibold text-gray-800">${escapeHtml(j.job_name)}</span>
                                                ${j.tenant_id ? `<span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-teal-50 text-teal-700 border border-teal-200">Tenant: ${escapeHtml(j.tenant_id)}</span>` : ''}
                                            </div>
                                            <p class="text-[10px] text-gray-400 font-mono truncate max-w-xs" title="${escapeHtml(j.uuid)}">UUID: ${escapeHtml(j.uuid)}</p>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="space-y-0.5 font-mono text-[11px]">
                                            <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-semibold text-[10px]">${escapeHtml(j.queue)}</span>
                                            <p class="text-[10px] text-gray-500">Conn: ${escapeHtml(j.connection)}</p>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="font-mono text-[11px] text-gray-600 block">${escapeHtml(j.failed_at)}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="max-w-xs">
                                            <p class="text-[11px] text-red-600 font-medium truncate" title="${escapeHtml(j.exception_summary)}">
                                                ${escapeHtml(j.exception_summary)}
                                            </p>
                                            <button type="button" onclick="toggleJobTrace(${j.id})" class="mt-1 text-[10px] text-teal-600 hover:text-teal-800 font-semibold flex items-center gap-1 cursor-pointer">
                                                <i class="fas fa-code text-[9px]"></i> View Stack Trace
                                            </button>
                                            <div id="trace-${j.id}" class="hidden mt-2 p-2 rounded-lg bg-slate-900 text-slate-100 font-mono text-[10px] max-h-40 overflow-y-auto whitespace-pre-wrap select-all">
                                                ${escapeHtml(j.exception_full)}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" onclick="retrySingleJob(${j.id})" id="btn-retry-${j.id}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 transition shadow-2xs cursor-pointer" title="Retry this job">
                                                <i class="fas fa-redo text-[9px]"></i> Retry
                                            </button>
                                            <button type="button" onclick="deleteSingleJob(${j.id})" id="btn-del-${j.id}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 transition shadow-2xs cursor-pointer" title="Delete job log">
                                                <i class="fas fa-trash text-[9px]"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            `).join('');
                        }
                    }
                }
            } catch (err) {
                console.error('Fetch queue data error:', err);
                showToast('Failed to load queue data.', false);
            } finally {
                if (loadingEl) loadingEl.classList.add('hidden');
                if (iconPending) iconPending.classList.remove('fa-spin');
                if (iconFailed) iconFailed.classList.remove('fa-spin');
            }
        };

        window.processPendingBatch = async function(queue = null) {
            const btn = document.getElementById('btn-process-pending');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin text-[10px]"></i> Processing...';
            }

            try {
                const res = await fetch(processPendingUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ queue: queue })
                });

                const json = await res.json();
                if (json.success) {
                    showToast('Pending queue batch processed successfully.');
                    fetchQueueData();
                    fetchMetrics();
                } else {
                    showToast(json.message || 'Failed to process queue batch.', false);
                }
            } catch (err) {
                showToast('Error communicating with server.', false);
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-play text-[10px] text-teal-600"></i> Process Batch';
                }
            }
        };

        window.purgePendingQueue = async function(queue = null) {
            if (!confirm('Are you sure you want to purge pending background jobs? This will clear queued tasks.')) return;

            const btn = document.getElementById('btn-purge-pending');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin text-[10px]"></i> Purging...';
            }

            try {
                const res = await fetch(purgePendingUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ queue: queue })
                });

                const json = await res.json();
                if (json.success) {
                    showToast('Pending queue purged successfully.');
                    fetchQueueData();
                    fetchMetrics();
                } else {
                    showToast(json.message || 'Failed to purge queue.', false);
                }
            } catch (err) {
                showToast('Error communicating with server.', false);
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-trash-alt text-[10px] text-amber-600"></i> Purge Pending';
                }
            }
        };

        window.retrySingleJob = async function(id) {
            const btn = document.getElementById('btn-retry-' + id);
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin text-[9px]"></i> Retrying...';
            }

            try {
                const res = await fetch(`/super-admin/monitoring/failed-jobs/${id}/retry`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const json = await res.json();
                if (json.success) {
                    showToast(`Job #${id} retried successfully.`);
                    fetchQueueData();
                    fetchMetrics();
                } else {
                    showToast(json.message || `Failed to retry job #${id}.`, false);
                }
            } catch (err) {
                showToast('Error communicating with server.', false);
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-redo text-[9px]"></i> Retry';
                }
            }
        };

        window.deleteSingleJob = async function(id) {
            if (!confirm(`Are you sure you want to delete failed job #${id}?`)) return;

            const btn = document.getElementById('btn-del-' + id);
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin text-[9px]"></i>';
            }

            try {
                const res = await fetch(`/super-admin/monitoring/failed-jobs/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const json = await res.json();
                if (json.success) {
                    showToast(`Job #${id} deleted.`);
                    fetchQueueData();
                    fetchMetrics();
                } else {
                    showToast(json.message || `Failed to delete job #${id}.`, false);
                }
            } catch (err) {
                showToast('Error communicating with server.', false);
            }
        };

        window.flushAllFailedJobs = async function() {
            if (!confirm('Are you sure you want to clear/flush all failed queue jobs? This action is safe and only removes error logs.')) return;

            const btn = document.getElementById('btn-flush-all-jobs');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin text-[10px]"></i> Flushing...';
            }

            try {
                const res = await fetch(flushJobsUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const json = await res.json();
                if (json.success) {
                    showToast('All failed queue jobs flushed successfully!');
                    fetchQueueData();
                    fetchMetrics();
                } else {
                    showToast(json.message || 'Failed to flush queue jobs.', false);
                }
            } catch (err) {
                showToast('Error communicating with server.', false);
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-trash-alt text-[10px] text-red-500"></i> Flush All Failed Jobs';
                }
            }
        };

        function escapeHtml(str) {
            if (!str) return '';
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    });
</script>
@endpush
@endsection
