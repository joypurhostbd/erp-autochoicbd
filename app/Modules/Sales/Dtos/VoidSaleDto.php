<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class VoidSaleDto extends Dto
{
    public function __construct(
        public readonly ?string $reason = null,
        public readonly ?string $pin = null,
    ) {}

    public static function fromRequest($request): static
    {
        $data = method_exists($request, 'validated') ? $request->validated() : $request->all();

        return new self(
            reason: $data['reason'] ?? null,
            pin: $data['pin'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'reason' => $this->reason,
            'pin' => $this->pin,
        ];
    }
}
