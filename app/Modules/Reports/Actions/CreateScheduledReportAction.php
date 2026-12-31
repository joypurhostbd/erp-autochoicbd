<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\ReportsRepositoryInterface;
use App\Modules\Reports\Dtos\CreateScheduledReportDto;
use App\Modules\Reports\Models\ScheduledReport;
use App\Ship\Abstracts\Actions\Action;

class CreateScheduledReportAction extends Action
{
    public function __construct(
        protected ReportsRepositoryInterface $reportsRepository,
    ) {}

    public function run(CreateScheduledReportDto $dto): ScheduledReport
    {
        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;
            $data = $dto->toArray();
            $data['tenant_id'] = $tenantId;

            return $this->reportsRepository->createScheduledReport($data);
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'report_type' => ['required', 'string'],
            'frequency' => ['nullable', 'string', 'in:daily,weekly,monthly'],
            'send_time' => ['nullable', 'string'],
            'recipients' => ['nullable', 'array'],
        ];
    }

    public function htmlResponse($report = null)
    {
        return redirect()
            ->route('reports.scheduled.index')
            ->with('success', 'Scheduled report created successfully.');
    }

    public function jsonResponse($report = null, $status = 201)
    {
        return response()->json([
            'message' => 'Scheduled report created successfully.',
            'data' => $report,
        ], $status);
    }
}
