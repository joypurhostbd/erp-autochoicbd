<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DueTransactionFilterDto extends Dto
{
    public function __construct(
        public readonly string $type = 'all', // all, sales, purchase
        public readonly string $period = 'all', // all, today, this_week, this_month, custom
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly ?string $search = null,
        public readonly int $perPage = 25,
        public readonly int $salesPage = 1,
        public readonly int $customerDuePage = 1,
        public readonly int $purchasePage = 1,
        public readonly int $salesPayPage = 1,
        public readonly int $purchasePayPage = 1,
    ) {}

    public static function fromRequest(Request $request): static
    {
        $period = (string) $request->input('period', 'all');
        $dateFrom = $request->filled('date_from') ? (string) $request->input('date_from') : null;
        $dateTo = $request->filled('date_to') ? (string) $request->input('date_to') : null;

        // Resolve dates based on period preset if not custom
        if ($period !== 'custom' && $period !== 'all') {
            $now = Carbon::now();
            match ($period) {
                'today' => [$dateFrom = $now->toDateString(), $dateTo = $now->toDateString()],
                'this_week' => [$dateFrom = $now->copy()->startOfWeek()->toDateString(), $dateTo = $now->copy()->endOfWeek()->toDateString()],
                'this_month' => [$dateFrom = $now->copy()->startOfMonth()->toDateString(), $dateTo = $now->copy()->endOfMonth()->toDateString()],
                default => null,
            };
        }

        return new static(
            type: (string) $request->input('type', 'all'),
            period: $period,
            dateFrom: $dateFrom,
            dateTo: $dateTo,
            search: $request->filled('search') ? trim((string) $request->input('search')) : null,
            perPage: min(100, max(5, (int) $request->input('per_page', 25))),
            salesPage: max(1, (int) $request->input('sales_page', 1)),
            customerDuePage: max(1, (int) $request->input('customer_due_page', 1)),
            purchasePage: max(1, (int) $request->input('purchase_page', 1)),
            salesPayPage: max(1, (int) $request->input('sales_pay_page', 1)),
            purchasePayPage: max(1, (int) $request->input('purchase_pay_page', 1)),
        );
    }
}
