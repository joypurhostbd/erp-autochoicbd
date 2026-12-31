<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\ReportsRepositoryInterface;
use App\Modules\Reports\Models\ScheduledReport;
use App\Ship\Abstracts\Actions\Action;

class DeleteScheduledReportAction extends Action
{
    public function __construct(
        protected ReportsRepositoryInterface $reportsRepository,
    ) {}

    public function run(ScheduledReport $report): bool
    {
        return $this->transaction(function () use ($report) {
            return $this->reportsRepository->deleteScheduledReport($report);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('reports.scheduled.index')
            ->with('success', 'Scheduled report deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Scheduled report deleted successfully.']);
    }
}
