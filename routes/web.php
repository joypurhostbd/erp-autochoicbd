<?php

use App\Modules\Accounting\UI\WEB\Controllers\CentralInvoicePaymentController;
use App\Modules\Reports\UI\WEB\Controllers\HealthCheckController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\BackupController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\BkashPaymentController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\CentralOAuthController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\ClientAuthController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\ClientDashboardController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\ClientStoreController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\DocumentationController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\DocumentationTenantAuthController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\DuplicateStoreController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\GitManagementController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\ImagePackageController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\InvoiceController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\LandingController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\MaintenanceAccessController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\ModuleController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\PipraPayPaymentController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\PlanController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SettingsController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SmsPackageController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SuperAdminAuthController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SuperAdminController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SuperAdminTenantStorageController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SupportRequestController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SystemMonitoringController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\TenantController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\TenantServerController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\UddoktaPayPaymentController;
use App\Ship\Middleware\ClientOwnerMiddleware;
use App\Ship\Middleware\SuperAdminAuditMiddleware;
use App\Ship\Middleware\SuperAdminMiddleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Central routes (not tenant routes)
// Tenant management routes - only accessible from central domain (127.0.0.1:8000)
Route::domain(config('app.central_domain', 'localhost'))
    ->get('/', [LandingController::class, 'index'])
    ->name('landing');

Route::domain('127.0.0.1')
    ->get('/', [LandingController::class, 'index'])
    ->name('landing.ip');

// Health-check endpoint for load balancers / monitoring probes (unauthenticated, no tenant context).
Route::get('/health', [HealthCheckController::class, 'check'])->name('health');

// Maintenance recovery endpoint (allowed while app is down).
Route::post('/maintenance/unlock', [MaintenanceAccessController::class, 'unlock'])
    ->name('maintenance.unlock');

// Central Google OAuth Gateway (Universal 1-Click Multi-Tenant Google Drive Backups)
Route::prefix('oauth/google')->name('central.oauth.google.')->group(function () {
    Route::get('/connect', [CentralOAuthController::class, 'connect'])->name('connect');
    Route::get('/callback', [CentralOAuthController::class, 'callback'])->name('callback');
});

// Legacy /docs URLs — admin guides moved to Super Admin panel; tenant guide keeps separate login
Route::prefix('docs')->group(function () {
    Route::redirect('/login', '/super-admin/login');
    Route::post('/login', fn () => redirect('/super-admin/login'));
    Route::redirect('/', '/super-admin/documentation');
    Route::redirect('/installation', '/super-admin/documentation/installation');
    Route::redirect('/super-admin', '/super-admin/documentation/super-admin');
    Route::redirect('/database', '/super-admin/documentation/database');
    Route::post('/logout', fn () => redirect('/super-admin/login'));

    Route::name('docs.')->group(function () {
        Route::get('/tenant/login', [DocumentationTenantAuthController::class, 'showLogin'])->name('tenant.login');
        Route::post('/tenant/login', [DocumentationTenantAuthController::class, 'login'])->name('tenant.login.post');

        Route::middleware('docs.tenant.auth')->group(function () {
            Route::get('/tenant', [DocumentationController::class, 'tenant'])->name('tenant');
            Route::post('/tenant/logout', [DocumentationTenantAuthController::class, 'logout'])->name('tenant.logout');
        });
    });
});

