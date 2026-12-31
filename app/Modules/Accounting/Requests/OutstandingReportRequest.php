<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use App\Modules\Accounting\Dtos\OutstandingReportQueryDto;
use Illuminate\Foundation\Http\FormRequest;

class OutstandingReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', 'in:receivable,payable'],
            'date' => ['nullable', 'date'],
        ];
    }

    public function toDto(): OutstandingReportQueryDto
    {
        return new OutstandingReportQueryDto(
            type: $this->input('type', 'receivable'),
            date: $this->input('date', now()->format('Y-m-d')),
        );
    }
}
