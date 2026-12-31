<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeModuleActionCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:make-action 
                            {module : The target module name (e.g. Crm, Product, Sales)} 
                            {name : The Action class name (e.g. CreateCustomer)}
                            {--dto : Generate a matching DTO class as well}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a new Single-Action and optional DTO in a specific Module';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $module = Str::studly($this->argument('module'));
        $name = Str::studly($this->argument('name'));

        if (! Str::endsWith($name, 'Action')) {
            $actionName = $name.'Action';
            $baseName = $name;
        } else {
            $actionName = $name;
            $baseName = Str::beforeLast($name, 'Action');
        }

        $dtoName = $baseName.'Dto';

        $modulePath = base_path("new/app/Modules/{$module}");
        $actionsDir = "{$modulePath}/Actions";
        $dtosDir = "{$modulePath}/Dtos";

        if (! is_dir($actionsDir)) {
            mkdir($actionsDir, 0755, true);
        }

        $actionFile = "{$actionsDir}/{$actionName}.php";

        if (file_exists($actionFile)) {
            $this->error("Action {$actionName} already exists in Module {$module}!");

            return Command::FAILURE;
        }

        $actionContent = $this->getActionStub($module, $actionName, $dtoName, $this->option('dto'));
        file_put_contents($actionFile, $actionContent);

        $this->info("Created Action: new/app/Modules/{$module}/Actions/{$actionName}.php");

        if ($this->option('dto')) {
            if (! is_dir($dtosDir)) {
                mkdir($dtosDir, 0755, true);
            }

            $dtoFile = "{$dtosDir}/{$dtoName}.php";
            if (! file_exists($dtoFile)) {
                $dtoContent = $this->getDtoStub($module, $dtoName);
                file_put_contents($dtoFile, $dtoContent);
                $this->info("Created DTO: new/app/Modules/{$module}/Dtos/{$dtoName}.php");
            }
        }

        return Command::SUCCESS;
    }

    protected function getActionStub(string $module, string $actionName, string $dtoName, bool $hasDto): string
    {
        $dtoImport = $hasDto ? "use App\Modules\\{$module}\Dtos\\{$dtoName};\n" : '';
        $dtoParam = $hasDto ? "{$dtoName} \$dto" : 'array $data';

        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Modules\\{$module}\Actions;

use App\Ship\Abstracts\Actions\Action;
{$dtoImport}
class {$actionName} extends Action
{
    /**
     * Execute the action logic.
     */
    public function run({$dtoParam}): mixed
    {
        return \$this->transaction(function () use (\$dto) {
            // TODO: Implement action business logic
        });
    }
}

PHP;
    }

    protected function getDtoStub(string $module, string $dtoName): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Modules\\{$module}\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class {$dtoName} extends Dto
{
    public function __construct(
        // TODO: Define DTO properties (e.g. public string \$name)
    ) {}
}

PHP;
    }
}
