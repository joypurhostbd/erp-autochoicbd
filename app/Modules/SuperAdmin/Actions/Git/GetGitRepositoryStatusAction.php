<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Abstracts\Actions\Action;

class GetGitRepositoryStatusAction extends Action
{
    public function __construct(
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function run(): array
    {
        $status = $this->gitManagerService->getStatus();
        $branches = $this->gitManagerService->getBranches();
        $recentCommits = $this->gitManagerService->getCommitHistory(20);
        $tenantRepositories = $this->gitManagerService->getTenantRepositoriesStatus();

        return [
            'status' => $status,
            'branches' => $branches,
            'recent_commits' => $recentCommits,
            'tenant_repositories' => $tenantRepositories,
            'tenant_branches' => $tenantRepositories,
            'all_tenants' => $this->gitManagerService->getAllTenantsForGitManagement(),
        ];
    }
}
