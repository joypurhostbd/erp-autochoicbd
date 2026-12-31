<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GetCommissionsAction extends Action
{
    public function __construct(
        protected HrRepositoryInterface $hrRepository,
    ) {}

    public function run(Request $request): LengthAwarePaginator
    {
        $perPage = (int) $request->get('per_page', 25);

        return $this->hrRepository->getCommissions($request->all(), min($perPage, 100));
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($commissions = null)
    {
        return view('hr::commissions.index', compact('commissions'));
    }

    public function jsonResponse($commissions = null, $status = 200)
    {
        return response()->json($commissions);
    }
}
