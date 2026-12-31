<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductWarranty;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class ListWarrantiesAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(Request $request): LengthAwarePaginator
    {
        $perPage = (int) $request->get('per_page', 25);

        return $this->productRepository->listWarranties($request->all(), min($perPage, 100));
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($warranties = null)
    {
        $hasClaimStage = Schema::hasColumn('product_warranties', 'claim_stage');
        $activeCount = ProductWarranty::active()->count();
        $expiredCount = ProductWarranty::query()->where(function ($q) {
            $q->where('status', ProductWarranty::STATUS_EXPIRED)
                ->orWhere(function ($q2) {
                    $q2->where('status', ProductWarranty::STATUS_ACTIVE)->whereDate('end_date', '<', now());
                });
        })->count();
        $returnedCount = ProductWarranty::returned()->count();
        $inClaimCount = $hasClaimStage
            ? ProductWarranty::query()->whereNotNull('claim_stage')->where('claim_stage', '!=', ProductWarranty::STAGE_COLLECTED)->count()
            : 0;

        return view('product-warranty.index', compact('warranties', 'activeCount', 'expiredCount', 'returnedCount', 'inClaimCount', 'hasClaimStage'));
    }

    public function jsonResponse($warranties = null, $status = 200)
    {
        return response()->json($warranties);
    }
}
