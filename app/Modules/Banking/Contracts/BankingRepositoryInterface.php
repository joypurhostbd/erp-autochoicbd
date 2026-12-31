<?php

declare(strict_types=1);

namespace App\Modules\Banking\Contracts;

use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Banking\Models\Bank;
use App\Modules\Banking\Models\BankTransaction;
use App\Modules\Banking\Models\BankTransfer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface BankingRepositoryInterface
{
    public function findById(int|string $id): ?Bank;

    public function listBanks(bool $activeOnly = true): Collection;

    public function searchBanks(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    public function searchBankTransfers(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    public function searchCashBankMovements(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    public function createBank(array $data): Bank;

    public function updateBank(Bank $bank, array $data): Bank;

    public function deleteBank(Bank $bank): bool;

    public function searchTransactions(int|string $bankId, array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function recordTransaction(array $data): BankTransaction;

    public function searchCashMovements(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function recordCashMovement(array $data): CashBankMovement;

    public function createCashBankMovement(array $data): CashBankMovement;

    public function createBankTransfer(array $data): BankTransfer;

    /**
     * Lock a bank row for update and return it.
     */
    public function lockBankForUpdate(int|string $id): ?Bank;

    /**
     * Decrement a bank's opening balance.
     */
    public function decrementBankBalance(Bank $bank, float $amount): void;
}
