<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\ReportsRepositoryInterface;
use App\Modules\Reports\Dtos\UpdateScheduledReportDto;
use App\Modules\Reports\Models\ScheduledReport;
use App\Ship\Abstracts\Actions\Action;

class UpdateScheduledReportAction extends Action
{
    public function __construct(
        protected ReportsRepositoryInterface $reportsRepository,
    ) {}

    public function run(ScheduledReport $report, UpdateScheduledReportDto $dto): ScheduledReport
    {
        return $this->transaction(function () use ($report, $dto) {
            return $this->reportsRepository->updateScheduledReport($report, $dto->onlyChanged());
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'report_type' => ['sometimes', 'string'],
            'frequency' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($report = null)
    {
        return redirect()
            ->route('reports.scheduled.index')
            ->with('success', 'Scheduled report updated successfully.');
    }

    public function jsonResponse($report = null, $status = 200)
    {
        return response()->json([
            'message' => 'Scheduled report updated successfully.',
            'data' => $report,
        ]);
    }
}
