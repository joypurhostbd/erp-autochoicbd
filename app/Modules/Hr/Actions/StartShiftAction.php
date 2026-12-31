<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Dtos\StartShiftDto;
use App\Modules\Hr\Models\EmployeeActivityLog;
use App\Modules\Hr\Models\Shift;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class StartShiftAction extends Action
{
    public function __construct(protected HrRepositoryInterface $hrRepository) {}

    public function run(StartShiftDto $dto): Shift
    {
        return $this->transaction(function () use ($dto) {
            $existing = Shift::where('employee_id', $dto->employee_id)
                ->where('status', Shift::STATUS_OPEN)
                ->first();

            if ($existing) {
                throw new \RuntimeException('This employee already has an open shift.');
            }

            $tenantId = function_exists('tenant') ? tenant('id') : null;
            $openingCash = $dto->getOpeningFloat();

            $shift = $this->hrRepository->startShift([
                'tenant_id' => $tenantId,
                'employee_id' => $dto->employee_id,
                'user_id' => $dto->user_id ?? Auth::id(),
                'started_at' => now(),
                'cash_float_open' => $openingCash,
                'status' => Shift::STATUS_OPEN,
                'notes' => $dto->notes,
            ]);

            EmployeeActivityLog::log(
                $dto->employee_id,
                'shift_start',
                'Shift started. Cash float: '.number_format($openingCash, 2),
                ['shift_id' => $shift->id]
            );

            return $shift;
        });
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'cash_float_open' => ['nullable', 'numeric', 'min:0'],
            'starting_cash' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function htmlResponse($shift = null)
    {
        $routeName = Route::has('shifts.index') ? 'shifts.index' : 'hr.shifts.index';

        return redirect()
            ->route($routeName)
            ->with('success', 'Shift started successfully.');
    }

    public function jsonResponse($shift = null, $status = 201)
    {
        return response()->json([
            'message' => 'Shift started successfully.',
            'data' => $shift,
        ], $status);
    }
}
