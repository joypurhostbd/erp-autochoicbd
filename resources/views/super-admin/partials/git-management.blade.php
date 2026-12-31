<script>
function gitManagementApp() {
    return {
    gitLoading: false,
    modalKeyLoading: false,
    gitActionTitle: '',
    gitConsoleOutput: '',
    showConsole: false,
    showNewBranchModal: false,
    showConfigureRepoModal: false,
    showAuthModal: false,
    authPassword: '',
    authError: '',
    pendingAction: null,
    pendingActionTitle: '',
    pendingActionDesc: '',
    managementEnabled: {{ ($gitData['status']['management_enabled'] ?? config('superadmin.git_management_enabled', true)) ? 'true' : 'false' }},
    authRequired: {{ ($gitData['status']['auth_required'] ?? config('superadmin.require_auth_for_git_operations', true)) ? 'true' : 'false' }},
    activeSubSection: 'central', // 'central' or 'tenants'
    showConnectModal: false,
    showDisconnectModal: false,
    showDeployKeyModal: false,
    deployKeyInfo: {!! json_encode($gitData['status']['deploy_key'] ?? ['has_key' => false, 'public_key' => null, 'key_type' => null, 'created_at' => null]) !!},
    copiedKey: false,
    urlType: 'ssh', // 'ssh' or 'https'
    gitNotice: { show: false, type: 'success', message: '' },
    noticeTimer: null,

    showNotice(type, message, duration = 6000) {
        if (this.noticeTimer) clearTimeout(this.noticeTimer);
        this.gitNotice = { show: true, type, message };
        this.noticeTimer = setTimeout(() => {
            this.gitNotice.show = false;
        }, duration);
    },

    scrollConsoleIntoView() {
        this.$nextTick(() => {
            const el = document.getElementById('gitTerminalConsole');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    },

    init() {
        const hash = window.location.hash;
        const saved = localStorage.getItem('git_active_subsection');
        if (hash === '#git-tenants' || (hash === '#git' && saved === 'tenants') || saved === 'tenants') {
            this.activeSubSection = 'tenants';
        }
    },

    switchSubSection(section) {
        this.activeSubSection = section;
        localStorage.setItem('git_active_subsection', section);
        if (section === 'tenants') {
            window.location.hash = 'git-tenants';
        } else {
            window.location.hash = 'git';
        }
    },

    // Form inputs
    connectForm: {
        remote_url: {!! json_encode(!empty($gitData['status']['remote_url']) ? $gitData['status']['remote_url'] : 'git@github.com:maccpro/erp.git') !!},
        default_branch: {!! json_encode(($gitData['status']['current_branch'] ?? '') !== 'unknown' ? ($gitData['status']['current_branch'] ?? 'main') : 'main') !!},
        github_token: ''
    },
    disconnectForm: {
        remove_git_folder: false
    },
    pullOptions: {
        remote: 'origin',
        branch: {!! json_encode($gitData['status']['current_branch'] ?? 'main') !!},
        auto_stash: true,
        maintenance_mode: false,
        run_migrations: true,
        run_tenant_migrations: true,
        build_assets: true,
        optimize_cache: true,
        restart_queue: true
    },
    branchForm: {
        branch_name: '',
        base_branch: {!! json_encode($gitData['status']['current_branch'] ?? 'main') !!},
        checkout: true
    },
    allTenants: {!! json_encode($gitData['all_tenants'] ?? []) !!},
    tenantUrlType: 'ssh', // 'ssh' or 'https' for VIP modal
    tenantRepoForm: {
        tenant_id: '',
        git_repository_url: '',
        git_branch: 'main',
        generate_deploy_key: false,
        seed_baseline: false,
        deploy_key_public: null,
        deploy_key_private: null
    },
    checkoutBranchName: '',

    requestAction(title, desc, callback) {
        if (!this.managementEnabled) {
            this.showNotice('error', 'Git operations are disabled by server policy. Deployments must be run via CLI.');
            alert('Git operations are disabled by server policy. Deployments must be run via CLI.');
            return;
        }

        if (this.authRequired) {
            this.pendingActionTitle = title;
            this.pendingActionDesc = desc;
            this.pendingAction = callback;
            this.authPassword = '';
            this.authError = '';
            // Close active action modals first so they do not awkwardly stack underneath
            this.showConnectModal = false;
            this.showDisconnectModal = false;
            this.showNewBranchModal = false;
            this.showConfigureRepoModal = false;
            this.showAuthModal = true;
            this.$nextTick(() => {
                if (this.$refs.authInput) this.$refs.authInput.focus();
            });
        } else {
            if (confirm(desc)) {
                callback();
            }
        }
    },

    async confirmAuthAndExecute() {
        if (!this.authPassword) {
            this.authError = 'Password is required to confirm this operation.';
            return;
        }

        this.gitLoading = true;
        this.authError = '';
        try {
            const res = await fetch('{{ route('super-admin.settings.git.verify-auth') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ password: this.authPassword })
            });

            if (res.status === 401) {
                alert('Your session has expired. Please log in again.');
                window.location.href = '{{ route('super-admin.login') }}';
                return;
            }

            const data = await res.json();
            if (!res.ok || !data.success) {
                this.authError = data.message || 'Invalid password. Operation cancelled.';
                this.gitLoading = false;
                return;
            }

            const action = this.pendingAction;
            this.showAuthModal = false;
            this.authPassword = '';
            this.authError = '';
            this.pendingAction = null;
            this.gitLoading = false;

            if (action && typeof action === 'function') {
                await action();
            }
        } catch (e) {
            this.authError = 'Authentication error: ' + e.message;
            this.gitLoading = false;
        }
    },

    copyDeployKey() {
        if (!this.deployKeyInfo || !this.deployKeyInfo.public_key) return;
        navigator.clipboard.writeText(this.deployKeyInfo.public_key);
        this.copiedKey = true;
        setTimeout(() => { this.copiedKey = false; }, 2500);
    },

    async runGenerateDeployKey(type = 'ed25519') {
        this.requestAction('Generate SSH Deploy Key', 'Generate a new ' + type + ' SSH Deploy Key pair for GitHub integration. Any existing deploy key will be replaced.', async () => {
            this.gitLoading = true;
            this.gitActionTitle = 'Generating SSH Deploy Key...';
            try {
                const res = await fetch('{{ route('super-admin.settings.git.deploy-key.generate') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ type: type })
                });

                if (res.status === 401) {
                    alert('Session expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                if (data.success) {
                    this.deployKeyInfo = {
                        has_key: true,
                        public_key: data.public_key,
                        key_type: data.key_type || type,
                        created_at: 'Just now'
                    };
                    alert(data.message || 'SSH Deploy Key generated successfully!');
                } else {
                    alert(data.message || 'Failed to generate SSH Deploy Key.');
                }
            } catch (e) {
                alert('Request error: ' + e.message);
            } finally {
                this.gitLoading = false;
            }
        });
    },

    async runDeleteDeployKey() {
        this.requestAction('Remove SSH Deploy Key', 'Are you sure you want to delete the active SSH Deploy Key? Remote authentication via SSH will stop working.', async () => {
            this.gitLoading = true;
            try {
                const res = await fetch('{{ route('super-admin.settings.git.deploy-key.delete') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                if (res.status === 401) {
                    alert('Session expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                if (data.success) {
                    this.deployKeyInfo = { has_key: false, public_key: null, key_type: null, created_at: null };
                    alert('Deploy key removed.');
                } else {
                    alert(data.message || 'Failed to delete deploy key.');
                }
            } catch (e) {
                alert('Request error: ' + e.message);
            } finally {
                this.gitLoading = false;
            }
        });
    },

    setConnectProtocol(type) {
        this.urlType = type;
        if (!this.connectForm.remote_url) {
            this.connectForm.remote_url = type === 'ssh' ? 'git@github.com:maccpro/erp.git' : 'https://github.com/maccpro/erp.git';
            return;
        }

        if (type === 'ssh') {
            this.connectForm.remote_url = this.connectForm.remote_url
                .replace(/^https?:\/\/(?:[^@:]+@)?github\.com\//i, 'git@github.com:');
        } else {
            this.connectForm.remote_url = this.connectForm.remote_url
                .replace(/^(?:ssh:\/\/)?git@github\.com[:\/]/i, 'https://github.com/');
        }
    },

    runConnectRepository() {
        if (!this.connectForm.remote_url) {
            this.showNotice('error', 'Repository URL is required.');
            alert('Repository URL is required.');
            return;
        }

        const actionName = (this.connectForm.remote_url) ? 'Update Remote URL' : 'Connect Git Repository';
        this.requestAction(actionName, 'Configure repository remote: ' + this.connectForm.remote_url, async () => {
            this.gitLoading = true;
            this.gitActionTitle = 'Connecting Git Repository...';
            this.gitConsoleOutput = '>> Connecting repository to ' + this.connectForm.remote_url + '...\n';
            this.showConsole = true;
            this.showConnectModal = false;
            this.scrollConsoleIntoView();

            try {
                const res = await fetch('{{ route('super-admin.settings.git.repository.connect') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.connectForm)
                });

                if (res.status === 401) {
                    alert('Session expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                if (data.logs && Array.isArray(data.logs)) {
                    this.gitConsoleOutput = data.logs.join('\n');
                } else {
                    this.gitConsoleOutput = data.message || 'Operation complete.';
                }
                this.scrollConsoleIntoView();

                if (data.success) {
                    this.showNotice('success', 'Repository remote updated successfully! Reloading...');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    this.showNotice('error', data.message || 'Failed to connect repository.');
                    alert(data.message || 'Failed to connect repository.');
                }
            } catch (e) {
                this.gitConsoleOutput += '\n[ERROR] ' + e.message;
                this.showNotice('error', 'Request error: ' + e.message);
            } finally {
                this.gitLoading = false;
            }
        });
    },

    runDisconnectRepository() {
        const mode = this.disconnectForm.remove_git_folder ? 'Completely Purge .git directory' : 'Unlink Remote Origin';
        this.requestAction('Disconnect Git Repository', 'Are you sure you want to proceed with: [' + mode + ']? Project code files will remain untouched.', async () => {
            this.gitLoading = true;
            this.gitActionTitle = 'Disconnecting Repository...';
            this.showDisconnectModal = false;

            try {
                const res = await fetch('{{ route('super-admin.settings.git.repository.disconnect') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.disconnectForm)
                });

                if (res.status === 401) {
                    alert('Session expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                if (data.success) {
                    this.showNotice('success', data.message || 'Repository disconnected successfully.');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    this.showNotice('error', data.message || 'Failed to disconnect repository.');
                    alert(data.message || 'Failed to disconnect repository.');
                }
            } catch (e) {
                this.showNotice('error', 'Request error: ' + e.message);
                alert('Request error: ' + e.message);
            } finally {
                this.gitLoading = false;
            }
        });
    },

    // API callers
    async runFetch() {
        this.gitLoading = true;
        this.gitActionTitle = 'Fetching Remote Origin...';
        this.showNotice('info', 'Connecting to remote Git repository and fetching latest references...', 4000);
        try {
            const res = await fetch('{{ route('super-admin.settings.git.fetch') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ remote: 'origin' })
            });

            if (res.status === 401) {
                alert('Your session has expired. Please log in again.');
                window.location.href = '{{ route('super-admin.login') }}';
                return;
            }

            const data = await res.json();
            this.gitConsoleOutput = data.output || data.message || 'Fetch operation complete.';
            this.showConsole = true;
            this.scrollConsoleIntoView();

            if (data.success) {
                this.showNotice('success', data.message || "Successfully fetched latest refs from remote 'origin'. Reloading status...", 3000);
                setTimeout(() => window.location.reload(), 1500);
            } else {
                this.showNotice('error', data.message || "Failed to fetch from remote origin. See output below.", 8000);
            }
        } catch (e) {
            this.gitConsoleOutput = 'Network or request error: ' + e.message;
            this.showConsole = true;
            this.scrollConsoleIntoView();
            this.showNotice('error', 'Network or request error: ' + e.message, 8000);
        } finally {
            this.gitLoading = false;
        }
    },

    async runPull() {
        this.requestAction('Git Pull & Deployment Pipeline', 'Execute automated Git Pull, database migrations, and queue worker restarts on branch [' + this.pullOptions.branch + ']', async () => {
            this.gitLoading = true;
            this.gitActionTitle = 'Executing Git Pull Pipeline...';
            this.gitConsoleOutput = '>> Starting deployment pipeline...\n';
            this.showConsole = true;

            try {
                const res = await fetch('{{ route('super-admin.settings.git.pull') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.pullOptions)
                });

                if (res.status === 401) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                if (data.logs && Array.isArray(data.logs)) {
                    this.gitConsoleOutput = data.logs.join('\n');
                } else {
                    this.gitConsoleOutput = data.message || 'Pull complete.';
                }
            } catch (e) {
                this.gitConsoleOutput += '\n[ERROR] Request failed: ' + e.message;
            } finally {
                this.gitLoading = false;
            }
        });
    },

    async runCheckout(branch) {
        this.requestAction('Switch Branch Checkout', 'Switch active working branch to [' + branch + ']. Local modifications will be stashed safely.', async () => {
            this.gitLoading = true;
            this.gitActionTitle = 'Switching branch to ' + branch + '...';
            try {
                const res = await fetch('{{ route('super-admin.settings.git.checkout') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ branch: branch, stash_before_checkout: true })
                });

                if (res.status === 401) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                this.gitConsoleOutput = data.output || data.message;
                this.showConsole = true;
                if (data.success) {
                    setTimeout(() => window.location.reload(), 1200);
                }
            } catch (e) {
                this.gitConsoleOutput = 'Error: ' + e.message;
                this.showConsole = true;
            } finally {
                this.gitLoading = false;
            }
        });
    },

    async runDiscard() {
        this.requestAction('Discard Changes (CRITICAL)', 'CAUTION: Discard all uncommitted changes in the working directory. This action cannot be undone!', async () => {
            this.gitLoading = true;
            this.gitActionTitle = 'Discarding working tree changes...';
            try {
                const res = await fetch('{{ route('super-admin.settings.git.discard') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                if (res.status === 401) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                this.gitConsoleOutput = data.output || data.message;
                this.showConsole = true;
                if (data.success) {
                    setTimeout(() => window.location.reload(), 1200);
                }
            } catch (e) {
                this.gitConsoleOutput = 'Error: ' + e.message;
                this.showConsole = true;
            } finally {
                this.gitLoading = false;
            }
        });
    },

    async runDeployTenant(tenantId) {
        this.requestAction('Deploy VIP Dedicated Server', 'Deploy latest code archive for tenant [' + tenantId + '] to their dedicated server via SSH/SFTP.', async () => {
            this.gitLoading = true;
            this.gitActionTitle = 'Deploying Tenant ' + tenantId + '...';
            try {
                const res = await fetch('{{ route('super-admin.settings.git.tenants.deploy') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ tenant_id: tenantId })
                });

                if (res.status === 401) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                this.gitConsoleOutput = data.output || data.message;
                this.showConsole = true;
            } catch (e) {
                this.gitConsoleOutput = 'Deployment error: ' + e.message;
                this.showConsole = true;
            } finally {
                this.gitLoading = false;
            }
        });
    },

    openConnectTenantRepo(targetTenantId = null) {
        let tenant = null;
        if (targetTenantId) {
            tenant = this.allTenants.find(t => t.id === targetTenantId);
        }

        const tenantId = tenant ? tenant.id : '';
        const repoUrl = tenant && tenant.git_repository_url ? tenant.git_repository_url : '';
        this.tenantUrlType = repoUrl.startsWith('https://') ? 'https' : 'ssh';

        this.tenantRepoForm = {
            tenant_id: tenantId,
            name: '',
            git_repository_url: repoUrl || '',
            git_branch: tenant && tenant.git_branch ? tenant.git_branch : 'main',
            generate_deploy_key: false,
            seed_baseline: false,
            notes: '',
            deploy_key_public: tenant && tenant.git_deploy_key_public ? tenant.git_deploy_key_public : null,
            deploy_key_private: null
        };
        this.showConfigureRepoModal = true;
    },

    openConfigureTenantRepo(tb) {
        if (typeof tb === 'object' && tb) {
            const tenantId = tb.tenant_id || '';
            this.tenantUrlType = (tb.git_repository_url && tb.git_repository_url.startsWith('https://')) ? 'https' : 'ssh';
            this.tenantRepoForm = {
                tenant_id: tenantId,
                name: tb.name || '',
                git_repository_url: tb.git_repository_url || '',
                git_branch: tb.git_branch || 'main',
                generate_deploy_key: !tb.has_deploy_key,
                seed_baseline: false,
                notes: '',
                deploy_key_public: tb.git_deploy_key_public || null,
                deploy_key_private: null
            };
            this.showConfigureRepoModal = true;
        } else {
            this.openConnectTenantRepo(tb);
        }
    },

    onTenantSelected() {
        if (!this.tenantRepoForm.tenant_id) {
            this.tenantRepoForm.git_branch = 'main';
            this.tenantRepoForm.deploy_key_public = null;
            this.tenantRepoForm.deploy_key_private = null;
            this.tenantRepoForm.generate_deploy_key = false;
            return;
        }

        const tenant = this.allTenants.find(t => t.id === this.tenantRepoForm.tenant_id);
        if (tenant) {
            if (tenant.has_repo && tenant.git_repository_url) {
                this.tenantRepoForm.git_repository_url = tenant.git_repository_url;
                this.tenantUrlType = tenant.git_repository_url.startsWith('https://') ? 'https' : 'ssh';
            } else {
                this.setTenantConnectProtocol(this.tenantUrlType);
            }
            this.tenantRepoForm.git_branch = tenant.git_branch || 'main';
            this.tenantRepoForm.deploy_key_public = tenant.git_deploy_key_public || null;
            this.tenantRepoForm.deploy_key_private = null;
            this.tenantRepoForm.generate_deploy_key = !tenant.has_deploy_key;
        }
    },

    setTenantConnectProtocol(type) {
        this.tenantUrlType = type;
        const tenantId = this.tenantRepoForm.tenant_id || 'client';
        if (type === 'ssh') {
            if (!this.tenantRepoForm.git_repository_url || this.tenantRepoForm.git_repository_url.startsWith('https://github.com')) {
                this.tenantRepoForm.git_repository_url = 'git@github.com:maccpro/' + tenantId + '-erp.git';
            }
        } else {
            if (!this.tenantRepoForm.git_repository_url || this.tenantRepoForm.git_repository_url.startsWith('git@github.com')) {
                this.tenantRepoForm.git_repository_url = 'https://github.com/maccpro/' + tenantId + '-erp.git';
            }
        }
    },

    async generateModalDeployKey() {
        this.requestAction('Generate SSH Deploy Key', 'Generate a new dedicated Ed25519 SSH Deploy Key pair for this VIP repository?', async () => {
            this.modalKeyLoading = true;
            try {
                const res = await fetch('{{ route('super-admin.settings.git.tenants.generate-key') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        key_type: 'ed25519',
                        tenant_id: this.tenantRepoForm.tenant_id || null
                    })
                });

                if (res.status === 401) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                if (data.success && data.public_key) {
                    this.tenantRepoForm.deploy_key_public = data.public_key;
                    this.tenantRepoForm.deploy_key_private = data.private_key || null;
                    this.tenantRepoForm.generate_deploy_key = false;
                } else {
                    alert(data.message || 'Failed to generate deploy key.');
                }
            } catch (e) {
                alert('Error generating key: ' + e.message);
            } finally {
                this.modalKeyLoading = false;
            }
        });
    },

    async runConfigureTenantRepo() {
        if (!this.tenantRepoForm.git_repository_url) {
            alert('Dedicated Git repository URL is required.');
            return;
        }

        const isPool = !this.tenantRepoForm.tenant_id;
        const confirmTitle = isPool ? 'Save to VIP Repository Pool' : 'Connect VIP Dedicated Repository';
        const confirmMsg = isPool
            ? 'Add this dedicated Git repository to the Central VIP Available Repositories Pool? It will be ready to link when creating new tenants.'
            : 'Link dedicated Git repository for tenant [' + this.tenantRepoForm.tenant_id + ']? Outbound-only: core updates will be seeded to client repository and deployed to client VPS.';

        this.requestAction(confirmTitle, confirmMsg, async () => {
            this.gitLoading = true;
            this.gitActionTitle = isPool ? 'Saving to VIP Pool...' : 'Configuring Tenant Repository...';
            try {
                const res = await fetch('{{ route('super-admin.settings.git.tenants.configure-repo') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.tenantRepoForm)
                });

                if (res.status === 401) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                this.showConfigureRepoModal = false;
                this.gitConsoleOutput = data.output || data.message;
                this.showConsole = true;
                if (data.success) {
                    localStorage.setItem('git_active_subsection', 'tenants');
                    window.location.hash = 'git-tenants';
                    setTimeout(() => window.location.reload(), 1200);
                }
            } catch (e) {
                alert('Configuration error: ' + e.message);
            } finally {
                this.gitLoading = false;
            }
        });
    },

    async runSeedTenantRepo(tenantId, repoId = null) {
        const targetDesc = tenantId ? ('tenant [' + tenantId + ']') : ('VIP repository [' + (repoId || 'pool') + ']');
        this.requestAction('Push Core Baseline', 'Seed current core SaaS codebase baseline to ' + targetDesc + ' dedicated repository?', async () => {
            this.gitLoading = true;
            this.gitActionTitle = 'Seeding Core Codebase...';
            try {
                const payload = {};
                if (tenantId) payload.tenant_id = tenantId;
                if (repoId) payload.repository_id = repoId;

                const res = await fetch('{{ route('super-admin.settings.git.tenants.seed-core') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                if (res.status === 401) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                this.gitConsoleOutput = data.output || data.message;
                this.showConsole = true;
                if (data.success) {
                    localStorage.setItem('git_active_subsection', 'tenants');
                    window.location.hash = 'git-tenants';
                    setTimeout(() => window.location.reload(), 1500);
                }
            } catch (e) {
                alert('Seeding error: ' + e.message);
            } finally {
                this.gitLoading = false;
            }
        });
    },

    async runGenerateTenantKey(tenantId, repoId = null) {
        const targetDesc = tenantId ? ('tenant [' + tenantId + ']') : ('VIP repository [' + (repoId || 'pool') + ']');
        this.requestAction('Generate Dedicated Deploy Key', 'Generate a new dedicated SSH deploy key specifically for ' + targetDesc + '?', async () => {
            this.gitLoading = true;
            try {
                const payload = { key_type: 'ed25519' };
                if (tenantId) payload.tenant_id = tenantId;
                if (repoId) payload.repository_id = repoId;

                const res = await fetch('{{ route('super-admin.settings.git.tenants.generate-key') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                if (res.status === 401) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                if (data.success) {
                    if (tenantId && this.tenantRepoForm.tenant_id === tenantId) {
                        this.tenantRepoForm.deploy_key_public = data.public_key;
                    }
                    localStorage.setItem('git_active_subsection', 'tenants');
                    window.location.hash = 'git-tenants';
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to generate key.');
                }
            } catch (e) {
                alert('Error generating key: ' + e.message);
            } finally {
                this.gitLoading = false;
            }
        });
    },

    async runDeleteTenantRepo(tenantId, repoId = null, label = '') {
        const targetDesc = tenantId ? ('tenant [' + tenantId + ']') : ('VIP pool repository [' + (label || repoId || 'item') + ']');
        const confirmMsg = tenantId
            ? 'Are you sure you want to disconnect and remove dedicated Git repository configuration from ' + targetDesc + '? (Remote GitHub codebase will remain safe)'
            : 'Are you sure you want to permanently delete ' + targetDesc + ' from the VIP Repository Pool?';

        this.requestAction('Delete Dedicated Repository', confirmMsg, async () => {
            this.gitLoading = true;
            this.gitActionTitle = 'Deleting Repository Configuration...';
            try {
                const payload = {};
                if (tenantId) payload.tenant_id = tenantId;
                if (repoId) payload.repository_id = repoId;

                const res = await fetch('{{ route('super-admin.settings.git.tenants.delete-repo') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                if (res.status === 401) {
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '{{ route('super-admin.login') }}';
                    return;
                }

                const data = await res.json();
                if (data.requires_auth) {
                    this.showAuthModal = true;
                    this.authError = data.message;
                    return;
                }

                if (data.success) {
                    localStorage.setItem('git_active_subsection', 'tenants');
                    window.location.hash = 'git-tenants';
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to delete repository configuration.');
                }
            } catch (e) {
                alert('Error deleting repository: ' + e.message);
            } finally {
                this.gitLoading = false;
            }
        });
    },

    copyText(text, alertMsg) {
        if (!text) return;
        navigator.clipboard.writeText(text);
        alert(alertMsg || 'Copied to clipboard.');
    },

    copyConsole() {
        navigator.clipboard.writeText(this.gitConsoleOutput);
        alert('Console output copied to clipboard.');
    }
    };
}

