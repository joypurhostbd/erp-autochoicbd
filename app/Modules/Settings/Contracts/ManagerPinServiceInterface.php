<?php

declare(strict_types=1);

namespace App\Modules\Settings\Contracts;

use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Settings\Dtos\ManagerPinOverrideDto;

interface ManagerPinServiceInterface
{
    /**
     * Verify manager PIN against stored configuration.
     */
    public function verifyPin(string $pin): bool;

    /**
     * Set/update manager PIN (hashed using bcrypt).
     */
    public function setPin(string $pin): void;

    /**
     * Check if a specific action requires manager PIN override.
     */
    public function requiresPin(string $actionType): bool;

    /**
     * Log a PIN override action for auditing.
     */
    public function logOverride(
        string $actionType,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $userId = null,
        ?string $managerId = null,
        ?string $pinUsed = null,
        ?string $reason = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): ManagerPinOverride;

    /**
     * Log override using DTO.
     */
    public function logOverrideDto(ManagerPinOverrideDto $dto): ManagerPinOverride;
}
