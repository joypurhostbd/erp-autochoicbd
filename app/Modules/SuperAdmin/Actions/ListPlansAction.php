<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class ListPlansAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    public function run(bool $activeOnly = false): Collection
    {
        return $this->superAdminRepository->listPlans($activeOnly);
    }

    public function htmlResponse($plans = null)
    {
        return view('super-admin.plans.index', compact('plans'));
    }

    public function jsonResponse($plans = null, $status = 200)
    {
        return response()->json([
            'message' => 'Plans retrieved successfully.',
            'data' => $plans,
        ], $status);
    }
}
