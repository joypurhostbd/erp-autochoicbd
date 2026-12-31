<?php

declare(strict_types=1);

namespace App\Modules\Partner\Repositories;

use App\Modules\Partner\Contracts\PartnerRepositoryInterface;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PartnerRepository implements PartnerRepositoryInterface
{
    public function findById(int $id): ?Partner
    {
        return Partner::with(['activeContract', 'billingAccount'])->find($id);
    }

    public function findBySlug(string $slug): ?Partner
    {
        return Partner::with(['activeContract', 'billingAccount'])
            ->where('slug', $slug)
            ->first();
    }

    public function getAllPaginated(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Partner::query()->withCount('tenants');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['tier'])) {
            $query->where('tier', $filters['tier']);
        }

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('slug', 'like', $search)
                    ->orWhere('contact_email', 'like', $search);
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function create(array $data): Partner
    {
        return Partner::create($data);
    }

    public function update(Partner $partner, array $data): Partner
    {
        $partner->update($data);

        return $partner->fresh(['activeContract', 'billingAccount']);
    }

    public function delete(Partner $partner): bool
    {
        return (bool) $partner->delete();
    }

    public function findPackageById(int $packageId): ?PartnerPackage
    {
        return PartnerPackage::with(['modules', 'contract', 'platformPlan'])->find($packageId);
    }

    public function getPackagesForPartner(int $partnerId): Collection
    {
        return PartnerPackage::with('modules')
            ->where('partner_id', $partnerId)
            ->orderBy('sort_order')
            ->get();
    }

    public function getContractForPartner(int $partnerId): ?PartnerContract
    {
        return PartnerContract::with('platformPlan')
            ->where('partner_id', $partnerId)
            ->where('status', 'active')
            ->latest()
            ->first();
    }

    public function getBillingAccountForPartner(int $partnerId): ?PartnerBillingAccount
    {
        return PartnerBillingAccount::where('partner_id', $partnerId)->first();
    }

    public function getRecentTransactions(int $partnerId, int $limit = 20): Collection
    {
        return PartnerWalletTransaction::where('partner_id', $partnerId)
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }
}
