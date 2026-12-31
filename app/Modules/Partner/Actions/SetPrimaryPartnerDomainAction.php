<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Enums\PartnerDomainStatus;
use App\Modules\Partner\Models\PartnerDomain;
use App\Ship\Abstracts\Actions\Action;
use InvalidArgumentException;

/**
 * Designates a verified domain as the primary domain for a Partner portal.
 */
class SetPrimaryPartnerDomainAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
            'domain_id' => 'required|integer',
        ];
    }

    public function run(int $partnerId, int $domainId): PartnerDomain
    {
        return $this->transaction(function () use ($partnerId, $domainId) {
            /** @var PartnerDomain $domain */
            $domain = PartnerDomain::where('partner_id', $partnerId)
                ->where('id', $domainId)
                ->firstOrFail();

            if ($domain->status !== PartnerDomainStatus::ACTIVE) {
                throw new InvalidArgumentException('Only active and verified domains can be designated as primary.');
            }

            // Unset current primary domain(s)
            PartnerDomain::where('partner_id', $partnerId)
                ->update(['is_primary' => false]);

            $domain->update(['is_primary' => true]);

            return $domain;
        });
    }
}
