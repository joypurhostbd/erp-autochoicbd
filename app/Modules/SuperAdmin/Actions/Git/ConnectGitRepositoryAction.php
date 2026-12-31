<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Abstracts\Actions\Action;

class ConnectGitRepositoryAction extends Action
{
    public function __construct(
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * @return array{success: bool, message: string, logs: array<int, string>}
     */
    public function run(string $remoteUrl, string $defaultBranch = 'main', ?string $githubToken = null): array
    {
        return $this->gitManagerService->connectRepository($remoteUrl, $defaultBranch, $githubToken);
    }
}
