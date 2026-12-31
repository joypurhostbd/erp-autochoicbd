<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Settings\Services\BackupRestoreService;
use App\Modules\SuperAdmin\Actions\GetTenantAction;
use App\Modules\SuperAdmin\Actions\ListTenantOwnersAction;
use App\Modules\SuperAdmin\Actions\ListTenantsAction;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\TenantUsageService;
use App\Support\TenantDomain;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Stancl\Tenancy\Database\Models\Domain;

class SuperAdminController extends Controller
{
    protected $usageService;

    protected BackupRestoreService $backupRestoreService;

    public function __construct(TenantUsageService $usageService, BackupRestoreService $backupRestoreService)
    {
        $this->usageService = $usageService;
        $this->backupRestoreService = $backupRestoreService;
    }

    /**
     * Dashboard with system overview.
     */
    public function dashboard()
    {
        $allTenants = Tenant::with('domains')->get();

        $totalTenants = $allTenants->count();
        $activeTenants = $allTenants->where('is_active', true)->where('is_suspended', false)->count();
        $suspendedTenants = $allTenants->where('is_suspended', true)->count();
        $trialTenants = $allTenants->filter(fn ($t) => $t->trial_ends_at && Carbon::parse($t->trial_ends_at)->isFuture())->count();
        $planDistribution = $allTenants->groupBy('plan')->map->count()->toArray();

        // Calculate total system revenue and metrics from central stored usage_stats
        $totalSystemRevenue = 0;
        $monthlySystemRevenue = 0;
        $totalOrders = 0;
        $monthlyOrders = 0;
        $totalUsers = 0;
        $totalProducts = 0;
        $totalCustomers = 0;
        $totalWarehouses = 0;

        $defaultStats = $this->usageService->getDefaultStats();

        foreach ($allTenants as $tenant) {
            $stats = $tenant->usage_stats ?? $defaultStats;
            $tenant->usage_stats = $stats;

            $totalSystemRevenue += (float) ($stats['total_revenue'] ?? 0);
            $monthlySystemRevenue += (float) ($stats['monthly_revenue'] ?? 0);
            $totalOrders += (int) ($stats['total_orders'] ?? 0);
            $monthlyOrders += (int) ($stats['monthly_orders'] ?? 0);
            $totalUsers += (int) ($stats['users'] ?? 0);
            $totalProducts += (int) ($stats['products'] ?? 0);
            $totalCustomers += (int) ($stats['customers'] ?? 0);
            $totalWarehouses += (int) ($stats['warehouses'] ?? 0);
        }

        // Get recent tenants directly from preloaded collection
        $recentTenants = $allTenants->sortByDesc('created_at')->take(5)->values();

        // Get top performing tenants by revenue directly from preloaded collection
        $topTenants = $allTenants->sortByDesc(fn ($tenant) => (float) ($tenant->usage_stats['total_revenue'] ?? 0))->take(5)->values();

        // Get tenant growth (new tenants this month)
        $newTenantsThisMonth = Tenant::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        // Get tenant growth (new tenants last month)
        $newTenantsLastMonth = Tenant::whereYear('created_at', now()->subMonth()->year)
            ->whereMonth('created_at', now()->subMonth()->month)
            ->count();

        // Calculate growth percentage
        $tenantGrowthPercentage = $newTenantsLastMonth > 0
            ? round((($newTenantsThisMonth - $newTenantsLastMonth) / $newTenantsLastMonth) * 100, 1)
            : ($newTenantsThisMonth > 0 ? 100 : 0);

        // Invoice and Payment Statistics
        $totalInvoices = Invoice::count();
        $paidInvoices = Invoice::query()->where('status', 'paid')->count();
        $pendingInvoices = Invoice::query()->where('status', 'pending')->count();
        $totalInvoiceRevenue = Invoice::query()->where('status', 'paid')->sum('total_amount');
        $monthlyInvoiceRevenue = Invoice::query()->where('status', 'paid')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('total_amount');
        $pendingInvoiceAmount = Invoice::query()->where('status', 'pending')->sum('due_amount');

        // Payment method distribution
        $paymentMethodDistribution = Invoice::select('payment_method', app('db')->raw('count(*) as count'))
            ->whereNotNull('payment_method')
            ->groupBy('payment_method')
            ->get()
            ->pluck('count', 'payment_method')
            ->toArray();

        // Recent invoices
        $recentInvoices = Invoice::orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Payment gateway status
        $bkashConfigured = ! empty(config('bkash.bkash_app_key')) &&
                           ! empty(config('bkash.bkash_app_secret')) &&
                           ! empty(config('bkash.bkash_username')) &&
                           ! empty(config('bkash.bkash_password'));
        $piprapayConfigured = ! empty(config('piprapay.api_key')) &&
                              ! empty(config('piprapay.api_secret'));
        $uddoktapayConfigured = ! empty(config('uddoktapay.api_key'));

        // Data refresh timestamp
        $dataRefreshedAt = now();

        return view('super-admin.dashboard', compact(
            'totalTenants',
            'activeTenants',
            'suspendedTenants',
            'trialTenants',
            'recentTenants',
            'planDistribution',
            'totalSystemRevenue',
            'monthlySystemRevenue',
            'totalOrders',
            'monthlyOrders',
            'totalUsers',
            'totalProducts',
            'totalCustomers',
            'totalWarehouses',
            'topTenants',
            'newTenantsThisMonth',
            'newTenantsLastMonth',
            'tenantGrowthPercentage',
            'dataRefreshedAt',
            'totalInvoices',
            'paidInvoices',
            'pendingInvoices',
            'totalInvoiceRevenue',
            'monthlyInvoiceRevenue',
            'pendingInvoiceAmount',
            'paymentMethodDistribution',
            'recentInvoices',
            'bkashConfigured',
            'piprapayConfigured',
            'uddoktapayConfigured'
        ));
    }

