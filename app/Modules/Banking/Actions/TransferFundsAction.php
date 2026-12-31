<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Accounting\Services\BankingAccountingService;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Banking\Dtos\CreateBankTransferDto;
use App\Modules\Banking\Models\BankTransfer;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class TransferFundsAction extends Action
{
    public function __construct(
        protected BankingRepositoryInterface $bankingRepository,
    ) {}

    public function run(CreateBankTransferDto $dto): BankTransfer
    {
        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;

            $transfer = $this->bankingRepository->createBankTransfer([
                'tenant_id' => $tenantId,
                'from_bank_id' => $dto->from_bank_id,
                'to_bank_id' => $dto->to_bank_id,
                'amount' => $dto->amount,
                'transferred_at' => $dto->transferred_at ?? now(),
                'reference_number' => $dto->reference_number ?: 'TRF-'.time(),
                'notes' => $dto->notes,
                'created_by' => Auth::id(),
            ]);

            if (class_exists(BankingAccountingService::class)) {
                try {
                    app(BankingAccountingService::class)->postBankTransfer($transfer);
                } catch (\Throwable $e) {
                    Log::warning('Bank transfer ledger posting failed: '.$e->getMessage());
                }
            }

            return $transfer;
        });
    }

    public function rules(): array
    {
        return [
            'from_bank_id' => ['required', 'integer', 'exists:banks,id'],
            'to_bank_id' => ['required', 'integer', 'different:from_bank_id', 'exists:banks,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'transferred_at' => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($transfer = null)
    {
        return redirect()
            ->route('banking.transfers.index')
            ->with('success', 'Bank transfer completed successfully.');
    }

    public function jsonResponse($transfer = null, $status = 201)
    {
        return response()->json([
            'message' => 'Bank transfer completed successfully.',
            'data' => $transfer->loadMissing(['fromBank', 'toBank']),
        ], $status);
    }
}
