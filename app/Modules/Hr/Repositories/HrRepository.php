<?php

declare(strict_types=1);

namespace App\Modules\Hr\Repositories;

use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Models\Attendance;
use App\Modules\Hr\Models\AttendanceRecord;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\EmployeeCommission;
use App\Modules\Hr\Models\Shift;
use App\Services\QuerySearchService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class HrRepository implements HrRepositoryInterface
{
    public function findById(int|string $id): ?Employee
    {
        return Employee::with(['shifts', 'attendanceRecords', 'commissions'])->find($id);
    }

    public function getActiveEmployees(): Collection
    {
        return Employee::where('status', Employee::STATUS_ACTIVE)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    public function search(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Employee::with(['user.roles']);

        if (! empty($filters['search'])) {
            app(QuerySearchService::class)->applyEmployeeSearch($query, (string) $filters['search']);
        }

        if (! empty($filters['department'])) {
            $query->where('department', $filters['department']);
        } elseif (! empty($filters['department_id'])) {
            $query->where('department', $filters['department_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        } elseif (isset($filters['is_active'])) {
            $query->where('status', $filters['is_active'] ? Employee::STATUS_ACTIVE : Employee::STATUS_INACTIVE);
        }

        return $query->orderBy('first_name')
            ->orderBy('last_name')
            ->paginate($perPage);
    }

    public function create(array $data): Employee
    {
        return Employee::create($data);
    }

    public function update(Employee $employee, array $data): Employee
    {
        $employee->update($data);

        return $employee->fresh();
    }

    public function delete(Employee $employee): bool
    {
        return (bool) $employee->delete();
    }

    public function getAttendance(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Attendance::with('employee');

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('date', '<=', $filters['date_to']);
        }

        return $query->orderBy('date', 'desc')->paginate($perPage);
    }

    public function recordAttendance(array $data): Attendance
    {
        return Attendance::create($data);
    }

    public function deleteAttendance(int|string $id): bool
    {
        $att = Attendance::find($id);

        return $att ? (bool) $att->delete() : false;
    }

    public function deleteAttendanceRecord(AttendanceRecord $record): bool
    {
        return (bool) $record->delete();
    }

    public function getShifts(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Shift::with('employee');

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        return $query->orderBy('started_at', 'desc')->paginate($perPage);
    }

    public function startShift(array $data): Shift
    {
        return Shift::create($data);
    }

    public function endShift(Shift $shift, array $data): Shift
    {
        $shift->update($data);

        return $shift->fresh();
    }

    public function getCommissions(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = EmployeeCommission::with('employee');

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (isset($filters['is_paid'])) {
            $status = $filters['is_paid'] ? EmployeeCommission::STATUS_PAID : EmployeeCommission::STATUS_PENDING;
            $query->where('status', $status);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage);
    }

    public function markCommissionPaid(EmployeeCommission $commission): EmployeeCommission
    {
        $commission->update([
            'status' => EmployeeCommission::STATUS_PAID,
            'paid_at' => now(),
        ]);

        return $commission->fresh();
    }
}
