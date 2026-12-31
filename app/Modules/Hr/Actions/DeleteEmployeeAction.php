<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Models\Employee;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Route;

class DeleteEmployeeAction extends Action
{
    public function __construct(
        protected HrRepositoryInterface $hrRepository,
    ) {}

    public function run(Employee $employee): bool
    {
        return $this->transaction(function () use ($employee) {
            return $this->hrRepository->delete($employee);
        });
    }

    public function htmlResponse($data = null)
    {
        $routeName = Route::has('employees.index') ? 'employees.index' : 'hr.employees.index';

        return redirect()
            ->route($routeName)
            ->with('success', 'Employee deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Employee deleted successfully.']);
    }
}
