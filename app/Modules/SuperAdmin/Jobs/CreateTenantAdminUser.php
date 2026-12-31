<?php

namespace App\Modules\SuperAdmin\Jobs;

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UserEmployeeSyncService;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\ManagerPinService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Stancl\Tenancy\Contracts\TenantWithDatabase;

class CreateTenantAdminUser implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public TenantWithDatabase $tenant
    ) {}

    public function handle(): void
    {
        try {
            // Refresh tenant from database to ensure we have the latest data
            $tenant = Tenant::find($this->tenant->id) ?? $this->tenant;

            // Get admin credentials from tenant attributes, virtual columns, or data array
            $tData = is_array($tenant->data) ? $tenant->data : (is_string($tenant->data) ? (json_decode($tenant->data, true) ?: []) : []);
            $thisData = is_array($this->tenant->data) ? $this->tenant->data : (is_string($this->tenant->data) ? (json_decode($this->tenant->data, true) ?: []) : []);

            $adminEmail = $this->tenant->getAttribute('admin_email')
                ?? $this->tenant->admin_email
                ?? $tenant->getAttribute('admin_email')
                ?? $tenant->admin_email
                ?? ($thisData['admin_email'] ?? null)
                ?? ($tData['admin_email'] ?? null);

            $adminPassword = $this->tenant->getAttribute('admin_password')
                ?? $this->tenant->admin_password
                ?? $tenant->getAttribute('admin_password')
                ?? $tenant->admin_password
                ?? ($thisData['admin_password'] ?? null)
                ?? ($tData['admin_password'] ?? null);

            $adminName = $this->tenant->getAttribute('admin_name')
                ?? $this->tenant->admin_name
                ?? $tenant->getAttribute('admin_name')
                ?? $tenant->admin_name
                ?? ($thisData['admin_name'] ?? null)
                ?? ($tData['admin_name'] ?? null)
                ?? 'Admin';

            $adminData = [
                'admin_name' => $adminName,
                'admin_email' => $adminEmail,
                'admin_password' => $adminPassword,
            ];

            Log::info('CreateTenantAdminUser: Processing tenant '.$tenant->id, [
                'has_admin_email' => ! empty($adminEmail),
                'admin_email' => $adminEmail ?? 'not set',
            ]);

            if (empty($adminEmail) || empty($adminPassword)) {
                // No admin credentials provided, log and skip
                Log::warning('CreateTenantAdminUser: No admin credentials found for tenant '.$tenant->id, ['data' => $adminData]);

                return;
            }

            $tenant->run(function () use ($adminData) {
                try {
                    $tenantId = tenant('id');

                    // First, ensure all tenant base seeders (Permissions, Warehouse, Categories, Products, Receipts, Accounting) are executed
                    try {
                        Artisan::call('db:seed', [
                            '--class' => 'TenantFullSeeder',
                            '--force' => true,
                        ]);
                        Log::info('CreateTenantAdminUser: TenantFullSeeder executed for tenant '.$tenantId);
                    } catch (\Throwable $seederError) {
                        Log::warning('CreateTenantAdminUser: TenantFullSeeder failed, continuing with PermissionSeeder fallback', [
                            'error' => $seederError->getMessage(),
                        ]);
                        try {
                            Artisan::call('db:seed', [
                                '--class' => 'PermissionSeeder',
                                '--force' => true,
                            ]);
                        } catch (\Throwable $pError) {
                            // ignore
                        }
                    }

                    // Check if user already exists
                    $existingUser = User::where('email', $adminData['admin_email'])->first();

                    if ($existingUser) {
                        // User already exists, update it instead
                        // Detect if password is already hashed (starts with $2y$ for bcrypt)
                        $passwordToStore = str_starts_with($adminData['admin_password'], '$2y$')
                            ? $adminData['admin_password']
                            : Hash::make($adminData['admin_password']);
                        $existingUser->update([
                            'name' => $adminData['admin_name'] ?? $existingUser->name,
                            'password' => $passwordToStore,
                            'email_verified_at' => now(),
                        ]);

                        // Ensure admin role is assigned
                        $adminRole = Role::where('slug', 'admin')->where('is_active', true)->first();
                        if ($adminRole && ! $existingUser->hasRole('admin')) {
                            $existingUser->assignRole($adminRole->id);
                            Log::info('CreateTenantAdminUser: Assigned admin role to existing user', [
                                'user_id' => $existingUser->id,
                                'role_id' => $adminRole->id,
                            ]);
                        }

                        try {
                            app(UserEmployeeSyncService::class)->syncUserToEmployee($existingUser, [
                                'department' => 'Administration',
                                'position' => $adminRole?->name ?? 'Administrator',
                            ]);
                        } catch (\Throwable $syncErr) {
                            Log::warning('CreateTenantAdminUser: Could not sync admin employee profile for existing user', [
                                'error' => $syncErr->getMessage(),
                            ]);
                        }

                        Log::info('CreateTenantAdminUser: Updated existing admin user for tenant '.$tenantId, ['email' => $adminData['admin_email']]);
                    } else {
                        // Create admin user in tenant database
                        // Detect if password is already hashed (starts with $2y$ for bcrypt)
                        $passwordToStore = str_starts_with($adminData['admin_password'], '$2y$')
                            ? $adminData['admin_password']
                            : Hash::make($adminData['admin_password']);
                        $user = User::create([
                            'tenant_id' => $tenantId,
                            'name' => $adminData['admin_name'] ?? 'Admin',
                            'email' => $adminData['admin_email'],
                            'password' => $passwordToStore,
                            'email_verified_at' => now(),
                            'is_super_admin' => false,
                        ]);

                        // Assign admin role - create if it doesn't exist
                        $adminRole = Role::where('slug', 'admin')->where('is_active', true)->first();

                        if (! $adminRole) {
                            // Create admin role if it doesn't exist
                            $adminRole = Role::create([
                                'tenant_id' => $tenantId,
                                'name' => 'Administrator',
                                'slug' => 'admin',
                                'description' => 'Full system access',
                                'is_system' => true,
                                'is_active' => true,
                            ]);
                            Log::info('CreateTenantAdminUser: Created admin role for tenant '.$tenantId);
                        }

                        // Assign the admin role to the user
                        if ($adminRole) {
                            $user->assignRole($adminRole->id);
                            Log::info('CreateTenantAdminUser: Assigned admin role to user', [
                                'user_id' => $user->id,
                                'role_id' => $adminRole->id,
                            ]);
                        }

                        try {
                            app(UserEmployeeSyncService::class)->syncUserToEmployee($user, [
                                'department' => 'Administration',
                                'position' => $adminRole?->name ?? 'Administrator',
                            ]);
                        } catch (\Throwable $syncErr) {
                            Log::warning('CreateTenantAdminUser: Could not sync admin employee profile for new user', [
                                'error' => $syncErr->getMessage(),
                            ]);
                        }

                        Log::info('CreateTenantAdminUser: Created admin user for tenant '.$tenantId, [
                            'user_id' => $user->id,
                            'email' => $adminData['admin_email'],
                            'name' => $adminData['admin_name'] ?? 'Admin',
                        ]);
                    }

                    // Set default manager PIN to 1234
                    try {
                        $managerPinService = app(ManagerPinService::class);
                        $existingPin = Setting::getValue('manager_pin');

                        // Only set if PIN doesn't exist
                        if (! $existingPin) {
                            $managerPinService->setPin('1234');
                            Log::info('CreateTenantAdminUser: Set default manager PIN to 1234 for tenant '.$tenantId);
                        } else {
                            Log::info('CreateTenantAdminUser: Manager PIN already exists for tenant '.$tenantId.', skipping default PIN setup');
                        }
                    } catch (\Exception $pinError) {
                        Log::warning('CreateTenantAdminUser: Failed to set default manager PIN', [
                            'tenant_id' => $tenantId,
                            'error' => $pinError->getMessage(),
                        ]);
                        // Don't throw - PIN setup failure shouldn't break tenant creation
                    }

                    // Ensure default warehouse exists for first-time tenant setup
                    try {
                        $warehouseCount = Warehouse::count();
                        if ($warehouseCount === 0) {
                            Warehouse::create([
                                'tenant_id' => $tenantId,
                                'name' => 'Main Warehouse',
                                'code' => 'WH-001',
                                'address' => 'Main Store',
                                'is_default' => true,
                                'is_active' => true,
                                'timezone' => 'UTC',
                                'currency' => 'BDT',
                                'tax_rate' => 0,
                                'tax_name' => 'VAT',
                                'receipt_template' => 'default',
                                'receipt_show_logo' => true,
                                'receipt_show_qr' => true,
                            ]);
                            Log::info('CreateTenantAdminUser: Created default Main Warehouse for tenant '.$tenantId);
                        } elseif (! Warehouse::where('is_default', true)->exists()) {
                            $firstWarehouse = Warehouse::where('is_active', true)->orderBy('id')->first();
                            if ($firstWarehouse) {
                                $firstWarehouse->is_default = true;
                                $firstWarehouse->save();
                            }
                        }
                    } catch (\Exception $warehouseError) {
                        Log::warning('CreateTenantAdminUser: Failed to ensure default warehouse', [
                            'tenant_id' => $tenantId,
                            'error' => $warehouseError->getMessage(),
                        ]);
                        // Don't throw - warehouse setup failure shouldn't break tenant creation
                    }
                } catch (\Exception $e) {
                    Log::error('CreateTenantAdminUser: Error creating user in tenant database', [
                        'tenant_id' => tenant('id'),
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    throw $e; // Re-throw to be caught by outer catch
                }
            });

            // Security: Purge plain-text password from central tenant data/attributes
            try {
                $freshTenant = Tenant::find($tenant->id);
                if ($freshTenant) {
                    $tData = $freshTenant->data ?? [];
                    if (isset($tData['admin_password'])) {
                        unset($tData['admin_password']);
                        $freshTenant->data = $tData;
                        $freshTenant->save();
                    }
                }
            } catch (\Throwable $cleanupErr) {
                // Ignore cleanup error
            }
        } catch (\Exception $e) {
            Log::error('CreateTenantAdminUser failed for tenant '.$this->tenant->id, [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            // Don't throw - we don't want to break tenant creation if user creation fails
            // But log it for debugging
        }
    }
}
