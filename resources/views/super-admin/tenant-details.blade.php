@extends('layouts.super-admin')

@section('title', 'Tenant Details')
@section('subtitle', $tenant->id)

@section('content')
<div x-data="{ 
    showPlanModal: false, 
    showDeleteModal: false, 
    confirmText: '',
    showStorageModal: false, 
    showAssignModal: false, 
    targetDestinationId: '{{ $currentDestination ? $currentDestination->id : ($activeStorageDestinations->first()?->id ?? '') }}', 
    deleteSource: false, 
    verifyOnly: false, 
    isMigrating: false,
    isTesting: false,
    testResult: null,
    testConnection() {
        this.isTesting = true;
        this.testResult = null;
        fetch('{{ route('super-admin.tenants.storage.test', $tenant->id) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ destination_id: this.targetDestinationId })
        })
        .then(r => r.json())
        .then(data => {
            this.isTesting = false;
            this.testResult = data;
        })
        .catch(err => {
            this.isTesting = false;
            this.testResult = { success: false, message: 'Connection check failed: ' + err };
        });
    }
}" class="space-y-6">

    <!-- Breadcrumb & Top Navigation Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
        <nav class="flex items-center space-x-2 text-slate-500 font-medium">
            <a href="{{ route('super-admin.dashboard') }}" class="hover:text-slate-900 transition flex items-center gap-1.5">
                <i class="fas fa-home text-slate-400"></i>
                <span>Super Admin</span>
            </a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('super-admin.tenants') }}" class="hover:text-slate-900 transition">Tenants</a>
            <span class="text-slate-300">/</span>
            <span class="font-mono font-semibold text-slate-800 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">{{ $tenant->id }}</span>
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ route('super-admin.tenants') }}" 
               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg font-medium transition shadow-xs">
                <i class="fas fa-arrow-left text-xs text-slate-400"></i>
                <span>All Tenants</span>
            </a>
            <form action="{{ route('super-admin.tenants.show', $tenant->id) }}" method="GET" class="inline">
                <input type="hidden" name="refresh" value="1">
                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg font-medium transition shadow-xs cursor-pointer">
                    <i class="fas fa-sync-alt text-xs text-slate-400"></i>
                    <span>Refresh Telemetry</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Hero Header Card -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <!-- Store Identity & Badges -->
            <div class="flex items-start sm:items-center space-x-4">
                <div class="w-14 h-14 rounded-xl bg-slate-900 text-white flex items-center justify-center text-xl font-bold shrink-0 shadow-sm">
                    <i class="fas fa-store"></i>
                </div>
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold font-mono text-slate-900 tracking-tight">{{ $tenant->id }}</h1>
                        
                        <!-- Status Badge -->
                        @if($tenant->is_suspended)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                <i class="fas fa-ban text-[10px]"></i> Suspended
                            </span>
                        @elseif(!$tenant->is_active)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                Inactive
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fas fa-check-circle text-[10px]"></i> Active
                            </span>
                        @endif

                        <!-- Plan Pill -->
                        @if($tenant->plan)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200 capitalize">
                                <i class="fas fa-gem text-[10px]"></i> {{ $tenant->plan }} Plan
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                No Plan
                            </span>
                        @endif

                        <!-- Storage Driver Pill -->
                        @php
                            $currentDriver = $tenant->storage_driver ?: 'local';
                        @endphp
                        @if($currentDriver === 'local')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                <i class="fas fa-hard-drive text-[10px]"></i> Local NVMe
                            </span>
                        @elseif($currentDriver === 'platform_remote')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                <i class="fas fa-cloud text-[10px]"></i> Cloudflare R2 / S3
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fas fa-shield-alt text-[10px]"></i> BYOS Storage
                            </span>
                        @endif
                    </div>

                    <!-- Domain & Owner Info -->
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                        @if($tenant->domains->first())
                            <span class="flex items-center gap-1.5">
                                <i class="fas fa-globe text-slate-400"></i>
                                <a href="{{ (str_contains($tenant->domains->first()->domain, '.test') || str_contains($tenant->domains->first()->domain, 'localhost')) ? 'http://' . $tenant->domains->first()->domain . ':8000' : 'https://' . $tenant->domains->first()->domain }}" target="_blank" class="font-mono text-slate-700 hover:text-orange-600 transition font-medium underline">
                                    {{ $tenant->domains->first()->domain }}
                                </a>
                            </span>
                        @endif

                        @if($tenant->owner)
                            <span class="flex items-center gap-1.5">
                                <i class="fas fa-user text-slate-400"></i>
                                <span>{{ $tenant->owner->name }}</span>
                                <span class="text-slate-400">({{ $tenant->owner->email }})</span>
                            </span>
                        @elseif($tenant->contact_email)
                            <span class="flex items-center gap-1.5">
                                <i class="fas fa-envelope text-slate-400"></i>
                                <span>{{ $tenant->contact_email }}</span>
                            </span>
                        @endif

                        <span class="flex items-center gap-1.5">
                            <i class="far fa-calendar-alt text-slate-400"></i>
                            <span>Created {{ $tenant->created_at->format('M d, Y') }}</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons Group -->
            <div class="flex flex-wrap items-center gap-2 pt-3 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                <!-- Master Access Button (Primary Solid Brand Orange) -->
                <a href="{{ route('super-admin.tenants.access', $tenant->id) }}" 
                   class="inline-flex items-center gap-2 px-4 py-2 bg-[#F97316] hover:bg-[#EA580C] text-white rounded-lg text-xs font-bold transition shadow-xs">
                    <i class="fas fa-arrow-right-to-bracket"></i>
                    <span>Access Tenant</span>
                </a>

                <!-- 1-Click Storage Migration Button -->
                <button type="button" @click="showStorageModal = true"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 hover:text-sky-700 hover:border-sky-300 rounded-lg text-xs font-semibold transition shadow-xs cursor-pointer">
                    <i class="fas fa-arrows-rotate text-sky-600"></i>
                    <span>1-Click Migrate</span>
                </button>

                <!-- Change Plan Button -->
                <button type="button" @click="showPlanModal = true"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs font-semibold transition shadow-xs cursor-pointer">
                    <i class="fas fa-layer-group text-slate-500"></i>
                    <span>Change Plan</span>
                </button>

                <!-- Edit Tenant Button -->
                <a href="{{ route('super-admin.tenants.edit', $tenant->id) }}" 
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs font-semibold transition shadow-xs">
                    <i class="fas fa-pen text-slate-500"></i>
                    <span>Edit Config</span>
                </a>

                @if($tenant->domains->first())
                <!-- Visit Site External Button -->
                <a href="{{ (str_contains($tenant->domains->first()->domain, '.test') || str_contains($tenant->domains->first()->domain, 'localhost')) ? 'http://' . $tenant->domains->first()->domain . ':8000' : 'https://' . $tenant->domains->first()->domain }}" target="_blank" 
                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs font-semibold transition shadow-xs">
                    <i class="fas fa-external-link-alt text-slate-400"></i>
                    <span>Visit Site</span>
                </a>
                @endif
            </div>
        </div>
    </div>

    <!-- Status Warnings & Violations Strip -->
    @if($tenant->is_suspended || !$tenant->is_active || ($tenant->is_expired ?? false))
    <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 text-rose-900 shadow-xs">
        <div class="flex items-start space-x-3">
            <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                <i class="fas fa-circle-exclamation text-sm"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold">
                    @if($tenant->is_suspended)
                        Tenant Account is Suspended
                    @elseif(!$tenant->is_active)
                        Tenant Account is Currently Inactive
                    @else
                        Tenant Subscription Has Expired
                    @endif
                </h3>
                @if($tenant->suspension_reason)
                    <p class="mt-1 text-xs text-rose-700">Reason: {{ $tenant->suspension_reason }}</p>
                @endif
            </div>
        </div>
    </div>
    @endif

    @if(isset($limitViolations) && is_array($limitViolations) && count($limitViolations) > 0)
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-amber-900 shadow-xs">
        <div class="flex items-start space-x-3">
            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                <i class="fas fa-triangle-exclamation text-sm"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold mb-1">Resource Limit Violations Detected</h3>
                <ul class="list-disc list-inside text-xs text-amber-800 space-y-1">
                    @foreach($limitViolations as $violation)
                        <li>{{ $violation }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif

    <!-- 4 High-Impact KPI Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total & Monthly Revenue -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Sales Revenue</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center">
                    <i class="fas fa-coins text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold font-mono text-emerald-700">
                        {{ number_format($usageStats['total_revenue'] ?? 0, 2) }}
                    </span>
                    <span class="text-xs font-medium text-slate-500">BDT</span>
                </div>
                <div class="mt-2 pt-2 border-t border-slate-100 text-[11px] text-slate-600 flex items-center justify-between">
                    <span>This Month</span>
                    <span class="font-mono font-semibold text-slate-800">{{ number_format($usageStats['monthly_revenue'] ?? 0, 2) }} BDT</span>
                </div>
            </div>
        </div>

        <!-- 2. Order Volume -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Sales Orders</span>
                <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center">
                    <i class="fas fa-shopping-cart text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold font-mono text-slate-900">
                        {{ number_format($usageStats['total_orders'] ?? 0) }}
                    </span>
                    <span class="text-xs font-medium text-slate-500">orders</span>
                </div>
                <div class="mt-2 pt-2 border-t border-slate-100 text-[11px] text-slate-600 flex items-center justify-between">
                    <span>Monthly Orders</span>
                    <span class="font-mono font-semibold text-slate-800">{{ number_format($usageStats['monthly_orders'] ?? 0) }} orders</span>
                </div>
            </div>
        </div>

        <!-- 3. Storage Footprint -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Storage Footprint</span>
                <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center">
                    <i class="fas fa-hard-drive text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold font-mono text-slate-900">
                        {{ number_format(($tenant->storage_bytes_used ?? 0) / (1024 * 1024), 2) }}
                    </span>
                    <span class="text-xs font-medium text-slate-500">MB</span>
                </div>
                <div class="mt-2 pt-2 border-t border-slate-100 text-[11px] text-slate-600 flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <span>Driver</span>
                        <span class="font-mono font-semibold text-sky-700 uppercase">{{ $tenant->storage_driver ?: 'LOCAL' }}</span>
                    </div>
                    <button type="button" @click="showStorageModal = true" class="text-sky-600 hover:text-sky-800 font-bold hover:underline inline-flex items-center gap-1 cursor-pointer">
                        <span>Migrate</span> <i class="fas fa-arrow-right text-[9px]"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- 4. Active Plan & Renewal -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Plan &amp; Lifecycle</span>
                <span class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center">
                    <i class="fas fa-layer-group text-xs"></i>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-bold text-slate-900 capitalize">
                        {{ $tenant->plan ?: 'Basic' }}
                    </span>
                    <span class="text-xs text-purple-700 font-semibold bg-purple-50 px-2 py-0.5 rounded">Active</span>
                </div>
                <div class="mt-2 pt-2 border-t border-slate-100 text-[11px] text-slate-600 flex items-center justify-between">
                    <span>Expiry</span>
                    <span class="font-mono font-medium text-slate-700">
                        @if($tenant->subscription_ends_at)
                            {{ $tenant->subscription_ends_at->format('M d, Y') }}
                        @elseif($tenant->trial_ends_at)
                            Trial: {{ $tenant->trial_ends_at->format('M d, Y') }}
                        @else
                            Unlimited / Lifetime
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </div>

    @if($tenant->use_dedicated_server)
    <!-- Dedicated Server & Isolated Codebase Card -->
    <div x-data="{
        isDeploying: false,
        deployOutput: null,
        deploySuccess: null,
        showLogModal: false,
        deployActionType: 'update',
        triggerDeploy(actionType = 'auto') {
            this.deployActionType = actionType;
            const confirmMsg = actionType === 'provision'
                ? 'Run full dedicated server provisioning for {{ $tenant->id }}?'
                : 'Update and sync latest codebase for {{ $tenant->id }}?';
            if (!confirm(confirmMsg)) return;

            this.isDeploying = true;
            this.deployOutput = (actionType === 'provision')
                ? '>> Initiating full server provisioning pipeline for {{ $tenant->id }}...\n'
                : '>> Connecting to dedicated server to sync latest codebase...\n';
            this.showLogModal = true;

            fetch('{{ route('super-admin.tenants.server-deploy', $tenant->id) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ action_type: actionType })
            })
            .then(async r => {
                const isJson = (r.headers.get('content-type') || '').includes('application/json');
                const data = isJson ? await r.json() : { success: false, output: await r.text() };
                return { ok: r.ok, data };
            })
            .then(({ ok, data }) => {
                this.isDeploying = false;
                this.deploySuccess = data.success ?? ok;
                this.deployOutput = data.output || data.message || (ok ? 'Operation completed successfully.' : 'Operation failed.');
                if (data.success && ok) {
                    setTimeout(() => window.location.reload(), 2500);
                }
            })
            .catch(err => {
                this.isDeploying = false;
                this.deploySuccess = false;
                this.deployOutput = 'Network or execution error: ' + err;
            });
        }
    }" class="bg-white rounded-2xl border border-purple-200/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-purple-100 pb-4">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 text-white flex items-center justify-center text-lg shadow-sm">
                    <i class="fas fa-server"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-slate-900">Dedicated Server &amp; Isolated Codebase</h3>
                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-purple-100 text-purple-700 border border-purple-200">VIP / Enterprise</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Standalone runtime with dedicated Git branch, isolated codebase, and dedicated file root.</p>
                </div>
            </div>

            <!-- Server Status & Action Buttons -->
            <div class="flex items-center gap-2.5">
                @php
                    $serverStatus = $tenant->server_status ?? 'pending';
                    $hasGit = ! empty($tenant->git_repository_url);
                @endphp
                @if($serverStatus === 'active')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Server Active</span>
                    </span>
                @elseif($serverStatus === 'provisioning')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        <i class="fas fa-circle-notch fa-spin text-amber-500 text-[11px]"></i>
                        <span>Provisioning</span>
                    </span>
                @elseif($serverStatus === 'failed')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        <i class="fas fa-circle-exclamation text-rose-500 text-[11px]"></i>
                        <span>Provisioning Failed</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                        Pending
                    </span>
                @endif

                @if($serverStatus === 'active')
                    <div class="flex items-center gap-2">
                        <!-- Primary Button: Update / Sync Code -->
                        <button type="button" @click="triggerDeploy('update')" :disabled="isDeploying"
                            title="{{ $hasGit ? 'Update codebase via Git Pull' : 'Sync latest application release package' }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-semibold transition shadow-xs cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed">
                            <i class="fas" :class="isDeploying ? 'fa-circle-notch fa-spin' : 'fa-arrows-rotate'"></i>
                            <span x-text="isDeploying ? (deployActionType === 'provision' ? 'Provisioning...' : 'Updating...') : 'Update / Sync Code'">Update / Sync Code</span>
                        </button>

                        <!-- Secondary Button: Full Re-Provision -->
                        <button type="button" @click="triggerDeploy('provision')" :disabled="isDeploying"
                            title="Force full re-provisioning of dedicated server (re-packages full application, .env, and seeds)"
                            class="inline-flex items-center gap-1.5 px-2.5 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 hover:text-purple-700 rounded-lg text-xs font-medium transition shadow-xs cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed">
                            <i class="fas fa-bolt text-amber-500 text-[11px]"></i>
                            <span>Re-Provision</span>
                        </button>
                    </div>
                @else
                    <button type="button" @click="triggerDeploy('provision')" :disabled="isDeploying"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-semibold transition shadow-xs cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed">
                        <i class="fas" :class="isDeploying ? 'fa-circle-notch fa-spin' : 'fa-bolt'"></i>
                        <span x-text="isDeploying ? 'Deploying...' : 'Deploy / Provision Now'">Deploy / Provision Now</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- Server Spec Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80">
                <span class="text-slate-500 block mb-1 font-medium">Deployment Target</span>
                <span class="font-mono font-semibold text-slate-800 flex items-center gap-1">
                    <i class="fas fa-network-wired text-purple-600"></i>
                    {{ $tenant->server_deployment_mode === 'local_vhost' ? 'Local Isolated VHost' : 'Remote Dedicated VPS' }}
                </span>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80">
                <span class="text-slate-500 block mb-1 font-medium">SSH Host &amp; Port</span>
                <span class="font-mono font-semibold text-slate-800">
                    {{ $tenant->ssh_host ?: 'N/A' }}:{{ $tenant->ssh_port ?: 22 }} ({{ $tenant->ssh_username ?: 'root' }})
                </span>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80">
                <span class="text-slate-500 block mb-1 font-medium">Dedicated Git Branch</span>
                <span class="font-mono font-semibold text-purple-700 flex items-center gap-1">
                    <i class="fas fa-code-branch text-purple-500"></i>
                    {{ $tenant->git_branch ?: 'enterprise/' . $tenant->id }}
                </span>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80">
                <span class="text-slate-500 block mb-1 font-medium">Installation Web Path</span>
                <span class="font-mono text-slate-800 truncate block" title="{{ $tenant->remote_app_path }}">
                    {{ $tenant->remote_app_path ?: '/home/tenants/' . $tenant->id . '/public_html' }}
                </span>
            </div>
        </div>

        <!-- Deployment & Safety Policy Banner -->
        <div class="flex items-center justify-between p-3 bg-emerald-50/70 border border-emerald-200/80 rounded-xl text-xs text-emerald-900">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <i class="fas fa-shield-alt text-xs"></i>
                </span>
                <div>
                    <span class="font-bold text-emerald-950">Update Mode: Strictly Manual (Protected)</span>
                    <span class="text-emerald-800 ml-1 block sm:inline text-[11px]">— Automatic background updates are disabled to safeguard client custom code and prevent disruption.</span>
                </div>
            </div>
            <div class="text-[11px] font-mono text-emerald-800 hidden md:block shrink-0">
                Last Synced: <strong class="text-emerald-950">{{ $tenant->git_last_sync_at ? $tenant->git_last_sync_at->diffForHumans() : 'Never / Initial Provision' }}</strong>
            </div>
        </div>

        @php
            $isRealFailure = ($tenant->server_status === 'failed') || 
                             ($tenant->server_error_log && (
                                 str_contains($tenant->server_error_log, 'Fatal error') || 
                                 str_contains($tenant->server_error_log, 'SQLSTATE[') || 
                                 str_contains($tenant->server_error_log, 'Exception') ||
                                 str_contains($tenant->server_error_log, 'FAILED')
                             ));
        @endphp

        @if($tenant->server_error_log && $isRealFailure)
        <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-900 space-y-1">
            <div class="font-bold flex items-center gap-1.5 text-rose-800">
                <i class="fas fa-exclamation-triangle"></i> Last Provisioning Error Log:
            </div>
            <pre class="font-mono text-[11px] p-2.5 bg-rose-100/60 rounded overflow-x-auto text-rose-950 whitespace-pre-wrap">{{ $tenant->server_error_log }}</pre>
        </div>
        @elseif($tenant->server_error_log && $tenant->server_status === 'active')
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-xs text-emerald-900 space-y-1">
            <div class="font-bold flex items-center justify-between text-emerald-800">
                <span class="flex items-center gap-1.5">
                    <i class="fas fa-check-circle text-emerald-600"></i> Last Deployment Output:
                </span>
                <span class="text-3xs uppercase tracking-wider font-semibold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full">Success</span>
            </div>
            <pre class="font-mono text-[11px] p-2.5 bg-emerald-100/40 rounded overflow-x-auto text-emerald-950 whitespace-pre-wrap">{{ $tenant->server_error_log }}</pre>
        </div>
        @endif

        <!-- Deploy Live Output Modal -->
        <div x-show="showLogModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative bg-slate-950 text-slate-100 rounded-2xl max-w-3xl w-full p-6 shadow-2xl border border-slate-800 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center space-x-2.5">
                            <i class="fas fa-terminal text-purple-400"></i>
                            <h4 class="text-sm font-bold text-white" x-text="deployActionType === 'provision' ? 'Dedicated Server Provisioning Pipeline' : 'Dedicated Server Codebase Update & Sync'">Dedicated Server Provisioning Pipeline</h4>
                        </div>
                        <button type="button" @click="showLogModal = false" :disabled="isDeploying" class="text-slate-400 hover:text-white disabled:opacity-50">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <pre class="font-mono text-xs p-4 bg-slate-900 rounded-xl border border-slate-800 overflow-y-auto max-h-96 text-emerald-400 whitespace-pre-wrap" x-text="deployOutput"></pre>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showLogModal = false" :disabled="isDeploying" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-semibold">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Tenant Cloud Storage & 1-Click Migration Card (Centralized Infrastructure) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex items-center justify-between flex-wrap gap-4 pb-4 border-b border-slate-100">
            <div class="flex items-center space-x-3.5">
                <div class="w-11 h-11 bg-sky-50 text-sky-700 border border-sky-200 rounded-xl flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-server"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-base font-bold text-slate-900">Tenant Cloud Storage &amp; 1-Click Migration</h2>
                        @if($currentDestination && in_array($currentDestination->driver, ['r2', 's3'], true))
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200 flex items-center gap-1.5">
                                <i class="{{ $currentDestination->driver_icon }} text-[10px]"></i> {{ $currentDestination->name }} ({{ strtoupper($currentDestination->driver) }})
                            </span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Connected
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 flex items-center gap-1.5">
                                <i class="fas fa-hard-drive text-[10px]"></i> Local NVMe Storage
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Sovereign SuperAdmin centralized storage allocation with SHA-256 stream integrity and dual-read fallback</p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" @click="testConnection()" :disabled="isTesting"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition border border-slate-200 cursor-pointer">
                    <i :class="isTesting ? 'fas fa-spinner fa-spin text-[#F97316]' : 'fas fa-plug text-slate-500'"></i>
                    <span x-text="isTesting ? 'Testing...' : 'Test Connection'"></span>
                </button>
                <button type="button" @click="showAssignModal = true"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 rounded-lg text-xs font-semibold transition border border-slate-300 shadow-xs cursor-pointer">
                    <i class="fas fa-link text-slate-500"></i>
                    <span>Assign Destination</span>
                </button>
                <button type="button" @click="showStorageModal = true"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-[#F97316] hover:bg-[#EA580C] text-white rounded-lg text-xs font-bold transition shadow-xs cursor-pointer">
                    <i class="fas fa-arrows-rotate"></i>
                    <span>1-Click Migrate Storage</span>
                </button>
            </div>
        </div>

        <!-- Real-time Diagnostic Alert -->
        <template x-if="testResult">
            <div :class="testResult.success ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'"
                 class="p-3.5 rounded-xl border flex items-center justify-between text-xs transition">
                <div class="flex items-center space-x-2">
                    <i :class="testResult.success ? 'fas fa-check-circle text-emerald-600 text-sm' : 'fas fa-triangle-exclamation text-rose-600 text-sm'"></i>
                    <div>
                        <span class="font-bold" x-text="testResult.success ? 'Handshake Successful!' : 'Connection Check Failed:'"></span>
                        <span class="ml-1" x-text="testResult.message"></span>
                        <template x-if="testResult.latency_ms">
                            <span class="ml-1.5 px-2 py-0.5 rounded bg-white font-mono text-[10px] font-bold border border-emerald-300" x-text="testResult.latency_ms + 'ms latency'"></span>
                        </template>
                    </div>
                </div>
                <button type="button" @click="testResult = null" class="text-slate-400 hover:text-slate-600 cursor-pointer ml-3">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </template>

        <!-- Storage Status Metrics Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="p-3.5 bg-slate-50/80 border border-slate-200/70 rounded-xl">
                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Active Storage Destination</div>
                <div class="text-sm font-bold text-slate-800 mt-1 font-mono flex items-center gap-1.5 truncate">
                    <i class="{{ $currentDestination ? $currentDestination->driver_icon : 'fas fa-hard-drive' }} text-sky-600"></i>
                    <span class="truncate">{{ $currentDestination ? $currentDestination->name : 'Local NVMe Storage' }}</span>
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Driver: {{ strtoupper($currentDestination ? $currentDestination->driver : ($tenant->storage_driver ?: 'local')) }}</div>
            </div>
            <div class="p-3.5 bg-slate-50/80 border border-slate-200/70 rounded-xl">
                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Central Bucket / Namespace</div>
                <div class="text-sm font-bold text-slate-800 mt-1 font-mono truncate">
                    {{ $currentDestination && $currentDestination->root_path ? $currentDestination->root_path : 'Local System' }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Prefix: tenants/{{ $tenant->id }}/</div>
            </div>
            <div class="p-3.5 bg-slate-50/80 border border-slate-200/70 rounded-xl">
                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Last Health Verified</div>
                <div class="text-sm font-bold text-slate-800 mt-1 font-mono">
                    {{ $currentDestination && $currentDestination->last_tested_at ? $currentDestination->last_tested_at->diffForHumans() : ($tenant->storage_migrated_at ? $tenant->storage_migrated_at->format('M d, Y H:i') : 'Never') }}
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">
                    Latency: {{ $currentDestination && $currentDestination->last_latency_ms ? $currentDestination->last_latency_ms . 'ms' : 'N/A' }}
                </div>
            </div>
            <div class="p-3.5 bg-slate-50/80 border border-slate-200/70 rounded-xl">
                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Recorded Footprint</div>
                <div class="text-sm font-bold text-slate-800 mt-1 font-mono">
                    {{ number_format(($tenant->storage_bytes_used ?? 0) / (1024 * 1024), 2) }} MB
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5">Store Scope: {{ $tenant->id }}</div>
            </div>
        </div>

    </div>

    <!-- Tenant Backups & Disaster Recovery Card -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex items-center justify-between flex-wrap gap-4 pb-4 border-b border-slate-100">
            <div class="flex items-center space-x-3.5">
                <div class="w-11 h-11 bg-orange-50 text-orange-600 border border-orange-200 rounded-xl flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-cloud-arrow-up"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-slate-900">Tenant Backups &amp; Disaster Recovery</h2>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 uppercase">
                            Isolated Scope
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Incremental and full database/media snapshots for store <span class="font-mono font-bold text-slate-800">{{ $tenant->id }}</span></p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <!-- Incremental Backup (Solid Brand Orange) -->
                <form action="{{ route('super-admin.backups.run') }}" method="POST" class="inline" onsubmit="this.querySelector('button[type=submit]').disabled = true; this.querySelector('button[type=submit]').classList.add('opacity-50', 'cursor-not-allowed');">
                    @csrf
                    <input type="hidden" name="scope" value="single_tenant">
                    <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
                    <input type="hidden" name="type" value="all">
                    <input type="hidden" name="mode" value="incremental">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#F97316] hover:bg-[#EA580C] text-white rounded-lg text-xs font-bold transition shadow-xs cursor-pointer">
                        <i class="fas fa-bolt text-amber-200"></i>
                        <span>Take Incremental</span>
                    </button>
                </form>

                <!-- Full Base Backup -->
                <form action="{{ route('super-admin.backups.run') }}" method="POST" class="inline" onsubmit="this.querySelector('button[type=submit]').disabled = true; this.querySelector('button[type=submit]').classList.add('opacity-50', 'cursor-not-allowed');">
                    @csrf
                    <input type="hidden" name="scope" value="single_tenant">
                    <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
                    <input type="hidden" name="type" value="all">
                    <input type="hidden" name="mode" value="full">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition shadow-xs cursor-pointer">
                        <i class="fas fa-box-archive text-slate-500"></i>
                        <span>Take Full Base</span>
                    </button>
                </form>

                <!-- All Backups in Center -->
                <a href="{{ route('super-admin.backups.index', ['tenant_id' => $tenant->id]) }}" 
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition shadow-xs">
                    <span>All Backups</span>
                    <i class="fas fa-arrow-right text-[10px] text-slate-400"></i>
                </a>
            </div>
        </div>

        @php
            $recentTenantBackups = $recentTenantBackups ?? collect();
        @endphp

        <!-- Recent Backups Table -->
        @if(isset($recentTenantBackups) && $recentTenantBackups->isNotEmpty())
            <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
                <table class="w-full text-left text-xs min-w-[600px]">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="px-4 py-2.5">Snapshot Name</th>
                            <th class="px-3 py-2.5">Mode</th>
                            <th class="px-3 py-2.5">Size</th>
                            <th class="px-3 py-2.5">Created</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach($recentTenantBackups as $tb)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-4 py-2.5 font-bold text-slate-800 truncate max-w-xs font-mono">{{ $tb->name }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $tb->mode === 'full' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                                        {{ $tb->mode }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-slate-600">{{ $tb->formatted_size }}</td>
                                <td class="px-3 py-2.5 text-slate-500">{{ $tb->created_at->diffForHumans() }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tb->status === 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ $tb->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right space-x-1">
                                    @if($tb->status === 'completed')
                                        <a href="{{ route('super-admin.backups.download', $tb->id) }}" class="p-1.5 rounded-md bg-slate-100 hover:bg-[#F97316] hover:text-white transition inline-flex items-center justify-center text-slate-600" title="Download">
                                            <i class="fas fa-download text-xs"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="bg-slate-50/70 rounded-xl p-5 text-center text-xs text-slate-500 border border-dashed border-slate-200">
                <i class="fas fa-cloud-arrow-up text-slate-400 text-lg mb-1.5 block"></i>
                <p>No isolated backups created for store <span class="font-mono font-bold text-slate-700">{{ $tenant->id }}</span> yet. Click "Take Incremental" above to initiate a backup snapshot.</p>
            </div>
        @endif

        <!-- Legacy JSON Backup & Restore (Collapsible) -->
        <details class="text-xs text-slate-600 group pt-1">
            <summary class="cursor-pointer font-bold text-slate-700 hover:text-orange-600 flex items-center space-x-1.5 select-none">
                <i class="fas fa-chevron-right group-open:rotate-90 transition text-[10px]"></i>
                <span>Legacy JSON Import / Export (Quick Table Data Snapshot)</span>
            </summary>
            <div class="mt-3 p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 flex items-center justify-between flex-wrap gap-2">
                <p class="text-xs text-slate-500">Export lightweight JSON database snapshot without physical media files.</p>
                <a href="{{ route('super-admin.tenants.backup.download', $tenant->id) }}" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition shadow-xs inline-flex items-center gap-1.5">
                    <i class="fas fa-download text-[11px]"></i>
                    <span>Download JSON</span>
                </a>
            </div>
        </details>
    </div>

    <!-- Main Two-Column Core Layout -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Left Column (Span 2): Details, Multi-Tenant Stores, Resource Limits -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Tenant Configuration & System Info Card -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-slate-100">
                    <div class="w-10 h-10 bg-blue-50 text-blue-600 border border-blue-200 rounded-xl flex items-center justify-center shrink-0">
                        <i class="fas fa-building text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Tenant Configuration</h2>
                        <p class="text-xs text-slate-500">Core database parameters, owner linkage, and subscription metadata</p>
                    </div>
                </div>
                
                <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Tenant Store ID</dt>
                        <dd class="text-sm font-mono font-bold text-slate-900 bg-slate-100/80 border border-slate-200 px-2.5 py-1 rounded-lg inline-block">{{ $tenant->id }}</dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Registered Domain(s)</dt>
                        <dd class="text-sm text-slate-900 font-mono">
                            @forelse($tenant->domains as $domain)
                                <a href="{{ (str_contains($domain->domain, '.test') || str_contains($domain->domain, 'localhost')) ? 'http://' . $domain->domain . ':8000' : 'https://' . $domain->domain }}" target="_blank" class="text-orange-600 hover:text-orange-700 font-medium transition inline-flex items-center gap-1">
                                    <i class="fas fa-external-link-alt text-[10px]"></i>
                                    <span>{{ $domain->domain }}</span>
                                </a>@if(!$loop->last), @endif
                            @empty
                                <span class="text-slate-400 font-sans text-xs">No domains linked</span>
                            @endforelse
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Isolated Database</dt>
                        <dd class="text-xs font-mono text-slate-800">
                            <span class="font-bold">{{ $tenant->getDatabaseName() }}</span>
                            @if($tenant->tenancy_db_host || $tenant->getInternal('db_host'))
                                <span class="inline-flex items-center text-[11px] text-emerald-700 font-sans font-medium bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded ml-1">
                                    <i class="fas fa-server mr-1 text-emerald-600"></i>{{ $tenant->tenancy_db_host ?? $tenant->getInternal('db_host') }}:{{ $tenant->tenancy_db_port ?? $tenant->getInternal('db_port') ?? '5432' }}
                                </span>
                            @else
                                <span class="inline-flex items-center text-[11px] text-slate-600 font-sans font-medium bg-slate-100 border border-slate-200 px-2 py-0.5 rounded ml-1">
                                    <i class="fas fa-database mr-1 text-slate-400"></i>Shared Instance
                                </span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Central User Account</dt>
                        <dd class="text-sm text-slate-900">
                            @if($tenant->owner)
                                <span class="font-semibold text-slate-900 flex items-center gap-1.5">
                                    <i class="fas fa-user-check text-emerald-600"></i>
                                    <span>{{ $tenant->owner->name }}</span>
                                </span>
                                <span class="text-xs text-slate-500 font-mono">{{ $tenant->owner->email }}</span>
                            @else
                                <span class="text-slate-600 text-xs flex items-center gap-1">
                                    <i class="fas fa-envelope text-slate-400"></i>
                                    <span>{{ $tenant->contact_email ?? 'Not linked to user' }}</span>
                                </span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Subscription Plan</dt>
                        <dd class="text-sm flex items-center space-x-2">
                            @if($tenant->plan !== null && $tenant->plan !== '')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200 capitalize">
                                    {{ $tenant->plan }}
                                </span>
                            @else
                                <span class="text-slate-400 text-xs">No Plan Assigned</span>
                            @endif
                            <button type="button" @click="showPlanModal = true" class="text-xs text-purple-700 hover:text-purple-900 font-bold underline cursor-pointer">
                                Upgrade / Change
                            </button>
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status</dt>
                        <dd class="text-sm">
                            @if($tenant->is_suspended)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                    <i class="fas fa-ban mr-1 text-[10px]"></i> Suspended
                                </span>
                            @elseif(!$tenant->is_active)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    Inactive
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fas fa-check-circle mr-1 text-[10px]"></i> Active
                                </span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Registration Date</dt>
                        <dd class="text-xs font-medium text-slate-800">{{ $tenant->created_at->format('M d, Y H:i') }}</dd>
                    </div>

                    @if($tenant->trial_ends_at)
                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Trial Period</dt>
                        <dd class="text-xs text-slate-800">
                            {{ $tenant->trial_ends_at->format('M d, Y') }}
                            @if($tenant->isOnTrial())
                                <span class="ml-1 text-[11px] text-amber-700 font-semibold bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200">
                                    Active Trial
                                </span>
                            @endif
                        </dd>
                    </div>
                    @endif

                    @if($tenant->subscription_ends_at)
                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Subscription Expiry</dt>
                        <dd class="text-xs text-slate-800">
                            {{ $tenant->subscription_ends_at->format('M d, Y') }}
                            @if($tenant->isExpired())
                                <span class="ml-1 text-[11px] text-rose-700 font-semibold bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200">
                                    Expired
                                </span>
                            @endif
                        </dd>
                    </div>
                    @endif

                    @if($tenant->contact_email)
                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Contact Email</dt>
                        <dd class="text-xs text-slate-800">
                            <a href="mailto:{{ $tenant->contact_email }}" class="text-orange-600 hover:text-orange-700 font-medium">
                                {{ $tenant->contact_email }}
                            </a>
                        </dd>
                    </div>
                    @endif

                    @if($tenant->contact_phone)
                    <div>
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Contact Phone</dt>
                        <dd class="text-xs text-slate-800">
                            <a href="tel:{{ $tenant->contact_phone }}" class="text-orange-600 hover:text-orange-700 font-medium">
                                {{ $tenant->contact_phone }}
                            </a>
                        </dd>
                    </div>
                    @endif

                    @if($tenant->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Internal Notes</dt>
                        <dd class="text-xs text-slate-700 bg-slate-50/80 p-3 rounded-xl border border-slate-200/70">{{ $tenant->notes }}</dd>
                    </div>
                    @endif
                </dl>
            </div>

            @if(isset($otherTenants) && $otherTenants->count() > 0)
            <!-- Multi-Tenant Owner Overview Card (Clean Solid Slate Styling) -->
            <div class="bg-slate-50/90 border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-xs">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-9 h-9 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-xl flex items-center justify-center font-bold text-sm">
                        <i class="fas fa-cubes"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Multi-Tenant Network (Owner: {{ $tenant->owner?->email ?? $tenant->contact_email }})</h3>
                        <p class="text-xs text-slate-500">This user account manages {{ $otherTenants->count() + 1 }} isolated tenant systems.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($otherTenants as $other)
                        <a href="{{ route('super-admin.tenants.show', $other->id) }}" class="flex items-center justify-between p-3.5 bg-white border border-slate-200/80 hover:border-orange-300 rounded-xl shadow-xs transition group">
                            <div>
                                <span class="font-bold text-sm text-slate-900 group-hover:text-orange-600 font-mono block">{{ $other->id }}</span>
                                <span class="text-xs text-slate-500 font-mono">{{ $other->domains->first()?->domain ?? 'No Domain' }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200 capitalize">{{ $other->plan ?? 'Basic' }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Resource Limits Card -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-slate-100">
                    <div class="w-10 h-10 bg-purple-50 text-purple-600 border border-purple-200 rounded-xl flex items-center justify-center shrink-0">
                        <i class="fas fa-sliders text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Resource Quotas &amp; Limits</h2>
                        <p class="text-xs text-slate-500">Plan-allocated hardware and entity limits</p>
                    </div>
                </div>
                
                @php
                    $resourceLimits = $resourceLimits ?? [];
                @endphp
                <dl class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    @foreach([
                        'user_limit' => ['User Accounts', 'fas fa-users', 'blue'],
                        'product_limit' => ['Catalog Items', 'fas fa-box', 'emerald'],
                        'outlet_limit' => ['Warehouses / Outlets', 'fas fa-warehouse', 'orange'],
                        'order_limit' => ['Monthly Orders Limit', 'fas fa-shopping-cart', 'purple'],
                        'storage_limit' => ['Storage Quota (MB)', 'fas fa-hdd', 'slate'],
                    ] as $key => $data)
                        <div class="bg-slate-50/80 border border-slate-200/70 rounded-xl p-4 flex flex-col justify-between">
                            <div class="flex items-center space-x-2 mb-2">
                                <i class="{{ $data[1] }} text-{{ $data[2] === 'emerald' ? 'emerald-600' : ($data[2] === 'orange' ? 'orange-600' : ($data[2] === 'purple' ? 'purple-600' : ($data[2] === 'blue' ? 'blue-600' : 'slate-600'))) }} text-sm"></i>
                                <dt class="text-xs font-semibold text-slate-600">{{ $data[0] }}</dt>
                            </div>
                            <dd class="text-xl font-bold font-mono text-slate-900">
                                @if(isset($resourceLimits[$key]) && $resourceLimits[$key] !== null && $resourceLimits[$key] !== '')
                                    {{ number_format((int) $resourceLimits[$key]) }}
                                @else
                                    <span class="text-xs font-sans font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">Unlimited</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>

        <!-- Right Column (Span 1): Real-time Usage Telemetry -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs sticky top-6 space-y-6">
                <div class="flex items-center space-x-3 pb-4 border-b border-slate-100">
                    <div class="w-10 h-10 bg-emerald-50 text-emerald-600 border border-emerald-200 rounded-xl flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-pie text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Usage Telemetry</h2>
                        <p class="text-xs text-slate-500">Live entity counts &amp; limit meters</p>
                    </div>
                </div>
                
                <dl class="space-y-4">
                    @php
                        $usageStats = $usageStats ?? [];
                        $resourceLimits = $resourceLimits ?? [];
                    @endphp
                    @foreach([
                        ['key' => 'users', 'label' => 'Users', 'icon' => 'fas fa-users', 'color' => 'blue', 'barColor' => 'bg-blue-600'],
                        ['key' => 'products', 'label' => 'Products', 'icon' => 'fas fa-box', 'color' => 'emerald', 'barColor' => 'bg-emerald-600'],
                        ['key' => 'customers', 'label' => 'Customers', 'icon' => 'fas fa-user-friends', 'color' => 'purple', 'barColor' => 'bg-purple-600'],
                        ['key' => 'warehouses', 'label' => 'Warehouses', 'icon' => 'fas fa-warehouse', 'color' => 'orange', 'barColor' => 'bg-orange-600'],
                        ['key' => 'employees', 'label' => 'Employees', 'icon' => 'fas fa-user-tie', 'color' => 'indigo', 'barColor' => 'bg-indigo-600'],
                        ['key' => 'categories', 'label' => 'Categories', 'icon' => 'fas fa-tags', 'color' => 'slate', 'barColor' => 'bg-slate-600'],
                        ['key' => 'suppliers', 'label' => 'Suppliers', 'icon' => 'fas fa-truck', 'color' => 'sky', 'barColor' => 'bg-sky-600'],
                        ['key' => 'coupons', 'label' => 'Active Coupons', 'icon' => 'fas fa-ticket-alt', 'color' => 'amber', 'barColor' => 'bg-amber-500'],
                    ] as $stat)
                        @php
                            $value = isset($usageStats[$stat['key']]) ? (int) $usageStats[$stat['key']] : 0;
                            $limitKeyMap = [
                                'users' => 'user_limit',
                                'products' => 'product_limit',
                                'customers' => 'customer_limit',
                                'warehouses' => 'warehouse_limit',
                            ];
                            $limitKey = $limitKeyMap[$stat['key']] ?? null;
                            $limit = null;
                            if ($stat['key'] === 'warehouses') {
                                $warehouseLimit = $resourceLimits['warehouse_limit'] ?? $resourceLimits['outlet_limit'] ?? null;
                                $limit = ($warehouseLimit !== null && $warehouseLimit !== '') ? (int) $warehouseLimit : null;
                            } else {
                                $limit = ($limitKey && isset($resourceLimits[$limitKey]) && $resourceLimits[$limitKey] !== null && $resourceLimits[$limitKey] !== '')
                                    ? (int) $resourceLimits[$limitKey]
                                    : null;
                            }
                            $percentage = ($limit && $limit > 0) ? round(($value / $limit) * 100, 1) : null;
                        @endphp
                        <div class="border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                            <div class="flex items-center justify-between mb-1">
                                <dt class="text-xs font-semibold text-slate-600 flex items-center">
                                    <i class="{{ $stat['icon'] }} text-slate-400 mr-2 text-xs"></i>
                                    <span>{{ $stat['label'] }}</span>
                                </dt>
                                <dd class="text-sm font-bold font-mono text-slate-900">{{ number_format($value) }}</dd>
                            </div>
                            @if($percentage !== null)
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden mt-1.5">
                                    <div class="{{ $stat['barColor'] }} h-1.5 rounded-full transition-all duration-300" style="width: {{ min($percentage, 100) }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-slate-500 mt-1">
                                    <span>{{ $percentage }}% of quota</span>
                                    <span>{{ number_format($value) }} / {{ number_format($limit) }}</span>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <!-- Financial Summary in Sidebar -->
                    <div class="pt-4 border-t border-slate-200/90 space-y-3">
                        <div class="p-3.5 bg-slate-50/80 border border-slate-200/70 rounded-xl">
                            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Total Sales Revenue</div>
                            <div class="text-xl font-bold font-mono text-emerald-700">
                                {{ number_format($usageStats['total_revenue'] ?? 0, 2) }} <span class="text-xs font-sans text-slate-600">BDT</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">
                                {{ number_format($usageStats['monthly_revenue'] ?? 0, 2) }} BDT this month
                            </div>
                        </div>

                        <div class="p-3.5 bg-slate-50/80 border border-slate-200/70 rounded-xl">
                            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Order Volume</div>
                            <div class="text-lg font-bold font-mono text-slate-900">
                                {{ number_format($usageStats['total_orders'] ?? 0) }} <span class="text-xs font-sans text-slate-500">total</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">
                                {{ number_format($usageStats['monthly_orders'] ?? 0) }} orders this month
                            </div>
                        </div>
                    </div>

                    @if($usageStats['last_activity'] ?? null)
                    <div class="pt-2 text-center text-[11px] text-slate-400">
                        <i class="far fa-clock mr-1"></i>Last recorded activity: {{ \Carbon\Carbon::parse($usageStats['last_activity'])->diffForHumans() }}
                    </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>

    <!-- Revenue Trend Chart Card -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex items-center space-x-3 pb-4 border-b border-slate-100">
            <div class="w-10 h-10 bg-emerald-50 text-emerald-600 border border-emerald-200 rounded-xl flex items-center justify-center shrink-0">
                <i class="fas fa-chart-line text-sm"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-900">Revenue Trend (Last 6 Months)</h2>
                <p class="text-xs text-slate-500">Historical monthly financial performance from completed sales</p>
            </div>
        </div>
        
        @if(isset($revenueTrend) && is_array($revenueTrend) && count($revenueTrend) > 0)
        <div class="space-y-3.5">
            @php
                $revenueValues = array_column($revenueTrend, 'revenue');
                $maxRevenue = !empty($revenueValues) ? max($revenueValues) : 1;
                $hasRevenue = $maxRevenue > 0;
            @endphp
            @foreach($revenueTrend as $monthData)
                @php
                    $percentage = $hasRevenue ? ($monthData['revenue'] / $maxRevenue) * 100 : 0;
                @endphp
                <div>
                    <div class="flex items-center justify-between mb-1.5 text-xs">
                        <span class="font-semibold text-slate-700">{{ $monthData['month'] }}</span>
                        <div class="flex items-center space-x-2">
                            <span class="text-slate-500">({{ $monthData['orders'] }} orders)</span>
                            <span class="font-bold font-mono text-slate-900">{{ number_format($monthData['revenue'], 2) }} BDT</span>
                        </div>
                    </div>
                    @if($hasRevenue)
                    <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                        <div class="bg-emerald-500 hover:bg-emerald-600 h-3 rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                    </div>
                    @endif
                </div>
            @endforeach
            @if(!$hasRevenue)
                <div class="text-center py-6 text-xs text-slate-400">
                    <i class="fas fa-info-circle mr-1"></i>No recorded sales orders found for the past 6 months.
                </div>
            @endif
        </div>
        @else
        <div class="text-center py-8 text-xs text-slate-400">
            <i class="fas fa-chart-line text-slate-300 text-3xl mb-2 block"></i>
            <p>Revenue trend metrics will populate automatically when sales transactions are processed.</p>
        </div>
        @endif
    </div>

    <!-- Recent Sales Orders Card -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex items-center space-x-3 pb-4 border-b border-slate-100">
            <div class="w-10 h-10 bg-indigo-50 text-indigo-600 border border-indigo-200 rounded-xl flex items-center justify-center shrink-0">
                <i class="fas fa-receipt text-sm"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-900">Recent Sales Orders</h2>
                <p class="text-xs text-slate-500">Latest 10 sales orders recorded across tenant database</p>
            </div>
        </div>
        
        @if(isset($recentOrders) && is_array($recentOrders) && count($recentOrders) > 0)
        <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold text-[10px]">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left">Order #</th>
                        <th scope="col" class="px-4 py-3 text-left">Customer</th>
                        <th scope="col" class="px-4 py-3 text-left">Date</th>
                        <th scope="col" class="px-4 py-3 text-left">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100 font-medium text-slate-700">
                    @foreach($recentOrders as $order)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="px-4 py-3 font-mono font-bold text-slate-900">
                            #{{ $order['order_number'] ?? $order['id'] ?? 'N/A' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $order['customer_name'] ?? 'Walk-in Customer' }}
                        </td>
                        <td class="px-4 py-3 text-slate-500">
                            @php
                                $orderDate = $order['order_date'] ?? $order['created_at'] ?? null;
                            @endphp
                            @if($orderDate)
                                {{ \Carbon\Carbon::parse($orderDate)->format('M d, Y H:i') }}
                            @else
                                N/A
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $orderStatus = strtolower($order['status'] ?? 'pending');
                                $statusBadgeClass = match($orderStatus) {
                                    'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'processing' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border capitalize {{ $statusBadgeClass }}">
                                {{ ucfirst($order['status'] ?? 'Pending') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                            {{ number_format($order['total_amount'] ?? 0, 2) }} <span class="text-slate-400 font-sans font-normal text-[11px]">BDT</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="text-center py-8 text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
            <i class="fas fa-shopping-cart text-slate-300 text-3xl mb-2 block"></i>
            <p>No recent orders found in tenant database.</p>
        </div>
        @endif
    </div>

    <!-- Danger Zone: Permanent Tenant Deletion -->
    <div class="bg-rose-50/60 border border-rose-200 rounded-2xl p-5 sm:p-6 shadow-xs">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center space-x-3.5">
                <div class="w-10 h-10 bg-rose-100 text-rose-700 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fas fa-triangle-exclamation text-sm"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-rose-950">Danger Zone &mdash; Permanent Tenant Deletion</h3>
                    <p class="text-xs text-rose-800">Permanently delete tenant <span class="font-mono font-bold">{{ $tenant->id }}</span> and drop its isolated database instance.</p>
                </div>
            </div>
            <button type="button" @click="showDeleteModal = true"
                    class="inline-flex items-center space-x-2 px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold transition shadow-xs cursor-pointer">
                <i class="fas fa-trash-alt text-xs"></i>
                <span>Delete Tenant Permanently</span>
            </button>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div x-show="showDeleteModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4 border border-slate-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3 text-rose-600">
                    <div class="w-10 h-10 bg-rose-100 rounded-xl flex items-center justify-center shrink-0">
                        <i class="fas fa-triangle-exclamation text-lg"></i>
                    </div>
                    <div>
                        <h4 class="text-base font-bold text-slate-900">Delete Tenant Permanently?</h4>
                        <p class="text-xs text-slate-500">Tenant ID: <span class="font-mono font-bold text-slate-800">{{ $tenant->id }}</span></p>
                    </div>
                </div>
                <button type="button" @click="showDeleteModal = false; confirmText = ''" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 text-xs text-rose-800 space-y-1.5 leading-relaxed">
                <p class="font-bold flex items-center gap-1">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Irreversible Destructive Action</span>
                </p>
                <p>This action will terminate all active database connections and permanently drop database <code class="font-mono bg-rose-100 px-1 py-0.5 rounded text-rose-900 font-bold">tenant_{{ $tenant->id }}</code> along with all users, products, sales, and documents.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Type <span class="font-mono font-bold text-rose-600 select-all">{{ $tenant->id }}</span> to confirm deletion:
                </label>
                <input type="text" x-model="confirmText" placeholder="Type tenant ID here"
                       class="w-full rounded-xl border border-slate-300 shadow-xs focus:border-rose-500 focus:ring-rose-500 text-xs font-mono px-3 py-2 bg-white">
            </div>

            <div class="flex justify-end space-x-2.5 pt-2">
                <button type="button" @click="showDeleteModal = false; confirmText = ''"
                        class="px-4 py-2 bg-slate-100 text-slate-700 rounded-lg text-xs font-semibold hover:bg-slate-200 transition cursor-pointer">
                    Cancel
                </button>
                <form action="{{ route('super-admin.tenants.destroy', $tenant->id) }}" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" :disabled="confirmText !== '{{ $tenant->id }}'"
                            :class="confirmText === '{{ $tenant->id }}' ? 'bg-rose-600 hover:bg-rose-700 text-white cursor-pointer shadow-xs' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                            class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center space-x-1.5">
                        <i class="fas fa-trash-alt text-xs"></i>
                        <span>Confirm Permanent Delete</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Change Subscription Plan Modal -->
    <div x-show="showPlanModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-5 border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center space-x-3 text-purple-700">
                    <div class="w-10 h-10 bg-purple-50 border border-purple-200 rounded-xl flex items-center justify-center shrink-0">
                        <i class="fas fa-layer-group text-sm"></i>
                    </div>
                    <div>
                        <h4 class="text-base font-bold text-slate-900">Change Subscription Plan</h4>
                        <p class="text-xs text-slate-500">Tenant: <span class="font-mono font-bold text-slate-800">{{ $tenant->id }}</span> | Current: <span class="uppercase font-bold text-purple-700">{{ $tenant->plan ?? 'None' }}</span></p>
                    </div>
                </div>
                <button type="button" @click="showPlanModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form action="{{ route('super-admin.tenants.change-plan', $tenant->id) }}" method="POST" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label for="modal_plan_slug" class="block font-bold text-slate-700 mb-1.5">
                        Select Target Plan <span class="text-rose-500">*</span>
                    </label>
                    <select name="plan_slug" id="modal_plan_slug" required
                            class="w-full rounded-xl border border-slate-300 shadow-xs focus:border-purple-500 focus:ring-purple-500 text-xs py-2.5 px-3 bg-white">
                        @if(isset($allPlans) && count($allPlans) > 0)
                            @foreach($allPlans as $planItem)
                                <option value="{{ $planItem->slug }}" {{ $tenant->plan === $planItem->slug ? 'selected' : '' }}>
                                    {{ $planItem->name }} ({{ number_format($planItem->price, 2) }} BDT / {{ $planItem->billing_period }})
                                </option>
                            @endforeach
                        @else
                            <option value="basic" {{ $tenant->plan === 'basic' ? 'selected' : '' }}>Basic Plan</option>
                            <option value="pro" {{ $tenant->plan === 'pro' ? 'selected' : '' }}>Pro Plan</option>
                            <option value="enterprise" {{ $tenant->plan === 'enterprise' ? 'selected' : '' }}>Enterprise Plan</option>
                        @endif
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Billing Period</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50 transition">
                            <input type="radio" name="billing_period" value="monthly" checked class="text-purple-600 focus:ring-purple-500">
                            <span class="ml-2 text-xs text-slate-900 font-semibold">Monthly Billing</span>
                        </label>
                        <label class="flex items-center p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50 transition">
                            <input type="radio" name="billing_period" value="yearly" class="text-purple-600 focus:ring-purple-500">
                            <span class="ml-2 text-xs text-slate-900 font-semibold">Yearly Billing</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center p-3 bg-slate-50 rounded-xl border border-slate-200">
                    <input type="checkbox" name="generate_invoice" id="modal_generate_invoice" value="1" checked
                           class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-slate-300 rounded">
                    <label for="modal_generate_invoice" class="ml-2 text-xs font-medium text-slate-800 cursor-pointer">
                        Automatically generate billing invoice for payment tracking
                    </label>
                </div>

                <div>
                    <label for="modal_notes" class="block font-bold text-slate-700 mb-1">Change Reason / Notes (optional)</label>
                    <textarea name="notes" id="modal_notes" rows="2" placeholder="e.g. Plan upgrade requested by tenant admin"
                              class="w-full rounded-xl border border-slate-300 shadow-xs focus:border-purple-500 focus:ring-purple-500 text-xs px-3 py-2 bg-white"></textarea>
                </div>

                <div class="flex justify-end space-x-2.5 pt-3 border-t border-slate-100">
                    <button type="button" @click="showPlanModal = false"
                            class="px-4 py-2 bg-slate-100 text-slate-700 rounded-lg text-xs font-semibold hover:bg-slate-200 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-bold transition shadow-xs flex items-center space-x-1.5 cursor-pointer">
                        <i class="fas fa-check-circle text-xs"></i>
                        <span>Confirm Plan Change</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 1-Click Migration Modal (Root Scoped) -->
    <div x-show="showStorageModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-xl overflow-hidden border border-slate-200 text-left">
            <form action="{{ route('super-admin.tenants.storage.migrate', $tenant->id) }}" method="POST" @submit="isMigrating = true">
                @csrf
                <!-- Clean Solid Dark Slate Header -->
                <div class="bg-slate-900 px-6 py-4 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-lg bg-orange-500/20 text-orange-400 flex items-center justify-center">
                            <i class="fas fa-arrows-rotate text-sm"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm">1-Click Central Storage Migration</h3>
                            <p class="text-[11px] text-slate-300">Tenant: <span class="font-mono text-orange-400">{{ $tenant->id }}</span></p>
                        </div>
                    </div>
                    <button type="button" @click="showStorageModal = false" class="text-slate-400 hover:text-white cursor-pointer transition">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-6 space-y-4 text-xs">
                    <div class="bg-orange-50 border border-orange-200 rounded-xl p-3.5 text-orange-950 leading-relaxed">
                        <i class="fas fa-info-circle mr-1 text-[#F97316]"></i> Files are streamed chunk-by-chunk with SHA-256 integrity verification. Dual-read fallback ensures end-users experience zero broken links during migration.
                    </div>

                    <div>
                        <label class="block font-bold text-slate-800 mb-1.5">Select Target Central Destination</label>
                        <select name="target_destination_id" x-model="targetDestinationId" required class="w-full rounded-xl border border-slate-300 text-xs py-2.5 px-3 focus:ring-[#F97316] focus:border-[#F97316] bg-white">
                            @if(isset($activeStorageDestinations) && count($activeStorageDestinations) > 0)
                                @foreach($activeStorageDestinations as $dest)
                                    <option value="{{ $dest->id }}" {{ ($currentDestination && $currentDestination->id === $dest->id) ? 'selected' : '' }}>
                                        {{ $dest->name }} ({{ strtoupper($dest->driver) }} • {{ $dest->root_path ?: 'Local NVMe' }})
                                    </option>
                                @endforeach
                            @else
                                <option value="local">Local Server Storage (Default NVMe)</option>
                            @endif
                        </select>
                        <div class="mt-2 text-[11px] text-slate-500 flex items-center justify-between">
                            <span>Zero credential typing required. Reuses Central Destinations.</span>
                            <a href="{{ route('super-admin.backups.index') }}" target="_blank" class="text-[#F97316] hover:text-[#EA580C] font-semibold inline-flex items-center gap-1">
                                <span>Manage Destinations</span> <i class="fas fa-arrow-up-right-from-square text-[9px]"></i>
                            </a>
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-2 border-t border-slate-100">
                        <label class="flex items-start space-x-2.5 text-slate-700 cursor-pointer">
                            <input type="checkbox" name="delete_source" value="1" x-model="deleteSource" class="mt-0.5 rounded border-slate-300 text-[#F97316] focus:ring-[#F97316]">
                            <span>Delete source files after verified transfer (Frees up server disk space)</span>
                        </label>
                        <label class="flex items-start space-x-2.5 text-slate-700 cursor-pointer">
                            <input type="checkbox" name="verify_only" value="1" x-model="verifyOnly" class="mt-0.5 rounded border-slate-300 text-[#F97316] focus:ring-[#F97316]">
                            <span>Dry-run / Verify only (Validates checksums without switching active destination)</span>
                        </label>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-3.5 border-t border-slate-200 flex items-center justify-end space-x-2.5">
                    <button type="button" @click="showStorageModal = false" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" :disabled="isMigrating" class="px-5 py-2 rounded-lg text-xs font-bold text-white bg-[#F97316] hover:bg-[#EA580C] transition shadow-xs cursor-pointer flex items-center space-x-2">
                        <template x-if="!isMigrating">
                            <span class="flex items-center space-x-1.5">
                                <i class="fas fa-play text-[10px]"></i>
                                <span>Execute Migration</span>
                            </span>
                        </template>
                        <template x-if="isMigrating">
                            <span class="flex items-center space-x-1.5">
                                <i class="fas fa-spinner fa-spin"></i>
                                <span>Streaming &amp; Verifying...</span>
                            </span>
                        </template>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Assign Destination Modal (Root Scoped) -->
    <div x-show="showAssignModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-xl overflow-hidden border border-slate-200 text-left">
            <form action="{{ route('super-admin.tenants.storage.update', $tenant->id) }}" method="POST">
                @csrf
                <div class="bg-slate-900 px-6 py-4 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-lg bg-white/10 text-slate-200 flex items-center justify-center">
                            <i class="fas fa-link text-sm"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm">Assign Central Storage Destination</h3>
                            <p class="text-[11px] text-slate-300">Tenant: <span class="font-mono text-sky-400">{{ $tenant->id }}</span></p>
                        </div>
                    </div>
                    <button type="button" @click="showAssignModal = false" class="text-slate-400 hover:text-white cursor-pointer transition">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-6 space-y-4 text-xs">
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-slate-700 leading-relaxed">
                        <i class="fas fa-info-circle mr-1 text-slate-600"></i> Directly bind this tenant to an active Central Storage Destination without running a file transfer. Best for new stores or point-in-time assignments.
                    </div>

                    <div>
                        <label class="block font-bold text-slate-800 mb-1.5">Select Central Storage Destination</label>
                        <select name="storage_destination_id" required class="w-full rounded-xl border border-slate-300 text-xs py-2.5 px-3 focus:ring-slate-500 focus:border-slate-500 bg-white">
                            @if(isset($activeStorageDestinations) && count($activeStorageDestinations) > 0)
                                @foreach($activeStorageDestinations as $dest)
                                    <option value="{{ $dest->id }}" {{ ($currentDestination && $currentDestination->id === $dest->id) ? 'selected' : '' }}>
                                        {{ $dest->name }} ({{ strtoupper($dest->driver) }} • {{ $dest->root_path ?: 'Local NVMe' }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-3.5 border-t border-slate-200 flex items-center justify-end space-x-2.5">
                    <button type="button" @click="showAssignModal = false" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-lg text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition shadow-xs cursor-pointer flex items-center space-x-1.5">
                        <i class="fas fa-check-circle text-[10px]"></i>
                        <span>Confirm Assignment</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
