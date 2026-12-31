<?php

declare(strict_types=1);

namespace App\Modules\Reports\Repositories;

use App\Modules\Identity\Models\User;
use App\Modules\Reports\Contracts\AuditLogRepositoryInterface;
use App\Modules\Reports\Dtos\AuditLogFilterDto;
use App\Modules\Reports\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AuditLogRepository implements AuditLogRepositoryInterface
{
    /**
     * Build base query from filter DTO.
     */
    protected function buildFilteredQuery(AuditLogFilterDto $dto): Builder
    {
        $query = AuditLog::with('user')
            ->when($dto->userId, fn ($q, $id) => $q->where('user_id', $id))
            ->when($dto->action, fn ($q, $action) => $q->where('action', $action))
            ->when($dto->modelType, fn ($q, $type) => $q->where('model_type', $type))
            ->when($dto->status, fn ($q, $status) => $q->where('status', $status))
            ->when($dto->dateFrom, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($dto->dateTo, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));

        if (! empty($dto->search)) {
            $pattern = '%'.mb_strtolower(trim($dto->search)).'%';
            $tenantId = tenant('id');
            $driver = $query->getConnection()->getDriverName();

            $idMatch = $driver === 'pgsql'
                ? 'users.id::text = audit_logs.user_id'
                : 'CAST(users.id AS CHAR) = audit_logs.user_id';

            $query->where(function ($q2) use ($pattern, $tenantId, $idMatch) {
                $q2->whereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(model_name, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(model_type, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(action, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(status, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(ip_address, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(user_id, \'\')) LIKE ?', [$pattern])
                    ->orWhereExists(function ($sub) use ($pattern, $tenantId, $idMatch) {
                        $sub->select(DB::raw(1))
                            ->from('users')
                            ->whereRaw($idMatch)
                            ->when($tenantId, fn ($uq) => $uq->where('users.tenant_id', $tenantId))
                            ->where(function ($uq) use ($pattern) {
                                $uq->whereRaw('LOWER(COALESCE(users.name, \'\')) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(COALESCE(users.email, \'\')) LIKE ?', [$pattern]);
                            });
                    });
            });
        }

        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Get paginated audit logs based on filter DTO.
     */
    public function getPaginatedLogs(AuditLogFilterDto $dto): LengthAwarePaginator
    {
        return $this->buildFilteredQuery($dto)->paginate($dto->perPage, ['*'], 'page', $dto->page);
    }

    /**
     * Get all logs matching filter DTO for export streaming.
     */
    public function getExportableLogs(AuditLogFilterDto $dto, int $limit = 5000): Collection
    {
        return $this->buildFilteredQuery($dto)->limit($limit)->get();
    }

    /**
     * Get single audit log with relations by ID.
     */
    public function findLogById(int $id): AuditLog
    {
        return AuditLog::with('user')->findOrFail($id);
    }

    /**
     * Get summary metrics for the audit log dashboard.
     */
    public function getLogStats(): array
    {
        $today = Carbon::today();
        $totalLogs = AuditLog::count();
        $todayLogs = AuditLog::whereDate('created_at', $today)->count();
        $errorLogs = AuditLog::whereIn('status', [AuditLog::STATUS_ERROR, AuditLog::STATUS_WARNING])->count();
        $uniqueUsers = AuditLog::distinct('user_id')->whereNotNull('user_id')->count('user_id');

        return [
            'total_logs' => $totalLogs,
            'today_logs' => $todayLogs,
            'error_logs' => $errorLogs,
            'unique_users' => $uniqueUsers,
        ];
    }

    /**
     * Get available filter choices.
     */
    public function getFilterOptions(): array
    {
        $actions = [
            AuditLog::ACTION_CREATE => 'Create',
            AuditLog::ACTION_UPDATE => 'Update',
            AuditLog::ACTION_DELETE => 'Delete',
            AuditLog::ACTION_VIEW => 'View',
            AuditLog::ACTION_LOGIN => 'Login',
            AuditLog::ACTION_LOGOUT => 'Logout',
            AuditLog::ACTION_LOGIN_FAILED => 'Login Failed',
            AuditLog::ACTION_EXPORT => 'Export',
            AuditLog::ACTION_IMPORT => 'Import',
            AuditLog::ACTION_APPROVE => 'Approve',
            AuditLog::ACTION_REJECT => 'Reject',
            AuditLog::ACTION_CANCEL => 'Cancel',
            AuditLog::ACTION_REFUND => 'Refund',
            AuditLog::ACTION_PIN_OVERRIDE => 'PIN Override',
            AuditLog::ACTION_PASSWORD_RESET => 'Password Reset',
            AuditLog::ACTION_SECURITY_UPDATE => 'Security Update',
            AuditLog::ACTION_OTHER => 'Other',
        ];

        $statuses = [
            AuditLog::STATUS_SUCCESS => 'Success',
            AuditLog::STATUS_ERROR => 'Error',
            AuditLog::STATUS_WARNING => 'Warning',
        ];

        $modelTypes = AuditLog::distinct('model_type')
            ->whereNotNull('model_type')
            ->pluck('model_type')
            ->map(fn ($type) => $type)
            ->unique()
            ->sort()
            ->values();

        $users = User::orderBy('name')->get(['id', 'name', 'email']);

        return [
            'actions' => $actions,
            'statuses' => $statuses,
            'model_types' => $modelTypes,
            'users' => $users,
        ];
    }

    /**
     * Rotate and prune logs older than specified days in chunked batches.
     */
    public function pruneOlderThanDays(int $days = 180, int $batchSize = 1000): int
    {
        $cutoffDate = Carbon::now()->subDays($days);
        $totalDeleted = 0;

        do {
            $ids = AuditLog::where('created_at', '<', $cutoffDate)
                ->limit($batchSize)
                ->pluck('id')
                ->all();

            if (empty($ids)) {
                break;
            }

            $deleted = AuditLog::whereIn('id', $ids)->delete();
            $totalDeleted += $deleted;
        } while (count($ids) >= $batchSize);

        return $totalDeleted;
    }
}