    /**
     * List all tenants with enhanced details and owner user monitoring.
     */
    public function tenants(
        Request $request,
        ListTenantsAction $action
    ) {
        $this->authorize('viewAny', Tenant::class);

        $data = $action->run($request->all());

        return view('super-admin.tenants', $data);
    }

    /**
     * Display a dedicated listing of Tenant Owner Accounts and their owned subscriptions.
     */
    public function tenantOwners(
        Request $request,
        ListTenantOwnersAction $action
    ) {
        $this->authorize('viewAny', Tenant::class);

        $data = $action->run($request->all());

        return view('super-admin.tenant-owners', $data);
    }

    /**
     * Show tenant details.
     */
    public function show(Request $request, $id)
    {
        $tenant = Tenant::with('domains')->findOrFail($id);
        $this->healTenantRbac($tenant);

        $data = app(GetTenantAction::class)->run($tenant, $request);

        return view('super-admin.tenant-details', $data);
    }

    /**
     * Edit tenant (suspend/activate, update plan, limits).
     */
    public function edit($id)
    {
        $tenant = Tenant::with('domains')->findOrFail($id);
        $plans = Plan::active()->orderBy('sort_order')->get();

        $resourceLimits = $this->normalizeResourceLimits($tenant->resource_limits);
        if (! is_array($resourceLimits) || empty($resourceLimits)) {
            $resourceLimits = Tenant::getDefaultLimitsForPlan($tenant->plan ?? 'basic');
        }
        // Backward compatibility: older records may use warehouse_limit instead of outlet_limit.
        if (! array_key_exists('outlet_limit', $resourceLimits) && array_key_exists('warehouse_limit', $resourceLimits)) {
            $resourceLimits['outlet_limit'] = $resourceLimits['warehouse_limit'];
        }
        if (! array_key_exists('warehouse_limit', $resourceLimits) && array_key_exists('outlet_limit', $resourceLimits)) {
            $resourceLimits['warehouse_limit'] = $resourceLimits['outlet_limit'];
        }

        // Get tenant admin user from tenant database
        $adminUser = null;
        $adminData = $tenant->data ?? [];

        try {
            $tenant->run(function () use (&$adminUser, $adminData) {
                // Try to find admin user by email stored in tenant data
                if (! empty($adminData['admin_email'])) {
                    $adminUser = User::query()->where('email', $adminData['admin_email'])->first();
                }

                // If not found by email, get the first user (admin is usually the first)
                if (! $adminUser) {
                    $adminUser = User::first();
                }
            });
        } catch (\Exception $e) {
            // Tenant database might not exist or be accessible
            $adminUser = null;
        }

        // Fallback to data stored in tenant if user not found in database
        if (! $adminUser && ! empty($adminData)) {
            $adminUser = (object) [
                'name' => $adminData['admin_name'] ?? 'Admin',
                'email' => $adminData['admin_email'] ?? '',
            ];
        }

        return view('super-admin.tenant-edit', compact('tenant', 'plans', 'resourceLimits', 'adminUser'));
    }

