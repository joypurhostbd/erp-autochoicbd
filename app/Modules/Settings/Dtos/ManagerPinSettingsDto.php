<?php

declare(strict_types=1);

namespace App\Modules\Settings\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class ManagerPinSettingsDto extends Dto
{
    public function __construct(
        public readonly ?string $currentPin = null,
        public readonly ?string $newPin = null,
        public readonly ?string $confirmPin = null,
        public readonly ?int $lockTimeout = null,
        public readonly ?array $restrictedActions = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        return new static(
            currentPin: $request->filled('current_pin') ? trim((string) $request->input('current_pin')) : null,
            newPin: $request->filled('new_pin') ? trim((string) $request->input('new_pin')) : null,
            confirmPin: $request->filled('confirm_pin') ? trim((string) $request->input('confirm_pin')) : null,
            lockTimeout: $request->has('lock_timeout') ? (int) $request->input('lock_timeout') : null,
            restrictedActions: $request->has('restricted_actions') ? (array) $request->input('restricted_actions') : null,
        );
    }
}
