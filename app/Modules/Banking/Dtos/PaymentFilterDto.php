<?php

declare(strict_types=1);

namespace App\Modules\Banking\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class PaymentFilterDto extends Dto
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly string $partyType = 'all', // all, customer, supplier
        public readonly ?string $paymentMethod = null,
        public readonly ?string $status = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly int $page = 1,
        public readonly int $perPage = 20,
        public readonly string $sortBy = 'paid_at',
        public readonly string $sortDir = 'desc',
    ) {}

    public static function fromRequest(Request $request): static
    {
        return new static(
            search: $request->filled('search') ? trim((string) $request->input('search')) : null,
            partyType: (string) $request->input('party_type', $request->input('type', 'all')),
            paymentMethod: $request->filled('payment_method') ? (string) $request->input('payment_method') : null,
            status: $request->filled('status') ? (string) $request->input('status') : null,
            dateFrom: $request->filled('date_from') ? (string) $request->input('date_from') : null,
            dateTo: $request->filled('date_to') ? (string) $request->input('date_to') : null,
            page: max(1, (int) $request->input('page', 1)),
            perPage: min(100, max(5, (int) $request->input('per_page', 20))),
            sortBy: (string) $request->input('sort_by', 'paid_at'),
            sortDir: strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc',
        );
    }
}
