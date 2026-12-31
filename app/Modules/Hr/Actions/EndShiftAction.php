<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Models\EmployeeActivityLog;
use App\Modules\Hr\Models\Shift;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class EndShiftAction extends Action
{
    public function __construct(
        protected HrRepositoryInterface $hrRepository,
    ) {}

    public function run(Shift $shift, Request $request): Shift
    {
        return $this->transaction(function () use ($shift, $request) {
            if ($shift->status !== Shift::STATUS_OPEN) {
                throw new \RuntimeException('This shift is already closed.');
            }

            $closingCash = (float) ($request->get('cash_float_close') ?? $request->get('ending_cash') ?? 0.0);
            $notes = $request->get('notes');
            $mergedNotes = $shift->notes ? trim($shift->notes."\n".($notes ?? '')) : $notes;

            $updatedShift = $this->hrRepository->endShift($shift, [
                'ended_at' => now(),
                'cash_float_close' => $closingCash,
                'status' => Shift::STATUS_CLOSED,
                'notes' => $mergedNotes,
            ]);

            EmployeeActivityLog::log(
                $shift->employee_id,
                'shift_end',
                'Shift ended. Cash float close: '.number_format($closingCash, 2),
                ['shift_id' => $shift->id]
            );

            return $updatedShift;
        });
    }

    public function rules(): array
    {
        return [
            'cash_float_close' => ['nullable', 'numeric', 'min:0'],
            'ending_cash' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function htmlResponse($shift = null)
    {
        $routeName = Route::has('shifts.index') ? 'shifts.index' : 'hr.shifts.index';

        return redirect()
            ->route($routeName)
            ->with('success', 'Shift ended successfully.');
    }

    public function jsonResponse($shift = null, $status = 200)
    {
        return response()->json([
            'message' => 'Shift ended successfully.',
            'data' => $shift,
        ]);
    }
}
