<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Abstracts\Actions\Action;

class ManageGitBranchAction extends Action
{
    public function __construct(
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * Checkout branch.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function checkout(string $branch, bool $stashBeforeCheckout = false): array
    {
        return $this->gitManagerService->checkout($branch, $stashBeforeCheckout);
    }

    /**
     * Create new branch.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function create(string $branchName, string $baseBranch = 'HEAD', bool $checkout = true): array
    {
        return $this->gitManagerService->createBranch($branchName, $baseBranch, $checkout);
    }

    /**
     * Delete branch.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function delete(string $branchName, bool $force = false): array
    {
        return $this->gitManagerService->deleteBranch($branchName, $force);
    }
}
