<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Reports\Contracts\ReportsRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ListScheduledReportsAction extends Action
{
    public function __construct(
        protected ReportsRepositoryInterface $reportsRepository,
    ) {}

    public function run(Request $request): LengthAwarePaginator
    {
        $perPage = (int) $request->get('per_page', 25);

        return $this->reportsRepository->searchScheduledReports($request->all(), min($perPage, 100));
    }

    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($reports = null)
    {
        return view('reports::scheduled.index', compact('reports'));
    }

    public function jsonResponse($reports = null, $status = 200)
    {
        return response()->json($reports);
    }
}
