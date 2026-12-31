<?php

declare(strict_types=1);

namespace App\Modules\Partner\Exceptions;

use RuntimeException;

class PartnerProvisioningException extends RuntimeException
{
    public static function quotaExceeded(int $partnerId, int $current, int $quota): self
    {
        return new self("Cannot provision store: Partner [ID: {$partnerId}] has reached its tenant quota limit ({$current}/{$quota}). Contact SuperAdmin to upgrade capacity.");
    }

    public static function partnerNotOperable(int $partnerId, string $status): self
    {
        return new self("Cannot provision store: Partner [ID: {$partnerId}] is currently '{$status}' and not permitted to provision customer stores.");
    }

    public static function contractNotOperable(int $partnerId): self
    {
        return new self("Cannot provision store: Partner [ID: {$partnerId}] does not have an active, operable wholesale contract.");
    }

    public static function packageNotOwned(int $partnerId, int $packageId): self
    {
        return new self("Cannot provision store: Package [ID: {$packageId}] does not belong to Partner [ID: {$partnerId}].");
    }

    public static function packageInactive(int $packageId): self
    {
        return new self("Cannot provision store: Package [ID: {$packageId}] is inactive.");
    }

    public static function domainAlreadyExists(string $domain): self
    {
        return new self("Cannot provision store: Domain '{$domain}' is already assigned to an existing store.");
    }

    public static function storeIdAlreadyExists(string $storeId): self
    {
        return new self("Cannot provision store: Store ID '{$storeId}' already exists.");
    }
}
