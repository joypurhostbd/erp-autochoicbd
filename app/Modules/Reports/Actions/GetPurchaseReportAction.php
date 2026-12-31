<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\ReportsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

class GetPurchaseReportAction extends Action
{
    public function __construct(
        protected ReportsRepositoryInterface $reportsRepository,
    ) {}

    public function run(Request $request): array
    {
        return $this->reportsRepository->getPurchaseReportData($request);
    }

    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ];
    }

    public function htmlResponse($data = null)
    {
        return view('reports::purchases', $data);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data);
    }
}
