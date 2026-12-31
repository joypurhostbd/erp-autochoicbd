<?php

declare(strict_types=1);

namespace App\Modules\Hr\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Hr\Models\Attendance;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\EmployeeActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $employeeId = $request->get('employee_id');
        $status = $request->get('status');

        $query = Attendance::with('employee')
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('date', 'desc')
            ->orderBy('employee_id');

        $attendances = $query->paginate(50)->withQueryString();
        $employees = Employee::where('status', Employee::STATUS_ACTIVE)->orderBy('first_name')->get();

        // Timesheet summary: total minutes per employee in range (for current filter)
        $summaryQuery = Attendance::whereBetween('date', [$dateFrom, $dateTo])
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->when($status, fn ($q) => $q->where('status', $status));
        $timesheetTotals = (clone $summaryQuery)->get()->groupBy('employee_id')->map(function ($records) {
            return $records->sum(fn ($r) => (int) ($r->total_minutes ?? 0));
        });

        return view('attendance.index', compact('attendances', 'employees', 'dateFrom', 'dateTo', 'employeeId', 'status', 'timesheetTotals'));
    }

    public function clock()
    {
        $employees = Employee::where('status', Employee::STATUS_ACTIVE)->orderBy('first_name')->get();
        $currentUser = auth()->user();
        $linkedEmployee = $currentUser->employee ?? null;

        return view('attendance.clock', compact('employees', 'linkedEmployee'));
    }

    public function storeClock(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'action' => 'required|in:clock_in,clock_out',
            'notes' => 'nullable|string|max:500',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $today = Carbon::today()->format('Y-m-d');
        $now = Carbon::now()->format('H:i:s');

        $attendance = Attendance::firstOrCreate(
            [
                'tenant_id' => tenant('id'),
                'employee_id' => $employee->id,
                'date' => $today,
            ],
            [
                'clock_in' => null,
                'clock_out' => null,
                'break_minutes' => 0,
                'notes' => null,
                'status' => Attendance::STATUS_PRESENT,
            ]
        );

        if ($validated['action'] === 'clock_in') {
            if ($attendance->clock_in) {
                return redirect()->route('attendance.clock')
                    ->with('error', 'Already clocked in today.');
            }
            $attendance->update([
                'clock_in' => $now,
                'status' => Attendance::STATUS_PRESENT,
                'notes' => $validated['notes'] ? trim(($attendance->notes ?? '')."\n".$validated['notes']) : $attendance->notes,
            ]);
            EmployeeActivityLog::log($employee->id, 'clock_in', "Clocked in at {$now}", ['attendance_id' => $attendance->id]);
            $msg = 'Clocked in successfully.';
        } else {
            if (! $attendance->clock_in) {
                return redirect()->route('attendance.clock')
                    ->with('error', 'Please clock in first.');
            }
            if ($attendance->clock_out) {
                return redirect()->route('attendance.clock')
                    ->with('error', 'Already clocked out today.');
            }
            $attendance->update([
                'clock_out' => $now,
                'notes' => $validated['notes'] ? trim(($attendance->notes ?? '')."\n".$validated['notes']) : $attendance->notes,
            ]);
            EmployeeActivityLog::log($employee->id, 'clock_out', "Clocked out at {$now}", ['attendance_id' => $attendance->id]);
            $msg = 'Clocked out successfully.';
        }

        return redirect()->route('attendance.clock')->with('success', $msg);
    }

    public function edit(Attendance $attendance)
    {
        $attendance->load('employee');

        return view('attendance.edit', compact('attendance'));
    }

    public function update(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'clock_in' => ['nullable', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'clock_out' => ['nullable', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'status' => ['required', 'in:present,absent,late,half_day,leave'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:480'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $clockIn = ! empty($validated['clock_in']) ? Carbon::parse($validated['clock_in'])->format('H:i:s') : null;
        $clockOut = ! empty($validated['clock_out']) ? Carbon::parse($validated['clock_out'])->format('H:i:s') : null;

        $attendance->update([
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
            'status' => $validated['status'],
            'break_minutes' => (int) $validated['break_minutes'],
            'notes' => $validated['notes'] ?? $attendance->notes,
        ]);

        EmployeeActivityLog::log(
            $attendance->employee_id,
            'attendance_update',
            "Attendance for {$attendance->date->format('Y-m-d')} updated. Status: {$validated['status']}",
            ['attendance_id' => $attendance->id]
        );

        $back = $request->get('back', route('attendance.index'));

        return redirect($back)->with('success', 'Attendance record updated successfully.');
    }
}
