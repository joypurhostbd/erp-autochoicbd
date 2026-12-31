<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Models\AttendanceRecord;
use App\Ship\Abstracts\Actions\Action;

class DeleteAttendanceRecordAction extends Action
{
    public function __construct(
        protected HrRepositoryInterface $hrRepository,
    ) {}

    public function run(AttendanceRecord $record): bool
    {
        return $this->transaction(function () use ($record) {
            return $this->hrRepository->deleteAttendanceRecord($record);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('hr.attendance.report')
            ->with('success', 'Attendance record deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Attendance record deleted successfully.']);
    }
}
