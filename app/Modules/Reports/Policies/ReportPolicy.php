<?php

declare(strict_types=1);

namespace App\Modules\Reports\Policies;

use App\Modules\Identity\Models\User;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('report.view');
    }

    public function view(User $user): bool
    {
        return $user->hasPermission('report.view');
    }

    public function generate(User $user): bool
    {
        return $user->hasPermission('report.generate');
    }
}
