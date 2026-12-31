<?php

declare(strict_types=1);

namespace App\Modules\Reports\Contracts;

use App\Modules\Reports\Dtos\AuditLogFilterDto;
use App\Modules\Reports\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface AuditLogRepositoryInterface
{
    /**
     * Get paginated audit logs based on filter DTO.
     */
    public function getPaginatedLogs(AuditLogFilterDto $dto): LengthAwarePaginator;

    /**
     * Get all logs matching filter DTO for export streaming.
     */
    public function getExportableLogs(AuditLogFilterDto $dto, int $limit = 5000): Collection;

    /**
     * Get single audit log with relations by ID.
     */
    public function findLogById(int $id): AuditLog;

    /**
     * Get summary metrics for the audit log dashboard.
     */
    public function getLogStats(): array;

    /**
     * Get available filter choices (actions, statuses, model types, users).
     */
    public function getFilterOptions(): array;

    /**
     * Rotate and prune logs older than specified days in chunked batches.
     */
    public function pruneOlderThanDays(int $days = 180, int $batchSize = 1000): int;
}