if (window.Alpine) {
    Alpine.data('gitManagementApp', gitManagementApp);
} else {
    document.addEventListener('alpine:init', () => {
        Alpine.data('gitManagementApp', gitManagementApp);
    });
}
</script>

<div x-data="gitManagementApp()" class="space-y-6">

    <!-- Policy Notice Banner when Git operations are disabled -->
    @if(!($gitData['status']['management_enabled'] ?? config('superadmin.git_management_enabled', true)))
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex items-start gap-3 text-amber-900">
            <i class="fas fa-lock text-amber-600 text-lg mt-0.5"></i>
            <div class="text-xs">
                <span class="font-bold">Git Mutating Operations Disabled by Server Policy:</span>
                <p class="mt-0.5 text-amber-800">Direct Git pulls, checkouts, and branch mutations via the web UI are disabled in your environment configuration (<code class="font-mono bg-amber-100 px-1 py-0.5 rounded">GIT_MANAGEMENT_ENABLED=false</code>). Repository status is read-only.</p>
            </div>
        </div>
    @endif

    <!-- Section Header & Navigation Pills -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-100">
        <div>
            <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                <i class="fab fa-git-alt text-orange-500 text-xl"></i>
                <span>Enterprise Git Deployment &amp; Branch Hub</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Central repository orchestration, automated deployment pipelines, and isolated VIP tenant codebases.</p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <div class="bg-slate-100 p-1 rounded-xl flex items-center space-x-1 border border-slate-200 text-xs">
                <button type="button" @click="switchSubSection('central')"
                        :class="activeSubSection === 'central' ? 'bg-white text-orange-600 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        class="px-3.5 py-1.5 rounded-lg transition duration-150 flex items-center space-x-1.5">
                    <i class="fas fa-server text-[11px]"></i>
                    <span>Central Repository</span>
                </button>
                <button type="button" @click="switchSubSection('tenants')"
                        :class="activeSubSection === 'tenants' ? 'bg-white text-orange-600 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        class="px-3.5 py-1.5 rounded-lg transition duration-150 flex items-center space-x-1.5">
                    <i class="fas fa-crown text-amber-500 text-[11px]"></i>
                    <span>VIP Dedicated Repositories</span>
                    @if(($gitData['tenant_branches'] ?? collect())->count() > 0)
                        <span class="px-1.5 py-0.2 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">
                            {{ ($gitData['tenant_branches'] ?? collect())->count() }}
                        </span>
                    @endif
                </button>
            </div>

            <!-- Central Sub-Section Actions -->
            <template x-if="activeSubSection === 'central'">
                <div class="flex items-center space-x-2">
                    <button type="button" @click="showConnectModal = true" :disabled="gitLoading"
                            class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition duration-150 flex items-center space-x-1.5 shrink-0"
                            title="{{ ($gitData['status']['is_git'] ?? false) ? 'Edit Remote URL' : 'Connect Repository' }}">
                        <i class="fas fa-plug text-[11px] text-blue-500"></i>
                        <span>{{ ($gitData['status']['is_git'] ?? false) && ($gitData['status']['remote_url'] ?? false) ? 'Edit Remote' : 'Connect Repo' }}</span>
                    </button>

                    @if($gitData['status']['is_git'] ?? false)
                        <button type="button" @click="showDisconnectModal = true" :disabled="gitLoading"
                                class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition duration-150 flex items-center space-x-1.5 shrink-0"
                                title="Disconnect Repository">
                            <i class="fas fa-unlink text-[11px]"></i>
                            <span>Disconnect</span>
                        </button>
                    @endif

                    <button type="button" @click="runFetch()" :disabled="gitLoading"
                            class="px-3.5 py-2 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 text-xs font-bold transition duration-150 flex items-center space-x-1.5 shrink-0">
                        <i class="fas fa-arrows-rotate" :class="gitLoading ? 'fa-spin text-orange-500' : ''"></i>
                        <span>Fetch Origin</span>
                    </button>
                </div>
            </template>

            <!-- VIP Sub-Section Actions -->
            <template x-if="activeSubSection === 'tenants'">
                <div class="flex items-center space-x-2">
                    <button type="button" @click="openConnectTenantRepo()" :disabled="gitLoading"
                            class="px-3.5 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-xs transition duration-150 flex items-center space-x-1.5 shrink-0"
                            title="Connect Dedicated Repository for VIP Tenant">
                        <i class="fas fa-plus text-[11px]"></i>
                        <span>Connect VIP Repo</span>
                    </button>
                </div>
            </template>
        </div>
    </div>

    <!-- Live Operational Toast Notice -->
    <div x-show="gitNotice.show" x-cloak x-transition
         :class="{
            'bg-emerald-50 border-emerald-300 text-emerald-900': gitNotice.type === 'success',
            'bg-rose-50 border-rose-300 text-rose-900': gitNotice.type === 'error',
            'bg-blue-50 border-blue-300 text-blue-900': gitNotice.type === 'info'
         }"
         class="p-4 rounded-2xl border text-xs font-semibold flex items-center justify-between shadow-xs transition duration-200">
        <div class="flex items-center space-x-2.5">
            <template x-if="gitNotice.type === 'success'">
                <i class="fas fa-circle-check text-emerald-600 text-base"></i>
            </template>
            <template x-if="gitNotice.type === 'error'">
                <i class="fas fa-circle-xmark text-rose-600 text-base"></i>
            </template>
            <template x-if="gitNotice.type === 'info'">
                <i class="fas fa-circle-info text-blue-600 text-base"></i>
            </template>
            <span x-text="gitNotice.message" class="leading-relaxed"></span>
        </div>
        <button type="button" @click="gitNotice.show = false" class="text-slate-400 hover:text-slate-600 p-1">
            <i class="fas fa-times text-xs"></i>
        </button>
    </div>

    <!-- Repository Uninitialized / Disconnected Alert Banner -->
    @if(!($gitData['status']['is_git'] ?? false) || !($gitData['status']['remote_url'] ?? false))
        <div class="bg-linear-to-r from-orange-500/10 via-amber-500/10 to-transparent border border-orange-200 rounded-2xl p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start space-x-3.5">
                <div class="w-10 h-10 rounded-xl bg-orange-500 text-white flex items-center justify-center text-lg shadow-sm shadow-orange-500/20 shrink-0">
                    <i class="fab fa-git-alt"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Connect Your Git Repository for Automated Deployments</h3>
                    <p class="text-xs text-slate-600 mt-0.5">Link your GitHub repository via SSH Deploy Key (recommended) or HTTPS to pull updates, deploy branches, and synchronize code seamlessly.</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="showConnectModal = true"
                        class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-xs transition flex items-center space-x-2">
                    <i class="fas fa-plus text-[11px]"></i>
                    <span>Connect Git Repository</span>
                </button>
            </div>
        </div>
    @endif

    <!-- SSH Deploy Key & GitHub Integration Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-key text-amber-500"></i>
                    <span>SSH Deploy Key (GitHub Enterprise Integration)</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Use this dedicated SSH Deploy Key to authorize this server on GitHub with read-only access.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="https://github.com/maccpro/erp/settings/keys" target="_blank" rel="noopener noreferrer"
                   class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition flex items-center space-x-1.5 shadow-2xs">
                    <i class="fab fa-github text-[13px]"></i>
                    <span>GitHub Deploy Keys</span>
                    <i class="fas fa-external-link-alt text-[9px] opacity-70"></i>
                </a>
                <template x-if="!deployKeyInfo || !deployKeyInfo.has_key">
                    <button type="button" @click="runGenerateDeployKey('ed25519')" :disabled="gitLoading"
                            class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-2xs transition flex items-center space-x-1">
                        <i class="fas fa-magic text-[11px]"></i>
                        <span>Generate Deploy Key</span>
                    </button>
                </template>
                <template x-if="deployKeyInfo && deployKeyInfo.has_key">
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="runGenerateDeployKey('ed25519')" :disabled="gitLoading"
                                class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition" title="Regenerate Key">
                            <i class="fas fa-arrows-rotate text-[11px]"></i>
                        </button>
                        <button type="button" @click="runDeleteDeployKey()" :disabled="gitLoading"
                                class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition" title="Delete Key">
                            <i class="fas fa-trash-alt text-[11px]"></i>
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <template x-if="deployKeyInfo && deployKeyInfo.has_key">
            <div class="space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-500">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="font-bold text-slate-700">Public Deploy Key Active</span>
                        <span>(<span x-text="deployKeyInfo.key_type || 'Ed25519'"></span>)</span>
                    </span>
                    <button type="button" @click="copyDeployKey()"
                            class="text-orange-600 hover:text-orange-700 font-bold flex items-center space-x-1 transition text-xs">
                        <i class="fas" :class="copiedKey ? 'fa-check text-emerald-600' : 'fa-copy'"></i>
                        <span x-text="copiedKey ? 'Copied to Clipboard!' : 'Copy Public Key'"></span>
                    </button>
                </div>
                <div class="relative">
                    <textarea readonly x-text="deployKeyInfo.public_key" rows="2"
                              class="w-full rounded-xl bg-slate-50 border-slate-200 text-[11px] font-mono text-slate-800 focus:ring-0 focus:border-slate-300 resize-none p-2.5"></textarea>
                </div>
                <div class="p-2.5 bg-blue-50 border border-blue-100 rounded-xl text-blue-800 text-[11px] flex items-start gap-2">
                    <i class="fas fa-info-circle text-blue-500 mt-0.5 shrink-0"></i>
                    <div>
                        <span><strong>Setup Instructions:</strong> Go to <a href="https://github.com/maccpro/erp/settings/keys" target="_blank" class="underline font-bold">GitHub Repository &gt; Settings &gt; Deploy Keys</a>, click <strong>"Add deploy key"</strong>, paste this public key, and leave "Allow write access" unchecked for secure read-only deployments. Then connect your repo using the SSH URL (<code class="font-mono bg-blue-100 px-1 py-0.5 rounded text-[10px]">git@github.com:maccpro/erp.git</code>).</span>
                    </div>
                </div>
            </div>
        </template>

        <template x-if="!deployKeyInfo || !deployKeyInfo.has_key">
            <div class="p-3 bg-amber-50/60 border border-amber-200/70 rounded-xl text-amber-900 text-xs flex items-center justify-between gap-3">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-shield-cat text-amber-600 text-base"></i>
                    <span>No SSH Deploy Key found. Click <strong>Generate Deploy Key</strong> to create a dedicated Ed25519 key pair for GitHub.</span>
                </div>
                <button type="button" @click="runGenerateDeployKey('ed25519')" :disabled="gitLoading"
                        class="px-3.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shrink-0 transition">
                    Generate Key
                </button>
            </div>
        </template>
    </div>

    <!-- Repository Health & Metric Stats Bar -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Active Branch -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs hover:border-orange-300 transition duration-150">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Current Branch</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse mr-1"></span>Active
                </span>
            </div>
            <div class="text-base font-extrabold text-slate-900 truncate flex items-center space-x-1.5">
                <i class="fas fa-code-branch text-orange-500 text-sm"></i>
                <span class="truncate font-mono">{{ $gitData['status']['current_branch'] ?? 'HEAD' }}</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1 truncate">
                Upstream: {{ $gitData['status']['upstream_branch'] ?? 'origin/'.($gitData['status']['current_branch'] ?? 'main') }}
            </p>
        </div>

        <!-- Card 2: Sync Status -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs hover:border-orange-300 transition duration-150">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Upstream Sync</span>
                @if(($gitData['status']['behind_count'] ?? 0) > 0)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                        Updates Ready
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        In Sync
                    </span>
                @endif
            </div>
            <div class="text-sm font-bold text-slate-800 flex items-center space-x-2">
                @if(($gitData['status']['behind_count'] ?? 0) > 0)
                    <span class="text-amber-600 font-extrabold">{{ $gitData['status']['behind_count'] }} commit(s) behind</span>
                @elseif(($gitData['status']['ahead_count'] ?? 0) > 0)
                    <span class="text-blue-600 font-extrabold">{{ $gitData['status']['ahead_count'] }} commit(s) ahead</span>
                @else
                    <span class="text-emerald-600 font-semibold flex items-center">
                        <i class="fas fa-check-circle mr-1"></i>Up to date with remote
                    </span>
                @endif
            </div>
            <p class="text-[11px] text-slate-400 mt-1 truncate">
                Remote: {{ $gitData['status']['remote_url'] ?? 'Configured' }}
            </p>
        </div>

        <!-- Card 3: Working Tree Status -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs hover:border-orange-300 transition duration-150">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Working Tree</span>
                @if($gitData['status']['is_clean'] ?? true)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        Clean
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                        {{ $gitData['status']['dirty_count'] ?? 0 }} Modified
                    </span>
                @endif
            </div>
            <div class="text-sm font-bold text-slate-800">
                @if($gitData['status']['is_clean'] ?? true)
                    <span class="text-emerald-600 font-semibold"><i class="fas fa-leaf mr-1"></i>No uncommitted files</span>
                @else
                    <div class="flex items-center justify-between">
                        <span class="text-rose-600 font-extrabold">{{ $gitData['status']['dirty_count'] }} dirty file(s)</span>
                        <button type="button" @click="runDiscard()" class="text-[11px] text-rose-600 underline hover:text-rose-800 font-bold">Discard</button>
                    </div>
                @endif
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Ready for safe Git operations</p>
        </div>

        <!-- Card 4: VIP Tenant Repositories Count -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs hover:border-orange-300 transition duration-150">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">VIP Dedicated Repos</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800">
                    Isolated
                </span>
            </div>
            <div class="text-base font-extrabold text-slate-900 flex items-center space-x-1.5">
                <i class="fas fa-building-user text-purple-600"></i>
                <span>{{ ($gitData['tenant_branches'] ?? collect())->count() }} Client(s)</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1 truncate">Dedicated enterprise client repositories</p>
        </div>
    </div>

    <!-- Live Execution Console / Terminal (Dark) -->
    <div id="gitTerminalConsole" x-show="showConsole" x-cloak class="rounded-2xl bg-slate-950 border border-slate-800 shadow-xl overflow-hidden animate-fade-in">
        <div class="bg-slate-900 px-4 py-2.5 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <div class="flex space-x-1.5">
                    <span class="w-3 h-3 rounded-full bg-rose-500/80 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-amber-500/80 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-emerald-500/80 inline-block"></span>
                </div>
                <span class="text-xs font-mono text-slate-300 ml-2 font-bold" x-text="gitActionTitle || 'Terminal Execution Output'"></span>
            </div>
            <div class="flex items-center space-x-2">
                <button type="button" @click="copyConsole()" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-mono transition">
                    <i class="fas fa-copy mr-1"></i>Copy
                </button>
                <button type="button" @click="showConsole = false" class="text-slate-400 hover:text-white text-xs px-2 py-1">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <pre class="p-4 text-xs font-mono text-emerald-400 max-h-72 overflow-y-auto whitespace-pre-wrap select-all leading-relaxed" x-text="gitConsoleOutput"></pre>
    </div>

    <!-- ========================================== -->
    <!-- SUB-SECTION 1: Central Git & Pull Engine   -->
    <!-- ========================================== -->
    <div x-show="activeSubSection === 'central'" class="space-y-6 animate-fade-in">

        <!-- Deployment & Git Pull Hub Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <!-- Modern Enterprise Clean Surface Header -->
            <div class="p-5 sm:p-6 border-b border-slate-200 bg-white">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-orange-50 text-orange-700 border border-orange-200 text-[10px] font-bold uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-orange-500 mr-1.5"></span>
                                Central Deployment
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px] border border-slate-200">
                                <i class="fas fa-code-branch text-slate-400 mr-1.5 text-[10px]"></i>
                                Target: <strong class="ml-1 text-slate-900">{{ $gitData['status']['current_branch'] ?? 'main' }}</strong>
                            </span>
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-rocket text-orange-500"></i>
                            <span>Automated Git Pull &amp; Deployment Pipeline</span>
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Execute safe zero-downtime updates from remote Git with automatic migrations, cache warmups, and worker restarts.
                        </p>
                    </div>

                    <button type="button" @click="runPull()" :disabled="gitLoading"
                            class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 active:bg-orange-700 text-white font-bold text-xs shadow-xs hover:shadow transition duration-150 shrink-0 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas" :class="gitLoading ? 'fa-spinner fa-spin mr-2' : 'fa-cloud-arrow-down mr-2'"></i>
                        <span>Execute Git Pull &amp; Deploy</span>
                    </button>
                </div>
            </div>

            <!-- Pipeline Options Configurator -->
            <div class="p-5 sm:p-6 bg-slate-50/70 border-b border-slate-200">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-3 flex items-center">
                    <i class="fas fa-sliders text-orange-500 mr-2"></i>Post-Pull Automation Pipeline Hooks
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <!-- Option 1: Stash -->
                    <label class="flex items-start space-x-3 p-3.5 rounded-xl bg-white border border-slate-200 hover:border-orange-300 cursor-pointer transition shadow-2xs">
                        <input type="checkbox" x-model="pullOptions.auto_stash" class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Auto-Stash Changes</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Stash local modified files before pulling to prevent merge blocks.</span>
                        </div>
                    </label>

                    <!-- Option 2: Maintenance Mode -->
                    <label class="flex items-start space-x-3 p-3.5 rounded-xl bg-white border border-slate-200 hover:border-orange-300 cursor-pointer transition shadow-2xs">
                        <input type="checkbox" x-model="pullOptions.maintenance_mode" class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Maintenance Mode</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Briefly put site in 503 maintenance mode during migration and pull.</span>
                        </div>
                    </label>

                    <!-- Option 3: Central Migrations -->
                    <label class="flex items-start space-x-3 p-3.5 rounded-xl bg-white border border-slate-200 hover:border-orange-300 cursor-pointer transition shadow-2xs">
                        <input type="checkbox" x-model="pullOptions.run_migrations" class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Central Migrations</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Executes <code>php artisan migrate --force --database=central</code>.</span>
                        </div>
                    </label>

                    <!-- Option 4: Tenant Migrations -->
                    <label class="flex items-start space-x-3 p-3.5 rounded-xl bg-white border border-slate-200 hover:border-orange-300 cursor-pointer transition shadow-2xs">
                        <input type="checkbox" x-model="pullOptions.run_tenant_migrations" class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Tenant Migrations</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Executes <code>php artisan tenants:migrate --force</code>.</span>
                        </div>
                    </label>

                    <!-- Option 5: Build Frontend Assets -->
                    <label class="flex items-start space-x-3 p-3.5 rounded-xl bg-white border border-slate-200 hover:border-orange-300 cursor-pointer transition shadow-2xs">
                        <input type="checkbox" x-model="pullOptions.build_assets" class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Build Frontend Assets</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Executes <code>npm run build</code> (compiles Vite CSS/JS assets).</span>
                        </div>
                    </label>

                    <!-- Option 6: Optimize Cache -->
                    <label class="flex items-start space-x-3 p-3.5 rounded-xl bg-white border border-slate-200 hover:border-orange-300 cursor-pointer transition shadow-2xs">
                        <input type="checkbox" x-model="pullOptions.optimize_cache" class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Clear &amp; Optimize</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Clears stale cache and re-caches config/routes/views.</span>
                        </div>
                    </label>

                    <!-- Option 7: Restart Queue -->
                    <label class="flex items-start space-x-3 p-3.5 rounded-xl bg-white border border-slate-200 hover:border-orange-300 cursor-pointer transition shadow-2xs">
                        <input type="checkbox" x-model="pullOptions.restart_queue" class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Restart Queue Workers</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Signals background workers to reload new code.</span>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Central Branches Management Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="fas fa-code-fork text-blue-500"></i>
                        <span>Central Branches</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Switch active working branches or create feature/hotfix branches.</p>
                </div>
                <button type="button" @click="showNewBranchModal = true"
                        class="px-3.5 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition flex items-center space-x-1.5 self-start">
                    <i class="fas fa-plus text-[11px]"></i>
                    <span>Create New Branch</span>
                </button>
            </div>

            <!-- Branch Table -->
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] font-bold">
                            <th class="py-2.5 px-3">Branch Name</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Upstream</th>
                            <th class="py-2.5 px-3">Latest Commit</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @forelse($gitData['branches']['local'] ?? [] as $b)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-3">
                                    <div class="flex items-center space-x-2">
                                        <i class="fas fa-code-branch text-slate-400"></i>
                                        <span class="font-bold text-slate-900">{{ $b['name'] }}</span>
                                        @if($b['is_current'] ?? false)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 font-sans">Active</span>
                                        @endif
                                        @if($b['is_protected'] ?? false)
                                            <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-slate-100 text-slate-600 font-sans">Protected</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3 font-sans text-slate-600">
                                    {{ ($b['is_current'] ?? false) ? 'Checked Out' : 'Available' }}
                                </td>
                                <td class="py-3 px-3 text-slate-500 truncate max-w-[140px]">
                                    {{ $b['upstream'] ?: 'None' }}
                                </td>
                                <td class="py-3 px-3 text-slate-700">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-mono text-[11px]">{{ $b['commit_hash'] }}</span>
                                    <span class="font-sans text-[11px] text-slate-500 ml-1.5 truncate inline-block max-w-[200px] align-middle">{{ $b['subject'] }}</span>
                                </td>
                                <td class="py-3 px-3 text-right font-sans space-x-2">
                                    @if(!($b['is_current'] ?? false))
                                        <button type="button" @click="runCheckout('{{ $b['name'] }}')"
                                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-orange-100 hover:text-orange-700 text-slate-700 text-xs font-semibold transition">
                                            Switch
                                        </button>
                                        @if(!($b['is_protected'] ?? false))
                                            <form method="POST" action="{{ route('super-admin.settings.git.branch.delete') }}" class="inline" onsubmit="return confirm('Delete branch [{{ $b['name'] }}]?');">
                                                @csrf
                                                <input type="hidden" name="branch_name" value="{{ $b['name'] }}">
                                                <button type="submit" class="p-1 text-slate-400 hover:text-rose-600 transition" title="Delete Branch">
                                                    <i class="fas fa-trash-can text-xs"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400 italic">Current</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-slate-400 font-sans">No local branches found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Commit Changelog Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-6">
            <h3 class="text-sm font-bold text-slate-900 mb-1 flex items-center gap-2">
                <i class="fas fa-history text-slate-500"></i>
                <span>Recent Commit History (Active Branch)</span>
            </h3>
            <p class="text-xs text-slate-500 mb-4">Last 20 commits deployed or committed on current branch.</p>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] font-bold">
                            <th class="py-2 px-3">Hash</th>
                            <th class="py-2 px-3">Commit Message</th>
                            <th class="py-2 px-3">Author</th>
                            <th class="py-2 px-3 text-right">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($gitData['recent_commits'] ?? [] as $c)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-2.5 px-3 font-mono font-bold text-orange-600">
                                    <span class="px-1.5 py-0.5 rounded bg-orange-50 border border-orange-200">{{ $c['short_hash'] }}</span>
                                </td>
                                <td class="py-2.5 px-3 font-medium text-slate-900 max-w-[340px] truncate">
                                    {{ $c['message'] }}
                                </td>
                                <td class="py-2.5 px-3 text-slate-500">
                                    <div class="flex items-center space-x-1.5">
                                        <div class="w-5 h-5 rounded-full bg-slate-200 flex items-center justify-center text-[10px] font-bold text-slate-700">
                                            {{ substr($c['author_name'] ?? 'U', 0, 1) }}
                                        </div>
                                        <span>{{ $c['author_name'] }}</span>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right text-slate-400 font-mono text-[11px]">
                                    {{ $c['relative_date'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-slate-400">No recent commits found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- ============================================== -->
    <!-- SUB-SECTION 2: VIP Tenant Dedicated Repositories -->
    <!-- ============================================== -->
    <div x-show="activeSubSection === 'tenants'" x-cloak class="space-y-6 animate-fade-in">
        <div class="bg-white rounded-2xl border border-purple-200 shadow-xs p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-purple-100">
                <div>
                    <div class="flex items-center space-x-2">
                        <span class="px-2 py-0.5 rounded-full bg-purple-600 text-[10px] font-extrabold uppercase tracking-wider text-white">Enterprise Bespoke Repositories</span>
                        <span class="text-xs text-purple-700 font-semibold">Client Isolation Engine</span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mt-1">VIP &amp; Dedicated Tenant Git Repositories</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Manage isolated, standalone Git repositories for enterprise clients with zero central repository bloat and automated server deployments.</p>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <span class="inline-flex items-center px-3 py-1.5 rounded-xl bg-purple-50 text-purple-700 border border-purple-200 text-xs font-semibold">
                        <i class="fas fa-shield-halved text-purple-500 mr-1.5"></i>Zero Central Contamination
                    </span>
                    <button type="button" @click="openConnectTenantRepo()" :disabled="gitLoading"
                            class="px-3.5 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-xs transition flex items-center space-x-1.5">
                        <i class="fas fa-plus text-[11px]"></i>
                        <span>Connect VIP Repository</span>
                    </button>
                </div>
            </div>

            <!-- Outbound-Only Isolation Banner -->
            @if(($gitData['tenant_branches'] ?? collect())->count() === 0)
                <div class="mt-4 bg-linear-to-r from-purple-500/10 via-indigo-500/10 to-transparent border border-purple-200 rounded-2xl p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="flex items-start space-x-3.5">
                        <div class="w-10 h-10 rounded-xl bg-purple-600 text-white flex items-center justify-center text-lg shadow-sm shadow-purple-600/20 shrink-0">
                            <i class="fas fa-crown"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Connect Isolated VIP Tenant Repositories</h3>
                            <p class="text-xs text-slate-600 mt-0.5">
                                Provision isolated, standalone GitHub repositories for enterprise clients.
                                <strong class="text-purple-700 font-semibold">Strict Outbound Isolation:</strong>
                                Core code is seeded outward and deployed directly to client VPS servers; tenant code is never pulled into the central SaaS platform.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="openConnectTenantRepo()"
                                class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-xs transition flex items-center space-x-2">
                            <i class="fas fa-plus text-[11px]"></i>
                            <span>Connect VIP Repository</span>
                        </button>
                    </div>
                </div>
            @endif

            <!-- VIP Tenant Table -->
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] font-bold">
                            <th class="py-3 px-3">Tenant / Business</th>
                            <th class="py-3 px-3">Dedicated Repository</th>
                            <th class="py-3 px-3">Branch</th>
                            <th class="py-3 px-3">SSH Deploy Key</th>
                            <th class="py-3 px-3">Deployment Target</th>
                            <th class="py-3 px-3">Last Sync / Commit</th>
                            <th class="py-3 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($gitData['tenant_branches'] ?? [] as $tb)
                            @php
                                $isPool = $tb['is_pool'] ?? false;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-3">
                                    @if($isPool)
                                        <div class="font-bold text-slate-900 flex items-center space-x-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-purple-100 text-purple-800 border border-purple-200">
                                                <i class="fas fa-layer-group text-purple-600 mr-1"></i>VIP Pool
                                            </span>
                                            <span class="text-xs font-semibold text-slate-800">{{ $tb['name'] ?: 'Available Repository' }}</span>
                                        </div>
                                        <div class="text-[11px] text-emerald-600 font-medium flex items-center mt-0.5">
                                            <i class="fas fa-check-circle text-[10px] mr-1"></i>Ready to link to new tenant
                                        </div>
                                    @else
                                        <div class="font-bold text-slate-900 flex items-center space-x-1.5">
                                            <i class="fas fa-building text-purple-500"></i>
                                            <span>{{ $tb['tenant_id'] }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ $tb['domain'] }}</div>
                                    @endif
                                </td>

                                <td class="py-3 px-3 font-mono">
                                    @if(!empty($tb['git_repository_url']))
                                        <div class="flex items-center space-x-1.5">
                                            <span class="px-2 py-1 rounded-md bg-purple-50 text-purple-800 font-semibold border border-purple-200 truncate max-w-xs" title="{{ $tb['git_repository_url'] }}">
                                                {{ $tb['git_repository_url'] }}
                                            </span>
                                            <button type="button" @click="copyText('{{ $tb['git_repository_url'] }}', 'Repository URL copied.')" class="text-slate-400 hover:text-purple-600 p-1" title="Copy URL">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-slate-400 italic">Not configured</span>
                                    @endif
                                </td>

                                <td class="py-3 px-3 font-mono">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold border border-slate-200">
                                        {{ $tb['git_branch'] ?: 'main' }}
                                    </span>
                                </td>

                                <td class="py-3 px-3">
                                    @if(!empty($tb['has_deploy_key']))
                                        <div class="flex items-center space-x-1.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                <i class="fas fa-key text-emerald-600 mr-1"></i>Configured
                                            </span>
                                            @if(!empty($tb['git_deploy_key_public']))
                                                <button type="button" @click="copyText('{{ $tb['git_deploy_key_public'] }}', 'Dedicated SSH Deploy Key copied to clipboard!')"
                                                        class="px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-300 text-[10px] font-bold transition inline-flex items-center gap-1 shadow-2xs"
                                                        title="Copy SSH Deploy Key for GitHub">
                                                    <i class="fas fa-copy text-[9px]"></i>
                                                    <span>Copy Key</span>
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <button type="button" @click="runGenerateTenantKey('{{ $tb['tenant_id'] ?? '' }}', {{ $tb['id'] ?? 'null' }})" :disabled="gitLoading"
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 hover:bg-amber-200 text-amber-900 transition flex items-center gap-1">
                                            <i class="fas fa-plus text-[9px]"></i>
                                            <span>Generate Key</span>
                                        </button>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-slate-600">
                                    @if($isPool)
                                        <div class="text-[11px] text-purple-700 font-medium flex items-center">
                                            <i class="fas fa-cubes mr-1 text-purple-500"></i>Central Repository Pool
                                        </div>
                                        <div class="text-[10px] text-emerald-600 font-semibold uppercase mt-0.5">Selectable at Tenant Create</div>
                                    @elseif(($tb['deployment_mode'] ?? '') === 'remote_ssh')
                                        <div class="text-[11px] text-blue-700 font-medium flex items-center">
                                            <i class="fas fa-network-wired mr-1 text-blue-500"></i>{{ $tb['ssh_host'] ?: 'VPS Server' }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-semibold uppercase mt-0.5">{{ $tb['server_status'] ?? 'ready' }}</div>
                                    @else
                                        <div class="text-[11px] text-emerald-700 font-medium flex items-center">
                                            <i class="fas fa-folder-tree mr-1 text-emerald-500"></i>Local VHost
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-semibold uppercase mt-0.5">{{ $tb['server_status'] ?? 'ready' }}</div>
                                    @endif
                                </td>

                                <td class="py-3 px-3">
                                    <div class="text-[11px] text-slate-700">{{ $tb['git_last_sync_at'] ?: 'Not synced' }}</div>
                                    @if(!empty($tb['git_last_deployed_commit']))
                                        <div class="text-[10px] font-mono text-purple-600 truncate max-w-[100px]">{{ substr($tb['git_last_deployed_commit'], 0, 8) }}</div>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-right space-x-1.5 whitespace-nowrap">
                                    <button type="button" @click="openConfigureTenantRepo({{ json_encode($tb) }})"
                                            class="px-2.5 py-1 rounded-lg bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 text-xs font-bold transition">
                                        <i class="fas fa-gear mr-1"></i>Configure
                                    </button>

                                    @if(!empty($tb['git_repository_url']))
                                        <button type="button" @click="runSeedTenantRepo('{{ $tb['tenant_id'] ?? '' }}', {{ $tb['id'] ?? 'null' }})" :disabled="gitLoading"
                                                class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition"
                                                title="Push core codebase baseline to repository">
                                            <i class="fas fa-cloud-arrow-up mr-1"></i>Seed Core
                                        </button>
                                    @endif

                                    @if($isPool)
                                        <a href="{{ route('super-admin.tenants.create') }}"
                                           class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition inline-flex items-center">
                                            <i class="fas fa-user-plus mr-1"></i>Assign to Tenant
                                        </a>
                                    @else
                                        <button type="button" @click="runDeployTenant('{{ $tb['tenant_id'] }}')" :disabled="gitLoading"
                                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-emerald-100 hover:text-emerald-800 text-slate-700 text-xs font-bold transition">
                                            <i class="fas fa-upload mr-1"></i>Deploy
                                        </button>
                                    @endif

                                    <button type="button" @click="runDeleteTenantRepo('{{ $tb['tenant_id'] ?? '' }}', {{ $tb['id'] ?? 'null' }}, '{{ addslashes($tb['name'] ?: ($tb['domain'] ?? 'Repository')) }}')"
                                            :disabled="gitLoading"
                                            class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition inline-flex items-center"
                                            title="{{ $isPool ? 'Delete repository from VIP pool' : 'Disconnect repository from tenant' }}">
                                        <i class="fas fa-trash-alt mr-1"></i>Delete
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <i class="fas fa-crown text-3xl text-purple-300"></i>
                                        <span class="text-sm font-semibold text-slate-700">No VIP Dedicated Repositories Connected Yet</span>
                                        <p class="text-xs text-slate-400 max-w-sm">Connect an isolated GitHub repository to grant an enterprise tenant a bespoke codebase without monorepo contamination.</p>
                                        <button type="button" @click="openConnectTenantRepo()"
                                                class="mt-2 px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-xs transition flex items-center space-x-1.5">
                                            <i class="fas fa-plus text-[11px]"></i>
                                            <span>Connect VIP Repository</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal 1: Create Central Branch -->
    <div x-show="showNewBranchModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4 animate-scale-up">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-code-branch text-blue-500"></i>
                    <span>Create New Git Branch</span>
                </h3>
                <button type="button" @click="showNewBranchModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('super-admin.settings.git.branch.create') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">New Branch Name</label>
                    <input type="text" name="branch_name" required placeholder="e.g. feature/custom-pos"
                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-blue-500 focus:ring-blue-500">
                    <p class="text-[11px] text-slate-400 mt-1">Alphanumeric characters, hyphens, and slashes allowed.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Base Branch</label>
                    <select name="base_branch" class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-blue-500 focus:ring-blue-500 font-mono">
                        @foreach($gitData['branches']['local'] ?? [] as $b)
                            <option value="{{ $b['name'] }}" {{ ($b['is_current'] ?? false) ? 'selected' : '' }}>
                                {{ $b['name'] }} {{ ($b['is_current'] ?? false) ? '(Current)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-center space-x-2 text-xs text-slate-700 cursor-pointer pt-1">
                    <input type="checkbox" name="checkout" value="1" checked class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span>Switch (checkout) to this new branch immediately</span>
                </label>

                <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showNewBranchModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition">Create Branch</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Connect / Configure VIP Tenant Dedicated Repository -->
    <div x-show="showConfigureRepoModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 space-y-4 animate-scale-up">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-crown text-purple-600"></i>
                    <span>Connect VIP Dedicated Repository</span>
                </h3>
                <button type="button" @click="showConfigureRepoModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form @submit.prevent="runConfigureTenantRepo" class="space-y-4">
                <!-- Target Tenant Dropdown (Optional) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Target Tenant <span class="text-xs font-normal text-slate-400">(Optional — Leave unassigned to save in VIP Pool)</span>
                    </label>
                    <select x-model="tenantRepoForm.tenant_id" @change="onTenantSelected()"
                            class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-purple-500 focus:ring-purple-500 font-medium">
                        <option value="">-- Unassigned (Save to Available VIP Repositories Pool) --</option>
                        <template x-for="t in allTenants" :key="t.id">
                            <option :value="t.id" x-text="t.id + ' — ' + t.domain + (t.admin_name ? ' (' + t.admin_name + ')' : '') + (t.has_repo ? ' [Configured]' : ' [New]')"></option>
                        </template>
                    </select>
                </div>

                <!-- Repository Name / Label -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Repository Name / Label <span class="text-xs font-normal text-slate-400">(Optional friendly name)</span>
                    </label>
                    <input type="text" x-model="tenantRepoForm.name" placeholder="e.g. Megastore Bespoke Repo or Client Custom ERP"
                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-purple-500 focus:ring-purple-500 font-medium">
                </div>

                <!-- Protocol Selector (Parity with Central Git) -->
                <div class="p-3 bg-purple-50/60 border border-purple-200 rounded-xl text-xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-700">Protocol:</span>
                        <div class="flex items-center space-x-1 bg-slate-200/80 p-0.5 rounded-lg">
                            <button type="button" @click="setTenantConnectProtocol('ssh')"
                                    :class="tenantUrlType === 'ssh' ? 'bg-white text-purple-700 font-bold shadow-2xs' : 'text-slate-600 font-semibold'"
                                    class="px-2.5 py-1 rounded-md text-xs transition">
                                SSH (Deploy Key)
                            </button>
                            <button type="button" @click="setTenantConnectProtocol('https')"
                                    :class="tenantUrlType === 'https' ? 'bg-white text-purple-700 font-bold shadow-2xs' : 'text-slate-600 font-semibold'"
                                    class="px-2.5 py-1 rounded-md text-xs transition">
                                HTTPS / Token
                            </button>
                        </div>
                    </div>

                    <p class="text-slate-500 text-[11px]">
                        <span x-show="tenantUrlType === 'ssh'">Uses a dedicated SSH Deploy Key for passwordless outbound sync. URL format: <code class="text-purple-700 font-mono font-semibold">git@github.com:org/client-erp.git</code></span>
                        <span x-show="tenantUrlType === 'https'">HTTPS authentication using Personal Access Token or OAuth. URL format: <code class="text-purple-700 font-mono font-semibold">https://github.com/org/client-erp.git</code></span>
                    </p>

                    <!-- Dedicated SSH Deploy Key Box (visible for SSH protocol) -->
                    <template x-if="tenantUrlType === 'ssh'">
                        <div class="space-y-2 pt-1 border-t border-purple-100">
                            <template x-if="tenantRepoForm.deploy_key_public">
                                <div class="p-3 bg-emerald-50/90 border border-emerald-300 rounded-xl space-y-2 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-emerald-950 flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            <span>Dedicated Ed25519 SSH Deploy Key Active</span>
                                        </span>
                                        <a href="https://github.com/settings/keys" target="_blank" rel="noopener noreferrer" class="text-[11px] text-emerald-700 hover:underline flex items-center gap-1 font-semibold">
                                            <span>GitHub Deploy Keys</span>
                                            <i class="fas fa-external-link-alt text-[9px]"></i>
                                        </a>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="text" readonly :value="tenantRepoForm.deploy_key_public"
                                               class="w-full text-[10px] font-mono bg-white border border-emerald-200 rounded-lg px-2.5 py-1.5 text-slate-800 select-all truncate font-semibold shadow-2xs">
                                        <button type="button" @click="copyText(tenantRepoForm.deploy_key_public, 'SSH Deploy Key copied to clipboard!')"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shrink-0 flex items-center gap-1 shadow-xs">
                                            <i class="fas fa-copy text-[11px]"></i>
                                            <span>Copy Key</span>
                                        </button>
                                        <button type="button" @click="generateModalDeployKey()" :disabled="modalKeyLoading" title="Regenerate new key"
                                                class="px-2 py-1.5 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-xs font-bold transition shrink-0 flex items-center gap-1">
                                            <i class="fas fa-arrows-rotate text-[11px]" :class="modalKeyLoading ? 'fa-spin' : ''"></i>
                                        </button>
                                    </div>
                                    <div class="p-2 bg-emerald-100/60 rounded-lg border border-emerald-200/80 text-[11px] text-emerald-900 leading-relaxed">
                                        <i class="fas fa-info-circle text-emerald-700 mr-1"></i>
                                        <strong>Important:</strong> Copy this public key and add it to your GitHub/GitLab repository under <strong>Settings &gt; Deploy Keys</strong> (check <em>Allow write access</em>) before connecting.
                                    </div>
                                </div>
                            </template>

                            <template x-if="!tenantRepoForm.deploy_key_public">
                                <div class="p-3 bg-purple-50/90 border border-purple-200 rounded-xl space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <span class="text-xs font-bold text-purple-900 flex items-center gap-1.5">
                                                <i class="fas fa-key text-purple-600"></i>
                                                <span>Dedicated Ed25519 SSH Deploy Key</span>
                                            </span>
                                            <p class="text-[11px] text-purple-700 mt-0.5">Required for SSH passwordless access. Each repository needs a unique key.</p>
                                        </div>
                                        <button type="button" @click="generateModalDeployKey()" :disabled="modalKeyLoading"
                                                class="px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-xs shrink-0">
                                            <i class="fas fa-bolt text-[11px]" :class="modalKeyLoading ? 'fa-spin' : ''"></i>
                                            <span x-text="modalKeyLoading ? 'Generating...' : '⚡ Generate Key Now'"></span>
                                        </button>
                                    </div>
                                    <label class="flex items-center space-x-2 text-[11px] text-slate-600 cursor-pointer pt-1 border-t border-purple-100">
                                        <input type="checkbox" x-model="tenantRepoForm.generate_deploy_key" class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                                        <span>Or auto-generate on submit if not generated above</span>
                                    </label>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Dedicated Repository URL -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Dedicated Git Repository URL <span class="text-rose-500">*</span></label>
                    <input type="text" x-model="tenantRepoForm.git_repository_url" required
                           :placeholder="tenantUrlType === 'ssh' ? 'git@github.com:maccpro/client-erp.git' : 'https://github.com/maccpro/client-erp.git'"
                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-purple-500 focus:ring-purple-500">
                    <p class="text-[11px] text-slate-400 mt-1">Standalone repository dedicated exclusively for tenant isolation. Outbound push/deploy only.</p>
                </div>

                <!-- Target Branch -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Target Branch</label>
                    <input type="text" x-model="tenantRepoForm.git_branch" placeholder="main"
                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-purple-500 focus:ring-purple-500">
                    <p class="text-[11px] text-slate-400 mt-1">Default: main</p>
                </div>

                <!-- Strict Outbound Isolation Guarantee Shield -->
                <div class="p-3 bg-purple-50/70 border border-purple-200 rounded-xl flex items-start space-x-2 text-[11px] text-purple-900">
                    <i class="fas fa-shield-halved text-purple-600 mt-0.5 shrink-0"></i>
                    <div>
                        <span class="font-bold block">Strict Outbound Isolation Guarantee:</span>
                        <span class="text-purple-700">Code from this repository will only be deployed to dedicated servers. It will never be pulled into the central SaaS core application.</span>
                    </div>
                </div>

                <!-- Seed Baseline Core Codebase -->
                <label class="flex items-center space-x-2 text-xs text-slate-700 cursor-pointer pt-1">
                    <input type="checkbox" x-model="tenantRepoForm.seed_baseline" class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                    <span>Push current stable core SaaS codebase baseline to this repository immediately (One-way outbound seed)</span>
                </label>

                <!-- Actions -->
                <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showConfigureRepoModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">Cancel</button>
                    <button type="submit" :disabled="gitLoading" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-xs transition flex items-center space-x-1.5">
                        <i class="fas fa-plug text-[11px]" :class="gitLoading ? 'fa-spin' : ''"></i>
                        <span x-text="tenantRepoForm.tenant_id ? 'Connect VIP Repository' : 'Save to VIP Repository Pool'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 4: Connect / Initialize Git Repository -->
    <div x-show="showConnectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 space-y-4 animate-scale-up">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fab fa-git-alt text-orange-500 text-base"></i>
                    <span>{{ ($gitData['status']['is_git'] ?? false) && ($gitData['status']['remote_url'] ?? false) ? 'Edit Remote Repository URL' : 'Connect Git Repository' }}</span>
                </h3>
                <button type="button" @click="showConnectModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-700">Protocol:</span>
                    <div class="flex items-center space-x-1 bg-slate-200/80 p-0.5 rounded-lg">
                        <button type="button" @click="setConnectProtocol('ssh')"
                                :class="urlType === 'ssh' ? 'bg-white text-orange-600 font-bold shadow-2xs' : 'text-slate-600 font-semibold'"
                                class="px-2.5 py-1 rounded-md text-xs transition">
                            SSH (Deploy Key)
                        </button>
                        <button type="button" @click="setConnectProtocol('https')"
                                :class="urlType === 'https' ? 'bg-white text-orange-600 font-bold shadow-2xs' : 'text-slate-600 font-semibold'"
                                class="px-2.5 py-1 rounded-md text-xs transition">
                            HTTPS / Token
                        </button>
                    </div>
                </div>

                <template x-if="urlType === 'ssh'">
                    <div class="space-y-2">
                        <p class="text-slate-500 text-[11px]">
                            Uses your server's SSH Deploy Key for secure passwordless pulls.
                            URL format: <code class="text-orange-600 font-mono font-semibold">git@github.com:maccpro/erp.git</code>
                        </p>

                        <!-- Reused SSH Deploy Key Subsystem Integration -->
                        <template x-if="deployKeyInfo && deployKeyInfo.has_key">
                            <div class="p-2.5 bg-emerald-50/80 border border-emerald-200 rounded-xl space-y-1.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-emerald-900 flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span>Server SSH Deploy Key Active (<span x-text="deployKeyInfo.key_type || 'Ed25519'"></span>)</span>
                                    </span>
                                    <a href="https://github.com/maccpro/erp/settings/keys" target="_blank" class="text-[11px] text-emerald-700 hover:underline flex items-center gap-1 font-semibold">
                                        <span>GitHub Deploy Keys</span>
                                        <i class="fas fa-external-link-alt text-[9px]"></i>
                                    </a>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="text" readonly :value="deployKeyInfo.public_key"
                                           class="w-full text-[10px] font-mono bg-white border border-emerald-200 rounded-lg px-2 py-1 text-slate-700 select-all truncate">
                                    <button type="button" @click="copyDeployKey()"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shrink-0 flex items-center gap-1">
                                        <i class="fas" :class="copiedKey ? 'fa-check' : 'fa-copy'"></i>
                                        <span x-text="copiedKey ? 'Copied!' : 'Copy Key'"></span>
                                    </button>
                                </div>
                                <p class="text-[10px] text-emerald-800">
                                    Ensure this public key is added to <a href="https://github.com/maccpro/erp/settings/keys" target="_blank" class="underline font-bold">GitHub Repository &gt; Settings &gt; Deploy Keys</a> before connecting.
                                </p>
                            </div>
                        </template>

                        <template x-if="!deployKeyInfo || !deployKeyInfo.has_key">
                            <div class="p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-amber-900 text-xs flex items-center justify-between gap-2">
                                <div class="space-y-0.5">
                                    <div class="font-bold flex items-center gap-1 text-amber-950">
                                        <i class="fas fa-shield-cat text-amber-600"></i>
                                        <span>No SSH Deploy Key on Server</span>
                                    </div>
                                    <p class="text-[11px] text-amber-800">Generate an Ed25519 deploy key to authenticate with GitHub.</p>
                                </div>
                                <button type="button" @click="runGenerateDeployKey('ed25519')" :disabled="gitLoading"
                                        class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shrink-0 transition flex items-center gap-1">
                                    <i class="fas fa-key text-[10px]"></i>
                                    <span>Generate Key</span>
                                </button>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="urlType === 'https'">
                    <p class="text-slate-500 text-[11px]">
                        Uses HTTPS. For private repositories, optionally enter a Personal Access Token (PAT) below.
                        URL format: <code class="text-orange-600 font-mono font-semibold">https://github.com/maccpro/erp.git</code>
                    </p>
                </template>
            </div>

            <form @submit.prevent="runConnectRepository" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Repository URL <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" x-model="connectForm.remote_url" required
                           :placeholder="urlType === 'ssh' ? 'git@github.com:maccpro/erp.git' : 'https://github.com/maccpro/erp.git'"
                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-orange-500 focus:ring-orange-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Default Branch</label>
                    <input type="text" x-model="connectForm.default_branch" placeholder="main"
                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-orange-500 focus:ring-orange-500">
                    <p class="text-[11px] text-slate-400 mt-1">Usually 'main' or 'master'.</p>
                </div>

                <div x-show="urlType === 'https'" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 mb-1">GitHub Personal Access Token (Optional)</label>
                    <input type="password" x-model="connectForm.github_token" placeholder="ghp_xxxxxxxxxxxx"
                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs font-mono focus:border-orange-500 focus:ring-orange-500">
                    <p class="text-[11px] text-slate-400 mt-1">Will be securely stored in your environment configuration for automated pulls.</p>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showConnectModal = false"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Cancel
                    </button>
                    <button type="submit" :disabled="gitLoading"
                            class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-link"></i>
                        <span>{{ ($gitData['status']['is_git'] ?? false) && ($gitData['status']['remote_url'] ?? false) ? 'Update Remote URL' : 'Connect Repository' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 5: Disconnect / Remove Git Repository -->
    <div x-show="showDisconnectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4 animate-scale-up">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-triangle-exclamation text-rose-500 text-base"></i>
                    <span>Disconnect Git Repository</span>
                </h3>
                <button type="button" @click="showDisconnectModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs space-y-1">
                <span class="font-bold flex items-center gap-1">
                    <i class="fas fa-shield-alt"></i> Safety Notice:
                </span>
                <p class="text-[11px] text-rose-700 leading-relaxed">
                    This operation will disconnect the Git remote. <strong>Your application source code, database, and storage files will remain 100% untouched and safe.</strong>
                </p>
            </div>

            <form @submit.prevent="runDisconnectRepository" class="space-y-4">
                <div class="space-y-2">
                    <label class="flex items-start space-x-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                        <input type="radio" name="disconnect_mode" :value="false" x-model="disconnectForm.remove_git_folder"
                               class="text-orange-600 focus:ring-orange-500 mt-0.5">
                        <div class="text-xs">
                            <span class="font-bold text-slate-800 block">Soft Disconnect (Remove Remote Only)</span>
                            <span class="text-[11px] text-slate-500">Removes the remote origin link. Local branches and commit history are preserved.</span>
                        </div>
                    </label>

                    <label class="flex items-start space-x-2.5 p-3 rounded-xl border border-rose-200 hover:bg-rose-50/50 cursor-pointer transition">
                        <input type="radio" name="disconnect_mode" :value="true" x-model="disconnectForm.remove_git_folder"
                               class="text-rose-600 focus:ring-rose-500 mt-0.5">
                        <div class="text-xs">
                            <span class="font-bold text-rose-800 block">Hard Disconnect (Purge .git Folder)</span>
                            <span class="text-[11px] text-rose-600">Completely removes .git directory. Returns project to a standalone, non-git codebase.</span>
                        </div>
                    </label>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showDisconnectModal = false"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Cancel
                    </button>
                    <button type="submit" :disabled="gitLoading"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-unlink"></i>
                        <span>Disconnect Repository</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Super Admin Security Authentication Modal (must be last in DOM for correct z-index stacking) -->
    <div x-show="showAuthModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4 animate-scale-up">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-shield-halved text-orange-500"></i>
                    <span>Confirm Super Admin Identity</span>
                </h3>
                <button type="button" @click="showAuthModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="text-xs text-slate-600 space-y-2">
                <p class="font-semibold text-slate-800" x-text="pendingActionTitle"></p>
                <p class="text-slate-500 text-[11px]" x-text="pendingActionDesc"></p>
                <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-[11px]">
                    <i class="fas fa-key mr-1 text-amber-600"></i>
                    Please enter your Super Admin password to verify identity and authorize this operation.
                </div>
            </div>

            <div x-show="authError" x-cloak class="p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs font-semibold flex items-center gap-2">
                <i class="fas fa-circle-exclamation text-rose-500"></i>
                <span x-text="authError"></span>
            </div>

            <form @submit.prevent="confirmAuthAndExecute" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Super Admin Password</label>
                    <input type="password" x-model="authPassword" x-ref="authInput" required
                           placeholder="Enter your login or master password"
                           class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-orange-500 focus:ring-orange-500 font-mono">
                </div>

                <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showAuthModal = false; authPassword = ''; authError = ''; pendingAction = null;"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Cancel
                    </button>
                    <button type="submit" :disabled="gitLoading"
                            class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-lock-open" :class="gitLoading ? 'fa-spin' : ''"></i>
                        <span>Authorize &amp; Execute</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
