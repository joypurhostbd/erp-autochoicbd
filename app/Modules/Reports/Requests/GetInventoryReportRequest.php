<?php

declare(strict_types=1);

namespace App\Modules\Reports\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetInventoryReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('reports.view');
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'low_stock' => ['nullable', 'boolean'],
        ];
    }
}
