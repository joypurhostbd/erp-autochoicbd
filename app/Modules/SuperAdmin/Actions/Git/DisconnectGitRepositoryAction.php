<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Abstracts\Actions\Action;

class DisconnectGitRepositoryAction extends Action
{
    public function __construct(
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * @return array{success: bool, message: string}
     */
    public function run(bool $removeGitFolder = false): array
    {
        return $this->gitManagerService->disconnectRepository($removeGitFolder);
    }
}
