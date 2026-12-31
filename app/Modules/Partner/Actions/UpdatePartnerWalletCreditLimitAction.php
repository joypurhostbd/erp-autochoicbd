<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Ship\Abstracts\Actions\Action;

/**
 * SuperAdmin action to update partner overdraft credit limit.
 */
class UpdatePartnerWalletCreditLimitAction extends Action
{
    public function run(Partner $partner, float $creditLimit): PartnerBillingAccount
    {
        return $this->transaction(function () use ($partner, $creditLimit) {
            /** @var PartnerBillingAccount $account */
            $account = $partner->billingAccount ?: PartnerBillingAccount::where('partner_id', $partner->id)->firstOrFail();

            $account->update([
                'credit_limit' => max(0.0, round($creditLimit, 2)),
            ]);

            return $account->fresh();
        });
    }
}