    /**
     * Update tenant.
     */
    public function update(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);

        if ($request->filled('primary_domain')) {
            $request->merge([
                'primary_domain' => TenantDomain::normalizeForStorage((string) $request->input('primary_domain')),
            ]);
        }

        // Get valid plan slugs from database
        $validPlanSlugs = Plan::active()->pluck('slug')->toArray();
        $planValidation = ! empty($validPlanSlugs) ? 'nullable|in:'.implode(',', $validPlanSlugs) : 'nullable|string';

        $rules = [
            'plan' => $planValidation,
            'is_active' => 'boolean',
            'is_suspended' => 'boolean',
            'suspension_reason' => 'nullable|string|max:255',
            'trial_ends_at' => 'nullable|date',
            'subscription_ends_at' => 'nullable|date',
            'contact_email' => 'nullable|email',
            'contact_phone' => 'nullable|string',
            'notes' => 'nullable|string',
            'resource_limits' => 'nullable|array',
            'resource_limits.user_limit' => 'nullable|integer|min:0',
            'resource_limits.product_limit' => 'nullable|integer|min:0',
            'resource_limits.outlet_limit' => 'nullable|integer|min:0',
            'resource_limits.warehouse_limit' => 'nullable|integer|min:0',
            'resource_limits.order_limit' => 'nullable|integer|min:0',
            'resource_limits.storage_limit' => 'nullable|integer|min:0',
            // Admin profile fields
            'admin_name' => 'nullable|string|max:255',
            'admin_email' => 'nullable|email|max:255',
            'admin_password' => 'nullable|string',
            'admin_password_confirmation' => 'nullable|string',
            'primary_domain' => 'nullable|string|max:255',
            // Dedicated / Custom Database fields
            'use_custom_db' => 'nullable|boolean',
            'db_host' => 'nullable|string|max:255',
            'db_port' => 'nullable|integer|min:1|max:65535',
            'db_name' => 'nullable|string|max:255',
            'db_username' => 'nullable|string|max:255',
            'db_password' => 'nullable|string|max:255',
        ];

        // If password is provided, require confirmation to match
        if ($request->filled('admin_password')) {
            $rules['admin_password_confirmation'] = 'required|string|same:admin_password';
            $rules['admin_password'] = 'nullable|string|min:8';
        }

        $validated = $request->validate($rules);

        if (isset($validated['resource_limits'])) {
            $validated['resource_limits'] = $this->normalizeResourceLimits($validated['resource_limits']);
        }

