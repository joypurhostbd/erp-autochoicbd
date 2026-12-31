<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Ship\Abstracts\Actions\Action;

class GenerateDeployKeyAction extends Action
{
    public function __construct(
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * @return array{success: bool, message: string, public_key: ?string, key_type?: string}
     */
    public function run(string $type = 'ed25519', string $comment = 'maccpro-erp-deploy-key'): array
    {
        return $this->gitManagerService->generateDeployKey($type, $comment);
    }
}
