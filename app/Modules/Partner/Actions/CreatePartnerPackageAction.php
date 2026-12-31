<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\CreatePartnerPackageDto;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Services\WholesaleBoundaryValidator;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Str;
use RuntimeException;

class CreatePartnerPackageAction extends Action
{
    public function __construct(
        protected WholesaleBoundaryValidator $boundaryValidator
    ) {}

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'retail_price' => 'required|numeric|min:0',
            'slug' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'yearly_price' => 'nullable|numeric|min:0',
            'billing_period' => 'nullable|string|in:monthly,yearly,quarterly',
            'trial_days' => 'nullable|integer|min:0',
            'max_users' => 'nullable|integer|min:1',
            'max_products' => 'nullable|integer|min:1',
            'max_warehouses' => 'nullable|integer|min:1',
            'max_orders_per_month' => 'nullable|integer|min:1',
            'storage_limit_mb' => 'nullable|integer|min:1',
            'default_sms_credits' => 'nullable|integer|min:0',
            'module_ids' => 'nullable|array',
            'module_ids.*' => 'integer',
            'features' => 'nullable|array',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ];
    }

    public function run(CreatePartnerPackageDto $dto): PartnerPackage
    {
        return $this->transaction(function () use ($dto) {
            $partner = Partner::findOrFail($dto->partner_id);

            $contract = $partner->activeContract;
            if (! $contract || ! $contract->isOperable()) {
                throw new RuntimeException("Cannot create package: Partner [ID: {$dto->partner_id}] does not have an active, operable wholesale contract.");
            }

            // Assert compliance against wholesale ceilings
            $this->boundaryValidator->assertWithinCeilings($contract, $dto);

            // Ensure unique slug within the partner scope
            $baseSlug = ! empty($dto->slug) ? Str::slug($dto->slug) : Str::slug($dto->name);
            $slug = $baseSlug;
            $counter = 1;

            while (PartnerPackage::withoutGlobalScopes()->where('partner_id', $dto->partner_id)->where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $package = PartnerPackage::create([
                'partner_id' => $dto->partner_id,
                'partner_contract_id' => $contract->id,
                'platform_plan_id' => $contract->platform_plan_id,
                'name' => $dto->name,
                'slug' => $slug,
                'description' => $dto->description,
                'retail_price' => $dto->retail_price,
                'yearly_price' => $dto->yearly_price,
                'billing_period' => $dto->billing_period,
                'trial_days' => $dto->trial_days,
                'max_users' => $dto->max_users,
                'max_products' => $dto->max_products,
                'max_warehouses' => $dto->max_warehouses,
                'max_orders_per_month' => $dto->max_orders_per_month,
                'storage_limit_mb' => $dto->storage_limit_mb,
                'default_sms_credits' => $dto->default_sms_credits,
                'features' => $dto->features,
                'is_active' => $dto->is_active,
                'sort_order' => $dto->sort_order,
                'version' => 1,
            ]);

            if (! empty($dto->module_ids)) {
                $package->modules()->sync($dto->module_ids);
            }

            return $package->load('modules', 'contract');
        });
    }
}
