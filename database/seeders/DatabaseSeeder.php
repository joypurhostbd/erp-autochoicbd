<?php

namespace Database\Seeders;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Check if we're in tenant context
        if (tenant('id')) {
            // Seed tenant database
            $this->call(TenantDatabaseSeeder::class);
        } else {

            if (User::where('email', 'test@example.com')->doesntExist()) {

                // Seed central database
                User::create([
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                    'password' => Hash::make('password'),
                    'is_super_admin' => false,
                ]);

            }

            $this->call([
                SuperAdminSeeder::class,
                ModuleSeeder::class,
                PlanModuleSeeder::class,
            ]);
        }
    }
}
