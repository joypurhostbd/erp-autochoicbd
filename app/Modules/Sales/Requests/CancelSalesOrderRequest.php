<?php

declare(strict_types=1);

namespace App\Modules\Sales\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelSalesOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('sales-orders.void');
    }

    public function rules(): array
    {
        return [
            'reason' => 'required|string|max:255',
            'restock' => 'nullable|boolean',
        ];
    }
}
