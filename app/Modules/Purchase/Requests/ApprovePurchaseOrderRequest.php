<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Requests;

use App\Modules\Purchase\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;

class ApprovePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('approve', PurchaseOrder::class);
    }

    public function rules(): array
    {
        return [
            'approvalNotes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
