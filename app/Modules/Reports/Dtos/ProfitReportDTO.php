<?php

namespace App\Modules\Reports\Dtos;

class ProfitReportDTO
{
    /**
     * @param  ProfitItemDTO[]  $items
     * @param  ProfitReturnItemDTO[]  $returnItems
     */
    public function __construct(
        public ProfitSummaryDTO $summary,
        public array $items,
        public array $filters,
        public array $pagination = [],
        public array $returnItems = [],
        public array $returnPagination = []
    ) {}

    public function toArray(): array
    {
        return [
            'summary' => $this->summary->toArray(),
            'items' => array_map(fn (ProfitItemDTO $item) => $item->toArray(), $this->items),
            'filters' => $this->filters,
            'pagination' => $this->pagination,
            'return_items' => array_map(fn (ProfitReturnItemDTO $item) => $item->toArray(), $this->returnItems),
            'return_pagination' => $this->returnPagination,
        ];
    }
}
