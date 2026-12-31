<?php

declare(strict_types=1);

namespace App\Modules\Hr\Contracts;

use App\Modules\Hr\Models\Attendance;
use App\Modules\Hr\Models\AttendanceRecord;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\EmployeeCommission;
use App\Modules\Hr\Models\Shift;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface HrRepositoryInterface
{
    public function findById(int|string $id): ?Employee;

    public function getActiveEmployees(): Collection;

    public function search(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function create(array $data): Employee;

    public function update(Employee $employee, array $data): Employee;

    public function delete(Employee $employee): bool;

    public function getAttendance(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function recordAttendance(array $data): Attendance;

    public function deleteAttendance(int|string $id): bool;

    public function deleteAttendanceRecord(AttendanceRecord $record): bool;

    public function getShifts(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function startShift(array $data): Shift;

    public function endShift(Shift $shift, array $data): Shift;

    public function getCommissions(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function markCommissionPaid(EmployeeCommission $commission): EmployeeCommission;
}
