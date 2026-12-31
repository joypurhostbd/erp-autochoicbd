<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Dtos\UpdateEmployeeDto;
use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Services\UserEmployeeSyncService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UpdateEmployeeAction extends Action
{
    public function __construct(
        protected HrRepositoryInterface $hrRepository,
    ) {}

    public function run(Employee $employee, UpdateEmployeeDto $dto): Employee
    {
        return $this->transaction(function () use ($employee, $dto) {
            $data = $dto->onlyChanged();

            if (! empty($dto->role_id)) {
                $role = Role::find($dto->role_id);
                if ($role) {
                    $data['position'] = $role->name;
                }
            }

            if (request()->hasFile('photo')) {
                if ($employee->photo && Storage::disk('public')->exists($employee->photo)) {
                    Storage::disk('public')->delete($employee->photo);
                }
                $data['photo'] = request()->file('photo')->store('employees', 'public');
            }

            $updatedEmployee = $this->hrRepository->update($employee, $data);

            if ($dto->create_user || ! empty($dto->user_password)) {
                app(UserEmployeeSyncService::class)->syncEmployeeToUser(
                    $updatedEmployee,
                    $dto->user_password,
                    $dto->role_id ? (int) $dto->role_id : null
                );
            } elseif (! empty($dto->role_id)) {
                app(UserEmployeeSyncService::class)->syncEmployeeToUser(
                    $updatedEmployee,
                    null,
                    (int) $dto->role_id
                );
            } elseif (isset($data['position'])) {
                app(UserEmployeeSyncService::class)->syncEmployeeToUser(
                    $updatedEmployee
                );
            }

            return $updatedEmployee->fresh();
        });
    }

    public function rules(): array
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $employeeId = request()->route('employee')?->id ?? request()->route('employee') ?? request()->route('id');

        return [
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'employee_id' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_id')
                    ->where('tenant_id', $tenantId)
                    ->ignore($employeeId),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'hire_date' => ['nullable', 'date'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'employment_type' => ['nullable', 'string', 'in:full-time,part-time,contract,temporary'],
            'status' => ['nullable', 'string', 'in:active,inactive,terminated,on_leave'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'zip_code' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:100'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:100'],
            'termination_date' => ['nullable', 'date'],
            'termination_reason' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'user_id' => ['nullable', 'exists:users,id'],
            'create_user' => ['nullable', 'boolean'],
            'user_password' => ['nullable', 'required_if:create_user,1,true', 'string', 'min:8', 'confirmed'],
            'role_id' => ['nullable', 'exists:roles,id'],
        ];
    }

    public function htmlResponse($employee = null)
    {
        $routeName = Route::has('employees.show') ? 'employees.show' : 'hr.employees.show';

        return redirect()
            ->route($routeName, $employee)
            ->with('success', 'Employee updated successfully.');
    }

    public function jsonResponse($employee = null, $status = 200)
    {
        return response()->json([
            'message' => 'Employee updated successfully.',
            'data' => $employee,
        ]);
    }
}
