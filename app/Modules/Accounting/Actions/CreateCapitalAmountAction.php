<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\CreateCapitalAmountDto;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\CapitalAmount;
use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Banking\Models\Bank;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class CreateCapitalAmountAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(CreateCapitalAmountDto $dto): CapitalAmount
    {
        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;
            $userId = $dto->user_id ?? Auth::id();
            $createdBy = Auth::id() ?? $userId;

            // 1. Generate unique Capital Number atomically
            $maxRetries = 10;
            $attempt = 0;
            $capitalNumber = null;

            while ($attempt < $maxRetries) {
                $capitalNumber = CapitalAmount::generateCapitalNumber();

                $exists = CapitalAmount::query()
                    ->where('capital_number', $capitalNumber)
                    ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->lockForUpdate()
                    ->exists();

                if (! $exists) {
                    break;
                }

                $attempt++;
                if ($attempt >= $maxRetries) {
                    $microtime = substr(str_replace('.', '', (string) microtime(true)), -8);
                    $capitalNumber = $capitalNumber.'-'.$microtime;
                    break;
                }

                usleep(10000);
            }

            // 2. Resolve default warehouse if not specified
            $warehouseId = $dto->warehouse_id
                ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
                ?? Warehouse::query()->where('is_active', true)->value('id');

            $capitalDate = $dto->capital_date ? Carbon::parse($dto->capital_date) : now();

            // 3. Create CapitalAmount Record
            $capitalAmount = CapitalAmount::query()->create([
                'tenant_id' => $tenantId,
                'capital_number' => $capitalNumber,
                'capital_title' => $dto->capital_title,
                'capital_date' => $capitalDate,
                'warehouse_id' => $warehouseId,
                'user_id' => $userId,
                'amount' => $dto->amount,
                'deposit_type' => $dto->deposit_type,
                'deposit_bank_id' => $dto->deposit_bank_id,
                'details' => $dto->details,
                'created_by' => $createdBy,
            ]);

            // 4. Create Cash / Bank Deposit Movement
            $movement = $this->createDepositMovement($capitalAmount, $dto->amount, $warehouseId, $dto);

            // 5. Post Accounting Voucher (Double-Entry Ledger)
            $voucher = $this->postCapitalVoucher($capitalAmount, $dto->amount, $dto);

            // 6. Link Movement and Voucher IDs
            $capitalAmount->update([
                'cashbank_movement_id' => $movement->id,
                'voucher_id' => $voucher?->id,
            ]);

            return $capitalAmount;
        });
    }

    private function createDepositMovement(
        CapitalAmount $capitalAmount,
        float $amount,
        ?int $warehouseId,
        CreateCapitalAmountDto $dto
    ): CashBankMovement {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $createdBy = Auth::id() ?? $capitalAmount->user_id;

        if ($dto->deposit_type === 'bank' && $dto->deposit_bank_id) {
            $bank = Bank::whereKey($dto->deposit_bank_id)->lockForUpdate()->firstOrFail();

            $movement = CashBankMovement::query()->create([
                'tenant_id' => $tenantId,
                'type' => CashBankMovement::TYPE_DEPOSIT,
                'bank_id' => $bank->id,
                'warehouse_id' => $warehouseId,
                'amount' => $amount,
                'transferred_at' => $capitalAmount->capital_date,
                'notes' => 'Capital: '.$capitalAmount->capital_number,
                'created_by' => $createdBy,
            ]);

            $bank->increment('opening_balance', $amount);
        } else {
            $cashBalance = (float) Setting::getValue('store_cash_balance', 0);

            $movement = CashBankMovement::query()->create([
                'tenant_id' => $tenantId,
                'type' => CashBankMovement::TYPE_ADD_CASH,
                'bank_id' => null,
                'warehouse_id' => $warehouseId,
                'amount' => $amount,
                'transferred_at' => $capitalAmount->capital_date,
                'notes' => 'Capital: '.$capitalAmount->capital_number,
                'created_by' => $createdBy,
            ]);

            Setting::setValue('store_cash_balance', (string) ($cashBalance + $amount), 'float', 'store', 'Store cash on hand');
        }

        return $movement;
    }

    private function postCapitalVoucher(
        CapitalAmount $capitalAmount,
        float $amount,
        CreateCapitalAmountDto $dto
    ): ?Voucher {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        $userId = Auth::id() ?? $capitalAmount->user_id;

        // 1. Resolve Debit Account (Cash in Hand or Bank Asset Account)
        $debitAccount = null;
        if ($dto->deposit_type === 'bank' && $dto->deposit_bank_id) {
            $bank = Bank::find($dto->deposit_bank_id);
            $debitAccount = LedgerAccount::where('type', 'asset')
                ->where(function ($q) use ($bank) {
                    if ($bank && $bank->name) {
                        $q->where('code', 'BANK001')
                            ->orWhere('code', 'BANK-'.$bank->id)
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%'.strtolower($bank->name).'%'])
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%bank%']);
                    } else {
                        $q->where('code', 'BANK001')
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%bank%']);
                    }
                })
                ->where('is_active', true)
                ->first();

            if (! $debitAccount) {
                $assetGroup = AccountGroup::where('code', 'BANK')->first()
                    ?? AccountGroup::where('type', 'asset')->first();

                $debitAccount = LedgerAccount::firstOrCreate(
                    ['code' => 'BANK001'],
                    [
                        'tenant_id' => $tenantId,
                        'account_group_id' => $assetGroup?->id,
                        'name' => $bank?->name ?? 'Primary Bank Account',
                        'type' => 'asset',
                        'balance_type' => 'debit',
                        'opening_balance' => 0,
                        'current_balance' => 0,
                        'is_active' => true,
                    ]
                );
            }
        } else {
            $debitAccount = LedgerAccount::getPrimaryCashAccount($tenantId);

            if (! $debitAccount) {
                $assetGroup = AccountGroup::where('code', 'CASH')->first()
                    ?? AccountGroup::where('type', 'asset')->first();

                $debitAccount = LedgerAccount::firstOrCreate(
                    ['code' => 'CASH001'],
                    [
                        'tenant_id' => $tenantId,
                        'account_group_id' => $assetGroup?->id,
                        'name' => 'Main Cash Account',
                        'type' => 'asset',
                        'balance_type' => 'debit',
                        'opening_balance' => 0,
                        'current_balance' => 0,
                        'is_active' => true,
                    ]
                );
            }
        }

        // 2. Resolve Credit Account (Owner's Capital / Equity Account)
        $creditAccount = LedgerAccount::where('type', 'equity')
            ->where(function ($q) {
                $q->where('code', 'CAP001')
                    ->orWhere('code', '3010')
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%capital%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%equity%']);
            })
            ->where('is_active', true)
            ->first();

        // Safe auto-provisioning with firstOrCreate to guarantee no duplicate code constraint violation
        if (! $creditAccount) {
            $equityGroup = AccountGroup::where('code', 'CAPITAL')->first()
                ?? AccountGroup::where('type', 'equity')->first();

            $creditAccount = LedgerAccount::firstOrCreate(
                ['code' => 'CAP001'],
                [
                    'tenant_id' => $tenantId,
                    'account_group_id' => $equityGroup?->id,
                    'name' => "Owner's Capital",
                    'type' => 'equity',
                    'balance_type' => 'credit',
                    'opening_balance' => 0,
                    'current_balance' => 0,
                    'is_active' => true,
                ]
            );
        }

        $voucherDate = $capitalAmount->capital_date ? $capitalAmount->capital_date->toDateString() : now()->toDateString();
        $voucherNumber = $this->accountingRepository->generateVoucherNumber('receipt');

        $voucherData = [
            'tenant_id' => $tenantId,
            'voucher_type' => 'receipt',
            'voucher_number' => $voucherNumber,
            'voucher_date' => $voucherDate,
            'reference_number' => $capitalAmount->capital_number,
            'total_amount' => $amount,
            'status' => 'posted',
            'posted_by' => $userId,
            'posted_at' => now(),
            'created_by' => $userId,
            'narration' => 'Capital Deposit: '.$capitalAmount->capital_title,
        ];

        $entriesData = [
            [
                'ledger_account_id' => $debitAccount->id,
                'entry_type' => 'debit',
                'amount' => $amount,
                'narration' => 'Capital received via '.ucfirst($dto->deposit_type),
                'reference' => $capitalAmount->capital_number,
            ],
            [
                'ledger_account_id' => $creditAccount->id,
                'entry_type' => 'credit',
                'amount' => $amount,
                'narration' => 'Owner Capital introduced: '.$capitalAmount->capital_title,
                'reference' => $capitalAmount->capital_number,
            ],
        ];

        return $this->accountingRepository->createVoucherWithEntries($voucherData, $entriesData);
    }
}
