<?php

declare(strict_types=1);

namespace App\Modules\Hr\Tests\Unit;

use App\Modules\Hr\Actions\CreateEmployeeAction;
use App\Modules\Hr\Actions\RecordAttendanceAction;
use App\Modules\Hr\Dtos\CreateEmployeeDto;
use App\Modules\Hr\Dtos\RecordAttendanceDto;
use Tests\TestCase;

class CreateEmployeeActionTest extends TestCase
{
    public function test_dto_defaults(): void
    {
        $dto = new CreateEmployeeDto(
            first_name: 'John',
            last_name: 'Doe',
            email: 'john@example.com',
        );

        $this->assertEquals('John', $dto->first_name);
        $this->assertEquals('full-time', $dto->employment_type);
        $this->assertEquals('active', $dto->status);
        $this->assertEquals(0.0, $dto->salary);
    }

    public function test_validation_rules(): void
    {
        $action = CreateEmployeeAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('first_name', $rules);
        $this->assertArrayHasKey('email', $rules);
        $this->assertContains('required', $rules['first_name']);
    }
}

class RecordAttendanceActionTest extends TestCase
{
    public function test_dto_defaults(): void
    {
        $dto = new RecordAttendanceDto(
            employee_id: 1,
            date: '2025-01-15',
        );

        $this->assertEquals(1, $dto->employee_id);
        $this->assertEquals('present', $dto->status);
    }

    public function test_validation_rules(): void
    {
        $action = RecordAttendanceAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('employee_id', $rules);
        $this->assertArrayHasKey('date', $rules);
        $this->assertContains('required', $rules['employee_id']);
    }
}
