<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\PartnerDomain;
use App\Ship\Abstracts\Actions\Action;

/**
 * Removes a custom domain or subdomain from a Partner.
 */
class DeletePartnerDomainAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
            'domain_id' => 'required|integer',
        ];
    }

    public function run(int $partnerId, int $domainId): bool
    {
        return $this->transaction(function () use ($partnerId, $domainId) {
            $domain = PartnerDomain::where('partner_id', $partnerId)
                ->where('id', $domainId)
                ->firstOrFail();

            return (bool) $domain->delete();
        });
    }
}