        if (isset($validated['resource_limits']) && is_array($validated['resource_limits'])) {
            // Keep both keys in sync for compatibility across old/new code paths.
            if (array_key_exists('outlet_limit', $validated['resource_limits']) && ! array_key_exists('warehouse_limit', $validated['resource_limits'])) {
                $validated['resource_limits']['warehouse_limit'] = $validated['resource_limits']['outlet_limit'];
            }
            if (array_key_exists('warehouse_limit', $validated['resource_limits']) && ! array_key_exists('outlet_limit', $validated['resource_limits'])) {
                $validated['resource_limits']['outlet_limit'] = $validated['resource_limits']['warehouse_limit'];
            }

            foreach (['user_limit', 'product_limit', 'outlet_limit', 'warehouse_limit', 'order_limit', 'storage_limit'] as $limitKey) {
                if (array_key_exists($limitKey, $validated['resource_limits']) && $validated['resource_limits'][$limitKey] !== null && $validated['resource_limits'][$limitKey] !== '') {
                    $validated['resource_limits'][$limitKey] = (int) $validated['resource_limits'][$limitKey];
                }
            }
        }

        // If plan changed, update default limits
        if (isset($validated['plan']) && $validated['plan'] !== $tenant->plan) {
            $defaultLimits = Tenant::getDefaultLimitsForPlan($validated['plan']);
            $customLimits = [];
            if (isset($validated['resource_limits']) && is_array($validated['resource_limits'])) {
                // Only non-null/non-empty values should override plan defaults.
                foreach ($validated['resource_limits'] as $k => $v) {
                    if ($v !== null && $v !== '') {
                        $customLimits[$k] = $v;
                    }
                }
            }
            $validated['resource_limits'] = array_merge($defaultLimits, $customLimits);
        }

        // Convert dates
        if (isset($validated['trial_ends_at'])) {
            $validated['trial_ends_at'] = $validated['trial_ends_at'] ? Carbon::parse($validated['trial_ends_at']) : null;
        }
        if (isset($validated['subscription_ends_at'])) {
            $validated['subscription_ends_at'] = $validated['subscription_ends_at'] ? Carbon::parse($validated['subscription_ends_at']) : null;
        }

        // Handle boolean fields
        $validated['is_active'] = $request->has('is_active');
        $validated['is_suspended'] = $request->has('is_suspended');

        // Dedicated / Custom DB updates
        $useCustomDb = $request->has('use_custom_db');
        $validated['use_custom_db'] = $useCustomDb;
        $tenantData = $tenant->data ?? [];
        $tenantData['use_custom_db'] = $useCustomDb;

        if ($useCustomDb) {
            if ($request->filled('db_host')) {
                $validated['tenancy_db_host'] = $request->input('db_host');
                $tenantData['tenancy_db_host'] = $request->input('db_host');
            }
            if ($request->filled('db_port')) {
                $validated['tenancy_db_port'] = (int) $request->input('db_port');
                $tenantData['tenancy_db_port'] = (int) $request->input('db_port');
            }
            if ($request->filled('db_name')) {
                $validated['tenancy_db_name'] = $request->input('db_name');
                $tenantData['tenancy_db_name'] = $request->input('db_name');
            }
            if ($request->filled('db_username')) {
                $validated['tenancy_db_username'] = $request->input('db_username');
                $tenantData['tenancy_db_username'] = $request->input('db_username');
            }
            if ($request->filled('db_password')) {
                $validated['tenancy_db_password'] = $request->input('db_password');
                $tenantData['tenancy_db_password'] = $request->input('db_password');
            }
        } else {
            unset(
                $tenantData['tenancy_db_host'],
                $tenantData['tenancy_db_port'],
                $tenantData['tenancy_db_username'],
                $tenantData['tenancy_db_password']
            );
            $validated['tenancy_db_host'] = null;
            $validated['tenancy_db_port'] = null;
            $validated['tenancy_db_username'] = null;
            $validated['tenancy_db_password'] = null;
        }

        $validated['data'] = $tenantData;

        unset($validated['db_host'], $validated['db_port'], $validated['db_name'], $validated['db_username'], $validated['db_password']);

