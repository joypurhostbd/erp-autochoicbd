<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('inventory.adjust');
    }

    public function rules(): array
    {
        return [
            'datetime' => 'required|date',
            'reference_no' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:2000',
        ];
    }
}
