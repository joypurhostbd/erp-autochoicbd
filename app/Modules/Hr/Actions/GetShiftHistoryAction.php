<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

class GetShiftHistoryAction extends Action
{
    public function __construct(
        protected HrRepositoryInterface $hrRepository,
    ) {}

    public function run(Request $request): array
    {
        $perPage = (int) $request->get('per_page', 25);
        $shifts = $this->hrRepository->getShifts($request->all(), min($perPage, 100));
        $activeEmployees = $this->hrRepository->getActiveEmployees();

        return [
            'shifts' => $shifts,
            'activeEmployees' => $activeEmployees,
        ];
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($data = null)
    {
        return view('hr::shifts.index', $data);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data['shifts']);
    }
}
