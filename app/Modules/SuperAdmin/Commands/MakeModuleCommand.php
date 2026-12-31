<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeModuleCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:make-module 
                            {name : The module name (e.g. Crm, Product, Inventory)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scaffold a complete new Module folder structure in app/Modules/';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $module = Str::studly($this->argument('name'));
        $basePath = config('modules.path', base_path('new/app/Modules'));
        $modulePath = "{$basePath}/{$module}";

        if (is_dir($modulePath)) {
            $this->error("Module {$module} already exists at {$modulePath}!");

            return Command::FAILURE;
        }

        $subfolders = [
            'Actions',
            'Dtos',
            'Models',
            'Events',
            'Listeners',
            'Providers',
            'Routes',
            'UI/WEB/Views',
            'UI/API/Resources',
            'Data/Migrations',
            'Tests/Unit',
            'Tests/Feature',
        ];

        foreach ($subfolders as $sub) {
            $dir = "{$modulePath}/{$sub}";
            mkdir($dir, 0755, true);
            $this->info('Created: '.Str::after($dir, base_path().DIRECTORY_SEPARATOR));
        }

        // Web Routes
        $webRoute = "{$modulePath}/Routes/web.php";
        file_put_contents($webRoute, "<?php\n\ndeclare(strict_types=1);\n\nuse Illuminate\\Support\\Facades\\Route;\n\n// {$module} Module Web Routes\n");

        // API Routes
        $apiRoute = "{$modulePath}/Routes/api.php";
        file_put_contents($apiRoute, "<?php\n\ndeclare(strict_types=1);\n\nuse Illuminate\\Support\\Facades\\Route;\n\n// {$module} Module API Routes\n");

        // Service Provider
        $providerPath = "{$modulePath}/Providers/{$module}ServiceProvider.php";
        $providerContent = <<<PHP
<?php

declare(strict_types=1);

namespace App\Modules\\{$module}\Providers;

use Illuminate\Support\ServiceProvider;

class {$module}ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register {$module} bindings
    }

    public function boot(): void
    {
        // Boot {$module} services
    }
}
PHP;
        file_put_contents($providerPath, $providerContent);
        $this->info('Created: '.Str::after($providerPath, base_path().DIRECTORY_SEPARATOR));

        $this->info("\nModule {$module} scaffolded successfully!");

        return Command::SUCCESS;
    }
}
