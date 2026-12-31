@extends('layouts.super-admin')

@section('title', 'Backups & Disaster Recovery')

@section('content')
<script>
function backupDashboard() {
    return {
        activeTab: 'backups',
        showAdvanced: false,
        showCreateModal: false,
        showManifestModal: false,
        showErrorModal: false,
        errorModalData: { id: null, name: '', message: '' },
        isRetrying: false,
        showRestoreModal: false,
        showDestinationModal: false,
        showLogModal: false,
        showScheduleModal: false,
        isSavingSchedule: false,
        scheduleForm: @json($scheduleConfig),
        destDriver: 'sftp',
        scheduleDestMode: @json($scheduleDestMode),
        scheduleSelectedDests: @json($selectedScheduleDests),
        allDestinationIds: @json($allDestinationIds),
        manifestData: null,
        manifestLoading: false,
        restoreId: null,
        restoreName: '',
        logType: '',
        logTitle: '',
        logFilePath: '',
        logContent: '',
        logLoading: false,
        logLastModified: '',
        logSize: 0,
        copyFeedback: {},
        isSubmittingBackup: false,
        isPurgingJunk: false,
        isPolling: false,
        pollPercentage: 0,
        pollStep: '',
        pollName: '',
        _pollTimer: null,
        allTenantIds: @json($tenants->pluck('id')),
        formData: {
            scope: 'system_wide',
            tenant_id: '',
            selected_tenants: @json($tenants->pluck('id')),
            tenant_search: '',
            type: 'all',
            mode: 'incremental',
        },
        init() {
            if (!this.scheduleForm.strategy) {
                if (this.scheduleForm.mode === 'full') {
                    this.scheduleForm.strategy = 'full_only';
                } else if (this.scheduleForm.full_backup_enabled) {
                    this.scheduleForm.strategy = 'incremental_with_full';
                } else {
                    this.scheduleForm.strategy = 'incremental_only';
                }
            }
            this.scheduleForm.destinations_mode = this.scheduleDestMode;
            this.scheduleForm.destination_ids = [...this.scheduleSelectedDests];

            @if(isset($activeRunningBackup) && $activeRunningBackup)
                this.startPolling({{ $activeRunningBackup->id }}, '{{ $activeRunningBackup->name }}');
            @endif
        },
        onStrategyChange() {
            if (this.scheduleForm.strategy === 'incremental_with_full') {
                this.scheduleForm.mode = 'incremental';
                this.scheduleForm.full_backup_enabled = true;
            } else if (this.scheduleForm.strategy === 'incremental_only') {
                this.scheduleForm.mode = 'incremental';
                this.scheduleForm.full_backup_enabled = false;
            } else if (this.scheduleForm.strategy === 'full_only') {
                this.scheduleForm.mode = 'full';
                this.scheduleForm.full_backup_enabled = false;
            }
        },
        hasTimeConflict() {
            if (this.scheduleForm.strategy !== 'incremental_with_full' || !this.scheduleForm.full_backup_enabled) {
                return false;
            }
            return (this.scheduleForm.time || '03:15') === (this.scheduleForm.full_backup_time || '01:00');
        },
        toggleAllScheduleDests() {
            if (this.scheduleForm.destination_ids.length === this.allDestinationIds.length) {
                this.scheduleForm.destination_ids = [];
            } else {
                this.scheduleForm.destination_ids = [...this.allDestinationIds];
            }
        },
        getLivePolicySummary() {
            const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            let text = '';
            if (!this.scheduleForm.is_active) {
                return 'Automated scheduled routines are currently disabled. Backups will only trigger on manual command.';
            }

            if (this.scheduleForm.strategy === 'full_only') {
                text += 'Full Standalone Snapshots will execute ' + this.scheduleForm.frequency;
                if (this.scheduleForm.frequency !== 'hourly') text += ' at ' + (this.scheduleForm.time || '03:15');
                if (this.scheduleForm.frequency === 'weekly') text += ' (' + (days[this.scheduleForm.day_of_week] || 'Sunday') + ')';
            } else if (this.scheduleForm.strategy === 'incremental_only') {
                text += 'Continuous Incremental backups will execute ' + this.scheduleForm.frequency;
                if (this.scheduleForm.frequency !== 'hourly') text += ' at ' + (this.scheduleForm.time || '03:15');
                if (this.scheduleForm.frequency === 'weekly') text += ' (' + (days[this.scheduleForm.day_of_week] || 'Sunday') + ')';
                text += ' in a single ongoing chain.';
            } else {
                text += 'Incremental deltas will execute ' + this.scheduleForm.frequency;
                if (this.scheduleForm.frequency !== 'hourly') text += ' at ' + (this.scheduleForm.time || '03:15');
                if (this.scheduleForm.full_backup_enabled) {
                    text += ', sealed with a Full Base Snapshot every ' + (this.scheduleForm.full_backup_frequency === 'monthly' ? 'Month (Day ' + this.scheduleForm.full_backup_day_of_month + ')' : (days[this.scheduleForm.full_backup_day_of_week] || 'Sunday')) + ' at ' + (this.scheduleForm.full_backup_time || '01:00');
                }
            }

            if (this.scheduleForm.destinations_mode === 'all') {
                text += ' to All Active Destinations';
            } else {
                text += ' to ' + (this.scheduleForm.destination_ids ? this.scheduleForm.destination_ids.length : 0) + ' selected storage endpoint(s)';
            }

            if (this.scheduleForm.retention_enabled) {
                text += '. Archives older than ' + this.scheduleForm.retention_days + ' days will be pruned at ' + (this.scheduleForm.prune_time || '04:30') + ', preserving at least ' + this.scheduleForm.keep_minimum_count + ' snapshots with parent protection.';
            }

            return text;
        },
        toggleAllBatchTenants() {
            if (this.formData.selected_tenants.length === this.allTenantIds.length) {
                this.formData.selected_tenants = [];
            } else {
                this.formData.selected_tenants = [...this.allTenantIds];
            }
        },
        isTenantVisible(id, adminName, plan) {
            if (!this.formData.tenant_search) return true;
            const q = this.formData.tenant_search.toLowerCase();
            const text = (id + ' ' + (adminName || '') + ' ' + (plan || '')).toLowerCase();
            return text.includes(q);
        },
        openCreateModal() {
            this.showCreateModal = true;
        },
        openRestoreModal(id, name) {
            this.restoreId = id;
            this.restoreName = name;
            this.showRestoreModal = true;
        },
        openDestinationModal() {
            this.showDestinationModal = true;
        },
        async submitBackup(e) {
            if (this.isSubmittingBackup) return;

            if (this.formData.scope === 'single_tenant' && !this.formData.tenant_id) {
                alert('Please select a specific tenant.');
                return;
            }
            if (this.formData.scope === 'batch_tenants' && this.formData.selected_tenants.length === 0) {
                alert('Please select at least one tenant.');
                return;
            }

            this.isSubmittingBackup = true;
            const form = e.target;
            const formData = new FormData(form);

            try {
                const response = await fetch("{{ route('super-admin.backups.run') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Failed to initiate backup.');
                }

                // Close create modal
                this.showCreateModal = false;

                if (data.backup_id) {
                    this.startPolling(data.backup_id, data.backup_name || 'System Backup');
                } else if (data.batch) {
                    alert('✅ ' + data.message);
                    location.reload();
                } else {
                    location.reload();
                }
            } catch (err) {
                alert('❌ ' + err.message);
            } finally {
                this.isSubmittingBackup = false;
            }
        },
        startPolling(backupId, backupName) {
            this.pollName = backupName;
            this.isPolling = true;
            this.pollPercentage = 5;
            this.pollStep = 'Queued in background worker...';

            if (this._pollTimer) {
                clearInterval(this._pollTimer);
            }

            this._pollTimer = setInterval(async () => {
                try {
                    const res = await fetch(`/super-admin/backups/${backupId}/progress`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;

                    const progress = await res.json();
                    this.pollPercentage = progress.progress_percentage || 0;
                    this.pollStep = progress.current_step || 'Processing...';

                    if (progress.status === 'completed') {
                        clearInterval(this._pollTimer);
                        this._pollTimer = null;
                        this.pollPercentage = 100;
                        this.pollStep = 'Backup Completed Successfully!';
                        setTimeout(() => {
                            this.isPolling = false;
                            location.reload();
                        }, 1500);
                    } else if (progress.status === 'failed') {
                        clearInterval(this._pollTimer);
                        this._pollTimer = null;
                        this.pollStep = 'Backup Failed: ' + (progress.error_message || 'Unknown error');
                        alert('❌ Backup failed: ' + (progress.error_message || 'Unknown error'));
                        setTimeout(() => {
                            this.isPolling = false;
                            location.reload();
                        }, 2500);
                    }
                } catch (e) {
                    console.error('Polling error:', e);
                }
            }, 2000);
        },
        async inspectManifest(id) {
            this.manifestLoading = true;
            this.showManifestModal = true;
            this.manifestData = null;
            try {
                const res = await fetch(`/super-admin/backups/${id}`);
                const data = await res.json();
                this.manifestData = data.manifest || data;
            } catch (err) {
                alert('Could not load manifest: ' + err.message);
            } finally {
                this.manifestLoading = false;
            }
        },
        openErrorModal(id, name, message) {
            this.errorModalData = { id, name, message };
            this.showErrorModal = true;
        },
        async retryBackup(id) {
            if (this.isRetrying) return;
            if (!confirm('Re-run this backup job now with identical parameters?')) return;
            this.isRetrying = true;
            try {
                const res = await fetch(`/super-admin/backups/${id}/retry`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    this.showErrorModal = false;
                    this.pollBackup(data.backup_id);
                } else {
                    alert('Retry failed: ' + data.message);
                }
            } catch (err) {
                alert('Retry request error: ' + err.message);
            } finally {
                this.isRetrying = false;
            }
        },
        async testEndpoint(id) {
            try {
                const res = await fetch(`/super-admin/backups/destinations/test`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ id })
                });
                const result = await res.json();
                alert(result.success ? `✅ Success (${result.latency_ms}ms):\n${result.message}` : `❌ Failed:\n${result.message}`);
                location.reload();
            } catch (err) {
                alert('Connection test error: ' + err.message);
            }
        },
        async purgeJunk() {
            if (this.isPurgingJunk) return;
            if (!confirm('Scan and purge all orphaned temp folders, stray partial files, and stale failed backups?')) {
                return;
            }

            this.isPurgingJunk = true;
            try {
                const res = await fetch("{{ route('super-admin.backups.clean-junk') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                const data = await res.json();
                if (data.success) {
                    alert('✅ ' + data.message);
                    location.reload();
                } else {
                    alert('❌ Purge failed: ' + (data.message || 'Unknown error'));
                }
            } catch (err) {
                alert('❌ Error: ' + err.message);
            } finally {
                this.isPurgingJunk = false;
            }
        },
        copyToClipboard(text, key) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text);
            } else {
                const textArea = document.createElement('textarea');
                textArea.value = text;
                textArea.style.position = 'fixed';
                textArea.style.left = '-999999px';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                document.execCommand('copy');
                textArea.remove();
            }
            this.copyFeedback[key] = true;
            setTimeout(() => {
                this.copyFeedback[key] = false;
            }, 2000);
        },
        async openLogModal(type, title) {
            this.logType = type;
            this.logTitle = title;
            this.showLogModal = true;
            this.logLoading = true;
            this.logContent = '';
            try {
                const res = await fetch(`/super-admin/backups/logs/${type}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                this.logContent = data.content || 'No output found in log file.';
                this.logFilePath = data.file_path || '';
                this.logLastModified = data.last_modified || 'Never';
                this.logSize = data.size || 0;
            } catch (e) {
                this.logContent = 'Failed loading log file: ' + e.message;
            } finally {
                this.logLoading = false;
            }
        },
        async refreshCurrentLog() {
            if (!this.logType) return;
            this.openLogModal(this.logType, this.logTitle);
        },
        async saveSchedule() {
            if (this.isSavingSchedule) return;
            if (this.scheduleForm.destinations_mode === 'custom' && (!this.scheduleForm.destination_ids || this.scheduleForm.destination_ids.length === 0)) {
                alert('Please select at least one storage destination endpoint, or choose "All Active Destinations".');
                return;
            }
            this.isSavingSchedule = true;
            try {
                const res = await fetch("{{ route('super-admin.backups.schedule.update') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.scheduleForm)
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Failed to update schedule.');
                }
                alert('✅ ' + data.message);
                this.showScheduleModal = false;
                location.reload();
            } catch (err) {
                alert('❌ Error: ' + err.message);
            } finally {
                this.isSavingSchedule = false;
            }
        }
    };
}

if (window.Alpine) {
    Alpine.data('backupDashboard', backupDashboard);
} else {
    document.addEventListener('alpine:init', () => {
        Alpine.data('backupDashboard', backupDashboard);
    });
}
</script>

<div class="space-y-6" x-data="backupDashboard()">
    
    <!-- Top Header Banner -->
    <div class="bg-gradient-to-r from-orange-600 via-orange-500 to-amber-600 rounded-2xl shadow-lg p-6 text-white">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-white/20 backdrop-blur-md rounded-2xl flex items-center justify-center shadow-inner">
                    <i class="fas fa-cloud-arrow-up text-2xl text-white"></i>
                </div>
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl font-bold tracking-tight">Backups & Disaster Recovery</h1>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-white/20 text-white uppercase tracking-wider">
                            Enterprise Engine
                        </span>
                    </div>
                    <p class="text-orange-100 text-sm mt-1">
                        System-wide &amp; isolated tenant-by-tenant incremental backups (DB &amp; Files) with Local, Remote FTP &amp; SFTP redundancy.
                    </p>
                </div>
            </div>
            
            <div class="flex items-center flex-wrap gap-3">
                <button type="button" @click="showCreateModal = true" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-white text-orange-600 hover:bg-orange-50 font-bold text-sm transition shadow-md cursor-pointer">
                    <i class="fas fa-plus mr-2"></i>Take Backup Now
                </button>
                <button type="button" @click="activeTab = 'destinations'" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-white/20 hover:bg-white/30 backdrop-blur-md text-white font-medium text-sm transition shadow-sm cursor-pointer">
                    <i class="fas fa-server mr-2"></i>Storage Endpoints
                </button>
            </div>
        </div>
    </div>

    <!-- Live Progress Bar (Triggered on Active Backup) -->
    <div x-show="isPolling" x-cloak class="bg-slate-900 border border-slate-800 rounded-2xl p-5 text-white shadow-xl">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center space-x-3">
                <div class="w-3 h-3 rounded-full bg-orange-500 animate-ping"></div>
                <span class="text-sm font-semibold tracking-wide" x-text="pollStep">Processing Backup...</span>
            </div>
            <span class="text-sm font-mono font-bold text-orange-400" x-text="pollPercentage + '%'">0%</span>
        </div>
        <div class="w-full bg-slate-800 rounded-full h-3 overflow-hidden">
            <div class="bg-gradient-to-r from-orange-500 to-amber-400 h-3 rounded-full transition-all duration-300" :style="'width: ' + pollPercentage + '%'"></div>
        </div>
        <p class="text-xs text-slate-400 mt-2 font-mono" x-text="'Current Target: ' + pollName"></p>
    </div>

    <!-- Top KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1 -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-soft">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Backups</p>
                    <h3 class="text-2xl font-black text-slate-800 mt-1">{{ number_format($totalBackups) }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-lg">
                    <i class="fas fa-database"></i>
                </div>
            </div>
            <p class="text-xs text-slate-500 mt-3 flex items-center gap-1">
                <span class="font-bold text-slate-700">{{ $tenantBackupsCount }}</span> Tenant-level backups
            </p>
        </div>

        <!-- Card 2 -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-soft">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Storage Consumed</p>
                    <h3 class="text-2xl font-black text-slate-800 mt-1">
                        @php
                            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
                            $b = $totalBytes;
                            $i = $b > 0 ? (int) floor(log($b, 1024)) : 0;
                            $formatted = round($b / pow(1024, $i), 2) . ' ' . ($units[$i] ?? 'B');
                        @endphp
                        {{ $formatted }}
                    </h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                    <i class="fas fa-hard-drive"></i>
                </div>
            </div>
            <p class="text-xs text-emerald-600 mt-3 font-medium flex items-center gap-1">
                <i class="fas fa-compress-alt"></i> Compressed Gzip &amp; Zip streams
            </p>
        </div>

        <!-- Card 3 -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-soft">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Last Backup</p>
                    <h3 class="text-sm font-black text-slate-800 mt-2 truncate">
                        {{ $lastBackup ? $lastBackup->created_at->diffForHumans() : 'Never' }}
                    </h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                    <i class="fas fa-clock-rotate-left"></i>
                </div>
            </div>
            <p class="text-xs text-slate-500 mt-3 truncate font-mono">
                {{ $lastBackup ? $lastBackup->name : 'No backups taken yet' }}
            </p>
        </div>

        <!-- Card 4 -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-soft">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Active Endpoints</p>
                    <h3 class="text-2xl font-black text-slate-800 mt-1">
                        {{ $destinations->where('is_active', true)->count() }}
                    </h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg">
                    <i class="fas fa-network-wired"></i>
                </div>
            </div>
            <div class="flex items-center gap-1.5 mt-3">
                @foreach($destinations as $dst)
                    <span class="inline-block w-2.5 h-2.5 rounded-full {{ $dst->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}" title="{{ $dst->name }} ({{ strtoupper($dst->driver) }})"></span>
                @endforeach
                <span class="text-xs text-slate-500 ml-1">Local, FTP &amp; SFTP</span>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-soft p-1.5 flex items-center space-x-1">
        <button type="button" @click="activeTab = 'backups'" 
                :class="activeTab === 'backups' ? 'bg-orange-500 text-white font-bold shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'"
                class="px-5 py-2.5 rounded-xl text-xs font-semibold transition flex items-center space-x-2">
            <i class="fas fa-database"></i>
            <span>Backups &amp; Snapshots ({{ $totalBackups }})</span>
        </button>
        <button type="button" @click="activeTab = 'destinations'" 
                :class="activeTab === 'destinations' ? 'bg-orange-500 text-white font-bold shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'"
                class="px-5 py-2.5 rounded-xl text-xs font-semibold transition flex items-center space-x-2">
            <i class="fas fa-server"></i>
            <span>Storage Endpoints ({{ $destinations->count() }})</span>
        </button>
        <button type="button" @click="activeTab = 'automation'" 
                :class="activeTab === 'automation' ? 'bg-orange-500 text-white font-bold shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'"
                class="px-5 py-2.5 rounded-xl text-xs font-semibold transition flex items-center space-x-2">
            <i class="fas fa-clock"></i>
            <span>Automation &amp; Retention</span>
        </button>
    </div>

    <!-- TAB 1: BACKUPS LIST -->
    <div x-show="activeTab === 'backups'" class="space-y-4">
        <!-- Filter Form -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-soft flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('super-admin.backups.index') }}" class="flex flex-wrap items-center gap-3">
                <div>
                    <select name="scope" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs font-semibold py-2 px-3 focus:ring-orange-500 focus:border-orange-500">
                        <option value="">All Scopes</option>
                        <option value="system_wide" {{ request('scope') === 'system_wide' ? 'selected' : '' }}>🌐 System-Wide</option>
                        <option value="central_only" {{ request('scope') === 'central_only' ? 'selected' : '' }}>🏢 Central Only</option>
                        <option value="single_tenant" {{ request('scope') === 'single_tenant' ? 'selected' : '' }}>🏬 Single Tenant</option>
                    </select>
                </div>

                <div>
                    <select name="tenant_id" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs font-semibold py-2 px-3 focus:ring-orange-500 focus:border-orange-500">
                        <option value="">All Tenants</option>
                        @foreach($tenants as $t)
                            <option value="{{ $t->id }}" {{ request('tenant_id') === $t->id ? 'selected' : '' }}>Tenant: {{ $t->id }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <select name="mode" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs font-semibold py-2 px-3 focus:ring-orange-500 focus:border-orange-500">
                        <option value="">All Modes</option>
                        <option value="full" {{ request('mode') === 'full' ? 'selected' : '' }}>Full Base</option>
                        <option value="incremental" {{ request('mode') === 'incremental' ? 'selected' : '' }}>Incremental</option>
                    </select>
                </div>

                <div>
                    <select name="status" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs font-semibold py-2 px-3 focus:ring-orange-500 focus:border-orange-500">
                        <option value="">All Statuses</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                        <option value="running" {{ request('status') === 'running' ? 'selected' : '' }}>Running</option>
                    </select>
                </div>

                @if(request()->anyFilled(['scope', 'tenant_id', 'mode', 'status']))
                    <a href="{{ route('super-admin.backups.index') }}" class="text-xs font-bold text-red-500 hover:underline">
                        <i class="fas fa-times mr-1"></i>Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Backups Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-soft overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200/80 text-slate-500 font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">Backup Name &amp; Chain</th>
                            <th class="px-4 py-3.5">Scope / Tenant</th>
                            <th class="px-4 py-3.5">Mode / Type</th>
                            <th class="px-4 py-3.5">Size / Ratio</th>
                            <th class="px-4 py-3.5">Storage Nodes</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">Created At</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @forelse($backups as $b)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-4">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $b->mode === 'full' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                                            <i class="fas {{ $b->mode === 'full' ? 'fa-box-archive' : 'fa-code-branch' }} text-xs"></i>
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-900 truncate max-w-xs">{{ $b->name }}</div>
                                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                                UUID: {{ substr($b->uuid, 0, 8) }}... | Chain: {{ substr($b->chain_id, 0, 8) }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-4">
                                    @if($b->isTenantBackup())
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            <i class="fas fa-store mr-1 text-[9px]"></i>{{ $b->tenant_id }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            <i class="fas fa-globe mr-1 text-[9px]"></i>System-Wide
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-4">
                                    <div class="flex flex-col gap-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider {{ $b->mode === 'full' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">
                                            {{ $b->mode === 'full' ? 'Full Base' : 'Inc #' . $b->chain_sequence }}
                                        </span>
                                        <div class="flex items-center gap-1">
                                            <span class="text-[10px] text-slate-400 uppercase font-semibold">
                                                {{ strtoupper($b->type) }}
                                            </span>
                                            @if(in_array($b->type, ['all', 'db']))
                                                <span class="text-[9px] font-bold px-1 py-0.5 rounded bg-indigo-50 text-indigo-600 border border-indigo-200/80" title="Engine: PostgreSQL">PGSQL</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-4 font-mono">
                                    <div class="font-bold text-slate-800">{{ $b->formatted_size }}</div>
                                    <div class="text-[10px] text-emerald-600 font-sans">{{ $b->compression_ratio }}</div>
                                </td>

                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @if(!empty($b->destinations) && is_array($b->destinations))
                                            @foreach($b->destinations as $destInfo)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold {{ !empty($destInfo['success']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' }}"
                                                      title="{{ $destInfo['destination_name'] ?? '' }}: {{ $destInfo['remote_path'] ?? 'Error' }}">
                                                    {{ strtoupper($destInfo['driver'] ?? 'N/A') }}
                                                </span>
                                            @endforeach
                                        @else
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600">LOCAL</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-4">
                                    @if($b->status === 'completed')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                            <i class="fas fa-check-circle mr-1 text-[10px]"></i>Completed
                                        </span>
                                    @elseif($b->status === 'running')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 animate-pulse">
                                            <i class="fas fa-spinner fa-spin mr-1 text-[10px]"></i>Running ({{ $b->progress_percentage }}%)
                                        </span>
                                    @else
                                        <button type="button" 
                                                @click="openErrorModal({{ $b->id }}, '{{ addslashes($b->name) }}', '{{ addslashes($b->error_message ?: 'Unknown error occurred during backup execution.') }}')" 
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-100 text-red-800 hover:bg-red-200 transition cursor-pointer" 
                                                title="Click to view failure details & stack trace">
                                            <i class="fas fa-circle-exclamation mr-1 text-[10px]"></i>Failed
                                        </button>
                                    @endif
                                </td>

                                <td class="px-4 py-4 text-slate-500 whitespace-nowrap">
                                    <div>{{ $b->created_at->format('d M Y, h:i A') }}</div>
                                    <div class="text-[10px] text-slate-400">Duration: {{ $b->formatted_duration }}</div>
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <div class="flex items-center justify-end space-x-1.5">
                                        <!-- Download Button -->
                                        @if($b->status === 'completed')
                                            <a href="{{ route('super-admin.backups.download', $b->id) }}" 
                                               class="p-2 rounded-lg bg-slate-100 hover:bg-orange-500 hover:text-white text-slate-600 transition"
                                               title="Download Archive (.zip)">
                                                <i class="fas fa-download"></i>
                                            </a>

                                            <!-- Inspect Manifest -->
                                            <button type="button" @click="inspectManifest({{ $b->id }})"
                                                    class="p-2 rounded-lg bg-slate-100 hover:bg-blue-500 hover:text-white text-slate-600 transition"
                                                    title="Inspect Manifest">
                                                <i class="fas fa-file-code"></i>
                                            </button>

                                            <!-- Restore -->
                                            <button type="button" @click="openRestoreModal({{ $b->id }}, '{{ $b->name }}')"
                                                    class="p-2 rounded-lg bg-slate-100 hover:bg-amber-500 hover:text-white text-slate-600 transition"
                                                    title="Restore this Snapshot">
                                                <i class="fas fa-rotate-left"></i>
                                            </button>
                                        @elseif($b->status === 'failed')
                                            <!-- Retry Failed Backup -->
                                            <button type="button" @click="retryBackup({{ $b->id }})"
                                                    class="p-2 rounded-lg bg-amber-50 hover:bg-amber-500 hover:text-white text-amber-600 transition"
                                                    title="Retry this failed backup">
                                                <i class="fas fa-rotate-right"></i>
                                            </button>
                                        @endif

                                        <!-- Delete -->
                                        <form method="POST" action="{{ route('super-admin.backups.destroy', $b->id) }}" onsubmit="if (confirm('Delete this backup from all local and remote nodes?')) { const btn = this.querySelector('button'); const icon = this.querySelector('i'); if (btn) btn.disabled = true; if (icon) icon.className = 'fas fa-spinner fa-spin'; return true; } return false;" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 rounded-lg bg-slate-100 hover:bg-red-500 hover:text-white text-slate-600 transition disabled:opacity-50" title="Delete Backup">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center text-slate-400">
                                    <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-2xl">
                                        <i class="fas fa-box-open"></i>
                                    </div>
                                    <p class="font-semibold text-slate-600">No backups found.</p>
                                    <p class="text-xs text-slate-400 mt-1">Take your first full system or tenant backup to initialize disaster recovery.</p>
                                    <button type="button" @click="showCreateModal = true" class="mt-3 inline-flex items-center px-4 py-2 rounded-xl bg-orange-500 text-white font-bold text-xs hover:bg-orange-600 transition shadow-sm cursor-pointer">
                                        <i class="fas fa-plus mr-1.5"></i>Take Backup Now
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($backups->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $backups->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 2: STORAGE DESTINATIONS -->
    <div x-show="activeTab === 'destinations'" class="space-y-4" style="display: none;">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Configured Storage Endpoints</h3>
                <p class="text-xs text-slate-500">Multi-destination offsite redundancy for JoypurHost, JoypurColo SFTP and remote FTP.</p>
            </div>
            <button type="button" @click="openDestinationModal()" class="inline-flex items-center px-4 py-2 rounded-xl bg-orange-500 text-white font-bold text-xs hover:bg-orange-600 transition shadow-sm">
                <i class="fas fa-plus mr-1.5"></i>Add Endpoint
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($destinations as $dst)
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-soft flex flex-col justify-between space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold {{ $dst->driver_badge }} border">
                                <i class="{{ $dst->driver_icon }} mr-1.5 text-xs"></i>{{ strtoupper($dst->driver) }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $dst->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                {{ $dst->is_active ? 'Active' : 'Disabled' }}
                            </span>
                        </div>

                        <h4 class="font-bold text-slate-900 text-sm">{{ $dst->name }}</h4>
                        <div class="text-xs text-slate-500 mt-2 space-y-1 font-mono">
                            @if($dst->driver !== 'local')
                                <p><span class="text-slate-400">Host:</span> {{ $dst->host }}:{{ $dst->port }}</p>
                                <p><span class="text-slate-400">User:</span> {{ $dst->username }}</p>
                            @endif
                            <p class="truncate"><span class="text-slate-400">Root:</span> {{ $dst->root_path }}</p>
                        </div>

                        @if($dst->last_tested_at)
                            <div class="mt-3 pt-3 border-t border-slate-100 text-[11px]">
                                <div class="flex items-center justify-between text-slate-400">
                                    <span>Last Tested:</span>
                                    <span>{{ $dst->last_tested_at->diffForHumans() }}</span>
                                </div>
                                <div class="text-xs font-semibold mt-1 {{ $dst->last_test_status === 'success' ? 'text-emerald-600' : 'text-red-500' }}">
                                    {{ $dst->last_test_message }}
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <button type="button" @click="testEndpoint({{ $dst->id }})" 
                                class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                            <i class="fas fa-bolt mr-1.5 text-amber-500"></i>Test Connection
                        </button>

                        @if($dst->driver !== 'local')
                            <form method="POST" action="{{ route('super-admin.backups.destinations.destroy', $dst->id) }}" onsubmit="return confirm('Remove this destination endpoint?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 transition">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- TAB 3: AUTOMATION & RETENTION -->
    <div x-show="activeTab === 'automation'" class="space-y-6" style="display: none;">
        
        <!-- Header & Quick Meta Bar -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-soft flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center font-bold">
                        <i class="fas fa-clock text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 leading-tight">Automated Crontab &amp; Background Engine</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Autonomous backups, retention pruning, and async queue processing.</p>
                    </div>
                </div>
            </div>
            
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-mono">
                    <span class="text-slate-400 mr-1.5">Server Time:</span>
                    <strong class="text-slate-900">{{ $serverTime }}</strong>
                </div>
                <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-mono">
                    <span class="text-slate-400 mr-1.5">Queue:</span>
                    <strong class="text-slate-900">{{ config('queue.default') }}</strong>
                </div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs font-mono">
                    <span class="text-slate-400">Path:</span>
                    <span class="text-slate-800 font-semibold truncate max-w-[220px]" title="{{ $basePath }}">{{ $basePath }}</span>
                    <button type="button" @click="copyToClipboard('{{ addslashes($basePath) }}', 'pathTop')" 
                            class="text-orange-600 hover:text-orange-700 font-bold ml-1 cursor-pointer">
                        <span x-text="copyFeedback['pathTop'] ? 'Copied!' : 'Copy'">Copy</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- JetBackup 5 Style: Executive Automation Posture & Strategy Card -->
        <div class="bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 rounded-2xl border border-slate-800 p-4 sm:p-5 text-white shadow-lg space-y-3 sm:space-y-3.5">
            <!-- Header Row -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800/80 pb-3">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-orange-500/20 text-orange-400 flex items-center justify-center text-base sm:text-lg shadow-inner border border-orange-500/30 shrink-0">
                        <i class="fas fa-shield-halved"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm sm:text-base font-bold text-white tracking-tight leading-none">Active Automation Posture</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-bold border {{ $scheduleConfig->strategy_badge_class }}">
                                <i class="fas fa-check-circle mr-1"></i>{{ $scheduleConfig->strategy_label }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $scheduleConfig->is_active ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/30' }}">
                                {{ $scheduleConfig->is_active ? '● Active' : '○ Suspended' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-0.5 leading-tight">
                            Autonomous JetBackup GFS routines orchestrated dynamically by Laravel Scheduler.
                        </p>
                    </div>
                </div>

                <div class="flex items-center">
                    <button type="button" @click="showScheduleModal = true" 
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white font-bold text-xs transition shadow-sm cursor-pointer">
                        <i class="fas fa-sliders text-orange-200"></i>
                        <span>Configure Policy</span>
                    </button>
                </div>
            </div>

            <!-- 4-Pillar Metric Grid (2x2 on Mobile/Tablet, 4-Cols on Desktop) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                <!-- Pillar 1: Routine Incremental -->
                <div class="bg-slate-800/40 rounded-xl p-2.5 sm:p-3 border border-slate-700/50 flex flex-col justify-between space-y-1">
                    <div class="flex items-center justify-between text-slate-400 text-[10px] sm:text-[11px] font-medium">
                        <span class="truncate">{{ $scheduleConfig->strategy === 'full_only' ? 'Full Cadence' : 'Primary Inc.' }}</span>
                        <i class="fas fa-bolt text-amber-400 text-xs shrink-0 ml-1"></i>
                    </div>
                    <div class="text-xs sm:text-sm font-bold text-white font-mono truncate">
                        {{ $scheduleConfig->primary_schedule_label }}
                    </div>
                    <div class="text-[10px] text-slate-400 truncate">
                        {{ $scheduleConfig->scope === 'system_wide' ? 'System-Wide' : 'Central' }} &bull; {{ strtoupper($scheduleConfig->type) }}
                    </div>
                </div>

                <!-- Pillar 2: Base Snapshot / Chain Sealer -->
                <div class="bg-slate-800/40 rounded-xl p-2.5 sm:p-3 border border-slate-700/50 flex flex-col justify-between space-y-1">
                    <div class="flex items-center justify-between text-slate-400 text-[10px] sm:text-[11px] font-medium">
                        <span class="truncate">Base Sealer</span>
                        <i class="fas fa-layer-group text-blue-400 text-xs shrink-0 ml-1"></i>
                    </div>
                    <div class="text-xs sm:text-sm font-bold text-white font-mono truncate">
                        {{ $scheduleConfig->full_schedule_label }}
                    </div>
                    <div class="text-[10px] text-slate-400 truncate">
                        @if($scheduleConfig->strategy === 'incremental_with_full')
                            Chain Sealer (GFS Root)
                        @elseif($scheduleConfig->strategy === 'incremental_only')
                            Continuous Chain
                        @else
                            Standalone Full
                        @endif
                    </div>
                </div>

                <!-- Pillar 3: Retention Policy -->
                <div class="bg-slate-800/40 rounded-xl p-2.5 sm:p-3 border border-slate-700/50 flex flex-col justify-between space-y-1">
                    <div class="flex items-center justify-between text-slate-400 text-[10px] sm:text-[11px] font-medium">
                        <span class="truncate">Retention</span>
                        <i class="fas fa-clock-rotate-left text-purple-400 text-xs shrink-0 ml-1"></i>
                    </div>
                    <div class="text-xs sm:text-sm font-bold text-white font-mono truncate">
                        {{ $scheduleConfig->retention_days }} Days
                    </div>
                    <div class="text-[10px] text-slate-400 truncate">
                        Floor: Min {{ $scheduleConfig->keep_minimum_count }} snaps
                    </div>
                </div>

                <!-- Pillar 4: Target Destinations -->
                <div class="bg-slate-800/40 rounded-xl p-2.5 sm:p-3 border border-slate-700/50 flex flex-col justify-between space-y-1">
                    <div class="flex items-center justify-between text-slate-400 text-[10px] sm:text-[11px] font-medium">
                        <span class="truncate">Storage Targets</span>
                        <i class="fas fa-server text-emerald-400 text-xs shrink-0 ml-1"></i>
                    </div>
                    <div class="text-xs sm:text-sm font-bold text-white font-mono truncate">
                        @if($scheduleConfig->destinations === 'all' || empty($scheduleConfig->destinations))
                            All ({{ $destinations->count() }})
                        @else
                            {{ count(array_filter(explode(',', $scheduleConfig->destinations))) }} Endpoints
                        @endif
                    </div>
                    <div class="text-[10px] text-slate-400 truncate">
                        Offsite Mirror &amp; Vault
                    </div>
                </div>
            </div>

            <!-- Staggered 24h Cron Timeline Strip (Slim & Responsive) -->
            <div class="bg-slate-950/60 rounded-xl px-3 py-2 border border-slate-800/80 flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono">
                <div class="flex items-center gap-1.5 text-slate-400">
                    <i class="fas fa-timeline text-orange-400 text-xs"></i>
                    <span class="text-slate-300 font-semibold">Execution Cadence:</span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[10px] sm:text-[11px]">
                    @if($scheduleConfig->strategy === 'incremental_with_full' && $scheduleConfig->full_backup_enabled)
                        <div class="flex items-center gap-1.5 text-blue-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span>
                            <span>{{ $scheduleConfig->full_backup_time }} (Base)</span>
                        </div>
                        <span class="text-slate-600">&rarr;</span>
                    @endif
                    <div class="flex items-center gap-1.5 text-amber-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                        <span>{{ $scheduleConfig->time }} ({{ $scheduleConfig->strategy === 'full_only' ? 'Full' : 'Inc.' }})</span>
                    </div>
                    @if($scheduleConfig->retention_enabled)
                        <span class="text-slate-600">&rarr;</span>
                        <div class="flex items-center gap-1.5 text-purple-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-purple-400"></span>
                            <span>{{ $scheduleConfig->prune_time }} (Prune)</span>
                        </div>
                    @endif
                    <span class="text-emerald-400 text-[10px] bg-emerald-950/60 px-1.5 py-0.5 rounded border border-emerald-800/60">
                        <i class="fas fa-check mr-1"></i>Staggered
                    </span>
                </div>
            </div>
        </div>

        <!-- The 2 Essential Linux Production Crons -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Cron 1: Master Schedule Runner -->
            <div class="bg-slate-900 rounded-2xl border border-slate-800 p-5 text-white flex flex-col justify-between space-y-4 shadow-md">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <h4 class="font-bold text-sm text-white">1. Master Scheduler Cron</h4>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-slate-800 text-emerald-400 border border-slate-700">
                            * * * * * (Every Minute)
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">
                        Central schedule runner. Automatically triggers daily incremental backups, weekly base snapshots, and retention cleaning.
                    </p>
                </div>

                <div class="space-y-2">
                    <div class="bg-slate-950 p-3 rounded-xl border border-slate-800/80 font-mono text-xs text-amber-300 select-all overflow-x-auto leading-relaxed">
                        * * * * * cd {{ $basePath }} &amp;&amp; {{ $phpBinary }} artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1
                    </div>
                    <div class="flex items-center justify-between text-xs text-slate-400 pt-1">
                        <span>Linux CLI, CloudPanel, or Webuzo</span>
                        <button type="button" 
                                @click="copyToClipboard('* * * * * cd {{ addslashes($basePath) }} && {{ addslashes($phpBinary) }} artisan schedule:run >> /dev/null 2>&1', 'cron1')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white font-bold text-xs transition cursor-pointer shadow-sm">
                            <i class="fas fa-copy"></i>
                            <span x-text="copyFeedback['cron1'] ? '✓ Copied' : 'Copy Crontab'">Copy Crontab</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Cron 2: Queue Worker -->
            <div class="bg-slate-900 rounded-2xl border border-slate-800 p-5 text-white flex flex-col justify-between space-y-4 shadow-md">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse"></span>
                            <h4 class="font-bold text-sm text-white">2. Queue Worker Cron</h4>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-slate-800 text-amber-400 border border-slate-700">
                            * * * * * (Every Minute)
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">
                        Processes heavy backup and restore jobs in the background. Exits cleanly when queue is empty, preventing browser timeouts.
                    </p>
                </div>

                <div class="space-y-2">
                    <div class="bg-slate-950 p-3 rounded-xl border border-slate-800/80 font-mono text-xs text-amber-300 select-all overflow-x-auto leading-relaxed">
                        * * * * * cd {{ $basePath }} &amp;&amp; {{ $phpBinary }} artisan queue:work --stop-when-empty &gt;&gt; {{ $basePath }}/storage/logs/cron.log 2&gt;&amp;1
                    </div>
                    <div class="flex items-center justify-between text-xs text-slate-400 pt-1">
                        <button type="button" @click="openLogModal('cron', 'Queue Worker Log (cron.log)')" 
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium text-xs transition cursor-pointer">
                            <i class="fas fa-file-lines text-amber-400"></i>
                            <span>View cron.log</span>
                        </button>
                        <button type="button" 
                                @click="copyToClipboard('* * * * * cd {{ addslashes($basePath) }} && {{ addslashes($phpBinary) }} artisan queue:work --stop-when-empty >> {{ addslashes($basePath) }}/storage/logs/cron.log 2>&1', 'cron2')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs transition cursor-pointer shadow-sm">
                            <i class="fas fa-copy"></i>
                            <span x-text="copyFeedback['cron2'] ? '✓ Copied' : 'Copy Crontab'">Copy Crontab</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Scheduled Tasks & Live Log Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-soft overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h4 class="font-bold text-sm text-slate-900">Active Scheduled Routines &amp; Live Logs</h4>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $scheduleConfig->strategy_badge_class }}">
                            <i class="fas fa-shield-halved mr-1"></i>{{ $scheduleConfig->strategy_label }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Automated schedules defined in the backup engine and their live server log files.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="showScheduleModal = true" 
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs transition shadow-sm cursor-pointer">
                        <i class="fas fa-sliders"></i>
                        <span>Configure Schedule &amp; Retention</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="px-6 py-3.5">Routine / Task</th>
                            <th class="px-4 py-3.5">Schedule</th>
                            <th class="px-4 py-3.5">Description</th>
                            <th class="px-4 py-3.5">Log File &amp; Status</th>
                            <th class="px-6 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        <!-- Task 1: Queue Worker -->
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                                        <i class="fas fa-bolt"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900">Queue Worker</div>
                                        <div class="text-[11px] text-slate-400 font-mono">queue:work --stop-when-empty</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold bg-amber-50 text-amber-800 border border-amber-200/60">
                                    Every Minute
                                </span>
                            </td>
                            <td class="px-4 py-4 text-slate-500 text-xs">
                                Processes background backup &amp; restoration jobs.
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap font-mono text-[11px]">
                                <div class="text-slate-800">storage/logs/cron.log</div>
                                <div class="text-slate-400 text-[10px]">
                                    {{ $logStatus['cron']['exists'] ? number_format($logStatus['cron']['size'] / 1024, 1) . ' KB' : 'No log file' }}
                                    @if($logStatus['cron']['updated'])
                                        &bull; {{ $logStatus['cron']['updated'] }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <button type="button" @click="openLogModal('cron', 'Queue Worker Log (cron.log)')" 
                                        class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                                    <i class="fas fa-eye mr-1.5 text-slate-500"></i>View Log
                                </button>
                            </td>
                        </tr>

                        <!-- Task 2: Primary Automated Backup -->
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center text-sm">
                                        <i class="fas fa-database"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 flex items-center gap-2">
                                            <span>{{ $scheduleConfig->strategy === 'full_only' ? 'Primary Full Snapshot Routine' : 'Primary Incremental Routine' }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $scheduleConfig->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                                {{ $scheduleConfig->is_active ? 'Active' : 'Disabled' }}
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-slate-400 font-mono">backup:system --mode={{ $scheduleConfig->mode }} --scope={{ $scheduleConfig->scope }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold {{ $scheduleConfig->is_active ? 'bg-orange-50 text-orange-800 border border-orange-200/60' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $scheduleConfig->primary_schedule_label }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-slate-500 text-xs">
                                {{ $scheduleConfig->scope === 'system_wide' ? 'System-wide (Central + Tenants)' : 'Central database & files only' }} ({{ ucfirst($scheduleConfig->type) }}).
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap font-mono text-[11px]">
                                <div class="text-slate-800">storage/logs/backup-system-inc.log</div>
                                <div class="text-slate-400 text-[10px]">
                                    {{ $logStatus['incremental']['exists'] ? number_format($logStatus['incremental']['size'] / 1024, 1) . ' KB' : 'No log file' }}
                                    @if($logStatus['incremental']['updated'])
                                        &bull; {{ $logStatus['incremental']['updated'] }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <button type="button" @click="openLogModal('incremental', 'Primary Backup Log')" 
                                        class="inline-flex items-center px-3 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-700 font-bold text-xs transition cursor-pointer">
                                    <i class="fas fa-eye mr-1.5 text-orange-500"></i>View Log
                                </button>
                            </td>
                        </tr>

                        <!-- Task 3: Periodic Full Base Snapshot -->
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 flex items-center gap-2">
                                            <span>Periodic Full Base Snapshot (Chain Sealer)</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $scheduleConfig->is_active && $scheduleConfig->full_backup_enabled && $scheduleConfig->strategy === 'incremental_with_full' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                                {{ $scheduleConfig->is_active && $scheduleConfig->full_backup_enabled && $scheduleConfig->strategy === 'incremental_with_full' ? 'Active' : ($scheduleConfig->strategy === 'incremental_only' ? 'Disabled (Single Chain)' : ($scheduleConfig->strategy === 'full_only' ? 'N/A (Full Snapshots)' : 'Disabled')) }}
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-slate-400 font-mono">backup:system --mode=full --scope={{ $scheduleConfig->scope }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold {{ $scheduleConfig->is_active && $scheduleConfig->full_backup_enabled && $scheduleConfig->strategy === 'incremental_with_full' ? 'bg-blue-50 text-blue-800 border border-blue-200/60' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $scheduleConfig->full_schedule_label }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-slate-500 text-xs">
                                Creates clean new chain roots to prevent infinite incrementals.
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap font-mono text-[11px]">
                                <div class="text-slate-800">storage/logs/backup-system-full.log</div>
                                <div class="text-slate-400 text-[10px]">
                                    {{ $logStatus['full']['exists'] ? number_format($logStatus['full']['size'] / 1024, 1) . ' KB' : 'No log file' }}
                                    @if($logStatus['full']['updated'])
                                        &bull; {{ $logStatus['full']['updated'] }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <button type="button" @click="openLogModal('full', 'Periodic Base Snapshot Log')" 
                                        class="inline-flex items-center px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition cursor-pointer">
                                    <i class="fas fa-eye mr-1.5 text-blue-500"></i>View Log
                                </button>
                            </td>
                        </tr>

                        <!-- Task 4: Retention & Cleanup -->
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm">
                                        <i class="fas fa-clock-rotate-left"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 flex items-center gap-2">
                                            <span>Retention &amp; Pruning</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $scheduleConfig->retention_enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                                {{ $scheduleConfig->retention_enabled ? 'Active' : 'Disabled' }}
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-slate-400 font-mono">backup:clean --days={{ $scheduleConfig->retention_days }} --keep={{ $scheduleConfig->keep_minimum_count }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold {{ $scheduleConfig->retention_enabled ? 'bg-purple-50 text-purple-800 border border-purple-200/60' : 'bg-slate-100 text-slate-500' }}">
                                    Daily at {{ $scheduleConfig->prune_time }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-slate-500 text-xs">
                                Cleans archives older than {{ $scheduleConfig->retention_days }} days (preserves min {{ $scheduleConfig->keep_minimum_count }} snapshots).
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap font-mono text-[11px]">
                                <div class="text-slate-800">storage/logs/backup-clean.log</div>
                                <div class="text-slate-400 text-[10px]">
                                    {{ $logStatus['clean']['exists'] ? number_format($logStatus['clean']['size'] / 1024, 1) . ' KB' : 'No log file' }}
                                    @if($logStatus['clean']['updated'])
                                        &bull; {{ $logStatus['clean']['updated'] }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <button type="button" @click="openLogModal('clean', 'Retention & Cleanup Log')" 
                                        class="inline-flex items-center px-3 py-1.5 rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-700 font-bold text-xs transition cursor-pointer">
                                    <i class="fas fa-eye mr-1.5 text-purple-500"></i>View Log
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Storage Junk Purge Strip (Clean & Compact) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-soft flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center space-x-3.5">
                <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-lg">
                    <i class="fas fa-broom"></i>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-slate-900">Self-Healing Storage &amp; Junk Maintenance</h4>
                    <p class="text-xs text-slate-500">Purges orphaned temporary workspaces (.temp/*) and abandoned partial files to keep disk usage zero-waste.</p>
                </div>
            </div>
            <div>
                <button type="button" @click="purgeJunk()" 
                        :disabled="isPurgingJunk"
                        :class="isPurgingJunk ? 'opacity-50 cursor-not-allowed bg-slate-200 text-slate-500' : 'bg-slate-900 hover:bg-slate-800 text-white cursor-pointer'"
                        class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-xl font-bold text-xs transition shadow-sm">
                    <template x-if="!isPurgingJunk">
                        <span class="flex items-center space-x-1.5">
                            <i class="fas fa-trash-can text-orange-400"></i>
                            <span>Run Storage Junk Purge Now</span>
                        </span>
                    </template>
                    <template x-if="isPurgingJunk">
                        <span class="flex items-center space-x-1.5">
                            <i class="fas fa-spinner fa-spin"></i>
                            <span>Purging Junk...</span>
                        </span>
                    </template>
                </button>
            </div>
        </div>

        <!-- Collapsible Advanced Settings -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-soft overflow-hidden">
            <button type="button" @click="showAdvanced = !showAdvanced" 
                    class="w-full px-6 py-4 flex items-center justify-between text-left hover:bg-slate-50/80 transition cursor-pointer">
                <div class="flex items-center space-x-2.5">
                    <i class="fas fa-sliders text-slate-400"></i>
                    <span class="font-bold text-xs text-slate-800">Advanced Server Configurations (Supervisor Daemon &amp; Manual CLI)</span>
                </div>
                <div class="text-slate-400 text-xs">
                    <span x-text="showAdvanced ? 'Hide' : 'Show'" class="mr-1"></span>
                    <i class="fas" :class="showAdvanced ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                </div>
            </button>

            <div x-show="showAdvanced" x-cloak class="p-6 border-t border-slate-100 space-y-6 bg-slate-50/50">
                <!-- Supervisor Daemon Setup -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h5 class="font-bold text-xs text-slate-900 flex items-center gap-1.5">
                            <i class="fas fa-gears text-slate-500"></i>
                            Supervisor Daemon Config (/etc/supervisor/conf.d/maccpro-worker.conf)
                        </h5>
                        <button type="button" 
                                @click="copyToClipboard('[program:maccpro-worker]\nprocess_name=%(program_name)s_%(process_num)02d\ncommand={{ addslashes($phpBinary) }} {{ addslashes($basePath) }}/artisan queue:work --sleep=3 --tries=1 --timeout=3600 --max-time=3600\nautostart=true\nautorestart=true\nstopasgroup=true\nkillasgroup=true\nuser=www-data\nnumprocs=2\nredirect_stderr=true\nstdout_logfile={{ addslashes($basePath) }}/storage/logs/worker.log\nstopwaitsecs=3600', 'supAdv')"
                                class="text-orange-600 hover:text-orange-700 font-bold text-xs cursor-pointer">
                            <span x-text="copyFeedback['supAdv'] ? 'Copied!' : 'Copy Config'">Copy Config</span>
                        </button>
                    </div>
                    <div class="bg-slate-950 p-3 rounded-xl font-mono text-[11px] text-emerald-400 select-all overflow-x-auto whitespace-pre">[program:maccpro-worker]
process_name=%(program_name)s_%(process_num)02d
command={{ $phpBinary }} {{ $basePath }}/artisan queue:work --sleep=3 --tries=1 --timeout=3600 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile={{ $basePath }}/storage/logs/worker.log
stopwaitsecs=3600</div>
                    <div class="text-[11px] text-slate-500 font-mono">
                        Activate: <code class="text-slate-800 font-bold">sudo supervisorctl reread &amp;&amp; sudo supervisorctl update &amp;&amp; sudo supervisorctl start maccpro-worker:*</code>
                    </div>
                </div>

                <!-- Direct CLI Artisan Commands -->
                <div class="space-y-3 pt-4 border-t border-slate-200/80">
                    <h5 class="font-bold text-xs text-slate-900 flex items-center gap-1.5">
                        <i class="fas fa-terminal text-slate-500"></i>
                        Manual CLI Execution Commands
                    </h5>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3 bg-white rounded-xl border border-slate-200 text-xs font-mono space-y-1">
                            <div class="flex justify-between text-slate-400 text-[10px] uppercase font-bold">
                                <span>Incremental Backup</span>
                                <button type="button" @click="copyToClipboard('cd {{ addslashes($basePath) }} && {{ addslashes($phpBinary) }} artisan backup:system --scope=system_wide --mode=incremental', 'm1')" class="text-orange-600 cursor-pointer">
                                    <span x-text="copyFeedback['m1'] ? 'Copied' : 'Copy'">Copy</span>
                                </button>
                            </div>
                            <div class="text-slate-800 text-[11px] select-all truncate">
                                php artisan backup:system --scope=system_wide --mode=incremental
                            </div>
                        </div>

                        <div class="p-3 bg-white rounded-xl border border-slate-200 text-xs font-mono space-y-1">
                            <div class="flex justify-between text-slate-400 text-[10px] uppercase font-bold">
                                <span>Full Base Snapshot</span>
                                <button type="button" @click="copyToClipboard('cd {{ addslashes($basePath) }} && {{ addslashes($phpBinary) }} artisan backup:system --scope=system_wide --mode=full', 'm2')" class="text-orange-600 cursor-pointer">
                                    <span x-text="copyFeedback['m2'] ? 'Copied' : 'Copy'">Copy</span>
                                </button>
                            </div>
                            <div class="text-slate-800 text-[11px] select-all truncate">
                                php artisan backup:system --scope=system_wide --mode=full
                            </div>
                        </div>

                        <div class="p-3 bg-white rounded-xl border border-slate-200 text-xs font-mono space-y-1">
                            <div class="flex justify-between text-slate-400 text-[10px] uppercase font-bold">
                                <span>Single Tenant Backup</span>
                                <button type="button" @click="copyToClipboard('cd {{ addslashes($basePath) }} && {{ addslashes($phpBinary) }} artisan backup:system --scope=single_tenant --tenant=pos', 'm3')" class="text-orange-600 cursor-pointer">
                                    <span x-text="copyFeedback['m3'] ? 'Copied' : 'Copy'">Copy</span>
                                </button>
                            </div>
                            <div class="text-slate-800 text-[11px] select-all truncate">
                                php artisan backup:system --scope=single_tenant --tenant=[id]
                            </div>
                        </div>

                        <div class="p-3 bg-white rounded-xl border border-slate-200 text-xs font-mono space-y-1">
                            <div class="flex justify-between text-slate-400 text-[10px] uppercase font-bold">
                                <span>Retention Pruning</span>
                                <button type="button" @click="copyToClipboard('cd {{ addslashes($basePath) }} && {{ addslashes($phpBinary) }} artisan backup:clean --days=30', 'm4')" class="text-orange-600 cursor-pointer">
                                    <span x-text="copyFeedback['m4'] ? 'Copied' : 'Copy'">Copy</span>
                                </button>
                            </div>
                            <div class="text-slate-800 text-[11px] select-all truncate">
                                php artisan backup:clean --days=30 --keep=14
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 1: CREATE BACKUP -->
    <div x-show="showCreateModal" x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div @click.away="showCreateModal = false" 
             class="bg-white rounded-3xl max-w-xl w-full shadow-2xl overflow-hidden border border-slate-200 text-left my-8">
            <form method="POST" action="{{ route('super-admin.backups.run') }}" @submit.prevent="submitBackup($event)">
                @csrf
                <div class="bg-gradient-to-r from-orange-500 to-amber-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center">
                                <i class="fas fa-play text-white"></i>
                            </div>
                            <h3 class="text-lg font-bold">Initiate Disaster Recovery Backup</h3>
                        </div>
                        <button type="button" @click="showCreateModal = false" class="text-white/80 hover:text-white cursor-pointer">
                            <i class="fas fa-times text-lg"></i>
                        </button>
                    </div>
                </div>

                <div class="p-6 space-y-4 text-xs font-medium text-slate-700">
                    <!-- 1. Scope Selection -->
                    <div>
                        <label class="block font-bold text-slate-900 mb-2">1. Select Backup Scope</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <label class="border rounded-xl p-3 cursor-pointer transition flex flex-col items-center text-center space-y-1"
                                   :class="formData.scope === 'system_wide' ? 'border-orange-500 bg-orange-50/50 text-orange-700 font-bold' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="scope" value="system_wide" x-model="formData.scope" class="sr-only">
                                <i class="fas fa-globe text-base"></i>
                                <span>Full System</span>
                            </label>

                            <label class="border rounded-xl p-3 cursor-pointer transition flex flex-col items-center text-center space-y-1"
                                   :class="formData.scope === 'single_tenant' ? 'border-orange-500 bg-orange-50/50 text-orange-700 font-bold' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="scope" value="single_tenant" x-model="formData.scope" class="sr-only">
                                <i class="fas fa-store text-base"></i>
                                <span>Single Tenant</span>
                            </label>

                            <label class="border rounded-xl p-3 cursor-pointer transition flex flex-col items-center text-center space-y-1"
                                   :class="formData.scope === 'batch_tenants' ? 'border-orange-500 bg-orange-50/50 text-orange-700 font-bold' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="scope" value="batch_tenants" x-model="formData.scope" class="sr-only">
                                <i class="fas fa-boxes-stacked text-base"></i>
                                <span>Batch Tenants</span>
                            </label>
                        </div>
                    </div>

                    <!-- Tenant Dropdown (Conditional - Single Tenant) -->
                    <div x-show="formData.scope === 'single_tenant'" class="space-y-1">
                        <label class="block font-bold text-slate-900">Select Specific Tenant</label>
                        <select name="tenant_id" x-model="formData.tenant_id" class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 focus:ring-orange-500 focus:border-orange-500">
                            <option value="">Choose Tenant Store...</option>
                            @foreach($tenants as $t)
                                <option value="{{ $t->id }}">Store: {{ $t->id }} (Plan: {{ strtoupper($t->plan ?? 'BASIC') }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Batch Tenants Multi-Select Selection (Conditional - Batch Tenants) -->
                    <div x-show="formData.scope === 'batch_tenants'" class="space-y-2.5 border border-slate-200 rounded-2xl p-3.5 bg-slate-50/50">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                            <div>
                                <span class="font-bold text-slate-900 block text-xs">Select Tenants for Batch</span>
                                <span class="text-[11px] text-slate-500">Pick which stores to include in this backup run</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-700" 
                                      x-text="formData.selected_tenants.length + ' / ' + allTenantIds.length + ' Selected'"></span>
                                <button type="button" @click="toggleAllBatchTenants()" 
                                        class="text-[11px] font-bold text-orange-600 hover:text-orange-700 underline cursor-pointer"
                                        x-text="formData.selected_tenants.length === allTenantIds.length ? 'Deselect All' : 'Select All'">
                                </button>
                            </div>
                        </div>

                        <!-- Optional Search -->
                        <div class="relative">
                            <i class="fas fa-search absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                            <input type="text" x-model="formData.tenant_search" placeholder="Search tenant ID or admin name..." 
                                   class="w-full pl-8 pr-3 py-1.5 rounded-xl border border-slate-200 text-xs focus:ring-orange-500 focus:border-orange-500 bg-white">
                        </div>

                        <!-- Scrollable Tenant Checkbox List -->
                        <div class="max-h-48 overflow-y-auto space-y-1.5 pr-1">
                            @foreach($tenants as $t)
                                <label x-show="isTenantVisible('{{ $t->id }}', '{{ addslashes($t->admin_name ?? '') }}', '{{ $t->plan ?? '' }}')" 
                                       class="flex items-center justify-between p-2.5 rounded-xl border bg-white cursor-pointer transition select-none"
                                       :class="formData.selected_tenants.includes('{{ $t->id }}') ? 'border-orange-400 bg-orange-50/40 ring-1 ring-orange-400/30' : 'border-slate-200 hover:bg-slate-50'">
                                    <div class="flex items-center space-x-2.5">
                                        <input type="checkbox" name="tenant_ids[]" value="{{ $t->id }}" 
                                               x-model="formData.selected_tenants"
                                               class="rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                                        <div>
                                            <span class="font-bold text-slate-800 text-xs">{{ $t->id }}</span>
                                            @if(!empty($t->admin_name) && $t->admin_name !== $t->id)
                                                <span class="text-[10px] text-slate-500 block font-normal">{{ $t->admin_name }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="px-1.5 py-0.5 rounded text-[9px] uppercase font-bold bg-slate-100 text-slate-600">
                                            {{ strtoupper($t->plan ?? 'BASIC') }}
                                        </span>
                                        @if($t->is_active)
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 inline-block" title="Active"></span>
                                        @else
                                            <span class="w-2 h-2 rounded-full bg-red-400 inline-block" title="Inactive"></span>
                                        @endif
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <div x-show="formData.selected_tenants.length === 0" class="text-[11px] text-red-500 font-bold pt-1 flex items-center space-x-1.5">
                            <i class="fas fa-circle-exclamation"></i>
                            <span>Please select at least one tenant to proceed with batch backup.</span>
                        </div>
                    </div>

                    <!-- 2. Target Component -->
                    <div>
                        <label class="block font-bold text-slate-900 mb-2">2. Target Component</label>
                        <div class="grid grid-cols-3 gap-2.5">
                            <label class="border rounded-xl p-2.5 cursor-pointer text-center"
                                   :class="formData.type === 'all' ? 'border-orange-500 bg-orange-50 text-orange-700 font-bold' : 'border-slate-200'">
                                <input type="radio" name="type" value="all" x-model="formData.type" class="sr-only">
                                <span>DB + Files</span>
                            </label>
                            <label class="border rounded-xl p-2.5 cursor-pointer text-center"
                                   :class="formData.type === 'db' ? 'border-orange-500 bg-orange-50 text-orange-700 font-bold' : 'border-slate-200'">
                                <input type="radio" name="type" value="db" x-model="formData.type" class="sr-only">
                                <span>DB Only</span>
                            </label>
                            <label class="border rounded-xl p-2.5 cursor-pointer text-center"
                                   :class="formData.type === 'files' ? 'border-orange-500 bg-orange-50 text-orange-700 font-bold' : 'border-slate-200'">
                                <input type="radio" name="type" value="files" x-model="formData.type" class="sr-only">
                                <span>Files Only</span>
                            </label>
                        </div>
                    </div>

                    <!-- 3. Backup Mode -->
                    <div>
                        <label class="block font-bold text-slate-900 mb-2">3. Mode</label>
                        <div class="grid grid-cols-2 gap-2.5">
                            <label class="border rounded-xl p-3 cursor-pointer text-left flex items-start space-x-3"
                                   :class="formData.mode === 'incremental' ? 'border-orange-500 bg-orange-50 text-orange-700' : 'border-slate-200'">
                                <input type="radio" name="mode" value="incremental" x-model="formData.mode" class="sr-only">
                                <div>
                                    <div class="font-bold flex items-center">
                                        <i class="fas fa-bolt text-amber-500 mr-1.5"></i>Incremental (Recommended)
                                    </div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">Captures only delta changes since previous backup. Fast &amp; lightweight.</div>
                                </div>
                            </label>

                            <label class="border rounded-xl p-3 cursor-pointer text-left flex items-start space-x-3"
                                   :class="formData.mode === 'full' ? 'border-orange-500 bg-orange-50 text-orange-700' : 'border-slate-200'">
                                <input type="radio" name="mode" value="full" x-model="formData.mode" class="sr-only">
                                <div>
                                    <div class="font-bold flex items-center">
                                        <i class="fas fa-box-archive text-blue-500 mr-1.5"></i>Full Base Backup
                                    </div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">Creates a standalone root snapshot of all data and files.</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- 4. Storage Destinations -->
                    <div>
                        <label class="block font-bold text-slate-900 mb-2">4. Storage Destinations (Offsite Dispatch)</label>
                        <div class="space-y-2">
                            @foreach($destinations as $dst)
                                <label class="flex items-center justify-between p-2.5 border rounded-xl hover:bg-slate-50 cursor-pointer">
                                    <div class="flex items-center space-x-2.5">
                                        <input type="checkbox" name="destination_ids[]" value="{{ $dst->id }}" checked
                                               class="rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                                        <span class="font-bold text-slate-800">{{ $dst->name }}</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] uppercase font-bold {{ $dst->driver_badge }}">{{ $dst->driver }}</span>
                                    </div>
                                    <span class="text-[11px] text-slate-400 font-mono">{{ $dst->root_path }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200/80 flex items-center justify-end space-x-3">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" 
                            :disabled="isSubmittingBackup || (formData.scope === 'single_tenant' && !formData.tenant_id) || (formData.scope === 'batch_tenants' && formData.selected_tenants.length === 0)"
                            :class="(isSubmittingBackup || (formData.scope === 'single_tenant' && !formData.tenant_id) || (formData.scope === 'batch_tenants' && formData.selected_tenants.length === 0)) ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-orange-500 hover:bg-orange-600 cursor-pointer'"
                            class="px-5 py-2 rounded-xl text-xs font-bold text-white transition shadow-sm flex items-center space-x-2">
                        <template x-if="!isSubmittingBackup">
                            <span class="flex items-center space-x-2">
                                <i class="fas fa-rocket"></i>
                                <span>Start Backup Engine</span>
                            </span>
                        </template>
                        <template x-if="isSubmittingBackup">
                            <span class="flex items-center space-x-2">
                                <i class="fas fa-spinner fa-spin"></i>
                                <span>Locking &amp; Queuing...</span>
                            </span>
                        </template>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: MANIFEST INSPECTOR -->
    <div x-show="showManifestModal" x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div @click.away="showManifestModal = false" 
             class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl overflow-hidden border border-slate-200 text-left my-8">
            <div class="bg-slate-900 p-5 text-white flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-file-code text-orange-400 text-lg"></i>
                    <h3 class="font-bold text-sm">Backup Manifest Inspector</h3>
                </div>
                <button type="button" @click="showManifestModal = false" class="text-slate-400 hover:text-white cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div x-show="!manifestLoading && manifestData" class="bg-slate-800 px-5 py-3 border-b border-slate-700/80 flex flex-wrap items-center justify-between gap-2.5 text-xs text-slate-300">
                <div class="flex items-center space-x-2">
                    <span class="px-2.5 py-1 rounded-lg font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30 flex items-center space-x-1.5 text-[11px]">
                        <i class="fas fa-database text-[10px]"></i>
                        <span>DB Engine: PostgreSQL (pg_dump / PDO)</span>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[11px]">
                        Format: .sql.gz (Resilient SQL Gzip)
                    </span>
                </div>
                <div class="text-[11px] text-slate-400 font-mono" x-text="'Chain: ' + (manifestData?.chain_id ? manifestData.chain_id.substring(0, 8) + '...' : 'N/A') + ' (Seq #' + (manifestData?.chain_sequence ?? 0) + ')'"></div>
            </div>
            <div class="p-5 max-h-[70vh] overflow-y-auto font-mono text-xs bg-slate-950 text-emerald-400">
                <template x-if="manifestLoading">
                    <div class="py-8 text-center text-slate-400 flex items-center justify-center space-x-2">
                        <i class="fas fa-spinner fa-spin mr-2"></i>
                        <span>Loading manifest tree...</span>
                    </div>
                </template>
                <pre x-show="!manifestLoading" x-text="manifestData ? JSON.stringify(manifestData, null, 2) : 'No manifest data available.'"></pre>
            </div>
        </div>
    </div>

    <!-- MODAL 3: RESTORE CONFIRMATION -->
    <div x-show="showRestoreModal" x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div @click.away="showRestoreModal = false" 
             class="bg-white rounded-3xl max-w-md w-full shadow-2xl overflow-hidden border border-slate-200 text-left my-8">
            <form :action="'/super-admin/backups/' + restoreId + '/restore'" method="POST">
                @csrf
                <div class="bg-amber-500 p-6 text-white flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center">
                        <i class="fas fa-triangle-exclamation text-white text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold">Confirm Restoration</h3>
                        <p class="text-amber-100 text-xs">Point-In-Time Disaster Recovery</p>
                    </div>
                </div>

                <div class="p-6 space-y-4 text-xs font-medium text-slate-700">
                    <p class="text-slate-600">
                        Restoring will overwrite current database records and storage files with this snapshot:
                        <span class="font-bold font-mono text-slate-900 block mt-1" x-text="restoreName"></span>
                    </p>

                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-amber-800">
                        <i class="fas fa-shield-halved mr-1"></i> A pre-restore safety snapshot will automatically be taken before applying.
                    </div>

                    <div>
                        <label class="block font-bold text-slate-900 mb-1">Type RESTORE to proceed</label>
                        <input type="text" name="confirm_text" required placeholder="RESTORE" 
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono uppercase tracking-wider focus:ring-amber-500 focus:border-amber-500">
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200 flex items-center justify-end space-x-3">
                    <button type="button" @click="showRestoreModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 transition shadow-sm cursor-pointer">
                        Apply Restoration
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: BACKUP FAILURE DIAGNOSTICS & RETRY -->
    <div x-show="showErrorModal" x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div @click.away="showErrorModal = false" 
             class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl overflow-hidden border border-slate-200 text-left my-8">
            <div class="bg-red-600 p-5 text-white flex items-center justify-between">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
                        <i class="fas fa-triangle-exclamation text-white"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm">Backup Failure Diagnostics</h3>
                        <p class="text-[10px] text-red-100 font-mono" x-text="errorModalData.name"></p>
                    </div>
                </div>
                <button type="button" @click="showErrorModal = false" class="text-white/80 hover:text-white cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="p-5 space-y-4 text-xs font-medium text-slate-700">
                <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-800 flex items-start space-x-2">
                    <i class="fas fa-circle-info text-red-600 mt-0.5 shrink-0"></i>
                    <div>
                        <span class="font-bold">Failure Cause Detected:</span>
                        <p class="text-[11px] text-red-700 mt-0.5">The backup engine encountered an exception during execution. Review the details below to troubleshoot the root cause.</p>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="font-bold text-slate-900">Error Message / Stack Trace</label>
                        <button type="button" @click="copyToClipboard(errorModalData.message, 'err-copy')" class="text-xs text-orange-600 hover:text-orange-700 font-bold flex items-center space-x-1 cursor-pointer">
                            <i class="fas" :class="copyFeedback['err-copy'] ? 'fa-check text-emerald-600' : 'fa-copy'"></i>
                            <span x-text="copyFeedback['err-copy'] ? 'Copied!' : 'Copy Error'"></span>
                        </button>
                    </div>
                    <div class="p-4 rounded-xl font-mono text-xs bg-slate-950 text-red-400 overflow-x-auto max-h-64 whitespace-pre-wrap select-all border border-slate-800">
                        <span x-text="errorModalData.message || 'No detailed error message was recorded.'"></span>
                    </div>
                </div>
            </div>

            <div class="bg-slate-50 px-6 py-4 border-t border-slate-200 flex items-center justify-between">
                <button type="button" @click="showErrorModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                    Close
                </button>
                <button type="button" @click="retryBackup(errorModalData.id)" :disabled="isRetrying" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 transition shadow-sm flex items-center space-x-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas fa-rotate-right" :class="isRetrying ? 'fa-spin' : ''"></i>
                    <span x-text="isRetrying ? 'Dispatching Retry...' : 'Retry Backup Now'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL 4: ADD STORAGE ENDPOINT -->
    <div x-show="showDestinationModal" x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div @click.away="showDestinationModal = false" 
             class="bg-white rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden border border-slate-200 text-left my-8">
            <form method="POST" action="{{ route('super-admin.backups.destinations.store') }}">
                @csrf
                <div class="bg-slate-900 p-5 text-white flex items-center justify-between">
                    <h3 class="font-bold text-sm">Add Storage Endpoint (FTP / SFTP)</h3>
                    <button type="button" @click="showDestinationModal = false" class="text-slate-400 hover:text-white cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-6 space-y-3.5 text-xs text-slate-700">
                    <div>
                        <label class="block font-bold text-slate-900 mb-1">Friendly Name</label>
                        <input type="text" name="name" required placeholder="e.g. JoypurColo Offsite SFTP" class="w-full rounded-xl border-slate-200 py-2 px-3">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-900 mb-1">Protocol / Driver</label>
                        <select name="driver" x-model="destDriver" class="w-full rounded-xl border-slate-200 py-2 px-3">
                            <option value="sftp">SSH / SFTP (Recommended - JoypurColo Storage)</option>
                            <option value="r2">Cloudflare R2 Object Storage</option>
                            <option value="s3">Amazon AWS S3 Object Storage</option>
                            <option value="ftp">FTP / FTPS (TLS Explicit)</option>
                            <option value="local">Local Filesystem</option>
                        </select>
                    </div>

                    <div x-show="destDriver !== 'local'" class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block font-bold text-slate-900 mb-1" x-text="(destDriver === 's3' || destDriver === 'r2') ? 'S3 Endpoint URL (or leave empty for AWS default)' : 'Host / IP'"></label>
                            <input type="text" name="host" :placeholder="(destDriver === 's3' || destDriver === 'r2') ? 'https://<account>.r2.cloudflarestorage.com' : 'backup.joypurhost.com'" class="w-full rounded-xl border-slate-200 py-2 px-3 font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-900 mb-1" x-text="(destDriver === 's3' || destDriver === 'r2') ? 'Region' : 'Port'"></label>
                            <input type="text" name="port" :placeholder="(destDriver === 's3' || destDriver === 'r2') ? 'auto' : (destDriver === 'sftp' ? 22 : 21)" class="w-full rounded-xl border-slate-200 py-2 px-3 font-mono">
                        </div>
                    </div>

                    <div x-show="destDriver !== 'local'" class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-bold text-slate-900 mb-1" x-text="(destDriver === 's3' || destDriver === 'r2') ? 'Access Key ID' : 'Username'"></label>
                            <input type="text" name="username" :placeholder="(destDriver === 's3' || destDriver === 'r2') ? 'AKIAIOSFODNN7EXAMPLE' : 'backupuser'" class="w-full rounded-xl border-slate-200 py-2 px-3 font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-900 mb-1" x-text="(destDriver === 's3' || destDriver === 'r2') ? 'Secret Access Key' : 'Password'"></label>
                            <input type="password" name="password" placeholder="••••••••" class="w-full rounded-xl border-slate-200 py-2 px-3 font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-900 mb-1" x-text="(destDriver === 's3' || destDriver === 'r2') ? 'Bucket Name / Prefix' : 'Remote Directory Path'"></label>
                        <input type="text" name="root_path" :value="(destDriver === 's3' || destDriver === 'r2') ? 'maccpro-backups' : '/backups/maccpro'" class="w-full rounded-xl border-slate-200 py-2 px-3 font-mono">
                    </div>

                    <div x-show="destDriver === 'sftp'">
                        <label class="block font-bold text-slate-900 mb-1">SSH Private Key (Optional - for Key-based Auth)</label>
                        <textarea name="private_key" rows="2" placeholder="-----BEGIN OPENSSH PRIVATE KEY-----" class="w-full rounded-xl border-slate-200 py-2 px-3 font-mono text-[10px]"></textarea>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200 flex items-center justify-end space-x-3">
                    <button type="button" @click="showDestinationModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-orange-500 hover:bg-orange-600 transition shadow-sm cursor-pointer">
                        Save Endpoint
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 5: LIVE LOG INSPECTOR -->
    <div x-show="showLogModal" x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-sm p-4 overflow-y-auto"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div @click.away="showLogModal = false" 
             class="bg-slate-900 rounded-3xl max-w-4xl w-full shadow-2xl overflow-hidden border border-slate-800 text-left my-8">
            <!-- Modal Header -->
            <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 rounded-lg bg-orange-500/20 text-orange-400 flex items-center justify-center text-sm">
                        <i class="fas fa-terminal"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-white" x-text="logTitle || 'Server Log Output'"></h3>
                        <p class="text-[11px] text-slate-400 font-mono" x-text="logFilePath ? logFilePath + ' (' + (logSize/1024).toFixed(1) + ' KB)' : ''"></p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <button type="button" @click="refreshCurrentLog()" 
                            :disabled="logLoading"
                            class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-rotate" :class="logLoading ? 'fa-spin' : ''"></i>
                        <span>Refresh</span>
                    </button>
                    <button type="button" @click="copyToClipboard(logContent, 'modalLog')" 
                            class="px-3 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-copy"></i>
                        <span x-text="copyFeedback['modalLog'] ? 'Copied!' : 'Copy Log'">Copy Log</span>
                    </button>
                    <button type="button" @click="showLogModal = false" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition cursor-pointer">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Body (Terminal Pre Block) -->
            <div class="p-5 max-h-[65vh] overflow-y-auto font-mono text-xs bg-slate-950 text-emerald-400 relative">
                <template x-if="logLoading">
                    <div class="py-12 text-center text-slate-400 flex items-center justify-center space-x-2">
                        <i class="fas fa-spinner fa-spin mr-2 text-orange-400"></i>
                        <span>Reading server log stream...</span>
                    </div>
                </template>
                <pre x-show="!logLoading" x-text="logContent" class="whitespace-pre-wrap leading-relaxed select-all font-mono"></pre>
            </div>

            <!-- Modal Footer -->
            <div class="bg-slate-950/80 px-6 py-3 border-t border-slate-800 flex items-center justify-between text-slate-400 text-xs font-mono">
                <span x-text="'Last Modified: ' + (logLastModified || 'N/A')"></span>
                <span class="text-slate-500">Showing last 150 lines</span>
            </div>
        </div>
    </div>

    <!-- MODAL 6: AUTOMATED SCHEDULE & RETENTION POLICY CONFIGURATOR (JETBACKUP 5 STANDARD) -->
    <div x-show="showScheduleModal" x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/65 backdrop-blur-sm p-4 overflow-y-auto"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div @click.away="showScheduleModal = false" 
             class="bg-white rounded-3xl max-w-3xl w-full shadow-2xl overflow-hidden border border-slate-200 text-left my-4 sm:my-8">
            
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-orange-600 via-orange-500 to-amber-600 p-4 sm:p-5 text-white">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/20 flex items-center justify-center shadow-inner shrink-0">
                            <i class="fas fa-calendar-gear text-white text-lg"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-base sm:text-lg font-bold leading-tight">Automated Schedule &amp; Retention Policy</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/25 text-white">JetBackup GFS Architecture</span>
                            </div>
                            <p class="text-[11px] text-orange-100 mt-0.5 leading-tight">Configure scheduled backup routines, snapshot cadence, offsite targets, and auto-cleanup retention limits.</p>
                        </div>
                    </div>
                    <button type="button" @click="showScheduleModal = false" class="text-white/80 hover:text-white cursor-pointer transition p-1.5 rounded-lg hover:bg-white/10 shrink-0">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="p-4 sm:p-5 space-y-3.5 sm:space-y-4 max-h-[75vh] overflow-y-auto text-xs text-slate-700">

                <!-- 1. Strategy Selection Architecture (Interactive Radio Cards) -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                            <i class="fas fa-layer-group text-orange-500"></i>
                            <span>Select Backup Strategy Architecture</span>
                        </label>
                        <span class="text-[10px] sm:text-[11px] text-slate-400 font-mono">Reference: JetBackup 5</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <!-- Card 1: Incremental with Periodic Full (Recommended) -->
                        <label class="relative border-2 rounded-xl p-3 cursor-pointer transition flex flex-col justify-between space-y-2 select-none"
                               :class="scheduleForm.strategy === 'incremental_with_full' ? 'border-emerald-500 bg-emerald-50/40 shadow-sm ring-1 ring-emerald-500/30' : 'border-slate-200 hover:border-slate-300 bg-white'">
                            <input type="radio" value="incremental_with_full" x-model="scheduleForm.strategy" @change="onStrategyChange()" class="sr-only">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs"
                                         :class="scheduleForm.strategy === 'incremental_with_full' ? 'bg-emerald-500 text-white' : 'bg-emerald-100 text-emerald-700'">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                    <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800">
                                        Recommended
                                    </span>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900 text-xs">Incremental + Full</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5 leading-tight">
                                        Fast deltas + automated periodic full base snapshots to seal chains.
                                    </div>
                                </div>
                            </div>
                            <div class="pt-1.5 border-t border-slate-200/60 flex items-center justify-between text-[10px]"
                                 :class="scheduleForm.strategy === 'incremental_with_full' ? 'text-emerald-700 font-bold' : 'text-slate-400'">
                                <span>Hybrid GFS</span>
                                <i class="fas" :class="scheduleForm.strategy === 'incremental_with_full' ? 'fa-circle-check text-emerald-600' : 'fa-circle text-slate-300'"></i>
                            </div>
                        </label>

                        <!-- Card 2: Continuous Incremental -->
                        <label class="relative border-2 rounded-xl p-3 cursor-pointer transition flex flex-col justify-between space-y-2 select-none"
                               :class="scheduleForm.strategy === 'incremental_only' ? 'border-amber-500 bg-amber-50/40 shadow-sm ring-1 ring-amber-500/30' : 'border-slate-200 hover:border-slate-300 bg-white'">
                            <input type="radio" value="incremental_only" x-model="scheduleForm.strategy" @change="onStrategyChange()" class="sr-only">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs"
                                         :class="scheduleForm.strategy === 'incremental_only' ? 'bg-amber-500 text-white' : 'bg-amber-100 text-amber-700'">
                                        <i class="fas fa-bolt"></i>
                                    </div>
                                    <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800">
                                        Storage Saver
                                    </span>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900 text-xs">Continuous Incremental</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5 leading-tight">
                                        Ongoing delta chain without resets. Lowest storage footprint.
                                    </div>
                                </div>
                            </div>
                            <div class="pt-1.5 border-t border-slate-200/60 flex items-center justify-between text-[10px]"
                                 :class="scheduleForm.strategy === 'incremental_only' ? 'text-amber-700 font-bold' : 'text-slate-400'">
                                <span>Single Chain</span>
                                <i class="fas" :class="scheduleForm.strategy === 'incremental_only' ? 'fa-circle-check text-amber-600' : 'fa-circle text-slate-300'"></i>
                            </div>
                        </label>

                        <!-- Card 3: Full Snapshot Only -->
                        <label class="relative border-2 rounded-xl p-3 cursor-pointer transition flex flex-col justify-between space-y-2 select-none"
                               :class="scheduleForm.strategy === 'full_only' ? 'border-blue-500 bg-blue-50/40 shadow-sm ring-1 ring-blue-500/30' : 'border-slate-200 hover:border-slate-300 bg-white'">
                            <input type="radio" value="full_only" x-model="scheduleForm.strategy" @change="onStrategyChange()" class="sr-only">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs"
                                         :class="scheduleForm.strategy === 'full_only' ? 'bg-blue-600 text-white' : 'bg-blue-100 text-blue-700'">
                                        <i class="fas fa-box-archive"></i>
                                    </div>
                                    <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800">
                                        Standalone
                                    </span>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900 text-xs">Full Snapshot Only</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5 leading-tight">
                                        Every run creates a complete archive. Zero chain dependencies.
                                    </div>
                                </div>
                            </div>
                            <div class="pt-1.5 border-t border-slate-200/60 flex items-center justify-between text-[10px]"
                                 :class="scheduleForm.strategy === 'full_only' ? 'text-blue-700 font-bold' : 'text-slate-400'">
                                <span>Isolated Full</span>
                                <i class="fas" :class="scheduleForm.strategy === 'full_only' ? 'fa-circle-check text-blue-600' : 'fa-circle text-slate-300'"></i>
                            </div>
                        </label>
                    </div>

                    <!-- Self-Bootstrapping Notice for Incremental Modes -->
                    <div x-show="scheduleForm.strategy !== 'full_only'" class="p-2 sm:p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 text-[10px] sm:text-[11px] flex items-center gap-2">
                        <i class="fas fa-info-circle text-orange-500 shrink-0"></i>
                        <span><strong>Self-Bootstrapping Engine:</strong> If no previous full backup exists, the first incremental run automatically seeds an initial Full Base Root.</span>
                    </div>
                </div>

                <!-- 2. Primary Routine Schedule & Scope -->
                <div class="border border-slate-200/80 rounded-xl p-3.5 sm:p-4 bg-slate-50/50 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-orange-100 text-orange-700 flex items-center justify-center font-bold text-xs shrink-0">
                                1
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-900 text-xs sm:text-sm leading-tight" x-text="scheduleForm.strategy === 'full_only' ? 'Primary Full Snapshot Routine' : 'Primary Incremental Routine'">Primary Routine Execution</h4>
                                <p class="text-[10px] sm:text-[11px] text-slate-500" x-text="scheduleForm.strategy === 'full_only' ? 'Automated standalone full archives executed by the server.' : 'Core incremental routine capturing deltas since previous backup.'"></p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" x-model="scheduleForm.is_active" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                            <span class="ml-2 text-[11px] font-bold" :class="scheduleForm.is_active ? 'text-emerald-700' : 'text-slate-400'" x-text="scheduleForm.is_active ? 'Enabled' : 'Disabled'"></span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" :class="!scheduleForm.is_active ? 'opacity-50 pointer-events-none' : ''">
                        <!-- Target Scope -->
                        <div>
                            <label class="block font-bold text-slate-900 mb-1">Target Scope</label>
                            <select x-model="scheduleForm.scope" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                                <option value="system_wide">System-Wide (Central + All Tenants)</option>
                                <option value="central_only">Central System Only</option>
                            </select>
                        </div>

                        <!-- Data Type -->
                        <div>
                            <label class="block font-bold text-slate-900 mb-1">Included Data</label>
                            <select x-model="scheduleForm.type" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                                <option value="all">Full System (Databases + Storage Files)</option>
                                <option value="db">Databases Only (Fastest)</option>
                                <option value="files">Storage Files Only</option>
                            </select>
                        </div>

                        <!-- Frequency -->
                        <div>
                            <label class="block font-bold text-slate-900 mb-1">
                                <span x-text="scheduleForm.strategy === 'full_only' ? 'Full Snapshot Frequency' : 'Routine Incremental Frequency'">Routine Frequency</span>
                            </label>
                            <select x-model="scheduleForm.frequency" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                                <option value="hourly">Hourly (Every hour at minute :00)</option>
                                <option value="daily">Daily (Once per day)</option>
                                <option value="weekly">Weekly (Once per week)</option>
                                <option value="monthly">Monthly (Once per month)</option>
                            </select>
                        </div>

                        <!-- Execution Time (for daily, weekly, monthly) -->
                        <div x-show="scheduleForm.frequency !== 'hourly'">
                            <label class="block font-bold text-slate-900 mb-1">Execution Time (24h)</label>
                            <input type="time" x-model="scheduleForm.time" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                            <p class="text-[10px] text-slate-400 mt-0.5">Server local time (HH:MM).</p>
                        </div>

                        <!-- Weekly Day Selector -->
                        <div x-show="scheduleForm.frequency === 'weekly'">
                            <label class="block font-bold text-slate-900 mb-1">Day of Week</label>
                            <select x-model.number="scheduleForm.day_of_week" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                                <option value="0">Sunday</option>
                                <option value="1">Monday</option>
                                <option value="2">Tuesday</option>
                                <option value="3">Wednesday</option>
                                <option value="4">Thursday</option>
                                <option value="5">Friday</option>
                                <option value="6">Saturday</option>
                            </select>
                        </div>

                        <!-- Monthly Day Selector -->
                        <div x-show="scheduleForm.frequency === 'monthly'">
                            <label class="block font-bold text-slate-900 mb-1">Day of Month (1 - 28)</label>
                            <input type="number" min="1" max="28" x-model.number="scheduleForm.day_of_month" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                        </div>
                    </div>
                </div>

                <!-- 3. Periodic Full Base Snapshot (Chain Sealer - GFS Companion) -->
                <div class="border border-slate-200/80 rounded-xl p-3.5 sm:p-4 bg-slate-50/50 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0">
                                2
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-900 text-xs sm:text-sm leading-tight">Periodic Full Base Snapshot (Chain Sealer)</h4>
                                <p class="text-[10px] sm:text-[11px] text-slate-500">Fresh base snapshots on cadence to seal old chains and enable safe retention.</p>
                            </div>
                        </div>
                        <template x-if="scheduleForm.strategy === 'incremental_with_full'">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 shrink-0">
                                GFS Active
                            </span>
                        </template>
                        <template x-if="scheduleForm.strategy !== 'incremental_with_full'">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 shrink-0">
                                Inactive
                            </span>
                        </template>
                    </div>

                    <!-- Inactive Banners -->
                    <template x-if="scheduleForm.strategy === 'incremental_only'">
                        <div class="p-2.5 sm:p-3 rounded-xl bg-amber-50/80 border border-amber-200 text-amber-900 text-xs flex items-center gap-2">
                            <i class="fas fa-circle-info text-amber-600 text-sm shrink-0"></i>
                            <span>Periodic Full Base Snapshot is inactive because <strong>Continuous Incremental</strong> mode is selected.</span>
                        </div>
                    </template>

                    <template x-if="scheduleForm.strategy === 'full_only'">
                        <div class="p-2.5 sm:p-3 rounded-xl bg-blue-50/80 border border-blue-200 text-blue-900 text-xs flex items-center gap-2">
                            <i class="fas fa-circle-info text-blue-600 text-sm shrink-0"></i>
                            <span>Periodic Base Snapshot is not required because every run is already a standalone <strong>Full Base Snapshot</strong>.</span>
                        </div>
                    </template>

                    <!-- Active Configuration (incremental_with_full) -->
                    <div x-show="scheduleForm.strategy === 'incremental_with_full'" class="space-y-3" :class="!scheduleForm.is_active ? 'opacity-50 pointer-events-none' : ''">
                        <!-- Reactive Conflict Detector Banner -->
                        <div x-show="hasTimeConflict()" class="p-2.5 bg-amber-50 border border-amber-300 rounded-xl text-amber-900 text-xs flex items-center gap-2">
                            <i class="fas fa-triangle-exclamation text-amber-600 text-sm shrink-0"></i>
                            <div>
                                <span class="font-bold">Execution Overlap Detected:</span>
                                Incremental and Full Base scheduled at the same time (<span x-text="scheduleForm.time"></span>). Staggering is recommended.
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <!-- Cadence Frequency -->
                            <div>
                                <label class="block font-bold text-slate-900 mb-1">Base Cadence</label>
                                <select x-model="scheduleForm.full_backup_frequency" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                </select>
                            </div>

                            <!-- Base Day -->
                            <div x-show="scheduleForm.full_backup_frequency === 'weekly'">
                                <label class="block font-bold text-slate-900 mb-1">Day of Week</label>
                                <select x-model.number="scheduleForm.full_backup_day_of_week" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                                    <option value="0">Sunday</option>
                                    <option value="1">Monday</option>
                                    <option value="2">Tuesday</option>
                                    <option value="3">Wednesday</option>
                                    <option value="4">Thursday</option>
                                    <option value="5">Friday</option>
                                    <option value="6">Saturday</option>
                                </select>
                            </div>

                            <div x-show="scheduleForm.full_backup_frequency === 'monthly'">
                                <label class="block font-bold text-slate-900 mb-1">Day of Month (1 - 28)</label>
                                <input type="number" min="1" max="28" x-model.number="scheduleForm.full_backup_day_of_month" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                            </div>

                            <!-- Base Execution Time -->
                            <div>
                                <label class="block font-bold text-slate-900 mb-1">Base Execution Time</label>
                                <input type="time" x-model="scheduleForm.full_backup_time" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Target Storage Destinations (Multi-Destination Support) -->
                <div class="border border-slate-200/80 rounded-xl p-3.5 sm:p-4 bg-slate-50/50 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs shrink-0">
                                3
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-900 text-xs sm:text-sm leading-tight">Storage Destination Targets</h4>
                                <p class="text-[10px] sm:text-[11px] text-slate-500">Define where automated backups are dispatched and mirrored.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 text-xs shrink-0">
                            <label class="cursor-pointer font-bold" :class="scheduleForm.destinations_mode === 'all' ? 'text-orange-600' : 'text-slate-500'">
                                <input type="radio" value="all" x-model="scheduleForm.destinations_mode" class="sr-only">
                                <span class="px-2 py-0.5 rounded-lg border text-[11px]" :class="scheduleForm.destinations_mode === 'all' ? 'bg-orange-50 border-orange-300' : 'bg-white border-slate-200'">
                                    All Endpoints
                                </span>
                            </label>
                            <label class="cursor-pointer font-bold" :class="scheduleForm.destinations_mode === 'custom' ? 'text-orange-600' : 'text-slate-500'">
                                <input type="radio" value="custom" x-model="scheduleForm.destinations_mode" class="sr-only">
                                <span class="px-2 py-0.5 rounded-lg border text-[11px]" :class="scheduleForm.destinations_mode === 'custom' ? 'bg-orange-50 border-orange-300' : 'bg-white border-slate-200'">
                                    Custom Select
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- All Destinations Auto-Mirror Banner -->
                    <div x-show="scheduleForm.destinations_mode === 'all'" class="p-2.5 sm:p-3 bg-white rounded-xl border border-slate-200 flex items-center justify-between text-xs">
                        <div class="flex items-center space-x-2">
                            <i class="fas fa-circle-nodes text-emerald-500 text-base shrink-0"></i>
                            <div>
                                <span class="font-bold text-slate-800">Auto-Mirror to All Active Endpoints</span>
                                <span class="text-[10px] sm:text-[11px] text-slate-500 block">Saved locally and mirrored to all connected offsite endpoints ({{ $destinations->count() }} registered).</span>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0 ml-2">
                            Multi-Hop Active
                        </span>
                    </div>

                    <!-- Custom Destination Checkbox Grid -->
                    <div x-show="scheduleForm.destinations_mode === 'custom'" class="space-y-2">
                        <div class="flex items-center justify-between pb-1">
                            <span class="text-[10px] sm:text-[11px] text-slate-500">Select destinations for automated backups:</span>
                            <button type="button" @click="toggleAllScheduleDests()" class="text-orange-600 hover:text-orange-700 font-bold text-[11px] cursor-pointer underline">
                                <span x-text="scheduleForm.destination_ids.length === allDestinationIds.length ? 'Deselect All' : 'Select All'"></span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($destinations as $dst)
                                <label class="p-2.5 rounded-xl border bg-white cursor-pointer transition flex items-center justify-between select-none"
                                       :class="scheduleForm.destination_ids.includes({{ $dst->id }}) ? 'border-orange-500 bg-orange-50/40 ring-1 ring-orange-500/20' : 'border-slate-200 hover:bg-slate-50'">
                                    <div class="flex items-center space-x-2">
                                        <input type="checkbox" :value="{{ $dst->id }}" x-model.number="scheduleForm.destination_ids"
                                               class="rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                                        <div>
                                            <div class="font-bold text-slate-800 text-xs">{{ $dst->name }}</div>
                                            <div class="text-[10px] text-slate-400 font-mono">{{ $dst->host ?: 'Local Filesystem' }}</div>
                                        </div>
                                    </div>
                                    <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase {{ $dst->driver === 'local' ? 'bg-slate-100 text-slate-600' : 'bg-blue-100 text-blue-700' }}">
                                        {{ $dst->driver }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 5. Retention Policy & Automated Pruning -->
                <div class="border border-slate-200/80 rounded-xl p-3.5 sm:p-4 bg-slate-50/50 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs shrink-0">
                                4
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-900 text-xs sm:text-sm leading-tight">Retention Policy &amp; Parent Protection</h4>
                                <p class="text-[10px] sm:text-[11px] text-slate-500">Safeguards disk capacity while preserving historical recovery integrity.</p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" x-model="scheduleForm.retention_enabled" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-purple-600"></div>
                            <span class="ml-2 text-[11px] font-bold" :class="scheduleForm.retention_enabled ? 'text-purple-700' : 'text-slate-400'" x-text="scheduleForm.retention_enabled ? 'Enabled' : 'Disabled'"></span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3" :class="!scheduleForm.retention_enabled ? 'opacity-50 pointer-events-none' : ''">
                        <!-- Retention Days -->
                        <div>
                            <label class="block font-bold text-slate-900 mb-1">Retention Window (Days)</label>
                            <div class="relative">
                                <input type="number" min="1" max="365" x-model.number="scheduleForm.retention_days" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 pl-2.5 pr-10 bg-white focus:ring-orange-500 focus:border-orange-500">
                                <span class="absolute right-2.5 top-2 text-[9px] text-slate-400 font-bold">DAYS</span>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-0.5">Purge archives older than this threshold.</p>
                        </div>

                        <!-- Keep Minimum Count -->
                        <div>
                            <label class="block font-bold text-slate-900 mb-1">Safety Floor (Snaps)</label>
                            <div class="relative">
                                <input type="number" min="1" max="100" x-model.number="scheduleForm.keep_minimum_count" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 pl-2.5 pr-12 bg-white focus:ring-orange-500 focus:border-orange-500">
                                <span class="absolute right-2.5 top-2 text-[9px] text-slate-400 font-bold">SNAPS</span>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-0.5">Never delete below this count, even if old.</p>
                        </div>

                        <!-- Prune Execution Time -->
                        <div>
                            <label class="block font-bold text-slate-900 mb-1">Daily Prune Time</label>
                            <input type="time" x-model="scheduleForm.prune_time" class="w-full rounded-xl border border-slate-200 text-xs py-1.5 px-2.5 bg-white focus:ring-orange-500 focus:border-orange-500">
                            <p class="text-[10px] text-slate-400 mt-0.5">Scheduled daily run time for backup:clean.</p>
                        </div>
                    </div>

                    <!-- Parent Protection Note -->
                    <div class="p-2 sm:p-2.5 rounded-xl bg-purple-50/70 border border-purple-200/80 text-purple-900 text-[10px] sm:text-[11px] flex items-center gap-2">
                        <i class="fas fa-shield-halved text-purple-600 shrink-0"></i>
                        <span><strong>Parent-Protection Matrix:</strong> Full Base snapshots are locked and never deleted while active child incremental snapshots depend on them.</span>
                    </div>
                </div>

                <!-- 6. Reactive Live Policy Summary Box -->
                <div class="p-3 sm:p-3.5 bg-slate-900 rounded-xl text-xs text-slate-300 border border-slate-800 space-y-1 shadow-inner">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-orange-400 flex items-center gap-1.5">
                        <i class="fas fa-terminal text-orange-400"></i>
                        <span>Live Policy Orchestration Summary</span>
                    </div>
                    <p class="font-mono text-[10px] sm:text-[11px] leading-relaxed text-emerald-300 select-all" x-text="getLivePolicySummary()"></p>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="bg-slate-50 px-4 sm:px-5 py-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="text-[10px] sm:text-[11px] text-slate-400 flex items-center gap-1.5">
                    <i class="fas fa-shield-halved text-emerald-500"></i>
                    <span>Synced instantly to Laravel scheduler engine.</span>
                </div>
                <div class="flex items-center space-x-2">
                    <button type="button" @click="showScheduleModal = false" class="px-3.5 py-1.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" @click="saveSchedule()" 
                            :disabled="isSavingSchedule"
                            class="inline-flex items-center space-x-1.5 px-4 py-1.5 rounded-xl text-xs font-bold text-white bg-orange-500 hover:bg-orange-600 transition shadow-sm cursor-pointer disabled:opacity-50">
                        <template x-if="isSavingSchedule">
                            <span class="flex items-center gap-1.5">
                                <i class="fas fa-spinner fa-spin"></i>
                                <span>Saving...</span>
                            </span>
                        </template>
                        <template x-if="!isSavingSchedule">
                            <span class="flex items-center gap-1.5">
                                <i class="fas fa-check"></i>
                                <span>Save Settings</span>
                            </span>
                        </template>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

@endsection
