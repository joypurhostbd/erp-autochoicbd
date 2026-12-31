<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Hr\Dtos\RecordAttendanceDto;
use App\Modules\Hr\Models\AttendanceRecord;
use App\Ship\Abstracts\Actions\Action;

class RecordAttendanceAction extends Action
{
    public function run(RecordAttendanceDto $dto): AttendanceRecord
    {
        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;

            return AttendanceRecord::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'employee_id' => $dto->employee_id,
                    'date' => $dto->date,
                ],
                [
                    'clock_in' => $dto->clock_in,
                    'clock_out' => $dto->clock_out,
                    'status' => $dto->status ?? 'present',
                    'notes' => $dto->notes,
                ]
            );
        });
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'date' => ['required', 'date'],
            'clock_in' => ['nullable', 'string'],
            'clock_out' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:present,absent,late,on_leave'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($record = null)
    {
        return redirect()
            ->route('hr.attendance.report')
            ->with('success', 'Attendance recorded successfully.');
    }

    public function jsonResponse($record = null, $status = 200)
    {
        return response()->json([
            'message' => 'Attendance recorded successfully.',
            'data' => $record,
        ], $status);
    }
}
