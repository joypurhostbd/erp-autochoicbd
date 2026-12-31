<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Lists and paginates partner wallet ledger transactions with filtering.
 */
class ListWalletTransactionsAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function run(int $partnerId, array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = PartnerWalletTransaction::where('partner_id', $partnerId);

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['direction'])) {
            $query->where('direction', $filters['direction']);
        }

        if (! empty($filters['reference_type'])) {
            $query->where('reference_type', $filters['reference_type']);
        }

        if (! empty($filters['reference_id'])) {
            $query->where('reference_id', $filters['reference_id']);
        }

        if (! empty($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        return $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
