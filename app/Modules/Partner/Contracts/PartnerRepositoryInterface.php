<?php

declare(strict_types=1);

namespace App\Modules\Partner\Contracts;

use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\Partner\Models\PartnerPackage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface PartnerRepositoryInterface
{
    public function findById(int $id): ?Partner;

    public function findBySlug(string $slug): ?Partner;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAllPaginated(int $perPage = 15, array $filters = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Partner;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Partner $partner, array $data): Partner;

    public function delete(Partner $partner): bool;

    public function findPackageById(int $packageId): ?PartnerPackage;

    public function getPackagesForPartner(int $partnerId): Collection;

    public function getContractForPartner(int $partnerId): ?PartnerContract;

    public function getBillingAccountForPartner(int $partnerId): ?PartnerBillingAccount;

    public function getRecentTransactions(int $partnerId, int $limit = 20): Collection;
}