        $primaryDomain = $validated['primary_domain'] ?? null;
        unset($validated['primary_domain']);

        // Update tenant
        $tenant->update($validated);

        if (is_string($primaryDomain) && $primaryDomain !== '') {
            $normalizedDomain = TenantDomain::normalizeForStorage($primaryDomain);
            $existingDomain = $tenant->domains()->first();

            if ($existingDomain) {
                $domainTaken = Domain::query()
                    ->where('domain', $normalizedDomain)
                    ->where('id', '!=', $existingDomain->id)
                    ->exists();

                if (! $domainTaken && $existingDomain->domain !== $normalizedDomain) {
                    $existingDomain->update(['domain' => $normalizedDomain]);
                }
            } elseif (! Domain::query()->where('domain', $normalizedDomain)->exists()) {
                $tenant->domains()->create(['domain' => $normalizedDomain]);
            }
        }

        // Force-persist plan on the real central tenants table column.
        // This avoids stale virtual-column reads for legacy records.
        if (array_key_exists('plan', $validated)) {
            app('db')->connection(config('tenancy.database.central_connection', 'central'))
                ->table('tenants')
                ->where('id', $tenant->id)
                ->update([
                    'plan' => $validated['plan'],
                    'updated_at' => now(),
                ]);
            $tenant->setAttribute('plan', $validated['plan']);
        }

        // Auto-heal RBAC so plan modules can actually render for tenant users.
        $this->healTenantRbac($tenant);

