<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;

class LookupProductByBarcodeAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(string $code): array
    {
        return $this->productRepository->lookupProductOrVariant($code);
    }

    public function jsonResponse($result = null, $status = 200)
    {
        $status = ($result['found'] ?? false) ? 200 : 404;

        return response()->json($result, $status);
    }
}
