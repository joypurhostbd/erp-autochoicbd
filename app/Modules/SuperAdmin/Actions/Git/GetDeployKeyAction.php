<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Abstracts\Actions\Action;

class GetDeployKeyAction extends Action
{
    public function __construct(
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * @return array{has_key: bool, public_key: ?string, key_type: ?string, created_at: ?string}
     */
    public function run(): array
    {
        return $this->gitManagerService->getDeployKeyInfo();
    }
}
