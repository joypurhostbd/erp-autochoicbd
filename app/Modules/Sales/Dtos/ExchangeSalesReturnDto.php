<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class ExchangeSalesReturnDto extends Dto
{
    public function __construct(
        public readonly array $replacement_items = [],
        public readonly ?string $payment_method = null,
        public readonly float $paid_amount = 0.0,
        public readonly ?int $bank_id = null,
        public readonly ?string $reference_no = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        $data = method_exists($request, 'validated') ? ($request->validated() ?? $request->all()) : $request->all();

        return new static(
            replacement_items: (array) ($data['replacement_items'] ?? []),
            payment_method: ! empty($data['payment_method']) ? (string) $data['payment_method'] : null,
            paid_amount: (float) ($data['paid_amount'] ?? 0.0),
            bank_id: ! empty($data['bank_id']) ? (int) $data['bank_id'] : null,
            reference_no: ! empty($data['reference_no']) ? (string) $data['reference_no'] : null,
        );
    }
}