        // Update admin user profile if provided
        if ($request->filled('admin_name') || $request->filled('admin_email') || $request->filled('admin_password')) {
            try {
                $adminData = $tenant->data ?? [];
                $oldEmail = $adminData['admin_email'] ?? null;

                $tenant->run(function () use ($request, $oldEmail) {
                    // Find admin user by old email first (before it gets changed)
                    $adminUser = null;
                    if ($oldEmail) {
                        $adminUser = User::query()->where('email', $oldEmail)->first();
                    }

                    // If not found by old email, try to find by new email (in case it wasn't in data)
                    if (! $adminUser && $request->filled('admin_email')) {
                        $adminUser = User::query()->where('email', $request->admin_email)->first();
                    }

                    // If still not found, get the first user (admin is usually the first)
                    if (! $adminUser) {
                        $adminUser = User::first();
                    }

                    // If no user exists at all, create one (only if we have required fields)
                    if (! $adminUser && $request->filled('admin_email')) {
                        // Generate a random password if not provided
                        $password = $request->filled('admin_password')
                            ? $request->admin_password
                            : Str::random(16);

                        // Create new admin user
                        $adminUser = User::query()->create([
                            'name' => $request->admin_name ?? 'Admin',
                            'email' => $request->admin_email,
                            'password' => Hash::make($password),
                            'email_verified_at' => now(),
                        ]);
                    } elseif ($adminUser) {
                        // Update existing admin user
                        $emailChanged = false;

                        if ($request->filled('admin_name')) {
                            $adminUser->name = $request->admin_name;
                        }

                        if ($request->filled('admin_email')) {
                            $newEmail = $request->admin_email;

                            // Only update if email is actually different
                            if ($adminUser->email !== $newEmail) {
                                // Check if email is already taken by another user
                                $existingUser = User::query()->where('email', $newEmail)
                                    ->where('id', '!=', $adminUser->id)
                                    ->first();

                                if (! $existingUser) {
                                    $adminUser->email = $newEmail;
                                    $emailChanged = true;
                                }
                            }
                        }

                        if ($request->filled('admin_password')) {
                            $adminUser->password = Hash::make($request->admin_password);
                        }

                        $adminUser->save();
                    }
                });

                // Update tenant data field with new admin info
                $tenant->refresh();
                $tenantData = $tenant->data ?? [];

                // Get final admin user data after update
                $finalAdminUser = null;
                $tenant->run(function () use (&$finalAdminUser, $request, $oldEmail) {
                    $finalAdminUser = User::query()->where('email', $request->admin_email ?? $oldEmail)->first();
                    if (! $finalAdminUser) {
                        $finalAdminUser = User::first();
                    }
                });

                if ($finalAdminUser) {
                    $tenantData['admin_name'] = $finalAdminUser->name;
                    $tenantData['admin_email'] = $finalAdminUser->email;
                    $tenant->admin_name = $finalAdminUser->name;
                    $tenant->admin_email = $finalAdminUser->email;
                } else {
                    if ($request->filled('admin_name')) {
                        $tenantData['admin_name'] = $request->admin_name;
                        $tenant->admin_name = $request->admin_name;
                    }
                    if ($request->filled('admin_email')) {
                        $tenantData['admin_email'] = $request->admin_email;
                        $tenant->admin_email = $request->admin_email;
                    }
                }

                unset($tenantData['admin_password']);
                if ($request->filled('admin_password')) {
                    $tenantData['admin_password_updated_at'] = now()->toDateTimeString();
                }

                $tenant->data = $tenantData;
                $tenant->save();

                // Synchronize Central User account for seamless client portal & SSO access
                try {
                    $targetCentralEmail = $request->admin_email ?? $oldEmail ?? ($finalAdminUser?->email);
                    $centralUser = null;
                    if ($tenant->user_id) {
                        $centralUser = User::on('central')->find($tenant->user_id);
                    }
                    if (! $centralUser && $targetCentralEmail) {
                        $centralUser = User::on('central')->where('email', $targetCentralEmail)->first();
                    }
                    if ($centralUser) {
                        if ($request->filled('admin_name')) {
                            $centralUser->name = $request->admin_name;
                        }
                        if ($request->filled('admin_email')) {
                            $centralUser->email = $request->admin_email;
                        }
                        if ($request->filled('admin_password')) {
                            $centralUser->password = Hash::make($request->admin_password);
                        }
                        $centralUser->save();
                    }
                } catch (\Throwable $centralSyncErr) {
                    \Illuminate\Support\Facades\Log::warning('SuperAdminController: Failed to sync central user account: '.$centralSyncErr->getMessage());
                }

            } catch (\Exception $e) {
                // Log error but don't fail the entire update
                \Log::warning('Failed to update tenant admin user: '.$e->getMessage());

                // Return with error message
                return back()->withInput()
                    ->withErrors(['admin_profile' => 'Failed to update admin profile: '.$e->getMessage()]);
            }
        }

        // Update cached stats
        $this->usageService->updateCachedStats($tenant);