// Serve super admin branding assets without relying on /public/storage symlink.
Route::get('/branding-assets/{path}', function (string $path) {
    $normalizedPath = ltrim($path, '/\\');
    if (str_contains($normalizedPath, '..') || ! str_starts_with($normalizedPath, 'branding/')) {
        abort(404);
    }

    $disk = Storage::disk('public');
    if (! $disk->exists($normalizedPath)) {
        abort(404);
    }

    return response()->file($disk->path($normalizedPath), [
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->where('path', '.*')->name('branding.asset');

// Central Client Portal Authentication Routes (Public)
Route::prefix('client')->name('client.')->group(function () {
    Route::get('/login', [ClientAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [ClientAuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [ClientAuthController::class, 'logout'])->name('logout');
});

// Public Invoice Payment Checkout Routes (Central)
Route::prefix('invoices/{id}/payment')->name('central.invoices.')->group(function () {
    Route::get('/', [CentralInvoicePaymentController::class, 'showPaymentForm'])->name('payment');
    Route::post('/checkout', [CentralInvoicePaymentController::class, 'checkout'])->name('checkout');
    Route::get('/success', [CentralInvoicePaymentController::class, 'success'])->name('success');

    // bKash Public Central Gateway Routes
    Route::get('/bkash/create', [BkashPaymentController::class, 'createPayment'])->name('bkash.create');
    Route::get('/bkash/callback', [BkashPaymentController::class, 'callback'])->name('bkash.callback');

    // PipraPay Public Central Gateway Routes
    Route::get('/piprapay/create', [PipraPayPaymentController::class, 'createPayment'])->name('piprapay.create');
    Route::get('/piprapay/callback', [PipraPayPaymentController::class, 'callback'])->name('piprapay.callback');

    // UddoktaPay Public Central Gateway Routes
    Route::get('/uddoktapay/create', [UddoktaPayPaymentController::class, 'createPayment'])->name('uddoktapay.create');
    Route::get('/uddoktapay/callback', [UddoktaPayPaymentController::class, 'callback'])->name('uddoktapay.callback');
});

// Central Client Portal Routes (Protected for Tenant Owners)
Route::prefix('client')->name('client.')->middleware([ClientOwnerMiddleware::class])->group(function () {
    Route::get('/dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');
    Route::get('/stores', [ClientStoreController::class, 'index'])->name('stores.index');
    Route::get('/stores/{id}/sso', [ClientStoreController::class, 'ssoLaunch'])->name('stores.sso');
    Route::get('/stores/{id}/upgrade', [ClientStoreController::class, 'showUpgrade'])->name('stores.upgrade');
    Route::post('/stores/{id}/upgrade', [ClientStoreController::class, 'changePlan'])->name('stores.change-plan');
});

// Super Admin Authentication Routes (Public)
Route::prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/login', [SuperAdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [SuperAdminAuthController::class, 'login'])->name('login.post');
    Route::get('/login/two-factor-challenge', [SuperAdminAuthController::class, 'showTwoFactorChallenge'])->name('login.two-factor');
    Route::post('/login/two-factor-challenge', [SuperAdminAuthController::class, 'verifyTwoFactor'])->name('login.two-factor.verify');
    Route::post('/logout', [SuperAdminAuthController::class, 'logout'])->name('logout');
});

// Super Admin Panel Routes (Protected)
Route::prefix('super-admin')->name('super-admin.')->middleware([SuperAdminMiddleware::class, SuperAdminAuditMiddleware::class, 'super-admin.read-only.compliance'])->group(function () {
    Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');

    // Dedicated System Monitoring Routes
    Route::get('/monitoring', [SystemMonitoringController::class, 'index'])->name('system-monitoring.index');
    Route::get('/monitoring/snapshot', [SystemMonitoringController::class, 'snapshot'])->name('system-monitoring.snapshot');
    Route::post('/monitoring/ping-tenant-db', [SystemMonitoringController::class, 'pingTenantDb'])->name('system-monitoring.ping-tenant-db');
    Route::post('/monitoring/clear-cache', [SystemMonitoringController::class, 'clearCache'])->name('system-monitoring.clear-cache');
    Route::get('/monitoring/queue-data', [SystemMonitoringController::class, 'queueData'])->name('system-monitoring.queue-data');
    Route::post('/monitoring/pending-jobs/process', [SystemMonitoringController::class, 'processPendingJobs'])->name('system-monitoring.process-pending-jobs');
    Route::post('/monitoring/pending-jobs/purge', [SystemMonitoringController::class, 'purgePendingJobs'])->name('system-monitoring.purge-pending-jobs');
    Route::get('/monitoring/failed-jobs', [SystemMonitoringController::class, 'failedJobs'])->name('system-monitoring.failed-jobs');
    Route::post('/monitoring/failed-jobs/{id}/retry', [SystemMonitoringController::class, 'retryFailedJob'])->name('system-monitoring.retry-failed-job');
    Route::delete('/monitoring/failed-jobs/{id}', [SystemMonitoringController::class, 'deleteFailedJob'])->name('system-monitoring.delete-failed-job');
    Route::post('/monitoring/failed-jobs/flush', [SystemMonitoringController::class, 'flushFailedJobs'])->name('system-monitoring.flush-failed-jobs');

    // Tenant Management Routes (all under super-admin prefix)
    Route::get('/tenants', [SuperAdminController::class, 'tenants'])->name('tenants');
    Route::get('/tenant-owners', [SuperAdminController::class, 'tenantOwners'])->name('tenant-owners');
    Route::get('/tenants/create', [TenantController::class, 'create'])->name('tenants.create');
    Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
    Route::post('/tenants/test-db-connection', [TenantController::class, 'testDbConnection'])->name('tenants.test-db-connection');
    Route::post('/tenants/test-server-connection', [TenantServerController::class, 'testServerConnection'])->name('tenants.test-server-connection');
    Route::post('/tenants/generate-ssh-bootstrap-command', [TenantServerController::class, 'generateSshBootstrapCommand'])->name('tenants.generate-ssh-bootstrap-command');
    Route::post('/tenants/lookup-server-credentials', [TenantServerController::class, 'lookupServerCredentials'])->name('tenants.lookup-server-credentials');
    Route::get('/tenants/{tenant}/server-provision-status', [TenantServerController::class, 'provisionStatus'])->name('tenants.server-provision-status');
    Route::post('/tenants/{tenant}/server-deploy', [TenantServerController::class, 'deploy'])->name('tenants.server-deploy');
    Route::delete('/tenants/{id}', [TenantController::class, 'destroy'])->name('tenants.destroy');
    Route::get('/tenants/{id}', [SuperAdminController::class, 'show'])->name('tenants.show');
    Route::get('/tenants/{id}/backup/download', [SuperAdminController::class, 'downloadBackup'])->name('tenants.backup.download');
    Route::post('/tenants/{id}/backup/restore', [SuperAdminController::class, 'restoreBackup'])->name('tenants.backup.restore');
    Route::post('/tenants/{id}/storage/migrate', [SuperAdminTenantStorageController::class, 'migrate'])->name('tenants.storage.migrate');
    Route::post('/tenants/{id}/storage/update', [SuperAdminTenantStorageController::class, 'update'])->name('tenants.storage.update');
    Route::post('/tenants/{id}/storage/test', [SuperAdminTenantStorageController::class, 'testConnection'])->name('tenants.storage.test');
    Route::get('/tenants/{id}/edit', [SuperAdminController::class, 'edit'])->name('tenants.edit');
    Route::put('/tenants/{id}', [SuperAdminController::class, 'update'])->name('tenants.update');
    Route::post('/tenants/{id}/suspend', [SuperAdminController::class, 'suspend'])->name('tenants.suspend');
    Route::post('/tenants/{id}/activate', [SuperAdminController::class, 'activate'])->name('tenants.activate');
    Route::post('/tenants/{id}/change-plan', [TenantController::class, 'changePlan'])->name('tenants.change-plan');
    Route::match(['get', 'post'], '/tenants/refresh-stats', [SuperAdminController::class, 'refreshStats'])->name('tenants.refresh-stats');
    Route::post('/tenants/duplicate-store', [DuplicateStoreController::class, 'duplicate'])->name('tenants.duplicate-store');

    // Master Password Routes for Tenant Access
    Route::get('/tenants/{tenantId}/access', [SuperAdminController::class, 'showMasterPasswordForm'])->name('tenants.access');
    Route::post('/tenants/{tenantId}/access', [SuperAdminController::class, 'accessTenant'])->name('tenants.access.post');
    Route::get('/verify-master-password', [SuperAdminController::class, 'showMasterPasswordForm'])->name('verify-master-password');
    Route::post('/verify-master-password', [SuperAdminController::class, 'verifyMasterPassword'])->name('verify-master-password.post');

    // SMS Reseller Engine & Wallet Management
    Route::get('/sms-packages', [SmsPackageController::class, 'index'])->name('sms-packages.index');
    Route::post('/sms-packages', [SmsPackageController::class, 'store'])->name('sms-packages.store');
    Route::put('/sms-packages/{id}', [SmsPackageController::class, 'update'])->name('sms-packages.update');
    Route::delete('/sms-packages/{id}', [SmsPackageController::class, 'destroy'])->name('sms-packages.destroy');
    Route::post('/sms-wallets/adjust', [SmsPackageController::class, 'adjustWallet'])->name('sms-wallets.adjust');

    // Image & AI Reseller Engine & Wallet Management
    Route::get('/image-packages', [ImagePackageController::class, 'index'])->name('image-packages.index');
    Route::post('/image-packages', [ImagePackageController::class, 'store'])->name('image-packages.store');
    Route::put('/image-packages/{id}', [ImagePackageController::class, 'update'])->name('image-packages.update');
    Route::delete('/image-packages/{id}', [ImagePackageController::class, 'destroy'])->name('image-packages.destroy');
    Route::post('/image-wallets/adjust', [ImagePackageController::class, 'adjustWallet'])->name('image-wallets.adjust');

    // Plan Management Routes
    Route::resource('plans', PlanController::class);

    // Module Management Routes
    Route::post('modules/seed', [ModuleController::class, 'seed'])->name('modules.seed');
    Route::resource('modules', ModuleController::class);

    // Invoice Management Routes
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{id}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{id}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::post('/invoices/{id}/payment', [InvoiceController::class, 'processPayment'])->name('invoices.payment');
    Route::post('/invoices/{id}/complete-tenant', [TenantController::class, 'completeAfterPayment'])->name('invoices.complete-tenant');
    Route::get('/invoices/{id}/provisioning-status', [TenantController::class, 'provisioningStatus'])->name('invoices.provisioning-status');

    // Bkash Payment Routes
    Route::get('/invoices/{id}/bkash/create', [BkashPaymentController::class, 'createPayment'])->name('invoices.bkash.create');
    Route::get('/invoices/{id}/bkash/callback', [BkashPaymentController::class, 'callback'])->name('invoices.bkash.callback');

    // PipraPay Payment Routes
    Route::get('/invoices/{id}/piprapay/create', [PipraPayPaymentController::class, 'createPayment'])->name('invoices.piprapay.create');
    Route::get('/invoices/{id}/piprapay/callback', [PipraPayPaymentController::class, 'callback'])->name('invoices.piprapay.callback');
    Route::post('/piprapay/webhook', [PipraPayPaymentController::class, 'webhook'])->name('piprapay.webhook');

    // UddoktaPay Payment Routes
    Route::get('/invoices/{id}/uddoktapay/create', [UddoktaPayPaymentController::class, 'createPayment'])->name('invoices.uddoktapay.create');
    Route::get('/invoices/{id}/uddoktapay/callback', [UddoktaPayPaymentController::class, 'callback'])->name('invoices.uddoktapay.callback');
    Route::post('/uddoktapay/webhook', [UddoktaPayPaymentController::class, 'webhook'])->name('uddoktapay.webhook');

    // Settings Routes
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/payment-gateways/toggle', [SettingsController::class, 'togglePaymentGateway'])->name('settings.payment-gateways.toggle');
    Route::post('/settings/clear-cache', [SettingsController::class, 'clearCache'])->name('settings.clear-cache');
    Route::post('/settings/optimize', [SettingsController::class, 'optimizeApp'])->name('settings.optimize');
    Route::post('/settings/email-test', [SettingsController::class, 'sendTestEmail'])->name('settings.email-test');
    Route::post('/settings/sms-test', [SettingsController::class, 'sendTestSms'])->name('settings.sms-test');
    Route::post('/settings/ai-test', [SettingsController::class, 'testAiConnection'])->name('settings.ai-test');
    Route::post('/settings/ai-models', [SettingsController::class, 'fetchRemoteModels'])->name('settings.ai-models');
    Route::get('/settings/audit-logs', [SettingsController::class, 'auditLogs'])->name('settings.audit-logs');
    Route::get('/settings/action-history', [SettingsController::class, 'actionHistory'])->name('settings.action-history');
    Route::get('/settings/ip-session-logs', [SettingsController::class, 'ipSessionLogs'])->name('settings.ip-session-logs');
    Route::get('/settings/login-security', [SettingsController::class, 'loginSecurity'])->name('settings.login-security');
    Route::post('/settings/login-security', [SettingsController::class, 'updateLoginSecurity'])->name('settings.login-security.update');
    Route::get('/settings/notifications-communication', [SettingsController::class, 'notificationsCommunication'])->name('settings.notifications-communication');
    Route::get('/settings/knowledge-base', [SettingsController::class, 'knowledgeBase'])->name('settings.knowledge-base');

    // Git & Version Control Routes
    Route::prefix('settings/git')->name('settings.git.')->group(function () {
        Route::get('/status', [GitManagementController::class, 'status'])->name('status');
        Route::post('/verify-auth', [GitManagementController::class, 'verifyAuth'])->middleware('throttle:5,1')->name('verify-auth');
        Route::get('/deploy-key', [GitManagementController::class, 'getDeployKey'])->name('deploy-key');
        Route::post('/deploy-key/generate', [GitManagementController::class, 'generateDeployKey'])->name('deploy-key.generate');
        Route::post('/deploy-key/delete', [GitManagementController::class, 'deleteDeployKey'])->name('deploy-key.delete');
        Route::post('/repository/connect', [GitManagementController::class, 'connectRepository'])->name('repository.connect');
        Route::post('/repository/disconnect', [GitManagementController::class, 'disconnectRepository'])->name('repository.disconnect');
        Route::post('/fetch', [GitManagementController::class, 'fetch'])->name('fetch');
        Route::post('/pull', [GitManagementController::class, 'pull'])->name('pull');
        Route::get('/history', [GitManagementController::class, 'history'])->name('history');
        Route::post('/rollback', [GitManagementController::class, 'rollback'])->name('rollback');
        Route::post('/checkout', [GitManagementController::class, 'checkout'])->name('checkout');
        Route::post('/branch/create', [GitManagementController::class, 'createBranch'])->name('branch.create');
        Route::post('/branch/delete', [GitManagementController::class, 'deleteBranch'])->name('branch.delete');
        Route::post('/stash', [GitManagementController::class, 'stash'])->name('stash');
        Route::post('/stash/pop', [GitManagementController::class, 'popStash'])->name('stash.pop');
        Route::post('/discard', [GitManagementController::class, 'discard'])->name('discard');
        Route::post('/tenants/configure-repo', [GitManagementController::class, 'configureTenantRepo'])->name('tenants.configure-repo');
        Route::post('/tenants/seed-core', [GitManagementController::class, 'seedTenantRepo'])->name('tenants.seed-core');
        Route::post('/tenants/generate-key', [GitManagementController::class, 'generateTenantKey'])->name('tenants.generate-key');
        Route::post('/tenants/deploy', [GitManagementController::class, 'deployTenant'])->name('tenants.deploy');
        Route::post('/tenants/delete-repo', [GitManagementController::class, 'deleteTenantRepo'])->name('tenants.delete-repo');
    });

    // Platform documentation (Super Admin login only)
    Route::prefix('documentation')->name('documentation.')->group(function () {
        Route::get('/', [DocumentationController::class, 'index'])->name('index');
        Route::get('/installation', [DocumentationController::class, 'installation'])->name('installation');
        Route::get('/super-admin', [DocumentationController::class, 'superAdmin'])->name('super-admin');
        Route::get('/tenant', [DocumentationController::class, 'tenant'])->name('tenant');
        Route::get('/database', [DocumentationController::class, 'database'])->name('database');
    });
    Route::post('/settings/notifications-communication/test-email', [SettingsController::class, 'sendTestCommunicationEmail'])->name('settings.notifications-communication.test-email');
    Route::post('/settings/notifications-communication/broadcast-tenants', [SettingsController::class, 'broadcastTenantNotification'])->name('settings.notifications-communication.broadcast-tenants');
    Route::post('/settings/notifications-communication/send-renewal-reminders', [SettingsController::class, 'sendRenewalReminderNotifications'])->name('settings.notifications-communication.send-renewal-reminders');
    Route::post('/settings/notifications-communication/send-resource-limit-alerts', [SettingsController::class, 'sendResourceLimitNotifications'])->name('settings.notifications-communication.send-resource-limit-alerts');
    Route::get('/settings/system-branding', [SettingsController::class, 'systemBranding'])->name('settings.system-branding');
    Route::post('/settings/system-branding', [SettingsController::class, 'updateSystemBranding'])->name('settings.system-branding.update');
    Route::post('/settings/system-branding/account', [SettingsController::class, 'updateSystemBrandingAccount'])->name('settings.system-branding.account.update');
    Route::get('/settings/system-status', [SettingsController::class, 'systemStatus'])->name('settings.system-status');
    Route::get('/settings/system-status/snapshot', [SettingsController::class, 'systemStatusSnapshot'])->name('settings.system-status.snapshot');
    Route::post('/settings/system-status/maintenance', [SettingsController::class, 'updateSystemMaintenance'])->name('settings.system-status.maintenance');
    Route::get('/support-requests', [SupportRequestController::class, 'index'])->name('support-requests.index');
    Route::post('/support-requests/{supportRequest}/reply', [SupportRequestController::class, 'reply'])->name('support-requests.reply');
    Route::get('/settings/read-only-compliance', [SettingsController::class, 'readOnlyCompliance'])->name('settings.read-only-compliance');
    Route::post('/settings/read-only-compliance', [SettingsController::class, 'updateReadOnlyCompliance'])->name('settings.read-only-compliance.update');
    Route::get('/settings/gdpr-compliance', [SettingsController::class, 'gdprCompliance'])->name('settings.gdpr-compliance');
    Route::get('/settings/gdpr-compliance/{tenant}/export', [SettingsController::class, 'gdprExportTenant'])->name('settings.gdpr-compliance.export');
    Route::post('/settings/gdpr-compliance/{tenant}/anonymize', [SettingsController::class, 'gdprAnonymizeTenant'])->name('settings.gdpr-compliance.anonymize');
    Route::get('/settings/encryption-tools', [SettingsController::class, 'encryptionTools'])->name('settings.encryption-tools');
    Route::post('/settings/encryption-tools/encrypt', [SettingsController::class, 'encryptSensitiveData'])->name('settings.encryption-tools.encrypt');
    Route::post('/settings/encryption-tools/decrypt', [SettingsController::class, 'decryptSensitiveData'])->name('settings.encryption-tools.decrypt');
    Route::get('/settings/two-factor', [SettingsController::class, 'twoFactor'])->name('settings.two-factor');
    Route::post('/settings/two-factor/setup', [SettingsController::class, 'twoFactorSetup'])->name('settings.two-factor.setup');
    Route::post('/settings/two-factor/confirm', [SettingsController::class, 'twoFactorConfirm'])->name('settings.two-factor.confirm');
    Route::post('/settings/two-factor/disable', [SettingsController::class, 'twoFactorDisable'])->name('settings.two-factor.disable');
    // Enterprise Backups & Disaster Recovery Routes
    Route::prefix('backups')->name('backups.')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/run', [BackupController::class, 'store'])->name('run');
        Route::post('/clean-junk', [BackupController::class, 'cleanJunk'])->name('clean-junk');
        Route::post('/schedule', [BackupController::class, 'updateSchedule'])->name('schedule.update');
        Route::get('/logs/{type}', [BackupController::class, 'getLogContent'])->name('logs.show');
        Route::get('/{id}', [BackupController::class, 'show'])->name('show');
        Route::get('/{id}/progress', [BackupController::class, 'progress'])->name('progress');
        Route::get('/{id}/download', [BackupController::class, 'download'])->name('download');
        Route::post('/{id}/retry', [BackupController::class, 'retry'])->name('retry');
        Route::post('/{id}/restore', [BackupController::class, 'restore'])->name('restore');
        Route::delete('/{id}', [BackupController::class, 'destroy'])->name('destroy');
        Route::post('/destinations', [BackupController::class, 'storeDestination'])->name('destinations.store');
        Route::put('/destinations/{id}', [BackupController::class, 'updateDestination'])->name('destinations.update');
        Route::delete('/destinations/{id}', [BackupController::class, 'destroyDestination'])->name('destinations.destroy');
        Route::post('/destinations/test', [BackupController::class, 'testDestination'])->name('destinations.test');
    });
});
