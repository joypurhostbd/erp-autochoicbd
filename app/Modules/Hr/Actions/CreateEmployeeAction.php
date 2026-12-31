<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Dtos\CreateEmployeeDto;
use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UserEmployeeSyncService;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use RuntimeException;

class CreateEmployeeAction extends Action
{
    public function __construct(
        protected HrRepositoryInterface $hrRepository,
    ) {}

    public function run(CreateEmployeeDto $dto): Employee
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('employees');
            if ($limitError) {
                throw new RuntimeException($limitError);
            }
        }

        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;
            $data = $dto->toArray();
            $data['tenant_id'] = $tenantId;

            if (empty($data['employee_id'])) {
                $data['employee_id'] = 'EMP-'.date('Ymd').'-'.substr((string) crc32(uniqid()), 0, 4);
            }

            if (! empty($dto->role_id) && empty($data['position'])) {
                $role = Role::find($dto->role_id);
                if ($role) {
                    $data['position'] = $role->name;
                }
            }

            if (request()->hasFile('photo')) {
                $data['photo'] = request()->file('photo')->store('employees', 'public');
            }

            $employee = $this->hrRepository->create($data);

            if ($dto->create_user || ! empty($dto->user_password)) {
                app(UserEmployeeSyncService::class)->syncEmployeeToUser(
                    $employee,
                    $dto->user_password,
                    $dto->role_id ? (int) $dto->role_id : null
                );
            } elseif (! empty($dto->user_id)) {
                $user = User::find($dto->user_id);
                if ($user) {
                    if (Schema::hasColumn('employees', 'user_id')) {
                        $employee->user_id = $user->id;
                        $employee->saveQuietly();
                    }
                    if (! empty($dto->role_id)) {
                        $user->assignRole((int) $dto->role_id);
                    }
                    if (empty($employee->position) && $user->roles()->exists()) {
                        $employee->position = $user->roles->first()->name;
                        $employee->saveQuietly();
                    }
                }
            } elseif (! empty($dto->role_id)) {
                app(UserEmployeeSyncService::class)->syncEmployeeToUser(
                    $employee,
                    null,
                    (int) $dto->role_id
                );
            }

            return $employee->fresh();
        });
    }

    public function rules(): array
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $uniqueUserEmail = Rule::unique('users', 'email');
        if ($tenantId) {
            $uniqueUserEmail->where('tenant_id', $tenantId);
        }

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'employee_id' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_id')->where('tenant_id', $tenantId),
            ],
            'email' => [
                'nullable',
                'required_if:create_user,1,true',
                'email',
                'max:255',
                Rule::when(
                    fn ($input) => ! empty($input['create_user']),
                    [$uniqueUserEmail]
                ),
            ],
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
            ->with('success', 'Employee created successfully.');
    }

    public function jsonResponse($employee = null, $status = 201)
    {
        return response()->json([
            'message' => 'Employee created successfully.',
            'data' => $employee,
        ], $status);
    }
}