        return redirect()->route('super-admin.tenants.show', $tenant->id)
            ->with('success', 'Tenant updated successfully!');
    }

    /**
     * Normalize resource limits that may be stored as heavily escaped JSON strings.
     */
    protected function normalizeResourceLimits($value): array
    {
        if (is_array($value)) {
            $nonEmpty = array_filter($value, static fn ($v) => $v !== null && $v !== '');

            return empty($nonEmpty) ? [] : $value;
        }

        if ($value === null || $value === '') {
            return [];
        }

        $decoded = $value;
        for ($i = 0; $i < 6; $i++) {
            if (is_array($decoded)) {
                return $decoded;
            }
            if (! is_string($decoded)) {
                break;
            }

            $candidate = json_decode($decoded, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $decoded = $candidate;

                continue;
            }

            $stripped = stripcslashes($decoded);
            if ($stripped === $decoded) {
                break;
            }
            $decoded = $stripped;
        }

        if (! is_array($decoded)) {
            return [];
        }

        $nonEmpty = array_filter($decoded, static fn ($v) => $v !== null && $v !== '');

        return empty($nonEmpty) ? [] : $decoded;
    }

    /**
     * Suspend tenant.
     */
    public function suspend(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);

        $validated = $request->validate([
            'suspension_reason' => 'required|string|max:255',
        ]);

        $tenant->update([
            'is_suspended' => true,
            'suspension_reason' => $validated['suspension_reason'],
        ]);

        return back()->with('success', 'Tenant suspended successfully!');
    }

    /**
     * Activate tenant.
     */
    public function activate($id)
    {
        $tenant = Tenant::findOrFail($id);

        $tenant->update([
            'is_suspended' => false,
            'suspension_reason' => null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Tenant activated successfully!');
    }

    /**
     * Refresh usage stats for all tenants.
     */
    public function refreshStats()
    {
        $tenants = Tenant::all();
        foreach ($tenants as $tenant) {
            $this->usageService->updateCachedStats($tenant);
        }

        return back()->with('success', 'Usage statistics refreshed for all tenants!');
    }

    /**
     * Download a backup for a specific tenant from super-admin panel.
     */
    public function downloadBackup(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);
        $validated = $request->validate([
            'backup_date' => 'nullable|date',
        ]);
        $backupDate = $validated['backup_date'] ?? null;

        tenancy()->initialize($tenant);
        try {
            $data = $this->backupRestoreService->exportData($backupDate);
            $suffix = $backupDate ? '-date-'.$backupDate : '';
            $filename = 'backup-'.$tenant->id.$suffix.'-'.now()->format('Y-m-d-His').'.json';

            return response()->streamDownload(
                function () use ($data) {
                    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                },
                $filename,
                ['Content-Type' => 'application/json']
            );
        } finally {
            tenancy()->end();
        }
    }

    /**
     * Restore a backup for a specific tenant from super-admin panel.
     */
    public function restoreBackup(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);

        $request->validate([
            'backup_file' => ['required', 'file', 'max:512000'],
            'confirm_restore' => 'required|string|in:RESTORE',
        ], [
            'confirm_restore.in' => 'You must type RESTORE to confirm.',
        ]);

        $file = $request->file('backup_file');
        if (strtolower($file->getClientOriginalExtension()) !== 'json') {
            return redirect()->route('super-admin.tenants.show', $tenant->id)
                ->withErrors(['error' => 'Backup file must be a .json file.']);
        }

        $content = file_get_contents($file->getRealPath());

        tenancy()->initialize($tenant);
        try {
            $results = $this->backupRestoreService->importData($content);
        } catch (\Throwable $e) {
            return redirect()->route('super-admin.tenants.show', $tenant->id)
                ->withErrors(['error' => 'Restore failed: '.$e->getMessage()]);
        } finally {
            tenancy()->end();
        }

        $msg = "Backup restored for tenant '{$tenant->id}'. Imported {$results['imported']} records.";
        if (! empty($results['errors'])) {
            $msg .= ' Some errors: '.implode('; ', array_slice($results['errors'], 0, 5));
            if (count($results['errors']) > 5) {
                $msg .= ' ('.(count($results['errors']) - 5).' more)';
            }
        }

        return redirect()->route('super-admin.tenants.show', $tenant->id)->with('success', $msg);
    }

    /**
     * Show master password verification form.
     */
    public function showMasterPasswordForm(Request $request, $tenantId = null)
    {
        $tenantId = $tenantId ?? $request->input('tenant_id');

        if (! $tenantId) {
            return redirect()->route('super-admin.tenants')
                ->with('error', 'Tenant ID is required');
        }

        $tenant = Tenant::with('domains')->findOrFail($tenantId);
        $primaryDomain = $tenant->domains->first();

        return view('super-admin.verify-master-password', compact('tenant', 'primaryDomain'));
    }

    /**
     * Verify master password and redirect to tenant.
     */
    public function verifyMasterPassword(Request $request)
    {
        $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'master_password' => 'required|string',
        ]);

        $masterPassword = config('auth.master_password');
        if (empty($masterPassword)) {
            return back()->withErrors(['master_password' => 'Master password is not configured. Set MASTER_PASSWORD in .env']);
        }

        if ($request->master_password !== $masterPassword) {
            return back()->withErrors(['master_password' => 'Invalid master password']);
        }

        $tenant = Tenant::with('domains')->findOrFail($request->tenant_id);
        $primaryDomain = $tenant->domains->first();

        if (! $primaryDomain) {
            return back()->withErrors(['error' => 'Tenant does not have a domain configured']);
        }

        // Generate a signed temporary token for cross-domain access (valid for 10 minutes)
        $token = $this->generateSuperAdminToken($tenant);

        // Build tenant URL with token - use the same protocol and port as current request
        $protocol = $request->getScheme();
        $port = $request->getPort();
        $portString = ($port && $port != 80 && $port != 443) ? ':'.$port : '';
        $tenantUrl = $protocol.'://'.$primaryDomain->domain.$portString.'/login?token='.urlencode($token);

        return redirect($tenantUrl);
    }

    /**
     * Access tenant directly with master password (from tenant list).
     */
    public function accessTenant(Request $request, $tenantId)
    {
        $request->validate([
            'master_password' => 'required|string',
        ]);

        $masterPassword = config('auth.master_password');
        if (empty($masterPassword)) {
            return back()->withErrors(['master_password' => 'Master password is not configured. Set MASTER_PASSWORD in .env']);
        }

        if ($request->master_password !== $masterPassword) {
            return back()->withErrors(['master_password' => 'Invalid master password']);
        }

        $tenant = Tenant::with('domains')->findOrFail($tenantId);
        $primaryDomain = $tenant->domains->first();

        if (! $primaryDomain) {
            return back()->withErrors(['error' => 'Tenant does not have a domain configured']);
        }

        // Generate a signed temporary token for cross-domain access (valid for 10 minutes)
        $token = $this->generateSuperAdminToken($tenant);

        // Build tenant URL with token - use the same protocol and port as current request
        $protocol = $request->getScheme();
        $port = $request->getPort();
        $portString = ($port && $port != 80 && $port != 443) ? ':'.$port : '';
        $tenantUrl = $protocol.'://'.$primaryDomain->domain.$portString.'/login?token='.urlencode($token);

        return redirect($tenantUrl);
    }

    /**
     * Generate signed temporary token for cross-domain tenant access.
     */
    protected function generateSuperAdminToken(Tenant $tenant): string
    {
        $apiToken = (string) $tenant->getOrCreateCentralApiToken();

        $payload = [
            'type' => 'super_admin_access',
            'super_admin_id' => Auth::id(),
            'tenant_id' => $tenant->id,
            'issued_at' => now()->timestamp,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ];

        $encodedPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $encodedPayload, $apiToken);

        return 'v2.'.$encodedPayload.'.'.$signature;
    }

    /**
     * Ensure tenant RBAC baseline is healthy:
     * - roles/permissions are seeded
     * - non-super-admin users have at least one role
     */
    protected function healTenantRbac(Tenant $tenant): void
    {
        try {
            $tenant->run(function () {
                $needsSeed = Role::count() === 0 || Permission::count() === 0;
                if ($needsSeed) {
                    Artisan::call('db:seed', [
                        '--class' => 'Database\\Seeders\\PermissionSeeder',
                        '--force' => true,
                    ]);
                }

                $adminRole = Role::query()->where('slug', 'admin')->where('is_active', true)->first()
                    ?? Role::query()->where('is_active', true)
                        ->orderByDesc('is_system')
                        ->orderBy('id')
                        ->first();

                if (! $adminRole) {
                    return;
                }

                $users = User::query()->where('is_super_admin', false)->get();
                foreach ($users as $user) {
                    if (! $user->roles()->exists()) {
                        $user->assignRole((int) $adminRole->id);
                    }
                }
            });
        } catch (\Exception $e) {
            \Log::warning('Failed to auto-heal tenant RBAC', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
