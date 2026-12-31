<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\WholesaleCatalogDto;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Services\WholesaleCatalogService;
use App\Ship\Abstracts\Actions\Action;

class GetPartnerWholesaleCatalogAction extends Action
{
    public function __construct(
        protected WholesaleCatalogService $catalogService
    ) {}

    public function run(Partner|int $partner): WholesaleCatalogDto
    {
        $model = $partner instanceof Partner
            ? $partner
            : Partner::findOrFail($partner);

        return $this->catalogService->getCatalogForPartner($model);
    }
}
