<?php

declare(strict_types=1);

namespace App\Modules\Settings\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class VerifyPinDto extends Dto
{
    public function __construct(
        public readonly string $pin,
        public readonly ?string $actionType = null,
        public readonly ?string $reason = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        return new static(
            pin: trim((string) $request->input('pin')),
            actionType: $request->input('action_type'),
            reason: $request->input('reason'),
        );
    }
}
