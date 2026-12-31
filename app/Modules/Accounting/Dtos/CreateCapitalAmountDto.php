<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class CreateCapitalAmountDto extends Dto
{
    public function __construct(
        public readonly string $capital_title,
        public readonly float $amount,
        public readonly string $deposit_type = 'cash',
        public readonly ?int $deposit_bank_id = null,
        public readonly ?int $warehouse_id = null,
        public readonly ?int $user_id = null,
        public readonly ?string $capital_date = null,
        public readonly ?string $details = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        $validated = method_exists($request, 'validated') ? $request->validated() : $request->all();

        return new static(
            capital_title: (string) ($validated['capital_title'] ?? ''),
            amount: (float) ($validated['amount'] ?? 0),
            deposit_type: (string) ($validated['deposit_type'] ?? 'cash'),
            deposit_bank_id: ! empty($validated['deposit_bank_id']) ? (int) $validated['deposit_bank_id'] : null,
            warehouse_id: ! empty($validated['warehouse_id']) ? (int) $validated['warehouse_id'] : null,
            user_id: ! empty($validated['user_id']) ? (int) $validated['user_id'] : null,
            capital_date: ! empty($validated['capital_date']) ? (string) $validated['capital_date'] : null,
            details: ! empty($validated['details']) ? (string) $validated['details'] : null,
        );
    }
}
