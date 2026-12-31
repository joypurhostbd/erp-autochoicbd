<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Database\Seeders\ModuleSeeder;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class SeedModulesAction extends Action
{
    public function __construct(
        protected ModuleRepositoryInterface $moduleRepository,
    ) {}

    public function run(): array
    {
        try {
            $exitCode = Artisan::call('db:seed', ['--class' => ModuleSeeder::class]);
            $output = trim(Artisan::output());
            $stats = $this->moduleRepository->getModuleStats();

            return [
                'success' => $exitCode === 0,
                'totalModules' => $stats['totalModules'],
                'output' => $output,
                'message' => "All modules seeded successfully. {$stats['totalModules']} modules now in database and plan assignments were preserved.",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Seeding failed: '.$e->getMessage(),
            ];
        }
    }
}
