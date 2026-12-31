<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\ReportsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

class GetInventoryReportAction extends Action
{
    public function __construct(
        protected ReportsRepositoryInterface $reportsRepository,
    ) {}

    public function run(Request $request): array
    {
        return $this->reportsRepository->getInventoryReport($request->all());
    }

    public function htmlResponse($data = null)
    {
        return view('reports::inventory', $data);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data);
    }
}
