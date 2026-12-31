<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Services\BankingAccountingService;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Banking\Dtos\RecordCashMovementDto;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RecordCashMovementAction extends Action
{
    public function __construct(
        protected BankingRepositoryInterface $bankingRepository,
    ) {}

    public function run(RecordCashMovementDto $dto): CashBankMovement
    {
        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;

            $movement = $this->bankingRepository->createCashBankMovement([
                'tenant_id' => $tenantId,
                'type' => $dto->type,
                'bank_id' => $dto->bank_id,
                'warehouse_id' => $dto->warehouse_id,
                'amount' => $dto->amount,
                'transferred_at' => $dto->transferred_at ?? now(),
                'reference_number' => $dto->reference_number ?: strtoupper($dto->type).'-'.time(),
                'notes' => $dto->notes,
                'created_by' => Auth::id(),
            ]);

            if (class_exists(BankingAccountingService::class)) {
                try {
                    app(BankingAccountingService::class)->postCashMovement($movement);
                } catch (\Throwable $e) {
                    Log::warning('Cash movement ledger posting failed: '.$e->getMessage());
                }
            }

            return $movement;
        });
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:deposit,withdrawal,add_cash,remove_cash'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'warehouse_id' => ['nullable', 'integer'],
            'transferred_at' => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($movement = null)
    {
        return redirect()
            ->route('banking.movements.index')
            ->with('success', 'Cash/Bank movement recorded successfully.');
    }

    public function jsonResponse($movement = null, $status = 201)
    {
        return response()->json([
            'message' => 'Cash/Bank movement recorded successfully.',
            'data' => $movement->loadMissing(['bank', 'warehouse']),
        ], $status);
    }
}
