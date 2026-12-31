<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Exceptions\PackageInUseException;
use App\Modules\Partner\Models\PartnerPackage;
use App\Ship\Abstracts\Actions\Action;

class DeletePartnerPackageAction extends Action
{
    public function rules(): array
    {
        return [
            'force_deactivate' => 'nullable|boolean',
        ];
    }

    public function run(PartnerPackage|int $package, bool $forceDeactivate = false): bool
    {
        return $this->transaction(function () use ($package, $forceDeactivate) {
            $model = $package instanceof PartnerPackage
                ? $package
                : PartnerPackage::withoutGlobalScopes()->findOrFail($package);

            $activeTenantsCount = $model->tenants()->where('is_active', true)->count();

            if ($activeTenantsCount > 0) {
                if ($forceDeactivate) {
                    $model->update(['is_active' => false]);

                    return true;
                }

                throw PackageInUseException::activeTenants($model->id, $activeTenantsCount);
            }

            return (bool) $model->delete();
        });
    }
}
