<?php

declare(strict_types=1);

namespace App\Modules\Settings\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

class ManagerPinOverrideDto extends Dto
{
    public function __construct(
        public readonly string $actionType,
        public readonly ?string $referenceType = null,
        public readonly ?int $referenceId = null,
        public readonly ?string $userId = null,
        public readonly ?string $managerId = null,
        public readonly ?string $pinUsed = null,
        public readonly ?string $reason = null,
        public readonly ?array $oldValues = null,
        public readonly ?array $newValues = null,
        public readonly ?string $ipAddress = null,
        public readonly ?string $userAgent = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        return new static(
            actionType: (string) $request->input('action_type'),
            referenceType: $request->input('reference_type'),
            referenceId: $request->filled('reference_id') ? (int) $request->input('reference_id') : null,
            userId: $request->filled('user_id') ? (string) $request->input('user_id') : (auth()->check() ? (string) auth()->id() : null),
            managerId: $request->input('manager_id'),
            pinUsed: $request->input('pin'),
            reason: $request->input('reason'),
            oldValues: $request->input('old_values'),
            newValues: $request->input('new_values'),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );
    }
}
