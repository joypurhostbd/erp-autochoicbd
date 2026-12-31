<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Requests;

use App\Modules\Accounting\Dtos\TrialBalanceQueryDto;
use Illuminate\Foundation\Http\FormRequest;

class TrialBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date'],
        ];
    }

    public function toDto(): TrialBalanceQueryDto
    {
        return new TrialBalanceQueryDto(
            date: $this->input('date', now()->format('Y-m-d')),
        );
    }
}
