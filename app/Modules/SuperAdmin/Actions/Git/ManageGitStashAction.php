<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Abstracts\Actions\Action;

class ManageGitStashAction extends Action
{
    public function __construct(
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * Stash changes.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function push(string $message = ''): array
    {
        return $this->gitManagerService->stash($message);
    }

    /**
     * Pop latest stash.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function pop(int $index = 0): array
    {
        return $this->gitManagerService->popStash($index);
    }

    /**
     * Discard all working tree changes.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function discard(): array
    {
        return $this->gitManagerService->discardChanges();
    }
}
