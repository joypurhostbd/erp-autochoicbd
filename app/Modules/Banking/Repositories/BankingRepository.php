<?php

declare(strict_types=1);

namespace App\Modules\Banking\Repositories;

use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Banking\Models\Bank;
use App\Modules\Banking\Models\BankTransaction;
use App\Modules\Banking\Models\BankTransfer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class BankingRepository implements BankingRepositoryInterface
{
    public function findById(int|string $id): ?Bank
    {
        return Bank::with(['transfersOut.toBank', 'transfersIn.fromBank', 'payments'])->find($id);
    }

    public function listBanks(bool $activeOnly = true): Collection
    {
        $query = Bank::query();
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('name')->get();
    }

    public function searchBanks(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = Bank::query();
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $term = '%'.strtolower($search).'%';
            $query->where(function ($sub) use ($term) {
                $sub->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(account_number) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(account_holder_name) LIKE ?', [$term]);
            });
        }

        return $query->latest()->paginate(min($perPage, 100));
    }

    public function searchBankTransfers(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = BankTransfer::query()->with(['fromBank', 'toBank', 'createdByUser']);
        if (! empty($filters['from_bank_id'])) {
            $query->where('from_bank_id', $filters['from_bank_id']);
        }
        if (! empty($filters['to_bank_id'])) {
            $query->where('to_bank_id', $filters['to_bank_id']);
        }

        return $query->latest('transferred_at')->paginate(min($perPage, 100));
    }

    public function searchCashBankMovements(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = CashBankMovement::query()->with(['bank', 'createdByUser']);
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (! empty($filters['bank_id'])) {
            $query->where('bank_id', $filters['bank_id']);
        }

        return $query->latest('transferred_at')->paginate(min($perPage, 100));
    }

    public function createBank(array $data): Bank
    {
        return Bank::create($data);
    }

    public function updateBank(Bank $bank, array $data): Bank
    {
        $bank->update($data);

        return $bank->fresh();
    }

    public function deleteBank(Bank $bank): bool
    {
        return (bool) $bank->delete();
    }

    public function searchTransactions(int|string $bankId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = BankTransaction::where('bank_id', $bankId);

        if (! empty($filters['date_from'])) {
            $query->whereDate('transaction_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('transaction_date', '<=', $filters['date_to']);
        }

        return $query->with('bank')->orderBy('id', 'desc')->paginate($perPage);
    }

    public function recordTransaction(array $data): BankTransaction
    {
        return BankTransaction::create($data);
    }

    public function searchCashMovements(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = CashBankMovement::query();

        if (! empty($filters['date_from'])) {
            $query->whereDate('transferred_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('transferred_at', '<=', $filters['date_to']);
        }

        return $query->with('bank')->orderBy('id', 'desc')->paginate($perPage);
    }

    public function recordCashMovement(array $data): CashBankMovement
    {
        return CashBankMovement::create($data);
    }

    public function createCashBankMovement(array $data): CashBankMovement
    {
        return CashBankMovement::create($data);
    }

    public function createBankTransfer(array $data): BankTransfer
    {
        return BankTransfer::create($data);
    }

    public function lockBankForUpdate(int|string $id): ?Bank
    {
        return Bank::where('is_active', true)->lockForUpdate()->find($id);
    }

    public function decrementBankBalance(Bank $bank, float $amount): void
    {
        $bank->decrement('opening_balance', $amount);
    }
}
