<?php

declare(strict_types=1);

namespace App\Modules\Reports\Contracts;

use App\Modules\Reports\Models\ScheduledReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface ReportsRepositoryInterface
{
    public function getSalesSummary(array $filters = []): array;

    public function getPurchaseSummary(array $filters = []): array;

    public function getInventoryValuation(?int $warehouseId = null): array;

    public function getInventoryReport(array $filters = []): array;

    public function getProfitLossSummary(array $filters = []): array;

    public function listScheduledReports(bool $activeOnly = false): Collection;

    public function findScheduledReportById(int|string $id): ?ScheduledReport;

    public function searchScheduledReports(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    public function getPurchaseReportData(Request $request): array;

    public function getSalesReportData(Request $request): array;

    public function createScheduledReport(array $data): ScheduledReport;

    public function updateScheduledReport(ScheduledReport $report, array $data): ScheduledReport;

    public function deleteScheduledReport(ScheduledReport $report): bool;
}
