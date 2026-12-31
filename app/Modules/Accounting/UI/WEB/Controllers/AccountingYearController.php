<?php

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\AccountingAuditLog;
use App\Modules\Accounting\Models\AccountingYear;
use Illuminate\Http\Request;

class AccountingYearController extends Controller
{
    public function index()
    {
        $years = AccountingYear::query()->orderBy('start_date', 'desc')->get();

        // Statistics
        $stats = [
            'total' => AccountingYear::query()->count(),
            'current' => AccountingYear::query()->where('is_current', true)->count(),
            'locked' => AccountingYear::query()->where('is_locked', true)->count(),
            'active' => AccountingYear::query()->where('is_locked', false)->count(),
        ];

        return view('accounting.years.index', compact('years', 'stats'));
    }

    public function create()
    {
        return view('accounting.years.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'year_name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        // Check for overlapping years
        $overlapping = AccountingYear::query()->where(function ($query) use ($validated) {
            $query->whereBetween('start_date', [$validated['start_date'], $validated['end_date']])
                ->orWhereBetween('end_date', [$validated['start_date'], $validated['end_date']])
                ->orWhere(function ($q) use ($validated) {
                    $q->where('start_date', '<=', $validated['start_date'])
                        ->where('end_date', '>=', $validated['end_date']);
                });
        })->exists();

        if ($overlapping) {
            return back()->withErrors(['start_date' => 'This date range overlaps with an existing accounting year.'])->withInput();
        }

        $validated['tenant_id'] = tenant('id');
        $validated['is_current'] = ! AccountingYear::query()->where('is_current', true)->exists();

        $year = AccountingYear::query()->create($validated);

        return redirect()->route('accounting.years.index')
            ->with('success', 'Accounting year created successfully.');
    }

    public function setCurrent(AccountingYear $year)
    {
        // Unset current from all years
        AccountingYear::query()->where('is_current', true)->update(['is_current' => false]);

        // Set this year as current
        $year->update(['is_current' => true]);

        return back()->with('success', 'Accounting year set as current.');
    }

    public function lock(AccountingYear $year, Request $request)
    {
        if ($year->is_locked) {
            return back()->with('error', 'This year is already locked.');
        }

        $year->lock(auth()->id(), $request->input('notes'));

        AccountingAuditLog::log('lock', $year, null, null, null, 'Accounting year locked');

        return back()->with('success', 'Accounting year locked successfully.');
    }
}
