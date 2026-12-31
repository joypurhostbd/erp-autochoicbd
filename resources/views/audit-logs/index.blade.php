@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    {{-- Header --}}
    <div class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-slate-700 via-slate-800 to-slate-900 rounded-2xl flex items-center justify-center shadow-lg shadow-slate-900/20">
                    <i class="fas fa-history text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 tracking-tight">Audit Logs</h1>
                    <p class="text-sm text-gray-500 mt-0.5">Who did what, when and where — complete immutable enterprise activity trail</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('audit-logs.export') }}" id="audit-logs-export-btn" class="inline-flex items-center px-4 py-2.5 rounded-xl border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 hover:text-orange-600 transition-all shadow-sm">
                    <i class="fas fa-file-csv mr-2 text-green-600 text-base"></i> Export CSV
                </a>
            </div>
        </div>
    </div>

    {{-- Metrics / Stats Cards --}}
    @if(isset($stats))
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-sm hover:shadow transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Recorded Logs</p>
                    <p class="text-xl sm:text-2xl font-bold text-gray-900 mt-1" id="stat-total-logs">{{ number_format($stats['total_logs'] ?? 0) }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fas fa-database text-lg"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-sm hover:shadow transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Today's Activity</p>
                    <p class="text-xl sm:text-2xl font-bold text-gray-900 mt-1" id="stat-today-logs">{{ number_format($stats['today_logs'] ?? 0) }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fas fa-bolt text-lg"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-sm hover:shadow transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Errors &amp; Warnings</p>
                    <p class="text-xl sm:text-2xl font-bold text-red-600 mt-1" id="stat-error-logs">{{ number_format($stats['error_logs'] ?? 0) }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-lg"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-sm hover:shadow transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Active Actors</p>
                    <p class="text-xl sm:text-2xl font-bold text-indigo-600 mt-1" id="stat-unique-users">{{ number_format($stats['unique_users'] ?? 0) }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fas fa-users text-lg"></i>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6 mb-6">
        <form method="GET" action="{{ route('audit-logs.index') }}" id="audit-logs-filter-form" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
                <div class="sm:col-span-2 lg:col-span-2">
                    <label for="search" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-search mr-1 text-gray-400"></i> Search
                    </label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                        placeholder="Search description, order#, IP, user, model..."
                        class="block w-full rounded-xl border-gray-200 bg-gray-50/50 shadow-sm focus:bg-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>
                <div>
                    <label for="user_id" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-user mr-1 text-gray-400"></i> Actor
                    </label>
                    <select name="user_id" id="user_id" class="block w-full rounded-xl border-gray-200 bg-gray-50/50 shadow-sm focus:bg-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">All Actors</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ request('user_id') == (string)$u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="action" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-bolt mr-1 text-gray-400"></i> Action
                    </label>
                    <select name="action" id="action" class="block w-full rounded-xl border-gray-200 bg-gray-50/50 shadow-sm focus:bg-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">All Actions</option>
                        @foreach($actions as $key => $label)
                            <option value="{{ $key }}" {{ request('action') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="model_type" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-cube mr-1 text-gray-400"></i> Entity / Model
                    </label>
                    <select name="model_type" id="model_type" class="block w-full rounded-xl border-gray-200 bg-gray-50/50 shadow-sm focus:bg-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">All Entities</option>
                        @foreach($modelTypes as $type)
                            <option value="{{ $type }}" {{ request('model_type') == $type ? 'selected' : '' }}>{{ class_basename($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-flag mr-1 text-gray-400"></i> Status
                    </label>
                    <select name="status" id="status" class="block w-full rounded-xl border-gray-200 bg-gray-50/50 shadow-sm focus:bg-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date_from" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i> From Date
                    </label>
                    <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}"
                        class="block w-full rounded-xl border-gray-200 bg-gray-50/50 shadow-sm focus:bg-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>
                <div>
                    <label for="date_to" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-calendar-alt mr-1 text-gray-400"></i> To Date
                    </label>
                    <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}"
                        class="block w-full rounded-xl border-gray-200 bg-gray-50/50 shadow-sm focus:bg-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>
                <div>
                    <label for="per_page" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1.5">
                        <i class="fas fa-list-ol mr-1 text-gray-400"></i> Per Page
                    </label>
                    <select name="per_page" id="per_page" class="block w-full rounded-xl border-gray-200 bg-gray-50/50 shadow-sm focus:bg-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="15" {{ request('per_page') == '15' ? 'selected' : '' }}>15 items</option>
                        <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25 items</option>
                        <option value="50" {{ (!request('per_page') || request('per_page') == '50') ? 'selected' : '' }}>50 items</option>
                        <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100 items</option>
                        <option value="200" {{ request('per_page') == '200' ? 'selected' : '' }}>200 items</option>
                    </select>
                </div>
            </div>

            {{-- Quick Date Range Buttons & Action Controls --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-gray-100">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-xs font-medium text-gray-400 mr-1">Quick Range:</span>
                    <button type="button" data-range="today" class="quick-range-btn px-2.5 py-1 text-xs font-medium rounded-lg bg-gray-100 text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">Today</button>
                    <button type="button" data-range="yesterday" class="quick-range-btn px-2.5 py-1 text-xs font-medium rounded-lg bg-gray-100 text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">Yesterday</button>
                    <button type="button" data-range="7days" class="quick-range-btn px-2.5 py-1 text-xs font-medium rounded-lg bg-gray-100 text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">Last 7 Days</button>
                    <button type="button" data-range="30days" class="quick-range-btn px-2.5 py-1 text-xs font-medium rounded-lg bg-gray-100 text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">Last 30 Days</button>
                    <button type="button" data-range="this_month" class="quick-range-btn px-2.5 py-1 text-xs font-medium rounded-lg bg-gray-100 text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">This Month</button>
                </div>
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('audit-logs.index') }}" id="audit-logs-clear-btn" class="inline-flex items-center px-3.5 py-1.5 rounded-xl border border-gray-200 bg-white text-xs font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors">
                        <i class="fas fa-undo mr-1.5 text-gray-400"></i> Reset Filters
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div id="audit-logs-filter-error" role="alert" aria-live="polite" class="hidden mb-4"></div>

    {{-- Table (replaced via AJAX) --}}
    <div id="audit-logs-table-section" class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden transition-opacity duration-200">
        @include('audit-logs.partials.table')
    </div>

    {{-- Pagination --}}
    <div id="audit-logs-pagination" class="mt-5">
        {{ $auditLogs->appends(request()->query())->links() }}
    </div>
</div>

@include('partials.live-table-filter')
<script>
(function() {
    const form = document.getElementById('audit-logs-filter-form');
    const tableEl = document.getElementById('audit-logs-table-section');
    const clearBtn = document.getElementById('audit-logs-clear-btn');
    const exportBtn = document.getElementById('audit-logs-export-btn');
    const baseUrl = '{{ route('audit-logs.index') }}';
    const exportBaseUrl = '{{ route('audit-logs.export') }}';

    function updateExportUrl(currentUrl) {
        if (!exportBtn) return;
        const exportUrl = new URL(exportBaseUrl, window.location.origin);
        const sourceUrl = new URL(currentUrl || window.location.href, window.location.origin);
        sourceUrl.searchParams.forEach(function(value, key) {
            if (key !== 'page' && String(value).trim() !== '') {
                exportUrl.searchParams.set(key, value);
            }
        });
        exportBtn.href = exportUrl.toString();
    }

    function setLoading(loading) {
        if (!tableEl) return;
        tableEl.style.opacity = loading ? '0.5' : '1';
        tableEl.style.pointerEvents = loading ? 'none' : '';
    }

    const filter = typeof window.createLiveTableFilter === 'function'
        ? window.createLiveTableFilter({
            form: '#audit-logs-filter-form',
            baseUrl: baseUrl,
            errorContainer: '#audit-logs-filter-error',
            debounceMs: 300,
            changeSelector: 'select, input[type="date"]',
            resetPageOnFilter: 'delete',
            syncHistory: true,
            targets: [
                { key: 'table_html', selector: '#audit-logs-table-section', mode: 'innerHTML' },
                { key: 'pagination_html', selector: '#audit-logs-pagination', mode: 'innerHTML' },
            ],
            paginationSelector: '#audit-logs-pagination',
            onLoadingChange: setLoading,
            onUrlChange: updateExportUrl,
            onSuccess: function(data) {
                if (data.stats) {
                    const totalEl = document.getElementById('stat-total-logs');
                    const todayEl = document.getElementById('stat-today-logs');
                    const errorEl = document.getElementById('stat-error-logs');
                    const usersEl = document.getElementById('stat-unique-users');
                    if (totalEl) totalEl.textContent = Number(data.stats.total_logs || 0).toLocaleString();
                    if (todayEl) todayEl.textContent = Number(data.stats.today_logs || 0).toLocaleString();
                    if (errorEl) errorEl.textContent = Number(data.stats.error_logs || 0).toLocaleString();
                    if (usersEl) usersEl.textContent = Number(data.stats.unique_users || 0).toLocaleString();
                }
            },
        })
        : null;

    // Quick Date Range Handler
    document.querySelectorAll('.quick-range-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const range = this.dataset.range;
            const today = new Date();
            const formatDate = d => d.toISOString().split('T')[0];

            let from = '';
            let to = formatDate(today);

            if (range === 'today') {
                from = formatDate(today);
            } else if (range === 'yesterday') {
                const y = new Date(today);
                y.setDate(y.getDate() - 1);
                from = formatDate(y);
                to = formatDate(y);
            } else if (range === '7days') {
                const d7 = new Date(today);
                d7.setDate(d7.getDate() - 6);
                from = formatDate(d7);
            } else if (range === '30days') {
                const d30 = new Date(today);
                d30.setDate(d30.getDate() - 29);
                from = formatDate(d30);
            } else if (range === 'this_month') {
                const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
                from = formatDate(startOfMonth);
            }

            document.getElementById('date_from').value = from;
            document.getElementById('date_to').value = to;
            if (filter) filter.applyFilters();
        });
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (filter) {
                filter.clearFilters();
            } else if (form) {
                form.reset();
            }
        });
    }

    updateExportUrl(filter ? filter.buildUrl(undefined, { applyPageReset: false }) : window.location.href);
})();
</script>
@endsection

