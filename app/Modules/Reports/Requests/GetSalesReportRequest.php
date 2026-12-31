<?php

declare(strict_types=1);

namespace App\Modules\Reports\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetSalesReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('reports.view');
    }

    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'status' => ['nullable', 'string', 'in:completed,pending,cancelled,voided'],
            'group_by' => ['nullable', 'string', 'in:day,week,month'],
        ];
    }
}
