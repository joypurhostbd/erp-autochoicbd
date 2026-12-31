<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;

class SystemBackupSchedule extends Model
{
    protected $connection = 'central';

    protected $table = 'system_backup_schedules';

    protected $fillable = [
        'is_active',
        'frequency',
        'time',
        'day_of_week',
        'day_of_month',
        'strategy',
        'mode',
        'type',
        'scope',
        'full_backup_enabled',
        'full_backup_frequency',
        'full_backup_day_of_week',
        'full_backup_day_of_month',
        'full_backup_time',
        'retention_enabled',
        'retention_days',
        'keep_minimum_count',
        'prune_time',
        'destinations',
        'last_run_at',
        'last_run_status',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'day_of_week' => 'integer',
        'day_of_month' => 'integer',
        'full_backup_enabled' => 'boolean',
        'full_backup_day_of_week' => 'integer',
        'full_backup_day_of_month' => 'integer',
        'retention_enabled' => 'boolean',
        'retention_days' => 'integer',
        'keep_minimum_count' => 'integer',
        'last_run_at' => 'datetime',
    ];

    /**
     * Get human-readable description of backup strategy (JetBackup GFS standard).
     */
    public function getStrategyLabelAttribute(): string
    {
        return match ($this->strategy) {
            'incremental_only' => 'Continuous Incremental (Single Chain)',
            'full_only' => 'Full Snapshot Only (Independent Archives)',
            default => 'Incremental with Periodic Full (Hybrid GFS)',
        };
    }

    /**
     * Get badge styling classes for strategy.
     */
    public function getStrategyBadgeClassAttribute(): string
    {
        return match ($this->strategy) {
            'incremental_only' => 'bg-amber-100 text-amber-800 border-amber-200/60',
            'full_only' => 'bg-blue-100 text-blue-800 border-blue-200/60',
            default => 'bg-emerald-100 text-emerald-800 border-emerald-200/60',
        };
    }

    /**
     * Get human-readable description of primary schedule.
     */
    public function getPrimaryScheduleLabelAttribute(): string
    {
        if (! $this->is_active) {
            return 'Disabled';
        }

        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $dayName = $days[$this->day_of_week] ?? 'Sunday';

        return match ($this->frequency) {
            'hourly' => 'Every Hour (:00)',
            'weekly' => "Weekly ({$dayName} {$this->time})",
            'monthly' => "Monthly (Day {$this->day_of_month} {$this->time})",
            default => "Daily ({$this->time})",
        };
    }

    /**
     * Get human-readable description of periodic full base schedule.
     */
    public function getFullScheduleLabelAttribute(): string
    {
        if (! $this->is_active || ! $this->full_backup_enabled || $this->strategy !== 'incremental_with_full' || $this->mode !== 'incremental') {
            return 'Disabled';
        }

        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $dayName = $days[$this->full_backup_day_of_week] ?? 'Sunday';

        return match ($this->full_backup_frequency) {
            'monthly' => "Monthly (Day {$this->full_backup_day_of_month} {$this->full_backup_time})",
            default => "Weekly ({$dayName} {$this->full_backup_time})",
        };
    }

    /**
     * Get human-readable description of retention policy.
     */
    public function getRetentionLabelAttribute(): string
    {
        if (! $this->retention_enabled) {
            return 'Disabled';
        }

        return "Daily {$this->prune_time} (Keep {$this->retention_days}d / min {$this->keep_minimum_count})";
    }

    /**
     * Get array of selected destination IDs (or all destination IDs if configured as all).
     *
     * @return array<int>
     */
    public function getSelectedDestinationIds(mixed $allDestinations = null): array
    {
        if ($this->destinations === 'all' || empty($this->destinations)) {
            if ($allDestinations) {
                return is_array($allDestinations) ? $allDestinations : $allDestinations->pluck('id')->values()->all();
            }

            return [];
        }

        return array_values(array_map('intval', array_filter(explode(',', (string) $this->destinations))));
    }
}
