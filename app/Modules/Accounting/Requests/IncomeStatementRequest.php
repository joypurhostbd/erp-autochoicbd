<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use App\Modules\Accounting\Dtos\IncomeStatementQueryDto;
use App\Modules\Accounting\Policies\AccountingReportPolicy;
use Illuminate\Foundation\Http\FormRequest;

class IncomeStatementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return app(AccountingReportPolicy::class)->view($user);
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'format' => ['nullable', 'string', 'in:html,json,csv'],
        ];
    }

    public function toDto(): IncomeStatementQueryDto
    {
        $dateFrom = $this->input('date_from');
        $dateTo = $this->input('date_to');

        return new IncomeStatementQueryDto(
            dateFrom: is_string($dateFrom) && ! empty($dateFrom) ? $dateFrom : now()->startOfMonth()->format('Y-m-d'),
            dateTo: is_string($dateTo) && ! empty($dateTo) ? $dateTo : now()->format('Y-m-d'),
        );
    }
}
