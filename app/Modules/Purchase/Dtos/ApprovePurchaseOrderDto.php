<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class ApprovePurchaseOrderDto extends Dto
{
    public function __construct(
        public readonly ?string $approvalNotes = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            approvalNotes: $data['approvalNotes'] ?? $data['approval_notes'] ?? null,
        );
    }
}
