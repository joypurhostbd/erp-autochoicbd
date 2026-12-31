<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ApproveSalesReturnDto extends Dto
{
    public function __construct(
        public readonly ?string $approvalNotes = null,
        public readonly ?float $overrideRestockingFee = null,
    ) {}

    public static function fromRequest($request): static
    {
        $data = method_exists($request, 'validated') ? $request->validated() : $request->all();

        return new self(
            approvalNotes: $data['approval_notes'] ?? null,
            overrideRestockingFee: isset($data['override_restocking_fee']) ? (float) $data['override_restocking_fee'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'approval_notes' => $this->approvalNotes,
            'override_restocking_fee' => $this->overrideRestockingFee,
        ];
    }
}
