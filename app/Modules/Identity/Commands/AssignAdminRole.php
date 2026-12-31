<?php

namespace App\Modules\Identity\Commands;

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;

class AssignAdminRole extends Command
{
    protected $signature = 'user:assign-admin {user_id} {--tenant= : Tenant ID to run command in}';

    protected $description = 'Assign Administrator role to a user';

    public function handle()
    {
        $userId = $this->argument('user_id');
        $tenantId = $this->option('tenant');

        // If tenant is specified, run in tenant context
        if ($tenantId) {
            $tenant = Tenant::find($tenantId);
            if (! $tenant) {
                $this->error("Tenant '{$tenantId}' not found.");

                return 1;
            }

            return $tenant->run(function () use ($userId) {
                return $this->assignRoleToUser($userId);
            });
        }

        // Otherwise, try to use current tenant context or find user in any tenant
        return $this->assignRoleToUser($userId);
    }

    protected function assignRoleToUser($userId)
    {
        $user = User::find($userId);
        if (! $user) {
            $this->error("User ID {$userId} not found.");

            return 1;
        }

        // Find admin role (slug is 'admin' not 'administrator')
        $adminRole = Role::where('slug', 'admin')->where('is_active', true)->first();

        if (! $adminRole) {
            $this->error('Administrator role not found. Please run the PermissionSeeder first.');

            return 1;
        }

        // Check if user already has the role
        if ($user->hasRole('admin')) {
            $this->info("User ID {$userId} ({$user->name}) already has the Administrator role.");

            return 0;
        }

        // Assign the role
        $user->assignRole($adminRole->id);

        $this->info("Successfully assigned Administrator role to User ID {$userId} ({$user->name}).");

        return 0;
    }
}
