<?php

declare(strict_types=1);

namespace App\Ship\Deployment\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class DeploymentRun extends Model
{
    use HasTenantScope;

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_RUNNING = 'running';

    public const string STATUS_SUCCEEDED = 'succeeded';

    public const string STATUS_FAILED = 'failed';

    public const string STATUS_ROLLED_BACK = 'rolled_back';

    public const string TRIGGER_MANUAL = 'manual';

    public const string TRIGGER_WEBHOOK = 'webhook';

    public const string TRIGGER_ROLLBACK = 'rollback';

    public const string TRIGGER_CLI = 'cli';

    public const string PROFILE_SHARED_HOSTING = 'shared_hosting';

    public const string PROFILE_VPS = 'vps';

    protected $table = 'deployment_runs';

    protected $fillable = [
        'tenant_id',
        'trigger',
        'triggered_by_user_id',
        'triggered_by_name',
        'remote',
        'branch',
        'from_commit',
        'to_commit',
        'status',
        'hosting_profile',
        'pipeline_options',
        'step_logs',
        'error_message',
        'started_at',
        'finished_at',
        'duration_ms',
    ];

    /**
     * Attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pipeline_options' => 'array',
            'step_logs' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * Determine whether this run can be safely rolled back to its previous commit.
     */
    public function canRollback(): bool
    {
        return $this->status === self::STATUS_SUCCEEDED
            && ! empty($this->from_commit)
            && $this->from_commit !== $this->to_commit;
    }

    /**
     * Short (7-char) previous commit hash.
     */
    public function shortFromCommit(): ?string
    {
        return $this->from_commit ? substr($this->from_commit, 0, 7) : null;
    }

    /**
     * Short (7-char) resulting commit hash.
     */
    public function shortToCommit(): ?string
    {
        return $this->to_commit ? substr($this->to_commit, 0, 7) : null;
    }
}
