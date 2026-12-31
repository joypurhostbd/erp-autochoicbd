<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use App\Modules\Accounting\Dtos\BalanceSheetQueryDto;
use App\Modules\Accounting\Policies\AccountingReportPolicy;
use Illuminate\Foundation\Http\FormRequest;

class BalanceSheetRequest extends FormRequest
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
            'date' => ['nullable', 'date'],
        ];
    }

    public function toDto(): BalanceSheetQueryDto
    {
        return new BalanceSheetQueryDto(
            date: $this->input('date', now()->format('Y-m-d')),
        );
    }
}
