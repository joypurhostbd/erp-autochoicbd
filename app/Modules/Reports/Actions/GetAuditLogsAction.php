<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\AuditLogRepositoryInterface;
use App\Modules\Reports\Dtos\AuditLogFilterDto;

class GetAuditLogsAction
{
    public function __construct(
        protected readonly AuditLogRepositoryInterface $repository
    ) {}

    public function execute(AuditLogFilterDto $dto): array
    {
        $paginatedLogs = $this->repository->getPaginatedLogs($dto);
        $filterOptions = $this->repository->getFilterOptions();
        $stats = $this->repository->getLogStats();

        return [
            'auditLogs' => $paginatedLogs,
            'actions' => $filterOptions['actions'],
            'statuses' => $filterOptions['statuses'],
            'modelTypes' => $filterOptions['model_types'],
            'users' => $filterOptions['users'],
            'stats' => $stats,
        ];
    }
}
