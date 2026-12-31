<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Enums\PartnerContractStatus;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerContract;
use App\Ship\Abstracts\Actions\Action;

/**
 * SuperAdmin platform action to update a partner's active wholesale contract envelope.
 */
class UpdatePartnerWholesaleContractAction extends Action
{
    public function run(Partner $partner, array $data): PartnerContract
    {
        return $this->transaction(function () use ($partner, $data) {
            /** @var PartnerContract $contract */
            $contract = $partner->activeContract ?: $partner->contracts()->latest()->firstOrFail();

            $status = isset($data['status'])
                ? ($data['status'] instanceof PartnerContractStatus ? $data['status'] : PartnerContractStatus::from((string) $data['status']))
                : $contract->status;

            $contract->update([
                'wholesale_price' => isset($data['wholesale_price']) ? (float) $data['wholesale_price'] : $contract->wholesale_price,
                'minimum_retail_price' => isset($data['minimum_retail_price']) ? (float) $data['minimum_retail_price'] : $contract->minimum_retail_price,
                'maximum_retail_discount_percent' => isset($data['maximum_retail_discount_percent']) ? (int) $data['maximum_retail_discount_percent'] : $contract->maximum_retail_discount_percent,
                'max_tenants' => isset($data['max_tenants']) ? (int) $data['max_tenants'] : $contract->max_tenants,
                'allowed_modules' => isset($data['allowed_modules']) ? (array) $data['allowed_modules'] : $contract->allowed_modules,
                'resource_ceilings' => array_key_exists('resource_ceilings', $data) ? $data['resource_ceilings'] : $contract->resource_ceilings,
                'billing_frequency' => isset($data['billing_frequency']) ? (string) $data['billing_frequency'] : $contract->billing_frequency,
                'status' => $status,
            ]);

            return $contract->fresh();
        });
    }
}
