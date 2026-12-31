<?php

declare(strict_types=1);

namespace App\Modules\Hr\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Hr\Actions\EndShiftAction;
use App\Modules\Hr\Actions\StartShiftAction;
use App\Modules\Hr\Dtos\StartShiftDto;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\Shift;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $query = Shift::with(['employee', 'user'])
            ->when($request->employee_id, fn ($q, $id) => $q->where('employee_id', $id))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('started_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('started_at', '<=', $d))
            ->orderBy('started_at', 'desc');

        $shifts = $query->paginate(20)->withQueryString();
        $employees = Employee::where('status', Employee::STATUS_ACTIVE)->orderBy('first_name')->get();

        return view('shifts.index', compact('shifts', 'employees'));
    }

    public function start()
    {
        $employees = Employee::where('status', Employee::STATUS_ACTIVE)->orderBy('first_name')->get();
        $currentUser = auth()->user();
        $linkedEmployee = $currentUser->employee ?? null;

        return view('shifts.start', compact('employees', 'linkedEmployee'));
    }

    public function storeStart(Request $request, StartShiftAction $action)
    {
        $request->validate($action->rules());
        $dto = StartShiftDto::fromRequest($request);

        try {
            $shift = $action->run($dto);

            return redirect()->route('shifts.index')
                ->with('success', 'Shift started successfully for '.($shift->employee?->full_name ?? 'employee').'.');
        } catch (\Throwable $e) {
            return redirect()->route('shifts.index')
                ->with('error', $e->getMessage());
        }
    }

    public function end(Shift $shift)
    {
        if ($shift->status !== Shift::STATUS_OPEN) {
            return redirect()->route('shifts.index')->with('error', 'This shift is already closed.');
        }
        $shift->load('employee');

        return view('shifts.end', compact('shift'));
    }

    public function storeEnd(Request $request, Shift $shift, EndShiftAction $action)
    {
        $request->validate($action->rules());

        try {
            $action->run($shift, $request);

            return redirect()->route('shifts.index')
                ->with('success', 'Shift closed successfully.');
        } catch (\Throwable $e) {
            return redirect()->route('shifts.index')
                ->with('error', $e->getMessage());
        }
    }
}
