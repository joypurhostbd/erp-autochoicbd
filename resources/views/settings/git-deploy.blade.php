@extends('layouts.app')

@section('title', 'Live Git Deployment & Updates')

@php
    $status = $gitPayload['status'] ?? [];
    $env = $gitPayload['environment'] ?? [];
    $lock = $gitPayload['lock'] ?? ['locked' => false];
    $history = $gitPayload['history'] ?? [];
    $latestCommit = $status['latest_commit'] ?? null;
    $deployKey = $status['deploy_key'] ?? ['has_key' => false, 'public_key' => null];
    $binaries = $env['binaries'] ?? [];
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 space-y-6">
    <!-- Header -->
    <div class="sm:flex sm:items-center sm:justify-between pb-5 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl font-bold text-gray-900">Live Git Deployment &amp; Updates</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ ($env['hosting_profile'] ?? '') === 'vps' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $env['hosting_profile_label'] ?? 'Shared Hosting / Webuzo' }}
                </span>
                <span id="lockBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ ($lock['locked'] ?? false) ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700' }}">
                    {{ ($lock['locked'] ?? false) ? 'Deployment Locked' : 'Idle / Ready' }}
                </span>
            </div>
            <p class="mt-1 text-sm text-gray-500">Pull updates safely with concurrency locking, audit history, 1-click rollback, and signed GitHub webhook auto-deploy.</p>
        </div>
        <div class="mt-4 sm:mt-0 flex flex-wrap gap-2">
            <button type="button" onclick="refreshStatus()" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                <i class="fas fa-sync-alt mr-1.5 text-gray-500"></i> Refresh
            </button>
            <a href="{{ route('settings.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                Back to Settings
            </a>
        </div>
    </div>

    <!-- Dynamic Notice Banner -->
    <div id="deployNotice" class="hidden rounded-lg border px-4 py-3 text-sm font-medium"></div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">Active Branch</div>
            <div id="statBranch" class="mt-1 text-lg font-bold text-gray-900 font-mono">{{ $status['current_branch'] ?? 'unknown' }}</div>
            <div id="statTracking" class="mt-1 text-xs text-gray-500">
                @if(!empty($status['has_upstream']))
                    Ahead: {{ $status['ahead_count'] ?? 0 }} &middot; Behind: {{ $status['behind_count'] ?? 0 }}
                @else
                    No upstream configured
                @endif
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">Latest Commit</div>
            <div id="statCommitHash" class="mt-1 text-lg font-bold text-orange-600 font-mono">{{ $latestCommit['short_hash'] ?? '—' }}</div>
            <div id="statCommitMsg" class="mt-1 text-xs text-gray-600 truncate" title="{{ $latestCommit['message'] ?? '' }}">{{ $latestCommit['message'] ?? 'No commits yet' }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">Working Tree</div>
            <div id="statDirty" class="mt-1 text-lg font-bold {{ ($status['is_clean'] ?? true) ? 'text-emerald-600' : 'text-amber-600' }}">
                {{ ($status['is_clean'] ?? true) ? 'Clean' : (($status['dirty_count'] ?? 0).' changed') }}
            </div>
            <div id="statRemote" class="mt-1 text-xs text-gray-500 truncate" title="{{ $status['remote_url'] ?? 'Not connected' }}">{{ $status['remote_url'] ?? 'Remote not connected' }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">Server Binaries</div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach(['git' => 'Git', 'php' => 'PHP', 'composer' => 'Composer', 'npm' => 'NPM'] as $binKey => $binLabel)
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ ($binaries[$binKey] ?? false) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-500 border border-gray-200' }}">
                        {{ $binLabel }}: {{ ($binaries[$binKey] ?? false) ? 'OK' : 'Missing' }}
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Deploy Controls + Webhook Info -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Pull & Deploy Pipeline -->
        <div class="lg:col-span-7 bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                <h2 class="text-base font-semibold text-gray-900">Deployment Pipeline</h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="openConnectModal()" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                        Connect Repo
                    </button>
                    <button type="button" onclick="openDeployKeyModal()" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                        SSH Deploy Key
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div>
                    <label for="pullRemote" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1">Remote</label>
                    <input type="text" id="pullRemote" value="{{ config('git_deploy.webhook_remote', 'origin') }}" class="block w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div>
                    <label for="pullBranch" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1">Branch</label>
                    <input type="text" id="pullBranch" value="{{ in_array($status['current_branch'] ?? '', ['', 'unknown', 'HEAD'], true) ? config('git_deploy.webhook_branch', 'main') : $status['current_branch'] }}" class="block w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1 text-xs">
                @foreach([
                    'auto_stash' => 'Auto Stash Dirty',
                    'maintenance_mode' => 'Maintenance Mode',
                    'run_composer' => 'Composer Install',
                    'run_tenant_migrations' => 'Tenant Migrate',
                    'build_assets' => 'NPM Build',
                    'optimize_cache' => 'Optimize Cache',
                    'restart_queue' => 'Restart Queue',
                ] as $optKey => $optLabel)
                    <label class="inline-flex items-center gap-2 cursor-pointer p-2 rounded-lg border border-gray-100 bg-gray-50 hover:bg-gray-100">
                        <input type="checkbox" id="opt_{{ $optKey }}" {{ ($profileDefaults[$optKey] ?? false) ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                        <span class="font-medium text-gray-700">{{ $optLabel }}</span>
                    </label>
                @endforeach
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button type="button" onclick="runFetch()" class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-cloud-download-alt mr-2 text-gray-500"></i> Fetch Updates
                </button>
                <button type="button" onclick="requestProtectedAction('Pull & Deploy Latest Code', 'This will pull the latest code from remote and run the selected post-deployment steps.', runPull)" class="inline-flex items-center px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 shadow-sm">
                    <i class="fas fa-rocket mr-2"></i> Pull &amp; Deploy
                </button>
            </div>
        </div>

        <!-- Right: Signed GitHub Webhook Auto-Deploy -->
        <div class="lg:col-span-5 bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h2 class="text-base font-semibold text-gray-900">GitHub Webhook Auto-Deploy</h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ ($env['webhook_configured'] ?? false) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ ($env['webhook_configured'] ?? false) ? 'Active (HMAC)' : 'Not Configured' }}
                </span>
            </div>
            <div class="space-y-3 text-xs text-gray-700">
                <div>
                    <div class="font-semibold text-gray-600 uppercase tracking-wider mb-1">Payload URL</div>
                    <div class="flex items-center gap-2">
                        <input type="text" readonly value="{{ $webhookUrl }}" class="block w-full rounded-lg border-gray-200 bg-gray-50 font-mono text-xs text-gray-800">
                        <button type="button" data-copy="{{ $webhookUrl }}" onclick="copyText(this.dataset.copy)" class="px-2.5 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 font-semibold">Copy</button>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div class="rounded-lg bg-gray-50 border border-gray-200 p-2.5">
                        <div class="text-gray-500">Target Branch</div>
                        <div class="font-mono font-bold text-gray-900">{{ $env['webhook_branch'] ?? 'main' }}</div>
                    </div>
                    <div class="rounded-lg bg-gray-50 border border-gray-200 p-2.5">
                        <div class="text-gray-500">Verification</div>
                        <div class="font-mono font-bold text-gray-900">SHA-256 HMAC</div>
                    </div>
                </div>
                <div class="rounded-lg bg-slate-900 text-emerald-300 p-3 font-mono text-[11px] leading-relaxed">
                    <div>GIT_DEPLOY_HOSTING_PROFILE={{ $env['hosting_profile'] ?? 'shared_hosting' }}</div>
                    <div>GIT_DEPLOY_WEBHOOK_ENABLED=true</div>
                    <div>GIT_DEPLOY_WEBHOOK_SECRET=&lt;your-random-secret&gt;</div>
                    <div>GIT_DEPLOY_WEBHOOK_BRANCH={{ $env['webhook_branch'] ?? 'main' }}</div>
                </div>
                <p class="text-[11px] text-gray-500">Set these keys in your server <code>.env</code> file. Secrets are never displayed in the browser.</p>
            </div>
        </div>
    </div>

    <!-- Live Output Console -->
    <div id="consolePanel" class="hidden bg-slate-950 rounded-xl border border-slate-800 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <span id="consoleTitle" class="text-xs font-mono font-semibold text-emerald-400">Deployment Output</span>
            <button type="button" onclick="document.getElementById('consolePanel').classList.add('hidden')" class="text-xs text-slate-400 hover:text-white">Close</button>
        </div>
        <pre id="consoleOutput" class="text-xs font-mono text-slate-200 whitespace-pre-wrap break-words max-h-80 overflow-y-auto"></pre>
    </div>

    <!-- Deployment History & 1-Click Rollback -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-gray-900">Deployment History &amp; Rollback</h2>
                <p class="text-xs text-gray-500">Code rollbacks never execute destructive database rollbacks automatically.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Run</th>
                        <th class="px-4 py-3 text-left">Trigger</th>
                        <th class="px-4 py-3 text-left">Branch</th>
                        <th class="px-4 py-3 text-left">Commits</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Duration</th>
                        <th class="px-4 py-3 text-left">Actor</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="historyBody" class="divide-y divide-gray-100 bg-white">
                    @forelse($history as $run)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-gray-700">#{{ $run['id'] }}</td>
                            <td class="px-4 py-3 text-xs capitalize">{{ $run['trigger'] }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $run['branch'] ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $run['short_from_commit'] ?? '—' }} &rarr; {{ $run['short_to_commit'] ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ match($run['status']) { 'succeeded' => 'bg-emerald-100 text-emerald-800', 'failed' => 'bg-red-100 text-red-800', 'rolled_back' => 'bg-amber-100 text-amber-800', default => 'bg-blue-100 text-blue-800' } }}">
                                    {{ str_replace('_', ' ', ucfirst($run['status'])) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ isset($run['duration_ms']) && $run['duration_ms'] !== null ? number_format($run['duration_ms'] / 1000, 2).'s' : '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $run['triggered_by_name'] ?? 'System' }}</td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <button type="button" data-logs='@json($run['step_logs'] ?? [])' data-run-id="{{ $run['id'] }}" onclick="showRunLogs(this)" class="text-xs font-semibold text-gray-600 hover:text-gray-900">Logs</button>
                                @if(!empty($run['can_rollback']) && !empty($run['from_commit']))
                                    <button type="button" data-commit="{{ $run['from_commit'] }}" onclick="confirmRollback(this.dataset.commit)" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Rollback</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">No deployment runs recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Password Confirmation Modal -->
<div id="authModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="authModalTitle" data-modal>
    <div class="flex min-h-full items-center justify-center">
        <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl space-y-4" data-modal-panel>
            <h3 id="authModalTitle" class="text-lg font-bold text-gray-900">Confirm Action</h3>
            <p id="authModalDesc" class="text-sm text-gray-600"></p>
            <div>
                <label for="authModalPassword" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Account Password</label>
                <input type="password" id="authModalPassword" placeholder="Enter your password" class="block w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                <p id="authModalError" class="hidden mt-1 text-xs text-red-600"></p>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeAuthModal()" class="px-4 py-2 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</button>
                <button type="button" onclick="submitAuthAndRun()" class="px-4 py-2 text-sm font-semibold text-white bg-orange-600 rounded-lg hover:bg-orange-700">Confirm &amp; Execute</button>
            </div>
        </div>
    </div>
</div>

<!-- Connect Repo Modal -->
<div id="connectModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="connectModalTitle" data-modal>
    <div class="flex min-h-full items-center justify-center">
        <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl space-y-4" data-modal-panel>
            <h3 id="connectModalTitle" class="text-lg font-bold text-gray-900">Connect Git Repository</h3>
            <div class="space-y-3">
                <div>
                    <label for="connectRemoteUrl" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Repository URL (SSH or HTTPS)</label>
                    <input type="text" id="connectRemoteUrl" placeholder="git@github.com:org/repo.git" class="block w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div>
                    <label for="connectDefaultBranch" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Default Branch</label>
                    <input type="text" id="connectDefaultBranch" value="{{ config('git_deploy.webhook_branch', 'main') }}" class="block w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                </div>
                <div>
                    <label for="connectGithubToken" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">GitHub Token (optional, HTTPS only)</label>
                    <input type="password" id="connectGithubToken" placeholder="Leave blank for SSH deploy key" class="block w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('connectModal')" class="px-4 py-2 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg">Cancel</button>
                <button type="button" onclick="requestProtectedAction('Connect Git Repository', 'This updates your repository remote origin.', runConnectRepo)" class="px-4 py-2 text-sm font-semibold text-white bg-orange-600 rounded-lg hover:bg-orange-700">Save Remote</button>
            </div>
        </div>
    </div>
</div>

<!-- SSH Deploy Key Modal -->
<div id="deployKeyModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="deployKeyModalTitle" data-modal>
    <div class="flex min-h-full items-center justify-center">
        <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl space-y-4" data-modal-panel>
            <h3 id="deployKeyModalTitle" class="text-lg font-bold text-gray-900">SSH Deploy Key</h3>
            <textarea id="deployKeyPublic" readonly rows="4" class="block w-full rounded-lg border-gray-300 bg-gray-50 font-mono text-xs">{{ $deployKey['public_key'] ?? '' }}</textarea>
            <div class="flex justify-between gap-2">
                <button type="button" onclick="copyText(document.getElementById('deployKeyPublic').value)" class="px-4 py-2 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Copy Public Key</button>
                <div class="flex gap-2">
                    <button type="button" onclick="closeModal('deployKeyModal')" class="px-4 py-2 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg">Close</button>
                    <button type="button" onclick="requestProtectedAction('Generate SSH Deploy Key', 'This generates a new Ed25519 SSH deploy key for GitHub.', runGenerateKey)" class="px-4 py-2 text-sm font-semibold text-white bg-orange-600 rounded-lg hover:bg-orange-700">Generate Key</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const deployRoutes = {
        status: @json(route('settings.git-deploy.status')),
        verifyAuth: @json(route('settings.git-deploy.verify-auth')),
        generateKey: @json(route('settings.git-deploy.deploy-key.generate')),
        connect: @json(route('settings.git-deploy.repository.connect')),
        fetch: @json(route('settings.git-deploy.fetch')),
        pull: @json(route('settings.git-deploy.pull')),
        rollback: @json(route('settings.git-deploy.rollback')),
    };
    const csrfToken = @json(csrf_token());
    const authRequired = @json((bool) config('git_deploy.require_auth', true));
@verbatim
    let pendingDeployCallback = null;

    function showNotice(type, message) {
        const el = document.getElementById('deployNotice');
        if (!el) return;
        el.className = 'rounded-lg border px-4 py-3 text-sm font-medium ' + (
            type === 'success'
                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : 'bg-red-50 border-red-200 text-red-800'
        );
        el.textContent = message;
        el.classList.remove('hidden');
    }

    function showConsole(title, lines) {
        const panel = document.getElementById('consolePanel');
        const heading = document.getElementById('consoleTitle');
        const out = document.getElementById('consoleOutput');
        if (!panel || !heading || !out) return;
        heading.textContent = title;
        out.textContent = Array.isArray(lines) ? lines.join('\n') : String(lines ?? '');
        panel.classList.remove('hidden');
    }

    function copyText(text) {
        if (!text) return;
        navigator.clipboard?.writeText(text).then(() => showNotice('success', 'Copied to clipboard.'));
    }

    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
    }

    function openConnectModal() {
        openModal('connectModal');
    }

    function openDeployKeyModal() {
        openModal('deployKeyModal');
    }

    function closeAuthModal() {
        closeModal('authModal');
        pendingDeployCallback = null;
    }

    function requestProtectedAction(title, desc, callback) {
        closeModal('connectModal');
        closeModal('deployKeyModal');
        if (!authRequired) {
            if (confirm(desc)) callback();
            return;
        }
        pendingDeployCallback = callback;
        document.getElementById('authModalTitle').textContent = title;
        document.getElementById('authModalDesc').textContent = desc;
        document.getElementById('authModalPassword').value = '';
        document.getElementById('authModalError').classList.add('hidden');
        openModal('authModal');
    }

    document.querySelectorAll('[data-modal]').forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (!event.target.closest('[data-modal-panel]')) {
                if (modal.id === 'authModal') {
                    closeAuthModal();
                } else {
                    closeModal(modal.id);
                }
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('[data-modal]').forEach((modal) => {
            if (!modal.classList.contains('hidden')) {
                if (modal.id === 'authModal') {
                    closeAuthModal();
                } else {
                    closeModal(modal.id);
                }
            }
        });
    });

    async function apiJson(url, method = 'GET', body = null) {
        const options = {
            method,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        };
        if (body !== null) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }
        const res = await fetch(url, options);
        const data = await res.json().catch(() => ({ success: false, message: 'Unexpected server response.' }));
        return { ok: res.ok, status: res.status, data };
    }

    async function submitAuthAndRun() {
        const password = document.getElementById('authModalPassword').value;
        const errEl = document.getElementById('authModalError');
        const { ok, data } = await apiJson(deployRoutes.verifyAuth, 'POST', { password });
        if (!ok || !data.success) {
            errEl.textContent = data.message || 'Authentication failed.';
            errEl.classList.remove('hidden');
            return;
        }
        const cb = pendingDeployCallback;
        closeAuthModal();
        if (typeof cb === 'function') cb();
    }

    async function runFetch() {
        showConsole('Fetching from remote...', ['Running git fetch...']);
        const { ok, data } = await apiJson(deployRoutes.fetch, 'POST', { remote: document.getElementById('pullRemote').value });
        showConsole('Fetch Output', data.output || data.message);
        showNotice(ok && data.success ? 'success' : 'error', data.message || 'Fetch finished.');
        refreshStatus();
    }

    async function runPull() {
        const payload = {
            remote: document.getElementById('pullRemote').value,
            branch: document.getElementById('pullBranch').value,
            auto_stash: document.getElementById('opt_auto_stash').checked,
            maintenance_mode: document.getElementById('opt_maintenance_mode').checked,
            run_composer: document.getElementById('opt_run_composer').checked,
            run_tenant_migrations: document.getElementById('opt_run_tenant_migrations').checked,
            build_assets: document.getElementById('opt_build_assets').checked,
            optimize_cache: document.getElementById('opt_optimize_cache').checked,
            restart_queue: document.getElementById('opt_restart_queue').checked,
        };
        showConsole('Running Deployment Pipeline...', ['Executing locked pull pipeline...']);
        const { ok, data } = await apiJson(deployRoutes.pull, 'POST', payload);
        showConsole('Deployment Output', data.logs || [data.message]);
        showNotice(ok && data.success ? 'success' : 'error', data.message || 'Deployment finished.');
        refreshStatus();
    }

    async function runConnectRepo() {
        const payload = {
            remote_url: document.getElementById('connectRemoteUrl').value,
            default_branch: document.getElementById('connectDefaultBranch').value,
            github_token: document.getElementById('connectGithubToken').value || null,
        };
        const { ok, data } = await apiJson(deployRoutes.connect, 'POST', payload);
        showConsole('Connect Repository Output', data.logs || [data.message]);
        showNotice(ok && data.success ? 'success' : 'error', data.message || 'Repository updated.');
        refreshStatus();
    }

    async function runGenerateKey() {
        const { ok, data } = await apiJson(deployRoutes.generateKey, 'POST', { type: 'ed25519' });
        if (ok && data.public_key) {
            document.getElementById('deployKeyPublic').value = data.public_key;
            openDeployKeyModal();
        }
        showNotice(ok && data.success ? 'success' : 'error', data.message || 'Key generation completed.');
    }

    function confirmRollback(commitHash) {
        requestProtectedAction(
            'Rollback Code to ' + commitHash.substring(0, 7),
            'This resets application code to commit ' + commitHash.substring(0, 7) + '. Database migrations are NOT rolled back automatically.',
            async () => {
                showConsole('Rolling back...', ['Executing safe code rollback...']);
                const { ok, data } = await apiJson(deployRoutes.rollback, 'POST', {
                    commit_hash: commitHash,
                    auto_stash: true,
                    optimize_cache: true,
                });
                showConsole('Rollback Output', data.logs || [data.message]);
                showNotice(ok && data.success ? 'success' : 'error', data.message || 'Rollback finished.');
                refreshStatus();
            }
        );
    }

    function showRunLogs(btn) {
        try {
            const logs = JSON.parse(btn.getAttribute('data-logs') || '[]');
            showConsole('Run #' + btn.getAttribute('data-run-id') + ' Logs', logs);
        } catch (e) {
            showConsole('Run Logs', ['Unable to parse logs.']);
        }
    }

    async function refreshStatus() {
        const { ok, data } = await apiJson(deployRoutes.status);
        if (!ok || !data.success) return;
        const p = data.data;
        const st = p.status || {};
        const lock = p.lock || {};
        document.getElementById('statBranch').textContent = st.current_branch || 'unknown';
        document.getElementById('statCommitHash').textContent = st.latest_commit?.short_hash || '—';
        document.getElementById('statCommitMsg').textContent = st.latest_commit?.message || 'No commits yet';
        document.getElementById('statRemote').textContent = st.remote_url || 'Remote not connected';
        const trackingEl = document.getElementById('statTracking');
        if (trackingEl) {
            trackingEl.textContent = st.has_upstream
                ? `Ahead: ${st.ahead_count || 0} · Behind: ${st.behind_count || 0}`
                : 'No upstream configured';
        }
        const dirtyEl = document.getElementById('statDirty');
        if (dirtyEl) {
            dirtyEl.textContent = st.is_clean ? 'Clean' : `${st.dirty_count || 0} changed`;
            dirtyEl.className = 'mt-1 text-lg font-bold ' + (st.is_clean ? 'text-emerald-600' : 'text-amber-600');
        }
        const lockBadge = document.getElementById('lockBadge');
        if (lockBadge) {
            lockBadge.textContent = lock.locked ? 'Deployment Locked' : 'Idle / Ready';
            lockBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold '
                + (lock.locked ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700');
        }
    }
@endverbatim
</script>
@endsection
