<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\UpdatePartnerPackageDto;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Services\WholesaleBoundaryValidator;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Str;

class UpdatePartnerPackageAction extends Action
{
    public function __construct(
        protected WholesaleBoundaryValidator $boundaryValidator
    ) {}

    public function rules(): array
    {
        return [
            'name' => 'nullable|string|max:255',
            'retail_price' => 'nullable|numeric|min:0',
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

    public function run(PartnerPackage|int $package, UpdatePartnerPackageDto $dto): PartnerPackage
    {
        return $this->transaction(function () use ($package, $dto) {
            $model = $package instanceof PartnerPackage
                ? $package
                : PartnerPackage::withoutGlobalScopes()->findOrFail($package);

            $contract = $model->contract ?? $model->partner?->activeContract;
            if ($contract) {
                $this->boundaryValidator->assertMergedPackageWithinCeilings($contract, $model, $dto);
            }

            $attributes = array_filter($dto->toArray(), fn ($v) => $v !== null);

            // Determine if structural quota or module changes require incrementing package version
            $structuralFields = [
                'max_users',
                'max_products',
                'max_warehouses',
                'max_orders_per_month',
                'storage_limit_mb',
                'features',
            ];

            $hasStructuralChange = false;
            foreach ($structuralFields as $field) {
                if (array_key_exists($field, $attributes) && $attributes[$field] !== $model->{$field}) {
                    $hasStructuralChange = true;
                    break;
                }
            }

            if (! $hasStructuralChange && $dto->module_ids !== null) {
                $currentModuleIds = $model->modules()->pluck('modules.id')->all();
                sort($currentModuleIds);
                $newModuleIds = $dto->module_ids;
                sort($newModuleIds);

                if ($currentModuleIds !== $newModuleIds) {
                    $hasStructuralChange = true;
                }
            }

            if ($hasStructuralChange) {
                $model->version = (int) $model->version + 1;
            }

            // Slug uniqueness check if updating slug
            if (! empty($dto->slug) && $dto->slug !== $model->slug) {
                $baseSlug = Str::slug($dto->slug);
                $slug = $baseSlug;
                $counter = 1;

                while (PartnerPackage::withoutGlobalScopes()
                    ->where('partner_id', $model->partner_id)
                    ->where('slug', $slug)
                    ->where('id', '!=', $model->id)
                    ->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $model->slug = $slug;
                unset($attributes['slug']);
            }

            if (array_key_exists('module_ids', $attributes)) {
                unset($attributes['module_ids']);
            }

            $model->fill($attributes);
            $model->save();

            if ($dto->module_ids !== null) {
                $model->modules()->sync($dto->module_ids);
            }

            return $model->fresh(['modules', 'contract']);
        });
    }
}
