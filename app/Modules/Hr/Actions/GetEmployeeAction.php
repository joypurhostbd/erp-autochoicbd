<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Banking\Models\Bank;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\EmployeeCommission;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;

class GetEmployeeAction extends Action
{
    public function run(Employee $employee): array
    {
        $employee->loadMissing(['shifts.user', 'activityLogs.user', 'commissions.customer', 'commissions.salesOrder', 'assignedCustomers']);

        $banks = class_exists(Bank::class)
            ? Bank::where('is_active', true)->orderBy('name')->get()
            : collect();

        $pendingCommissions = $employee->commissions()
            ->where('status', EmployeeCommission::STATUS_PENDING)
            ->with(['salesOrder', 'customer'])
            ->orderByDesc('created_at')
            ->get();

        $recentCommissions = $employee->commissions()
            ->with(['salesOrder', 'customer'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $commissionPaid = (float) $employee->commissions()
            ->where('status', EmployeeCommission::STATUS_PAID)
            ->sum('amount');

        $commissionPending = (float) $pendingCommissions->sum('amount');

        $assignedCustomers = $employee->assignedCustomers()->limit(20)->get();

        $recentActivity = $employee->activityLogs()->with('user')->limit(10)->get();

        $showCommissionSection = (bool) Setting::getValue('employee_commission_enabled', true);

        return [
            'employee' => $employee,
            'banks' => $banks,
            'pendingCommissions' => $pendingCommissions,
            'recentCommissions' => $recentCommissions,
            'commissionPaid' => $commissionPaid,
            'commissionPending' => $commissionPending,
            'assignedCustomers' => $assignedCustomers,
            'recentActivity' => $recentActivity,
            'showCommissionSection' => $showCommissionSection,
        ];
    }

    public function htmlResponse($data = null)
    {
        if (view()->exists('employees.show')) {
            return view('employees.show', $data);
        }

        return view('hr::employees.show', $data);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['data' => $data['employee'] ?? $data]);
    }
}
