<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Dtos;

use App\Ship\Abstracts\Dtos\Dto;

class CreateApiKeyDto extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly ?array $permissions = [],
        public readonly ?string $expires_at = null,
    ) {}
}
