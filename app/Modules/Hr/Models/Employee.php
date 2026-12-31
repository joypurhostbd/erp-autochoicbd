<?php

namespace App\Modules\Hr\Models;

use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Employee extends Model
{
    use Auditable, HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'employee_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'position',
        'department',
        'hire_date',
        'birth_date',
        'gender',
        'address',
        'city',
        'state',
        'zip_code',
        'country',
        'salary',
        'employment_type',
        'status',
        'termination_date',
        'termination_reason',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relationship',
        'photo',
        'notes',
        'attributes',
    ];

    protected $casts = [
        'hire_date' => 'date',
        'birth_date' => 'date',
        'termination_date' => 'date',
        'salary' => 'decimal:2',
        'attributes' => 'array',
    ];

    /**
     * Employment types
     */
    const TYPE_FULL_TIME = 'full-time';

    const TYPE_PART_TIME = 'part-time';

    const TYPE_CONTRACT = 'contract';

    const TYPE_TEMPORARY = 'temporary';

    /**
     * Status constants
     */
    const STATUS_ACTIVE = 'active';

    const STATUS_INACTIVE = 'inactive';

    const STATUS_TERMINATED = 'terminated';

    const STATUS_ON_LEAVE = 'on_leave';

    /**
     * Get full name attribute.
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /**
     * Get all available employment types.
     */
    public static function getEmploymentTypes(): array
    {
        return [
            self::TYPE_FULL_TIME => 'Full Time',
            self::TYPE_PART_TIME => 'Part Time',
            self::TYPE_CONTRACT => 'Contract',
            self::TYPE_TEMPORARY => 'Temporary',
        ];
    }

    /**
     * Get all available statuses.
     */
    public static function getStatuses(): array
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_INACTIVE => 'Inactive',
            self::STATUS_TERMINATED => 'Terminated',
            self::STATUS_ON_LEAVE => 'On Leave',
        ];
    }

    /**
     * Check if employee is active.
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Get years of service.
     */
    public function getYearsOfService(): ?int
    {
        if (! $this->hire_date) {
            return null;
        }

        return $this->hire_date->diffInYears(now());
    }

    /**
     * Get name attribute (alias for full_name for accounting narrations & external callers).
     */
    public function getNameAttribute(): string
    {
        return $this->full_name;
    }

    public function user()
    {
        if (Schema::hasColumn('employees', 'user_id')) {
            return $this->belongsTo(User::class, 'user_id');
        }

        return $this->belongsTo(User::class, 'email', 'email');
    }

    /**
     * Get the linked user either by user_id or email.
     */
    public function getLinkedUserAttribute(): ?User
    {
        return $this->user ?: User::where('email', $this->email)->first();
    }

    /**
     * Get the resolved position fallback to linked user's primary role name.
     */
    public function getResolvedPositionAttribute(): string
    {
        if (! empty($this->position)) {
            return $this->position;
        }

        return $this->linked_user?->roles?->first()?->name ?? 'Staff';
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class)->orderBy('started_at', 'desc');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(Attendance::class)->orderBy('date', 'desc');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class)->orderBy('date', 'desc');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(EmployeeActivityLog::class, 'employee_id')->orderBy('created_at', 'desc');
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(EmployeeCommission::class)->orderBy('created_at', 'desc');
    }

    public function pendingCommissions(): HasMany
    {
        return $this->hasMany(EmployeeCommission::class)
            ->where('status', EmployeeCommission::STATUS_PENDING)
            ->orderBy('created_at', 'desc');
    }

    public function paidCommissions(): HasMany
    {
        return $this->hasMany(EmployeeCommission::class)
            ->where('status', EmployeeCommission::STATUS_PAID)
            ->orderBy('paid_at', 'desc');
    }

    /**
     * Customers assigned to this employee (for commission / marketing).
     */
    public function assignedCustomers(): HasMany
    {
        return $this->hasMany(Customer::class, 'assigned_employee_id')->orderBy('name');
    }
}
