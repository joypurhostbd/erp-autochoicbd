<?php

namespace App\Modules\SuperAdmin\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuperAdminAuditLog extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'super_admin_user_id',
        'action',
        'route_name',
        'method',
        'url',
        'ip_address',
        'user_agent',
        'request_payload',
        'status_code',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'status_code' => 'integer',
        'super_admin_user_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'super_admin_user_id');
    }
}
