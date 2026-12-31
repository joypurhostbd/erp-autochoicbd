<?php

declare(strict_types=1);

namespace App\Modules\Hr\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Hr\Actions\CreateEmployeeAction;
use App\Modules\Hr\Actions\DeleteEmployeeAction;
use App\Modules\Hr\Actions\DisburseSalaryAction;
use App\Modules\Hr\Actions\GetEmployeeAction;
use App\Modules\Hr\Actions\SearchEmployeesAction;
use App\Modules\Hr\Actions\UpdateEmployeeAction;
use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        return SearchEmployeesAction::make()->asController($request);
    }

    public function create()
    {
        $users = User::orderBy('name')->get();
        $roles = Role::where('is_active', true)->orderBy('name')->get();

        return view('employees.create', compact('users', 'roles'));
    }

    public function store(Request $request)
    {
        return CreateEmployeeAction::make()->asController($request);
    }

    public function show($id)
    {
        return GetEmployeeAction::make()->asController(request());
    }

    /**
     * Activity log for this employee.
     */
    public function activityLog($id)
    {
        $employee = Employee::findOrFail($id);
        if (! Schema::hasTable('employee_activity_logs')) {
            return redirect()->route('employees.show', $id)->with('error', 'Activity log is not available. Run tenant migrations.');
        }
        $logs = $employee->activityLogs()->with('user')->orderBy('created_at', 'desc')->paginate(30);

        return view('employees.activity-log', compact('employee', 'logs'));
    }

    public function edit($id)
    {
        $employee = Employee::with(['user.roles'])->findOrFail($id);
        $users = User::orderBy('name')->get();
        $roles = Role::where('is_active', true)->orderBy('name')->get();

        return view('employees.edit', compact('employee', 'users', 'roles'));
    }

    public function update(Request $request, $id)
    {
        return UpdateEmployeeAction::make()->asController($request);
    }

    public function destroy($id)
    {
        return DeleteEmployeeAction::make()->asController(request());
    }

    public function disburseSalary(Request $request, $id, DisburseSalaryAction $action)
    {
        $employee = Employee::findOrFail($id);
        $request->merge(['employee_id' => $employee->id]);
        $validated = $request->validate($action->rules());

        try {
            $voucher = $action->run(
                $employee,
                (float) $validated['amount'],
                (string) $validated['month_year'],
                (string) $validated['payment_method'],
                isset($validated['bank_id']) ? (int) $validated['bank_id'] : null,
                $validated['notes'] ?? null
            );

            if (! $voucher) {
                return redirect()->back()->with('error', 'Salary for this month has already been disbursed or failed to create voucher.');
            }

            return redirect()->back()->with('success', 'Salary of '.number_format((float) $validated['amount'], 2)." disbursed successfully (Voucher: {$voucher->voucher_number}).");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Failed to disburse salary: '.$e->getMessage());
        }
    }
}
