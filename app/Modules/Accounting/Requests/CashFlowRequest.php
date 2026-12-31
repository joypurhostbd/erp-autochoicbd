<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use App\Modules\Accounting\Dtos\CashFlowQueryDto;
use Illuminate\Foundation\Http\FormRequest;

class CashFlowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }

    public function toDto(): CashFlowQueryDto
    {
        return new CashFlowQueryDto(
            dateFrom: $this->input('date_from', now()->startOfMonth()->format('Y-m-d')),
            dateTo: $this->input('date_to', now()->format('Y-m-d')),
        );
    }
}
