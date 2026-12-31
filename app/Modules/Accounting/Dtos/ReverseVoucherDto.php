<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Dtos;

use App\Modules\Accounting\Models\Voucher;
use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class ReverseVoucherDto extends Dto
{
    /**
     * @param  string  $reason  Reason for the reversal (audit trail)
     * @param  string|null  $reversal_date  Optional date for the reversal voucher (Y-m-d), defaults to today
     * @param  string|null  $idempotency_token  Optional idempotency token
     */
    public function __construct(
        public readonly string $reason,
        public readonly ?string $reversal_date = null,
        public readonly ?string $idempotency_token = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        $validated = method_exists($request, 'validated') ? $request->validated() : $request->all();

        return new static(
            reason: (string) ($validated['reason'] ?? 'Voucher reversal'),
            reversal_date: isset($validated['reversal_date']) ? (string) $validated['reversal_date'] : null,
            idempotency_token: $request->header('X-Idempotency-Key') ?? ($validated['idempotency_token'] ?? null),
        );
    }
}
