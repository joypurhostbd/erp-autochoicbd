<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Accounting\Services\BankingAccountingService;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Banking\Dtos\CreateBankDto;
use App\Modules\Banking\Models\Bank;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;

class CreateBankAction extends Action
{
    public function __construct(
        protected BankingRepositoryInterface $bankingRepository,
    ) {}

    public function run(CreateBankDto $dto): Bank
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('banks');
            if ($limitError) {
                throw new RuntimeException($limitError);
            }
        }

        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;
            $data = $dto->toArray();
            $data['tenant_id'] = $tenantId;

            $bank = $this->bankingRepository->createBank($data);

            if (class_exists(BankingAccountingService::class)) {
                try {
                    app(BankingAccountingService::class)->resolveBankAccount($bank->id, $tenantId);
                } catch (\Throwable $e) {
                    Log::warning('Auto-resolving bank ledger account failed: '.$e->getMessage());
                }
            }

            return $bank;
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'branch_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'account_holder_name' => ['nullable', 'string', 'max:255'],
            'opening_balance' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($bank = null)
    {
        $routeName = Route::has('banks.index') ? 'banks.index' : 'banking.banks.index';

        return redirect()
            ->route($routeName)
            ->with('success', 'Bank account created successfully.');
    }

    public function jsonResponse($bank = null, $status = 201)
    {
        return response()->json([
            'message' => 'Bank account created successfully.',
            'data' => $bank,
        ], $status);
    }
}
