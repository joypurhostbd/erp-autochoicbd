<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\ReportsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

class GetSalesReportAction extends Action
{
    public function __construct(
        protected ReportsRepositoryInterface $reportsRepository,
    ) {}

    public function run(Request $request): array
    {
        return $this->reportsRepository->getSalesReportData($request);
    }

    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'warehouse_id' => ['nullable', 'integer'],
        ];
    }

    public function htmlResponse($data = null)
    {
        return view('reports::sales', $data);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data);
    }
}
