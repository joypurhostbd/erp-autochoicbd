<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerSupportSession;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Lists and filters audited support sessions for a partner organization.
 */
class ListPartnerSupportSessionsAction extends Action
{
    public function rules(): array
    {
        return [];
    }

    public function run(
        Partner $partner,
        ?string $tenantId = null,
        ?string $status = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = PartnerSupportSession::forPartner($partner->id)
            ->with(['partnerUser', 'revokedBy'])
            ->orderByDesc('id');

        if ($tenantId !== null && $tenantId !== '') {
            $query->where('tenant_id', $tenantId);
        }

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        return $query->paginate(max(1, min(100, $perPage)));
    }
}
