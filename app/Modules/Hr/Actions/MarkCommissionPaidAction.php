<?php

declare(strict_types=1);

namespace App\Modules\Hr\Actions;

use App\Modules\Accounting\Services\ExpenseAccountingService;
use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Models\EmployeeCommission;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Log;

class MarkCommissionPaidAction extends Action
{
    public function __construct(protected HrRepositoryInterface $hrRepository) {}

    public function run(EmployeeCommission $commission): EmployeeCommission
    {
        return $this->transaction(function () use ($commission) {
            $commission = $this->hrRepository->markCommissionPaid($commission);

            if (class_exists(ExpenseAccountingService::class)) {
                try {
                    app(ExpenseAccountingService::class)->postHrCommissionPayment($commission);
                } catch (\Throwable $e) {
                    Log::warning('HR Commission ledger posting failed: '.$e->getMessage());
                }
            }

            return $commission;
        });
    }

    public function htmlResponse($commission = null)
    {
        return redirect()
            ->route('hr.commissions.index')
            ->with('success', 'Commission marked as paid.');
    }

    public function jsonResponse($commission = null, $status = 200)
    {
        return response()->json([
            'message' => 'Commission marked as paid.',
            'data' => $commission,
        ]);
    }
}
