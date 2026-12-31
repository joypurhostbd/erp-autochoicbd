<?php

declare(strict_types=1);

namespace App\Modules\Crm\Contracts;

use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Crm\Models\CustomerLoyaltyPoint;
use App\Modules\Sales\Models\StoreCreditTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CrmRepositoryInterface
{
    public function findById(int|string $id): ?Customer;

    public function findByPhone(string $phone): ?Customer;

    public function search(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function create(array $data): Customer;

    public function update(Customer $customer, array $data): Customer;

    public function delete(Customer $customer): bool;

    public function getLoyaltyHistory(int|string $customerId, int $perPage = 20): LengthAwarePaginator;

    public function recordLoyaltyPoints(array $data): CustomerLoyaltyPoint;

    public function recordStoreCredit(array $data): StoreCreditTransaction;

    public function adjustCustomerDue(int|string $customerId, float $amount): bool;

    public function adjustCustomerDueWithTransaction(int|string $customerId, float $amount, ?string $note = null, ?int $userId = null): bool;

    public function saveCustomer(Customer $customer): Customer;

    public function createDueTransaction(array $data): CustomerDueTransaction;

    public function getCustomerIndexTotals(array $customerIds): array;

    public function getCustomerDetailsData(Customer $customer): array;
}
