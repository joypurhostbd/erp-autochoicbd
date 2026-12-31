<?php

namespace App\Modules\Reports\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfitReportFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        return $user->hasPermission('reports.profit') || $user->hasPermission('reports.view');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'period' => 'nullable|string|in:today,daily,yesterday,weekly,this_week,monthly,this_month,custom',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'warehouse_id' => 'nullable|integer',
            'salesperson_id' => 'nullable|integer',
            'customer_id' => 'nullable|integer',
            'payment_method' => 'nullable|string',
            'category_id' => 'nullable|integer',
            'product_id' => 'nullable|integer',
            'search' => 'nullable|string|max:100',
            'sort_by' => 'nullable|string|in:id,order_number,order_date,quantity,profit,created_at',
            'sort_dir' => 'nullable|string|in:asc,desc',
            'per_page' => 'nullable|integer|min:5|max:100',
            'include_salaries' => 'nullable|boolean',
        ];
    }
}
