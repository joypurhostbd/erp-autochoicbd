<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;

class GetSuperAdminDashboardAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    public function run(): array
    {
        return $this->superAdminRepository->getDashboardStats();
    }

    public function htmlResponse($stats = null)
    {
        return view('superadmin::dashboard', compact('stats'));
    }

    public function jsonResponse($stats = null, $status = 200)
    {
        return response()->json($stats);
    }
}
