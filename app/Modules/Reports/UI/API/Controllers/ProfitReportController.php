<?php

declare(strict_types=1);

namespace App\Modules\Reports\UI\API\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Requests\ProfitReportFilterRequest;
use App\Modules\Reports\Resources\ProfitReportResource;
use App\Modules\Sales\Services\ProfitCalculationService;

class ProfitReportController extends Controller
{
    public function __construct(
        protected ProfitCalculationService $profitCalculationService
    ) {}

    /**
     * Get Profit Report JSON via API.
     */
    public function index(ProfitReportFilterRequest $request)
    {
        $filters = $request->validated();
        $perPage = min(max((int) $request->get('per_page', 15), 5), 100);

        $report = $this->profitCalculationService->generateProfitReport($filters, $perPage);

        return new ProfitReportResource($report);
    }
}
