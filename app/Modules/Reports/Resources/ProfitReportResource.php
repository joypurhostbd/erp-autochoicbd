<?php

namespace App\Modules\Reports\Resources;

use App\Modules\Reports\Dtos\ProfitReportDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfitReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ProfitReportDTO $report */
        $report = $this->resource;

        return $report->toArray();
    }
}
