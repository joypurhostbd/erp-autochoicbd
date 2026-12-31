<?php

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UserEmployeeSyncService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateTenantAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:create-admin {tenant_id} {--email=} {--password=} {--name=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or update admin user for a tenant';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenantId = $this->argument('tenant_id');

        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found!");

            return 1;
        }

        $this->info("Processing tenant '{$tenantId}'...");

        // Get admin credentials from tenant data or command options
        $adminData = $tenant->data ?? [];

        $email = $this->option('email') ?? $adminData['admin_email'] ?? null;
        $password = $this->option('password') ?? $adminData['admin_password'] ?? null;
        $name = $this->option('name') ?? $adminData['admin_name'] ?? 'Admin';

        if (! $email) {
            $email = $this->ask('Enter admin email');
        }

        if (! $password) {
            $password = $this->secret('Enter admin password');
            $passwordConfirmation = $this->secret('Confirm admin password');

            if ($password !== $passwordConfirmation) {
                $this->error('Passwords do not match!');

                return 1;
            }
        }

        try {
            $tenant->run(function () use ($email, $password, $name) {
                // Check if user already exists
                $existingUser = User::where('email', $email)->first();

                if ($existingUser) {
                    // Update existing user
                    $existingUser->update([
                        'name' => $name,
                        'password' => Hash::make($password),
                        'email_verified_at' => now(),
                    ]);
                    try {
                        app(UserEmployeeSyncService::class)->syncUserToEmployee($existingUser, [
                            'department' => 'Administration',
                        ]);
                    } catch (\Throwable) {
                    }
                    $this->info("✓ Updated existing admin user: {$email}");
                } else {
                    // Create new admin user
                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => Hash::make($password),
                        'email_verified_at' => now(),
                    ]);
                    try {
                        app(UserEmployeeSyncService::class)->syncUserToEmployee($user, [
                            'department' => 'Administration',
                        ]);
                    } catch (\Throwable) {
                    }
                    $this->info("✓ Created admin user: {$email} (ID: {$user->id})");
                }
            });

            // Update tenant data field with admin info (do NOT store plaintext password)
            $tenant->data = array_merge($adminData, [
                'admin_name' => $name,
                'admin_email' => $email,
                // admin_password intentionally NOT stored — security: never persist plaintext passwords
            ]);
            $tenant->save();

            $this->info('✓ Tenant admin user created/updated successfully!');
            $this->info("  Email: {$email}");
            $this->info("  Name: {$name}");

            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to create admin user: '.$e->getMessage());
            $this->error($e->getTraceAsString());

            return 1;
        }
    }
}
