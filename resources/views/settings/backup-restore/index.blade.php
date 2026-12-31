@extends('layouts.app')

@section('title', 'Disaster Recovery & Data Backup')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 bg-slate-900 text-white rounded-xl flex items-center justify-center border border-slate-800 shadow-2xs font-bold text-lg">
                <i class="fas fa-shield-heart text-orange-500"></i>
            </div>
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Disaster Recovery &amp; System Backup</h1>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-3xs font-bold uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-200">
                        Active Health
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Automated snapshots, 1-click Google Drive sync, remote cloud storage (S3/R2/FTP), and safe one-click tenant restoration</p>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('settings.index') }}" class="inline-flex items-center px-3.5 py-2 border border-slate-200 rounded-xl shadow-2xs text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition-colors">
                <i class="fas fa-arrow-left mr-1.5 text-slate-400"></i> Back to Settings
            </a>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if(session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex items-center justify-between shadow-2xs" role="alert">
            <div class="flex items-center gap-3">
                <i class="fas fa-circle-check text-emerald-600 text-base"></i>
                <div>
                    <p class="text-xs font-bold text-emerald-950">Action Completed Successfully</p>
                    <p class="text-2xs text-emerald-800 mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" onclick="this.closest('[role=alert]').remove()" class="text-emerald-600 hover:text-emerald-900 p-1">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 flex items-center justify-between shadow-2xs" role="alert">
            <div class="flex items-center gap-3">
                <i class="fas fa-triangle-exclamation text-rose-600 text-base"></i>
                <div>
                    <p class="text-xs font-bold text-rose-950">System Operation Alert</p>
                    <p class="text-2xs text-rose-800 mt-0.5">{{ session('error') ?? $errors->first() }}</p>
                </div>
            </div>
            <button type="button" onclick="this.closest('[role=alert]').remove()" class="text-rose-600 hover:text-rose-900 p-1">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    @endif

    <!-- System Diagnostics & Storage Footprint KPIs -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Database Engine & Size -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Database Footprint</p>
                    <p class="text-xl font-bold text-slate-900 font-mono">{{ $diagnostics['db_size'] ?? '—' }}</p>
                </div>
                <div class="w-10 h-10 bg-slate-100 text-slate-700 rounded-xl border border-slate-200 flex items-center justify-center">
                    <i class="fas fa-database text-sm"></i>
                </div>
            </div>
            <div class="mt-2.5 pt-2.5 border-t border-slate-100 text-2xs text-slate-500 flex items-center justify-between">
                <span>Engine: <strong>{{ $diagnostics['db_driver'] ?? 'SQL' }}</strong></span>
                <span>{{ $diagnostics['total_tables'] ?? 0 }} Tables</span>
            </div>
        </div>

        <!-- Total Records Count -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Total System Records</p>
                    <p class="text-xl font-bold text-slate-900 font-mono">{{ number_format($diagnostics['total_records'] ?? 0) }}</p>
                </div>
                <div class="w-10 h-10 bg-blue-50 text-blue-700 rounded-xl border border-blue-100 flex items-center justify-center">
                    <i class="fas fa-layer-group text-sm"></i>
                </div>
            </div>
            <div class="mt-2.5 pt-2.5 border-t border-slate-100 text-2xs text-slate-500">
                <span>Across orders, ledger, &amp; inventory</span>
            </div>
        </div>

        <!-- Remote Cloud Storage Status -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Remote Cloud Sync</p>
                    <p class="text-sm font-bold text-slate-900 mt-1 uppercase font-mono truncate max-w-[160px]">
                        @if(($remoteConfig['provider'] ?? '') === 'gdrive')
                            Google Drive
                        @else
                            {{ str_replace('_', ' / ', $remoteConfig['provider'] ?? 'local') }}
                        @endif
                    </p>
                </div>
                <div class="w-10 h-10 bg-purple-50 text-purple-700 rounded-xl border border-purple-100 flex items-center justify-center">
                    @if(($remoteConfig['provider'] ?? '') === 'gdrive')
                        <i class="fab fa-google-drive text-sm text-amber-600"></i>
                    @else
                        <i class="fas fa-cloud-arrow-up text-sm"></i>
                    @endif
                </div>
            </div>
            <div class="mt-2.5 pt-2.5 border-t border-slate-100 text-2xs text-slate-500 flex items-center justify-between">
                <span>Schedule: <strong class="capitalize">{{ $remoteConfig['auto_schedule'] ?? 'Disabled' }}</strong></span>
                <span class="text-purple-700 font-semibold">{{ $remoteConfig['retention_days'] ?? 14 }}d Retention</span>
            </div>
        </div>

        <!-- Pre-Restore Safety Status -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Safety Rollback Guard</p>
                    <p class="text-sm font-bold text-emerald-700 mt-1 flex items-center gap-1.5">
                        <i class="fas fa-lock text-xs"></i> Pre-Snapshot Active
                    </p>
                </div>
                <div class="w-10 h-10 bg-emerald-50 text-emerald-700 rounded-xl border border-emerald-100 flex items-center justify-center">
                    <i class="fas fa-clock-rotate-left text-sm"></i>
                </div>
            </div>
            <div class="mt-2.5 pt-2.5 border-t border-slate-100 text-2xs text-slate-500 truncate">
                @if(!empty($diagnostics['latest_snapshot']))
                    <span>Last: {{ $diagnostics['latest_snapshot']['date'] }}</span>
                @else
                    <span>Auto-created before restore</span>
                @endif
            </div>
        </div>
    </div>

    <!-- 3-Tier Enterprise Direct Downloads & Cloud Push Bar -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-cloud-arrow-down text-orange-600"></i>
                    Export &amp; Disaster Recovery Snapshots
                </h2>
                <p class="text-2xs text-slate-500 mt-0.5">Select download tier or push directly to remote cloud storage</p>
            </div>
            <div class="flex items-center gap-2">
                @if(($remoteConfig['provider'] ?? 'local') !== 'local')
                <form action="{{ route('settings.backup-restore.sync-remote') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-purple-700 hover:bg-purple-800 text-white text-xs font-bold rounded-lg shadow-2xs transition-colors">
                        @if(($remoteConfig['provider'] ?? '') === 'gdrive')
                            <i class="fab fa-google-drive"></i> Sync Backup to Google Drive Now
                        @else
                            <i class="fas fa-cloud-arrow-up"></i> Sync Full Backup to Cloud Now
                        @endif
                    </button>
                </form>
                @endif
                <span class="text-2xs font-semibold text-slate-600 font-mono bg-slate-100 px-2.5 py-1 rounded-md border border-slate-200">
                    Tenant: {{ $diagnostics['tenant_id'] }}
                </span>
            </div>
        </div>
        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Full Disaster Recovery Archive (ZIP) -->
            <div class="rounded-xl border-2 border-orange-200 bg-orange-50/30 p-4 flex flex-col justify-between hover:border-orange-300 transition-all">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase bg-orange-600 text-white">
                            Recommended
                        </span>
                        <i class="fas fa-file-zipper text-orange-600 text-lg"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Full Disaster Recovery Bundle</h3>
                    <p class="text-2xs text-slate-600 mt-1 leading-relaxed">
                        Complete compressed <strong>.ZIP</strong> archive containing full database table snapshots, SHA256 checksum manifest, and all uploaded media/images.
                    </p>
                    <ul class="text-3xs text-slate-500 mt-3 space-y-1">
                        <li><i class="fas fa-check text-emerald-600 mr-1"></i> Database tables (JSON dump)</li>
                        <li><i class="fas fa-check text-emerald-600 mr-1"></i> All public media &amp; attachments</li>
                        <li><i class="fas fa-check text-emerald-600 mr-1"></i> Off-site VPS migration ready</li>
                    </ul>
                </div>
                <div class="mt-4 pt-3 border-t border-orange-100">
                    <a href="{{ route('settings.backup-restore.download.full') }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-lg shadow-2xs transition-colors">
                        <i class="fas fa-download"></i> Download Full Bundle (.zip)
                    </a>
                </div>
            </div>

            <!-- Database Snapshot Only (JSON) -->
            <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-col justify-between hover:border-slate-300 transition-all">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase bg-blue-50 text-blue-800 border border-blue-200">
                            Fast Operational
                        </span>
                        <i class="fas fa-file-code text-blue-600 text-lg"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Database Snapshot Only</h3>
                    <p class="text-2xs text-slate-600 mt-1 leading-relaxed">
                        Standard <strong>.JSON</strong> database export containing tables, orders, ledger, settings, and users in strict dependency order.
                    </p>
                    <ul class="text-3xs text-slate-500 mt-3 space-y-1">
                        <li><i class="fas fa-check text-blue-600 mr-1"></i> Fast download footprint</li>
                        <li><i class="fas fa-check text-blue-600 mr-1"></i> Full database schema records</li>
                        <li><i class="fas fa-minus text-slate-400 mr-1"></i> Excludes media image files</li>
                    </ul>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100">
                    <a href="{{ route('settings.backup-restore.download.database') }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-lg shadow-2xs transition-colors">
                        <i class="fas fa-database"></i> Download Database (.json)
                    </a>
                </div>
            </div>

            <!-- Media & Assets Only (ZIP) -->
            <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-col justify-between hover:border-slate-300 transition-all">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase bg-purple-50 text-purple-800 border border-purple-200">
                            Storage Only
                        </span>
                        <i class="fas fa-images text-purple-600 text-lg"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Media &amp; Storage Archive</h3>
                    <p class="text-2xs text-slate-600 mt-1 leading-relaxed">
                        Standalone <strong>.ZIP</strong> package of all uploaded product photos, company logos, digital signatures, and invoice documents.
                    </p>
                    <ul class="text-3xs text-slate-500 mt-3 space-y-1">
                        <li><i class="fas fa-check text-purple-600 mr-1"></i> All public directory assets</li>
                        <li><i class="fas fa-check text-purple-600 mr-1"></i> Preserves directory structure</li>
                        <li><i class="fas fa-minus text-slate-400 mr-1"></i> Excludes database rows</li>
                    </ul>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100">
                    <a href="{{ route('settings.backup-restore.download.media') }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold rounded-lg border border-slate-200 transition-colors">
                        <i class="fas fa-images"></i> Download Media (.zip)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Remote Cloud Storage Integration & 1-Click Google Drive Sync -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-cloud text-indigo-600"></i>
                    Remote Cloud Storage &amp; Off-Site Replication
                </h2>
                <p class="text-2xs text-slate-500 mt-0.5">Connect Cloudflare R2, Amazon S3, FTP, or SFTP</p>
            </div>
            <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase bg-indigo-50 text-indigo-800 border border-indigo-200">
                Off-Site Redundancy
            </span>
        </div>
        <div class="p-5">
            <form id="remote-config-form" action="{{ route('settings.backup-restore.remote-config') }}" method="POST" class="space-y-5">
                @csrf
                <!-- Provider Selector -->
                <div>
                    <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-2">Select Storage Destination</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="provider" value="local" class="peer sr-only provider-radio" {{ in_array(($remoteConfig['provider'] ?? 'local'), ['local', 'gdrive']) ? 'checked' : '' }}>
                            <div class="p-3 rounded-xl border border-slate-200 text-center peer-checked:border-orange-500 peer-checked:bg-orange-50/40 transition-all">
                                <i class="fas fa-server text-slate-600 mb-1.5 block text-sm"></i>
                                <span class="text-xs font-bold text-slate-800 block">Local Server</span>
                                <span class="text-3xs text-slate-400">On-Premises</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="provider" value="s3_r2" class="peer sr-only provider-radio" {{ ($remoteConfig['provider'] ?? '') === 's3_r2' ? 'checked' : '' }}>
                            <div class="p-3 rounded-xl border border-slate-200 text-center peer-checked:border-orange-500 peer-checked:bg-orange-50/40 transition-all">
                                <i class="fas fa-cloud text-orange-600 mb-1.5 block text-sm"></i>
                                <span class="text-xs font-bold text-slate-800 block">S3 / R2 Cloud</span>
                                <span class="text-3xs text-slate-400">Cloudflare / AWS</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="provider" value="ftp" class="peer sr-only provider-radio" {{ ($remoteConfig['provider'] ?? '') === 'ftp' ? 'checked' : '' }}>
                            <div class="p-3 rounded-xl border border-slate-200 text-center peer-checked:border-orange-500 peer-checked:bg-orange-50/40 transition-all">
                                <i class="fas fa-network-wired text-blue-600 mb-1.5 block text-sm"></i>
                                <span class="text-xs font-bold text-slate-800 block">FTP / FTPS</span>
                                <span class="text-3xs text-slate-400">Storage VPS / cPanel</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="provider" value="sftp" class="peer sr-only provider-radio" {{ ($remoteConfig['provider'] ?? '') === 'sftp' ? 'checked' : '' }}>
                            <div class="p-3 rounded-xl border border-slate-200 text-center peer-checked:border-orange-500 peer-checked:bg-orange-50/40 transition-all">
                                <i class="fas fa-terminal text-emerald-600 mb-1.5 block text-sm"></i>
                                <span class="text-xs font-bold text-slate-800 block">SFTP (SSH)</span>
                                <span class="text-3xs text-slate-400">Encrypted VPS</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Google Drive Integration Section -->
                <div id="section_gdrive" class="provider-fields space-y-4 pt-2 border-t border-slate-100 hidden">
                    @if(!empty($remoteConfig['gdrive_is_connected']))
                        <!-- Connected State -->
                        <div class="p-4 rounded-xl bg-emerald-50/80 border border-emerald-200 flex items-center justify-between flex-wrap gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-white rounded-xl border border-emerald-200 flex items-center justify-center text-amber-600 text-lg shadow-2xs">
                                    <i class="fab fa-google-drive"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="text-xs font-bold text-emerald-950">Google Drive Connected</p>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase bg-emerald-600 text-white">Active Sync</span>
                                    </div>
                                    <p class="text-2xs text-emerald-800 mt-0.5">
                                        @if(!empty($remoteConfig['gdrive_connected_email']))
                                            Account: <strong>{{ $remoteConfig['gdrive_connected_email'] }}</strong> &bull;
                                        @elseif(!empty($remoteConfig['gdrive_webhook_url']))
                                            Method: <strong>Personal Google Drive (Instant Webhook)</strong> &bull;
                                        @endif
                                        Target Folder: <span class="font-mono bg-emerald-100 px-1 py-0.5 rounded">MaccPro ERP Backups</span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="document.getElementById('disconnect-gdrive-form').submit()" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-700 bg-white border border-rose-200 hover:bg-rose-50 transition-colors">
                                    <i class="fas fa-unlink mr-1"></i> Disconnect Account
                                </button>
                            </div>
                        </div>
                    @else
                        <!-- Direct 1-Click Connect (Method 1) -->
                        <div class="space-y-4">
                            <!-- Primary: 1-Click Google Sign-in Card -->
                            <div class="p-5 rounded-xl bg-slate-50 border-2 border-slate-300/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase bg-blue-600 text-white">
                                            Method 1 &bull; Direct 1-Click
                                        </span>
                                        <h4 class="text-sm font-bold text-slate-900">Sign in with Google / Connect Gmail</h4>
                                    </div>
                                    <p class="text-2xs text-slate-600 leading-relaxed">
                                        Click to authenticate directly with your personal Gmail or Workspace account. Automated snapshots will sync to your <strong>"MaccPro ERP Backups"</strong> folder.
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <button type="button" id="btn_connect_gdrive_direct" class="inline-flex items-center gap-2.5 px-6 py-3 bg-white hover:bg-slate-100 text-slate-900 text-xs font-bold rounded-xl border border-slate-300 shadow-sm hover:shadow transition-all">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/></svg>
                                        Sign in with Google
                                    </button>
                                </div>
                            </div>

                            <!-- Platform OAuth Credentials Drawer (If not in .env) -->
                            <div class="p-3.5 rounded-xl bg-white border border-slate-200 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <i class="fas fa-sliders text-slate-500 text-xs"></i>
                                        <span class="text-xs font-bold text-slate-800">Platform Google OAuth Credentials</span>
                                        @if(!empty($remoteConfig['gdrive_client_id']))
                                            <span class="text-3xs font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">Configured</span>
                                        @else
                                            <span class="text-3xs font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200">Needs 1-Time Setup</span>
                                        @endif
                                    </div>
                                    <button type="button" onclick="document.getElementById('gdrive_platform_credentials').classList.toggle('hidden')" class="text-3xs text-blue-600 hover:text-blue-800 font-semibold underline">
                                        {{ empty($remoteConfig['gdrive_client_id']) ? 'Show Setup Fields' : 'Edit Credentials' }}
                                    </button>
                                </div>

                                <div id="gdrive_platform_credentials" class="{{ empty($remoteConfig['gdrive_client_id']) ? '' : 'hidden' }} pt-2 border-t border-slate-100 space-y-3">
                                    <div class="bg-blue-50/60 p-2.5 rounded-lg border border-blue-200 text-3xs text-blue-900 space-y-1">
                                        <p><strong>1-Time Setup:</strong> Once configured, all users can connect by simply clicking <em>"Sign in with Google"</em>.</p>
                                        <p>Authorized Redirect URI: <code class="font-mono bg-white px-1.5 py-0.5 rounded border border-blue-200 text-blue-900 select-all">{{ route('settings.backup-restore.gdrive.callback') }}</code></p>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-3xs font-bold uppercase text-slate-700 mb-1">Google OAuth Client ID</label>
                                            <input type="text" name="gdrive_client_id" id="input_gdrive_client_id" value="{{ $remoteConfig['gdrive_client_id'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-mono" placeholder="e.g. 123456789-abc.apps.googleusercontent.com">
                                        </div>
                                        <div>
                                            <label class="block text-3xs font-bold uppercase text-slate-700 mb-1">Google OAuth Client Secret</label>
                                            <input type="password" name="gdrive_client_secret" id="input_gdrive_client_secret" value="{{ $remoteConfig['gdrive_client_secret'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-mono" placeholder="Google OAuth Client Secret">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Optional Alternative Method 2 (Personal Apps Script Webhook) -->
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                <button type="button" onclick="document.getElementById('gdrive_webhook_alt').classList.toggle('hidden')" class="w-full flex items-center justify-between text-left">
                                    <div class="flex items-center gap-2 text-2xs text-slate-600">
                                        <i class="fas fa-code text-slate-400"></i>
                                        <span>Alternative Method: Personal Google Apps Script Webhook (Zero API Keys)</span>
                                    </div>
                                    <span class="text-3xs text-slate-500 underline font-semibold">View Script</span>
                                </button>
                                <div id="gdrive_webhook_alt" class="hidden mt-2 pt-2 border-t border-slate-200 text-3xs text-slate-600 space-y-2">
                                    <p>If you prefer using an Apps Script Webhook instead of OAuth, paste your Web App URL:</p>
                                    <div class="flex items-center gap-2">
                                        <input type="url" name="gdrive_webhook_url" id="input_gdrive_webhook_url" value="{{ $remoteConfig['gdrive_webhook_url'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-mono" placeholder="https://script.google.com/macros/s/AKfycb.../exec">
                                        <button type="button" onclick="copyPersonalScript()" class="shrink-0 px-3 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold">
                                            <i class="fas fa-copy"></i> Copy Script
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- S3 / Cloudflare R2 Credentials Section -->
                <div id="section_s3_r2" class="provider-fields space-y-4 pt-2 border-t border-slate-100 hidden">
                    <div class="bg-blue-50/60 p-3 rounded-lg border border-blue-200 text-2xs text-blue-900 flex items-center justify-between">
                        <span><strong>Cloudflare R2 &amp; AWS S3 Compatible:</strong> Works with Amazon S3, Cloudflare R2, MinIO, Wasabi, and DigitalOcean Spaces.</span>
                        <span class="font-mono text-3xs text-blue-700">AWS SigV4 Engine</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Access Key ID</label>
                            <input type="text" name="s3_access_key" value="{{ $remoteConfig['s3_access_key'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="e.g. AKIAIOSFODNN7EXAMPLE">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Secret Access Key</label>
                            <input type="password" name="s3_secret_key" value="{{ $remoteConfig['s3_secret_key'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="Leave empty to keep existing">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Bucket Name</label>
                            <input type="text" name="s3_bucket" value="{{ $remoteConfig['s3_bucket'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="e.g. erp-backups-maccpro">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Region</label>
                            <input type="text" name="s3_region" value="{{ $remoteConfig['s3_region'] ?? 'auto' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="auto (for R2) or us-east-1">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Custom S3 / R2 Endpoint URL (Required for Cloudflare R2)</label>
                            <input type="text" name="s3_endpoint" value="{{ $remoteConfig['s3_endpoint'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="https://<accountid>.r2.cloudflarestorage.com">
                        </div>
                    </div>
                </div>

                <!-- FTP Credentials Section -->
                <div id="section_ftp" class="provider-fields space-y-4 pt-2 border-t border-slate-100 hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">FTP Host / IP</label>
                            <input type="text" name="ftp_host" value="{{ $remoteConfig['ftp_host'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="ftp.yourdomain.com">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Port</label>
                            <input type="number" name="ftp_port" value="{{ $remoteConfig['ftp_port'] ?? 21 }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="21">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Username</label>
                            <input type="text" name="ftp_username" value="{{ $remoteConfig['ftp_username'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="ftp_user">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Password</label>
                            <input type="password" name="ftp_password" value="{{ $remoteConfig['ftp_password'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="FTP Password">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Remote Directory Path</label>
                            <input type="text" name="ftp_root" value="{{ $remoteConfig['ftp_root'] ?? '/backups' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="/backups">
                        </div>
                        <div class="flex items-center pt-5">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="ftp_ssl" value="1" {{ !empty($remoteConfig['ftp_ssl']) ? 'checked' : '' }} class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                <span class="text-xs font-semibold text-slate-700">Use FTPS (SSL / TLS Encryption)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- SFTP Credentials Section -->
                <div id="section_sftp" class="provider-fields space-y-4 pt-2 border-t border-slate-100 hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">SFTP Host / IP</label>
                            <input type="text" name="sftp_host" value="{{ $remoteConfig['sftp_host'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="backup.server.com">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">SSH Port</label>
                            <input type="number" name="sftp_port" value="{{ $remoteConfig['sftp_port'] ?? 22 }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="22">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Username</label>
                            <input type="text" name="sftp_username" value="{{ $remoteConfig['sftp_username'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="root / backupuser">
                        </div>
                        <div>
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Password</label>
                            <input type="password" name="sftp_password" value="{{ $remoteConfig['sftp_password'] ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="SSH Password">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Remote Destination Path</label>
                            <input type="text" name="sftp_root" value="{{ $remoteConfig['sftp_root'] ?? '/var/backups' }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" placeholder="/var/backups">
                        </div>
                    </div>
                </div>

                <!-- Automation Schedule & Retention -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                    <div>
                        <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Automated Off-Site Backup Schedule</label>
                        <select name="auto_schedule" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold">
                            <option value="disabled" {{ ($remoteConfig['auto_schedule'] ?? '') === 'disabled' ? 'selected' : '' }}>Disabled (Manual Cloud Sync Only)</option>
                            <option value="daily" {{ ($remoteConfig['auto_schedule'] ?? '') === 'daily' ? 'selected' : '' }}>Daily Automated Off-Site Sync (At 02:00 AM)</option>
                            <option value="weekly" {{ ($remoteConfig['auto_schedule'] ?? '') === 'weekly' ? 'selected' : '' }}>Weekly Off-Site Sync (Every Sunday)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-2xs font-bold uppercase tracking-wider text-slate-700 mb-1">Backup Retention Period</label>
                        <select name="retention_days" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold">
                            <option value="7" {{ ($remoteConfig['retention_days'] ?? 14) == 7 ? 'selected' : '' }}>Keep Last 7 Days of Backups</option>
                            <option value="14" {{ ($remoteConfig['retention_days'] ?? 14) == 14 ? 'selected' : '' }}>Keep Last 14 Days of Backups</option>
                            <option value="30" {{ ($remoteConfig['retention_days'] ?? 14) == 30 ? 'selected' : '' }}>Keep Last 30 Days of Backups</option>
                            <option value="90" {{ ($remoteConfig['retention_days'] ?? 14) == 90 ? 'selected' : '' }}>Keep Last 90 Days of Backups</option>
                        </select>
                    </div>
                </div>

                <!-- Actions: Test & Save -->
                <div class="flex items-center justify-between pt-3 border-t border-slate-100 flex-wrap gap-3">
                    <button type="button" id="btn_test_remote" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold rounded-lg border border-slate-200 transition-colors">
                        <i class="fas fa-plug text-slate-500"></i> Test Remote Storage Connection
                    </button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-6 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-lg shadow-2xs transition-colors">
                        <i class="fas fa-floppy-disk"></i> Save Cloud Storage Settings
                    </button>
                </div>
            </form>

            <form id="disconnect-gdrive-form" action="{{ route('settings.backup-restore.gdrive.disconnect') }}" method="POST" class="hidden">
                @csrf
            </form>
        </div>
    </div>

    <!-- Disaster Recovery Restoration Console -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-clock-rotate-left text-amber-600"></i>
                    System Restoration Console
                </h2>
                <p class="text-2xs text-slate-500 mt-0.5">Enterprise platform disaster recovery &amp; automated rollback governance</p>
            </div>
            <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase bg-blue-50 text-blue-800 border border-blue-200">
                SuperAdmin Governed
            </span>
        </div>
        <div class="p-5 space-y-5">
            <!-- Platform Governance Info Box -->
            <div class="rounded-xl bg-blue-50/70 border border-blue-200 p-4 text-xs text-blue-950 flex items-start gap-3">
                <i class="fas fa-building-shield text-blue-600 text-base shrink-0 mt-0.5"></i>
                <div class="space-y-1 text-2xs leading-relaxed">
                    <p class="font-bold text-blue-900">Centralized Disaster Recovery &amp; Restoration Protection:</p>
                    <p>To safeguard enterprise multi-tenant database integrity and prevent accidental transactional overwrites, direct database restorations and cloud endpoint credentials are managed exclusively by <strong>SuperAdmin Platform Governance</strong>.</p>
                    <p class="text-blue-800 font-semibold">Your automated daily snapshots, transaction logs, and remote cloud backups are actively monitored by the platform. If you need a point-in-time database restoration, please contact Platform Support.</p>
                </div>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-800">Need an offline copy of your tenant data?</p>
                    <p class="text-2xs text-slate-500">You can download complete encrypted snapshots of your database and media files at any time using the Export buttons above.</p>
                </div>
                <a href="{{ route('settings.backup-restore.download.full') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white shadow-2xs transition-colors shrink-0">
                    <i class="fas fa-file-zipper"></i> Download Full Offline Archive
                </a>
            </div>
        </div>
    </div>

    <!-- Linux SysAdmin CLI & Cron Automation Runbook (Production Hosting Reference) -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 p-5 text-slate-300 shadow-2xs space-y-3">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3 flex-wrap gap-2">
            <div class="flex items-center gap-2">
                <i class="fas fa-terminal text-orange-500 text-sm"></i>
                <h3 class="text-xs font-bold text-white uppercase tracking-wider">Production SysAdmin &amp; Automated Cron Runbook</h3>
            </div>
            <span class="text-3xs text-slate-400 font-mono">Linux CLI / AlmaLinux / Ubuntu / Webuzo</span>
        </div>
        <p class="text-2xs text-slate-400">
            For automated daily cron backups on your production VPS or off-site cloud storage sync (Google Drive / S3 / R2 / FTP), configure the Laravel scheduler in your server crontab:
        </p>
        <div class="space-y-2 font-mono text-3xs">
            <div class="bg-slate-950 p-2.5 rounded-lg border border-slate-800 flex items-center justify-between">
                <code class="text-emerald-400">0 2 * * * cd /var/www/erp && php artisan schedule:run >> /dev/null 2>&1</code>
                <span class="text-slate-500"># Automated Daily Cron Schedule</span>
            </div>
            <div class="bg-slate-950 p-2.5 rounded-lg border border-slate-800 flex items-center justify-between">
                <code class="text-orange-300">php artisan view:clear && php artisan cache:clear</code>
                <span class="text-slate-500"># Post-Restore Cache Purge</span>
            </div>
        </div>
    </div>
</div>

<!-- Restoration Confirmation Modal -->
<div id="restore-confirm-modal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" id="restore-confirm-backdrop"></div>
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div id="restore-confirm-dialog" class="relative w-full max-w-md transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all border border-slate-200">
            <div id="restore-confirm-step" class="p-6">
                <div class="flex items-start gap-3.5">
                    <div class="flex-shrink-0 w-12 h-12 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center">
                        <i class="fas fa-triangle-exclamation text-lg"></i>
                    </div>
                    <div class="flex-1">
                        <h3 id="modal-title" class="text-sm font-bold text-slate-900">Confirm System Restoration</h3>
                        <p class="mt-1.5 text-2xs text-slate-600 leading-relaxed">
                            Restoring will overwrite current database records with the selected backup. An automated rollback snapshot will be created before proceeding. Are you sure you want to proceed?
                        </p>
                    </div>
                </div>
                <div class="mt-6 flex gap-2.5 justify-end">
                    <button type="button" id="restore-confirm-cancel" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                        Cancel
                    </button>
                    <button type="button" id="restore-confirm-ok" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-2xs transition-colors">
                        <i class="fas fa-rotate-left mr-1"></i> Yes, Restore System
                    </button>
                </div>
            </div>
            <div id="restore-confirm-success" class="p-6 hidden">
                <div class="flex items-center gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="flex-shrink-0 w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center">
                        <i class="fas fa-spinner fa-spin text-base"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-900">Restoration in Progress</p>
                        <p class="text-2xs text-slate-500 mt-0.5">Capturing safety snapshot and importing tables. Please do not close this window...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    // Tab switching for remote providers
    const providerRadios = document.querySelectorAll('.provider-radio');
    const sections = {
        'gdrive': document.getElementById('section_gdrive'),
        's3_r2': document.getElementById('section_s3_r2'),
        'ftp': document.getElementById('section_ftp'),
        'sftp': document.getElementById('section_sftp')
    };

    function updateProviderVisibility() {
        const checked = document.querySelector('.provider-radio:checked');
        const val = checked ? checked.value : 'local';

        Object.keys(sections).forEach(key => {
            if (sections[key]) {
                if (key === val) {
                    sections[key].classList.remove('hidden');
                } else {
                    sections[key].classList.add('hidden');
                }
            }
        });
    }

    providerRadios.forEach(r => r.addEventListener('change', updateProviderVisibility));
    updateProviderVisibility();

    // Copy personal Google Apps Script
    window.copyPersonalScript = function() {
        const scriptCode = @json($personalScriptCode ?? '');
        navigator.clipboard.writeText(scriptCode).then(() => {
            alert('✅ Ready-made Google Apps Script copied to clipboard! Paste it in your script.google.com project.');
        }).catch(err => {
            alert('Could not copy script: ' + err);
        });
    };

    // Direct 1-Click "Sign in with Google" Button Handler
    const connectGdriveDirectBtn = document.getElementById('btn_connect_gdrive_direct');
    if (connectGdriveDirectBtn) {
        connectGdriveDirectBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const clientIdInput = document.getElementById('input_gdrive_client_id');
            const clientSecretInput = document.getElementById('input_gdrive_client_secret');
            const clientId = clientIdInput ? clientIdInput.value.trim() : '';
            const clientSecret = clientSecretInput ? clientSecretInput.value.trim() : '';

            connectGdriveDirectBtn.disabled = true;
            connectGdriveDirectBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Connecting to Google...';

            const url = new URL('{{ route("settings.backup-restore.gdrive.redirect") }}', window.location.origin);
            if (clientId) {
                url.searchParams.set('gdrive_client_id', clientId);
            }
            if (clientSecret) {
                url.searchParams.set('gdrive_client_secret', clientSecret);
            }
            window.location.href = url.toString();
        });
    }

    // Test remote connection AJAX button
    const testBtn = document.getElementById('btn_test_remote');
    if (testBtn) {
        testBtn.addEventListener('click', function() {
            const form = document.getElementById('remote-config-form');
            const formData = new FormData(form);

            testBtn.disabled = true;
            testBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Testing Connection...';

            fetch('{{ route("settings.backup-restore.test-remote") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                testBtn.disabled = false;
                testBtn.innerHTML = '<i class="fas fa-plug text-slate-500"></i> Test Remote Storage Connection';
                alert((data.success ? '✅ Success: ' : '❌ Error: ') + data.message);
            })
            .catch(err => {
                testBtn.disabled = false;
                testBtn.innerHTML = '<i class="fas fa-plug text-slate-500"></i> Test Remote Storage Connection';
                alert('Connection test failed: ' + err.message);
            });
        });
    }

    // Restore Confirmation Dialog
    const restoreForm = document.getElementById('restore-form');
    const restoreTrigger = document.getElementById('restore-trigger');
    const modal = document.getElementById('restore-confirm-modal');
    const backdrop = document.getElementById('restore-confirm-backdrop');
    const confirmStep = document.getElementById('restore-confirm-step');
    const successStep = document.getElementById('restore-confirm-success');
    const cancelBtn = document.getElementById('restore-confirm-cancel');
    const okBtn = document.getElementById('restore-confirm-ok');

    function openModal() {
        confirmStep.classList.remove('hidden');
        successStep.classList.add('hidden');
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    if (restoreTrigger) {
        restoreTrigger.addEventListener('click', function(e) {
            e.preventDefault();
            if (restoreForm.checkValidity()) {
                const confirmInput = document.getElementById('confirm_restore');
                if (confirmInput && confirmInput.value.trim().toUpperCase() !== 'RESTORE') {
                    alert('Please type RESTORE in capital letters to confirm.');
                    confirmInput.focus();
                    return;
                }
                openModal();
            } else {
                restoreForm.reportValidity();
            }
        });
    }

    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);

    if (okBtn) {
        okBtn.addEventListener('click', function() {
            const confirmInput = document.getElementById('confirm_restore');
            if (confirmInput) {
                confirmInput.value = confirmInput.value.trim().toUpperCase();
            }
            confirmStep.classList.add('hidden');
            successStep.classList.remove('hidden');
            backdrop.style.pointerEvents = 'none';
            okBtn.disabled = true;
            cancelBtn.disabled = true;
            setTimeout(function() { restoreForm.submit(); }, 600);
        });
    }

    if (modal) {
        modal.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });
    }
})();
</script>
@endsection
