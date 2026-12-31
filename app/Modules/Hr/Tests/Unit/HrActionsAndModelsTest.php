<?php

declare(strict_types=1);

namespace App\Modules\Hr\Tests\Unit;

use App\Modules\Hr\Actions\DisburseSalaryAction;
use App\Modules\Hr\Actions\EndShiftAction;
use App\Modules\Hr\Actions\StartShiftAction;
use App\Modules\Hr\Models\Attendance;
use App\Modules\Hr\Models\Shift;
use Tests\TestCase;

class HrActionsAndModelsTest extends TestCase
{
    public function test_disburse_salary_action_rules(): void
    {
        $action = app(DisburseSalaryAction::class);
        $rules = $action->rules();

        $this->assertArrayHasKey('employee_id', $rules);
        $this->assertArrayHasKey('amount', $rules);
        $this->assertArrayHasKey('month_year', $rules);
        $this->assertArrayHasKey('payment_method', $rules);
    }

    public function test_shift_actions_rules(): void
    {
        $startAction = app(StartShiftAction::class);
        $startRules = $startAction->rules();
        $this->assertArrayHasKey('employee_id', $startRules);

        $endAction = app(EndShiftAction::class);
        $endRules = $endAction->rules();
        $this->assertArrayHasKey('cash_float_close', $endRules);
    }

    public function test_attendance_status_constants_and_minutes(): void
    {
        $this->assertEquals('present', Attendance::STATUS_PRESENT);
        $this->assertEquals('absent', Attendance::STATUS_ABSENT);
        $this->assertEquals('late', Attendance::STATUS_LATE);
        $this->assertEquals('half_day', Attendance::STATUS_HALF_DAY);
        $this->assertEquals('leave', Attendance::STATUS_LEAVE);

        $attendance = new Attendance([
            'date' => '2026-03-12',
            'clock_in' => '09:00:00',
            'clock_out' => '17:30:00',
            'break_minutes' => 30,
            'status' => Attendance::STATUS_PRESENT,
        ]);

        $this->assertEquals(480, $attendance->total_minutes); // 8.5h (510 min) - 30 min break = 480 min (8 hours)
    }

    public function test_shift_model_accessors(): void
    {
        $shift = new Shift([
            'cash_float_open' => 1000.00,
            'cash_float_close' => 1500.00,
            'started_at' => now()->subHours(8),
            'ended_at' => now(),
        ]);

        $this->assertEquals(500.00, $shift->cash_variance);
        $this->assertGreaterThanOrEqual(479, $shift->duration_minutes);
    }
}
